import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, CalendarX2, MessageCircle } from 'lucide-react';
import { useState } from 'react';
import { Badge, Field, Modal, PageHeader, SectionCard, formatDate, formatDateTime, formatRupiah } from '../../../Components/ui';

interface InvoiceRow {
    id: number;
    invoice_number: string;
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
}

interface Props {
    tenancy: {
        id: number;
        property_id: number;
        property: string | null;
        unit: string | null;
        tenant_phone: string | null;
        start_date: string;
        end_date: string | null;
        due_day: number;
        rent_amount: number;
        deposit_amount: number;
        billing_cycle: string;
        billing_cycle_label: string;
        notes: string | null;
        ended_at: string | null;
        booking_code: string | null;
        status: string;
        status_label: string;
        occupied: boolean;
        total_billed: number;
        total_paid: number;
        outstanding: number;
        tenant?: {
            id: number;
            name: string;
            email: string | null;
            phone: string | null;
            id_number: string | null;
            has_portal: boolean;
            portal_active: boolean;
            whatsapp_url: string | null;
        } | null;
        [key: string]: any;
    };
    canManage: boolean;
    canInvoices: boolean;
    canPaymentsRecord: boolean;
}

const statusColor: Record<string, string> = {
    active: 'emerald',
    ended: 'slate',
    cancelled: 'rose',
};

function todayString(): string {
    const date = new Date();
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
}

export default function TenancyShow({ tenancy, canManage }: Props) {
    const [endOpen, setEndOpen] = useState(false);
    const endForm = useForm({ end_date: todayString() });

    const tenant = tenancy.tenant && typeof tenancy.tenant === 'object' ? tenancy.tenant : null;
    const tenantName: string = tenant?.name ?? '-';
    const invoices: InvoiceRow[] = tenancy.invoices ?? [];

    const submitEnd = (event: React.FormEvent) => {
        event.preventDefault();
        endForm.post(`/manage/kontrak/${tenancy.id}/akhiri`, {
            preserveScroll: true,
            onSuccess: () => setEndOpen(false),
        });
    };

    return (
        <>
            <Head title={`Kontrak ${tenantName}`} />
            <PageHeader
                title={`Kontrak: ${tenantName}`}
                description={`${tenancy.unit ?? '-'} · ${tenancy.property ?? '-'}`}
            >
                <Link href="/manage/kontrak" className="hk-btn hk-btn-secondary">
                    <ArrowLeft className="h-4 w-4" /> Kembali
                </Link>
                {canManage && tenancy.status === 'active' ? (
                    <button type="button" onClick={() => setEndOpen(true)} className="hk-btn hk-btn-danger">
                        <CalendarX2 className="h-4 w-4" /> Akhiri kontrak
                    </button>
                ) : null}
            </PageHeader>

            <div className="grid gap-6 lg:grid-cols-12">
                <div className="space-y-6 lg:col-span-5">
                    <SectionCard title="Informasi kontrak">
                        <dl className="space-y-3 text-sm">
                            <div className="flex items-center justify-between gap-3">
                                <dt className="text-slate-500">Status</dt>
                                <dd>
                                    <Badge color={statusColor[tenancy.status] ?? 'slate'}>{tenancy.status_label}</Badge>
                                </dd>
                            </div>
                            <div className="flex items-center justify-between gap-3">
                                <dt className="text-slate-500">Periode</dt>
                                <dd className="text-right font-medium text-slate-900">
                                    {formatDate(tenancy.start_date)} – {tenancy.end_date ? formatDate(tenancy.end_date) : 'tanpa batas'}
                                </dd>
                            </div>
                            <div className="flex items-center justify-between gap-3">
                                <dt className="text-slate-500">Sewa</dt>
                                <dd className="text-right font-semibold text-slate-900">
                                    {formatRupiah(tenancy.rent_amount)} / {tenancy.billing_cycle_label.toLowerCase()}
                                </dd>
                            </div>
                            <div className="flex items-center justify-between gap-3">
                                <dt className="text-slate-500">Jatuh tempo</dt>
                                <dd className="font-medium text-slate-900">Tanggal {tenancy.due_day} tiap bulan</dd>
                            </div>
                            <div className="flex items-center justify-between gap-3">
                                <dt className="text-slate-500">Deposit</dt>
                                <dd className="font-medium text-slate-900">{formatRupiah(tenancy.deposit_amount)}</dd>
                            </div>
                            {tenancy.booking_code ? (
                                <div className="flex items-center justify-between gap-3">
                                    <dt className="text-slate-500">Dari booking</dt>
                                    <dd className="font-mono text-xs font-semibold text-slate-900">{tenancy.booking_code}</dd>
                                </div>
                            ) : null}
                            {tenancy.ended_at ? (
                                <div className="flex items-center justify-between gap-3">
                                    <dt className="text-slate-500">Diakhiri pada</dt>
                                    <dd className="text-xs font-medium text-slate-900">{formatDateTime(tenancy.ended_at)}</dd>
                                </div>
                            ) : null}
                            {tenancy.notes ? (
                                <div className="rounded-xl bg-slate-50 p-3 text-xs leading-5 text-slate-600">{tenancy.notes}</div>
                            ) : null}
                        </dl>
                    </SectionCard>

                    <SectionCard title="Ringkasan tagihan">
                        <div className="grid grid-cols-3 gap-3 text-center">
                            <div className="rounded-xl bg-slate-50 p-3">
                                <p className="text-[10px] font-semibold tracking-wide text-slate-400 uppercase">Tertagih</p>
                                <p className="mt-1 text-sm font-bold text-slate-900">{formatRupiah(tenancy.total_billed)}</p>
                            </div>
                            <div className="rounded-xl bg-emerald-50 p-3">
                                <p className="text-[10px] font-semibold tracking-wide text-emerald-600 uppercase">Dibayar</p>
                                <p className="mt-1 text-sm font-bold text-emerald-800">{formatRupiah(tenancy.total_paid)}</p>
                            </div>
                            <div className={`rounded-xl p-3 ${tenancy.outstanding > 0 ? 'bg-amber-50' : 'bg-slate-50'}`}>
                                <p className="text-[10px] font-semibold tracking-wide text-amber-600 uppercase">Sisa</p>
                                <p className="mt-1 text-sm font-bold text-amber-800">{formatRupiah(tenancy.outstanding)}</p>
                            </div>
                        </div>
                    </SectionCard>
                </div>

                <div className="space-y-6 lg:col-span-7">
                    <SectionCard title="Daftar tagihan" description="Tagihan yang terbit dari kontrak ini." bodyClassName="p-0">
                        {invoices.length === 0 ? (
                            <p className="px-5 py-8 text-center text-sm text-slate-500">Belum ada tagihan.</p>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="min-w-full divide-y divide-slate-100">
                                    <thead className="bg-slate-50/70">
                                        <tr>
                                            <th className="hk-th">No. Tagihan</th>
                                            <th className="hk-th">Periode</th>
                                            <th className="hk-th">Jatuh tempo</th>
                                            <th className="hk-th text-right">Nominal</th>
                                            <th className="hk-th text-right">Sisa</th>
                                            <th className="hk-th">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {invoices.map((invoice) => (
                                            <tr key={invoice.id}>
                                                <td className="hk-td font-mono text-xs">
                                                    <Link href={`/manage/tagihan/${invoice.id}`} className="hk-link">
                                                        {invoice.invoice_number}
                                                    </Link>
                                                </td>
                                                <td className="hk-td whitespace-nowrap text-xs">
                                                    {formatDate(invoice.period_start)} – {formatDate(invoice.period_end)}
                                                </td>
                                                <td className="hk-td whitespace-nowrap text-xs">
                                                    {formatDate(invoice.due_date)}
                                                    {invoice.overdue ? (
                                                        <span className="ml-1 font-semibold text-rose-600">(terlambat)</span>
                                                    ) : null}
                                                </td>
                                                <td className="hk-td text-right whitespace-nowrap font-medium">{formatRupiah(invoice.amount)}</td>
                                                <td className="hk-td text-right whitespace-nowrap">{formatRupiah(invoice.remaining)}</td>
                                                <td className="hk-td">
                                                    <Badge color={invoice.overdue ? 'rose' : invoice.status_color}>
                                                        {invoice.overdue ? 'Terlambat' : invoice.status_label}
                                                    </Badge>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </SectionCard>

                    {tenant ? (
                        <SectionCard title="Penghuni">
                            <div className="grid gap-4 text-sm sm:grid-cols-2">
                                <div>
                                    <p className="text-xs text-slate-400">Nama</p>
                                    <p className="mt-0.5 font-semibold text-slate-900">{tenant.name}</p>
                                </div>
                                <div>
                                    <p className="text-xs text-slate-400">Kontak</p>
                                    <p className="mt-0.5 text-slate-700">{tenant.phone ?? '-'}</p>
                                    <p className="text-xs text-slate-500">{tenant.email ?? '-'}</p>
                                </div>
                                <div>
                                    <p className="text-xs text-slate-400">NIK</p>
                                    <p className="mt-0.5 text-slate-700">{tenant.id_number || '-'}</p>
                                </div>
                                <div>
                                    <p className="text-xs text-slate-400">Portal penghuni</p>
                                    <p className="mt-0.5">
                                        {tenant.has_portal ? (
                                            <Badge color={tenant.portal_active ? 'emerald' : 'amber'}>
                                                {tenant.portal_active ? 'Aktif' : 'Undangan terkirim'}
                                            </Badge>
                                        ) : (
                                            <Badge color="slate">Belum diundang</Badge>
                                        )}
                                    </p>
                                </div>
                            </div>
                            {tenant.whatsapp_url ? (
                                <a href={tenant.whatsapp_url} target="_blank" rel="noopener noreferrer" className="hk-btn hk-btn-secondary hk-btn-sm mt-4">
                                    <MessageCircle className="h-3.5 w-3.5" /> Chat WhatsApp
                                </a>
                            ) : null}
                        </SectionCard>
                    ) : null}
                </div>
            </div>

            <Modal open={endOpen} onClose={() => setEndOpen(false)} title="Akhiri Kontrak" description="Unit akan dilepas dan tidak lagi dihitung terisi setelah tanggal berakhir.">
                <form onSubmit={submitEnd} className="space-y-4">
                    <Field label="Tanggal berakhir" error={endForm.errors.end_date} hint="Tagihan yang sudah terbit tetap dapat dibayar. Kontrak aktif dapat dibuat baru setelah tanggal ini.">
                        <input
                            type="date"
                            value={endForm.data.end_date}
                            onChange={(e) => endForm.setData('end_date', e.target.value)}
                            className="hk-input"
                            required
                        />
                    </Field>
                    <div className="flex justify-end gap-2">
                        <button type="button" onClick={() => setEndOpen(false)} className="hk-btn hk-btn-secondary">
                            Batal
                        </button>
                        <button type="submit" disabled={endForm.processing} className="hk-btn hk-btn-danger">
                            {endForm.processing ? 'Memproses...' : 'Akhiri kontrak'}
                        </button>
                    </div>
                </form>
            </Modal>
        </>
    );
}
