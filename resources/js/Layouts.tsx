import { Link, router, usePage } from '@inertiajs/react';
import {
    BarChart3,
    Bell,
    BellRing,
    Building2,
    CalendarCheck,
    CalendarClock,
    CalendarDays,
    Check,
    CheckCheck,
    Copy,
    CreditCard,
    DoorOpen,
    Download,
    FileText,
    Globe,
    History,
    Landmark,
    LayoutDashboard,
    LogOut,
    Megaphone,
    Menu,
    MessageSquare,
    QrCode,
    Receipt,
    Settings,
    TrendingDown,
    Upload,
    User,
    UserCog,
    Users,
    Wallet,
    Wrench,
    X,
    type LucideIcon,
} from 'lucide-react';
import { useEffect, useRef, useState, type ReactNode } from 'react';
import { useInstallPrompt } from './lib/pwa';
import type { NotificationItem, NotificationsShared, PageProps } from './types';

const EMPTY_NOTIFICATIONS: NotificationsShared = {
    unread_count: 0,
    items: [],
    push: { public_key: null, enabled: false },
};

const EMPTY_PUSH: { public_key: string | null; enabled: boolean } = { public_key: null, enabled: false };

function urlBase64ToUint8Array(base64String: string): Uint8Array {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const rawData = window.atob(base64);
    const output = new Uint8Array(rawData.length);

    for (let index = 0; index < rawData.length; index += 1) {
        output[index] = rawData.charCodeAt(index);
    }

    return output;
}

function metaCsrfToken(): string {
    return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
}

interface NavItem {
    label: string;
    href: string;
    icon: LucideIcon;
    visible: boolean;
    exact?: boolean;
}

interface NavGroup {
    title?: string;
    items: NavItem[];
}

function useShared() {
    return usePage<PageProps>().props;
}

function initials(name: string): string {
    return name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase())
        .join('');
}

function FlashStack() {
    const { flash } = useShared();
    const [copied, setCopied] = useState(false);

    useEffect(() => {
        setCopied(false);
    }, [flash.invite_url]);

    if (!flash.success && !flash.error && !flash.invite_url) {
        return null;
    }

    return (
        <div className="mb-5 space-y-2">
            {flash.success ? (
                <div className="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    {flash.success}
                </div>
            ) : null}
            {flash.error ? (
                <div className="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
                    {flash.error}
                </div>
            ) : null}
            {flash.invite_url ? (
                <div className="rounded-xl border border-sky-200 bg-sky-50 p-4">
                    <p className="text-sm font-semibold text-sky-900">Tautan undangan (berlaku 7 hari)</p>
                    <p className="mt-1 text-xs text-sky-700">
                        Tautan ini juga dikirim via email. Jika email belum terkonfigurasi (mailer log), salin tautan berikut untuk
                        dikirim manual via WhatsApp.
                    </p>
                    <div className="mt-2 flex flex-col gap-2 sm:flex-row">
                        <input readOnly value={flash.invite_url} className="hk-input hk-input-sm flex-1 bg-white font-mono" />
                        <button
                            type="button"
                            className="hk-btn hk-btn-primary hk-btn-sm"
                            onClick={() => {
                                navigator.clipboard?.writeText(flash.invite_url ?? '').then(() => setCopied(true));
                            }}
                        >
                            {copied ? <Check className="h-3.5 w-3.5" /> : <Copy className="h-3.5 w-3.5" />}
                            {copied ? 'Tersalin' : 'Salin tautan'}
                        </button>
                    </div>
                </div>
            ) : null}
        </div>
    );
}

function SidebarContent({
    siteName,
    groups,
    url,
    user,
    onNavigate,
    tone,
}: {
    siteName: string;
    groups: NavGroup[];
    url: string;
    user: { name: string; role_label: string; email: string };
    onNavigate?: () => void;
    tone: 'manager' | 'portal';
}) {
    const pathname = url.split('?')[0];

    return (
        <div className="flex h-full flex-col">
            <div className="flex items-center gap-2.5 px-5 py-5">
                <img
                    src="/images/logo/herakos-mark.svg"
                    alt=""
                    className="h-9 w-9 shrink-0 rounded-xl shadow-sm shadow-emerald-600/20"
                />
                <div className="min-w-0">
                    <p className="truncate text-sm font-extrabold text-slate-900">{siteName}</p>
                    <p className="text-[11px] font-medium text-slate-500">
                        {tone === 'portal' ? 'Portal Penghuni' : 'Panel Pengelola'}
                    </p>
                </div>
            </div>

            <nav className="flex-1 space-y-5 overflow-y-auto px-3 pb-4">
                {groups.map((group, index) => {
                    const items = group.items.filter((item) => item.visible);

                    if (items.length === 0) {
                        return null;
                    }

                    return (
                        <div key={index}>
                            {group.title ? (
                                <p className="mb-1.5 px-3 text-[10px] font-bold tracking-wider text-slate-400 uppercase">{group.title}</p>
                            ) : null}
                            <div className="space-y-0.5">
                                {items.map((item) => {
                                    const active = item.exact ? pathname === item.href : pathname === item.href || pathname.startsWith(item.href + '/');
                                    const Icon = item.icon;

                                    return (
                                        <Link
                                            key={item.href}
                                            href={item.href}
                                            onClick={onNavigate}
                                            className={`hk-menu-item ${active ? 'hk-menu-item-active' : ''}`}
                                        >
                                            <Icon className="h-4 w-4 shrink-0" />
                                            {item.label}
                                        </Link>
                                    );
                                })}
                            </div>
                        </div>
                    );
                })}
            </nav>

            <div className="border-t border-slate-100 p-3">
                <div className="flex items-center gap-3 rounded-xl px-2 py-2">
                    <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-700">
                        {initials(user.name)}
                    </div>
                    <div className="min-w-0 flex-1">
                        <p className="truncate text-sm font-semibold text-slate-900">{user.name}</p>
                        <p className="truncate text-xs text-slate-500">{user.role_label}</p>
                    </div>
                </div>
                <div className="mt-1 grid grid-cols-2 gap-1">
                    <Link href="/profil" onClick={onNavigate} className="hk-btn hk-btn-ghost hk-btn-sm">
                        <User className="h-3.5 w-3.5" /> Profil
                    </Link>
                    <button
                        type="button"
                        onClick={() => router.post('/keluar')}
                        className="hk-btn hk-btn-ghost hk-btn-sm text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                    >
                        <LogOut className="h-3.5 w-3.5" /> Keluar
                    </button>
                </div>
            </div>
        </div>
    );
}

function NotificationBell() {
    const shared = useShared();
    const sharedNotifications = shared.notifications ?? EMPTY_NOTIFICATIONS;
    const [items, setItems] = useState<NotificationItem[]>(sharedNotifications.items);
    const [unread, setUnread] = useState(sharedNotifications.unread_count);
    const [open, setOpen] = useState(false);
    const [permission, setPermission] = useState<string>(() =>
        typeof window !== 'undefined' && 'Notification' in window ? Notification.permission : 'unsupported',
    );
    const pushConfig = sharedNotifications.push ?? EMPTY_PUSH;
    const pushSupported =
        typeof window !== 'undefined' && 'Notification' in window && 'serviceWorker' in navigator && 'PushManager' in window;
    const [pushSubscribed, setPushSubscribed] = useState(false);
    const [pushBusy, setPushBusy] = useState(false);
    const pushSubscribedRef = useRef(false);
    const seenIds = useRef<Set<string>>(new Set(sharedNotifications.items.map((item) => item.id)));

    useEffect(() => {
        pushSubscribedRef.current = pushSubscribed;
    }, [pushSubscribed]);

    // Cek apakah perangkat ini sudah berlangganan Web Push.
    useEffect(() => {
        if (!pushSupported) {
            return;
        }

        let cancelled = false;

        navigator.serviceWorker.ready
            .then(async (registration) => {
                const existing = await registration.pushManager.getSubscription().catch(() => null);

                if (!cancelled) {
                    setPushSubscribed(Boolean(existing));
                }
            })
            .catch(() => {});

        return () => {
            cancelled = true;
        };
    }, [pushSupported]);

    // Sinkronkan daftar dengan props Inertia terbaru (setelah navigasi / tandai dibaca).
    useEffect(() => {
        setItems(sharedNotifications.items);
        setUnread(sharedNotifications.unread_count);
        sharedNotifications.items.forEach((item) => seenIds.current.add(item.id));
    }, [sharedNotifications]);

    // Polling ringan untuk notifikasi baru; tampilkan notifikasi browser bila pengguna mengizinkan.
    useEffect(() => {
        const poll = async () => {
            try {
                const response = await fetch('/notifikasi/terbaru', {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });

                if (!response.ok) {
                    return;
                }

                const data = (await response.json()) as NotificationsShared;
                const fresh = data.items ?? [];
                const newOnes = fresh.filter((item) => !item.read_at && !seenIds.current.has(item.id));
                fresh.forEach((item) => seenIds.current.add(item.id));

                setItems(fresh);
                setUnread(Number(data.unread_count ?? 0));

                // Bila sudah berlangganan Web Push, notifikasi sistem ditampilkan oleh service worker (tanpa duplikasi).
                if (newOnes.length > 0 && typeof Notification !== 'undefined' && Notification.permission === 'granted' && !pushSubscribedRef.current) {
                    const latestItem = newOnes[0];
                    const show = async () => {
                        const options: NotificationOptions = {
                            body: latestItem.body,
                            icon: '/icons/icon-192.png',
                            badge: '/icons/icon-192.png',
                            tag: latestItem.id,
                            data: { url: latestItem.url || '/notifikasi' },
                        };
                        const registration = 'serviceWorker' in navigator ? await navigator.serviceWorker.getRegistration().catch(() => undefined) : undefined;

                        if (registration) {
                            await registration.showNotification(latestItem.title, options);
                        } else {
                            new Notification(latestItem.title, options);
                        }
                    };

                    show().catch(() => {});
                }
            } catch {
                // Offline atau server tidak tersedia: coba lagi pada interval berikutnya.
            }
        };

        const timer = window.setInterval(poll, 45_000);

        return () => window.clearInterval(timer);
    }, []);

    const enableBrowserNotifications = async () => {
        if (typeof Notification === 'undefined') {
            return;
        }

        setPushBusy(true);

        try {
            let result = Notification.permission;

            if (result === 'default') {
                result = await Notification.requestPermission();
            }

            setPermission(result);

            if (result !== 'granted' || !pushConfig.enabled || !pushConfig.public_key || !pushSupported) {
                return;
            }

            const registration = await navigator.serviceWorker.ready;
            let subscription = await registration.pushManager.getSubscription();

            if (!subscription) {
                subscription = await registration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: urlBase64ToUint8Array(pushConfig.public_key) as BufferSource,
                });
            }

            const json = subscription.toJSON();
            const response = await fetch('/notifikasi/push/langganan', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': metaCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    endpoint: json.endpoint,
                    keys: { p256dh: json.keys?.p256dh, auth: json.keys?.auth },
                    contentEncoding: 'aes128gcm',
                }),
            });

            if (response.ok) {
                setPushSubscribed(true);
            }
        } catch {
            // Izin ditolak, browser tidak mendukung push, atau koneksi gagal.
        } finally {
            setPushBusy(false);
        }
    };

    const disablePushNotifications = async () => {
        setPushBusy(true);

        try {
            const registration = await navigator.serviceWorker.ready;
            const subscription = await registration.pushManager.getSubscription();

            if (subscription) {
                await fetch('/notifikasi/push/langganan', {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': metaCsrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({ endpoint: subscription.endpoint }),
                });
                await subscription.unsubscribe().catch(() => {});
            }

            setPushSubscribed(false);
        } catch {
            // Abaikan kegagalan saat menonaktifkan.
        } finally {
            setPushBusy(false);
        }
    };

    const markAllRead = () => {
        router.post('/notifikasi/baca-semua', {}, { preserveScroll: true, preserveState: true });
    };

    const openItem = (item: NotificationItem) => {
        setOpen(false);
        const visit = () => {
            if (item.url) {
                router.visit(item.url);
            }
        };

        if (item.read_at) {
            visit();

            return;
        }

        router.post(`/notifikasi/${item.id}/baca`, {}, { preserveScroll: true, preserveState: true, onSuccess: visit });
    };

    return (
        <div className="relative">
            <button
                type="button"
                onClick={() => setOpen((value) => !value)}
                className="relative rounded-xl p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-700"
                aria-label={`Notifikasi${unread > 0 ? ` (${unread} belum dibaca)` : ''}`}
                aria-expanded={open}
                title="Notifikasi"
            >
                <Bell className="h-5 w-5" />
                {unread > 0 ? (
                    <span className="absolute -top-0.5 -right-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold text-white ring-2 ring-white">
                        {unread > 99 ? '99+' : unread}
                    </span>
                ) : null}
            </button>

            {open ? (
                <>
                    <div className="fixed inset-0 z-40" onClick={() => setOpen(false)} aria-hidden="true" />
                    <div className="absolute right-0 z-50 mt-2 w-[min(22rem,calc(100vw-2rem))] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl">
                        <div className="flex items-center justify-between gap-2 border-b border-slate-100 px-4 py-3">
                            <p className="text-sm font-extrabold text-slate-900">Notifikasi</p>
                            {unread > 0 ? (
                                <button
                                    type="button"
                                    onClick={markAllRead}
                                    className="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 hover:underline"
                                >
                                    <CheckCheck className="h-3.5 w-3.5" /> Tandai semua dibaca
                                </button>
                            ) : null}
                        </div>

                        <div className="max-h-96 overflow-y-auto">
                            {items.length === 0 ? (
                                <p className="px-4 py-8 text-center text-sm text-slate-500">Belum ada notifikasi.</p>
                            ) : (
                                <ul className="divide-y divide-slate-100">
                                    {items.map((item) => (
                                        <li key={item.id}>
                                            <button
                                                type="button"
                                                onClick={() => openItem(item)}
                                                className={`block w-full px-4 py-3 text-left transition hover:bg-slate-50 ${item.read_at ? '' : 'bg-emerald-50/40'}`}
                                            >
                                                <div className="flex items-start gap-2.5">
                                                    <span className={`mt-1.5 h-2 w-2 shrink-0 rounded-full ${item.read_at ? 'bg-slate-200' : 'bg-emerald-500'}`} />
                                                    <div className="min-w-0">
                                                        <p className={`text-sm ${item.read_at ? 'font-medium text-slate-700' : 'font-bold text-slate-900'}`}>
                                                            {item.title}
                                                        </p>
                                                        <p className="mt-0.5 line-clamp-2 text-xs leading-5 whitespace-pre-line text-slate-500">{item.body}</p>
                                                        <p className="mt-1 text-[11px] text-slate-400">{item.created_label}</p>
                                                    </div>
                                                </div>
                                            </button>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </div>

                        <div className="space-y-2 border-t border-slate-100 px-4 py-3">
                            {permission !== 'granted' && permission !== 'unsupported' && permission !== 'denied' ? (
                                <button
                                    type="button"
                                    onClick={enableBrowserNotifications}
                                    disabled={pushBusy}
                                    className="hk-btn hk-btn-secondary hk-btn-sm w-full"
                                >
                                    <BellRing className="h-3.5 w-3.5" />
                                    {pushBusy
                                        ? 'Memproses...'
                                        : pushConfig.enabled && pushSupported
                                          ? 'Aktifkan notifikasi (termasuk saat app tertutup)'
                                          : 'Aktifkan notifikasi browser'}
                                </button>
                            ) : null}
                            {permission === 'granted' && pushConfig.enabled && pushSupported && !pushSubscribed ? (
                                <button
                                    type="button"
                                    onClick={enableBrowserNotifications}
                                    disabled={pushBusy}
                                    className="hk-btn hk-btn-secondary hk-btn-sm w-full"
                                >
                                    <BellRing className="h-3.5 w-3.5" /> {pushBusy ? 'Memproses...' : 'Aktifkan notifikasi push'}
                                </button>
                            ) : null}
                            {permission === 'granted' ? (
                                pushSubscribed ? (
                                    <div className="flex items-center justify-between gap-2">
                                        <p className="text-[11px] font-medium text-emerald-700">Notifikasi browser &amp; push aktif</p>
                                        <button
                                            type="button"
                                            onClick={disablePushNotifications}
                                            disabled={pushBusy}
                                            className="text-[11px] font-semibold text-slate-400 transition hover:text-rose-600"
                                        >
                                            Matikan push
                                        </button>
                                    </div>
                                ) : (
                                    <p className="text-center text-[11px] font-medium text-emerald-700">Notifikasi browser aktif (saat app terbuka)</p>
                                )
                            ) : null}
                            {permission === 'denied' ? (
                                <p className="text-center text-[11px] leading-4 text-slate-400">
                                    Izin notifikasi diblokir browser. Aktifkan lewat pengaturan situs bila ingin menerima notifikasi.
                                </p>
                            ) : null}
                            <Link
                                href="/notifikasi"
                                onClick={() => setOpen(false)}
                                className="block text-center text-xs font-semibold text-emerald-700 hover:underline"
                            >
                                Lihat semua notifikasi
                            </Link>
                        </div>
                    </div>
                </>
            ) : null}
        </div>
    );
}

function AppShell({
    groups,
    tone,
    children,
}: {
    groups: NavGroup[];
    tone: 'manager' | 'portal';
    children: ReactNode;
}) {
    const { auth, site } = useShared();
    const { canInstall, install } = useInstallPrompt();
    const [mobileOpen, setMobileOpen] = useState(false);
    const url = usePage().url;
    const user = auth.user!;
    const pathname = url.split('?')[0];
    const activeLabel = pathname.startsWith('/notifikasi')
        ? 'Notifikasi'
        : (groups
              .flatMap((group) => group.items.filter((item) => item.visible))
              .filter((item) => (item.exact ? pathname === item.href : pathname === item.href || pathname.startsWith(item.href + '/')))
              .sort((a, b) => b.href.length - a.href.length)[0]?.label ?? 'Profil');

    useEffect(() => {
        setMobileOpen(false);
    }, [url]);

    return (
        <div className="min-h-screen bg-slate-50">
            <aside className="fixed inset-y-0 left-0 z-30 hidden w-64 border-r border-slate-200 bg-white lg:block">
                <SidebarContent siteName={site.name} groups={groups} url={url} user={user} tone={tone} />
            </aside>

            {mobileOpen ? (
                <div className="fixed inset-0 z-40 lg:hidden">
                    <div className="absolute inset-0 bg-slate-900/50" onClick={() => setMobileOpen(false)} />
                    <aside className="absolute inset-y-0 left-0 w-72 bg-white shadow-xl">
                        <button
                            type="button"
                            onClick={() => setMobileOpen(false)}
                            className="absolute top-4 right-3 rounded-lg p-1.5 text-slate-400 hover:bg-slate-100"
                        >
                            <X className="h-5 w-5" />
                        </button>
                        <SidebarContent
                            siteName={site.name}
                            groups={groups}
                            url={url}
                            user={user}
                            tone={tone}
                            onNavigate={() => setMobileOpen(false)}
                        />
                    </aside>
                </div>
            ) : null}

            <div className="lg:pl-64">
                <header className="sticky top-0 z-20 flex h-14 items-center gap-3 border-b border-slate-200 bg-white/90 px-4 backdrop-blur sm:px-6">
                    <button
                        type="button"
                        onClick={() => setMobileOpen(true)}
                        className="rounded-lg p-2 text-slate-500 hover:bg-slate-100 lg:hidden"
                        aria-label="Buka menu navigasi"
                    >
                        <Menu className="h-5 w-5" />
                    </button>
                    <p className="min-w-0 truncate text-sm font-semibold text-slate-700">{activeLabel}</p>
                    <div className="ml-auto flex shrink-0 items-center gap-1.5 sm:gap-2">
                        {canInstall ? (
                            <button
                                type="button"
                                onClick={install}
                                className="hk-btn hk-btn-secondary hk-btn-sm"
                                title="Pasang Herakos sebagai aplikasi"
                            >
                                <Download className="h-3.5 w-3.5" /> <span className="hidden sm:inline">Pasang aplikasi</span>
                            </button>
                        ) : null}
                        <NotificationBell />
                        {tone === 'manager' ? (
                            <a href="/" target="_blank" rel="noreferrer" className="hk-btn hk-btn-ghost hk-btn-sm">
                                <Globe className="h-3.5 w-3.5" /> <span className="hidden sm:inline">Website publik</span>
                            </a>
                        ) : null}
                    </div>
                </header>

                <main className="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                    <FlashStack />
                    {children}
                </main>
            </div>
        </div>
    );
}

export function ManageLayout({ children }: { children: ReactNode }) {
    const { access, site } = useShared();
    const can = (permission: string) => access.is_manager || access.permissions.includes(permission);

    const groups: NavGroup[] = [
        {
            title: 'Operasional',
            items: [
                { label: 'Dashboard', href: '/manage', icon: LayoutDashboard, visible: true, exact: true },
                { label: 'Properti', href: '/manage/properti', icon: Building2, visible: can('properties.update') },
                { label: 'Unit', href: '/manage/unit', icon: DoorOpen, visible: can('units.manage') },
                {
                    label: 'Kalender',
                    href: '/manage/kalender',
                    icon: CalendarDays,
                    visible: can('units.manage') || can('tenancies.manage') || can('bookings.view') || can('bookings.manage'),
                },
                {
                    label: 'Penghuni',
                    href: '/manage/penghuni',
                    icon: Users,
                    visible: can('tenants.manage') || can('tenancies.manage'),
                },
                {
                    label: 'Kontrak',
                    href: '/manage/kontrak',
                    icon: FileText,
                    visible: can('tenancies.manage') || can('invoices.manage') || can('tenants.manage'),
                },
                {
                    label: 'Booking',
                    href: '/manage/booking',
                    icon: CalendarCheck,
                    visible: can('bookings.view') || can('bookings.manage') || can('bookings.verify'),
                },
                { label: 'Prospek', href: '/manage/prospek', icon: MessageSquare, visible: can('inquiries.manage') },
                { label: 'Laporan Kerusakan', href: '/manage/laporan-kerusakan', icon: Wrench, visible: can('maintenance.manage') },
                { label: 'Pengumuman', href: '/manage/pengumuman', icon: Megaphone, visible: can('tenants.manage') },
            ],
        },
        {
            title: 'Keuangan',
            items: [
                {
                    label: 'Tagihan',
                    href: '/manage/tagihan',
                    icon: Receipt,
                    visible: can('invoices.manage') || can('payments.verify') || can('payments.record'),
                },
                {
                    label: 'Pembayaran',
                    href: '/manage/pembayaran',
                    icon: Wallet,
                    visible: can('invoices.manage') || can('payments.verify') || can('payments.record') || can('bookings.verify'),
                },
                { label: 'Pengeluaran', href: '/manage/pengeluaran', icon: TrendingDown, visible: can('expenses.manage') },
                {
                    label: 'Rekonsiliasi',
                    href: '/manage/rekonsiliasi',
                    icon: Landmark,
                    visible: can('payments.verify') || can('payments.record') || can('invoices.manage'),
                },
                {
                    label: 'Laporan',
                    href: '/manage/laporan',
                    icon: BarChart3,
                    visible: can('reports.view') || can('reports.finance'),
                },
            ],
        },
        {
            title: 'Owner',
            items: [
                { label: 'Staf', href: '/manage/staf', icon: UserCog, visible: access.is_manager },
                { label: 'Impor Data', href: '/manage/impor', icon: Upload, visible: access.is_manager },
                { label: 'Log Aktivitas', href: '/manage/log-aktivitas', icon: History, visible: access.is_manager },
                { label: 'Langganan', href: '/manage/langganan', icon: CreditCard, visible: access.is_manager },
                { label: 'QRIS', href: '/manage/qris', icon: QrCode, visible: access.is_manager },
                { label: 'Pengaturan', href: '/manage/pengaturan', icon: Settings, visible: access.is_manager },
            ],
        },
    ];

    return (
        <AppShell groups={groups} tone="manager">
            {children}
        </AppShell>
    );
}

export function PortalLayout({ children }: { children: ReactNode }) {
    const groups: NavGroup[] = [
        {
            title: 'Portal Penghuni',
            items: [
                { label: 'Dashboard', href: '/portal', icon: LayoutDashboard, visible: true, exact: true },
                { label: 'Tagihan', href: '/portal/tagihan', icon: Receipt, visible: true },
                { label: 'Pembayaran', href: '/portal/pembayaran', icon: CreditCard, visible: true },
                { label: 'Perpanjangan', href: '/portal/perpanjangan', icon: CalendarClock, visible: true },
                { label: 'Lapor Kerusakan', href: '/portal/laporan', icon: Wrench, visible: true },
                { label: 'Pengumuman', href: '/portal/pengumuman', icon: Megaphone, visible: true },
            ],
        },
    ];

    return (
        <AppShell groups={groups} tone="portal">
            {children}
        </AppShell>
    );
}

export function AuthLayout({ children }: { children: ReactNode }) {
    const { site } = useShared();

    return (
        <div className="relative flex min-h-screen items-center justify-center overflow-hidden bg-gradient-to-br from-emerald-50 via-white to-teal-50 px-4 py-10">
            <div className="pointer-events-none absolute -top-24 -right-24 h-72 w-72 rounded-full bg-emerald-200/40 blur-3xl" />
            <div className="pointer-events-none absolute -bottom-24 -left-24 h-72 w-72 rounded-full bg-teal-200/40 blur-3xl" />
            <div className="relative w-full max-w-md">
                <div className="mb-6 text-center">
                    <Link href="/" className="inline-flex items-center gap-2.5">
                        <img
                            src="/images/logo/herakos-mark.svg"
                            alt=""
                            className="h-11 w-11 shrink-0 rounded-2xl shadow-lg shadow-emerald-600/25"
                        />
                        <span className="text-left">
                            <span className="block text-lg font-extrabold text-slate-900">{site.name}</span>
                            <span className="block text-xs text-slate-500">{site.tagline}</span>
                        </span>
                    </Link>
                </div>
                {children}
                <p className="mt-6 text-center text-xs text-slate-400">
                    <Link href="/" className="hover:text-emerald-700">
                        ← Kembali ke website
                    </Link>
                </p>
            </div>
        </div>
    );
}

export function PlatformLayout({ children }: { children: ReactNode }) {
    const groups: NavGroup[] = [
        {
            title: 'Admin Platform',
            items: [
                { label: 'Organisasi', href: '/platform', icon: Building2, visible: true, exact: true },
                { label: 'Artikel SEO', href: '/platform/artikel', icon: FileText, visible: true },
                { label: 'Pengaturan Situs', href: '/platform/pengaturan', icon: Settings, visible: true },
            ],
        },
    ];

    return (
        <AppShell groups={groups} tone="manager">
            {children}
        </AppShell>
    );
}

export function RoleLayout({ children }: { children: ReactNode }) {
    const { access } = useShared();

    return access.is_tenant ? <PortalLayout>{children}</PortalLayout> : <ManageLayout>{children}</ManageLayout>;
}

// Inertia v3 mengenali layout resolver dari fungsi tanpa `prototype` (arrow function).
// Fungsi deklarasi biasa (`function ...`) dianggap komponen layout, bukan resolver.
export const manageLayout = (page: ReactNode) => <ManageLayout>{page}</ManageLayout>;

export const portalLayout = (page: ReactNode) => <PortalLayout>{page}</PortalLayout>;

export const authLayout = (page: ReactNode) => <AuthLayout>{page}</AuthLayout>;

export const platformLayout = (page: ReactNode) => <PlatformLayout>{page}</PlatformLayout>;

export const roleLayout = (page: ReactNode) => <RoleLayout>{page}</RoleLayout>;
