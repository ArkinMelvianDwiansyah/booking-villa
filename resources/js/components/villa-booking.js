export function registerVillaComponents(Alpine) {
    Alpine.data('villaGallery', (photos = []) => ({
        photos,
        activeIndex: 0,
        lightboxOpen: false,
        touchStartX: 0,

        get current() {
            return this.photos[this.activeIndex] || null;
        },

        next() {
            if (!this.photos.length) return;
            this.activeIndex = (this.activeIndex + 1) % this.photos.length;
        },

        prev() {
            if (!this.photos.length) return;
            this.activeIndex = (this.activeIndex - 1 + this.photos.length) % this.photos.length;
        },

        openLightbox(idx = null) {
            if (idx !== null) this.activeIndex = idx;
            this.lightboxOpen = true;
            document.body.classList.add('overflow-hidden');
        },

        closeLightbox() {
            this.lightboxOpen = false;
            document.body.classList.remove('overflow-hidden');
        },

        onTouchStart(e) {
            this.touchStartX = e.changedTouches[0]?.screenX || 0;
        },

        onTouchEnd(e) {
            const diff = (e.changedTouches[0]?.screenX || 0) - this.touchStartX;
            if (Math.abs(diff) > 40) {
                diff < 0 ? this.next() : this.prev();
            }
        },
    }));

    Alpine.data('lazyMap', (embedUrl) => ({
        embedUrl,
        loaded: false,
        init() {
            if (!this.embedUrl) return;
            if (!('IntersectionObserver' in window)) {
                this.loaded = true;
                return;
            }
            const observer = new IntersectionObserver(
                (entries) => {
                    if (entries.some((e) => e.isIntersecting)) {
                        this.loaded = true;
                        observer.disconnect();
                    }
                },
                { rootMargin: '250px' }
            );
            observer.observe(this.$el);
        },
    }));

    Alpine.data('villaBookingWidget', (config) => ({
        slug: config.slug,
        villaName: config.villaName,
        kapasitas: Number(config.kapasitas || 2),
        minDate: config.minDate,
        months: config.initialMonths || [],
        monthOffset: 0,
        loadingCalendar: false,
        calendarController: null,
        knownDayMap: {},

        checkin: config.prefillCheckin || '',
        checkout: config.prefillCheckout || '',
        tamu: Number(config.prefillTamu || 2),

        quote: null,
        quoteError: '',
        loadingQuote: false,
        quoteTimer: null,
        showAllNights: false,

        nama: '',
        waNumber: '',
        catatan: '',
        websiteUrl: '', // Honeypot
        submitting: false,
        formError: '',
        fieldErrors: {},

        init() {
            this.indexMonths(this.months);
            if (this.checkin && this.checkout) {
                this.fetchQuote();
            }
        },

        indexMonths(monthList) {
            for (const m of monthList) {
                for (const d of m.days || []) {
                    this.knownDayMap[d.date] = d;
                }
            }
        },

        get overCapacity() {
            return Number(this.tamu) > this.kapasitas;
        },

        get canShiftPrev() {
            return this.monthOffset > 0;
        },

        get canShiftNext() {
            return this.monthOffset < 10;
        },

        async shiftMonths(delta) {
            const targetOffset = this.monthOffset + delta;
            if (targetOffset < 0 || targetOffset > 10) return;

            this.monthOffset = targetOffset;
            const base = new Date(`${this.minDate.slice(0, 7)}-01T00:00:00`);
            base.setMonth(base.getMonth() + targetOffset);
            const fromParam = `${base.getFullYear()}-${String(base.getMonth() + 1).padStart(2, '0')}-01`;

            if (this.calendarController) {
                this.calendarController.abort();
            }
            this.calendarController = new AbortController();
            this.loadingCalendar = true;

            try {
                const res = await fetch(
                    `/api/villas/${encodeURIComponent(this.slug)}/calendar?from=${fromParam}&months=2`,
                    { signal: this.calendarController.signal, headers: { Accept: 'application/json' } }
                );
                if (res.ok) {
                    const data = await res.json();
                    this.months = data.months || [];
                    this.indexMonths(this.months);
                }
            } catch (err) {
                if (err.name !== 'AbortError') {
                    this.$store.toast.show('Gagal memuat kalender bulan berikutnya.', 'error');
                }
            } finally {
                this.loadingCalendar = false;
            }
        },

        selectDate(day) {
            if (!day.is_available && (!this.checkin || this.checkout || day.date <= this.checkin)) {
                return;
            }

            if (!this.checkin || (this.checkin && this.checkout) || day.date <= this.checkin) {
                if (!day.is_available) return;
                this.checkin = day.date;
                this.checkout = '';
                this.quote = null;
                this.quoteError = '';
                return;
            }

            // Cek apakah semua malam di [checkin, day.date) yang ada di peta kalender tersedia
            if (!this.hasContinuousAvailability(this.checkin, day.date)) {
                this.quoteError = 'Rentang tanggal melewati tanggal yang sudah terisi atau diblokir.';
                if (day.is_available) {
                    this.checkin = day.date;
                    this.checkout = '';
                    this.quote = null;
                }
                return;
            }

            this.checkout = day.date;
            this.scheduleQuote();
        },

        hasContinuousAvailability(startStr, endStr) {
            const cur = new Date(`${startStr}T00:00:00`);
            const end = new Date(`${endStr}T00:00:00`);
            while (cur < end) {
                const key = `${cur.getFullYear()}-${String(cur.getMonth() + 1).padStart(2, '0')}-${String(cur.getDate()).padStart(2, '0')}`;
                const info = this.knownDayMap[key];
                if (info && !info.is_available) {
                    return false;
                }
                cur.setDate(cur.getDate() + 1);
            }
            return true;
        },

        isCheckin(dateStr) {
            return Boolean(this.checkin && dateStr === this.checkin);
        },

        isCheckout(dateStr) {
            return Boolean(this.checkout && dateStr === this.checkout);
        },

        isSelected(dateStr) {
            return this.isCheckin(dateStr) || this.isCheckout(dateStr);
        },

        isInRange(dateStr) {
            return this.checkin && this.checkout && dateStr > this.checkin && dateStr < this.checkout;
        },

        onDateInputChange() {
            if (this.checkin && (!this.checkout || this.checkout <= this.checkin)) {
                this.checkout = this.nextDay(this.checkin);
            }
            this.quote = null;
            this.quoteError = '';
            if (this.checkin && this.checkout) {
                this.scheduleQuote();
            }
        },

        nextDay(dateStr) {
            const d = new Date(`${dateStr}T00:00:00`);
            d.setDate(d.getDate() + 1);
            return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
        },

        scheduleQuote() {
            clearTimeout(this.quoteTimer);
            this.quoteTimer = setTimeout(() => this.fetchQuote(), 150);
        },

        async fetchQuote() {
            if (!this.checkin || !this.checkout) return;
            if (this.checkout <= this.checkin) {
                this.quote = null;
                this.quoteError = 'Tanggal check-out harus setelah check-in.';
                return;
            }

            this.loadingQuote = true;
            this.quoteError = '';

            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
                const res = await fetch('/api/quote', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({
                        villa_slug: this.slug,
                        checkin_date: this.checkin,
                        checkout_date: this.checkout,
                        jumlah_tamu: Number(this.tamu || 2),
                    }),
                });

                const data = await res.json();
                if (!res.ok) {
                    this.quote = null;
                    this.quoteError = data.message || 'Tanggal tidak dapat dipesan.';
                    return;
                }

                this.quote = data;
                this.showAllNights = data.nights.length <= 4;
            } catch (_) {
                this.quoteError = 'Gagal menghitung estimasi harga. Periksa koneksi Anda.';
            } finally {
                this.loadingQuote = false;
            }
        },

        scrollToBooking() {
            const target = document.getElementById('kartu-booking');
            if (target) {
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        },

        formatRp(num) {
            return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
        },

        async submitDraft() {
            if (this.submitting || !this.quote) return;
            this.submitting = true;
            this.formError = '';
            this.fieldErrors = {};

            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
                const res = await fetch('/api/drafts', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({
                        villa_slug: this.slug,
                        checkin_date: this.checkin,
                        checkout_date: this.checkout,
                        jumlah_tamu: Number(this.tamu || 2),
                        nama: this.nama,
                        wa_number: this.waNumber,
                        catatan: this.catatan,
                        website_url: this.websiteUrl,
                    }),
                });

                if (res.status === 419) {
                    this.formError = 'Sesi halaman kedaluwarsa. Muat ulang halaman lalu kirim kembali.';
                    this.submitting = false;
                    return;
                }

                if (res.status === 429) {
                    this.formError = 'Terlalu banyak permintaan. Tunggu sebentar lalu coba lagi.';
                    this.submitting = false;
                    return;
                }

                const data = await res.json();
                if (!res.ok) {
                    this.fieldErrors = data.errors || {};
                    this.formError = data.message || 'Periksa kembali isian form Anda.';
                    this.submitting = false;
                    return;
                }

                window.villaTrack?.bookingDraft({
                    villaName: data.villa_name || this.villaName,
                    total: data.total,
                    nights: data.malam,
                    draftToken: data.draft_token,
                });

                window.location.href = data.wa_url;
            } catch (_) {
                this.formError = 'Koneksi bermasalah saat menghubungi server. Coba lagi.';
                this.submitting = false;
            }
        },
    }));
}
