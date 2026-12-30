import { Head, Link, router } from '@inertiajs/react';
import { AlertTriangle, CheckCircle2, ChevronRight, Clock, Receipt, Wallet } from 'lucide-react';
import { Badge, EmptyState, PageHeader, SectionCard, StatCard, formatDate, formatRupiah } from '../../../Components/ui';

interface InvoiceRow {
    id: number;
    invoice_number: string;
    property: string | null;
    unit: string | null;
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
    has_qris: boolean;
}

interface Props {
    invoices: InvoiceRow[];
    summary: {
        outstanding: number;
        overdue_count: number;
        paid_count: number;
    };
    filters: {
        status: string;
    };
}

const tabs: { value: string; label: string }[] = [
    { value: '', label: 'Semua' },
    { value: 'unpaid', label: 'Belum bayar' },
    { value: 'partial', label: 'Sebagian' },
    { value: 'overdue', label: 'Terlambat' },
    { value: 'paid', label: 'Lunas' },
    { value: 'cancelled', label: 'Dibatalkan' },
];

export default function PortalInvoicesIndex({ invoices, summary, filters }: Props) {
    const activeStatus = filters.status ?? '';

    const changeTab = (status: string) => {
        router.get('/portal/tagihan', status ? { status } : {}, { preserveState: true, preserveScroll: true, replace: true });
    };

    return (
        <>
            <Head title="Tagihan Saya" />
            <PageHeader title="Tagihan Saya" description="Daftar tagihan sewa Anda. Buka detail tagihan untuk membayar via QRIS dinamis atau transfer bank." />

            <div className="grid gap-4 sm:grid-cols-3">
                <StatCard label="Total belum dibayar" value={formatRupiah(summary.outstanding)} hint="Sisa tagihan pada filter aktif" color="amber" icon={<Wallet className="h-5 w-5" />} />
                <StatCard label="Tagihan terlambat" value={summary.overdue_count} hint="Lewat jatuh tempo" color={summary.overdue_count > 0 ? 'rose' : 'emerald'} icon={<AlertTriangle className="h-5 w-5" />} />
                <StatCard label="Tagihan lunas" value={summary.paid_count} hint="Pada filter aktif" color="emerald" icon={<CheckCircle2 className="h-5 w-5" />} />
            </div>

            <div className="mt-6 flex flex-wrap gap-2">
                {tabs.map((tab) => {
                    const active = activeStatus === tab.value;

                    return (
                        <button
                            key={tab.value || 'all'}
                            type="button"
                            onClick={() => changeTab(tab.value)}
                            className={`rounded-full px-3.5 py-1.5 text-xs font-semibold transition ${
                                active ? 'bg-emerald-600 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                            }`}
                        >
                            {tab.label}
                        </button>
                    );
                })}
            </div>

            <SectionCard className="mt-4" title="Daftar tagihan" description={`${invoices.length} tagihan ditemukan.`} bodyClassName="p-0">
                {invoices.length === 0 ? (
                    <EmptyState
                        title="Tidak ada tagihan"
                        description="Belum ada tagihan untuk filter ini. Coba pilih filter lain."
                        action={
                            activeStatus ? (
                                <button type="button" onClick={() => changeTab('')} className="hk-btn hk-btn-secondary hk-btn-sm">
                                    Tampilkan semua
                                </button>
                            ) : undefined
                        }
                    />
                ) : (
                    <ul className="divide-y divide-slate-100">
                        {invoices.map((invoice) => (
                            <li key={invoice.id}>
                                <Link
                                    href={`/portal/tagihan/${invoice.id}`}
                                    className="flex flex-col gap-3 px-5 py-4 transition hover:bg-slate-50/70 sm:flex-row sm:items-center sm:justify-between"
                                >
                                    <div className="flex min-w-0 items-start gap-3">
                                        <div
                                            className={`mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ${
                                                invoice.overdue ? 'bg-rose-50 text-rose-600' : 'bg-emerald-50 text-emerald-600'
                                            }`}
                                        >
                                            <Receipt className="h-5 w-5" />
                                        </div>
                                        <div className="min-w-0">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <p className="font-mono text-sm font-semibold text-slate-900">{invoice.invoice_number}</p>
                                                <Badge color={invoice.overdue ? 'rose' : invoice.status_color}>
                                                    {invoice.overdue ? 'Terlambat' : invoice.status_label}
                                                </Badge>
                                                {invoice.has_pending ? (
                                                    <Badge color="sky">
                                                        <Clock className="h-3 w-3" /> Menunggu verifikasi
                                                    </Badge>
                                                ) : null}
                                            </div>
                                            <p className="mt-1 text-xs text-slate-500">
                                                {invoice.property ?? '-'} · {invoice.unit ?? '-'}
                                            </p>
                                            <p className="mt-0.5 text-xs text-slate-500">
                                                Periode {formatDate(invoice.period_start)} – {formatDate(invoice.period_end)} · Jatuh tempo{' '}
                                                <span className={invoice.overdue ? 'font-semibold text-rose-600' : ''}>{formatDate(invoice.due_date)}</span>
                                            </p>
                                        </div>
                                    </div>
                                    <div className="flex shrink-0 items-center justify-between gap-4 pl-13 sm:justify-end sm:pl-0">
                                        <div className="text-left sm:text-right">
                                            <p className="text-base font-bold text-slate-900">{formatRupiah(invoice.remaining > 0 ? invoice.remaining : invoice.amount)}</p>
                                            <p className="text-[11px] text-slate-500">
                                                {invoice.remaining > 0 && invoice.paid > 0
                                                    ? `Sisa dari ${formatRupiah(invoice.amount)} · dibayar ${formatRupiah(invoice.paid)}`
                                                    : invoice.remaining > 0
                                                      ? 'Belum dibayar'
                                                      : 'Lunas'}
                                            </p>
                                        </div>
                                        <ChevronRight className="h-4 w-4 text-slate-400" />
                                    </div>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </SectionCard>
        </>
    );
}
