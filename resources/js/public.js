import Alpine from 'alpinejs';

Alpine.data('bookingModal', (config = {}) => ({
    open: false,
    unitId: null,
    unitName: '',
    property: config.property || '',
    price: 0,
    cycle: 'monthly',
    cycleLabel: 'Bulan',
    startDate: config.today || '',
    duration: 1,
    dpType: config.dpType || 'percent',
    dpValue: Number(config.dpValue || 20),

    get maxDuration() {
        return this.cycle === 'yearly' ? 5 : 24;
    },
    get totalRent() {
        return this.price * this.duration;
    },
    get dpAmount() {
        const raw = this.dpType === 'fixed' ? this.dpValue : (this.price * this.dpValue) / 100;

        return Math.max(1, Math.min(Math.round(raw), this.price));
    },
    get dpInfo() {
        return this.dpType === 'fixed'
            ? `DP Rp ${this.dpValue.toLocaleString('id-ID')}`
            : `DP ${this.dpValue}% sewa periode pertama`;
    },
    init() {
        this.$watch('cycle', () => {
            if (this.duration > this.maxDuration) {
                this.duration = this.maxDuration;
            }
        });
    },
    openFor(unit) {
        this.unitId = unit.id;
        this.unitName = unit.name;
        this.price = Number(unit.price);
        this.cycle = unit.billing_cycle;
        this.cycleLabel = unit.billing_cycle_label;
        this.duration = 1;
        this.startDate = config.today || '';
        this.open = true;
        document.body.style.overflow = 'hidden';
    },
    close() {
        this.open = false;
        document.body.style.overflow = '';
    },
    rupiah(value) {
        return 'Rp ' + Math.round(Number(value) || 0).toLocaleString('id-ID');
    },
}));

Alpine.data('countdown', (expiresAt) => ({
    label: '',
    expired: false,
    timer: null,
    init() {
        const target = new Date(expiresAt).getTime();

        const tick = () => {
            const diff = target - Date.now();

            if (diff <= 0) {
                this.expired = true;
                this.label = 'Waktu habis';
                clearInterval(this.timer);

                return;
            }

            const hours = Math.floor(diff / 3600000);
            const minutes = Math.floor((diff % 3600000) / 60000);
            const seconds = Math.floor((diff % 60000) / 1000);

            this.label = `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
        };

        tick();
        this.timer = setInterval(tick, 1000);
    },
}));

Alpine.data('copyText', () => ({
    copied: false,
    copy(text) {
        if (!navigator.clipboard) {
            return;
        }

        navigator.clipboard.writeText(text).then(() => {
            this.copied = true;
            setTimeout(() => (this.copied = false), 1800);
        });
    },
}));

Alpine.data('mobileNav', () => ({
    open: false,
}));

// PWA: tombol "Pasang aplikasi" (muncul saat browser mengirim beforeinstallprompt).
Alpine.data('pwaInstall', () => ({
    deferred: null,
    installed: false,
    init() {
        this.installed = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
        window.addEventListener('beforeinstallprompt', (event) => {
            event.preventDefault();
            this.deferred = event;
        });
        window.addEventListener('appinstalled', () => {
            this.installed = true;
            this.deferred = null;
        });
    },
    async install() {
        if (!this.deferred) {
            return;
        }

        this.deferred.prompt();
        await this.deferred.userChoice.catch(() => null);
        this.deferred = null;
    },
}));

// Service worker hanya didaftarkan pada build produksi.
if (import.meta.env.PROD && 'serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}

window.Alpine = Alpine;
Alpine.start();
