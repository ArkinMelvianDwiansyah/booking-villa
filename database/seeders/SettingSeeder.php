<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'site_name' => 'Villa Dieng Pilihan',
            'site_tagline' => 'Sewa Villa Utuh Nyaman & Hangat di Dataran Tinggi Dieng',
            'site_logo_path' => null,
            'site_address' => 'Kawasan Wisata Dataran Tinggi Dieng, Wonosobo, Jawa Tengah',
            'wa_global' => '6289680551957',
            'instagram_url' => '',
            'bank_accounts' => json_encode([
                [
                    'bank' => 'BCA',
                    'number' => '1234567890',
                    'holder' => 'Pengelola Villa Dieng',
                ],
            ], JSON_UNESCAPED_UNICODE),

            'biaya_admin_default' => '25000',
            'dp_mode' => 'persen',
            'dp_value' => '30',
            'batas_pelunasan_hari' => '7',
            'batas_reschedule_hari' => '7',
            'batas_batal_hari' => '7',
            'kode_prefix_default' => 'DNG',

            'kebijakan_booking_md' => implode("\n", [
                '## Syarat & Ketentuan Booking',
                '- Setiap villa disewakan sebagai satu unit utuh.',
                '- Tanggal baru resmi terkunci setelah pembayaran DP diverifikasi oleh admin dan kode booking diterbitkan.',
                '- Pelunasan dilakukan paling lambat H-7 sebelum tanggal check-in (atau sesuai kesepakatan untuk booking mendadak).',
                '- Pindah tanggal (reschedule) maksimal H-7 sebelum check-in ke tanggal yang tersedia; selisih harga ditagihkan atau dikembalikan.',
                '- Pembatalan oleh tamu sampai H-7: dana sewa terbayar dikembalikan penuh dipotong biaya admin. Lewat H-7: dana hangus.',
                '- Pembatalan oleh pengelola: seluruh dana sewa yang telah dibayar dikembalikan 100%.',
            ]),
            'kebijakan_privasi_md' => implode("\n", [
                '## Kebijakan Privasi & Penyimpanan Data KTP (UU PDP)',
                '- Data identitas (nama, nomor WhatsApp, dan foto KTP penyewa) dikumpulkan untuk keperluan administrasi menginap, keamanan properti, dan kepatuhan pelaporan tamu setempat.',
                '- Foto KTP disimpan secara privat dan terenkripsi tanpa batas waktu untuk arsip operasional.',
                '- Akses dokumen dibatasi hanya bagi pengelola berwenang dan setiap akses tercatat dalam log audit.',
                '- Tamu berhak mengajukan permintaan penghapusan data KTP kapan saja dengan menghubungi nomor WhatsApp resmi pengelola (eksekusi penghapusan dilakukan oleh Owner).',
            ]),

            'telegram_enabled' => '0',
            'telegram_chat_id' => '',
            'meta_pixel_id' => '',
            'ga4_measurement_id' => '',

            // Template A: Tamu -> Admin (rapi & mudah dipindai admin di WhatsApp)
            'wa_template_guest' => implode("\n", [
                'Halo Admin, saya ingin booking villa:',
                '',
                '*DETAIL PERMINTAAN BOOKING*',
                '• ID Draft: *{draft_id}*',
                '• Villa: *{villa}*',
                '• Check-in: {checkin} (mulai {jam_checkin})',
                '• Check-out: {checkout} (maks. {jam_checkout} · {malam} malam)',
                '• Jumlah Tamu: {tamu} orang',
                '• Atas Nama: {nama}',
                '• No. WhatsApp: {wa_tamu}',
                '',
                '*ESTIMASI BIAYA*',
                '• Total Estimasi: *Rp {total}*',
                '• Estimasi DP: Rp {dp}',
                '',
                '{catatan}',
                '{catatan_kapasitas}',
                '',
                'Mohon info ketersediaan tanggal dan cara pembayarannya. Terima kasih.',
            ]),

            // Template B1 - B12: Admin -> Tamu
            'wa_template_b1' => implode("\n", [
                'Halo Kak *{nama}*, terima kasih sudah menghubungi kami (Ref: *{draft_id}*).',
                '',
                'Villa *{villa}* tersedia untuk *{checkin} ({jam_checkin}) – {checkout} ({jam_checkout})* ({malam} malam).',
                '',
                '*RINCIAN PEMBAYARAN*',
                '- Subtotal sewa: Rp {subtotal}',
                '- Biaya tambahan: Rp {biaya_tambahan}',
                '- Biaya admin: Rp {biaya_admin}',
                '- Total: *Rp {total}*',
                '- DP untuk kunci tanggal: *Rp {dp}* (paling lambat {batas_dp})',
                '',
                '*Transfer ke:*',
                '{rekening}',
                '',
                'Tanggal baru resmi terkunci setelah DP kami terima dan verifikasi. Mohon kirim bukti transfer di chat ini.',
            ]),
            'wa_template_b2' => implode("\n", [
                'Halo Kak *{nama}*, mohon maaf, villa *{villa}* untuk tanggal {checkin} – {checkout} sudah tidak tersedia.',
                '',
                'Alternatif yang tersedia: {alternatif}',
                'Jika berkenan, kami bantu atur tanggal lain atau villa lain.',
            ]),
            'wa_template_b3' => implode("\n", [
                'Terima kasih Kak *{nama}*, DP sebesar *Rp {dp}* sudah kami terima. Tanggal Anda resmi terkunci.',
                '',
                '*DETAIL BOOKING*',
                '• Kode Booking: *{kode_booking}*',
                '• Villa: {villa}',
                '• Check-in: {checkin} (mulai {jam_checkin})',
                '• Check-out: {checkout} (maks. {jam_checkout} · {malam} malam)',
                '• Sisa Pelunasan: *Rp {sisa}* (paling lambat {batas_pelunasan})',
                '',
                'Mohon simpan kode booking ini untuk ditunjukkan saat check-in.',
            ]),
            'wa_template_b4' => implode("\n", [
                'Halo Kak {nama}, pengingat untuk booking {kode_booking} di {villa}.',
                'Sisa pelunasan sebesar Rp {sisa} mohon dilunasi paling lambat {batas_pelunasan}.',
                'Transfer ke:',
                '{rekening}',
                'Mohon kirim bukti transfer di chat ini.',
            ]),
            'wa_template_b5' => implode("\n", [
                'Terima kasih Kak {nama}, pembayaran untuk booking {kode_booking} di {villa} sudah lunas.',
                'Sampai jumpa pada tanggal {checkin}.',
            ]),
            'wa_template_b6' => implode("\n", [
                'Halo Kak {nama}, besok jadwal check-in di {villa}.',
                '{info_checkin}',
                '{info_deposit}',
                'Untuk keperluan administrasi, mohon kirimkan foto KTP penyewa langsung di chat WhatsApp ini sebelum tiba. Data KTP disimpan terenkripsi dengan aman.',
                'Tunjukkan kode booking {kode_booking} saat tiba di lokasi.',
            ]),
            'wa_template_b7' => implode("\n", [
                'Halo Kak {nama}, permintaan pindah tanggal untuk booking {kode_booking} sudah kami proses.',
                'Tanggal baru: {checkin} (mulai {jam_checkin}) – {checkout} (maks. {jam_checkout}, {malam} malam).',
                '{catatan_selisih}',
                'Pengingat: pindah tanggal maksimal diproses H-7 sebelum check-in.',
            ]),
            'wa_template_b8' => implode("\n", [
                'Halo Kak {nama}, mohon maaf, pindah tanggal hanya dapat diproses paling lambat H-7 sebelum check-in. Untuk booking {kode_booking}, batas waktu tersebut sudah terlewati.',
            ]),
            'wa_template_b9' => implode("\n", [
                'Halo Kak {nama}, pembatalan booking {kode_booking} sudah kami proses.',
                'Dana yang dikembalikan sebesar Rp {refund} (dana sewa terbayar dikurangi biaya admin).',
                'Mohon kirimkan nomor rekening tujuan untuk proses pengembalian dana.',
            ]),
            'wa_template_b10' => implode("\n", [
                'Halo Kak {nama}, pembatalan booking {kode_booking} sudah kami catat.',
                'Karena sudah melewati batas H-7 sebelum check-in, dana yang telah dibayarkan tidak dapat dikembalikan sesuai kebijakan yang berlaku.',
            ]),
            'wa_template_b11' => implode("\n", [
                'Halo Kak {nama}, DP untuk {villa} ({checkin} – {checkout}) belum kami terima sampai {batas_dp}, sehingga permintaan ini kami tutup sementara.',
                'Tanggal tersebut belum terkunci. Apabila masih berminat, silakan hubungi kami kembali untuk cek ketersediaan terbaru.',
            ]),
            'wa_template_b12' => implode("\n", [
                'Halo Kak {nama}, mohon maaf sebesar-besarnya, booking {kode_booking} terpaksa kami batalkan karena {alasan}.',
                'Seluruh dana sebesar Rp {refund} akan kami kembalikan penuh. Kami juga siap membantu mencarikan alternatif tanggal atau villa lain jika berkenan.',
            ]),
        ];

        foreach ($defaults as $key => $value) {
            Setting::query()->firstOrCreate(
                ['key' => $key],
                ['value' => $value, 'is_encrypted' => false]
            );
        }

        // Token Telegram disimpan dengan flag terenkripsi (kosong sampai Owner mengisi di dashboard)
        Setting::query()->firstOrCreate(
            ['key' => 'telegram_bot_token'],
            ['value' => null, 'is_encrypted' => true]
        );
    }
}
