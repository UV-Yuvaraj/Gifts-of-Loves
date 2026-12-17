// Storefront scripts. Alpine comes with Livewire (@livewireScripts); we register our pieces on it.

document.addEventListener('alpine:init', () => {
    const Alpine = window.Alpine;

    // Header search with live suggestions.
    Alpine.data('searchBox', (url) => ({
        q: new URLSearchParams(location.search).get('q') ?? '',
        open: false,
        loading: false,
        results: { products: [], categories: [] },
        async fetch() {
            if (this.q.trim().length < 2) {
                this.results = { products: [], categories: [] };
                this.open = false;
                return;
            }
            this.loading = true;
            try {
                const res = await window.fetch(`${url}?q=${encodeURIComponent(this.q)}`, { headers: { Accept: 'application/json' } });
                this.results = await res.json();
                this.open = true;
            } finally {
                this.loading = false;
            }
        },
    }));

    // Toast stack: window.dispatchEvent(new CustomEvent('toast', { detail: { title, body, type, link } }))
    Alpine.data('toasts', () => ({
        items: [],
        push(detail) {
            const data = Array.isArray(detail) ? detail[0] : detail;
            const toast = { id: Date.now() + Math.random(), show: true, type: 'success', ...data };
            this.items.push(toast);
            setTimeout(() => (toast.show = false), data.type === 'error' ? 7000 : 5000);
            setTimeout(() => (this.items = this.items.filter((t) => t.id !== toast.id)), 7600);
        },
    }));

    // Product gallery: thumbnails, swipe and zoom-on-hover.
    Alpine.data('gallery', (count) => ({
        active: 0,
        count,
        zoom: false,
        origin: '50% 50%',
        startX: null,
        go(i) {
            this.active = (i + this.count) % this.count;
        },
        move(e) {
            const r = e.currentTarget.getBoundingClientRect();
            this.origin = `${((e.clientX - r.left) / r.width) * 100}% ${((e.clientY - r.top) / r.height) * 100}%`;
        },
        touchStart(e) {
            this.startX = e.touches[0].clientX;
        },
        touchEnd(e) {
            if (this.startX === null) return;
            const dx = e.changedTouches[0].clientX - this.startX;
            if (Math.abs(dx) > 40) this.go(this.active + (dx < 0 ? 1 : -1));
            this.startX = null;
        },
    }));

    // Horizontal product rails with arrow buttons.
    Alpine.data('rail', () => ({
        scroll(dir) {
            const el = this.$refs.track;
            el.scrollBy({ left: dir * el.clientWidth * 0.85, behavior: 'smooth' });
        },
    }));
});
