import { Link, router, usePage } from '@inertiajs/react';
import {
    BarChart3,
    Building2,
    CalendarCheck,
    Check,
    Copy,
    CreditCard,
    DoorOpen,
    FileText,
    Globe,
    LayoutDashboard,
    LogOut,
    Menu,
    MessageSquare,
    QrCode,
    Receipt,
    Settings,
    TrendingDown,
    User,
    UserCog,
    Users,
    Wallet,
    X,
    type LucideIcon,
} from 'lucide-react';
import { useEffect, useState, type ReactNode } from 'react';
import type { PageProps } from './types';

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
    const [mobileOpen, setMobileOpen] = useState(false);
    const url = usePage().url;
    const user = auth.user!;
    const activeLabel =
        groups
            .flatMap((group) => group.items.filter((item) => item.visible))
            .filter((item) => {
                const pathname = url.split('?')[0];
                return item.exact ? pathname === item.href : pathname === item.href || pathname.startsWith(item.href + '/');
            })
            .sort((a, b) => b.href.length - a.href.length)[0]?.label ?? 'Profil';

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
                    >
                        <Menu className="h-5 w-5" />
                    </button>
                    <p className="text-sm font-semibold text-slate-700">{activeLabel}</p>
                    <div className="ml-auto flex items-center gap-2">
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

export function RoleLayout({ children }: { children: ReactNode }) {
    const { access } = useShared();

    return access.is_tenant ? <PortalLayout>{children}</PortalLayout> : <ManageLayout>{children}</ManageLayout>;
}

// Inertia v3 mengenali layout resolver dari fungsi tanpa `prototype` (arrow function).
// Fungsi deklarasi biasa (`function ...`) dianggap komponen layout, bukan resolver.
export const manageLayout = (page: ReactNode) => <ManageLayout>{page}</ManageLayout>;

export const portalLayout = (page: ReactNode) => <PortalLayout>{page}</PortalLayout>;

export const authLayout = (page: ReactNode) => <AuthLayout>{page}</AuthLayout>;

export const roleLayout = (page: ReactNode) => <RoleLayout>{page}</RoleLayout>;
