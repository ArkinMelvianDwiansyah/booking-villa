<?php

namespace App\Support;

use App\Models\ActivityLog;

class ActivityLogFormatter
{
    /**
     * Daftar kategori log untuk filter & badge UI.
     *
     * @return array<string, string>
     */
    public static function categories(): array
    {
        return [
            'booking' => 'Booking',
            'payment' => 'Pembayaran',
            'followup' => 'Follow-Up WA',
            'villa' => 'Villa & Foto',
            'amenity' => 'Fasilitas',
            'document' => 'Dokumen KTP',
            'guest' => 'Data Tamu',
            'auth' => 'Autentikasi',
            'setting' => 'Pengaturan',
        ];
    }

    /**
     * Daftar prefix/aksi per kategori untuk query filter database.
     *
     * @return array<string, list<string>>
     */
    public static function categoryActions(): array
    {
        return [
            'booking' => [
                'create_public_draft',
                'create_manual_booking',
                'set_waiting_payment',
                'issue_booking_code',
                'update_fees',
                'update_deposit',
                'reschedule',
                'cancel_booking',
                'transition_check_in',
                'transition_selesai',
                'transition_kedaluwarsa',
                'update_internal_note',
            ],
            'payment' => [
                'confirm_dp',
                'record_payment',
                'view_payment_proof',
            ],
            'followup' => [
                'followup_wa_client',
            ],
            'villa' => [
                'create_villa',
                'update_villa',
                'delete_villa',
                'upload_villa_photos',
                'create_price_override',
                'create_date_block',
                'delete_date_block',
            ],
            'amenity' => [
                'create_amenity',
                'update_amenity',
                'delete_amenity',
            ],
            'document' => [
                'upload_ktp',
                'view_ktp',
                'delete_ktp',
                'upload_lainnya',
                'view_lainnya',
                'delete_lainnya',
            ],
            'guest' => [
                'update_guest',
            ],
            'auth' => [
                'admin_login',
                'admin_logout',
                'create_user',
                'update_user',
            ],
            'setting' => [
                'update_settings',
            ],
        ];
    }

    /**
     * Daftar label template WA Admin -> Tamu (`b1` s.d. `b12`).
     */
    public static function waTemplateLabel(string $code): string
    {
        return match (strtolower($code)) {
            'b1' => 'B1 · Info Ketersediaan & Rekening DP',
            'b2' => 'B2 · Tanggal Penuh & Opsi Alternatif',
            'b3' => 'B3 · Pengingat Batas Waktu DP',
            'b4' => 'B4 · Konfirmasi DP & Kode Booking',
            'b5' => 'B5 · Pengingat Pelunasan H-7',
            'b6' => 'B6 · Konfirmasi Pelunasan Lunas',
            'b7' => 'B7 · Pengingat Check-in & Permintaan KTP',
            'b8' => 'B8 · Panduan Check-in & Lokasi Villa',
            'b9' => 'B9 · Konfirmasi Reschedule',
            'b10' => 'B10 · Konfirmasi Pembatalan & Refund',
            'b11' => 'B11 · Ucapan Terima Kasih & Minta Ulasan',
            'b12' => 'B12 · Info Pengembalian Deposit',
            default => strtoupper($code),
        };
    }

    /**
     * Mengubah baris ActivityLog mentah menjadi struktur tampilan yang rapi dan manusiawi.
     *
     * @return array{
     *   category: string,
     *   category_label: string,
     *   badge_class: string,
     *   title: string,
     *   entity_label: string,
     *   entity_url: ?string,
     *   summary: string,
     *   details: list<array{label: string, value: string, before: ?string}>
     * }
     */
    public static function format(ActivityLog $log): array
    {
        $meta = self::resolveActionMeta($log->aksi);
        $entityLabel = self::resolveEntityLabel($log->entitas, $log->entitas_id);
        $entityUrl = self::resolveEntityUrl($log->entitas, $log->entitas_id, $log->aksi);
        $details = self::extractDetails($log->perubahan);
        $summary = self::buildSummary($log, $details);

        return [
            'category' => $meta['category'],
            'category_label' => self::categories()[$meta['category']] ?? ucfirst($meta['category']),
            'badge_class' => $meta['badge'],
            'title' => $meta['title'],
            'entity_label' => $entityLabel,
            'entity_url' => $entityUrl,
            'summary' => $summary,
            'details' => $details,
        ];
    }

    /**
     * @return array{category: string, title: string, badge: string}
     */
    private static function resolveActionMeta(string $aksi): array
    {
        return match ($aksi) {
            'create_public_draft' => ['category' => 'booking', 'title' => 'Order Draft Baru (Web Publik)', 'badge' => 'bg-amber-50 text-amber-800 border-amber-200'],
            'create_manual_booking' => ['category' => 'booking', 'title' => 'Buat Booking Manual', 'badge' => 'bg-emerald-50 text-emerald-800 border-emerald-200'],
            'set_waiting_payment' => ['category' => 'booking', 'title' => 'Tetapkan Menunggu Pembayaran DP', 'badge' => 'bg-amber-50 text-amber-800 border-amber-200'],
            'issue_booking_code' => ['category' => 'booking', 'title' => 'Terbitkan Kode Booking', 'badge' => 'bg-emerald-50 text-emerald-800 border-emerald-200'],
            'update_fees' => ['category' => 'booking', 'title' => 'Perbarui Biaya Tambahan / Admin', 'badge' => 'bg-slate-100 text-slate-700 border-slate-200'],
            'update_deposit' => ['category' => 'booking', 'title' => 'Perbarui Status Deposit Kerusakan', 'badge' => 'bg-sky-50 text-sky-800 border-sky-200'],
            'reschedule' => ['category' => 'booking', 'title' => 'Reschedule Jadwal Menginap', 'badge' => 'bg-indigo-50 text-indigo-800 border-indigo-200'],
            'cancel_booking' => ['category' => 'booking', 'title' => 'Batalkan Booking & Lepas Tanggal', 'badge' => 'bg-rose-50 text-rose-800 border-rose-200'],
            'transition_check_in' => ['category' => 'booking', 'title' => 'Tandai Tamu Check-in', 'badge' => 'bg-sky-50 text-sky-800 border-sky-200'],
            'transition_selesai' => ['category' => 'booking', 'title' => 'Tandai Booking Selesai', 'badge' => 'bg-emerald-50 text-emerald-800 border-emerald-200'],
            'transition_kedaluwarsa' => ['category' => 'booking', 'title' => 'Tandai Booking Kedaluwarsa', 'badge' => 'bg-slate-100 text-slate-700 border-slate-200'],
            'update_internal_note' => ['category' => 'booking', 'title' => 'Simpan Catatan Internal Booking', 'badge' => 'bg-slate-100 text-slate-700 border-slate-200'],

            'confirm_dp' => ['category' => 'payment', 'title' => 'Konfirmasi DP & Kunci Tanggal', 'badge' => 'bg-emerald-50 text-emerald-800 border-emerald-200'],
            'record_payment' => ['category' => 'payment', 'title' => 'Catat Pembayaran / Mutasi', 'badge' => 'bg-teal-50 text-teal-800 border-teal-200'],
            'view_payment_proof' => ['category' => 'payment', 'title' => 'Buka Bukti Transfer Terenkripsi', 'badge' => 'bg-amber-50 text-amber-800 border-amber-200'],

            'followup_wa_client' => ['category' => 'followup', 'title' => 'Follow-Up Client via WhatsApp', 'badge' => 'bg-green-50 text-green-800 border-green-200'],

            'create_villa' => ['category' => 'villa', 'title' => 'Tambah Unit Villa Baru', 'badge' => 'bg-emerald-50 text-emerald-800 border-emerald-200'],
            'update_villa' => ['category' => 'villa', 'title' => 'Perbarui Data Villa', 'badge' => 'bg-sky-50 text-sky-800 border-sky-200'],
            'delete_villa' => ['category' => 'villa', 'title' => 'Hapus Unit Villa', 'badge' => 'bg-rose-50 text-rose-800 border-rose-200'],
            'upload_villa_photos' => ['category' => 'villa', 'title' => 'Unggah Foto Villa (WebP)', 'badge' => 'bg-teal-50 text-teal-800 border-teal-200'],
            'create_price_override' => ['category' => 'villa', 'title' => 'Tambah Harga Khusus / Musiman', 'badge' => 'bg-amber-50 text-amber-800 border-amber-200'],
            'create_date_block' => ['category' => 'villa', 'title' => 'Blokir Tanggal Villa', 'badge' => 'bg-orange-50 text-orange-800 border-orange-200'],
            'delete_date_block' => ['category' => 'villa', 'title' => 'Hapus Blokir Tanggal Villa', 'badge' => 'bg-slate-100 text-slate-700 border-slate-200'],

            'create_amenity' => ['category' => 'amenity', 'title' => 'Tambah Fasilitas Villa', 'badge' => 'bg-emerald-50 text-emerald-800 border-emerald-200'],
            'update_amenity' => ['category' => 'amenity', 'title' => 'Perbarui Fasilitas Villa', 'badge' => 'bg-sky-50 text-sky-800 border-sky-200'],
            'delete_amenity' => ['category' => 'amenity', 'title' => 'Hapus Fasilitas Villa', 'badge' => 'bg-rose-50 text-rose-800 border-rose-200'],

            'upload_ktp' => ['category' => 'document', 'title' => 'Unggah & Enkripsi KTP Tamu', 'badge' => 'bg-indigo-50 text-indigo-800 border-indigo-200'],
            'view_ktp' => ['category' => 'document', 'title' => 'Audit Akses Dokumen KTP', 'badge' => 'bg-rose-50 text-rose-800 border-rose-200'],
            'delete_ktp' => ['category' => 'document', 'title' => 'Hapus Permanen Dokumen KTP', 'badge' => 'bg-rose-50 text-rose-800 border-rose-200'],
            'upload_lainnya' => ['category' => 'document', 'title' => 'Unggah Dokumen Tamu Lainnya', 'badge' => 'bg-indigo-50 text-indigo-800 border-indigo-200'],
            'view_lainnya' => ['category' => 'document', 'title' => 'Buka Dokumen Tamu Lainnya', 'badge' => 'bg-amber-50 text-amber-800 border-amber-200'],
            'delete_lainnya' => ['category' => 'document', 'title' => 'Hapus Dokumen Tamu Lainnya', 'badge' => 'bg-rose-50 text-rose-800 border-rose-200'],

            'update_guest' => ['category' => 'guest', 'title' => 'Perbarui Profil Data Tamu', 'badge' => 'bg-sky-50 text-sky-800 border-sky-200'],

            'admin_login' => ['category' => 'auth', 'title' => 'Login Dashboard Admin', 'badge' => 'bg-slate-100 text-slate-700 border-slate-200'],
            'admin_logout' => ['category' => 'auth', 'title' => 'Logout Dashboard Admin', 'badge' => 'bg-slate-100 text-slate-600 border-slate-200'],
            'create_user' => ['category' => 'auth', 'title' => 'Tambah Akun Pengelola', 'badge' => 'bg-indigo-50 text-indigo-800 border-indigo-200'],
            'update_user' => ['category' => 'auth', 'title' => 'Perbarui Akun Pengelola', 'badge' => 'bg-sky-50 text-sky-800 border-sky-200'],

            'update_settings' => ['category' => 'setting', 'title' => 'Perbarui Pengaturan Situs', 'badge' => 'bg-slate-100 text-slate-700 border-slate-200'],
            default => ['category' => 'booking', 'title' => ucwords(str_replace('_', ' ', $aksi)), 'badge' => 'bg-slate-100 text-slate-700 border-slate-200'],
        };
    }

    private static function resolveEntityLabel(string $entitas, ?int $id): string
    {
        $base = match ($entitas) {
            'booking' => 'Booking',
            'villa' => 'Villa',
            'amenity' => 'Fasilitas',
            'guest' => 'Tamu',
            'guest_document' => 'Dokumen Tamu',
            'payment' => 'Pembayaran',
            'user' => 'Pengguna',
            'setting' => 'Pengaturan',
            default => ucwords(str_replace('_', ' ', $entitas)),
        };

        return $id ? "{$base} #{$id}" : $base;
    }

    private static function resolveEntityUrl(string $entitas, ?int $id, string $aksi): ?string
    {
        if (str_starts_with($aksi, 'delete_')) {
            return null;
        }

        try {
            return match ($entitas) {
                'booking' => $id ? route('admin.bookings.show', $id) : route('admin.bookings.index'),
                'villa' => $id ? route('admin.villas.edit', $id) : route('admin.villas.index'),
                'guest' => $id ? route('admin.guests.show', $id) : route('admin.guests.index'),
                'amenity' => route('admin.amenities.index'),
                'setting' => route('admin.settings.edit'),
                default => null,
            };
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>|null  $perubahan
     * @return list<array{label: string, value: string, before: ?string}>
     */
    private static function extractDetails(?array $perubahan): array
    {
        if (! is_array($perubahan) || $perubahan === []) {
            return [];
        }

        $before = is_array($perubahan['before'] ?? null) ? $perubahan['before'] : [];
        $after = is_array($perubahan['after'] ?? null) ? $perubahan['after'] : [];

        // Jika perubahan tidak memakai struktur before/after, pakai langsung sebagai after
        if (! array_key_exists('before', $perubahan) && ! array_key_exists('after', $perubahan)) {
            $after = $perubahan;
        }

        $keys = array_values(array_unique(array_merge(array_keys($before), array_keys($after))));
        $items = [];

        foreach ($keys as $key) {
            $hasBefore = array_key_exists($key, $before) && $before[$key] !== null && $before[$key] !== '';
            $hasAfter = array_key_exists($key, $after) && $after[$key] !== null && $after[$key] !== '';

            if (! $hasBefore && ! $hasAfter) {
                continue;
            }

            $formattedBefore = $hasBefore ? self::formatFieldValue((string) $key, $before[$key]) : null;
            $formattedAfter = $hasAfter ? self::formatFieldValue((string) $key, $after[$key]) : null;

            if ($formattedBefore !== null && $formattedAfter !== null && $formattedBefore === $formattedAfter) {
                $items[] = [
                    'label' => self::formatFieldLabel((string) $key),
                    'value' => $formattedAfter,
                    'before' => null,
                ];
                continue;
            }

            $items[] = [
                'label' => self::formatFieldLabel((string) $key),
                'value' => $formattedAfter ?? $formattedBefore ?? '-',
                'before' => ($formattedBefore !== null && $formattedAfter !== null) ? $formattedBefore : null,
            ];
        }

        return $items;
    }

    /**
     * @param  list<array{label: string, value: string, before: ?string}>  $details
     */
    private static function buildSummary(ActivityLog $log, array $details): string
    {
        if ($details === []) {
            return match ($log->aksi) {
                'admin_login' => 'Berhasil masuk ke dashboard operasional.',
                'admin_logout' => 'Keluar dari sesi dashboard admin.',
                'update_settings' => 'Konfigurasi operasional, rekening, atau template WA diperbarui.',
                default => 'Aksi tercatat oleh sistem.',
            };
        }

        $parts = [];
        foreach (array_slice($details, 0, 3) as $item) {
            if ($item['before'] !== null) {
                $parts[] = "{$item['label']}: {$item['before']} → {$item['value']}";
            } else {
                $parts[] = "{$item['label']}: {$item['value']}";
            }
        }

        return implode(' · ', $parts);
    }

    private static function formatFieldLabel(string $key): string
    {
        return match ($key) {
            'nama' => 'Nama',
            'villa', 'villa_nama' => 'Villa',
            'villa_id' => 'ID Villa',
            'booking_id' => 'ID Booking',
            'guest_id' => 'ID Tamu',
            'tamu' => 'Tamu',
            'wa', 'wa_number' => 'WhatsApp',
            'email' => 'Email',
            'kota' => 'Kota',
            'kode', 'kode_booking' => 'Kode Booking',
            'draft_token' => 'ID Draft',
            'status' => 'Status',
            'status_pembayaran' => 'Status Bayar',
            'deposit_status' => 'Status Deposit',
            'jenis' => 'Jenis',
            'sumber' => 'Sumber',
            'nominal' => 'Nominal',
            'total' => 'Total Sewa',
            'dp_nominal' => 'Nominal DP',
            'harga', 'harga_weekday' => 'Harga Weekday',
            'harga_weekend' => 'Harga Weekend',
            'biaya_admin' => 'Biaya Admin',
            'biaya_tambahan' => 'Biaya Tambahan',
            'deposit_nominal' => 'Deposit',
            'refund', 'refund_nominal' => 'Refund',
            'checkin', 'checkin_date' => 'Check-in',
            'checkout', 'checkout_date' => 'Check-out',
            'tanggal_mulai' => 'Mulai',
            'tanggal_selesai' => 'Selesai',
            'malam' => 'Durasi',
            'jumlah_foto' => 'Jumlah Foto',
            'template' => 'Template WA',
            'template_label' => 'Pesan FU',
            'ikon' => 'Ikon',
            'alasan' => 'Alasan',
            'role' => 'Peran',
            'is_active' => 'Aktif',
            'password_reset' => 'Reset Password',
            'catatan_internal' => 'Isi Catatan',
            default => ucwords(str_replace('_', ' ', $key)),
        };
    }

    private static function formatFieldValue(string $key, mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }

        if (is_array($value)) {
            return implode(', ', array_map(fn ($v) => is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE), $value));
        }

        $moneyKeys = [
            'nominal', 'total', 'dp_nominal', 'harga', 'harga_weekday', 'harga_weekend',
            'biaya_admin', 'biaya_tambahan', 'deposit_nominal', 'refund', 'refund_nominal', 'price_diff',
        ];

        if (in_array($key, $moneyKeys, true) && is_numeric($value)) {
            return 'Rp '.number_format((int) $value, 0, ',', '.');
        }

        if ($key === 'malam' && is_numeric($value)) {
            return "{$value} malam";
        }

        if ($key === 'jumlah_foto' && is_numeric($value)) {
            return "{$value} foto";
        }

        if (in_array($key, ['status', 'status_pembayaran', 'deposit_status', 'jenis', 'sumber', 'role'], true)) {
            return match ((string) $value) {
                'draft' => 'Draft',
                'menunggu_pembayaran' => 'Menunggu Pembayaran',
                'terkonfirmasi' => 'Terkonfirmasi',
                'check_in' => 'Check-in',
                'selesai' => 'Selesai',
                'dibatalkan' => 'Dibatalkan',
                'kedaluwarsa' => 'Kedaluwarsa',
                'belum' => 'Belum Bayar',
                'dp' => 'DP Masuk',
                'lunas' => 'Lunas',
                'pelunasan' => 'Pelunasan',
                'deposit_masuk' => 'Deposit Masuk',
                'deposit_kembali' => 'Deposit Kembali',
                'dititipkan' => 'Dititipkan',
                'dikembalikan' => 'Dikembalikan',
                'dipotong' => 'Dipotong',
                'ktp' => 'KTP Penyewa',
                'lainnya' => 'Dokumen Lainnya',
                'web' => 'Website Publik',
                'wa' => 'WhatsApp',
                'manual' => 'Manual Admin',
                'aktif' => 'Aktif',
                'nonaktif' => 'Nonaktif',
                'owner' => 'Owner',
                'admin' => 'Admin',
                default => ucwords(str_replace('_', ' ', (string) $value)),
            };
        }

        return (string) $value;
    }
}
