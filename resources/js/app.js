

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.data('copyText', (text) => ({
    copied: false,
    copy() {
        const done = () => {
            this.copied = true;
            window.setTimeout(() => {
                this.copied = false;
            }, 2000);
        };

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(done).catch(() => this.copyFallback(text, done));

            return;
        }

        this.copyFallback(text, done);
    },
    copyFallback(text, done) {
        const textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.setAttribute('readonly', '');
        textarea.style.position = 'absolute';
        textarea.style.left = '-9999px';
        document.body.appendChild(textarea);
        textarea.select();

        try {
            document.execCommand('copy');
        } catch (error) {
            console.error('Copy failed', error);
        }

        textarea.remove();
        done();
    },
}));

Alpine.data('contextGenerator', (config) => ({
    context: '',
    loading: false,
    error: '',
    activities: [],
    async generate() {
        if (!this.context.trim()) {
            this.error = 'Isi konteks kegiatan hari ini terlebih dahulu.';

            return;
        }

        this.loading = true;
        this.error = '';

        try {
            const response = await fetch(config.endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': config.csrf,
                },
                body: JSON.stringify({
                    user_rhk_id: config.rhkId,
                    context: this.context,
                }),
            });

            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || 'Gagal menghasilkan kegiatan.');
            }

            this.activities = Array.isArray(data.activities) ? data.activities : [];

            if (this.activities.length === 0) {
                this.error = 'AI tidak mengembalikan kegiatan. Coba ubah konteks.';
            }
        } catch (error) {
            this.error = error.message || 'Terjadi kesalahan saat menghubungi AI.';
        } finally {
            this.loading = false;
        }
    },
}));

Alpine.start();
