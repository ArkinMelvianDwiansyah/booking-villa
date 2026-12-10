<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\DepositStatus;
use App\Enums\PaymentType;
use App\Exceptions\BookingConflictException;
use App\Exceptions\BookingRuleException;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Setting;
use App\Models\Villa;
use App\Services\ActivityLogger;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Services\DocumentStorageService;
use App\Services\PricingService;
use App\Services\WhatsAppTemplateService;
use App\Support\ActivityLogFormatter;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class BookingController extends Controller
{
    public function __construct(
        private readonly BookingService $bookingService,
        private readonly PricingService $pricing,
        private readonly AvailabilityService $availability,
        private readonly WhatsAppTemplateService $wa,
        private readonly DocumentStorageService $documents,
        private readonly ActivityLogger $logger,
    ) {
    }

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $paymentStatus = (string) $request->query('payment_status', '');
        $villaId = $request->query('villa_id');
        $showStaleDrafts = $request->boolean('stale_drafts');

        $query = Booking::query()
            ->with(['villa:id,nama', 'guest:id,nama,wa_number'])
            ->when($q !== '', function ($builder) use ($q) {
                $builder->where(function ($sub) use ($q) {
                    $sub->where('draft_token', 'like', "%{$q}%")
                        ->orWhere('kode_booking', 'like', "%{$q}%")
                        ->orWhere('guest_name_draft', 'like', "%{$q}%")
                        ->orWhere('guest_wa_draft', 'like', "%{$q}%")
                        ->orWhereHas('guest', fn ($g) => $g->where('nama', 'like', "%{$q}%")->orWhere('wa_number', 'like', "%{$q}%"));
                });
            })
            ->when($status !== '', fn ($builder) => $builder->where('status', $status))
            ->when($paymentStatus !== '', fn ($builder) => $builder->where('status_pembayaran', $paymentStatus))
            ->when($villaId, fn ($builder) => $builder->where('villa_id', (int) $villaId))
            ->when($status === '' && ! $showStaleDrafts, function ($builder) {
                $cutoff = now(PricingService::TZ)->subDays(7);
                $builder->where(function ($sub) use ($cutoff) {
                    $sub->where('status', '!=', BookingStatus::Draft->value)
                        ->orWhere('created_at', '>=', $cutoff);
                });
            })
            ->latest('id');

        return view('admin.bookings.index', [
            'bookings' => $query->paginate(20)->withQueryString(),
            'villas' => Villa::query()->orderBy('nama')->get(['id', 'nama']),
            'filters' => [
                'q' => $q,
                'status' => $status,
                'payment_status' => $paymentStatus,
                'villa_id' => $villaId,
                'stale_drafts' => $showStaleDrafts,
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $villas = Villa::query()->aktif()->orderBy('urutan')->get();
        $today = $this->pricing->todayWib()->toDateString();

        $selectedVillaId = (int) old('villa_id', (int) $request->query('villa_id', 0));
        $initialVilla = $villas->firstWhere('id', $selectedVillaId) ?? $villas->first();

        $villasPayload = $villas->map(fn (Villa $v) => [
            'id' => $v->id,
            'slug' => $v->slug,
            'nama' => $v->nama,
            'kapasitas_tamu' => $v->kapasitas_tamu,
            'jumlah_kamar' => $v->jumlah_kamar,
            'jumlah_kamar_mandi' => $v->jumlah_kamar_mandi,
            'harga_weekday' => $v->harga_weekday,
            'harga_weekend' => $v->harga_weekend,
            'min_malam' => $v->min_malam,
            'deposit_nominal' => (int) ($v->deposit_nominal ?? 0),
            'jam_checkin' => substr((string) ($v->jam_checkin ?: '14:00'), 0, 5),
            'jam_checkout' => substr((string) ($v->jam_checkout ?: '12:00'), 0, 5),
        ])->values()->all();

        $initialCalendar = $initialVilla
            ? $this->availability->getCalendarMonths($initialVilla, $this->pricing->todayWib()->startOfMonth(), 2)
            : [];

        return view('admin.bookings.create', [
            'villas' => $villas,
            'villasPayload' => $villasPayload,
            'initialVillaId' => $initialVilla?->id,
            'initialCalendar' => $initialCalendar,
            'defaultAdminFee' => (int) Setting::getValue('biaya_admin_default', 25000),
            'dpMode' => (string) Setting::getValue('dp_mode', 'persen'),
            'dpValue' => (int) Setting::getValue('dp_value', 30),
            'bankAccounts' => $this->configuredBankAccounts(),
            'today' => $today,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'villa_id' => ['required', 'integer', 'exists:villas,id'],
            'checkin_date' => ['required', 'date'],
            'checkout_date' => ['required', 'date', 'after:checkin_date'],
            'jumlah_tamu' => ['required', 'integer', 'min:1', 'max:100'],
            'nama' => ['required', 'string', 'max:120'],
            'wa_number' => ['required', 'string', 'max:25'],
            'sumber' => ['required', Rule::in(['wa', 'manual'])],
            'biaya_tambahan' => ['nullable', 'integer', 'min:0'],
            'catatan_biaya_tambahan' => ['nullable', 'string', 'max:500'],
            'biaya_admin' => ['nullable', 'integer', 'min:0'],
            'catatan_tamu' => ['nullable', 'string', 'max:1000'],
            'catatan_internal' => ['nullable', 'string', 'max:1000'],
            'confirm_dp' => ['nullable', 'boolean'],
            'dp_paid_nominal' => ['nullable', 'integer', 'min:1'],
            'rekening_tujuan' => ['nullable', 'string', 'max:150'],
            'issue_code' => ['nullable', 'boolean'],
        ]);

        $villa = Villa::query()->findOrFail($data['villa_id']);

        try {
            $booking = $this->bookingService->createManualBooking(
                villa: $villa,
                checkin: Carbon::parse($data['checkin_date'], PricingService::TZ),
                checkout: Carbon::parse($data['checkout_date'], PricingService::TZ),
                jumlahTamu: (int) $data['jumlah_tamu'],
                nama: $data['nama'],
                waRaw: $data['wa_number'],
                sumber: $data['sumber'],
                actor: $request->user(),
                options: [
                    'biaya_tambahan' => (int) ($data['biaya_tambahan'] ?? 0),
                    'catatan_biaya_tambahan' => $data['catatan_biaya_tambahan'] ?? null,
                    'biaya_admin' => isset($data['biaya_admin']) ? (int) $data['biaya_admin'] : null,
                    'catatan_tamu' => $data['catatan_tamu'] ?? null,
                    'catatan_internal' => $data['catatan_internal'] ?? null,
                    'confirm_dp' => $request->boolean('confirm_dp'),
                    'dp_paid_nominal' => $data['dp_paid_nominal'] ?? null,
                    'rekening_tujuan' => $data['rekening_tujuan'] ?? null,
                    'issue_code' => $request->boolean('issue_code', true),
                ]
            );
        } catch (InvalidArgumentException|BookingRuleException|BookingConflictException $e) {
            return back()->withErrors(['booking' => $e->getMessage()])->withInput();
        }

        return redirect()->route('admin.bookings.show', $booking)->with('success', 'Booking manual berhasil dicatat.');
    }

    public function show(Booking $booking): View
    {
        $booking->load([
            'villa',
            'guest.documents.uploader:id,name',
            'documents.uploader:id,name',
            'payments.recorder:id,name',
            'nights',
            'confirmer:id,name',
        ]);

        $allDocs = $booking->documents
            ->merge($booking->guest?->documents ?? collect())
            ->unique('id')
            ->values();

        $signedDocUrls = [];
        foreach ($allDocs as $doc) {
            $signedDocUrls[$doc->id] = URL::temporarySignedRoute('admin.documents.view', now()->addMinutes(5), ['document' => $doc->id]);
        }

        $signedProofUrls = [];
        foreach ($booking->payments as $p) {
            if ($p->bukti_path) {
                $signedProofUrls[$p->id] = URL::temporarySignedRoute('admin.payments.proof', now()->addMinutes(5), ['payment' => $p->id]);
            }
        }

        $overlappingCount = Booking::query()
            ->where('villa_id', $booking->villa_id)
            ->where('id', '!=', $booking->id)
            ->whereIn('status', [BookingStatus::Draft->value, BookingStatus::MenungguPembayaran->value])
            ->whereDate('checkin_date', '<', $booking->checkout_date->toDateString())
            ->whereDate('checkout_date', '>', $booking->checkin_date->toDateString())
            ->count();

        $logs = ActivityLog::query()
            ->with('user:id,name')
            ->where('entitas', 'booking')
            ->where('entitas_id', $booking->id)
            ->latest('id')
            ->limit(25)
            ->get();

        $paidRental = $booking->totalPaidRental();
        $canReschedule = $this->pricing->canReschedule($booking->checkin_date);
        $autoRefundGuest = $this->pricing->calculateCancelRefund($booking->checkin_date, $paidRental, $booking->biaya_admin, false);
        $autoRefundHost = $this->pricing->calculateCancelRefund($booking->checkin_date, $paidRental, $booking->biaya_admin, true);

        return view('admin.bookings.show', [
            'booking' => $booking,
            'documents' => $allDocs,
            'signedDocUrls' => $signedDocUrls,
            'signedProofUrls' => $signedProofUrls,
            'overlappingCount' => $overlappingCount,
            'logs' => $logs,
            'paidRental' => $paidRental,
            'remaining' => $booking->remainingBalance(),
            'canReschedule' => $canReschedule,
            'autoRefundGuest' => $autoRefundGuest,
            'autoRefundHost' => $autoRefundHost,
            'bankAccounts' => $this->configuredBankAccounts(),
            'today' => $this->pricing->todayWib()->toDateString(),
            'guestWaUrl' => $this->wa->buildWaUrl($booking->displayGuestWa(), ''),
        ]);
    }

    /**
     * Ambil daftar rekening bank aktif dari Pengaturan Situs.
     *
     * @return array<int, array{bank:string, number:string, holder:string, label:string}>
     */
    private function configuredBankAccounts(): array
    {
        $raw = Setting::getValue('bank_accounts', '[]');
        $items = is_array($raw) ? $raw : (json_decode((string) $raw, true) ?: []);

        $normalized = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            $bank = trim((string) ($item['bank'] ?? ''));
            $number = trim((string) ($item['number'] ?? ''));
            $holder = trim((string) ($item['holder'] ?? ''));
            if ($bank === '' && $number === '') {
                continue;
            }
            $label = trim($bank.($number !== '' ? " — {$number}" : '').($holder !== '' ? " (a.n. {$holder})" : ''));
            $normalized[] = [
                'bank' => $bank,
                'number' => $number,
                'holder' => $holder,
                'label' => $label,
            ];
        }

        return $normalized;
    }

    public function waitingPayment(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'batas_dp_at' => ['nullable', 'date'],
            'dp_nominal' => ['nullable', 'integer', 'min:0'],
            'biaya_admin' => ['nullable', 'integer', 'min:0'],
        ]);

        try {
            $this->bookingService->markWaitingPayment(
                booking: $booking,
                actor: $request->user(),
                batasDpAt: isset($data['batas_dp_at']) ? Carbon::parse($data['batas_dp_at'], PricingService::TZ) : null,
                dpNominal: isset($data['dp_nominal']) ? (int) $data['dp_nominal'] : null,
                biayaAdmin: isset($data['biaya_admin']) ? (int) $data['biaya_admin'] : null,
            );
        } catch (BookingRuleException|InvalidArgumentException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        return back()->with('success', 'Status booking diperbarui menjadi Menunggu Pembayaran.');
    }

    public function confirmDp(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'nominal' => ['required', 'integer', 'min:1'],
            'tanggal_bayar' => ['required', 'date'],
            'rekening_tujuan' => ['nullable', 'string', 'max:150'],
            'catatan' => ['nullable', 'string', 'max:255'],
            'bukti' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'issue_code' => ['nullable', 'boolean'],
        ]);

        $buktiPath = null;
        try {
            $buktiPath = $request->hasFile('bukti')
                ? $this->documents->storePaymentProof($request->file('bukti'), $booking)
                : null;

            $this->bookingService->confirmDpAndLockNights(
                booking: $booking,
                nominal: (int) $data['nominal'],
                tanggalBayar: Carbon::parse($data['tanggal_bayar'], PricingService::TZ),
                actor: $request->user(),
                rekeningTujuan: $data['rekening_tujuan'] ?? null,
                buktiPath: $buktiPath,
                issueCode: $request->boolean('issue_code', true),
                catatan: $data['catatan'] ?? null,
            );
        } catch (BookingConflictException|BookingRuleException|InvalidArgumentException $e) {
            if ($buktiPath) {
                Storage::disk('local')->delete($buktiPath);
            }

            return back()->withErrors(['booking' => $e->getMessage()])->withInput();
        }

        return back()->with('success', 'DP tercatat dan tanggal berhasil dikunci!');
    }

    public function issueCode(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'kode_booking' => ['nullable', 'string', 'max:30'],
        ]);

        try {
            $updated = $this->bookingService->issueBookingCode($booking, $request->user(), $data['kode_booking'] ?? null);
        } catch (BookingRuleException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        return back()->with('success', "Kode booking {$updated->kode_booking} berhasil diterbitkan.");
    }

    public function recordPayment(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::enum(PaymentType::class)],
            'nominal' => ['required', 'integer', 'min:1'],
            'tanggal_bayar' => ['required', 'date'],
            'rekening_tujuan' => ['nullable', 'string', 'max:150'],
            'catatan' => ['nullable', 'string', 'max:255'],
            'bukti' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $buktiPath = null;
        try {
            $buktiPath = $request->hasFile('bukti')
                ? $this->documents->storePaymentProof($request->file('bukti'), $booking)
                : null;

            $this->bookingService->recordPayment(
                booking: $booking,
                jenis: PaymentType::from($data['jenis']),
                nominal: (int) $data['nominal'],
                tanggalBayar: Carbon::parse($data['tanggal_bayar'], PricingService::TZ),
                actor: $request->user(),
                rekeningTujuan: $data['rekening_tujuan'] ?? null,
                buktiPath: $buktiPath,
                catatan: $data['catatan'] ?? null,
            );
        } catch (BookingConflictException|BookingRuleException $e) {
            if ($buktiPath) {
                Storage::disk('local')->delete($buktiPath);
            }

            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        return back()->with('success', 'Catatan transaksi berhasil disimpan.');
    }

    public function updateFees(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'biaya_tambahan' => ['required', 'integer', 'min:0'],
            'catatan_biaya_tambahan' => ['nullable', 'string', 'max:500'],
            'biaya_admin' => ['required', 'integer', 'min:0'],
        ]);

        try {
            $this->bookingService->updateFees(
                booking: $booking,
                biayaTambahan: (int) $data['biaya_tambahan'],
                catatanBiayaTambahan: $data['catatan_biaya_tambahan'] ?? null,
                biayaAdmin: (int) $data['biaya_admin'],
                actor: $request->user(),
            );
        } catch (BookingRuleException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        return back()->with('success', 'Biaya tambahan & biaya admin diperbarui.');
    }

    public function updateDeposit(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'deposit_nominal' => ['required', 'integer', 'min:0'],
            'deposit_status' => ['required', Rule::enum(DepositStatus::class)],
            'deposit_catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $this->bookingService->updateDeposit(
            booking: $booking,
            depositNominal: (int) $data['deposit_nominal'],
            status: DepositStatus::from($data['deposit_status']),
            catatan: $data['deposit_catatan'] ?? null,
            actor: $request->user(),
        );

        return back()->with('success', 'Status jaminan kerusakan diperbarui.');
    }

    public function reschedule(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'checkin_date' => ['required', 'date'],
            'checkout_date' => ['required', 'date', 'after:checkin_date'],
        ]);

        try {
            $res = $this->bookingService->reschedule(
                booking: $booking,
                newCheckin: Carbon::parse($data['checkin_date'], PricingService::TZ),
                newCheckout: Carbon::parse($data['checkout_date'], PricingService::TZ),
                actor: $request->user(),
            );
        } catch (BookingConflictException|BookingRuleException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        $diff = $res['price_diff'];
        $msg = 'Reschedule berhasil tanpa mengubah kode booking.';
        if ($diff > 0) {
            $msg .= ' Kekurangan tagihan Rp '.number_format($diff, 0, ',', '.').'.';
        } elseif ($diff < 0) {
            $msg .= ' Kelebihan dana Rp '.number_format(abs($diff), 0, ',', '.').' dapat dicatat sebagai refund.';
        }

        return back()->with('success', $msg);
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'cancelled_by' => ['required', Rule::in(['tamu', 'pengelola'])],
            'alasan' => ['required', 'string', 'min:3', 'max:500'],
            'custom_refund_nominal' => ['nullable', 'integer', 'min:0'],
        ]);

        try {
            $this->bookingService->cancel(
                booking: $booking,
                actor: $request->user(),
                alasan: $data['alasan'],
                cancelledByHost: $data['cancelled_by'] === 'pengelola',
                customRefundNominal: $request->filled('custom_refund_nominal') ? (int) $data['custom_refund_nominal'] : null,
            );
        } catch (BookingRuleException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        return back()->with('success', 'Booking dibatalkan dan tanggal yang terkunci telah dilepas.');
    }

    public function checkin(Request $request, Booking $booking): RedirectResponse
    {
        return $this->simpleTransition($request, $booking, BookingStatus::CheckIn, 'Tamu ditandai sudah Check-in.');
    }

    public function complete(Request $request, Booking $booking): RedirectResponse
    {
        return $this->simpleTransition($request, $booking, BookingStatus::Selesai, 'Booking ditandai Selesai.');
    }

    public function expire(Request $request, Booking $booking): RedirectResponse
    {
        return $this->simpleTransition($request, $booking, BookingStatus::Kedaluwarsa, 'Booking ditandai Kedaluwarsa.');
    }

    public function updateInternalNote(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate(['catatan_internal' => ['nullable', 'string', 'max:2000']]);
        $oldNote = trim((string) ($booking->catatan_internal ?? ''));
        $newNote = trim((string) ($data['catatan_internal'] ?? ''));

        $booking->update(['catatan_internal' => $newNote !== '' ? $newNote : null]);

        $this->logger->log(
            aksi: 'update_internal_note',
            entitas: 'booking',
            entitasId: $booking->id,
            before: $oldNote !== '' ? ['catatan_internal' => $oldNote] : null,
            after: [
                'kode_booking' => $booking->kode_booking ?: $booking->draft_token,
                'catatan_internal' => $newNote !== '' ? $newNote : '(Dikosongkan)',
            ],
            actor: $request->user(),
        );

        return back()->with('success', 'Catatan internal disimpan.');
    }

    public function waTemplate(Request $request, Booking $booking, string $code): JsonResponse
    {
        if (! preg_match('/^b([1-9]|1[0-2])$/i', $code)) {
            return response()->json(['message' => 'Kode template tidak valid.'], 422);
        }

        $message = $this->wa->renderAdminTemplate($booking, $code, [
            'alternatif' => $request->query('alternatif'),
            'catatan_selisih' => $request->query('catatan_selisih'),
            'alasan' => $request->query('alasan'),
        ]);

        $this->logger->log(
            aksi: 'followup_wa_client',
            entitas: 'booking',
            entitasId: $booking->id,
            after: [
                'kode_booking' => $booking->kode_booking ?: $booking->draft_token,
                'tamu' => $booking->displayGuestName(),
                'template_label' => ActivityLogFormatter::waTemplateLabel($code),
            ],
            actor: $request->user(),
            request: $request,
        );

        return response()->json([
            'code' => strtolower($code),
            'message' => $message,
            'wa_url' => $this->wa->buildWaUrl($booking->displayGuestWa(), $message),
        ]);
    }

    public function destroy(Booking $booking): RedirectResponse
    {
        Gate::authorize('delete', $booking);

        if ($booking->status->locksDates()) {
            return back()->withErrors(['booking' => 'Batalkan booking terlebih dahulu sebelum menghapus data.']);
        }

        $booking->delete();

        return redirect()->route('admin.bookings.index')->with('success', 'Booking berhasil dihapus.');
    }

    private function simpleTransition(Request $request, Booking $booking, BookingStatus $target, string $message): RedirectResponse
    {
        try {
            $this->bookingService->transitionSimpleStatus($booking, $target, $request->user());
        } catch (BookingRuleException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        return back()->with('success', $message);
    }
}
