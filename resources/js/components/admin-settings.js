import L from 'leaflet';

export function registerAdminSettings(Alpine) {
    Alpine.data('adminSettingsForm', (config = {}) => ({
        banks: Array.isArray(config.banks) && config.banks.length
            ? config.banks.map((b) => ({
                bank: b.bank || '',
                number: b.number || '',
                holder: b.holder || '',
            }))
            : [{ bank: '', number: '', holder: '' }],

        darkPreview: config.darkPreview || '',
        lightPreview: config.lightPreview || '',
        faviconPreview: config.faviconPreview || '',
        darkFileName: '',
        lightFileName: '',
        faviconFileName: '',
        resetDark: false,
        resetLight: false,
        resetFavicon: false,

        addBankRow() {
            this.banks.push({ bank: '', number: '', holder: '' });
        },

        removeBankRow(index) {
            if (this.banks.length <= 1) {
                this.banks[0] = { bank: '', number: '', holder: '' };
                return;
            }
            this.banks.splice(index, 1);
        },

        previewImage(event, target) {
            const file = event.target.files?.[0];
            if (!file) return;
            const url = URL.createObjectURL(file);
            if (target === 'dark') {
                this.darkPreview = url;
                this.darkFileName = file.name;
                this.resetDark = false;
            } else if (target === 'light') {
                this.lightPreview = url;
                this.lightFileName = file.name;
                this.resetLight = false;
            } else if (target === 'favicon') {
                this.faviconPreview = url;
                this.faviconFileName = file.name;
                this.resetFavicon = false;
            }
        },
    }));

    Alpine.data('adminMapPicker', (config = {}) => ({
        defaultLat: -7.2044,
        defaultLng: 109.9145,
        lat: config.lat !== '' && config.lat !== null && config.lat !== undefined ? String(config.lat) : '',
        lng: config.lng !== '' && config.lng !== null && config.lng !== undefined ? String(config.lng) : '',
        searchQuery: config.address || '',
        searching: false,
        searchError: '',
        map: null,
        marker: null,

        init() {
            this.$nextTick(() => this.mountMap());
        },

        mountMap() {
            if (!this.$refs.mapCanvas || this.map) return;

            const startLat = this.lat !== '' ? Number(this.lat) : this.defaultLat;
            const startLng = this.lng !== '' ? Number(this.lng) : this.defaultLng;
            const zoom = this.lat !== '' && this.lng !== '' ? 15 : 13;

            this.map = L.map(this.$refs.mapCanvas, {
                center: [startLat, startLng],
                zoom,
                scrollWheelZoom: false,
            });

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap',
                maxZoom: 19,
            }).addTo(this.map);

            if (this.lat !== '' && this.lng !== '') {
                this.setPin(startLat, startLng, false);
            }

            this.map.on('click', (e) => {
                this.setPin(e.latlng.lat, e.latlng.lng, true);
            });

            setTimeout(() => this.map?.invalidateSize(), 250);
        },

        createCustomPinIcon() {
            return L.divIcon({
                className: 'vd-map-pin',
                html: `<div style="width:32px;height:32px;border-radius:9999px 9999px 9999px 0;background:#172A22;border:2.5px solid #E9C48C;transform:rotate(-45deg);box-shadow:0 4px 12px rgba(0,0,0,.35);display:flex;align-items:center;justify-content:center;"><div style="width:9px;height:9px;border-radius:9999px;background:#E9C48C;transform:rotate(45deg);"></div></div>`,
                iconSize: [32, 32],
                iconAnchor: [16, 32],
            });
        },

        setPin(latNum, lngNum, updateFields = true) {
            const latFixed = Number(latNum).toFixed(6);
            const lngFixed = Number(lngNum).toFixed(6);
            if (updateFields) {
                this.lat = latFixed;
                this.lng = lngFixed;
            }

            if (!this.map) return;

            if (this.marker) {
                this.marker.setLatLng([Number(latFixed), Number(lngFixed)]);
            } else {
                this.marker = L.marker([Number(latFixed), Number(lngFixed)], {
                    icon: this.createCustomPinIcon(),
                    draggable: true,
                }).addTo(this.map);

                this.marker.on('dragend', (ev) => {
                    const pos = ev.target.getLatLng();
                    this.lat = Number(pos.lat).toFixed(6);
                    this.lng = Number(pos.lng).toFixed(6);
                });
            }
        },

        syncFromInputs() {
            const la = Number(this.lat);
            const ln = Number(this.lng);
            if (!Number.isFinite(la) || !Number.isFinite(ln) || this.lat === '' || this.lng === '') return;
            this.setPin(la, ln, false);
            this.map?.setView([la, ln], 15);
        },

        useDiengDefault() {
            this.searchError = '';
            this.setPin(this.defaultLat, this.defaultLng, true);
            this.map?.setView([this.defaultLat, this.defaultLng], 14);
        },

        clearPin() {
            this.lat = '';
            this.lng = '';
            if (this.marker && this.map) {
                this.map.removeLayer(this.marker);
                this.marker = null;
            }
        },

        async searchLocation() {
            const q = (this.searchQuery || '').trim();
            if (!q) return;
            this.searching = true;
            this.searchError = '';

            try {
                const url = `https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=id&q=${encodeURIComponent(q)}`;
                const res = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!res.ok) throw new Error('HTTP error');
                const items = await res.json();
                if (!items.length) {
                    this.searchError = 'Lokasi tidak ditemukan. Coba kata kunci lebih umum atau klik langsung titik pada peta.';
                    return;
                }
                const hit = items[0];
                const la = Number(hit.lat);
                const ln = Number(hit.lon);
                this.setPin(la, ln, true);
                this.map?.setView([la, ln], 15);
            } catch {
                this.searchError = 'Gagal mencari koordinat otomatis. Silakan klik titik langsung pada peta.';
            } finally {
                this.searching = false;
            }
        },

        get mapsPreviewUrl() {
            if (this.lat === '' || this.lng === '') return null;
            return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(`${this.lat},${this.lng}`)}`;
        },
    }));
}
