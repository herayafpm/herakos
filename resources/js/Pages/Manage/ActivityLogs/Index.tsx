import { Head, router } from '@inertiajs/react';
import { Filter, RotateCcw, ScrollText } from 'lucide-react';
import { useState } from 'react';
import { Badge, EmptyState, Field, PageHeader, Pagination, SectionCard, formatDateTime } from '../../../Components/ui';
import type { Paginator } from '../../../types';

interface LogRow {
    id: number;
    created_at: string | null;
    created_label: string | null;
    user: { id: number; name: string; email: string; role_label: string } | null;
    property: { id: number; name: string } | null;
    action: string;
    description: string | null;
    subject: string | null;
    changes: Record<string, unknown>;
    ip_address: string | null;
}

interface Option {
    id: number;
    name: string;
}

interface Filters {
    user_id: number | null;
    property_id: number | null;
    action: string;
    from: string | null;
    to: string | null;
    q: string;
}

interface Props {
    logs: Paginator<LogRow>;
    users: (Option & { email: string; role_label: string })[];
    properties: Option[];
    actions: string[];
    filters: Filters;
}

function actionColor(action: string): string {
    if (action.startsWith('payment.') || action.startsWith('mutation.matched')) return 'emerald';
    if (action.includes('deleted') || action.includes('rejected') || action.includes('cancelled')) return 'rose';
    if (action.startsWith('staff.') || action.startsWith('setting.') || action.startsWith('qris.')) return 'violet';
    if (action.startsWith('invoice.') || action.startsWith('tenancy.')) return 'sky';
    if (action.startsWith('booking.') || action.startsWith('renewal.')) return 'amber';
    return 'slate';
}

export default function ActivityLogsIndex({ logs, users, properties, actions, filters }: Props) {
    const [form, setForm] = useState({
        user_id: filters.user_id ? String(filters.user_id) : '',
        property_id: filters.property_id ? String(filters.property_id) : '',
        action: filters.action ?? '',
        from: filters.from ?? '',
        to: filters.to ?? '',
        q: filters.q ?? '',
    });

    const apply = (event: React.FormEvent) => {
        event.preventDefault();
        router.get(
            '/manage/log-aktivitas',
            {
                user_id: form.user_id || undefined,
                property_id: form.property_id || undefined,
                action: form.action || undefined,
                from: form.from || undefined,
                to: form.to || undefined,
                q: form.q || undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const reset = () => {
        router.get('/manage/log-aktivitas', {}, { preserveState: false, replace: true });
    };

    return (
        <>
            <Head title="Log Aktivitas" />
            <PageHeader
                title="Log Aktivitas"
                description="Jejak audit seluruh aksi penting pengelola: pembayaran, tagihan, kontrak, booking, staf, pengaturan, dan lainnya."
            />

            <SectionCard title="Filter log" description="Khusus owner. Gunakan kombinasi filter untuk mempersempit hasil.">
                <form onSubmit={apply} className="space-y-4">
                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        <Field label="Pengguna">
                            <select value={form.user_id} onChange={(event) => setForm({ ...form, user_id: event.target.value })} className="hk-input">
                                <option value="">Semua pengguna</option>
                                {users.map((user) => (
                                    <option key={user.id} value={user.id}>
                                        {user.name} ({user.role_label}) · {user.email}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Field label="Aksi">
                            <select value={form.action} onChange={(event) => setForm({ ...form, action: event.target.value })} className="hk-input">
                                <option value="">Semua aksi</option>
                                {actions.map((action) => (
                                    <option key={action} value={action}>
                                        {action}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Field label="Properti">
                            <select value={form.property_id} onChange={(event) => setForm({ ...form, property_id: event.target.value })} className="hk-input">
                                <option value="">Semua properti</option>
                                {properties.map((property) => (
                                    <option key={property.id} value={property.id}>
                                        {property.name}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Field label="Dari tanggal">
                            <input type="date" value={form.from} onChange={(event) => setForm({ ...form, from: event.target.value })} className="hk-input" />
                        </Field>
                        <Field label="Sampai tanggal">
                            <input type="date" value={form.to} onChange={(event) => setForm({ ...form, to: event.target.value })} className="hk-input" />
                        </Field>
                        <Field label="Kata kunci" hint="Cari pada deskripsi atau nama aksi.">
                            <input
                                value={form.q}
                                onChange={(event) => setForm({ ...form, q: event.target.value })}
                                className="hk-input"
                                placeholder="Contoh: INV-202612 atau pembayaran"
                            />
                        </Field>
                    </div>
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <p className="text-xs text-slate-500">
                            Menampilkan <span className="font-semibold text-slate-700">{logs.total}</span> aktivitas
                            {logs.from && logs.to ? ` (baris ${logs.from}–${logs.to})` : ''}.
                        </p>
                        <div className="flex items-center gap-2">
                            <button type="button" onClick={reset} className="hk-btn hk-btn-secondary hk-btn-sm">
                                <RotateCcw className="h-3.5 w-3.5" /> Reset
                            </button>
                            <button type="submit" className="hk-btn hk-btn-primary hk-btn-sm">
                                <Filter className="h-3.5 w-3.5" /> Terapkan filter
                            </button>
                        </div>
                    </div>
                </form>
            </SectionCard>

            <div className="mt-6">
                <SectionCard title="Riwayat aktivitas" bodyClassName="p-0">
                    {logs.data.length === 0 ? (
                        <EmptyState
                            title="Tidak ada aktivitas"
                            description="Tidak ada log yang cocok dengan filter. Coba longgarkan filter atau reset pencarian."
                            action={
                                <button type="button" onClick={reset} className="hk-btn hk-btn-secondary hk-btn-sm">
                                    Reset filter
                                </button>
                            }
                        />
                    ) : (
                        <>
                            <div className="overflow-x-auto">
                                <table className="min-w-full divide-y divide-slate-100">
                                    <thead className="bg-slate-50/70">
                                        <tr>
                                            <th className="hk-th">Waktu</th>
                                            <th className="hk-th">Pengguna</th>
                                            <th className="hk-th">Aksi</th>
                                            <th className="hk-th">Deskripsi</th>
                                            <th className="hk-th">Properti</th>
                                            <th className="hk-th">Perubahan</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {logs.data.map((log) => {
                                            const changeEntries = Object.entries(log.changes ?? {});
                                            return (
                                                <tr key={log.id} className="align-top">
                                                    <td className="hk-td whitespace-nowrap text-xs">
                                                        <span className="font-medium text-slate-800">{formatDateTime(log.created_at)}</span>
                                                        <span className="block text-[11px] text-slate-400">{log.created_label}</span>
                                                    </td>
                                                    <td className="hk-td text-xs">
                                                        {log.user ? (
                                                            <>
                                                                <span className="block font-semibold text-slate-800">{log.user.name}</span>
                                                                <span className="block text-[11px] text-slate-400">{log.user.role_label}</span>
                                                            </>
                                                        ) : (
                                                            <span className="text-slate-400">Sistem</span>
                                                        )}
                                                    </td>
                                                    <td className="hk-td">
                                                        <Badge color={actionColor(log.action)}>
                                                            <ScrollText className="h-3 w-3" />
                                                            <span className="font-mono text-[11px]">{log.action}</span>
                                                        </Badge>
                                                    </td>
                                                    <td className="hk-td max-w-md text-xs leading-5 text-slate-700">
                                                        {log.description || '-'}
                                                        {log.subject ? <span className="mt-0.5 block font-mono text-[11px] text-slate-400">{log.subject}</span> : null}
                                                        {log.ip_address ? <span className="block text-[11px] text-slate-400">IP {log.ip_address}</span> : null}
                                                    </td>
                                                    <td className="hk-td text-xs whitespace-nowrap text-slate-600">{log.property?.name ?? '-'}</td>
                                                    <td className="hk-td text-xs">
                                                        {changeEntries.length > 0 ? (
                                                            <details className="max-w-xs">
                                                                <summary className="cursor-pointer text-[11px] font-semibold text-emerald-700 hover:underline">
                                                                    {changeEntries.length} perubahan
                                                                </summary>
                                                                <dl className="mt-1.5 space-y-1 rounded-lg bg-slate-50 p-2 text-[11px]">
                                                                    {changeEntries.map(([key, value]) => (
                                                                        <div key={key} className="break-all">
                                                                            <dt className="inline font-mono text-slate-500">{key}: </dt>
                                                                            <dd className="inline text-slate-700">
                                                                                {typeof value === 'object' && value !== null ? JSON.stringify(value) : String(value ?? '-')}
                                                                            </dd>
                                                                        </div>
                                                                    ))}
                                                                </dl>
                                                            </details>
                                                        ) : (
                                                            <span className="text-slate-300">-</span>
                                                        )}
                                                    </td>
                                                </tr>
                                            );
                                        })}
                                    </tbody>
                                </table>
                            </div>
                            <div className="border-t border-slate-100 px-4 py-3">
                                <Pagination paginator={logs} />
                            </div>
                        </>
                    )}
                </SectionCard>
            </div>
        </>
    );
}
