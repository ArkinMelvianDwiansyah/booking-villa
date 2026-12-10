export function registerAdminFileUpload(Alpine) {
    Alpine.data('adminFileUpload', (config = {}) => ({
        fileName: '',
        fileSize: '',
        previewUrl: '',
        isImage: false,
        dragging: false,
        zoomOpen: false,
        maxMb: Number(config.maxMb || 5),
        errorMsg: '',

        onFileChange(event) {
            const file = event.target.files?.[0];
            this.handleFile(file);
        },

        onDrop(event) {
            this.dragging = false;
            const file = event.dataTransfer?.files?.[0];
            if (!file || !this.$refs.fileInput) return;

            const dt = new DataTransfer();
            dt.items.add(file);
            this.$refs.fileInput.files = dt.files;
            this.handleFile(file);
        },

        handleFile(file) {
            this.errorMsg = '';
            if (!file) {
                this.clearFile();
                return;
            }

            if (file.size > this.maxMb * 1024 * 1024) {
                this.errorMsg = `Ukuran file melebihi batas ${this.maxMb} MB.`;
                this.clearFile(false);
                return;
            }

            if (this.previewUrl) {
                URL.revokeObjectURL(this.previewUrl);
            }

            this.fileName = file.name;
            this.fileSize = this.formatBytes(file.size);
            this.isImage = file.type.startsWith('image/');
            this.previewUrl = this.isImage ? URL.createObjectURL(file) : '';
        },

        triggerPick() {
            this.$refs.fileInput?.click();
        },

        clearFile(clearError = true) {
            if (this.previewUrl) {
                URL.revokeObjectURL(this.previewUrl);
            }
            this.fileName = '';
            this.fileSize = '';
            this.previewUrl = '';
            this.isImage = false;
            this.zoomOpen = false;
            if (clearError) this.errorMsg = '';
            if (this.$refs.fileInput) {
                this.$refs.fileInput.value = '';
            }
        },

        formatBytes(bytes) {
            if (!bytes) return '0 KB';
            if (bytes < 1024 * 1024) return `${Math.max(1, Math.round(bytes / 1024))} KB`;
            return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
        },
    }));
}
