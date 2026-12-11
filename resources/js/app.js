import './bootstrap';

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/*
 * Scroll reveal (design.md §12): elemen ber-[data-reveal] muncul sekali saat
 * masuk layar. Tanpa IntersectionObserver atau dengan reduced motion,
 * semuanya langsung terlihat.
 */
function initReveal() {
    const items = document.querySelectorAll('[data-reveal]');
    if (!items.length) return;

    if (reduceMotion || !('IntersectionObserver' in window)) {
        items.forEach((el) => el.classList.add('is-visible'));
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            });
        },
        { rootMargin: '0px 0px -10% 0px', threshold: 0.15 },
    );

    items.forEach((el) => observer.observe(el));
}

/*
 * Skeleton saat pindah halaman di layouts/app (design.md §10.1).
 * Klik link internal atau submit form GET: setelah 150ms, konten diganti
 * skeleton sampai halaman berikutnya terbuka. Link ber-[data-no-skeleton],
 * tab baru, unduhan, dan link ke halaman yang sama diabaikan.
 */
function initPageSkeleton() {
    const main = document.querySelector('[data-page]');
    const content = document.querySelector('[data-page-content]');
    const skeleton = document.querySelector('[data-page-skeleton]');
    if (!main || !content || !skeleton) return;

    let showTimer;
    let fallbackTimer;

    const reset = () => {
        clearTimeout(showTimer);
        clearTimeout(fallbackTimer);
        content.hidden = false;
        skeleton.hidden = true;
        main.setAttribute('aria-busy', 'false');
    };

    const show = () => {
        clearTimeout(showTimer);
        showTimer = setTimeout(() => {
            content.hidden = true;
            skeleton.hidden = false;
            main.setAttribute('aria-busy', 'true');
            window.scrollTo({ top: 0 });
        }, 150);
        // Jaga-jaga kalau navigasi batal (mis. respons berupa file): pulihkan konten.
        fallbackTimer = setTimeout(reset, 10000);
    };

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');
        if (!link || event.defaultPrevented || event.button !== 0) return;
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        if ((link.target && link.target !== '_self') || link.hasAttribute('download') || link.hasAttribute('data-no-skeleton')) return;

        const url = new URL(link.href, window.location.href);
        if (url.origin !== window.location.origin) return;
        if (url.pathname === window.location.pathname && url.search === window.location.search) return;

        show();
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (event.defaultPrevented) return;

        // Form POST: bukan skeleton, tapi tombol submit masuk status loading dan dikunci
        // supaya tidak terkirim dua kali. Teksnya diganti kalau tombol punya data-loading-text.
        if ((form.getAttribute('method') || 'get').toLowerCase() !== 'get') {
            const button = event.submitter;
            if (!button) return;
            button.setAttribute('aria-busy', 'true');
            if (button.dataset.loadingText) {
                button.dataset.idleHtml = button.innerHTML;
                button.textContent = button.dataset.loadingText;
            }
            // Dikunci setelah event selesai, supaya name/value tombol tetap ikut terkirim.
            setTimeout(() => { button.disabled = true; }, 0);
            return;
        }

        if (form.hasAttribute('data-no-skeleton')) return;
        show();
    });

    // Kembali lewat tombol back (bfcache): pastikan konten terlihat dan tombol bisa dipakai lagi.
    window.addEventListener('pageshow', () => {
        reset();
        document.querySelectorAll('button[aria-busy="true"]').forEach((button) => {
            button.disabled = false;
            button.removeAttribute('aria-busy');
            if (button.dataset.idleHtml) button.innerHTML = button.dataset.idleHtml;
        });
    });
}

/*
 * Angka hitung naik (<x-count-up>, design.md §12): dari 0 ke angka akhir,
 * sekali saat masuk layar. Tanpa IntersectionObserver atau dengan reduced
 * motion, angka akhir dari server dibiarkan apa adanya.
 */
function initCountUp() {
    const items = document.querySelectorAll('[data-count-up]');
    if (!items.length || reduceMotion || !('IntersectionObserver' in window)) return;

    const format = (el, value) => {
        const decimals = Number(el.dataset.decimals) || 0;
        const number = new Intl.NumberFormat('id-ID', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals,
        }).format(value);
        return (el.dataset.prefix || '') + number + (el.dataset.suffix || '');
    };

    const run = (el) => {
        const target = parseFloat(el.dataset.countUp);
        const output = el.querySelector('[data-count-value]');
        const duration = 1200;
        const start = performance.now();

        const tick = (now) => {
            const progress = Math.min((now - start) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            output.textContent = format(el, target * eased);
            if (progress < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    };

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                run(entry.target);
                observer.unobserve(entry.target);
            });
        },
        { threshold: 0.6 },
    );

    items.forEach((el) => {
        el.querySelector('[data-count-value]').textContent = format(el, 0);
        observer.observe(el);
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initReveal();
    initCountUp();
    initPageSkeleton();
});

/*
 * Contoh tabel ranking di landing: ganti urutan SAW/SMART, baris bergeser
 * ke posisi barunya (teknik FLIP) supaya terlihat ranking-nya berubah.
 */
document.addEventListener('alpine:init', () => {
    /*
     * App shell (layouts/app): drawer sidebar di mobile, ciutkan sidebar di desktop,
     * dan panel notifikasi. Esc menutup overlay yang terbuka dan mengembalikan fokus.
     */
    window.Alpine.data('appShell', () => ({
        drawer: false,
        notif: false,
        notifTab: 'all',
        collapsed: document.documentElement.dataset.sidebar === 'collapsed',
        lastFocus: null,

        toggleCollapse() {
            this.collapsed = !this.collapsed;
            const value = this.collapsed ? 'collapsed' : 'open';
            document.documentElement.dataset.sidebar = value;
            try {
                localStorage.setItem('scholr-sidebar', value);
            } catch (e) {
                // Penyimpanan tidak tersedia (mode privat): cukup berlaku untuk halaman ini.
            }
        },

        openDrawer() {
            this.drawer = true;
            this.$nextTick(() => this.$refs.sidebar.querySelector('nav a, nav button')?.focus());
        },

        openNotif() {
            this.lastFocus = document.activeElement;
            this.notif = true;
            this.$nextTick(() => this.$refs.notifClose?.focus());
        },

        closeOverlays() {
            if (this.notif) {
                this.notif = false;
                this.$nextTick(() => this.lastFocus?.focus());
                return;
            }
            if (this.drawer) {
                this.drawer = false;
                this.$nextTick(() => this.$refs.menuButton?.focus());
            }
        },
    }));

    window.Alpine.data('rankingDemo', () => ({
        by: 'saw',

        sort(by) {
            if (by === this.by) return;
            this.by = by;

            const body = this.$root.querySelector('tbody');
            const rows = [...body.children];
            const before = new Map(rows.map((row) => [row, row.getBoundingClientRect().top]));

            rows.sort((a, b) => Number(a.dataset[by]) - Number(b.dataset[by])).forEach((row) => body.appendChild(row));

            if (reduceMotion) return;

            rows.forEach((row) => {
                const delta = before.get(row) - row.getBoundingClientRect().top;
                if (!delta) return;
                row.animate([{ transform: `translateY(${delta}px)` }, { transform: 'translateY(0)' }], {
                    duration: 450,
                    easing: 'cubic-bezier(0.2, 0.7, 0.2, 1)',
                });
            });
        },
    }));
});
