import { Head, Link, router } from '@inertiajs/react';
import { MessageCircle, RefreshCw, Search } from 'lucide-react';
import { useState } from 'react';
import { Badge, EmptyState, PageHeader, Pagination, StatCard, formatDate, formatRupiah } from '../../../Components/ui';

interface InvoiceRow {
    id: number;
    invoice_number: string;
    property_id: number;
    property: string | null;
    unit: string | null;
    tenant: string | null;
    period_start: string;
    period_end: string;
    due_date: string;
    amount: number;
    paid: number;
    remaining: number;
    status: string;
    status_label: string;
    status_color: string;
    overdue: boolean;
    has_pending: boolean;
    can_manage: boolean;
    whatsapp_url: string | null;
}

interface Props {
    invoices: {
        data: InvoiceRow[];
        current_page: number;
        last_page: number;
        from: number | null;
        to: number | null;
        total: number;
        links: { url: string | null; label: string; active: boolean }[];
    };
    properties: { id: number; name: string }[];
    summary: { outstanding: number; overdue: number; overdue_count: number };
    filters: { property_id: number | null; status: string; q: string };
    canGenerate: boolean;
}

export default function InvoicesIndex({ invoices, properties, summary, filters, canGenerate }: Props) {
    const [search, setSearch] = useState(filters.q);
    const [generating, setGenerating] = useState(false);

    const buildQuery = (overrides: Record<string, string>) => {
        const current: Record<string, string> = {
            property_id: filters.property_id ? String(filters.property_id) : '',
            status: filters.status,
            q: filters.q,
        };
        const merged = { ...current, ...overrides };
        const query: Record<string, string> = {};
        Object.entries(merged).forEach(([key, value]) => {
            if (value) query[key] = value;
        });
        return query;
    };

    const applyFilter = (key: 'property_id' | 'status', value: string) => {
        router.get('/manage/tagihan', buildQuery({ [key]: value }), { preserveState: true, replace: true });
    };

    const applySearch = (event: React.FormEvent) => {
        event.preventDefault();
        router.get('/manage/tagihan', buildQuery({ q: search }), { preserveState: true, replace: true });
    };

    const generate = () => {
        if (confirm('Buat tagihan otomatis untuk semua kontrak aktif yang mendekati jatuh tempo? Tagihan yang sudah ada tidak akan digandakan.')) {
            setGenerating(true);
            router.post('/manage/tagihan/generate', {}, { preserveScroll: true, onFinish: () => setGenerating(false) });
        }
    };

    return (
        <>
            <Head title="Tagihan" />
            <PageHeader title="Tagihan" description="Terbitkan, pantau, dan kelola tagihan sewa penghuni.">
                {canGenerate ? (
                    <button type="button" onClick={generate} disabled={generating} className="hk-btn hk-btn-primary">
                        <RefreshCw className={`h-4 w-4 ${generating ? 'animate-spin' : ''}`} />
                        {generating ? 'Memproses...' : 'Generate tagihan'}
                    </button>
                ) : null}
            </PageHeader>

            <div className="mb-5 grid gap-4 sm:grid-cols-3">
                <StatCard label="Total piutang" value={formatRupiah(summary.outstanding)} hint="Sisa tagihan belum lunas" color="amber" />
                <StatCard label="Piutang terlambat" value={formatRupiah(summary.overdue)} hint={`${summary.overdue_count} tagihan lewat jatuh tempo`} color="rose" />
                <StatCard label="Total data" value={`${invoices.total} tagihan`} hint="Sesuai filter aktif" color="slate" />
            </div>

            <div className="mb-4 flex flex-col gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm lg:flex-row lg:items-center">
                <form onSubmit={applySearch} className="relative flex-1">
                    <Search className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Cari nomor tagihan, nama penghuni, atau unit..."
                        className="hk-input pl-9"
                    />
                </form>
                <div className="flex flex-wrap gap-2">
                    <select
                        value={filters.property_id ? String(filters.property_id) : ''}
                        onChange={(e) => applyFilter('property_id', e.target.value)}
                        className="hk-input w-auto py-2"
                    >
                        <option value="">Semua properti</option>
                        {properties.map((property) => (
                            <option key={property.id} value={property.id}>
                                {property.name}
                            </option>
                        ))}
                    </select>
                    <select value={filters.status} onChange={(e) => applyFilter('status', e.target.value)} className="hk-input w-auto py-2">
                        <option value="">Semua status</option>
                        <option value="unpaid">Belum dibayar</option>
                        <option value="partial">Dibayar sebagian</option>
                        <option value="overdue">Terlambat</option>
                        <option value="paid">Lunas</option>
                        <option value="cancelled">Dibatalkan</option>
                    </select>
                </div>
            </div>

            <div className="hk-card overflow-hidden">
                {invoices.data.length === 0 ? (
                    <EmptyState title="Tidak ada tagihan" description="Tagihan akan muncul setelah kontrak dibuat atau saat tombol generate dijalankan." />
                ) : (
                    <div className="overflow-x-auto">
                        <table className="min-w-full divide-y divide-slate-100">
                            <thead className="bg-slate-50/70">
                                <tr>
                                    <th className="hk-th">No. Tagihan</th>
                                    <th className="hk-th">Penghuni &amp; Unit</th>
                                    <th className="hk-th">Periode</th>
                                    <th className="hk-th">Jatuh tempo</th>
                                    <th className="hk-th text-right">Nominal</th>
                                    <th className="hk-th text-right">Sisa</th>
                                    <th className="hk-th">Status</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {invoices.data.map((invoice) => (
                                    <tr key={invoice.id} className="hover:bg-slate-50/50">
                                        <td className="hk-td whitespace-nowrap">
                                            <Link href={`/manage/tagihan/${invoice.id}`} className="hk-link font-mono text-xs">
                                                {invoice.invoice_number}
                                            </Link>
                                            <p className="mt-0.5 text-[11px] text-slate-400">{invoice.property}</p>
                                            {invoice.whatsapp_url && invoice.remaining > 0 ? (
                                                <a
                                                    href={invoice.whatsapp_url}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="mt-1 inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700 hover:underline"
                                                    title="Kirim pengingat tagihan via WhatsApp"
                                                >
                                                    <MessageCircle className="h-3 w-3" /> Ingatkan via WhatsApp
                                                </a>
                                            ) : null}
                                        </td>
                                        <td className="hk-td">
                                            <p className="font-medium text-slate-900">{invoice.tenant ?? '-'}</p>
                                            <p className="text-xs text-slate-500">{invoice.unit ?? '-'}</p>
                                        </td>
                                        <td className="hk-td whitespace-nowrap text-xs">
                                            {formatDate(invoice.period_start)}
                                            <br />
                                            <span className="text-slate-400">s.d.</span> {formatDate(invoice.period_end)}
                                        </td>
                                        <td className="hk-td whitespace-nowrap text-xs">
                                            {formatDate(invoice.due_date)}
                                            {invoice.overdue ? <p className="mt-0.5 font-semibold text-rose-600">Terlambat</p> : null}
                                        </td>
                                        <td className="hk-td text-right whitespace-nowrap">
                                            <p className="font-semibold text-slate-900">{formatRupiah(invoice.amount)}</p>
                                            {invoice.paid > 0 ? <p className="text-xs text-emerald-700">Dibayar {formatRupiah(invoice.paid)}</p> : null}
                                        </td>
                                        <td className="hk-td text-right whitespace-nowrap font-semibold text-slate-900">{formatRupiah(invoice.remaining)}</td>
                                        <td className="hk-td">
                                            <div className="flex flex-col items-start gap-1">
                                                <Badge color={invoice.overdue ? 'rose' : invoice.status_color}>
                                                    {invoice.overdue ? 'Terlambat' : invoice.status_label}
                                                </Badge>
                                                {invoice.has_pending ? <Badge color="amber">Ada bukti menunggu verifikasi</Badge> : null}
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
                <Pagination paginator={invoices as any} />
            </div>
        </>
    );
}
