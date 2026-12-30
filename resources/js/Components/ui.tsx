import { Link } from '@inertiajs/react';
import { Inbox, X } from 'lucide-react';
import { useEffect, type ReactNode } from 'react';
import type { Paginator } from '../types';

export function formatRupiah(value: number | string | null | undefined): string {
    const amount = Math.round(Number(value ?? 0) || 0);

    return 'Rp ' + amount.toLocaleString('id-ID');
}

export function formatDate(value?: string | null): string {
    if (!value) {
        return '-';
    }

    const date = new Date(value.length <= 10 ? `${value}T00:00:00` : value);

    if (Number.isNaN(date.getTime())) {
        return value;
    }

    return date.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
}

export function formatDateTime(value?: string | null): string {
    if (!value) {
        return '-';
    }

    const date = new Date(value.length <= 10 ? `${value}T00:00:00` : value);

    if (Number.isNaN(date.getTime())) {
        return value;
    }

    return (
        date.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) +
        ' ' +
        date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
    );
}

export function todayString(offsetDays = 0): string {
    const date = new Date();
    date.setDate(date.getDate() + offsetDays);

    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

export function addMonths(dateString: string, months: number): string {
    const date = new Date(`${dateString}T00:00:00`);
    const day = date.getDate();
    date.setDate(1);
    date.setMonth(date.getMonth() + months);
    const lastDay = new Date(date.getFullYear(), date.getMonth() + 1, 0).getDate();
    date.setDate(Math.min(day, lastDay));

    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
}

const badgeColors: Record<string, string> = {
    emerald: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
    teal: 'bg-teal-50 text-teal-700 ring-teal-600/20',
    amber: 'bg-amber-50 text-amber-700 ring-amber-600/20',
    rose: 'bg-rose-50 text-rose-700 ring-rose-600/20',
    sky: 'bg-sky-50 text-sky-700 ring-sky-600/20',
    slate: 'bg-slate-100 text-slate-600 ring-slate-500/20',
    violet: 'bg-violet-50 text-violet-700 ring-violet-600/20',
};

export function Badge({ color = 'slate', children }: { color?: string; children: ReactNode }) {
    return (
        <span
            className={`inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-semibold whitespace-nowrap ring-1 ring-inset ${
                badgeColors[color] ?? badgeColors.slate
            }`}
        >
            {children}
        </span>
    );
}

export function PageHeader({
    title,
    description,
    children,
}: {
    title: string;
    description?: string;
    children?: ReactNode;
}) {
    return (
        <div className="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 className="text-2xl font-bold tracking-tight text-slate-900">{title}</h1>
                {description ? <p className="mt-1 text-sm text-slate-500">{description}</p> : null}
            </div>
            {children ? <div className="flex flex-wrap items-center gap-2">{children}</div> : null}
        </div>
    );
}

export function StatCard({
    label,
    value,
    hint,
    color = 'emerald',
    icon,
}: {
    label: string;
    value: ReactNode;
    hint?: ReactNode;
    color?: string;
    icon?: ReactNode;
}) {
    const iconColors: Record<string, string> = {
        emerald: 'bg-emerald-50 text-emerald-600',
        teal: 'bg-teal-50 text-teal-600',
        amber: 'bg-amber-50 text-amber-600',
        rose: 'bg-rose-50 text-rose-600',
        sky: 'bg-sky-50 text-sky-600',
        slate: 'bg-slate-100 text-slate-600',
    };

    return (
        <div className="hk-card p-5">
            <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                    <p className="text-xs font-semibold tracking-wide text-slate-500 uppercase">{label}</p>
                    <p className="mt-2 truncate text-2xl font-bold text-slate-900">{value}</p>
                    {hint ? <p className="mt-1 text-xs text-slate-500">{hint}</p> : null}
                </div>
                {icon ? (
                    <div className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ${iconColors[color] ?? iconColors.emerald}`}>
                        {icon}
                    </div>
                ) : null}
            </div>
        </div>
    );
}

export function Modal({
    open,
    onClose,
    title,
    description,
    children,
    size = 'md',
}: {
    open: boolean;
    onClose: () => void;
    title: string;
    description?: string;
    children: ReactNode;
    size?: 'md' | 'lg' | 'xl';
}) {
    useEffect(() => {
        if (!open) {
            return;
        }

        const handler = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                onClose();
            }
        };

        document.addEventListener('keydown', handler);
        document.body.style.overflow = 'hidden';

        return () => {
            document.removeEventListener('keydown', handler);
            document.body.style.overflow = '';
        };
    }, [open, onClose]);

    if (!open) {
        return null;
    }

    const sizes = { md: 'max-w-lg', lg: 'max-w-2xl', xl: 'max-w-4xl' };

    return (
        <div className="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto p-4 sm:p-6">
            <div className="fixed inset-0 bg-slate-900/50 backdrop-blur-sm" onClick={onClose} />
            <div className={`relative z-10 my-4 w-full ${sizes[size]} rounded-2xl bg-white shadow-2xl`}>
                <div className="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-4">
                    <div>
                        <h2 className="text-lg font-bold text-slate-900">{title}</h2>
                        {description ? <p className="mt-0.5 text-sm text-slate-500">{description}</p> : null}
                    </div>
                    <button type="button" onClick={onClose} className="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                        <X className="h-5 w-5" />
                    </button>
                </div>
                <div className="px-6 py-5">{children}</div>
            </div>
        </div>
    );
}

export function Field({
    label,
    error,
    hint,
    children,
    className = '',
}: {
    label?: string;
    error?: string;
    hint?: string;
    children: ReactNode;
    className?: string;
}) {
    return (
        <div className={className}>
            {label ? <label className="hk-label">{label}</label> : null}
            {children}
            {hint && !error ? <p className="mt-1 text-xs text-slate-500">{hint}</p> : null}
            {error ? <p className="mt-1 text-xs font-medium text-rose-600">{error}</p> : null}
        </div>
    );
}

export function EmptyState({ title, description, action }: { title: string; description?: string; action?: ReactNode }) {
    return (
        <div className="flex flex-col items-center justify-center px-6 py-12 text-center">
            <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                <Inbox className="h-6 w-6" />
            </div>
            <p className="mt-3 text-sm font-semibold text-slate-700">{title}</p>
            {description ? <p className="mt-1 max-w-md text-sm text-slate-500">{description}</p> : null}
            {action ? <div className="mt-4">{action}</div> : null}
        </div>
    );
}

export function Pagination({ paginator }: { paginator: Paginator }) {
    if (!paginator || paginator.last_page <= 1) {
        return null;
    }

    const labelFor = (label: string) => {
        if (label.includes('Previous') || label.includes('&laquo;')) {
            return 'Sebelumnya';
        }

        if (label.includes('Next') || label.includes('&raquo;')) {
            return 'Berikutnya';
        }

        return label;
    };

    return (
        <div className="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-4 py-3 sm:flex-row">
            <p className="text-xs text-slate-500">
                Menampilkan {paginator.from ?? 0}–{paginator.to ?? 0} dari {paginator.total} data
            </p>
            <div className="flex flex-wrap items-center gap-1">
                {paginator.links.map((link, index) =>
                    link.url ? (
                        <Link
                            key={index}
                            href={link.url}
                            preserveState
                            className={`rounded-lg px-3 py-1.5 text-xs font-medium transition ${
                                link.active
                                    ? 'bg-emerald-600 text-white'
                                    : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                            }`}
                        >
                            {labelFor(link.label)}
                        </Link>
                    ) : (
                        <span
                            key={index}
                            className="cursor-not-allowed rounded-lg border border-slate-100 bg-slate-50 px-3 py-1.5 text-xs text-slate-400"
                        >
                            {labelFor(link.label)}
                        </span>
                    ),
                )}
            </div>
        </div>
    );
}

export function SectionCard({
    title,
    description,
    action,
    children,
    className = '',
    bodyClassName = 'p-5',
}: {
    title?: string;
    description?: string;
    action?: ReactNode;
    children: ReactNode;
    className?: string;
    bodyClassName?: string;
}) {
    return (
        <section className={`hk-card ${className}`}>
            {title ? (
                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div>
                        <h2 className="text-base font-bold text-slate-900">{title}</h2>
                        {description ? <p className="mt-0.5 text-xs text-slate-500">{description}</p> : null}
                    </div>
                    {action}
                </div>
            ) : null}
            <div className={bodyClassName}>{children}</div>
        </section>
    );
}

export function Th({ children, className = '' }: { children?: ReactNode; className?: string }) {
    return <th className={`hk-th ${className}`}>{children}</th>;
}

export function Td({ children, className = '' }: { children?: ReactNode; className?: string }) {
    return <td className={`hk-td ${className}`}>{children}</td>;
}
