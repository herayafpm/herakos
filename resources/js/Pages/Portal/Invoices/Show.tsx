import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { AlertTriangle, ArrowLeft, Check, Clock, Copy, FileDown, FileText, Landmark, Printer, QrCode, Receipt, Send, ShieldCheck, Upload, X } from 'lucide-react';
import { useState } from 'react';
import { Badge, Field, PageHeader, SectionCard, formatDate, formatDateTime, formatRupiah } from '../../../Components/ui';
import type { PageProps } from '../../../types';

interface PaymentRow {
    id: number;
    amount: number;
    installment_no: number | null;
    status: string;
    method_label: string;
    status_label: string;
    status_color: string;
    paid_at: string | null;
    verified_at: string | null;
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
    can_pay: boolean;
}

interface InvoiceDetail {
    id: number;
    invoice_number: string;
    property: string | null;
    unit: string | null;
    tenant: string | null;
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
    has_qris: boolean;
    has_installments: boolean;
    selected_installment_id: number | null;
    pay_amount: number;
    total_remaining: number;
    installments: InstallmentRow[];
    notes: string | null;
    payments: PaymentRow[];
}

interface QrisData {
    merchant_name: string | null;
    merchant_city: string | null;
    amount: number;
    image: string;
}

interface BankAccount {
    bank_name: string;
    account_number: string;
    account_holder: string;
}

interface Props {
    invoice: InvoiceDetail;
    qrisData: QrisData | null;
    bankAccounts: BankAccount[];
    canPay: boolean;
}

export default function PortalInvoiceShow({ invoice, qrisData, bankAccounts, canPay }: Props) {
    const { site } = usePage<PageProps>().props;
    const [copiedAccount, setCopiedAccount] = useState<string | null>(null);

    const form = useForm({
        method: qrisData ? 'qris' : 'transfer',
        installment_id: invoice.selected_installment_id ? String(invoice.selected_installment_id) : '',
        proof: null as File | null,
        notes: '',
    });

    const latestRejected = invoice.payments.find((payment) => payment.status === 'rejected');
    const hasInstallments = invoice.has_installments;
    const totalRemaining = invoice.total_remaining ?? invoice.remaining;
    const selectedInstallment = invoice.installments.find((installment) => installment.id === invoice.selected_installment_id) ?? null;
    const planAllPending = hasInstallments && !canPay && totalRemaining > 0 && invoice.installments.some((installment) => installment.remaining > 0 && installment.has_pending);

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.transform((data) => ({ ...data, proof: data.proof ?? undefined }));
        form.post(`/portal/tagihan/${invoice.id}/bayar`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                form.reset('proof', 'notes');
            },
        });
    };

    const copyAccount = (accountNumber: string) => {
        navigator.clipboard?.writeText(accountNumber).then(() => {
            setCopiedAccount(accountNumber);
            window.setTimeout(() => setCopiedAccount((current) => (current === accountNumber ? null : current)), 2000);
        });
    };

    return (
        <>
            <Head title={`Tagihan ${invoice.invoice_number}`} />
            <PageHeader title={`Tagihan ${invoice.invoice_number}`} description={`${invoice.property ?? '-'} · ${invoice.unit ?? '-'}`}>
                <Link href="/portal/tagihan" className="hk-btn hk-btn-secondary">
                    <ArrowLeft className="h-4 w-4" /> Kembali
                </Link>
                <button type="button" onClick={() => window.print()} className="hk-btn hk-btn-secondary no-print">
                    <Printer className="h-4 w-4" /> Cetak
                </button>
                <a href={`/portal/tagihan/${invoice.id}/pdf`} target="_blank" rel="noreferrer" className="hk-btn hk-btn-secondary no-print">
                    <FileDown className="h-4 w-4" /> Unduh PDF
                </a>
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

                        {invoice.overdue && invoice.remaining > 0 ? (
                            <div className="mt-4 flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-3 text-xs leading-5 text-rose-800 no-print">
                                <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0 text-rose-600" />
                                <span>
                                    Tagihan ini telah melewati jatuh tempo ({formatDate(invoice.due_date)}). Segera selesaikan pembayaran agar tidak mengganggu masa sewa Anda.
                                </span>
                            </div>
                        ) : null}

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
                                <dd className="text-right font-medium text-slate-900">{invoice.tenant ?? '-'}</dd>
                            </div>
                            <div className="flex justify-between gap-3">
                                <dt className="text-slate-500">Periode sewa</dt>
                                <dd className="font-medium text-slate-900">
                                    {formatDate(invoice.period_start)} – {formatDate(invoice.period_end)}
                                </dd>
                            </div>
                            <div className="flex justify-between gap-3">
                                <dt className="text-slate-500">Jatuh tempo</dt>
                                <dd className={`font-semibold ${invoice.overdue && invoice.remaining > 0 ? 'text-rose-600' : 'text-slate-900'}`}>
                                    {formatDate(invoice.due_date)}
                                </dd>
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
                    </section>

                    <SectionCard title="Riwayat pembayaran" description="Pembayaran yang tercatat untuk tagihan ini." bodyClassName="p-0">
                        {invoice.payments.length === 0 ? (
                            <p className="px-5 py-8 text-center text-sm text-slate-500">Belum ada pembayaran untuk tagihan ini.</p>
                        ) : (
                            <ul className="divide-y divide-slate-100">
                                {invoice.payments.map((payment) => (
                                    <li key={payment.id} className="px-5 py-4">
                                        <div className="flex items-start justify-between gap-3">
                                            <div className="min-w-0">
                                                <p className="text-sm font-bold text-slate-900">
                                                    {formatRupiah(payment.amount)} <span className="font-normal text-slate-500">· {payment.method_label}</span>
                                                    {payment.installment_no ? <span className="font-normal text-slate-500"> · Cicilan ke-{payment.installment_no}</span> : null}
                                                </p>
                                                <p className="mt-1 text-xs text-slate-500">
                                                    {payment.paid_at ? `Dikirim ${formatDateTime(payment.paid_at)}` : 'Tanggal kirim belum tercatat'}
                                                    {payment.verified_at ? ` · Diproses ${formatDateTime(payment.verified_at)}` : ''}
                                                </p>
                                                {payment.notes ? <p className="mt-1 text-xs text-slate-500">Catatan: {payment.notes}</p> : null}
                                                {payment.rejection_reason ? (
                                                    <p className="mt-1 text-xs font-medium text-rose-600">Ditolak: {payment.rejection_reason}</p>
                                                ) : null}
                                            </div>
                                            <div className="flex shrink-0 flex-col items-end gap-2">
                                                <Badge color={payment.status_color}>{payment.status_label}</Badge>
                                                {payment.status === 'verified' ? (
                                                    <a
                                                        href={`/portal/pembayaran/${payment.id}/kuitansi`}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                        className="hk-btn hk-btn-secondary hk-btn-sm"
                                                    >
                                                        <FileText className="h-3.5 w-3.5" /> Kuitansi
                                                    </a>
                                                ) : null}
                                            </div>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </SectionCard>
                </div>

                <div className="min-w-0 space-y-6 lg:col-span-7">
                    {hasInstallments ? (
                        <SectionCard
                            title="Rencana cicilan"
                            description={
                                totalRemaining > 0
                                    ? `Sisa total ${formatRupiah(totalRemaining)}. Pilih salah satu cicilan yang ingin dibayar; nominal QRIS/transfer mengikuti cicilan terpilih.`
                                    : 'Semua cicilan pada tagihan ini sudah lunas.'
                            }
                            bodyClassName="p-0"
                        >
                            <div className="overflow-x-auto">
                                <table className="min-w-full divide-y divide-slate-100">
                                    <thead className="bg-slate-50/70">
                                        <tr>
                                            <th className="hk-th">Cicilan</th>
                                            <th className="hk-th">Jatuh tempo</th>
                                            <th className="hk-th text-right">Nominal</th>
                                            <th className="hk-th text-right">Sisa</th>
                                            <th className="hk-th">Status</th>
                                            <th className="hk-th text-right no-print">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {invoice.installments.map((installment) => {
                                            const isSelected = installment.id === invoice.selected_installment_id;
                                            return (
                                                <tr key={installment.id} className={isSelected && installment.can_pay ? 'bg-emerald-50/50' : undefined}>
                                                    <td className="hk-td text-sm font-semibold text-slate-900">Cicilan ke-{installment.installment_no}</td>
                                                    <td className="hk-td whitespace-nowrap text-xs">
                                                        {formatDate(installment.due_date)}
                                                        {installment.overdue ? <span className="ml-1 font-semibold text-rose-600">(terlambat)</span> : null}
                                                    </td>
                                                    <td className="hk-td text-right whitespace-nowrap text-sm">{formatRupiah(installment.amount)}</td>
                                                    <td className="hk-td text-right whitespace-nowrap text-sm font-semibold">{formatRupiah(installment.remaining)}</td>
                                                    <td className="hk-td">
                                                        <div className="flex flex-wrap items-center gap-1">
                                                            <Badge color={installment.status_color}>{installment.status_label}</Badge>
                                                            {installment.has_pending ? <Badge color="sky">Menunggu verifikasi</Badge> : null}
                                                            {isSelected && installment.can_pay ? <Badge color="emerald">Dipilih</Badge> : null}
                                                        </div>
                                                    </td>
                                                    <td className="hk-td text-right no-print">
                                                        {installment.can_pay ? (
                                                            isSelected ? (
                                                                <span className="text-xs font-semibold text-emerald-700">Bayar di bawah</span>
                                                            ) : (
                                                                <Link
                                                                    href={`/portal/tagihan/${invoice.id}?cicilan=${installment.id}`}
                                                                    preserveScroll
                                                                    className="hk-btn hk-btn-primary hk-btn-sm"
                                                                >
                                                                    Bayar
                                                                </Link>
                                                            )
                                                        ) : (
                                                            <span className="text-xs text-slate-400">{installment.remaining <= 0 ? 'Lunas' : 'Menunggu verifikasi'}</span>
                                                        )}
                                                    </td>
                                                </tr>
                                            );
                                        })}
                                    </tbody>
                                </table>
                            </div>
                        </SectionCard>
                    ) : null}

                    {invoice.status === 'cancelled' ? (
                        <section className="rounded-2xl border border-slate-200 bg-slate-50 p-5 text-sm text-slate-600 no-print">
                            Tagihan ini telah dibatalkan oleh pengelola sehingga tidak perlu dibayar. Hubungi pengelola bila Anda memiliki pertanyaan.
                        </section>
                    ) : invoice.status === 'paid' || totalRemaining <= 0 ? (
                        <section className="rounded-2xl border border-emerald-200 bg-emerald-50 p-6 no-print">
                            <div className="flex items-start gap-3">
                                <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white">
                                    <Check className="h-5 w-5" />
                                </div>
                                <div>
                                    <p className="text-sm font-bold text-emerald-900">Tagihan lunas</p>
                                    <p className="mt-1 text-sm leading-6 text-emerald-800">Terima kasih, pembayaran untuk tagihan ini sudah diterima dan diverifikasi. Tidak ada sisa yang perlu dibayar.</p>
                                </div>
                            </div>
                        </section>
                    ) : (!hasInstallments && invoice.has_pending) || planAllPending ? (
                        <section className="rounded-2xl border border-sky-200 bg-sky-50 p-6 no-print">
                            <div className="flex items-start gap-3">
                                <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-600 text-white">
                                    <Clock className="h-5 w-5" />
                                </div>
                                <div>
                                    <p className="text-sm font-bold text-sky-900">Bukti pembayaran sedang diverifikasi</p>
                                    <p className="mt-1 text-sm leading-6 text-sky-800">
                                        Terima kasih. Pengelola akan memeriksa bukti pembayaran Anda. Anda dapat mengunggah bukti baru bila pembayaran sebelumnya ditolak.
                                    </p>
                                </div>
                            </div>
                        </section>
                    ) : null}

                    {!canPay && invoice.status !== 'cancelled' && totalRemaining > 0 && !hasInstallments && !invoice.has_pending && latestRejected ? (
                        <section className="rounded-2xl border border-rose-200 bg-rose-50 p-5 no-print">
                            <p className="text-sm font-bold text-rose-900">Pembayaran sebelumnya ditolak</p>
                            <p className="mt-1 text-sm leading-6 text-rose-800">
                                Alasan: <span className="font-semibold">{latestRejected.rejection_reason ?? 'Bukti pembayaran tidak valid'}</span>. Silakan periksa kembali bukti
                                pembayaran Anda lalu hubungi pengelola bila ada kendala.
                            </p>
                        </section>
                    ) : null}

                    {canPay ? (
                        <>
                            {latestRejected && (hasInstallments ? !selectedInstallment?.has_pending : !invoice.has_pending) ? (
                                <section className="rounded-2xl border border-amber-200 bg-amber-50 p-5 no-print">
                                    <p className="text-sm font-bold text-amber-900">Pembayaran sebelumnya ditolak</p>
                                    <p className="mt-1 text-sm leading-6 text-amber-800">
                                        Alasan: <span className="font-semibold">{latestRejected.rejection_reason ?? 'Bukti pembayaran tidak valid'}</span>. Silakan unggah bukti
                                        pembayaran yang benar melalui formulir di bawah.
                                    </p>
                                </section>
                            ) : null}

                            <div className="grid gap-6 xl:grid-cols-2">
                                {qrisData ? (
                                    <section className="hk-card p-5 text-center no-print">
                                        <p className="text-xs font-bold tracking-wider text-emerald-600 uppercase">Bayar dengan QRIS</p>
                                        <h3 className="mt-1 text-base font-bold text-slate-900">{qrisData.merchant_name ?? invoice.property}</h3>
                                        <p className="text-xs text-slate-500">{qrisData.merchant_city ?? 'Indonesia'} · QRIS dinamis</p>
                                        <div className="mx-auto mt-4 w-full max-w-[280px] rounded-2xl border border-slate-200 bg-white p-3">
                                            <img src={qrisData.image} alt={`QRIS dinamis ${formatRupiah(qrisData.amount)}`} className="h-auto w-full" />
                                        </div>
                                        <p className="mt-3 text-2xl font-extrabold text-slate-900">{formatRupiah(qrisData.amount)}</p>
                                        <p className="mt-1 text-xs leading-5 text-slate-500">
                                            Nominal sudah terisi otomatis saat QRIS discan. Scan dengan aplikasi bank/e-wallet apa pun yang mendukung QRIS, lalu unggah bukti
                                            pembayaran.
                                        </p>
                                    </section>
                                ) : null}

                                <div className="space-y-6">
                                    {bankAccounts.length > 0 ? (
                                        <section className="hk-card p-5 no-print">
                                            <p className="text-xs font-bold tracking-wider text-emerald-600 uppercase">Transfer bank</p>
                                            <div className="mt-3 space-y-3">
                                                {bankAccounts.map((account) => (
                                                    <div key={`${account.bank_name}-${account.account_number}`} className="rounded-xl bg-slate-50 px-4 py-3">
                                                        <p className="text-xs font-semibold text-slate-500">{account.bank_name}</p>
                                                        <div className="mt-1 flex items-center justify-between gap-3">
                                                            <p className="font-mono text-base font-bold text-slate-900">{account.account_number}</p>
                                                            <button
                                                                type="button"
                                                                onClick={() => copyAccount(account.account_number)}
                                                                className="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 hover:underline"
                                                            >
                                                                {copiedAccount === account.account_number ? <Check className="h-3.5 w-3.5" /> : <Copy className="h-3.5 w-3.5" />}
                                                                {copiedAccount === account.account_number ? 'Tersalin' : 'Salin'}
                                                            </button>
                                                        </div>
                                                        <p className="text-xs text-slate-500">a.n. {account.account_holder}</p>
                                                    </div>
                                                ))}
                                            </div>
                                            <p className="mt-3 text-xs leading-5 text-slate-500">
                                                Transfer tepat sebesar <span className="font-semibold text-slate-700">{formatRupiah(invoice.pay_amount)}</span>
                                                {selectedInstallment ? ` (Cicilan ke-${selectedInstallment.installment_no})` : ''} agar pembayaran mudah diverifikasi.
                                            </p>
                                        </section>
                                    ) : (
                                        <section className="hk-card p-5 no-print">
                                            <div className="flex items-start gap-3">
                                                <Landmark className="mt-0.5 h-5 w-5 text-slate-400" />
                                                <div>
                                                    <p className="text-sm font-bold text-slate-900">Rekening transfer belum tersedia</p>
                                                    <p className="mt-1 text-xs leading-5 text-slate-500">
                                                        Pengelola belum mencantumkan rekening bank untuk properti ini. Gunakan QRIS bila tersedia atau hubungi pengelola untuk informasi
                                                        rekening resmi.
                                                    </p>
                                                </div>
                                            </div>
                                        </section>
                                    )}

                                    <section className="hk-card p-5 no-print">
                                        <div className="flex items-center gap-2">
                                            <Upload className="h-4 w-4 text-emerald-600" />
                                            <h2 className="text-base font-bold text-slate-900">Kirim bukti pembayaran</h2>
                                        </div>
                                        <p className="mt-1 text-xs leading-5 text-slate-500">
                                            Setelah membayar, unggah bukti pembayaran sebesar{' '}
                                            <span className="font-semibold text-slate-700">{formatRupiah(invoice.pay_amount)}</span>
                                            {selectedInstallment ? (
                                                <>
                                                    {' '}
                                                    untuk <span className="font-semibold text-slate-700">Cicilan ke-{selectedInstallment.installment_no}</span> (jatuh tempo{' '}
                                                    {formatDate(selectedInstallment.due_date)})
                                                </>
                                            ) : null}
                                            . Status tagihan tetap belum lunas sampai pengelola memverifikasi pembayaran Anda.
                                        </p>

                                        <form onSubmit={submit} className="mt-4 space-y-4">
                                            {selectedInstallment ? <input type="hidden" name="installment_id" value={form.data.installment_id} /> : null}
                                            {form.errors.installment_id ? (
                                                <p className="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700">{form.errors.installment_id}</p>
                                            ) : null}
                                            <div>
                                                <p className="hk-label">Metode pembayaran</p>
                                                <div className="grid gap-2 sm:grid-cols-2">
                                                    {qrisData ? (
                                                        <label className="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 text-sm font-medium text-slate-700 transition has-checked:border-emerald-500 has-checked:bg-emerald-50">
                                                            <input
                                                                type="radio"
                                                                name="method"
                                                                value="qris"
                                                                checked={form.data.method === 'qris'}
                                                                onChange={() => form.setData('method', 'qris')}
                                                                className="h-4 w-4 text-emerald-600"
                                                            />
                                                            <span>
                                                                QRIS
                                                                <span className="block text-xs font-normal text-slate-500">Nominal otomatis {formatRupiah(qrisData.amount)}</span>
                                                            </span>
                                                        </label>
                                                    ) : null}
                                                    <label className="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 text-sm font-medium text-slate-700 transition has-checked:border-emerald-500 has-checked:bg-emerald-50">
                                                        <input
                                                            type="radio"
                                                            name="method"
                                                            value="transfer"
                                                            checked={form.data.method === 'transfer'}
                                                            onChange={() => form.setData('method', 'transfer')}
                                                            className="h-4 w-4 text-emerald-600"
                                                        />
                                                        <span>
                                                            Transfer bank
                                                            <span className="block text-xs font-normal text-slate-500">Ke rekening resmi properti</span>
                                                        </span>
                                                    </label>
                                                </div>
                                                {form.errors.method ? <p className="mt-1 text-xs font-medium text-rose-600">{form.errors.method}</p> : null}
                                            </div>

                                            <Field label="Bukti pembayaran" error={form.errors.proof} hint="Format JPG, PNG, atau PDF, maksimal 5 MB. Pastikan nominal dan tujuan transfer terlihat jelas.">
                                                <input
                                                    type="file"
                                                    accept=".jpg,.jpeg,.png,.pdf"
                                                    onChange={(e) => form.setData('proof', e.target.files?.[0] ?? null)}
                                                    className="hk-input p-2 text-xs"
                                                    required
                                                />
                                            </Field>

                                            <Field label="Catatan (opsional)" error={form.errors.notes}>
                                                <input
                                                    type="text"
                                                    value={form.data.notes}
                                                    onChange={(e) => form.setData('notes', e.target.value)}
                                                    className="hk-input"
                                                    placeholder="Contoh: transfer dari rekening a.n. Budi"
                                                />
                                            </Field>

                                            <button type="submit" disabled={form.processing} className="hk-btn hk-btn-primary w-full">
                                                {form.processing ? (
                                                    'Mengirim...'
                                                ) : (
                                                    <>
                                                        <Send className="h-4 w-4" /> Saya sudah bayar — kirim bukti
                                                    </>
                                                )}
                                            </button>
                                            <p className="text-center text-xs text-slate-500">Konfirmasi dilakukan manual oleh pengelola setelah bukti diperiksa.</p>
                                        </form>
                                    </section>
                                </div>
                            </div>
                        </>
                    ) : null}

                    <SectionCard title="Panduan pembayaran" className="no-print">
                        <ol className="hk-prose list-decimal space-y-1.5 pl-5 text-sm">
                            <li>Pilih metode pembayaran: QRIS dinamis (nominal terisi otomatis) atau transfer bank ke rekening resmi properti.</li>
                            <li>
                                Bayar tepat sebesar {hasInstallments ? 'cicilan yang dipilih' : 'sisa tagihan'}{' '}
                                <span className="font-semibold">{formatRupiah(invoice.pay_amount)}</span>, lalu unggah bukti pembayaran (JPG, PNG, atau PDF). Bila tagihan
                                memiliki rencana cicilan, pilih cicilan lain pada tabel Rencana cicilan untuk membayarnya lebih dulu.
                            </li>
                            <li>Pengelola memverifikasi bukti pembayaran secara manual. Anda akan menerima email saat pembayaran terverifikasi atau ditolak.</li>
                            <li>
                                Bila bukti ditolak, Anda dapat mengunggah ulang bukti yang benar melalui halaman ini. Riwayat pembayaran tersedia di menu{' '}
                                <Link href="/portal/pembayaran" className="hk-link">
                                    Pembayaran
                                </Link>
                                .
                            </li>
                        </ol>
                        <div className="mt-4 flex items-start gap-2.5 rounded-xl bg-emerald-50/70 px-3.5 py-3 text-xs leading-5 text-emerald-800">
                            <ShieldCheck className="mt-0.5 h-4 w-4 shrink-0" />
                            <span>Hanya bayar ke QRIS/rekening resmi yang tercantum di halaman ini. Simpan bukti pembayaran sampai pembayaran terverifikasi.</span>
                        </div>
                    </SectionCard>
                </div>
            </div>
        </>
    );
}
