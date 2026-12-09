export function registerAdminShell(Alpine) {
    Alpine.data('adminShell', (initialConfig = {}) => ({
        sidebarOpen: false,
        sidebarCollapsed: document.documentElement.classList.contains('admin-sidebar-collapsed'),
        navLoading: false,
        navProgress: 0,
        isOwner: Boolean(initialConfig.isOwner),

        tourOpen: false,
        tourStep: 0,
        tourSteps: [],
        spotRect: { top: 0, left: 0, width: 0, height: 0, visible: false },
        popoverStyle: 'top: 50%; left: 50%; transform: translate(-50%, -50%);',
        repositionHandler: null,

        init() {
            const routes = initialConfig.routes || {};
            const allSteps = [
                {
                    key: 'dashboard',
                    route: routes.dashboard || '/admin',
                    targetSelector: '[data-tour="dashboard-metrics"]',
                    navSelector: '[data-tour="nav-dashboard"]',
                    title: 'Ringkasan Operasional Harian',
                    badge: 'Menu Ringkasan',
                    summary: 'Di sini Anda melihat angka booking menunggu bayar, jadwal check-in hari ini, okupansi bulan berjalan, serta daftar tindakan cepat pengelola.',
                    tips: [
                        'Gunakan tombol "+ Buat Booking Manual" atau "+ Tambah Villa" di kanan atas untuk aksi cepat.',
                        'Angka badge merah pada menu Ringkasan di sidebar menunjukkan total tugas yang butuh tindak lanjut.',
                    ],
                },
                {
                    key: 'bookings',
                    route: routes.bookingCreate || '/admin/bookings/create',
                    targetSelector: '[data-tour="manual-booking-calendar"]',
                    navSelector: '[data-tour="nav-bookings"]',
                    title: 'Booking Manual & Kalender Anti-Bentrok',
                    badge: 'Menu Booking',
                    summary: 'Saat menerima pesanan via telepon atau WhatsApp langsung, pilih unit villa lalu klik tanggal check-in dan check-out di kalender 2 bulan ini.',
                    tips: [
                        'Tanggal bertanda BLOK (perawatan) atau ISI otomatis terkunci agar admin tidak salah input.',
                        'Total tagihan, batas kapasitas tamu, dan tombol DP Standar / Lunas 100% terhitung otomatis di kolom kanan.',
                    ],
                },
                {
                    key: 'calendar',
                    route: routes.calendar || '/admin/kalender',
                    targetSelector: '[data-tour="calendar-board"]',
                    navSelector: '[data-tour="nav-calendar"]',
                    title: 'Kalender Blok Perawatan & Harga Musiman',
                    badge: 'Menu Kalender Villa',
                    summary: 'Klik tanggal awal lalu tanggal akhir langsung di papan kalender untuk memblokir jadwal perawatan unit atau menetapkan tarif khusus libur/Nataru.',
                    tips: [
                        'Semua blokir dan override harga langsung berlaku di halaman publik dan form Booking Manual.',
                        'Ganti unit villa lewat pilihan di pojok kanan atas untuk memeriksa jadwal masing-masing villa.',
                    ],
                },
                {
                    key: 'villas',
                    route: routes.villas || '/admin/villas',
                    targetSelector: '[data-tour="villas-header"]',
                    navSelector: '[data-tour="nav-villas"]',
                    title: 'Kelola Unit Villa, Harga & Galeri Foto',
                    badge: 'Menu Villa, Harga & Ulasan',
                    summary: 'Tambah unit villa baru, atur tarif weekday/weekend, kapasitas tamu, fasilitas, titik peta, FAQ interaktif, hingga galeri foto WebP.',
                    tips: [
                        'Klik "+ Tambah Villa" untuk mencoba form Tambah Villa baru yang sudah dilengkapi peta & pratinjau langsung.',
                        'Setelah villa dibuat, Anda bisa langsung mengunggah banyak foto sekaligus dan memilih foto sampul utama.',
                    ],
                },
                {
                    key: 'guests',
                    route: routes.guests || '/admin/guests',
                    targetSelector: '[data-tour="guests-header"]',
                    navSelector: '[data-tour="nav-guests"]',
                    title: 'Direktori Tamu, Status Warna & Verifikasi KTP',
                    badge: 'Menu Tamu & KTP',
                    summary: 'Cek profil tamu, riwayat check-in/out, status pembayaran berwarna (Hijau sukses, Kuning menunggu, Abu-abu draft, Merah batal), serta dokumen KTP.',
                    tips: [
                        'Dokumen KTP disimpan privat terenkripsi dan setiap akses tercatat otomatis di Log Aktivitas.',
                        'Gunakan kotak pencarian untuk menemukan tamu berdasarkan nama, nomor WA, atau kota asal.',
                    ],
                },
                ...(this.isOwner ? [{
                    key: 'settings',
                    route: routes.settings || '/admin/settings',
                    targetSelector: '[data-tour="settings-brand"]',
                    navSelector: '[data-tour="nav-settings"]',
                    title: 'Pengaturan Logo, Rekening, Peta & Sosmed',
                    badge: 'Menu Pengaturan Situs (Owner)',
                    summary: 'Khusus Owner: unggah logo versi gelap & terang, favicon, kelola banyak rekening transfer bank, tandai titik lokasi di peta, dan lengkapi tautan media sosial.',
                    tips: [
                        'Logo gelap tampil di latar terang (header publik), sedangkan logo terang tampil di sidebar gelap & login.',
                        'Tautan Instagram, Facebook, X, TikTok, dan YouTube yang diisi akan langsung muncul di footer situs.',
                    ],
                }] : []),
                {
                    key: 'tutorial',
                    route: routes.tutorial || '/admin/tutorial',
                    targetSelector: '[data-tour="nav-tutorial"]',
                    navSelector: '[data-tour="nav-tutorial"]',
                    title: 'Pusat Panduan & Selesai Tur!',
                    badge: 'Menu Panduan & Tur',
                    summary: 'Tur cepat selesai! Kapan saja staf baru atau admin butuh panduan alur kerja, buka menu Panduan & Tur di bagian paling bawah sidebar atau klik Tur Interaktif di header.',
                    tips: [
                        'Gunakan tombol collapse di kiri atas untuk memperkecil sidebar menjadi mode ikon secara halus.',
                        'Semua perubahan tersimpan otomatis dan langsung sinkron dengan website publik.',
                    ],
                },
            ];

            this.tourSteps = allSteps;

            // Tampilkan progress bar halus saat berpindah halaman via link internal admin
            document.addEventListener('click', (event) => {
                const anchor = event.target.closest('a[href]');
                if (!anchor) return;
                if (anchor.target === '_blank' || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
                const href = anchor.getAttribute('href') || '';
                if (!href || href.startsWith('#') || href.startsWith('javascript:')) return;
                try {
                    const url = new URL(anchor.href, window.location.origin);
                    if (url.origin === window.location.origin && url.pathname !== window.location.pathname) {
                        this.triggerNavBar();
                    }
                } catch {
                    // Abaikan URL tidak valid
                }
            });

            // Lanjutkan tur lintas halaman jika sedang aktif di sessionStorage
            try {
                const params = new URLSearchParams(window.location.search);
                if (params.get('tour') === '1') {
                    this.startTour(0);
                    return;
                }
                if (window.sessionStorage.getItem('vd_tour_active') === '1') {
                    const savedStep = Number(window.sessionStorage.getItem('vd_tour_step') || 0);
                    const safeIdx = Math.max(0, Math.min(this.tourSteps.length - 1, savedStep));
                    this.tourStep = safeIdx;
                    this.tourOpen = true;
                    this.bindTourListeners();
                    this.$nextTick(() => {
                        setTimeout(() => this.focusCurrentStepTarget(), 140);
                    });
                }
            } catch {
                // Abaikan jika sessionStorage tidak tersedia
            }
        },

        triggerNavBar() {
            this.navLoading = true;
            this.navProgress = 35;
            setTimeout(() => {
                if (this.navLoading) this.navProgress = 78;
            }, 90);
        },

        toggleDesktopSidebar() {
            this.sidebarCollapsed = !this.sidebarCollapsed;
            document.documentElement.classList.toggle('admin-sidebar-collapsed', this.sidebarCollapsed);
            try {
                window.localStorage.setItem('vd_admin_sidebar_collapsed', this.sidebarCollapsed ? '1' : '0');
            } catch {
                // Abaikan jika storage diblokir browser
            }
            if (this.tourOpen) {
                setTimeout(() => this.positionTourOverlay(), 310);
            }
        },

        startTour(step = 0) {
            const safeIdx = Math.max(0, Math.min(this.tourSteps.length - 1, Number(step || 0)));
            this.sidebarOpen = false;
            this.goToTourStep(safeIdx);
        },

        goToTourStep(idx) {
            const safeIdx = Math.max(0, Math.min(this.tourSteps.length - 1, idx));
            const step = this.tourSteps[safeIdx];
            if (!step) return;

            try {
                window.sessionStorage.setItem('vd_tour_active', '1');
                window.sessionStorage.setItem('vd_tour_step', String(safeIdx));
            } catch {
                // Abaikan
            }

            const targetPath = new URL(step.route, window.location.origin).pathname.replace(/\/+$/, '') || '/';
            const currentPath = window.location.pathname.replace(/\/+$/, '') || '/';

            if (targetPath !== currentPath) {
                this.triggerNavBar();
                window.location.href = step.route;
                return;
            }

            this.tourStep = safeIdx;
            this.tourOpen = true;
            this.bindTourListeners();
            this.$nextTick(() => {
                setTimeout(() => this.focusCurrentStepTarget(), 80);
            });
        },

        nextTour() {
            if (this.tourStep < this.tourSteps.length - 1) {
                this.goToTourStep(this.tourStep + 1);
            } else {
                this.closeTour();
            }
        },

        prevTour() {
            if (this.tourStep > 0) {
                this.goToTourStep(this.tourStep - 1);
            }
        },

        closeTour() {
            this.tourOpen = false;
            this.spotRect.visible = false;
            this.unbindTourListeners();
            try {
                window.sessionStorage.removeItem('vd_tour_active');
                window.sessionStorage.removeItem('vd_tour_step');
            } catch {
                // Abaikan
            }
        },

        bindTourListeners() {
            if (this.repositionHandler) return;
            this.repositionHandler = () => {
                if (this.tourOpen) this.positionTourOverlay();
            };
            window.addEventListener('resize', this.repositionHandler, { passive: true });
            window.addEventListener('scroll', this.repositionHandler, { passive: true });
        },

        unbindTourListeners() {
            if (!this.repositionHandler) return;
            window.removeEventListener('resize', this.repositionHandler);
            window.removeEventListener('scroll', this.repositionHandler);
            this.repositionHandler = null;
        },

        findTargetElement() {
            const step = this.currentTourStep;
            if (!step) return null;

            const isDesktop = window.innerWidth >= 1024;
            let el = step.targetSelector ? document.querySelector(step.targetSelector) : null;

            // Di mobile, jika target berada di dalam sidebar yang tersembunyi, buka sidebar atau fallback ke header utama
            if (el && el.closest('aside') && !isDesktop) {
                el = document.querySelector('main h1') || document.querySelector('main');
            }

            if (!el && isDesktop && step.navSelector) {
                el = document.querySelector(step.navSelector);
            }

            return el;
        },

        focusCurrentStepTarget() {
            const step = this.currentTourStep;
            if (!step) return;

            // Jika target berada di sidebar desktop dan sidebar sedang diperkecil, lebarkan otomatis agar teks menu terbaca
            const rawEl = step.targetSelector ? document.querySelector(step.targetSelector) : null;
            if (rawEl && rawEl.closest('aside') && window.innerWidth >= 1024 && this.sidebarCollapsed) {
                this.sidebarCollapsed = false;
                document.documentElement.classList.remove('admin-sidebar-collapsed');
                try {
                    window.localStorage.setItem('vd_admin_sidebar_collapsed', '0');
                } catch {}
                setTimeout(() => this.focusCurrentStepTarget(), 300);
                return;
            }

            const el = this.findTargetElement();
            if (!el) {
                this.spotRect.visible = false;
                this.popoverStyle = 'top: 50%; left: 50%; transform: translate(-50%, -50%);';
                return;
            }

            const rect = el.getBoundingClientRect();
            const isInSidebar = Boolean(el.closest('aside'));
            if (!isInSidebar && (rect.top < 72 || rect.bottom > window.innerHeight - 60)) {
                el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                setTimeout(() => this.positionTourOverlay(), 360);
            } else {
                this.positionTourOverlay();
                requestAnimationFrame(() => this.positionTourOverlay());
            }
        },

        positionTourOverlay() {
            const el = this.findTargetElement();
            if (!el) {
                this.spotRect.visible = false;
                this.popoverStyle = 'top: 50%; left: 50%; transform: translate(-50%, -50%); width: min(372px, calc(100vw - 24px));';
                return;
            }

            const rect = el.getBoundingClientRect();
            const pad = 8;
            const maxSpotH = Math.min(rect.height + pad * 2, window.innerHeight * 0.42);
            const top = Math.max(10, rect.top - pad);
            const left = Math.max(10, rect.left - pad);
            const width = Math.min(window.innerWidth - left - 10, rect.width + pad * 2);
            const height = Math.min(window.innerHeight - top - 10, maxSpotH);

            this.spotRect = { top, left, width, height, visible: true };

            const popEl = document.querySelector('.admin-tour-popover');
            const popW = Math.min(372, window.innerWidth - 24);
            const measuredH = popEl && popEl.offsetHeight > 120 ? popEl.offsetHeight : 380;
            const popH = Math.min(measuredH, window.innerHeight - 24);
            const margin = 14;

            let popTop;
            let popLeft;

            // Jika highlight ada di sidebar kiri desktop, tampilkan kartu penjelasan tepat di sebelah kanannya
            if (el.closest('aside') && window.innerWidth >= 1024 && (left + width + margin + popW <= window.innerWidth - 12)) {
                popLeft = left + width + margin;
                popTop = top - 12;
            } else if (top + height + margin + popH <= window.innerHeight - 12) {
                // Taruh di bawah area highlight bila muat penuh di viewport
                popTop = top + height + margin;
                popLeft = left;
            } else if (top - margin - popH >= 12) {
                // Taruh di atas area highlight
                popTop = top - margin - popH;
                popLeft = left;
            } else {
                // Pojok kanan bawah yang selalu terjaga di dalam layar
                popTop = window.innerHeight - popH - 16;
                popLeft = window.innerWidth - popW - 16;
            }

            // Clamp ketat agar tombol "Ke Menu Berikutnya ->" tidak pernah terpotong di bawah layar
            popTop = Math.max(12, Math.min(window.innerHeight - popH - 12, popTop));
            popLeft = Math.max(12, Math.min(window.innerWidth - popW - 12, popLeft));

            this.popoverStyle = `top: ${Math.round(popTop)}px; left: ${Math.round(popLeft)}px; width: ${Math.round(popW)}px;`;
        },

        get currentTourStep() {
            return this.tourSteps[this.tourStep] || this.tourSteps[0] || null;
        },

        isTourTarget(key) {
            return this.tourOpen && this.currentTourStep?.key === key;
        },

        get nextButtonLabel() {
            if (this.tourStep >= this.tourSteps.length - 1) return 'Selesai Tur';
            const nextStep = this.tourSteps[this.tourStep + 1];
            const nextPath = new URL(nextStep.route, window.location.origin).pathname.replace(/\/+$/, '');
            const curPath = window.location.pathname.replace(/\/+$/, '');
            return nextPath !== curPath ? 'Ke Menu Berikutnya →' : 'Lanjut →';
        },
    }));
}
