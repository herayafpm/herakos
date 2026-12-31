import { Head, Link } from '@inertiajs/react';
import { AlertTriangle, CalendarDays, CheckCircle2, Clock, CreditCard, FileDown, Home, Megaphone, Receipt, Wallet } from 'lucide-react';
import { Badge, EmptyState, PageHeader, SectionCard, StatCard, formatDate, formatDateTime, formatRupiah } from '../../Components/ui';

interface TenancyInfo {
    id: number;
    unit: string | null;
    property: string | null;
    start_date: string;
    end_date: string | null;
    rent_amount: number;
    billing_cycle_label: string;
    due_day: number;
    status: string;
    status_label: string;
}

interface InvoiceRow {
    id: number;
    invoice_number: string;
    property: string | null;
    unit: string | null;
    period_start: string;
    period_end: string;
    due_date: string;
    amount: number;
    remaining: number;
    status: string;
    status_label: string;
    status_color: string;
    overdue: boolean;
    has_pending: boolean;
}

interface PaymentRow {
    id: number;
    amount: number;
    method_label: string;
    status_label: string;
    status_color: string;
    invoice_number: string | null;
    invoice_id: number | null;
    paid_at: string | null;
}

interface Props {
    tenant: {
        name: string;
        email: string | null;
        phone: string | null;
        property: string | null;
    };
    tenancy: TenancyInfo | null;
    summary: {
        outstanding: number;
        unpaid_count: number;
        overdue_count: number;
        pending_count: number;
        paid_total: number;
    };
    invoices: InvoiceRow[];
    payments: PaymentRow[];
    announcements?: AnnouncementItem[];
}

interface AnnouncementItem {
    id: number;
    title: string;
    body: string;
    property: string | null;
    published_at: string | null;
    published_label: string | null;
}

export default function PortalDashboard({ tenant, tenancy, summary, invoices, payments, announcements = [] }: Props) {
    return (
        <>
            <Head title="Portal Penghuni" />
            <PageHeader
                title={`Halo, ${tenant.name}`}
                description={tenancy ? `Kontrak di ${tenancy.property ?? '-'} · ${tenancy.unit ?? '-'}` : 'Ringkasan tagihan dan pembayaran sewa Anda.'}
            >
                <Link href="/portal/tagihan" className="hk-btn hk-btn-primary">
                    <Receipt className="h-4 w-4" /> Lihat semua tagihan
                </Link>
            </PageHeader>

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    label="Total belum dibayar"
                    value={formatRupiah(summary.outstanding)}
                    hint={`${summary.unpaid_count} tagihan belum lunas`}
                    color={summary.outstanding > 0 ? 'amber' : 'emerald'}
                    icon={<Wallet className="h-5 w-5" />}
                />
                <StatCard
                    label="Tagihan terlambat"
                    value={summary.overdue_count}
                    hint="Lewat jatuh tempo"
                    color={summary.overdue_count > 0 ? 'rose' : 'emerald'}
                    icon={<AlertTriangle className="h-5 w-5" />}
                />
                <StatCard
                    label="Menunggu verifikasi"
                    value={summary.pending_count}
                    hint="Bukti pembayaran sedang diperiksa"
                    color="sky"
                    icon={<Clock className="h-5 w-5" />}
                />
                <StatCard
                    label="Total sudah dibayar"
                    value={formatRupiah(summary.paid_total)}
                    hint="Pembayaran terverifikasi"
                    color="emerald"
                    icon={<CheckCircle2 className="h-5 w-5" />}
                />
            </div>

            <div className="mt-6 grid gap-6 lg:grid-cols-12">
                <div className="min-w-0 space-y-6 lg:col-span-5">
                    <SectionCard title="Kontrak sewa" description="Informasi unit yang Anda tempati.">
                        {tenancy ? (
                            <div className="space-y-5">
                                <div className="flex items-start gap-4 rounded-2xl bg-emerald-50/70 p-4">
                                    <div className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white">
                                        <Home className="h-5 w-5" />
                                    </div>
                                    <div className="min-w-0">
                                        <p className="text-sm font-bold text-slate-900">{tenancy.property ?? '-'}</p>
                                        <p className="text-sm text-slate-600">{tenancy.unit ?? '-'}</p>
                                        <div className="mt-2">
                                            <Badge color={tenancy.status === 'active' ? 'emerald' : 'slate'}>{tenancy.status_label}</Badge>
                                        </div>
                                    </div>
                                </div>
                                <dl className="space-y-2.5 text-sm">
                                    <div className="flex justify-between gap-3">
                                        <dt className="text-slate-500">Mulai sewa</dt>
                                        <dd className="font-medium text-slate-900">{formatDate(tenancy.start_date)}</dd>
                                    </div>
                                    <div className="flex justify-between gap-3">
                                        <dt className="text-slate-500">Berakhir</dt>
                                        <dd className="font-medium text-slate-900">{tenancy.end_date ? formatDate(tenancy.end_date) : 'Tidak ditentukan'}</dd>
                                    </div>
                                    <div className="flex justify-between gap-3">
                                        <dt className="text-slate-500">Biaya sewa</dt>
                                        <dd className="font-semibold text-slate-900">
                                            {formatRupiah(tenancy.rent_amount)} <span className="text-xs font-normal whitespace-nowrap text-slate-500">/ {tenancy.billing_cycle_label}</span>
                                        </dd>
                                    </div>
                                    <div className="flex justify-between gap-3">
                                        <dt className="text-slate-500">Jatuh tempo</dt>
                                        <dd className="font-medium text-slate-900">Tanggal {tenancy.due_day} setiap periode</dd>
                                    </div>
                                </dl>
                                <a href={`/portal/kontrak/${tenancy.id}/pdf`} target="_blank" rel="noreferrer" className="hk-btn hk-btn-secondary hk-btn-sm w-full">
                                    <FileDown className="h-3.5 w-3.5" /> Unduh kontrak PDF
                                </a>
                            </div>
                        ) : (
                            <EmptyState title="Belum ada kontrak" description="Kontrak sewa Anda akan tampil di sini setelah check-in." />
                        )}
                    </SectionCard>

                    {announcements.length > 0 ? (
                        <SectionCard
                            title="Pengumuman"
                            description="Informasi terbaru dari pengelola."
                            action={
                                <Link href="/portal/pengumuman" className="hk-link text-sm">
                                    Semua &rarr;
                                </Link>
                            }
                            bodyClassName="p-0"
                        >
                            <ul className="divide-y divide-slate-100">
                                {announcements.map((announcement) => (
                                    <li key={announcement.id} className="px-5 py-3.5">
                                        <p className="flex items-start gap-2 text-sm font-semibold text-slate-900">
                                            <Megaphone className="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" />
                                            {announcement.title}
                                        </p>
                                        <p className="mt-1 line-clamp-2 pl-6 text-xs leading-5 whitespace-pre-line text-slate-500">{announcement.body}</p>
                                        <p className="mt-1 pl-6 text-[11px] text-slate-400">
                                            {announcement.property ?? '-'}
                                            {announcement.published_label ? ` · ${announcement.published_label}` : ''}
                                        </p>
                                    </li>
                                ))}
                            </ul>
                        </SectionCard>
                    ) : null}

                    <SectionCard title="Pembayaran terbaru" bodyClassName="p-0">
                        {payments.length === 0 ? (
                            <EmptyState title="Belum ada pembayaran" description="Riwayat pembayaran Anda akan muncul di sini." />
                        ) : (
                            <ul className="divide-y divide-slate-100">
                                {payments.map((payment) => (
                                    <li key={payment.id} className="flex items-start justify-between gap-3 px-5 py-3.5">
                                        <div className="min-w-0">
                                            <p className="truncate text-sm font-semibold text-slate-900">{payment.method_label}</p>
                                            <p className="mt-0.5 truncate text-xs text-slate-500">
                                                {payment.invoice_id ? (
                                                    <Link href={`/portal/tagihan/${payment.invoice_id}`} className="hk-link">
                                                        {payment.invoice_number ?? 'Tagihan'}
                                                    </Link>
                                                ) : (
                                                    payment.invoice_number ?? '-'
                                                )}
                                                {payment.paid_at ? ` · ${formatDateTime(payment.paid_at)}` : ''}
                                            </p>
                                        </div>
                                        <div className="shrink-0 text-right">
                                            <p className="text-sm font-bold text-slate-900">{formatRupiah(payment.amount)}</p>
                                            <div className="mt-1">
                                                <Badge color={payment.status_color}>{payment.status_label}</Badge>
                                            </div>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                        <div className="border-t border-slate-100 px-5 py-3">
                            <Link href="/portal/pembayaran" className="hk-link text-sm">
                                Lihat semua pembayaran →
                            </Link>
                        </div>
                    </SectionCard>
                </div>

                <div className="min-w-0 lg:col-span-7">
                    <SectionCard
                        title="Tagihan terbaru"
                        description="Tagihan sewa yang perlu Anda perhatikan."
                        action={
                            <Link href="/portal/tagihan" className="hk-link text-sm">
                                Semua tagihan →
                            </Link>
                        }
                        bodyClassName="p-0"
                    >
                        {invoices.length === 0 ? (
                            <EmptyState title="Belum ada tagihan" description="Tagihan sewa bulanan Anda akan tampil di sini." />
                        ) : (
                            <ul className="divide-y divide-slate-100">
                                {invoices.map((invoice) => (
                                    <li key={invoice.id} className="px-5 py-4">
                                        <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                            <div className="min-w-0">
                                                <div className="flex flex-wrap items-center gap-2">
                                                    <Link href={`/portal/tagihan/${invoice.id}`} className="font-mono text-sm font-semibold text-slate-900 hover:text-emerald-700">
                                                        {invoice.invoice_number}
                                                    </Link>
                                                    <Badge color={invoice.overdue ? 'rose' : invoice.status_color}>
                                                        {invoice.overdue ? 'Terlambat' : invoice.status_label}
                                                    </Badge>
                                                    {invoice.has_pending ? <Badge color="sky">Menunggu verifikasi</Badge> : null}
                                                </div>
                                                <p className="mt-1 text-xs text-slate-500">
                                                    {invoice.property ?? '-'} · {invoice.unit ?? '-'}
                                                </p>
                                                <p className="mt-0.5 flex items-center gap-1 text-xs text-slate-500">
                                                    <CalendarDays className="h-3.5 w-3.5" />
                                                    {formatDate(invoice.period_start)} – {formatDate(invoice.period_end)} · Jatuh tempo {formatDate(invoice.due_date)}
                                                </p>
                                            </div>
                                            <div className="flex shrink-0 flex-row items-center justify-between gap-3 sm:flex-col sm:items-end sm:justify-start">
                                                <div className="text-left sm:text-right">
                                                    <p className="text-sm font-bold text-slate-900">{formatRupiah(invoice.remaining)}</p>
                                                    <p className="text-[11px] text-slate-500">dari {formatRupiah(invoice.amount)}</p>
                                                </div>
                                                <Link href={`/portal/tagihan/${invoice.id}`} className="hk-btn hk-btn-secondary hk-btn-sm">
                                                    <CreditCard className="h-3.5 w-3.5" /> Detail
                                                </Link>
                                            </div>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </SectionCard>
                </div>
            </div>
        </>
    );
}
