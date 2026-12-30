import { Head, router } from '@inertiajs/react';
import { BarChart3, Download, Printer } from 'lucide-react';
import { useState } from 'react';
import { Badge, EmptyState, PageHeader, SectionCard, StatCard, formatDate, formatDateTime, formatRupiah } from '../../../Components/ui';

interface Props {
    report: any;
    properties: { id: number; name: string; city?: string | null }[];
    filters: { from: string; to: string; property_id: number | null };
    generatedAt: string;
}

const tabs = [
    { key: 'finance', label: 'Keuangan' },
    { key: 'occupancy', label: 'Hunian & Booking' },
    { key: 'audit', label: 'Audit Staf' },
];

export default function ReportsIndex({ report, properties, filters, generatedAt }: Props) {
    const finance = report.finance;
    const canFinance: boolean = report.can_finance && Boolean(finance);

    const [tab, setTab] = useState<string>(canFinance ? 'finance' : 'occupancy');
    const [exportFormat, setExportFormat] = useState<'csv' | 'xlsx' | 'pdf'>('csv');
    const [filterState, setFilterState] = useState({
        from: filters.from,
        to: filters.to,
        property_id: filters.property_id ? String(filters.property_id) : '',
    });

    const applyFilters = (event?: React.FormEvent) => {
        event?.preventDefault();
        const query: Record<string, string> = { from: filterState.from, to: filterState.to };
        if (filterState.property_id) {
            query.property_id = filterState.property_id;
        }
        router.get('/manage/laporan', query, { preserveState: true, replace: true });
    };

    const exportUrl = (section: string) => {
        const params = new URLSearchParams({ section, format: exportFormat, from: filters.from, to: filters.to });
        if (filters.property_id) {
            params.set('property_id', String(filters.property_id));
        }
        return `/manage/laporan/ekspor?${params.toString()}`;
    };

    const formatLabel = exportFormat === 'xlsx' ? 'Excel' : exportFormat.toUpperCase();

    const monthlyMax = finance
        ? Math.max(1, ...finance.monthly_series.flatMap((row: any) => [Number(row.income), Number(row.expense)]))
        : 1;

    return (
        <>
            <Head title="Laporan" />
            <PageHeader title="Laporan" description={`Periode ${formatDate(report.period.from)} – ${formatDate(report.period.to)} · dibuat ${generatedAt}`}>
                <button type="button" onClick={() => window.print()} className="hk-btn hk-btn-secondary no-print">
                    <Printer className="h-4 w-4" /> Cetak
                </button>
            </PageHeader>

            <form onSubmit={applyFilters} className="mb-5 flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm no-print">
                <div>
                    <label className="mb-1 block text-xs font-semibold text-slate-500">Dari tanggal</label>
                    <input
                        type="date"
                        value={filterState.from}
                        onChange={(e) => setFilterState({ ...filterState, from: e.target.value })}
                        className="hk-input w-auto py-2"
                    />
                </div>
                <div>
                    <label className="mb-1 block text-xs font-semibold text-slate-500">Sampai tanggal</label>
                    <input
                        type="date"
                        value={filterState.to}
                        onChange={(e) => setFilterState({ ...filterState, to: e.target.value })}
                        className="hk-input w-auto py-2"
                    />
                </div>
                <div>
                    <label className="mb-1 block text-xs font-semibold text-slate-500">Properti</label>
                    <select
                        value={filterState.property_id}
                        onChange={(e) => setFilterState({ ...filterState, property_id: e.target.value })}
                        className="hk-input w-auto py-2"
                    >
                        <option value="">Semua properti</option>
                        {properties.map((property) => (
                            <option key={property.id} value={property.id}>
                                {property.name}
                            </option>
                        ))}
                    </select>
                </div>
                <button type="submit" className="hk-btn hk-btn-primary">
                    <BarChart3 className="h-4 w-4" /> Tampilkan
                </button>
            </form>

            <div className="mb-5 flex flex-wrap items-center gap-2 rounded-2xl border border-slate-200/80 bg-white px-4 py-3 shadow-sm no-print">
                <span className="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500">
                    <Download className="h-3.5 w-3.5" /> Ekspor laporan:
                </span>
                <select
                    value={exportFormat}
                    onChange={(e) => setExportFormat(e.target.value as 'csv' | 'xlsx' | 'pdf')}
                    className="hk-input w-auto py-1.5 text-xs"
                    aria-label="Format ekspor"
                >
                    <option value="csv">CSV (kompatibel Excel)</option>
                    <option value="xlsx">Excel (.xlsx)</option>
                    <option value="pdf">PDF (siap cetak)</option>
                </select>
                <div className="flex flex-wrap gap-2">
                    {canFinance ? (
                        <>
                            <a href={exportUrl('summary')} className="hk-btn hk-btn-secondary hk-btn-sm">
                                Ringkasan ({formatLabel})
                            </a>
                            <a href={exportUrl('income')} className="hk-btn hk-btn-secondary hk-btn-sm">
                                Pemasukan ({formatLabel})
                            </a>
                            <a href={exportUrl('expense')} className="hk-btn hk-btn-secondary hk-btn-sm">
                                Pengeluaran ({formatLabel})
                            </a>
                            <a href={exportUrl('receivables')} className="hk-btn hk-btn-secondary hk-btn-sm">
                                Piutang ({formatLabel})
                            </a>
                        </>
                    ) : null}
                    <a href={exportUrl('occupancy')} className="hk-btn hk-btn-secondary hk-btn-sm">
                        Hunian &amp; Booking ({formatLabel})
                    </a>
                </div>
            </div>

            <div className="mb-5 flex flex-wrap gap-1 rounded-xl border border-slate-200 bg-white p-1 no-print">
                {tabs
                    .filter((item) => item.key !== 'audit' || report.is_owner)
                    .filter((item) => item.key !== 'finance' || canFinance)
                    .map((item) => (
                        <button
                            key={item.key}
                            type="button"
                            onClick={() => setTab(item.key)}
                            className={`rounded-lg px-3.5 py-2 text-sm font-semibold transition ${
                                tab === item.key ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'
                            }`}
                        >
                            {item.label}
                        </button>
                    ))}
            </div>

            {tab === 'finance' && finance ? (
                <div className="space-y-6">
                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <StatCard label="Pemasukan (kas)" value={formatRupiah(finance.summary.income)} hint="Pembayaran terverifikasi pada periode" color="emerald" />
                        <StatCard label="Pengeluaran" value={formatRupiah(finance.summary.expense)} hint="Pengeluaran tercatat pada periode" color="rose" />
                        <StatCard
                            label="Laba-rugi kas"
                            value={formatRupiah(finance.summary.net)}
                            hint="Pemasukan dikurangi pengeluaran"
                            color={finance.summary.net >= 0 ? 'teal' : 'rose'}
                        />
                        <StatCard
                            label="Piutang belum lunas"
                            value={formatRupiah(finance.summary.outstanding)}
                            hint={`Terlambat ${formatRupiah(finance.summary.overdue)}`}
                            color="amber"
                        />
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <StatCard label="DP booking diterima" value={formatRupiah(finance.summary.dp_received)} hint="Dihitung satu kali sebagai kas" color="sky" />
                        <StatCard label="Pendapatan sewa" value={formatRupiah(finance.summary.rent_income)} hint="Pemasukan kas selain DP booking" color="emerald" />
                        <StatCard
                            label="Menunggu verifikasi"
                            value={finance.summary.pending_verification_count}
                            hint={formatRupiah(finance.summary.pending_verification_amount)}
                            color="amber"
                        />
                        <StatCard label="Total piutang tercatat" value={`${finance.receivables.length} tagihan`} hint="Tagihan belum lunas" color="slate" />
                    </div>

                    <div className="rounded-2xl border border-sky-200 bg-sky-50 px-4 py-3 text-xs leading-5 text-sky-800">
                        Laporan keuangan berbasis kas: pemasukan diakui saat pembayaran <strong>terverifikasi</strong> (tanggal bayar), pengeluaran diakui saat
                        tanggal pengeluaran. DP booking yang terverifikasi dihitung <strong>satu kali</strong> sebagai pemasukan; ketika booking dikonversi
                        menjadi kontrak, DP dialokasikan ke tagihan pertama dan tidak dicatat ulang sebagai pemasukan.
                    </div>

                    <div className="grid gap-6 lg:grid-cols-12">
                        <SectionCard title="Arus kas bulanan" description="Perbandingan pemasukan dan pengeluaran per bulan." className="lg:col-span-7">
                            {finance.monthly_series.length === 0 ? (
                                <p className="text-sm text-slate-500">Tidak ada data bulanan pada periode ini.</p>
                            ) : (
                                <div className="space-y-4">
                                    {finance.monthly_series.map((row: any) => (
                                        <div key={row.month}>
                                            <div className="flex items-center justify-between gap-3 text-xs">
                                                <span className="font-semibold text-slate-700">{row.label}</span>
                                                <span className="text-slate-500">
                                                    Masuk <span className="font-semibold text-emerald-700">{formatRupiah(row.income)}</span> · Keluar{' '}
                                                    <span className="font-semibold text-rose-600">{formatRupiah(row.expense)}</span>
                                                </span>
                                            </div>
                                            <div className="mt-1.5 space-y-1">
                                                <div className="h-2 overflow-hidden rounded-full bg-slate-100">
                                                    <div
                                                        className="h-full rounded-full bg-emerald-500"
                                                        style={{ width: `${Math.max(2, (Number(row.income) / monthlyMax) * 100)}%` }}
                                                    />
                                                </div>
                                                <div className="h-2 overflow-hidden rounded-full bg-slate-100">
                                                    <div
                                                        className="h-full rounded-full bg-rose-400"
                                                        style={{ width: `${Number(row.expense) > 0 ? Math.max(2, (Number(row.expense) / monthlyMax) * 100) : 0}%` }}
                                                    />
                                                </div>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </SectionCard>

                        <div className="space-y-6 lg:col-span-5">
                            <SectionCard title="Pemasukan per metode" bodyClassName="p-0">
                                {finance.income_by_method.length === 0 ? (
                                    <p className="px-5 py-6 text-sm text-slate-500">Belum ada pemasukan terverifikasi.</p>
                                ) : (
                                    <ul className="divide-y divide-slate-100 text-sm">
                                        {finance.income_by_method.map((row: any) => {
                                            const share = Number(finance.summary.income) > 0 ? (Number(row.amount) / Number(finance.summary.income)) * 100 : 0;

                                            return (
                                                <li key={row.method} className="flex items-center justify-between gap-3 px-5 py-3">
                                                    <span className="text-slate-600">
                                                        {row.method} <span className="text-xs text-slate-400">({share.toLocaleString('id-ID', { maximumFractionDigits: 1 })}%)</span>
                                                    </span>
                                                    <span className="font-semibold text-slate-900">{formatRupiah(row.amount)}</span>
                                                </li>
                                            );
                                        })}
                                    </ul>
                                )}
                            </SectionCard>

                            <SectionCard title="Pengeluaran per kategori" bodyClassName="p-0">
                                {finance.expenses_by_category.length === 0 ? (
                                    <p className="px-5 py-6 text-sm text-slate-500">Belum ada pengeluaran pada periode ini.</p>
                                ) : (
                                    <ul className="divide-y divide-slate-100 text-sm">
                                        {finance.expenses_by_category.map((row: any) => (
                                            <li key={row.category} className="flex items-center justify-between gap-3 px-5 py-3">
                                                <span className="text-slate-600">
                                                    {row.category} <span className="text-xs text-slate-400">({row.count}x)</span>
                                                </span>
                                                <span className="font-semibold text-slate-900">{formatRupiah(row.amount)}</span>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </SectionCard>
                        </div>
                    </div>

                    <SectionCard title="Pemasukan & laba-rugi per properti" bodyClassName="p-0">
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-slate-100">
                                <thead className="bg-slate-50/70">
                                    <tr>
                                        <th className="hk-th">Properti</th>
                                        <th className="hk-th text-right">Pemasukan</th>
                                        <th className="hk-th text-right">Pengeluaran</th>
                                        <th className="hk-th text-right">Laba-rugi kas</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {finance.income_by_property.map((row: any) => (
                                        <tr key={row.property_id}>
                                            <td className="hk-td font-medium text-slate-900">{row.property}</td>
                                            <td className="hk-td text-right text-emerald-700">{formatRupiah(row.income)}</td>
                                            <td className="hk-td text-right text-rose-600">{formatRupiah(row.expense)}</td>
                                            <td className={`hk-td text-right font-bold ${Number(row.net) >= 0 ? 'text-slate-900' : 'text-rose-600'}`}>
                                                {formatRupiah(row.net)}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </SectionCard>

                    <SectionCard title="Piutang & umur tunggakan" description="Tagihan belum lunas per akhir periode laporan." bodyClassName="p-0">
                        <div className="grid gap-3 border-b border-slate-100 p-5 sm:grid-cols-4">
                            {Object.entries(finance.aging).map(([bucket, amount]) => (
                                <div key={bucket} className="rounded-xl bg-slate-50 px-4 py-3">
                                    <p className="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">{bucket}</p>
                                    <p className="mt-1 text-base font-bold text-slate-900">{formatRupiah(amount as number)}</p>
                                </div>
                            ))}
                        </div>
                        {finance.receivables.length === 0 ? (
                            <p className="px-5 py-8 text-center text-sm text-slate-500">Tidak ada piutang. Semua tagihan lunas.</p>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="min-w-full divide-y divide-slate-100">
                                    <thead className="bg-slate-50/70">
                                        <tr>
                                            <th className="hk-th">No. Tagihan</th>
                                            <th className="hk-th">Penghuni &amp; Unit</th>
                                            <th className="hk-th">Jatuh tempo</th>
                                            <th className="hk-th text-right">Nominal</th>
                                            <th className="hk-th text-right">Dibayar</th>
                                            <th className="hk-th text-right">Sisa</th>
                                            <th className="hk-th">Umur</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {finance.receivables.map((row: any) => (
                                            <tr key={row.id}>
                                                <td className="hk-td font-mono text-xs">{row.invoice_number}</td>
                                                <td className="hk-td">
                                                    <p className="font-medium text-slate-900">{row.tenant ?? '-'}</p>
                                                    <p className="text-xs text-slate-500">
                                                        {row.unit ?? '-'} · {row.property}
                                                    </p>
                                                </td>
                                                <td className="hk-td whitespace-nowrap text-xs">{formatDate(row.due_date)}</td>
                                                <td className="hk-td text-right whitespace-nowrap">{formatRupiah(row.amount)}</td>
                                                <td className="hk-td text-right whitespace-nowrap">{formatRupiah(row.paid)}</td>
                                                <td className="hk-td text-right font-semibold whitespace-nowrap">{formatRupiah(row.remaining)}</td>
                                                <td className="hk-td">
                                                    <Badge color={row.overdue ? 'rose' : 'slate'}>{row.overdue ? row.bucket : 'Belum jatuh tempo'}</Badge>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </SectionCard>

                    {finance.pending_payments.length > 0 ? (
                        <SectionCard title="Pembayaran menunggu verifikasi" description="Belum diakui sebagai pemasukan sampai diverifikasi." bodyClassName="p-0">
                            <div className="overflow-x-auto">
                                <table className="min-w-full divide-y divide-slate-100">
                                    <thead className="bg-slate-50/70">
                                        <tr>
                                            <th className="hk-th">Tanggal</th>
                                            <th className="hk-th">Properti</th>
                                            <th className="hk-th">Referensi</th>
                                            <th className="hk-th">Pembayar</th>
                                            <th className="hk-th">Metode</th>
                                            <th className="hk-th text-right">Nominal</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {finance.pending_payments.map((row: any) => (
                                            <tr key={row.id}>
                                                <td className="hk-td whitespace-nowrap text-xs">{formatDateTime(row.created_at)}</td>
                                                <td className="hk-td">{row.property}</td>
                                                <td className="hk-td font-mono text-xs">{row.invoice_number ?? row.booking_code ?? '-'}</td>
                                                <td className="hk-td">{row.tenant ?? '-'}</td>
                                                <td className="hk-td">{row.method}</td>
                                                <td className="hk-td text-right font-semibold whitespace-nowrap">{formatRupiah(row.amount)}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </SectionCard>
                    ) : null}

                    <div className="grid gap-6 xl:grid-cols-2">
                        <SectionCard title="Rincian pemasukan (kas)" bodyClassName="p-0" className="min-w-0">
                            {finance.income_records.length === 0 ? (
                                <p className="px-5 py-8 text-center text-sm text-slate-500">Belum ada pemasukan terverifikasi pada periode ini.</p>
                            ) : (
                                <div className="max-h-96 overflow-auto">
                                    <table className="min-w-full divide-y divide-slate-100">
                                        <thead className="sticky top-0 bg-slate-50">
                                            <tr>
                                                <th className="hk-th">Tanggal</th>
                                                <th className="hk-th">Uraian</th>
                                                <th className="hk-th">Jenis</th>
                                                <th className="hk-th text-right">Nominal</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100">
                                            {finance.income_records.map((row: any) => (
                                                <tr key={row.id}>
                                                    <td className="hk-td whitespace-nowrap text-xs">{formatDateTime(row.date)}</td>
                                                    <td className="hk-td">
                                                        <p className="font-medium text-slate-900">{row.tenant ?? '-'}</p>
                                                        <p className="text-xs text-slate-500">
                                                            {row.property} · {row.unit ?? '-'} · {row.method}
                                                        </p>
                                                    </td>
                                                    <td className="hk-td">
                                                        <Badge color={row.type === 'DP Booking' ? 'sky' : 'emerald'}>{row.type}</Badge>
                                                    </td>
                                                    <td className="hk-td text-right font-semibold whitespace-nowrap text-emerald-700">{formatRupiah(row.amount)}</td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            )}
                        </SectionCard>

                        <SectionCard title="Rincian pengeluaran" bodyClassName="p-0" className="min-w-0">
                            {finance.expense_records.length === 0 ? (
                                <p className="px-5 py-8 text-center text-sm text-slate-500">Belum ada pengeluaran pada periode ini.</p>
                            ) : (
                                <div className="max-h-96 overflow-auto">
                                    <table className="min-w-full divide-y divide-slate-100">
                                        <thead className="sticky top-0 bg-slate-50">
                                            <tr>
                                                <th className="hk-th">Tanggal</th>
                                                <th className="hk-th">Uraian</th>
                                                <th className="hk-th">Kategori</th>
                                                <th className="hk-th text-right">Nominal</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100">
                                            {finance.expense_records.map((row: any) => (
                                                <tr key={row.id}>
                                                    <td className="hk-td whitespace-nowrap text-xs">{formatDate(row.date)}</td>
                                                    <td className="hk-td">
                                                        <p className="font-medium text-slate-900">{row.description || '-'}</p>
                                                        <p className="text-xs text-slate-500">
                                                            {row.property}
                                                            {row.recorder ? ` · ${row.recorder}` : ''}
                                                        </p>
                                                    </td>
                                                    <td className="hk-td text-xs">{row.category}</td>
                                                    <td className="hk-td text-right font-semibold whitespace-nowrap text-rose-600">{formatRupiah(row.amount)}</td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            )}
                        </SectionCard>
                    </div>
                </div>
            ) : null}

            {tab === 'occupancy' ? (
                <div className="space-y-6">
                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <StatCard
                            label="Tingkat hunian"
                            value={`${report.occupancy.summary.occupancy_rate}%`}
                            hint={`${report.occupancy.summary.occupied}/${report.occupancy.summary.active_units} unit aktif terisi`}
                            color="emerald"
                        />
                        <StatCard label="Total unit" value={report.occupancy.summary.total_units} hint="Seluruh unit pada cakupan laporan" color="slate" />
                        <StatCard label="Unit tersedia" value={report.occupancy.summary.available} hint="Unit aktif yang belum terisi" color="sky" />
                        <StatCard
                            label="Total booking"
                            value={report.bookings.total}
                            hint={`${report.bookings.converted} dikonversi · ${report.bookings.conversion_rate}% konversi`}
                            color="teal"
                        />
                    </div>

                    <SectionCard title="Hunian per properti" bodyClassName="p-0">
                        {report.occupancy.rows.length === 0 ? (
                            <EmptyState title="Tidak ada properti" description="Belum ada properti dalam cakupan laporan ini." />
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="min-w-full divide-y divide-slate-100">
                                    <thead className="bg-slate-50/70">
                                        <tr>
                                            <th className="hk-th">Properti</th>
                                            <th className="hk-th text-right">Total Unit</th>
                                            <th className="hk-th text-right">Aktif</th>
                                            <th className="hk-th text-right">Terisi</th>
                                            <th className="hk-th text-right">Tersedia</th>
                                            <th className="hk-th text-right">Maintenance</th>
                                            <th className="hk-th text-right">Nonaktif</th>
                                            <th className="hk-th text-right">Hunian</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {report.occupancy.rows.map((row: any) => (
                                            <tr key={row.property_id}>
                                                <td className="hk-td">
                                                    <p className="font-semibold text-slate-900">{row.property}</p>
                                                    <p className="text-xs text-slate-500">{row.city}</p>
                                                </td>
                                                <td className="hk-td text-right">{row.total_units}</td>
                                                <td className="hk-td text-right">{row.active_units}</td>
                                                <td className="hk-td text-right font-semibold text-teal-700">{row.occupied}</td>
                                                <td className="hk-td text-right">{row.available}</td>
                                                <td className="hk-td text-right">{row.maintenance}</td>
                                                <td className="hk-td text-right">{row.inactive}</td>
                                                <td className="hk-td text-right font-bold text-slate-900">{row.occupancy_rate}%</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </SectionCard>

                    <SectionCard title="Ringkasan booking online" description={`Booking dibuat pada periode ${formatDate(report.period.from)} – ${formatDate(report.period.to)}.`}>
                        <div className="grid gap-6 lg:grid-cols-2">
                            <div className="space-y-2.5">
                                {report.bookings.counts.map((row: any) => (
                                    <div key={row.status} className="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-4 py-2.5 text-sm">
                                        <span className="text-slate-600">{row.status}</span>
                                        <span className="font-bold text-slate-900">{row.count}</span>
                                    </div>
                                ))}
                            </div>
                            <div className="space-y-3">
                                <div className="rounded-2xl bg-emerald-50 p-5">
                                    <p className="text-xs font-semibold tracking-wide text-emerald-600 uppercase">Tingkat konversi booking</p>
                                    <p className="mt-1 text-3xl font-extrabold text-emerald-800">{report.bookings.conversion_rate}%</p>
                                    <p className="mt-1 text-xs text-emerald-700">
                                        {report.bookings.converted} booking dikonversi menjadi kontrak dari {report.bookings.total} booking.
                                    </p>
                                </div>
                                {canFinance ? (
                                    <div className="rounded-2xl bg-sky-50 p-5">
                                        <p className="text-xs font-semibold tracking-wide text-sky-600 uppercase">DP booking diterima (kas)</p>
                                        <p className="mt-1 text-2xl font-extrabold text-sky-900">{formatRupiah(report.bookings.dp_received)}</p>
                                        <p className="mt-1 text-xs text-sky-700">Sudah termasuk dalam laporan pemasukan dan tidak dihitung ulang saat konversi.</p>
                                    </div>
                                ) : null}
                            </div>
                        </div>
                    </SectionCard>
                </div>
            ) : null}

            {tab === 'audit' && report.is_owner ? (
                <SectionCard title="Log aktivitas staf & sistem" description="100 aktivitas terbaru pada periode dan properti terpilih." bodyClassName="p-0">
                    {report.audit_logs.length === 0 ? (
                        <EmptyState title="Belum ada aktivitas" description="Aktivitas staf seperti verifikasi pembayaran, perubahan harga, dan pembuatan kontrak akan tercatat di sini." />
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-slate-100">
                                <thead className="bg-slate-50/70">
                                    <tr>
                                        <th className="hk-th">Waktu</th>
                                        <th className="hk-th">Pengguna</th>
                                        <th className="hk-th">Properti</th>
                                        <th className="hk-th">Aktivitas</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {report.audit_logs.map((log: any) => (
                                        <tr key={log.id}>
                                            <td className="hk-td whitespace-nowrap text-xs">{formatDateTime(log.created_at)}</td>
                                            <td className="hk-td">
                                                <p className="font-medium text-slate-900">{log.user}</p>
                                                <p className="text-xs text-slate-500">{log.role ?? '-'}</p>
                                            </td>
                                            <td className="hk-td text-xs">{log.property ?? '-'}</td>
                                            <td className="hk-td">
                                                <p className="text-slate-800">{log.description}</p>
                                                <p className="mt-0.5 font-mono text-[11px] text-slate-400">{log.action}</p>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </SectionCard>
            ) : null}
        </>
    );
}
