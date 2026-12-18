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

    // ── Optimistic UI (CLAUDE.md rule 5) ─────────────────────────────────
    // The screen changes as soon as the customer clicks. When the server answers,
    // the screen shows what the server saved (read from data-* attributes it renders),
    // so a refusal (e.g. not enough stock) quietly puts the old value back.
    // Prices are always the server's: they are dimmed until the answer arrives.

    // Same format as the PHP inr($amount, false) helper: ₹1,23,456 (paise dropped, not rounded).
    Alpine.magic('inr', () => (amount) => '₹' + Math.trunc(Number(amount.toFixed(2))).toLocaleString('en-IN'));

    // A cart line: quantity +/− and remove. Root element carries data-qty from the server.
    Alpine.data('cartLine', (id) => ({
        qty: 0,
        removed: false,
        pending: 0,
        init() {
            this.qty = this.saved();
        },
        saved() {
            return Number(this.$root.dataset.qty);
        },
        change(step) {
            const next = Math.min(this.qty + step, 20);
            if (next < 1) return this.remove();
            if (next === this.qty) return;
            this.qty = next;
            this.send(this.$wire.updateQty(id, next));
        },
        remove() {
            this.removed = true;
            this.send(this.$wire.remove(id));
        },
        send(request) {
            this.pending++;
            Promise.resolve(request).finally(() => {
                // Only the last of several quick clicks decides what to show.
                if (--this.pending > 0 || ! this.$root.isConnected) return;
                this.removed = false;
                this.qty = this.saved();
            });
        },
    }));

    // Product page quantity. Root carries data-qty, data-max (stock, at most 20) and data-unit (price of one).
    // Each click is stored without a request ($set …, false), so "Add to cart" always sends the number
    // on screen; a short pause then asks the server to confirm it and reprice.
    Alpine.data('buyQty', () => ({
        qty: 1,
        timer: null,
        pending: 0,
        init() {
            this.qty = this.saved();
        },
        saved() {
            return Number(this.$root.dataset.qty);
        },
        get confirming() {
            return this.timer !== null || this.pending > 0;
        },
        change(step) {
            const max = Number(this.$root.dataset.max) || 20;
            const next = Math.max(1, Math.min(this.qty + step, max));
            if (next === this.qty) return;
            this.qty = next;
            this.$wire.$set('qty', next, false);
            clearTimeout(this.timer);
            this.timer = setTimeout(() => {
                this.timer = null;
                this.pending++;
                Promise.resolve(this.$wire.$refresh()).finally(() => {
                    if (--this.pending > 0 || this.timer !== null) return;
                    this.qty = this.saved();
                });
            }, 300);
        },
    }));

    // A group of choices (option chips, saved addresses). Root carries data-picked from the server;
    // the buttons style themselves from aria-pressed / aria-checked, which Alpine flips at once.
    Alpine.data('pickOne', (send) => ({
        picked: null,
        pending: 0,
        init() {
            this.picked = this.saved();
        },
        saved() {
            const value = this.$root.dataset.picked;
            return value === '' || value === undefined ? null : value;
        },
        pick(value) {
            value = String(value);
            if (value === this.picked) return;
            this.picked = value;
            this.pending++;
            Promise.resolve(send.call(this, value)).finally(() => {
                if (--this.pending > 0 || ! this.$root.isConnected) return;
                this.picked = this.saved();
            });
        },
        is(value) {
            return this.picked === String(value);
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
