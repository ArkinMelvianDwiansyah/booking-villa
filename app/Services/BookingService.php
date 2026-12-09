<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\DepositStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Exceptions\BookingConflictException;
use App\Exceptions\BookingRuleException;
use App\Jobs\SendTelegramNewDraftJob;
use App\Models\Booking;
use App\Models\BookingNight;
use App\Models\DateBlock;
use App\Models\Guest;
use App\Models\Payment;
use App\Models\User;
use App\Models\Villa;
use App\Support\PhoneNormalizer;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingService
{
    public function __construct(
        private readonly PricingService $pricing,
        private readonly AvailabilityService $availability,
        private readonly WhatsAppTemplateService $wa,
        private readonly ActivityLogger $logger,
    ) {
    }

    /**
     * Membuat atau memperbarui draft booking dari halaman publik dengan deduplikasi 15 menit.
     *
     * @return array{booking:Booking, is_new:bool, wa_url:string}
     */
    public function createOrReuseDraft(
        Villa $villa,
        Carbon $checkin,
        Carbon $checkout,
        int $jumlahTamu,
        string $nama,
        string $waRaw,
        ?string $catatanTamu = null,
    ): array {
        $start = $checkin->copy()->timezone(PricingService::TZ)->startOfDay();
        $end = $checkout->copy()->timezone(PricingService::TZ)->startOfDay();
        $wa = PhoneNormalizer::normalize($waRaw);

        if ($end->lessThanOrEqualTo($start)) {
            throw new BookingRuleException('Tanggal check-out harus setelah tanggal check-in.');
        }

        if ($start->lessThan($this->pricing->todayWib())) {
            throw new BookingRuleException('Tanggal check-in tidak boleh di masa lalu.');
        }

        $quote = $this->pricing->calculateQuote($villa, $start, $end);
        if ($quote['malam'] < $quote['min_malam']) {
            throw new BookingRuleException("Minimal menginap {$quote['min_malam']} malam untuk tanggal check-in ini.");
        }

        if (! $this->availability->isRangeAvailable($villa, $start, $end)) {
            throw new BookingConflictException('Rentang tanggal yang dipilih melewati tanggal yang sudah terisi atau diblokir.');
        }

        $cleanName = trim($nama);
        $cleanNote = $catatanTamu !== null ? trim($catatanTamu) : null;
        $cleanNote = $cleanNote === '' ? null : $cleanNote;

        $existing = Booking::query()
            ->where('villa_id', $villa->id)
            ->whereDate('checkin_date', $start->toDateString())
            ->whereDate('checkout_date', $end->toDateString())
            ->where('guest_wa_draft', $wa)
            ->where('status', BookingStatus::Draft)
            ->where('created_at', '>=', now()->subMinutes(15))
            ->latest('id')
            ->first();

        $isNew = false;

        if ($existing) {
            $existing->forceFill([
                'guest_name_draft' => $cleanName,
                'jumlah_tamu' => $jumlahTamu,
                'malam' => $quote['malam'],
                'harga_sewa_snapshot' => $quote['subtotal'],
                'biaya_admin' => $quote['biaya_admin'],
                'total' => $quote['total'],
                'dp_nominal' => $quote['dp_nominal'],
                'catatan_tamu' => $cleanNote,
            ])->save();

            $booking = $existing;
        } else {
            $isNew = true;
            $booking = Booking::query()->create([
                'draft_token' => $this->generateDraftToken(),
                'villa_id' => $villa->id,
                'guest_name_draft' => $cleanName,
                'guest_wa_draft' => $wa,
                'checkin_date' => $start->toDateString(),
                'checkout_date' => $end->toDateString(),
                'malam' => $quote['malam'],
                'jumlah_tamu' => $jumlahTamu,
                'status' => BookingStatus::Draft,
                'status_pembayaran' => PaymentStatus::Belum,
                'sumber' => 'web',
                'harga_sewa_snapshot' => $quote['subtotal'],
                'biaya_tambahan' => 0,
                'biaya_admin' => $quote['biaya_admin'],
                'total' => $quote['total'],
                'dp_nominal' => $quote['dp_nominal'],
                'deposit_nominal' => (int) ($villa->deposit_nominal ?? 0),
                'deposit_status' => $villa->deposit_nominal ? DepositStatus::BelumDititip : DepositStatus::TidakAda,
                'batas_pelunasan_at' => $this->pricing->computePaymentDeadline($start)->toDateString(),
                'catatan_tamu' => $cleanNote,
            ]);

            SendTelegramNewDraftJob::dispatch($booking->id);
        }

        $booking->setRelation('villa', $villa);
        $message = $this->wa->renderGuestDraftMessage($booking);
        $waUrl = $this->wa->buildWaUrl($this->wa->resolveBusinessWaForVilla($villa), $message);

        return [
            'booking' => $booking,
            'is_new' => $isNew,
            'wa_url' => $waUrl,
        ];
    }

    /**
     * Membuat booking manual dari admin (telepon / chat WA langsung).
     */
    public function createManualBooking(
        Villa $villa,
        Carbon $checkin,
        Carbon $checkout,
        int $jumlahTamu,
        string $nama,
        string $waRaw,
        string $sumber,
        User $actor,
        array $options = [],
    ): Booking {
        $start = $checkin->copy()->timezone(PricingService::TZ)->startOfDay();
        $end = $checkout->copy()->timezone(PricingService::TZ)->startOfDay();
        $wa = PhoneNormalizer::normalize($waRaw);

        if ($end->lessThanOrEqualTo($start)) {
            throw new BookingRuleException('Tanggal check-out harus setelah tanggal check-in.');
        }

        if (! $this->availability->isRangeAvailable($villa, $start, $end)) {
            throw new BookingConflictException('Rentang tanggal yang dipilih melewati tanggal yang sudah terisi atau diblokir.');
        }

        $extraFee = max(0, (int) ($options['biaya_tambahan'] ?? 0));
        $customAdminFee = isset($options['biaya_admin']) ? max(0, (int) $options['biaya_admin']) : null;
        $quote = $this->pricing->calculateQuote($villa, $start, $end, $customAdminFee, $extraFee);

        $confirmImmediately = (bool) ($options['confirm_dp'] ?? false);
        $paidAmount = max(0, (int) ($options['dp_paid_nominal'] ?? $quote['dp_nominal']));

        return DB::transaction(function () use ($villa, $start, $end, $jumlahTamu, $nama, $wa, $sumber, $quote, $extraFee, $options, $actor, $confirmImmediately, $paidAmount) {
            $guest = $this->upsertGuest($nama, $wa);

            $booking = Booking::query()->create([
                'draft_token' => $this->generateDraftToken(),
                'villa_id' => $villa->id,
                'guest_id' => $guest->id,
                'guest_name_draft' => trim($nama),
                'guest_wa_draft' => $wa,
                'checkin_date' => $start->toDateString(),
                'checkout_date' => $end->toDateString(),
                'malam' => $quote['malam'],
                'jumlah_tamu' => $jumlahTamu,
                'status' => BookingStatus::MenungguPembayaran,
                'status_pembayaran' => PaymentStatus::Belum,
                'sumber' => in_array($sumber, ['wa', 'manual'], true) ? $sumber : 'manual',
                'harga_sewa_snapshot' => $quote['subtotal'],
                'biaya_tambahan' => $extraFee,
                'catatan_biaya_tambahan' => $options['catatan_biaya_tambahan'] ?? null,
                'biaya_admin' => $quote['biaya_admin'],
                'total' => $quote['total'],
                'dp_nominal' => max(0, (int) ($options['dp_nominal'] ?? $quote['dp_nominal'])),
                'deposit_nominal' => (int) ($villa->deposit_nominal ?? 0),
                'deposit_status' => $villa->deposit_nominal ? DepositStatus::BelumDititip : DepositStatus::TidakAda,
                'batas_dp_at' => $options['batas_dp_at'] ?? now(PricingService::TZ)->addDay(),
                'batas_pelunasan_at' => $this->pricing->computePaymentDeadline($start)->toDateString(),
                'catatan_tamu' => $options['catatan_tamu'] ?? null,
                'catatan_internal' => $options['catatan_internal'] ?? null,
            ]);

            $this->logger->log('create_manual_booking', 'booking', $booking->id, after: [
                'villa' => $villa->nama,
                'tamu' => trim($nama),
                'checkin' => $start->toDateString(),
                'checkout' => $end->toDateString(),
                'total' => $quote['total'],
            ], actor: $actor);

            if ($confirmImmediately && $paidAmount > 0) {
                return $this->confirmDpAndLockNights(
                    booking: $booking,
                    nominal: $paidAmount,
                    tanggalBayar: Carbon::parse($options['tanggal_bayar'] ?? $this->pricing->todayWib()->toDateString(), PricingService::TZ),
                    actor: $actor,
                    rekeningTujuan: $options['rekening_tujuan'] ?? null,
                    buktiPath: $options['bukti_path'] ?? null,
                    issueCode: (bool) ($options['issue_code'] ?? true),
                    catatan: $options['catatan_bayar'] ?? 'Pembayaran awal booking manual',
                );
            }

            return $booking;
        });
    }

    public function markWaitingPayment(
        Booking $booking,
        User $actor,
        ?Carbon $batasDpAt = null,
        ?int $dpNominal = null,
        ?int $biayaAdmin = null,
    ): Booking {
        if (! $booking->status->canTransitionTo(BookingStatus::MenungguPembayaran)) {
            throw new BookingRuleException("Status {$booking->status->label()} tidak dapat diubah ke Menunggu Pembayaran.");
        }

        return DB::transaction(function () use ($booking, $actor, $batasDpAt, $dpNominal, $biayaAdmin) {
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $before = ['status' => $locked->status->value, 'biaya_admin' => $locked->biaya_admin, 'dp_nominal' => $locked->dp_nominal];

            $guest = $locked->guest_id
                ? $locked->guest
                : $this->upsertGuest($locked->displayGuestName(), $locked->displayGuestWa());

            $newAdmin = $biayaAdmin !== null ? max(0, $biayaAdmin) : $locked->biaya_admin;
            $newTotal = $locked->harga_sewa_snapshot + $locked->biaya_tambahan + $newAdmin;
            $newDp = $dpNominal !== null ? max(0, $dpNominal) : ($locked->dp_nominal > 0 ? $locked->dp_nominal : $this->pricing->calculateDp($newTotal));

            $locked->forceFill([
                'guest_id' => $guest?->id,
                'status' => BookingStatus::MenungguPembayaran,
                'biaya_admin' => $newAdmin,
                'total' => $newTotal,
                'dp_nominal' => $newDp,
                'batas_dp_at' => $batasDpAt ?? $locked->batas_dp_at ?? now(PricingService::TZ)->addHours(24),
            ])->save();

            $this->logger->log('set_waiting_payment', 'booking', $locked->id, $before, [
                'status' => $locked->status->value,
                'biaya_admin' => $locked->biaya_admin,
                'dp_nominal' => $locked->dp_nominal,
            ], $actor);

            return $locked->fresh();
        });
    }

    /**
     * Mencatat DP (atau pelunasan langsung 100%) dan mengunci malam di `booking_nights` secara atomik.
     */
    public function confirmDpAndLockNights(
        Booking $booking,
        int $nominal,
        Carbon $tanggalBayar,
        User $actor,
        ?string $rekeningTujuan = null,
        ?string $buktiPath = null,
        bool $issueCode = false,
        ?string $catatan = null,
    ): Booking {
        if ($nominal <= 0) {
            throw new BookingRuleException('Nominal pembayaran harus lebih dari Rp 0.');
        }

        $result = DB::transaction(function () use ($booking, $nominal, $tanggalBayar, $actor, $rekeningTujuan, $buktiPath, $issueCode, $catatan) {
            // 1. Kunci baris Villa lebih dulu agar transaksi paralel pada villa yang sama terurut & bebas deadlock
            $villa = Villa::query()->whereKey($booking->villa_id)->lockForUpdate()->firstOrFail();
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if (! $locked->status->canTransitionTo(BookingStatus::Terkonfirmasi)) {
                throw new BookingRuleException("Booking berstatus {$locked->status->label()} tidak dapat dikonfirmasi DP.");
            }

            $start = $locked->checkin_date->copy()->startOfDay();
            $end = $locked->checkout_date->copy()->startOfDay();
            $lastNight = $end->copy()->subDay()->toDateString();

            // 2. Cek bentrok blok admin & booking_nights
            $blocked = DateBlock::query()
                ->where('villa_id', $villa->id)
                ->whereDate('tanggal_mulai', '<=', $lastNight)
                ->whereDate('tanggal_selesai', '>=', $start->toDateString())
                ->exists();

            if ($blocked) {
                throw new BookingConflictException('Sebagian tanggal sudah diblokir admin dan tidak bisa dikunci.');
            }

            $bookedExists = BookingNight::query()
                ->where('villa_id', $villa->id)
                ->whereBetween('tanggal', [$start->toDateString(), $lastNight])
                ->exists();

            if ($bookedExists) {
                throw new BookingConflictException('Tanggal sudah terkunci oleh booking lain.');
            }

            // 3. Upsert guest
            $guest = $locked->guest_id
                ? $locked->guest
                : $this->upsertGuest($locked->displayGuestName(), $locked->displayGuestWa());

            // 4. Sisipkan seluruh malam ke booking_nights (pengaman lapisan kedua UNIQUE(villa_id, tanggal))
            $overrides = $villa->priceOverrides()
                ->whereDate('tanggal_mulai', '<=', $lastNight)
                ->whereDate('tanggal_selesai', '>=', $start->toDateString())
                ->get();

            $nightRows = [];
            $subtotal = 0;
            $nowTs = now();

            foreach (CarbonPeriod::create($start, $end->copy()->subDay()) as $night) {
                $price = $this->pricing->priceForDate($villa, $night, $overrides);
                $subtotal += $price;
                $nightRows[] = [
                    'booking_id' => $locked->id,
                    'villa_id' => $villa->id,
                    'tanggal' => $night->toDateString(),
                    'harga' => $price,
                    'created_at' => $nowTs,
                    'updated_at' => $nowTs,
                ];
            }

            try {
                BookingNight::query()->insert($nightRows);
            } catch (QueryException $e) {
                if ((string) $e->getCode() === '23000') {
                    throw new BookingConflictException('Tanggal baru saja terkunci oleh booking lain secara bersamaan.');
                }
                throw $e;
            }

            // 5. Simpan pembayaran DP (atau pelunasan langsung jika nominal >= total)
            $total = $subtotal + $locked->biaya_tambahan + $locked->biaya_admin;
            $paymentType = $nominal >= $total ? PaymentType::Pelunasan : PaymentType::Dp;

            Payment::query()->create([
                'booking_id' => $locked->id,
                'jenis' => $paymentType,
                'nominal' => $nominal,
                'tanggal_bayar' => $tanggalBayar->toDateString(),
                'rekening_tujuan' => $rekeningTujuan,
                'bukti_path' => $buktiPath,
                'catatan' => $catatan,
                'recorded_by' => $actor->id,
            ]);

            $kode = $locked->kode_booking;
            if ($issueCode && ! $kode) {
                $kode = $this->generateUniqueBookingCode($villa, $start);
            }

            $locked->forceFill([
                'guest_id' => $guest?->id,
                'kode_booking' => $kode,
                'status' => BookingStatus::Terkonfirmasi,
                'harga_sewa_snapshot' => $subtotal,
                'total' => $total,
                'dp_nominal' => $locked->dp_nominal > 0 ? $locked->dp_nominal : min($total, $nominal),
                'batas_pelunasan_at' => $locked->batas_pelunasan_at ?? $this->pricing->computePaymentDeadline($start)->toDateString(),
                'dikonfirmasi_oleh' => $actor->id,
                'dikonfirmasi_at' => now(),
            ])->save();

            $this->recalculatePaymentStatus($locked);

            $this->logger->log('confirm_dp', 'booking', $locked->id, after: [
                'status' => BookingStatus::Terkonfirmasi->value,
                'nominal' => $nominal,
                'kode_booking' => $locked->kode_booking,
            ], actor: $actor);

            return $locked->fresh(['villa', 'guest', 'payments']);
        });

        $this->availability->forgetCalendarCache($result->villa_id);

        return $result;
    }

    public function issueBookingCode(Booking $booking, User $actor, ?string $customCode = null): Booking
    {
        if (! in_array($booking->status, [BookingStatus::Terkonfirmasi, BookingStatus::CheckIn], true)
            || ! in_array($booking->status_pembayaran, [PaymentStatus::Dp, PaymentStatus::Lunas], true)) {
            throw new BookingRuleException('Kode booking hanya dapat diterbitkan setelah DP atau pelunasan tercatat.');
        }

        return DB::transaction(function () use ($booking, $actor, $customCode) {
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $villa = $locked->villa;

            $code = $customCode !== null && trim($customCode) !== ''
                ? strtoupper(trim($customCode))
                : $this->generateUniqueBookingCode($villa, $locked->checkin_date);

            $exists = Booking::query()
                ->where('kode_booking', $code)
                ->where('id', '!=', $locked->id)
                ->exists();

            if ($exists) {
                throw new BookingRuleException("Kode booking {$code} sudah dipakai booking lain.");
            }

            $before = $locked->kode_booking;
            $locked->forceFill(['kode_booking' => $code])->save();

            $this->logger->log('issue_booking_code', 'booking', $locked->id, ['kode_booking' => $before], ['kode_booking' => $code], $actor);

            return $locked->fresh();
        });
    }

    public function recordPayment(
        Booking $booking,
        PaymentType $jenis,
        int $nominal,
        Carbon $tanggalBayar,
        User $actor,
        ?string $rekeningTujuan = null,
        ?string $buktiPath = null,
        ?string $catatan = null,
    ): Booking {
        if ($nominal <= 0) {
            throw new BookingRuleException('Nominal transaksi harus lebih dari Rp 0.');
        }

        if ($jenis === PaymentType::Dp && ! $booking->status->locksDates()) {
            return $this->confirmDpAndLockNights($booking, $nominal, $tanggalBayar, $actor, $rekeningTujuan, $buktiPath, false, $catatan);
        }

        return DB::transaction(function () use ($booking, $jenis, $nominal, $tanggalBayar, $actor, $rekeningTujuan, $buktiPath, $catatan) {
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === BookingStatus::Draft && $jenis === PaymentType::Pelunasan) {
                throw new BookingRuleException('Gunakan aksi Catat DP & Kunci Tanggal terlebih dahulu.');
            }

            Payment::query()->create([
                'booking_id' => $locked->id,
                'jenis' => $jenis,
                'nominal' => $nominal,
                'tanggal_bayar' => $tanggalBayar->toDateString(),
                'rekening_tujuan' => $rekeningTujuan,
                'bukti_path' => $buktiPath,
                'catatan' => $catatan,
                'recorded_by' => $actor->id,
            ]);

            if ($jenis === PaymentType::DepositMasuk) {
                $locked->forceFill([
                    'deposit_nominal' => $nominal,
                    'deposit_status' => DepositStatus::Dititip,
                ])->save();
            } elseif ($jenis === PaymentType::DepositKembali) {
                $locked->forceFill([
                    'deposit_status' => $nominal < $locked->deposit_nominal ? DepositStatus::Dipotong : DepositStatus::Dikembalikan,
                ])->save();
            } else {
                $this->recalculatePaymentStatus($locked);
            }

            $this->logger->log('record_payment', 'booking', $locked->id, after: [
                'jenis' => $jenis->value,
                'nominal' => $nominal,
                'status_pembayaran' => $locked->status_pembayaran->value,
            ], actor: $actor);

            return $locked->fresh(['payments']);
        });
    }

    public function updateFees(
        Booking $booking,
        int $biayaTambahan,
        ?string $catatanBiayaTambahan,
        int $biayaAdmin,
        User $actor,
    ): Booking {
        if ($booking->status->isTerminal()) {
            throw new BookingRuleException('Tidak dapat mengubah biaya pada booking yang sudah selesai/dibatalkan/kedaluwarsa.');
        }

        return DB::transaction(function () use ($booking, $biayaTambahan, $catatanBiayaTambahan, $biayaAdmin, $actor) {
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $before = [
                'biaya_tambahan' => $locked->biaya_tambahan,
                'biaya_admin' => $locked->biaya_admin,
                'total' => $locked->total,
                'status_pembayaran' => $locked->status_pembayaran->value,
            ];

            $newExtra = max(0, $biayaTambahan);
            $newAdmin = max(0, $biayaAdmin);
            $newTotal = $locked->harga_sewa_snapshot + $newExtra + $newAdmin;

            $locked->forceFill([
                'biaya_tambahan' => $newExtra,
                'catatan_biaya_tambahan' => $catatanBiayaTambahan,
                'biaya_admin' => $newAdmin,
                'total' => $newTotal,
            ])->save();

            $this->recalculatePaymentStatus($locked);

            $this->logger->log('update_fees', 'booking', $locked->id, $before, [
                'biaya_tambahan' => $locked->biaya_tambahan,
                'biaya_admin' => $locked->biaya_admin,
                'total' => $locked->total,
                'status_pembayaran' => $locked->status_pembayaran->value,
            ], $actor);

            return $locked->fresh(['payments']);
        });
    }

    public function updateDeposit(
        Booking $booking,
        int $depositNominal,
        DepositStatus $status,
        ?string $catatan,
        User $actor,
    ): Booking {
        return DB::transaction(function () use ($booking, $depositNominal, $status, $catatan, $actor) {
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $before = [
                'deposit_nominal' => $locked->deposit_nominal,
                'deposit_status' => $locked->deposit_status->value,
            ];

            $locked->forceFill([
                'deposit_nominal' => max(0, $depositNominal),
                'deposit_status' => $status,
                'deposit_catatan' => $catatan,
            ])->save();

            $this->logger->log('update_deposit', 'booking', $locked->id, $before, [
                'deposit_nominal' => $locked->deposit_nominal,
                'deposit_status' => $locked->deposit_status->value,
            ], $actor);

            return $locked->fresh();
        });
    }

    /**
     * Pindah tanggal (maksimal H-7) dalam satu transaksi atomik. Kode booking tetap sama.
     *
     * @return array{booking:Booking, price_diff:int}
     */
    public function reschedule(Booking $booking, Carbon $newCheckin, Carbon $newCheckout, User $actor): array
    {
        if ($booking->status !== BookingStatus::Terkonfirmasi) {
            throw new BookingRuleException('Reschedule hanya dapat dilakukan pada booking berstatus Terkonfirmasi.');
        }

        if (! $this->pricing->canReschedule($booking->checkin_date)) {
            throw new BookingRuleException('Batas waktu reschedule (H-7 sebelum check-in) telah terlewati.');
        }

        $start = $newCheckin->copy()->timezone(PricingService::TZ)->startOfDay();
        $end = $newCheckout->copy()->timezone(PricingService::TZ)->startOfDay();

        if ($end->lessThanOrEqualTo($start)) {
            throw new BookingRuleException('Tanggal check-out baru harus setelah check-in.');
        }

        if ($start->lessThan($this->pricing->todayWib())) {
            throw new BookingRuleException('Tanggal check-in baru tidak boleh di masa lalu.');
        }

        $outcome = DB::transaction(function () use ($booking, $start, $end, $actor) {
            $villa = Villa::query()->whereKey($booking->villa_id)->lockForUpdate()->firstOrFail();
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            $quote = $this->pricing->calculateQuote($villa, $start, $end, $locked->biaya_admin, $locked->biaya_tambahan);
            if ($quote['malam'] < $quote['min_malam']) {
                throw new BookingRuleException("Minimal menginap {$quote['min_malam']} malam untuk tanggal check-in baru.");
            }

            if (! $this->availability->isRangeAvailable($villa, $start, $end, ignoreBookingId: $locked->id)) {
                throw new BookingConflictException('Tanggal tujuan tidak tersedia atau diblokir admin.');
            }

            $before = [
                'checkin_date' => $locked->checkin_date->toDateString(),
                'checkout_date' => $locked->checkout_date->toDateString(),
                'total' => $locked->total,
                'kode_booking' => $locked->kode_booking,
            ];

            // Lepas malam lama secara fisik lalu kunci malam baru
            $locked->nights()->delete();

            $nowTs = now();
            $nightRows = array_map(fn (array $n) => [
                'booking_id' => $locked->id,
                'villa_id' => $villa->id,
                'tanggal' => $n['date'],
                'harga' => $n['price'],
                'created_at' => $nowTs,
                'updated_at' => $nowTs,
            ], $quote['nights']);

            try {
                BookingNight::query()->insert($nightRows);
            } catch (QueryException $e) {
                if ((string) $e->getCode() === '23000') {
                    throw new BookingConflictException('Tanggal tujuan baru saja dikunci oleh booking lain.');
                }
                throw $e;
            }

            $oldTotalPaid = $locked->totalPaidRental();
            $priceDiff = $quote['total'] - $oldTotalPaid;

            $locked->forceFill([
                'checkin_date' => $start->toDateString(),
                'checkout_date' => $end->toDateString(),
                'malam' => $quote['malam'],
                'harga_sewa_snapshot' => $quote['subtotal'],
                'total' => $quote['total'],
                'batas_pelunasan_at' => $this->pricing->computePaymentDeadline($start)->toDateString(),
                // kode_booking sengaja TIDAK diubah
            ])->save();

            $this->recalculatePaymentStatus($locked);

            $this->logger->log('reschedule', 'booking', $locked->id, $before, [
                'checkin_date' => $locked->checkin_date->toDateString(),
                'checkout_date' => $locked->checkout_date->toDateString(),
                'total' => $locked->total,
                'kode_booking' => $locked->kode_booking,
                'selisih_terhadap_terbayar' => $priceDiff,
            ], $actor);

            return [
                'booking' => $locked->fresh(['villa', 'guest', 'payments']),
                'price_diff' => $priceDiff,
            ];
        });

        $this->availability->forgetCalendarCache($booking->villa_id);

        return $outcome;
    }

    public function cancel(
        Booking $booking,
        User $actor,
        string $alasan,
        bool $cancelledByHost = false,
        ?int $customRefundNominal = null,
    ): Booking {
        if (! $booking->status->canTransitionTo(BookingStatus::Dibatalkan)) {
            throw new BookingRuleException("Booking berstatus {$booking->status->label()} tidak dapat dibatalkan.");
        }

        $result = DB::transaction(function () use ($booking, $actor, $alasan, $cancelledByHost, $customRefundNominal) {
            $villa = Villa::query()->whereKey($booking->villa_id)->lockForUpdate()->firstOrFail();
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            $before = [
                'status' => $locked->status->value,
                'status_pembayaran' => $locked->status_pembayaran->value,
            ];

            $paidRental = $locked->totalPaidRental();
            $refund = $customRefundNominal !== null
                ? max(0, $customRefundNominal)
                : $this->pricing->calculateCancelRefund($locked->checkin_date, $paidRental, $locked->biaya_admin, $cancelledByHost);

            // Hard-delete malam yang terkunci agar langsung tersedia kembali
            $locked->nights()->delete();

            if ($refund > 0) {
                Payment::query()->create([
                    'booking_id' => $locked->id,
                    'jenis' => PaymentType::Refund,
                    'nominal' => $refund,
                    'tanggal_bayar' => $this->pricing->todayWib()->toDateString(),
                    'catatan' => $cancelledByHost ? 'Refund 100% pembatalan pengelola' : 'Refund pembatalan tamu',
                    'recorded_by' => $actor->id,
                ]);
            }

            $locked->forceFill([
                'status' => BookingStatus::Dibatalkan,
                'status_pembayaran' => $refund > 0 ? PaymentStatus::Refund : $locked->status_pembayaran,
                'dibatalkan_at' => now(),
                'alasan_batal' => trim($alasan),
                'refund_nominal' => $refund,
            ])->save();

            $this->logger->log('cancel_booking', 'booking', $locked->id, $before, [
                'status' => BookingStatus::Dibatalkan->value,
                'cancelled_by_host' => $cancelledByHost,
                'refund_nominal' => $refund,
                'alasan' => trim($alasan),
            ], $actor);

            return $locked->fresh(['payments']);
        });

        $this->availability->forgetCalendarCache($booking->villa_id);

        return $result;
    }

    public function transitionSimpleStatus(Booking $booking, BookingStatus $nextStatus, User $actor): Booking
    {
        if (! $booking->status->canTransitionTo($nextStatus)) {
            throw new BookingRuleException("Transisi dari {$booking->status->label()} ke {$nextStatus->label()} tidak diperbolehkan.");
        }

        return DB::transaction(function () use ($booking, $nextStatus, $actor) {
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $before = $locked->status->value;

            $locked->forceFill(['status' => $nextStatus])->save();

            $this->logger->log("transition_{$nextStatus->value}", 'booking', $locked->id, ['status' => $before], ['status' => $nextStatus->value], $actor);

            return $locked->fresh();
        });
    }

    public function recalculatePaymentStatus(Booking $booking): void
    {
        $booking->load('payments');
        $paid = $booking->totalPaidRental();

        $refundCount = $booking->payments->where('jenis', PaymentType::Refund)->count();
        if ($booking->status === BookingStatus::Dibatalkan && ($booking->refund_nominal > 0 || $refundCount > 0)) {
            $newStatus = PaymentStatus::Refund;
        } elseif ($paid >= $booking->total && $booking->total > 0) {
            $newStatus = PaymentStatus::Lunas;
        } elseif ($paid > 0) {
            $newStatus = PaymentStatus::Dp;
        } else {
            $newStatus = PaymentStatus::Belum;
        }

        if ($booking->status_pembayaran !== $newStatus) {
            $booking->forceFill(['status_pembayaran' => $newStatus])->save();
        }
    }

    public function upsertGuest(string $nama, string $waRaw): Guest
    {
        $wa = PhoneNormalizer::normalize($waRaw);
        $guest = Guest::withTrashed()->where('wa_number', $wa)->first();

        if ($guest) {
            if ($guest->trashed()) {
                $guest->restore();
            }
            if (trim($nama) !== '' && $guest->nama !== trim($nama)) {
                $guest->forceFill(['nama' => trim($nama)])->save();
            }

            return $guest;
        }

        return Guest::query()->create([
            'nama' => trim($nama) ?: 'Tamu Villa',
            'wa_number' => $wa,
        ]);
    }

    private function generateDraftToken(): string
    {
        $alphabet = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

        do {
            $code = 'DRF-';
            for ($i = 0; $i < 6; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (Booking::query()->where('draft_token', $code)->exists());

        return $code;
    }

    private function generateUniqueBookingCode(Villa $villa, Carbon $checkin): string
    {
        $prefix = strtoupper(trim($villa->kode_prefix ?: 'DNG'));
        $datePart = $checkin->format('ymd');
        $alphabet = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

        do {
            $suffix = '';
            for ($i = 0; $i < 4; $i++) {
                $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $code = "{$prefix}-{$datePart}-{$suffix}";
        } while (Booking::query()->where('kode_booking', $code)->exists());

        return $code;
    }
}
