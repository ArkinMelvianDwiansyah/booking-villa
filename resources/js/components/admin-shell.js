export function registerAdminShell(Alpine) {
    Alpine.data('adminShell', (initialConfig = {}) => ({
        sidebarOpen: false,
        sidebarHidden: false,
        tourOpen: false,
        tourStep: 0,
        tourSteps: [
            {
                key: 'dashboard',
                title: '1. Ringkasan Operasional',
                badge: 'Menu Ringkasan',
                summary: 'Pantau booking yang butuh tindakan cepat (konfirmasi DP, check-in/check-out hari ini, pelunasan H-7) beserta grafik pemasukan bulanan.',
                tips: [
                    'Angka badge merah pada menu Ringkasan menandakan tugas aktif yang menunggu konfirmasi admin.',
                    'Gunakan kartu tindakan cepat untuk langsung membuka detail order yang bersangkutan.',
                ],
                url: initialConfig.routes?.dashboard || '/admin',
            },
            {
                key: 'bookings',
                title: '2. Kelola Booking & Booking Manual',
                badge: 'Menu Booking',
                summary: 'Semua pesanan tamu dari halaman web maupun chat WhatsApp masuk ke sini. Untuk pesanan via telepon/WA langsung, pakai tombol "+ Booking Manual".',
                tips: [
                    'Di form Booking Manual, pilih villa dulu untuk melihat kapasitas maksimal, tarif weekday/weekend, dan kalender 2 bulan.',
                    'Tanggal yang terisi atau diblokir (perawatan) otomatis terkunci di kalender agar admin tidak salah input.',
                ],
                url: initialConfig.routes?.bookingCreate || '/admin/bookings/create',
            },
            {
                key: 'calendar',
                title: '3. Kalender Villa (Blok & Harga Musiman)',
                badge: 'Menu Kalender Villa',
                summary: 'Kelola jadwal seluruh unit villa. Klik tanggal mulai lalu tanggal selesai di kalender untuk memblokir jadwal perawatan atau memasang tarif musiman (libur/lebaran).',
                tips: [
                    'Mode "Blok Tanggal" mencegah tamu memilih tanggal tersebut baik di web publik maupun booking manual.',
                    'Mode "Override Harga" mengubah tarif malam dan minimal menginap khusus pada rentang tanggal terpilih.',
                ],
                url: initialConfig.routes?.calendar || '/admin/kalender',
            },
            {
                key: 'villas',
                title: '4. Unit Villa, Foto & Ulasan',
                badge: 'Menu Villa, Harga & Ulasan',
                summary: 'Tambah unit villa baru, atur harga weekday/weekend, kapasitas tamu, fasilitas bawaan, serta unggah galeri foto eksterior & interior.',
                tips: [
                    'Pastikan kapasitas tamu dan minimal malam diisi akurat karena menjadi acuan validasi di kalender publik dan booking manual.',
                    'Moderasi ulasan tamu yang sudah menginap agar tampil meyakinkan di halaman publik.',
                ],
                url: initialConfig.routes?.villas || '/admin/villa',
            },
            {
                key: 'guests',
                title: '5. Data Tamu, Dokumen KTP & Follow-up WA',
                badge: 'Menu Tamu & KTP',
                summary: 'Verifikasi identitas tamu, unggah atau cek dokumen KTP secara aman (akses bertanda air / audit log), serta kirim pesan follow-up WhatsApp satu klik.',
                tips: [
                    'Status pembayaran & check-in ditandai warna jelas: hijau sukses/lunas, kuning menunggu, abu-abu draft, dan merah batal.',
                    'Setiap kali admin membuka dokumen KTP sensitif, aktivitas otomatis tercatat demi keamanan data tamu.',
                ],
                url: initialConfig.routes?.guests || '/admin/tamu',
            },
            {
                key: 'settings',
                title: '6. Pengaturan Situs, Logo, Rekening & Peta',
                badge: 'Menu Pengaturan Situs (Owner)',
                summary: 'Atur identitas situs, unggah logo versi gelap & terang, tambah daftar rekening transfer bank, tandai titik lokasi di peta, serta isi akun media sosial.',
                tips: [
                    'Logo gelap tampil di header publik/kartu terang; logo terang tampil di sidebar gelap & halaman login.',
                    'Klik langsung peta untuk menentukan koordinat akurat agar tombol Google Maps di halaman Kontak sesuai lokasi.',
                ],
                url: initialConfig.routes?.settings || '/admin/pengaturan',
            },
            {
                key: 'tutorial',
                title: '7. Pusat Panduan & Staf Baru',
                badge: 'Menu Panduan & Tur (Bawah)',
                summary: 'Halaman tutorial lengkap berisi panduan langkah demi langkah dari mulai mengelola villa, melayani pemesanan, hingga menutup check-out tamu.',
                tips: [
                    'Anda dapat menekan tombol "Tur Cepat" kapan saja di pojok kanan atas untuk mengulang panduan interaktif ini.',
                    'Manfaatkan tombol "Sembunyikan Sidebar" bila ingin area kerja tabel/kalender lebih luas di layar desktop.',
                ],
                url: initialConfig.routes?.tutorial || '/admin/tutorial',
            },
        ],

        init() {
            try {
                this.sidebarHidden = window.localStorage.getItem('vd_admin_sidebar_hidden') === '1';
            } catch {
                this.sidebarHidden = false;
            }

            const params = new URLSearchParams(window.location.search);
            if (params.get('tour') === '1') {
                this.startTour(0);
            }
        },

        toggleDesktopSidebar() {
            this.sidebarHidden = !this.sidebarHidden;
            try {
                window.localStorage.setItem('vd_admin_sidebar_hidden', this.sidebarHidden ? '1' : '0');
            } catch {
                // Abaikan jika storage diblokir browser
            }
        },

        startTour(step = 0) {
            this.tourStep = Math.max(0, Math.min(this.tourSteps.length - 1, Number(step || 0)));
            this.tourOpen = true;
            this.sidebarOpen = false;
        },

        closeTour() {
            this.tourOpen = false;
        },

        nextTour() {
            if (this.tourStep < this.tourSteps.length - 1) {
                this.tourStep++;
            } else {
                this.tourOpen = false;
            }
        },

        prevTour() {
            if (this.tourStep > 0) {
                this.tourStep--;
            }
        },

        get currentTourStep() {
            return this.tourSteps[this.tourStep] || this.tourSteps[0];
        },

        isTourTarget(key) {
            return this.tourOpen && this.currentTourStep?.key === key;
        },
    }));
}
