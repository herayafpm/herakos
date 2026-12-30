import { Head, Link, router, useForm } from '@inertiajs/react';
import { CalendarCheck, Check, ExternalLink, FileImage, MessageCircle, Search, X } from 'lucide-react';
import { useState } from 'react';
import { Badge, EmptyState, Field, Modal, PageHeader, formatDate, formatRupiah } from '../../../Components/ui';

interface BookingPayment {
    id: number;
    amount: number;
    method: string;
    method_label: string;
    status: string;
    status_label: string;
    status_color: string;
    proof_url: string | null;
    paid_at: string | null;
    rejection_reason: string | null;
    notes: string | null;
}

interface BookingRow {
    id: number;
    booking_code: string;
    property_id: number;
    property: string | null;
    unit: string | null;
    guest_name: string;
    guest_email: string;
    guest_phone: string;
    start_date: string;
    end_date: string;
    duration_count: number;
    billing_cycle_label: string;
    rent_amount: number;
    total_rent: number;
    dp_amount: number;
    dp_paid: number;
    status: string;
    status_label: string;
    status_color: string;
    expires_at: string | null;
    expired: boolean;
    rejection_reason: string | null;
    notes: string | null;
    tenancy_id: number | null;
    pending_payment: { id: number; method: string; method_label: string; amount: number } | null;
    payments: BookingPayment[];
    guest_url: string;
    can_verify: boolean;
    can_manage: boolean;
    check_in_ready: boolean;
}

interface Option {
    id?: number;
    value?: string;
    name?: string;
    label?: string;
}

interface Props {
    bookings: BookingRow[];
    properties: { id: number; name: string }[];
    statusOptions: { value: string; label: string }[];
    filters: { property_id: number | null; status: string; q: string };
}

export default function BookingsIndex({ bookings, properties, statusOptions, filters }: Props) {
    const [search, setSearch] = useState(filters.q);
    const [rejectTarget, setRejectTarget] = useState<{ payment: BookingPayment; booking: BookingRow } | null>(null);
    const [cancelTarget, setCancelTarget] = useState<BookingRow | null>(null);

    const rejectForm = useForm({ rejection_reason: '' });
    const cancelForm = useForm({ reason: '' });

    const applyFilter = (key: 'property_id' | 'status', value: string) => {
        const next: Record<string, string> = {};
        const current = {
            property_id: filters.property_id ? String(filters.property_id) : '',
            status: filters.status,
            q: filters.q,
        };
        const merged = { ...current, [key]: value };
        Object.entries(merged).forEach(([k, v]) => {
            if (v) next[k] = v;
        });
        router.get('/manage/booking', next, { preserveState: true, replace: true });
    };

    const applySearch = (event: React.FormEvent) => {
        event.preventDefault();
        const next: Record<string, string> = {};
        if (filters.property_id) next.property_id = String(filters.property_id);
        if (filters.status) next.status = filters.status;
        if (search) next.q = search;
        router.get('/manage/booking', next, { preserveState: true, replace: true });
    };

    const verifyPayment = (payment: BookingPayment, booking: BookingRow) => {
        if (confirm(`Verifikasi pembayaran DP ${formatRupiah(payment.amount)} dari ${booking.guest_name}? Booking akan dikonfirmasi.`)) {
            router.post(`/manage/pembayaran/${payment.id}/verifikasi`, {}, { preserveScroll: true });
        }
    };

    const submitReject = (event: React.FormEvent) => {
        event.preventDefault();
        if (!rejectTarget) return;
        rejectForm.post(`/manage/pembayaran/${rejectTarget.payment.id}/tolak`, {
            preserveScroll: true,
            onSuccess: () => {
                setRejectTarget(null);
                rejectForm.reset();
            },
        });
    };

    const submitCancel = (event: React.FormEvent) => {
        event.preventDefault();
        if (!cancelTarget) return;
        cancelForm.post(`/manage/booking/${cancelTarget.id}/batalkan`, {
            preserveScroll: true,
            onSuccess: () => {
                setCancelTarget(null);
                cancelForm.reset();
            },
        });
    };

    const convert = (booking: BookingRow) => {
        if (
            confirm(
                `Konversi booking ${booking.booking_code} menjadi kontrak? Tanggal mulai kontrak mengikuti tanggal mulai booking (${formatDate(booking.start_date)}), dan DP terverifikasi dialokasikan ke tagihan pertama.`,
            )
        ) {
            router.post(`/manage/booking/${booking.id}/check-in`, {}, { preserveScroll: true });
        }
    };

    const waLink = (phone: string, text: string) => {
        const digits = phone.replace(/[^0-9]/g, '').replace(/^0/, '62');
        return `https://wa.me/${digits}?text=${encodeURIComponent(text)}`;
    };

    return (
        <>
            <Head title="Booking" />
            <PageHeader title="Booking Online" description="Verifikasi DP, batalkan, atau konversi booking menjadi kontrak saat check-in." />

            <div className="mb-4 flex flex-col gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm lg:flex-row lg:items-center">
                <form onSubmit={applySearch} className="relative flex-1">
                    <Search className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Cari kode booking, nama, email, atau nomor HP..."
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
                        {statusOptions.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </select>
                </div>
            </div>

            {bookings.length === 0 ? (
                <div className="hk-card">
                    <EmptyState
                        title="Belum ada booking"
                        description="Booking dari pengunjung website akan muncul di sini. Pastikan properti dipublikasikan dan booking online diaktifkan."
                    />
                </div>
            ) : (
                <div className="space-y-4">
                    {bookings.map((booking) => (
                        <article key={booking.id} className="hk-card overflow-hidden">
                            <div className="flex flex-col gap-4 p-5 lg:flex-row lg:items-start lg:justify-between">
                                <div className="min-w-0 flex-1">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span className="font-mono text-sm font-bold text-slate-900">{booking.booking_code}</span>
                                        <Badge color={booking.expired ? 'rose' : booking.status_color}>
                                            {booking.expired ? 'Kedaluwarsa' : booking.status_label}
                                        </Badge>
                                        {booking.pending_payment ? <Badge color="amber">Perlu verifikasi DP</Badge> : null}
                                    </div>
                                    <div className="mt-2 grid gap-x-6 gap-y-1.5 text-sm sm:grid-cols-2">
                                        <p>
                                            <span className="font-semibold text-slate-900">{booking.guest_name}</span>
                                            <span className="text-slate-500"> · {booking.guest_phone}</span>
                                        </p>
                                        <p className="text-slate-500">{booking.guest_email}</p>
                                        <p className="text-slate-600">
                                            {booking.property} · <span className="font-medium text-slate-800">{booking.unit}</span>
                                        </p>
                                        <p className="text-slate-600">
                                            {formatDate(booking.start_date)} – {formatDate(booking.end_date)}{' '}
                                            <span className="text-xs text-slate-400">
                                                ({booking.duration_count} {booking.billing_cycle_label.toLowerCase()})
                                            </span>
                                        </p>
                                    </div>
                                    <div className="mt-3 flex flex-wrap items-center gap-x-5 gap-y-1 text-sm">
                                        <span className="text-slate-600">
                                            Total sewa <span className="font-semibold text-slate-900">{formatRupiah(booking.total_rent)}</span>
                                        </span>
                                        <span className="text-slate-600">
                                            DP <span className="font-semibold text-slate-900">{formatRupiah(booking.dp_amount)}</span>
                                            {booking.dp_paid > 0 ? (
                                                <span className="ml-1 text-xs font-medium text-emerald-700">(terverifikasi {formatRupiah(booking.dp_paid)})</span>
                                            ) : null}
                                        </span>
                                        <span className="text-slate-600">
                                            Sisa saat check-in{' '}
                                            <span className="font-semibold text-slate-900">
                                                {formatRupiah(Math.max(0, booking.rent_amount - booking.dp_paid))}
                                            </span>
                                        </span>
                                    </div>
                                    {booking.status === 'pending_payment' && booking.expires_at ? (
                                        <p className="mt-2 text-xs font-medium text-amber-700">
                                            Batas bayar DP: {booking.expires_at} {booking.expired ? '(sudah lewat, akan otomatis kedaluwarsa)' : ''}
                                        </p>
                                    ) : null}
                                    {booking.rejection_reason ? (
                                        <p className="mt-2 rounded-lg bg-rose-50 px-3 py-2 text-xs text-rose-700">Alasan penolakan: {booking.rejection_reason}</p>
                                    ) : null}
                                    {booking.notes ? (
                                        <p className="mt-2 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">Catatan tamu: {booking.notes}</p>
                                    ) : null}
                                    {booking.tenancy_id ? (
                                        <p className="mt-2 text-xs text-slate-500">
                                            Sudah dikonversi menjadi kontrak.{' '}
                                            <Link href={`/manage/kontrak/${booking.tenancy_id}`} className="hk-link">
                                                Lihat kontrak →
                                            </Link>
                                        </p>
                                    ) : null}
                                </div>

                                <div className="flex shrink-0 flex-wrap items-center gap-2 lg:max-w-xs lg:justify-end">
                                    <a href={booking.guest_url} target="_blank" rel="noreferrer" className="hk-btn hk-btn-ghost hk-btn-sm">
                                        <ExternalLink className="h-3.5 w-3.5" /> Halaman tamu
                                    </a>
                                    <a
                                        href={waLink(
                                            booking.guest_phone,
                                            `Halo ${booking.guest_name}, kami dari pengelola terkait booking ${booking.booking_code}.`,
                                        )}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="hk-btn hk-btn-ghost hk-btn-sm"
                                    >
                                        <MessageCircle className="h-3.5 w-3.5" /> WhatsApp
                                    </a>
                                    {booking.tenancy_id ? (
                                        <Link href={`/manage/kontrak/${booking.tenancy_id}`} className="hk-btn hk-btn-secondary hk-btn-sm">
                                            Lihat kontrak
                                        </Link>
                                    ) : null}
                                    {booking.check_in_ready && booking.can_manage ? (
                                        <button type="button" onClick={() => convert(booking)} className="hk-btn hk-btn-primary hk-btn-sm">
                                            <CalendarCheck className="h-3.5 w-3.5" /> Check-in &amp; jadikan kontrak
                                        </button>
                                    ) : null}
                                    {booking.can_manage && ['pending_payment', 'waiting_verification', 'confirmed'].includes(booking.status) && !booking.expired ? (
                                        <button
                                            type="button"
                                            onClick={() => {
                                                setCancelTarget(booking);
                                                cancelForm.reset();
                                            }}
                                            className="hk-btn hk-btn-secondary hk-btn-sm text-rose-600"
                                        >
                                            Batalkan
                                        </button>
                                    ) : null}
                                </div>
                            </div>

                            {booking.payments.length > 0 ? (
                                <div className="border-t border-slate-100 bg-slate-50/60 px-5 py-3">
                                    <p className="mb-2 text-[11px] font-bold tracking-wider text-slate-400 uppercase">Pembayaran DP</p>
                                    <ul className="space-y-2">
                                        {booking.payments.map((payment) => (
                                            <li
                                                key={payment.id}
                                                className="flex flex-col gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-3 sm:flex-row sm:items-center sm:justify-between"
                                            >
                                                <div className="min-w-0 text-sm">
                                                    <p className="font-semibold text-slate-900">
                                                        {formatRupiah(payment.amount)} <span className="font-normal text-slate-500">· {payment.method_label}</span>{' '}
                                                        <Badge color={payment.status_color}>{payment.status_label}</Badge>
                                                    </p>
                                                    <p className="mt-0.5 text-xs text-slate-500">
                                                        {payment.paid_at ? `Dibayar ${payment.paid_at}` : 'Tanggal bayar belum diisi'}
                                                        {payment.notes ? ` · ${payment.notes}` : ''}
                                                    </p>
                                                    {payment.rejection_reason ? (
                                                        <p className="mt-1 text-xs text-rose-600">Ditolak: {payment.rejection_reason}</p>
                                                    ) : null}
                                                </div>
                                                <div className="flex shrink-0 flex-wrap items-center gap-2">
                                                    {payment.proof_url ? (
                                                        <a href={payment.proof_url} target="_blank" rel="noreferrer" className="hk-btn hk-btn-secondary hk-btn-sm">
                                                            <FileImage className="h-3.5 w-3.5" /> Lihat bukti
                                                        </a>
                                                    ) : null}
                                                    {payment.status === 'pending' && booking.can_verify ? (
                                                        <>
                                                            <button
                                                                type="button"
                                                                onClick={() => verifyPayment(payment, booking)}
                                                                className="hk-btn hk-btn-primary hk-btn-sm"
                                                            >
                                                                <Check className="h-3.5 w-3.5" /> Verifikasi
                                                            </button>
                                                            <button
                                                                type="button"
                                                                onClick={() => {
                                                                    setRejectTarget({ payment, booking });
                                                                    rejectForm.reset();
                                                                }}
                                                                className="hk-btn hk-btn-secondary hk-btn-sm text-rose-600"
                                                            >
                                                                <X className="h-3.5 w-3.5" /> Tolak
                                                            </button>
                                                        </>
                                                    ) : null}
                                                </div>
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                            ) : null}
                        </article>
                    ))}
                </div>
            )}

            <Modal
                open={Boolean(rejectTarget)}
                onClose={() => setRejectTarget(null)}
                title="Tolak Pembayaran DP"
                description={rejectTarget ? `Booking ${rejectTarget.booking.booking_code} · ${formatRupiah(rejectTarget.payment.amount)}` : undefined}
            >
                <form onSubmit={submitReject} className="space-y-4">
                    <Field label="Alasan penolakan" error={rejectForm.errors.rejection_reason}>
                        <textarea
                            rows={3}
                            value={rejectForm.data.rejection_reason}
                            onChange={(e) => rejectForm.setData('rejection_reason', e.target.value)}
                            className="hk-input"
                            placeholder="Contoh: Nominal transfer tidak sesuai / bukti tidak jelas."
                            required
                        />
                    </Field>
                    <p className="text-xs text-slate-500">Penolakan akan mengubah status booking menjadi Ditolak dan melepaskan slot unit. Tamu dapat membuat booking baru.</p>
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

            <Modal
                open={Boolean(cancelTarget)}
                onClose={() => setCancelTarget(null)}
                title="Batalkan Booking"
                description={cancelTarget ? `${cancelTarget.booking_code} · ${cancelTarget.guest_name}` : undefined}
            >
                <form onSubmit={submitCancel} className="space-y-4">
                    <Field label="Alasan pembatalan (opsional)" error={cancelForm.errors.reason}>
                        <textarea
                            rows={3}
                            value={cancelForm.data.reason}
                            onChange={(e) => cancelForm.setData('reason', e.target.value)}
                            className="hk-input"
                            placeholder="Contoh: Tamu membatalkan via WhatsApp."
                        />
                    </Field>
                    <div className="flex justify-end gap-2">
                        <button type="button" onClick={() => setCancelTarget(null)} className="hk-btn hk-btn-secondary">
                            Batal
                        </button>
                        <button type="submit" disabled={cancelForm.processing} className="hk-btn hk-btn-danger">
                            {cancelForm.processing ? 'Memproses...' : 'Batalkan booking'}
                        </button>
                    </div>
                </form>
            </Modal>
        </>
    );
}
