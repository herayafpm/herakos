import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, CalendarRange, Check, FileDown, FileImage, FileText, MessageCircle, Printer, Receipt, Trash2, Wallet, X } from 'lucide-react';
import { useState } from 'react';
import { Badge, Field, Modal, PageHeader, SectionCard, formatDate, formatDateTime, formatRupiah, todayString } from '../../../Components/ui';
import type { PageProps } from '../../../types';

interface PaymentRow {
    id: number;
    amount: number;
    method: string;
    method_label: string;
    installment_no: number | null;
    status: string;
    status_label: string;
    status_color: string;
    proof_url: string | null;
    paid_at: string | null;
    verified_at: string | null;
    verifier: string | null;
    rejection_reason: string | null;
    notes: string | null;
}

interface InstallmentRow {
    id: number;
    installment_no: number;
    amount: number;
    paid: number;
    remaining: number;
    due_date: string;
    status: string;
    status_label: string;
    status_color: string;
    overdue: boolean;
    has_pending: boolean;
}

interface InvoiceDetail {
    id: number;
    invoice_number: string;
    property: string | null;
    unit: string | null;
    tenant: string | null;
    tenant_phone: string | null;
    period_start: string;
    period_end: string;
    due_date: string;
    amount: number;
    base_amount: number;
    late_fee_amount: number;
    late_fee_applied_at: string | null;
    paid: number;
    remaining: number;
    status: string;
    status_label: string;
    status_color: string;
    overdue: boolean;
    has_pending: boolean;
    notes: string | null;
    tenancy_id: number | null;
    whatsapp_url: string | null;
    installments: InstallmentRow[];
    payments: PaymentRow[];
}

interface Props {
    invoice: InvoiceDetail;
    canManage: boolean;
    canRecord: boolean;
    canVerify: boolean;
}

export default function InvoiceShow({ invoice, canManage, canRecord, canVerify }: Props) {
    const { site } = usePage<PageProps>().props;
    const [manualOpen, setManualOpen] = useState(false);
    const [planOpen, setPlanOpen] = useState(false);
    const [rejectTarget, setRejectTarget] = useState<PaymentRow | null>(null);
    const hasInstallments = invoice.installments.length > 0;

    const manualForm = useForm({
        amount: invoice.remaining > 0 ? invoice.remaining : invoice.amount,
        installment_id: null as number | null,
        method: 'transfer',
        paid_at: todayString(),
        notes: '',
        proof: null as File | null,
    });

    const planForm = useForm({
        installment_count: 3,
        first_due_date: invoice.due_date >= todayString() ? invoice.due_date : todayString(),
    });

    const rejectForm = useForm({ rejection_reason: '' });
    const planError = (planForm.errors as Record<string, string | undefined>).installments;

    const openManual = () => {
        const target = hasInstallments ? invoice.installments.find((item) => item.remaining > 0) : null;
        manualForm.setData({
            amount: target ? target.remaining : invoice.remaining > 0 ? invoice.remaining : invoice.amount,
            installment_id: target ? target.id : null,
            method: 'transfer',
            paid_at: todayString(),
            notes: '',
            proof: null,
        });
        manualForm.clearErrors();
        setManualOpen(true);
    };

    const selectManualInstallment = (value: string) => {
        const id = value ? Number(value) : null;
        const target = invoice.installments.find((item) => item.id === id);
        manualForm.setData((data) => ({ ...data, installment_id: id, amount: target ? target.remaining : data.amount }));
    };

    const submitManual = (event: React.FormEvent) => {
        event.preventDefault();
        manualForm.transform((data) => ({ ...data, proof: data.proof ?? undefined }));
        manualForm.post(`/manage/tagihan/${invoice.id}/pembayaran-manual`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setManualOpen(false);
                manualForm.reset('notes', 'proof');
            },
        });
    };

    const submitPlan = (event: React.FormEvent) => {
        event.preventDefault();
        planForm.post(`/manage/tagihan/${invoice.id}/cicilan`, {
            preserveScroll: true,
            onSuccess: () => setPlanOpen(false),
        });
    };

    const removePlan = () => {
        if (confirm('Hapus rencana cicilan? Tagihan kembali harus dibayar penuh (atau dapat dibuat rencana baru).')) {
            router.delete(`/manage/tagihan/${invoice.id}/cicilan`, { preserveScroll: true });
        }
    };

    const verify = (payment: PaymentRow) => {
        if (confirm(`Verifikasi pembayaran ${formatRupiah(payment.amount)} via ${payment.method_label}?`)) {
            router.post(`/manage/pembayaran/${payment.id}/verifikasi`, {}, { preserveScroll: true });
        }
    };

    const submitReject = (event: React.FormEvent) => {
        event.preventDefault();
        if (!rejectTarget) return;
        rejectForm.post(`/manage/pembayaran/${rejectTarget.id}/tolak`, {
            preserveScroll: true,
            onSuccess: () => {
                setRejectTarget(null);
                rejectForm.reset();
            },
        });
    };

    const cancelInvoice = () => {
        if (confirm(`Batalkan tagihan ${invoice.invoice_number}? Tagihan batal tidak dihitung sebagai piutang.`)) {
            router.post(`/manage/tagihan/${invoice.id}/batalkan`, {}, { preserveScroll: true });
        }
    };

    const pendingPayments = invoice.payments.filter((payment) => payment.status === 'pending');

    return (
        <>
            <Head title={`Tagihan ${invoice.invoice_number}`} />
            <PageHeader title={`Tagihan ${invoice.invoice_number}`} description={`${invoice.property ?? '-'} · ${invoice.unit ?? '-'} · ${invoice.tenant ?? '-'}`}>
                <Link href="/manage/tagihan" className="hk-btn hk-btn-secondary">
                    <ArrowLeft className="h-4 w-4" /> Kembali
                </Link>
                <button type="button" onClick={() => window.print()} className="hk-btn hk-btn-secondary no-print">
                    <Printer className="h-4 w-4" /> Cetak
                </button>
                <a href={`/manage/tagihan/${invoice.id}/pdf`} target="_blank" rel="noreferrer" className="hk-btn hk-btn-secondary no-print">
                    <FileDown className="h-4 w-4" /> Unduh PDF
                </a>
                {invoice.whatsapp_url && invoice.remaining > 0 && invoice.status !== 'cancelled' ? (
                    <a href={invoice.whatsapp_url} target="_blank" rel="noreferrer" className="hk-btn hk-btn-secondary no-print">
                        <MessageCircle className="h-4 w-4" /> Ingatkan via WhatsApp
                    </a>
                ) : null}
                {canRecord && invoice.status !== 'cancelled' && invoice.remaining > 0 ? (
                    <button type="button" onClick={openManual} className="hk-btn hk-btn-primary no-print">
                        <Wallet className="h-4 w-4" /> Catat pembayaran
                    </button>
                ) : null}
            </PageHeader>

            <div className="grid gap-6 lg:grid-cols-12">
                <div className="space-y-6 lg:col-span-5">
                    <section className="hk-card p-6">
                        <div className="flex items-start justify-between gap-3">
                            <div>
                                <div className="flex items-center gap-1.5">
                                    <img src="/images/logo/herakos-mark.svg" alt="" className="h-5 w-5 rounded-md" />
                                    <p className="text-xs font-bold tracking-wider text-emerald-700 uppercase">{site.name}</p>
                                </div>
                                <h2 className="mt-1 text-lg font-extrabold text-slate-900">Tagihan Sewa</h2>
                            </div>
                            <Badge color={invoice.overdue ? 'rose' : invoice.status_color}>{invoice.overdue ? 'Terlambat' : invoice.status_label}</Badge>
                        </div>

                        <dl className="mt-5 space-y-2.5 border-t border-slate-100 pt-4 text-sm">
                            <div className="flex justify-between gap-3">
                                <dt className="text-slate-500">No. Tagihan</dt>
                                <dd className="font-mono font-semibold text-slate-900">{invoice.invoice_number}</dd>
                            </div>
                            <div className="flex justify-between gap-3">
                                <dt className="text-slate-500">Properti</dt>
                                <dd className="text-right font-medium text-slate-900">{invoice.property ?? '-'}</dd>
                            </div>
                            <div className="flex justify-between gap-3">
                                <dt className="text-slate-500">Unit</dt>
                                <dd className="font-medium text-slate-900">{invoice.unit ?? '-'}</dd>
                            </div>
                            <div className="flex justify-between gap-3">
                                <dt className="text-slate-500">Penghuni</dt>
                                <dd className="text-right font-medium text-slate-900">
                                    {invoice.tenant ?? '-'}
                                    {invoice.tenant_phone ? <span className="block text-xs text-slate-500">{invoice.tenant_phone}</span> : null}
                                </dd>
                            </div>
                            <div className="flex justify-between gap-3">
                                <dt className="text-slate-500">Periode sewa</dt>
                                <dd className="font-medium text-slate-900">
                                    {formatDate(invoice.period_start)} – {formatDate(invoice.period_end)}
                                </dd>
                            </div>
                            <div className="flex justify-between gap-3">
                                <dt className="text-slate-500">Jatuh tempo</dt>
                                <dd className={`font-semibold ${invoice.overdue ? 'text-rose-600' : 'text-slate-900'}`}>{formatDate(invoice.due_date)}</dd>
                            </div>
                            {invoice.notes ? (
                                <div className="rounded-xl bg-slate-50 p-3 text-xs leading-5 text-slate-600">{invoice.notes}</div>
                            ) : null}
                        </dl>

                        <div className="mt-5 space-y-2 border-t border-slate-100 pt-4 text-sm">
                            {invoice.late_fee_amount > 0 ? (
                                <>
                                    <div className="flex justify-between gap-3">
                                        <span className="text-slate-500">Biaya sewa</span>
                                        <span className="font-medium text-slate-900">{formatRupiah(invoice.base_amount)}</span>
                                    </div>
                                    <div className="flex justify-between gap-3">
                                        <span className="text-slate-500">Denda keterlambatan</span>
                                        <span className="font-semibold text-rose-600">+ {formatRupiah(invoice.late_fee_amount)}</span>
                                    </div>
                                    <div className="flex justify-between gap-3">
                                        <span className="text-slate-500">Total tagihan</span>
                                        <span className="font-semibold text-slate-900">{formatRupiah(invoice.amount)}</span>
                                    </div>
                                </>
                            ) : (
                                <div className="flex justify-between gap-3">
                                    <span className="text-slate-500">Nominal tagihan</span>
                                    <span className="font-semibold text-slate-900">{formatRupiah(invoice.amount)}</span>
                                </div>
                            )}
                            <div className="flex justify-between gap-3">
                                <span className="text-slate-500">Sudah dibayar</span>
                                <span className="font-semibold text-emerald-700">{formatRupiah(invoice.paid)}</span>
                            </div>
                            <div className="flex justify-between gap-3 rounded-xl bg-slate-900 px-3.5 py-2.5 text-white">
                                <span className="font-medium text-slate-200">Sisa pembayaran</span>
                                <span className="text-base font-extrabold">{formatRupiah(invoice.remaining)}</span>
                            </div>
                        </div>

                        {canManage && invoice.status !== 'cancelled' && invoice.paid === 0 ? (
                            <button
                                type="button"
                                onClick={cancelInvoice}
                                className="hk-btn hk-btn-ghost hk-btn-sm mt-4 w-full text-rose-600 hover:bg-rose-50 no-print"
                            >
                                Batalkan tagihan ini
                            </button>
                        ) : null}
                    </section>

                    {invoice.tenancy_id ? (
                        <Link href={`/manage/kontrak/${invoice.tenancy_id}`} className="hk-btn hk-btn-secondary w-full no-print">
                            <Receipt className="h-4 w-4" /> Lihat kontrak terkait
                        </Link>
                    ) : null}
                </div>

                <div className="min-w-0 space-y-6 lg:col-span-7">
                    {hasInstallments || (canManage && invoice.status !== 'cancelled' && invoice.status !== 'paid' && invoice.remaining > 0) ? (
                        <SectionCard
                            title="Rencana cicilan"
                            description={hasInstallments ? 'Penghuni membayar tagihan ini per cicilan.' : 'Bagi sisa tagihan menjadi beberapa cicilan bulanan untuk penghuni.'}
                            action={
                                hasInstallments && canManage ? (
                                    <button type="button" onClick={removePlan} className="hk-btn hk-btn-ghost hk-btn-sm text-rose-600 hover:bg-rose-50 no-print">
                                        <Trash2 className="h-3.5 w-3.5" /> Hapus rencana
                                    </button>
                                ) : !hasInstallments && canManage ? (
                                    <button type="button" onClick={() => setPlanOpen(true)} className="hk-btn hk-btn-primary hk-btn-sm no-print">
                                        <CalendarRange className="h-3.5 w-3.5" /> Buat rencana cicilan
                                    </button>
                                ) : undefined
                            }
                            bodyClassName={hasInstallments ? 'p-0' : 'p-5'}
                        >
                            {hasInstallments ? (
                                <div className="overflow-x-auto">
                                    <table className="min-w-full divide-y divide-slate-100">
                                        <thead className="bg-slate-50/70">
                                            <tr>
                                                <th className="hk-th">Cicilan</th>
                                                <th className="hk-th">Jatuh tempo</th>
                                                <th className="hk-th text-right">Nominal</th>
                                                <th className="hk-th text-right">Dibayar</th>
                                                <th className="hk-th text-right">Sisa</th>
                                                <th className="hk-th">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100">
                                            {invoice.installments.map((installment) => (
                                                <tr key={installment.id}>
                                                    <td className="hk-td text-sm font-semibold text-slate-900">Cicilan ke-{installment.installment_no}</td>
                                                    <td className="hk-td whitespace-nowrap text-xs">
                                                        {formatDate(installment.due_date)}
                                                        {installment.overdue ? <span className="ml-1 font-semibold text-rose-600">(terlambat)</span> : null}
                                                    </td>
                                                    <td className="hk-td text-right whitespace-nowrap text-sm font-medium">{formatRupiah(installment.amount)}</td>
                                                    <td className="hk-td text-right whitespace-nowrap text-xs text-emerald-700">{formatRupiah(installment.paid)}</td>
                                                    <td className="hk-td text-right whitespace-nowrap text-sm font-semibold">{formatRupiah(installment.remaining)}</td>
                                                    <td className="hk-td">
                                                        <div className="flex flex-wrap items-center gap-1">
                                                            <Badge color={installment.status_color}>{installment.status_label}</Badge>
                                                            {installment.has_pending ? <Badge color="sky">Menunggu verifikasi</Badge> : null}
                                                        </div>
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            ) : (
                                <p className="text-sm leading-6 text-slate-600">
                                    Belum ada rencana cicilan. Sisa tagihan <span className="font-semibold text-slate-900">{formatRupiah(invoice.remaining)}</span> saat ini
                                    dibayar sekaligus oleh penghuni.
                                </p>
                            )}
                        </SectionCard>
                    ) : null}

                    {pendingPayments.length > 0 && canVerify ? (
                        <section className="rounded-2xl border border-amber-200 bg-amber-50 p-5 no-print">
                            <p className="text-sm font-bold text-amber-900">{pendingPayments.length} pembayaran menunggu verifikasi</p>
                            <p className="mt-0.5 text-xs text-amber-700">Periksa bukti pembayaran lalu verifikasi atau tolak.</p>
                        </section>
                    ) : null}

                    <SectionCard title="Riwayat pembayaran" description="Pembayaran yang tercatat untuk tagihan ini." bodyClassName="p-0">
                        {invoice.payments.length === 0 ? (
                            <p className="px-5 py-10 text-center text-sm text-slate-500">Belum ada pembayaran.</p>
                        ) : (
                            <ul className="divide-y divide-slate-100">
                                {invoice.payments.map((payment) => (
                                    <li key={payment.id} className="px-5 py-4">
                                        <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                            <div className="min-w-0">
                                                <p className="text-sm font-bold text-slate-900">
                                                    {formatRupiah(payment.amount)} <span className="font-normal text-slate-500">· {payment.method_label}</span>
                                                    {payment.installment_no ? <span className="font-normal text-slate-500"> · Cicilan ke-{payment.installment_no}</span> : null}{' '}
                                                    <Badge color={payment.status_color}>{payment.status_label}</Badge>
                                                </p>
                                                <p className="mt-1 text-xs text-slate-500">
                                                    {payment.paid_at ? `Dibayar ${formatDateTime(payment.paid_at)}` : 'Tanggal bayar belum diisi'}
                                                    {payment.verifier ? ` · Diproses oleh ${payment.verifier}` : ''}
                                                </p>
                                                {payment.notes ? <p className="mt-1 text-xs text-slate-500">Catatan: {payment.notes}</p> : null}
                                                {payment.rejection_reason ? (
                                                    <p className="mt-1 text-xs font-medium text-rose-600">Ditolak: {payment.rejection_reason}</p>
                                                ) : null}
                                            </div>
                                            <div className="flex shrink-0 flex-wrap items-center gap-2 no-print">
                                                {payment.status === 'verified' ? (
                                                    <a
                                                        href={`/manage/pembayaran/${payment.id}/kuitansi`}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                        className="hk-btn hk-btn-secondary hk-btn-sm"
                                                    >
                                                        <FileText className="h-3.5 w-3.5" /> Kuitansi
                                                    </a>
                                                ) : null}
                                                {payment.proof_url ? (
                                                    <a href={payment.proof_url} target="_blank" rel="noreferrer" className="hk-btn hk-btn-secondary hk-btn-sm">
                                                        <FileImage className="h-3.5 w-3.5" /> Bukti
                                                    </a>
                                                ) : null}
                                                {payment.status === 'pending' && canVerify ? (
                                                    <>
                                                        <button type="button" onClick={() => verify(payment)} className="hk-btn hk-btn-primary hk-btn-sm">
                                                            <Check className="h-3.5 w-3.5" /> Verifikasi
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() => {
                                                                setRejectTarget(payment);
                                                                rejectForm.reset();
                                                            }}
                                                            className="hk-btn hk-btn-secondary hk-btn-sm text-rose-600"
                                                        >
                                                            <X className="h-3.5 w-3.5" /> Tolak
                                                        </button>
                                                    </>
                                                ) : null}
                                            </div>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </SectionCard>

                    <SectionCard title="Cara pembayaran penghuni">
                        <ul className="hk-prose list-disc space-y-1.5 pl-5 text-sm">
                            <li>Penghuni membuka portal penghuni, memilih tagihan ini, lalu membayar via QRIS dinamis atau transfer bank.</li>
                            <li>Setelah membayar, penghuni mengunggah bukti pembayaran. Status tagihan tetap belum lunas sampai staf memverifikasi.</li>
                            <li>Staf dapat mencatat pembayaran manual (tunai/transfer/QRIS) bila pembayaran diterima di luar portal.</li>
                        </ul>
                    </SectionCard>
                </div>
            </div>

            <Modal
                open={manualOpen}
                onClose={() => setManualOpen(false)}
                title="Catat Pembayaran Manual"
                description={`Tagihan ${invoice.invoice_number} · sisa ${formatRupiah(invoice.remaining)}`}
            >
                <form onSubmit={submitManual} className="space-y-4">
                    <div className="grid gap-4 sm:grid-cols-2">
                        {hasInstallments ? (
                            <Field label="Cicilan" error={manualForm.errors.installment_id} className="sm:col-span-2">
                                <select
                                    value={manualForm.data.installment_id ?? ''}
                                    onChange={(e) => selectManualInstallment(e.target.value)}
                                    className="hk-input"
                                    required
                                >
                                    {invoice.installments.map((installment) => (
                                        <option key={installment.id} value={installment.id} disabled={installment.remaining <= 0}>
                                            Cicilan ke-{installment.installment_no} · sisa {formatRupiah(installment.remaining)} · jatuh tempo {formatDate(installment.due_date)}
                                        </option>
                                    ))}
                                </select>
                            </Field>
                        ) : null}
                        <Field label="Nominal (Rp)" error={manualForm.errors.amount}>
                            <input
                                type="number"
                                min={1}
                                value={manualForm.data.amount}
                                onChange={(e) => manualForm.setData('amount', e.target.value as any)}
                                className="hk-input"
                                required
                            />
                        </Field>
                        <Field label="Metode" error={manualForm.errors.method}>
                            <select value={manualForm.data.method} onChange={(e) => manualForm.setData('method', e.target.value)} className="hk-input">
                                <option value="transfer">Transfer bank</option>
                                <option value="qris">QRIS</option>
                                <option value="cash">Tunai</option>
                            </select>
                        </Field>
                        <Field label="Tanggal bayar" error={manualForm.errors.paid_at}>
                            <input
                                type="date"
                                value={manualForm.data.paid_at}
                                onChange={(e) => manualForm.setData('paid_at', e.target.value)}
                                className="hk-input"
                            />
                        </Field>
                        <Field label="Bukti pembayaran (opsional)" error={manualForm.errors.proof} hint="JPG, PNG, atau PDF maks. 5 MB.">
                            <input
                                type="file"
                                accept=".jpg,.jpeg,.png,.pdf"
                                onChange={(e) => manualForm.setData('proof', e.target.files?.[0] ?? null)}
                                className="hk-input p-2 text-xs"
                            />
                        </Field>
                        <Field label="Catatan" error={manualForm.errors.notes} className="sm:col-span-2">
                            <input
                                value={manualForm.data.notes}
                                onChange={(e) => manualForm.setData('notes', e.target.value)}
                                className="hk-input"
                                placeholder="Contoh: diterima tunai di kantor pengelola."
                            />
                        </Field>
                    </div>
                    <p className="text-xs text-slate-500">Pembayaran manual yang dicatat langsung berstatus terverifikasi dan mengurangi sisa tagihan.</p>
                    <div className="flex justify-end gap-2">
                        <button type="button" onClick={() => setManualOpen(false)} className="hk-btn hk-btn-secondary">
                            Batal
                        </button>
                        <button type="submit" disabled={manualForm.processing} className="hk-btn hk-btn-primary">
                            {manualForm.processing ? 'Menyimpan...' : 'Catat pembayaran'}
                        </button>
                    </div>
                </form>
            </Modal>

            <Modal
                open={planOpen}
                onClose={() => setPlanOpen(false)}
                title="Buat Rencana Cicilan"
                description={`Tagihan ${invoice.invoice_number} · sisa ${formatRupiah(invoice.remaining)}`}
            >
                <form onSubmit={submitPlan} className="space-y-4">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Jumlah cicilan" error={planForm.errors.installment_count} hint="Antara 2 sampai 12 cicilan.">
                            <input
                                type="number"
                                min={2}
                                max={12}
                                value={planForm.data.installment_count}
                                onChange={(e) => planForm.setData('installment_count', Number(e.target.value))}
                                className="hk-input"
                                required
                            />
                        </Field>
                        <Field label="Jatuh tempo cicilan pertama" error={planForm.errors.first_due_date} hint="Cicilan berikutnya jatuh tempo setiap bulan.">
                            <input
                                type="date"
                                value={planForm.data.first_due_date}
                                onChange={(e) => planForm.setData('first_due_date', e.target.value)}
                                className="hk-input"
                                required
                            />
                        </Field>
                    </div>
                    <div className="rounded-xl border border-emerald-100 bg-emerald-50/70 px-4 py-3 text-sm text-emerald-900">
                        <p className="flex items-center justify-between gap-3">
                            <span>Perkiraan per cicilan</span>
                            <span className="font-extrabold">
                                {formatRupiah(Math.round(invoice.remaining / Math.max(2, Math.min(12, Number(planForm.data.installment_count) || 2))))}
                            </span>
                        </p>
                        <p className="mt-1 text-xs text-emerald-700">
                            Total sisa {formatRupiah(invoice.remaining)} dibagi {planForm.data.installment_count} cicilan. Penghuni dapat memilih cicilan mana pun untuk
                            dibayar lebih dulu melalui portal.
                        </p>
                    </div>
                    {planError ? <p className="text-xs font-medium text-rose-600">{planError}</p> : null}
                    <div className="flex justify-end gap-2">
                        <button type="button" onClick={() => setPlanOpen(false)} className="hk-btn hk-btn-secondary">
                            Batal
                        </button>
                        <button type="submit" disabled={planForm.processing} className="hk-btn hk-btn-primary">
                            {planForm.processing ? 'Menyimpan...' : 'Buat rencana cicilan'}
                        </button>
                    </div>
                </form>
            </Modal>

            <Modal
                open={Boolean(rejectTarget)}
                onClose={() => setRejectTarget(null)}
                title="Tolak Pembayaran"
                description={rejectTarget ? `${formatRupiah(rejectTarget.amount)} · ${rejectTarget.method_label}` : undefined}
            >
                <form onSubmit={submitReject} className="space-y-4">
                    <Field label="Alasan penolakan" error={rejectForm.errors.rejection_reason}>
                        <textarea
                            rows={3}
                            value={rejectForm.data.rejection_reason}
                            onChange={(e) => rejectForm.setData('rejection_reason', e.target.value)}
                            className="hk-input"
                            placeholder="Contoh: Bukti transfer tidak valid atau nominal tidak sesuai."
                            required
                        />
                    </Field>
                    <div className="flex justify-end gap-2">
                        <button type="button" onClick={() => setRejectTarget(null)} className="hk-btn hk-btn-secondary">
                            Batal
                        </button>
                        <button type="submit" disabled={rejectForm.processing} className="hk-btn hk-btn-danger">
                            {rejectForm.processing ? 'Memproses...' : 'Tolak pembayaran'}
                        </button>
                    </div>
                </form>
            </Modal>
        </>
    );
}
