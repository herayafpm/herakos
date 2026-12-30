import { Head, Link, router, useForm } from '@inertiajs/react';
import { Check, FileImage, X } from 'lucide-react';
import { useState } from 'react';
import { Badge, EmptyState, Field, Modal, PageHeader, Pagination, StatCard, formatDateTime, formatRupiah } from '../../../Components/ui';

interface PaymentRow {
    id: number;
    property_id: number;
    property: string | null;
    type: string;
    reference: string | null;
    invoice_id: number | null;
    invoice_number: string | null;
    booking_code: string | null;
    payer: string | null;
    unit: string | null;
    amount: number;
    method: string;
    method_label: string;
    status: string;
    status_label: string;
    status_color: string;
    proof_url: string | null;
    paid_at: string | null;
    verified_at: string | null;
    verifier: string | null;
    rejection_reason: string | null;
    notes: string | null;
    created_at: string | null;
    can_verify: boolean;
}

interface Props {
    payments: {
        data: PaymentRow[];
        current_page: number;
        last_page: number;
        from: number | null;
        to: number | null;
        total: number;
        links: { url: string | null; label: string; active: boolean }[];
    };
    properties: { id: number; name: string }[];
    summary: { pending_count: number; pending_amount: number; verified_count: number; verified_amount: number };
    filters: { property_id: number | null; status: string };
}

export default function PaymentsIndex({ payments, properties, summary, filters }: Props) {
    const [rejectTarget, setRejectTarget] = useState<PaymentRow | null>(null);
    const rejectForm = useForm({ rejection_reason: '' });

    const applyFilter = (key: 'property_id' | 'status', value: string) => {
        const current: Record<string, string> = {
            property_id: filters.property_id ? String(filters.property_id) : '',
            status: filters.status,
        };
        const merged = { ...current, [key]: value };
        const query: Record<string, string> = {};
        Object.entries(merged).forEach(([k, v]) => {
            if (v) query[k] = v;
        });
        router.get('/manage/pembayaran', query, { preserveState: true, replace: true });
    };

    const verify = (payment: PaymentRow) => {
        const message =
            payment.type === 'DP Booking'
                ? `Verifikasi pembayaran DP ${formatRupiah(payment.amount)} dari ${payment.payer ?? 'tamu'}? Booking akan terkonfirmasi.`
                : `Verifikasi pembayaran ${formatRupiah(payment.amount)} dari ${payment.payer ?? 'penghuni'}? Status tagihan akan diperbarui.`;

        if (confirm(message)) {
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

    return (
        <>
            <Head title="Pembayaran" />
            <PageHeader title="Pembayaran" description="Verifikasi bukti pembayaran tagihan sewa dan DP booking." />

            <div className="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard label="Menunggu verifikasi" value={summary.pending_count} hint={formatRupiah(summary.pending_amount)} color="amber" />
                <StatCard label="Terverifikasi" value={summary.verified_count} hint={formatRupiah(summary.verified_amount)} color="emerald" />
                <StatCard label="Total data" value={payments.total} hint="Sesuai filter" color="slate" />
            </div>

            <div className="mb-4 flex flex-wrap items-center gap-2 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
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
                    <option value="pending">Menunggu verifikasi</option>
                    <option value="verified">Terverifikasi</option>
                    <option value="rejected">Ditolak</option>
                </select>
            </div>

            <div className="hk-card overflow-hidden">
                {payments.data.length === 0 ? (
                    <EmptyState title="Tidak ada pembayaran" description="Pembayaran dari portal penghuni dan booking online akan muncul di sini." />
                ) : (
                    <div className="overflow-x-auto">
                        <table className="min-w-full divide-y divide-slate-100">
                            <thead className="bg-slate-50/70">
                                <tr>
                                    <th className="hk-th">Pembayaran</th>
                                    <th className="hk-th">Referensi</th>
                                    <th className="hk-th">Nominal</th>
                                    <th className="hk-th">Status</th>
                                    <th className="hk-th text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {payments.data.map((payment) => (
                                    <tr key={payment.id}>
                                        <td className="hk-td">
                                            <p className="font-semibold text-slate-900">{payment.payer ?? '-'}</p>
                                            <p className="mt-0.5 text-xs text-slate-500">
                                                {payment.property} · {payment.unit ?? '-'}
                                            </p>
                                            <p className="mt-0.5 text-[11px] text-slate-400">
                                                {payment.method_label} · masuk {formatDateTime(payment.created_at)}
                                            </p>
                                        </td>
                                        <td className="hk-td">
                                            <Badge color={payment.type === 'DP Booking' ? 'sky' : 'slate'}>{payment.type}</Badge>
                                            <p className="mt-1 font-mono text-xs text-slate-600">{payment.reference ?? '-'}</p>
                                            {payment.invoice_id ? (
                                                <Link href={`/manage/tagihan/${payment.invoice_id}`} className="hk-link mt-1 inline-block text-xs">
                                                    Lihat tagihan →
                                                </Link>
                                            ) : null}
                                        </td>
                                        <td className="hk-td whitespace-nowrap">
                                            <p className="font-bold text-slate-900">{formatRupiah(payment.amount)}</p>
                                            <p className="text-xs text-slate-500">
                                                {payment.paid_at ? `Bayar ${formatDateTime(payment.paid_at)}` : 'Tanggal bayar belum diisi'}
                                            </p>
                                        </td>
                                        <td className="hk-td">
                                            <Badge color={payment.status_color}>{payment.status_label}</Badge>
                                            {payment.verified_at ? (
                                                <p className="mt-1 text-[11px] text-slate-500">
                                                    {formatDateTime(payment.verified_at)}
                                                    {payment.verifier ? ` · ${payment.verifier}` : ''}
                                                </p>
                                            ) : null}
                                            {payment.rejection_reason ? (
                                                <p className="mt-1 max-w-[200px] text-[11px] text-rose-600">Ditolak: {payment.rejection_reason}</p>
                                            ) : null}
                                            {payment.notes ? <p className="mt-1 max-w-[200px] text-[11px] text-slate-500">{payment.notes}</p> : null}
                                        </td>
                                        <td className="hk-td text-right whitespace-nowrap">
                                            <div className="flex flex-wrap items-center justify-end gap-2">
                                                {payment.proof_url ? (
                                                    <a href={payment.proof_url} target="_blank" rel="noreferrer" className="hk-btn hk-btn-secondary hk-btn-sm">
                                                        <FileImage className="h-3.5 w-3.5" /> Bukti
                                                    </a>
                                                ) : (
                                                    <span className="text-xs text-slate-400">Tanpa bukti</span>
                                                )}
                                                {payment.can_verify ? (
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
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
                <Pagination paginator={payments as any} />
            </div>

            <Modal
                open={Boolean(rejectTarget)}
                onClose={() => setRejectTarget(null)}
                title="Tolak Pembayaran"
                description={rejectTarget ? `${rejectTarget.type} · ${rejectTarget.reference ?? ''} · ${formatRupiah(rejectTarget.amount)}` : undefined}
            >
                <form onSubmit={submitReject} className="space-y-4">
                    <Field label="Alasan penolakan" error={rejectForm.errors.rejection_reason}>
                        <textarea
                            rows={3}
                            value={rejectForm.data.rejection_reason}
                            onChange={(e) => rejectForm.setData('rejection_reason', e.target.value)}
                            className="hk-input"
                            placeholder="Contoh: Bukti transfer tidak jelas atau nominal tidak sesuai."
                            required
                        />
                    </Field>
                    <p className="text-xs text-slate-500">
                        {rejectTarget?.type === 'DP Booking'
                            ? 'Booking akan berstatus Ditolak dan slot unit dilepas.'
                            : 'Penghuni dapat mengunggah ulang bukti pembayaran yang benar.'}
                    </p>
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
