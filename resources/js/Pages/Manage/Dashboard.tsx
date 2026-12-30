import { Head, Link, usePage } from '@inertiajs/react';
import {
    AlertTriangle,
    Building2,
    CalendarCheck,
    CheckCircle2,
    DoorOpen,
    Receipt,
    TrendingUp,
    Users,
    Wallet,
} from 'lucide-react';
import { Badge, EmptyState, PageHeader, SectionCard, StatCard, formatDate, formatDateTime, formatRupiah } from '../../Components/ui';
import type { PageProps } from '../../types';

export default function Dashboard({
    stats,
    finance,
    pendingVerifications,
    recentPayments,
    recentBookings,
    overdueInvoices,
}: {
    stats: any;
    finance: any;
    pendingVerifications: any;
    recentPayments: any[];
    recentBookings: any[];
    overdueInvoices: any[];
}) {
    const { auth, access } = usePage<PageProps>().props;
    const can = (permission: string) => access.is_manager || access.permissions.includes(permission);

    return (
        <>
            <Head title="Dashboard" />
            <PageHeader
                title={`Halo, ${auth.user?.name ?? ''}`}
                description="Ringkasan kondisi properti, hunian, dan keuangan Anda hari ini."
            />

            {pendingVerifications.payments_count > 0 && can('payments.verify') ? (
                <Link
                    href="/manage/pembayaran?status=pending"
                    className="mb-4 flex items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 transition hover:bg-amber-100/70"
                >
                    <div className="flex items-center gap-3">
                        <AlertTriangle className="h-5 w-5 text-amber-600" />
                        <div>
                            <p className="text-sm font-bold text-amber-900">
                                {pendingVerifications.payments_count} pembayaran menunggu verifikasi
                            </p>
                            <p className="text-xs text-amber-700">
                                Total {formatRupiah(pendingVerifications.payments_amount)} siap diperiksa bukti pembayarannya.
                            </p>
                        </div>
                    </div>
                    <span className="text-xs font-semibold text-amber-800">Periksa →</span>
                </Link>
            ) : null}

            {pendingVerifications.bookings_count > 0 && can('bookings.verify') ? (
                <Link
                    href="/manage/booking?status=waiting_verification"
                    className="mb-4 flex items-center justify-between gap-3 rounded-2xl border border-sky-200 bg-sky-50 px-5 py-4 transition hover:bg-sky-100/70"
                >
                    <div className="flex items-center gap-3">
                        <CalendarCheck className="h-5 w-5 text-sky-600" />
                        <div>
                            <p className="text-sm font-bold text-sky-900">
                                {pendingVerifications.bookings_count} booking menunggu verifikasi DP
                            </p>
                            <p className="text-xs text-sky-700">Periksa bukti pembayaran DP lalu konfirmasi atau tolak booking.</p>
                        </div>
                    </div>
                    <span className="text-xs font-semibold text-sky-800">Lihat →</span>
                </Link>
            ) : null}

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard label="Properti" value={stats.properties_count} hint={`${stats.units_count} unit terdaftar`} icon={<Building2 className="h-5 w-5" />} />
                <StatCard
                    label="Unit terisi"
                    value={`${stats.occupied_units}/${stats.active_units}`}
                    hint={`Tingkat hunian ${stats.occupancy_rate}%`}
                    color="teal"
                    icon={<Users className="h-5 w-5" />}
                />
                <StatCard
                    label="Unit tersedia"
                    value={stats.available_units}
                    hint={`${stats.maintenance_units} unit maintenance`}
                    color="sky"
                    icon={<DoorOpen className="h-5 w-5" />}
                />
                {finance ? (
                    <StatCard
                        label="Pemasukan bulan ini"
                        value={formatRupiah(finance.month_income)}
                        hint="Pembayaran terverifikasi"
                        color="emerald"
                        icon={<TrendingUp className="h-5 w-5" />}
                    />
                ) : (
                    <StatCard label="Unit maintenance" value={stats.maintenance_units} hint="Unit aktif operasional" color="amber" icon={<DoorOpen className="h-5 w-5" />} />
                )}
            </div>

            {finance ? (
                <div className="mt-4 grid gap-4 sm:grid-cols-2">
                    <StatCard
                        label="Total piutang"
                        value={formatRupiah(finance.outstanding)}
                        hint="Sisa tagihan belum lunas"
                        color="amber"
                        icon={<Receipt className="h-5 w-5" />}
                    />
                    <StatCard
                        label="Tagihan terlambat"
                        value={finance.overdue_count}
                        hint="Tagihan lewat jatuh tempo"
                        color="rose"
                        icon={<AlertTriangle className="h-5 w-5" />}
                    />
                </div>
            ) : null}

            <div className="mt-6 grid gap-6 lg:grid-cols-2">
                <SectionCard title="Pembayaran terbaru" description="Aktivitas pembayaran terakhir di properti Anda." bodyClassName="p-0" className="min-w-0">
                    {recentPayments.length === 0 ? (
                        <EmptyState title="Belum ada pembayaran" description="Pembayaran penghuni dan DP booking akan muncul di sini." />
                    ) : (
                        <ul className="divide-y divide-slate-100">
                            {recentPayments.map((payment) => (
                                <li key={payment.id} className="flex items-start justify-between gap-3 px-5 py-3.5">
                                    <div className="min-w-0 flex-1">
                                        <p className="truncate text-sm font-semibold text-slate-900">
                                            {payment.payer ?? '-'} <span className="font-normal text-slate-400">· {payment.unit ?? '-'}</span>
                                        </p>
                                        <p className="mt-0.5 truncate text-xs text-slate-500">
                                            {payment.property} · {payment.type} {payment.reference ? `· ${payment.reference}` : ''} · {payment.method}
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
                    {can('payments.verify') || can('invoices.manage') ? (
                        <div className="border-t border-slate-100 px-5 py-3">
                            <Link href="/manage/pembayaran" className="hk-link text-sm">
                                Lihat semua pembayaran →
                            </Link>
                        </div>
                    ) : null}
                </SectionCard>

                <SectionCard title="Booking terbaru" description="Booking online yang masuk dari website publik." bodyClassName="p-0" className="min-w-0">
                    {recentBookings.length === 0 ? (
                        <EmptyState title="Belum ada booking" description="Booking dari pengunjung website akan tampil di sini." />
                    ) : (
                        <ul className="divide-y divide-slate-100">
                            {recentBookings.map((booking) => (
                                <li key={booking.id} className="flex items-start justify-between gap-3 px-5 py-3.5">
                                    <div className="min-w-0 flex-1">
                                        <p className="truncate text-sm font-semibold text-slate-900">
                                            <span className="font-mono">{booking.booking_code}</span> · {booking.guest_name}
                                        </p>
                                        <p className="mt-0.5 truncate text-xs text-slate-500">
                                            {booking.property} · {booking.unit} · {formatDate(booking.start_date)} – {formatDate(booking.end_date)}
                                        </p>
                                    </div>
                                    <div className="shrink-0 text-right">
                                        <p className="text-sm font-bold text-slate-900">DP {formatRupiah(booking.dp_amount)}</p>
                                        <div className="mt-1">
                                            <Badge color={booking.status_color}>{booking.status_label}</Badge>
                                        </div>
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                    <div className="border-t border-slate-100 px-5 py-3">
                        <Link href="/manage/booking" className="hk-link text-sm">
                            Lihat semua booking →
                        </Link>
                    </div>
                </SectionCard>
            </div>

            {overdueInvoices.length > 0 ? (
                <SectionCard title="Tagihan lewat jatuh tempo" description="Segera tindak lanjuti tagihan berikut." className="mt-6" bodyClassName="p-0">
                    <div className="overflow-x-auto">
                        <table className="min-w-full divide-y divide-slate-100">
                            <thead className="bg-slate-50/70">
                                <tr>
                                    <th className="hk-th">No. Tagihan</th>
                                    <th className="hk-th">Penghuni</th>
                                    <th className="hk-th">Unit</th>
                                    <th className="hk-th">Jatuh tempo</th>
                                    <th className="hk-th text-right">Sisa</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {overdueInvoices.map((invoice) => (
                                    <tr key={invoice.id}>
                                        <td className="hk-td font-mono text-xs">
                                            <Link href={`/manage/tagihan/${invoice.id}`} className="hk-link">
                                                {invoice.invoice_number}
                                            </Link>
                                        </td>
                                        <td className="hk-td font-medium text-slate-900">{invoice.tenant}</td>
                                        <td className="hk-td">{invoice.unit}</td>
                                        <td className="hk-td">
                                            {formatDate(invoice.due_date)}{' '}
                                            <span className="text-xs font-semibold text-rose-600">({invoice.days_late} hari)</span>
                                        </td>
                                        <td className="hk-td text-right font-semibold text-rose-700">{formatRupiah(invoice.remaining)}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </SectionCard>
            ) : null}

            <div className="mt-6 flex flex-wrap gap-2">
                {can('bookings.manage') || can('bookings.verify') ? (
                    <Link href="/manage/booking" className="hk-btn hk-btn-secondary hk-btn-sm">
                        <CalendarCheck className="h-3.5 w-3.5" /> Kelola booking
                    </Link>
                ) : null}
                {can('invoices.manage') || can('payments.record') ? (
                    <Link href="/manage/tagihan" className="hk-btn hk-btn-secondary hk-btn-sm">
                        <Wallet className="h-3.5 w-3.5" /> Tagihan & pembayaran
                    </Link>
                ) : null}
                {can('reports.view') || can('reports.finance') ? (
                    <Link href="/manage/laporan" className="hk-btn hk-btn-secondary hk-btn-sm">
                        <CheckCircle2 className="h-3.5 w-3.5" /> Buka laporan
                    </Link>
                ) : null}
                <span className="ml-auto self-center text-xs text-slate-400">Terakhir diperbarui {formatDateTime(new Date().toISOString())}</span>
            </div>
        </>
    );
}
