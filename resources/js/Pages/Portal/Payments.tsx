import { Head, Link } from '@inertiajs/react';
import { CreditCard, FileText } from 'lucide-react';
import { Badge, EmptyState, PageHeader, SectionCard, formatDateTime, formatRupiah } from '../../Components/ui';

interface PaymentRow {
    id: number;
    invoice_number: string | null;
    invoice_id: number | null;
    amount: number;
    method_label: string;
    status: string;
    status_label: string;
    status_color: string;
    paid_at: string | null;
    verified_at: string | null;
    rejection_reason: string | null;
    notes: string | null;
}

export default function PortalPayments({ payments }: { payments: PaymentRow[] }) {
    return (
        <>
            <Head title="Riwayat Pembayaran" />
            <PageHeader title="Riwayat Pembayaran" description="Semua bukti pembayaran yang pernah Anda kirimkan beserta status verifikasinya.">
                <Link href="/portal/tagihan" className="hk-btn hk-btn-secondary">
                    <CreditCard className="h-4 w-4" /> Ke daftar tagihan
                </Link>
            </PageHeader>

            <SectionCard title="Pembayaran" description={`${payments.length} pembayaran tercatat.`} bodyClassName="p-0">
                {payments.length === 0 ? (
                    <EmptyState
                        title="Belum ada pembayaran"
                        description="Setelah Anda mengirim bukti pembayaran untuk sebuah tagihan, riwayatnya akan muncul di sini."
                        action={
                            <Link href="/portal/tagihan" className="hk-btn hk-btn-primary hk-btn-sm">
                                Lihat tagihan
                            </Link>
                        }
                    />
                ) : (
                    <>
                        <div className="hidden overflow-x-auto md:block">
                            <table className="min-w-full divide-y divide-slate-100">
                                <thead className="bg-slate-50/70">
                                    <tr>
                                        <th className="hk-th">Tagihan</th>
                                        <th className="hk-th">Metode</th>
                                        <th className="hk-th text-right">Nominal</th>
                                        <th className="hk-th">Dikirim</th>
                                        <th className="hk-th">Diverifikasi</th>
                                        <th className="hk-th">Status</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {payments.map((payment) => (
                                        <tr key={payment.id}>
                                            <td className="hk-td">
                                                {payment.invoice_id ? (
                                                    <Link href={`/portal/tagihan/${payment.invoice_id}`} className="hk-link font-mono text-xs">
                                                        {payment.invoice_number ?? `#${payment.invoice_id}`}
                                                    </Link>
                                                ) : (
                                                    <span className="font-mono text-xs text-slate-500">-</span>
                                                )}
                                                {payment.notes ? <p className="mt-1 max-w-xs text-xs text-slate-500">Catatan: {payment.notes}</p> : null}
                                                {payment.rejection_reason ? (
                                                    <p className="mt-1 max-w-xs text-xs font-medium text-rose-600">Ditolak: {payment.rejection_reason}</p>
                                                ) : null}
                                            </td>
                                            <td className="hk-td">{payment.method_label}</td>
                                            <td className="hk-td text-right font-semibold text-slate-900">{formatRupiah(payment.amount)}</td>
                                            <td className="hk-td text-xs text-slate-600">{formatDateTime(payment.paid_at)}</td>
                                            <td className="hk-td text-xs text-slate-600">{formatDateTime(payment.verified_at)}</td>
                                            <td className="hk-td">
                                                <Badge color={payment.status_color}>{payment.status_label}</Badge>
                                                {payment.status === 'verified' ? (
                                                    <a
                                                        href={`/portal/pembayaran/${payment.id}/kuitansi`}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                        className="hk-link mt-1 block text-xs"
                                                    >
                                                        Kuitansi
                                                    </a>
                                                ) : null}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <ul className="divide-y divide-slate-100 md:hidden">
                            {payments.map((payment) => (
                                <li key={payment.id} className="px-4 py-4">
                                    <div className="flex items-start justify-between gap-3">
                                        <div className="min-w-0">
                                            {payment.invoice_id ? (
                                                <Link href={`/portal/tagihan/${payment.invoice_id}`} className="hk-link font-mono text-xs">
                                                    {payment.invoice_number ?? `#${payment.invoice_id}`}
                                                </Link>
                                            ) : (
                                                <span className="font-mono text-xs text-slate-500">-</span>
                                            )}
                                            <p className="mt-0.5 text-xs text-slate-500">{payment.method_label}</p>
                                        </div>
                                        <div className="shrink-0 text-right">
                                            <p className="text-sm font-bold text-slate-900">{formatRupiah(payment.amount)}</p>
                                            <div className="mt-1">
                                                <Badge color={payment.status_color}>{payment.status_label}</Badge>
                                            </div>
                                        </div>
                                    </div>
                                    <p className="mt-2 text-xs text-slate-500">
                                        Dikirim {formatDateTime(payment.paid_at)}
                                        {payment.verified_at ? ` · Diverifikasi ${formatDateTime(payment.verified_at)}` : ''}
                                    </p>
                                    {payment.notes ? <p className="mt-1 text-xs text-slate-500">Catatan: {payment.notes}</p> : null}
                                    {payment.rejection_reason ? (
                                        <p className="mt-1 text-xs font-medium text-rose-600">Ditolak: {payment.rejection_reason}</p>
                                    ) : null}
                                    {payment.status === 'verified' ? (
                                        <a
                                            href={`/portal/pembayaran/${payment.id}/kuitansi`}
                                            target="_blank"
                                            rel="noreferrer"
                                            className="hk-btn hk-btn-secondary hk-btn-sm mt-2"
                                        >
                                            <FileText className="h-3.5 w-3.5" /> Unduh Kuitansi
                                        </a>
                                    ) : null}
                                </li>
                            ))}
                        </ul>
                    </>
                )}
            </SectionCard>
        </>
    );
}
