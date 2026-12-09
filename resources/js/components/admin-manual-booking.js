export function registerAdminManualBooking(Alpine) {
    Alpine.data('adminManualBooking', (config) => ({
        villas: config.villas || [],
        villaId: String(config.initialVillaId || config.villas?.[0]?.id || ''),
        months: config.initialCalendar || [],
        monthOffset: 0,
        loadingCalendar: false,
        calendarController: null,
        knownDayMap: {},

        today: config.today,
        checkin: config.oldCheckin || '',
        checkout: config.oldCheckout || '',
        jumlahTamu: Number(config.oldTamu || Math.min(2, Number(config.villas?.[0]?.kapasitas_tamu || 2))),
        allowOverCapacity: false,

        biayaTambahan: Number(config.oldExtraFee || 0),
        biayaAdmin: Number(config.oldAdminFee ?? config.defaultAdminFee ?? 25000),
        dpMode: config.dpMode || 'persen',
        dpValue: Number(config.dpValue || 30),
        confirmDp: Boolean(config.oldConfirmDp ?? true),
        dpNominal: Number(config.oldDpNominal || 0),
        dpManualOverride: Boolean(config.oldDpNominal),

        quote: null,
        quoteError: '',
        loadingQuote: false,
        quoteTimer: null,

        init() {
            this.indexMonths(this.months);
            if (this.checkin && this.checkout) {
                this.validateAndQuote();
            }
        },

        get selectedVilla() {
            return this.villas.find((v) => String(v.id) === String(this.villaId)) || this.villas[0] || null;
        },

        get isOverCapacity() {
            if (!this.selectedVilla) return false;
            return Number(this.jumlahTamu) > Number(this.selectedVilla.kapasitas_tamu || 0);
        },

        get nightsCount() {
            if (!this.checkin || !this.checkout || this.checkout <= this.checkin) return 0;
            const start = new Date(`${this.checkin}T00:00:00`);
            const end = new Date(`${this.checkout}T00:00:00`);
            return Math.max(0, Math.round((end - start) / 86400000));
        },

        get belowMinMalam() {
            if (!this.selectedVilla || this.nightsCount <= 0) return false;
            return this.nightsCount < Number(this.selectedVilla.min_malam || 1);
        },

        get calculatedTotal() {
            if (!this.quote) return 0;
            return Number(this.quote.subtotal || 0) + Math.max(0, Number(this.biayaTambahan || 0)) + Math.max(0, Number(this.biayaAdmin || 0));
        },

        get suggestedDp() {
            if (!this.calculatedTotal) return 0;
            if (this.dpMode === 'nominal') {
                return Math.min(this.calculatedTotal, Math.max(0, this.dpValue));
            }
            return Math.round((this.calculatedTotal * this.dpValue) / 100);
        },

        get sisaPelunasan() {
            const paid = this.confirmDp ? Math.max(0, Number(this.dpNominal || 0)) : this.suggestedDp;
            return Math.max(0, this.calculatedTotal - paid);
        },

        get conflictSummary() {
            if (!this.checkin || !this.checkout || this.checkout <= this.checkin) return [];
            const conflicts = [];
            const cur = new Date(`${this.checkin}T00:00:00`);
            const end = new Date(`${this.checkout}T00:00:00`);
            while (cur < end) {
                const key = this.toDateKey(cur);
                const info = this.knownDayMap[key];
                if (info && !info.is_available) {
                    conflicts.push({
                        date: key,
                        reason: info.reason === 'blocked' ? 'Diblok Admin' : (info.reason === 'booked' ? 'Sudah Terisi/DP' : 'Sudah Lewat'),
                    });
                }
                cur.setDate(cur.getDate() + 1);
            }
            return conflicts;
        },

        get canSubmit() {
            if (!this.checkin || !this.checkout || this.checkout <= this.checkin) return false;
            if (this.conflictSummary.length > 0) return false;
            if (this.quoteError) return false;
            if (this.isOverCapacity && !this.allowOverCapacity) return false;
            return true;
        },

        toDateKey(dateObj) {
            return `${dateObj.getFullYear()}-${String(dateObj.getMonth() + 1).padStart(2, '0')}-${String(dateObj.getDate()).padStart(2, '0')}`;
        },

        indexMonths(monthList) {
            for (const m of monthList || []) {
                for (const d of m.days || []) {
                    this.knownDayMap[d.date] = d;
                }
            }
        },

        async onVillaChange() {
            this.knownDayMap = {};
            this.monthOffset = 0;
            this.quote = null;
            this.quoteError = '';

            if (this.selectedVilla && Number(this.jumlahTamu) > Number(this.selectedVilla.kapasitas_tamu)) {
                this.jumlahTamu = Number(this.selectedVilla.kapasitas_tamu);
                this.allowOverCapacity = false;
            }

            await this.fetchCalendar();
            if (this.checkin && this.checkout) {
                this.validateAndQuote();
            }
        },

        async shiftMonths(delta) {
            const target = this.monthOffset + delta;
            if (target < 0 || target > 12) return;
            this.monthOffset = target;
            await this.fetchCalendar();
        },

        async fetchCalendar() {
            if (!this.selectedVilla) return;
            const base = new Date(`${this.today.slice(0, 7)}-01T00:00:00`);
            base.setMonth(base.getMonth() + this.monthOffset);
            const fromParam = `${base.getFullYear()}-${String(base.getMonth() + 1).padStart(2, '0')}-01`;

            if (this.calendarController) {
                this.calendarController.abort();
            }
            this.calendarController = new AbortController();
            this.loadingCalendar = true;

            try {
                const res = await fetch(
                    `/api/villas/${encodeURIComponent(this.selectedVilla.slug)}/calendar?from=${fromParam}&months=2`,
                    { signal: this.calendarController.signal, headers: { Accept: 'application/json' } }
                );
                if (res.ok) {
                    const data = await res.json();
                    this.months = data.months || [];
                    this.indexMonths(this.months);
                }
            } catch (err) {
                if (err.name !== 'AbortError') {
                    this.$store.toast?.show('Gagal memuat kalender villa.', 'error');
                }
            } finally {
                this.loadingCalendar = false;
            }
        },

        selectDay(day) {
            // Pilih check-in baru jika belum ada check-in, rentang sudah lengkap, atau klik tanggal <= check-in
            if (!this.checkin || (this.checkin && this.checkout) || day.date <= this.checkin) {
                if (!day.is_available) {
                    this.quoteError = day.reason === 'blocked'
                        ? `Tanggal ${this.formatShortDate(day.date)} sedang diblokir admin (perawatan/libur). Pilih tanggal check-in lain.`
                        : (day.reason === 'booked'
                            ? `Tanggal ${this.formatShortDate(day.date)} sudah terisi/DP tamu lain.`
                            : 'Tanggal sudah terlewat.');
                    return;
                }
                this.checkin = day.date;
                this.checkout = '';
                this.quote = null;
                this.quoteError = '';
                return;
            }

            // Cek apakah malam [checkin, day.date) bersih dari konflik
            const blocked = this.findConflictsInRange(this.checkin, day.date);
            if (blocked.length > 0) {
                const labels = blocked.slice(0, 3).map((b) => `${this.formatShortDate(b.date)} (${b.reason})`).join(', ');
                this.quoteError = `Tidak bisa memilih check-out ${this.formatShortDate(day.date)} karena melewati malam yang tidak tersedia: ${labels}.`;
                return;
            }

            this.checkout = day.date;
            this.dpManualOverride = false;
            this.validateAndQuote();
        },

        findConflictsInRange(startStr, endStr) {
            const conflicts = [];
            const cur = new Date(`${startStr}T00:00:00`);
            const end = new Date(`${endStr}T00:00:00`);
            while (cur < end) {
                const key = this.toDateKey(cur);
                const info = this.knownDayMap[key];
                if (info && !info.is_available) {
                    conflicts.push({
                        date: key,
                        reason: info.reason === 'blocked' ? 'Diblok Admin' : (info.reason === 'booked' ? 'Sudah Terisi' : 'Terlewat'),
                    });
                }
                cur.setDate(cur.getDate() + 1);
            }
            return conflicts;
        },

        onDateInputChange() {
            this.dpManualOverride = false;
            this.validateAndQuote();
        },

        validateAndQuote() {
            this.quoteError = '';
            if (!this.checkin || !this.checkout) {
                this.quote = null;
                return;
            }
            if (this.checkout <= this.checkin) {
                this.quote = null;
                this.quoteError = 'Tanggal check-out harus setelah tanggal check-in.';
                return;
            }
            if (this.conflictSummary.length > 0) {
                this.quote = null;
                const labels = this.conflictSummary.slice(0, 3).map((b) => `${this.formatShortDate(b.date)} (${b.reason})`).join(', ');
                this.quoteError = `Rentang tanggal bentrok pada: ${labels}. Silakan pilih tanggal lain.`;
                return;
            }

            clearTimeout(this.quoteTimer);
            this.quoteTimer = setTimeout(() => this.fetchQuote(), 180);
        },

        async fetchQuote() {
            if (!this.selectedVilla || !this.checkin || !this.checkout || this.checkout <= this.checkin) return;
            this.loadingQuote = true;
            this.quoteError = '';

            try {
                const res = await fetch('/api/quote', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                    },
                    body: JSON.stringify({
                        villa_slug: this.selectedVilla.slug,
                        checkin_date: this.checkin,
                        checkout_date: this.checkout,
                        jumlah_tamu: Number(this.jumlahTamu || 1),
                    }),
                });
                const data = await res.json();
                if (!res.ok) {
                    this.quote = null;
                    this.quoteError = data.message || 'Rentang tanggal tidak tersedia atau tidak memenuhi syarat villa.';
                    return;
                }
                this.quote = data;
                if (!this.dpManualOverride) {
                    this.dpNominal = this.suggestedDp;
                }
            } catch {
                this.quoteError = 'Gagal menghitung rincian tarif dari server.';
            } finally {
                this.loadingQuote = false;
            }
        },

        onFeeChange() {
            if (!this.dpManualOverride && this.quote) {
                this.dpNominal = this.suggestedDp;
            }
        },

        applySuggestedDp() {
            this.dpManualOverride = false;
            this.dpNominal = this.suggestedDp;
        },

        applyFullPayment() {
            if (!this.calculatedTotal) return;
            this.dpManualOverride = true;
            this.dpNominal = this.calculatedTotal;
        },

        clampTamuToCapacity() {
            if (!this.selectedVilla) return;
            this.jumlahTamu = Number(this.selectedVilla.kapasitas_tamu || 1);
            this.allowOverCapacity = false;
        },

        clearDates() {
            this.checkin = '';
            this.checkout = '';
            this.quote = null;
            this.quoteError = '';
            this.dpManualOverride = false;
        },

        dayClass(day) {
            if (!this.checkin) {
                if (!day.is_available) return this.unavailableClass(day.reason);
                return 'bg-white border-[#E5DEC9] text-[#16231D] hover:border-[#A8763E] hover:bg-[#FAF6EC]';
            }

            if (day.date === this.checkin || day.date === this.checkout) {
                return 'bg-[#172A22] border-[#172A22] text-[#F9F6F0] font-bold shadow-xs';
            }

            if (this.checkin && this.checkout && day.date > this.checkin && day.date < this.checkout) {
                if (!day.is_available) return 'bg-red-100 border-red-400 text-red-900 ring-1 ring-red-400';
                return 'bg-[#F0E3CC] border-[#D9C096] text-[#16231D]';
            }

            if (!day.is_available) {
                return this.unavailableClass(day.reason);
            }

            return 'bg-white border-[#E5DEC9] text-[#16231D] hover:border-[#A8763E] hover:bg-[#FAF6EC]';
        },

        unavailableClass(reason) {
            if (reason === 'booked') return 'bg-emerald-50 border-emerald-200 text-emerald-700/80 cursor-not-allowed';
            if (reason === 'blocked') return 'bg-slate-200/80 border-slate-300 text-slate-600 cursor-not-allowed';
            return 'bg-[#F4EFE4] border-[#ECE4D4] text-[#9A968A] cursor-not-allowed opacity-60';
        },

        formatRp(value) {
            return `Rp ${Number(value || 0).toLocaleString('id-ID')}`;
        },

        formatShortDate(dateStr) {
            if (!dateStr) return '-';
            const d = new Date(`${dateStr}T00:00:00`);
            return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
        },
    }));
}
