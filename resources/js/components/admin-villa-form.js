export function registerAdminVillaForm(Alpine) {
    Alpine.data('adminVillaForm', (config = {}) => ({
        nama: config.nama || '',
        slug: config.slug || '',
        slugTouched: Boolean(config.slug),
        kapasitas: Number(config.kapasitas || 6),
        kamar: Number(config.kamar || 2),
        kamarMandi: Number(config.kamarMandi || 1),
        minMalam: Number(config.minMalam || 1),
        hargaWeekday: Number(config.hargaWeekday || 900000),
        hargaWeekend: Number(config.hargaWeekend || 1300000),
        depositNominal: config.depositNominal !== '' && config.depositNominal !== null ? Number(config.depositNominal) : '',
        status: config.status || 'draft',
        isFeatured: Boolean(config.isFeatured),
        weekendDays: Array.isArray(config.weekendDays) ? config.weekendDays.map(Number) : [5, 6],
        selectedAmenities: Array.isArray(config.selectedAmenities) ? config.selectedAmenities.map(Number) : [],
        allAmenityIds: Array.isArray(config.allAmenityIds) ? config.allAmenityIds.map(Number) : [],
        faqs: Array.isArray(config.faqs) && config.faqs.length
            ? config.faqs.map((item) => ({ q: item.q || '', a: item.a || '' }))
            : [{ q: '', a: '' }],

        get computedSlugPreview() {
            const raw = (this.slug || this.nama || 'nama-villa-baru').toLowerCase().trim();
            return raw
                .replace(/[^a-z0-9\s-]/g, '')
                .replace(/\s+/g, '-')
                .replace(/-+/g, '-')
                .replace(/^-|-$/g, '') || 'nama-villa-baru';
        },

        get serializedFaq() {
            return this.faqs
                .map((row) => ({ q: (row.q || '').trim(), a: (row.a || '').trim() }))
                .filter((row) => row.q !== '' && row.a !== '')
                .map((row) => `${row.q}|${row.a}`)
                .join('\n');
        },

        toggleWeekendDay(dayNum) {
            const n = Number(dayNum);
            if (this.weekendDays.includes(n)) {
                if (this.weekendDays.length > 1) {
                    this.weekendDays = this.weekendDays.filter((d) => d !== n);
                }
            } else {
                this.weekendDays = [...this.weekendDays, n].sort((a, b) => a - b);
            }
        },

        isWeekendDay(dayNum) {
            return this.weekendDays.includes(Number(dayNum));
        },

        toggleAmenity(id) {
            const n = Number(id);
            if (this.selectedAmenities.includes(n)) {
                this.selectedAmenities = this.selectedAmenities.filter((item) => item !== n);
            } else {
                this.selectedAmenities = [...this.selectedAmenities, n];
            }
        },

        isAmenitySelected(id) {
            return this.selectedAmenities.includes(Number(id));
        },

        selectAllAmenities() {
            this.selectedAmenities = [...this.allAmenityIds];
        },

        clearAmenities() {
            this.selectedAmenities = [];
        },

        addFaqRow() {
            this.faqs.push({ q: '', a: '' });
        },

        removeFaqRow(index) {
            if (this.faqs.length <= 1) {
                this.faqs[0] = { q: '', a: '' };
                return;
            }
            this.faqs.splice(index, 1);
        },

        formatRp(value) {
            return `Rp ${Number(value || 0).toLocaleString('id-ID')}`;
        },

        get statusBadgeLabel() {
            if (this.status === 'aktif') return 'Aktif & Bisa Dipesan';
            if (this.status === 'arsip') return 'Arsip';
            return 'Draft (Belum Publik)';
        },
    }));
}
