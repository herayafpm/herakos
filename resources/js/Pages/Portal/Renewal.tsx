import { Head, useForm } from '@inertiajs/react';
import { CalendarClock, CheckCircle2 } from 'lucide-react';
import { Badge, EmptyState, Field, PageHeader, SectionCard, formatDate, formatDateTime, formatRupiah } from '../../Components/ui';

interface TenancyOption {
    id: number;
    property: string | null;
    unit: string | null;
    start_date: string;
    end_date: string | null;
    rent_amount: number;
    billing_cycle: string;
    cycle_label: string;
    can_request: boolean;
    has_pending: boolean;
}

interface RenewalRow {
    id: number;
    property: string | null;
    unit: string | null;
    duration_count: number;
    proposed_start_date: string;
    proposed_end_date: string;
    proposed_amount: number;
    status: string;
    status_label: string;
    status_color: string;
    note: string | null;
    review_note: string | null;
    created_at: string | null;
    reviewed_at: string | null;
}

interface Props {
    tenancies: TenancyOption[];
    renewals: RenewalRow[];
}

export default function PortalRenewal({ tenancies, renewals }: Props) {
    const requestable = tenancies.filter((tenancy) => tenancy.can_request);
    const form = useForm({
        tenancy_id: requestable[0] ? String(requestable[0].id) : '',
        duration_count: 1,
        note: '',
    });

    const selected = requestable.find((tenancy) => String(tenancy.id) === String(form.data.tenancy_id)) ?? requestable[0] ?? null;
    const duration = Math.max(1, Math.min(24, Number(form.data.duration_count) || 1));
    const estimate = selected ? selected.rent_amount * duration : 0;

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.post('/portal/perpanjangan', {
            preserveScroll: true,
            onSuccess: () => form.reset('note'),
        });
    };

    return (
        <>
            <Head title="Perpanjangan Sewa" />
            <PageHeader
                title="Perpanjangan Sewa"
                description="Ajukan perpanjangan kontrak sebelum masa sewa berakhir. Pengelola akan meninjau pengajuan Anda."
            />

            <div className="grid gap-6 lg:grid-cols-12">
                <div className="min-w-0 space-y-6 lg:col-span-5">
                    <SectionCard title="Kontrak aktif" description="Informasi masa sewa yang sedang berjalan.">
                        {tenancies.length === 0 ? (
                            <p className="text-sm text-slate-500">Anda tidak memiliki kontrak sewa yang aktif saat ini.</p>
                        ) : (
                            <ul className="space-y-3">
                                {tenancies.map((tenancy) => (
                                    <li key={tenancy.id} className="rounded-xl border border-slate-200 p-3.5">
                                        <div className="flex items-start justify-between gap-3">
                                            <div className="min-w-0">
                                                <p className="truncate text-sm font-bold text-slate-900">{tenancy.property ?? '-'}</p>
                                                <p className="text-sm text-slate-600">{tenancy.unit ?? '-'}</p>
                                            </div>
                                            {tenancy.has_pending ? (
                                                <Badge color="amber">Menunggu keputusan</Badge>
                                            ) : tenancy.end_date === null ? (
                                                <Badge color="slate">Tanpa batas akhir</Badge>
                                            ) : (
                                                <Badge color="emerald">Aktif</Badge>
                                            )}
                                        </div>
                                        <dl className="mt-3 space-y-1.5 text-xs text-slate-600">
                                            <div className="flex justify-between gap-3">
                                                <dt>Periode</dt>
                                                <dd className="text-right font-medium text-slate-800">
                                                    {formatDate(tenancy.start_date)} – {tenancy.end_date ? formatDate(tenancy.end_date) : 'tidak ditentukan'}
                                                </dd>
                                            </div>
                                            <div className="flex justify-between gap-3">
                                                <dt>Biaya sewa</dt>
                                                <dd className="font-medium text-slate-800">
                                                    {formatRupiah(tenancy.rent_amount)} / {tenancy.cycle_label}
                                                </dd>
                                            </div>
                                        </dl>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </SectionCard>

                    <SectionCard title="Ajukan perpanjangan" description="Kontrak berakhir → perpanjangan disetujui → kontrak diperpanjang dan tagihan periode baru terbit otomatis.">
                        {requestable.length === 0 ? (
                            <p className="text-sm leading-6 text-slate-500">
                                {tenancies.length === 0
                                    ? 'Belum ada kontrak aktif yang dapat diperpanjang.'
                                    : tenancies.some((tenancy) => tenancy.has_pending)
                                      ? 'Pengajuan perpanjangan Anda sedang menunggu keputusan pengelola.'
                                      : 'Kontrak tanpa tanggal akhir tidak memerlukan perpanjangan. Hubungi pengelola bila ingin mengubah kontrak.'}
                            </p>
                        ) : (
                            <form onSubmit={submit} className="space-y-4">
                                {requestable.length > 1 ? (
                                    <Field label="Kontrak" error={form.errors.tenancy_id}>
                                        <select
                                            value={form.data.tenancy_id}
                                            onChange={(event) => form.setData('tenancy_id', event.target.value)}
                                            className="hk-input"
                                        >
                                            {requestable.map((tenancy) => (
                                                <option key={tenancy.id} value={tenancy.id}>
                                                    {tenancy.property} · {tenancy.unit}
                                                </option>
                                            ))}
                                        </select>
                                    </Field>
                                ) : selected ? (
                                    <input type="hidden" name="tenancy_id" value={form.data.tenancy_id} />
                                ) : null}

                                <Field
                                    label={`Durasi perpanjangan (${selected?.cycle_label ?? 'siklus'})`}
                                    error={form.errors.duration_count}
                                    hint="Antara 1 sampai 24 siklus. Masa sewa baru dimulai sehari setelah tanggal berakhir saat ini."
                                >
                                    <input
                                        type="number"
                                        min={1}
                                        max={24}
                                        value={form.data.duration_count}
                                        onChange={(event) => form.setData('duration_count', Number(event.target.value))}
                                        className="hk-input"
                                        required
                                    />
                                </Field>

                                <Field label="Catatan untuk pengelola (opsional)" error={form.errors.note}>
                                    <textarea
                                        rows={3}
                                        value={form.data.note}
                                        onChange={(event) => form.setData('note', event.target.value)}
                                        className="hk-input"
                                        placeholder="Contoh: ingin memperpanjang dan sekalian menanyakan perbaikan AC."
                                    />
                                </Field>

                                {selected ? (
                                    <div className="rounded-xl border border-emerald-100 bg-emerald-50/70 px-4 py-3 text-sm text-emerald-900">
                                        <p className="flex items-center justify-between gap-3">
                                            <span>Estimasi total sewa</span>
                                            <span className="font-extrabold">{formatRupiah(estimate)}</span>
                                        </p>
                                        <p className="mt-1 text-xs text-emerald-700">
                                            {duration} {selected.cycle_label} · berakhir saat ini {formatDate(selected.end_date)}. Tagihan periode baru dibuat setelah
                                            pengajuan disetujui.
                                        </p>
                                    </div>
                                ) : null}

                                {form.errors.tenancy_id && requestable.length <= 1 ? (
                                    <p className="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700">
                                        {form.errors.tenancy_id}
                                    </p>
                                ) : null}

                                <button type="submit" disabled={form.processing} className="hk-btn hk-btn-primary w-full">
                                    <CalendarClock className="h-4 w-4" />
                                    {form.processing ? 'Mengirim...' : 'Kirim pengajuan perpanjangan'}
                                </button>
                            </form>
                        )}
                    </SectionCard>
                </div>

                <div className="min-w-0 lg:col-span-7">
                    <SectionCard title="Riwayat pengajuan" description="Status pengajuan perpanjangan Anda." bodyClassName="p-0">
                        {renewals.length === 0 ? (
                            <EmptyState
                                title="Belum ada pengajuan"
                                description="Pengajuan perpanjangan yang Anda kirim akan tampil di sini beserta statusnya."
                            />
                        ) : (
                            <ul className="divide-y divide-slate-100">
                                {renewals.map((renewal) => (
                                    <li key={renewal.id} className="px-4 py-4 sm:px-5">
                                        <div className="flex flex-wrap items-start justify-between gap-2">
                                            <div className="min-w-0">
                                                <p className="text-sm font-bold text-slate-900">
                                                    {renewal.property ?? '-'} · {renewal.unit ?? '-'}
                                                </p>
                                                <p className="mt-0.5 text-xs text-slate-500">
                                                    Diajukan {renewal.created_at ? formatDateTime(renewal.created_at) : '-'}
                                                </p>
                                            </div>
                                            <Badge color={renewal.status_color}>{renewal.status_label}</Badge>
                                        </div>
                                        <dl className="mt-3 grid gap-2 text-xs text-slate-600 sm:grid-cols-2">
                                            <div>
                                                <dt className="text-slate-400">Periode diperpanjang</dt>
                                                <dd className="font-semibold text-slate-800">
                                                    {formatDate(renewal.proposed_start_date)} – {formatDate(renewal.proposed_end_date)}
                                                </dd>
                                            </div>
                                            <div>
                                                <dt className="text-slate-400">Durasi &amp; total</dt>
                                                <dd className="font-semibold text-slate-800">
                                                    {renewal.duration_count} siklus · {formatRupiah(renewal.proposed_amount)}
                                                </dd>
                                            </div>
                                        </dl>
                                        {renewal.note ? <p className="mt-2 text-xs text-slate-500">Catatan Anda: {renewal.note}</p> : null}
                                        {renewal.review_note ? (
                                            <p
                                                className={`mt-2 rounded-lg px-3 py-2 text-xs font-medium ${
                                                    renewal.status === 'approved' ? 'bg-emerald-50 text-emerald-800' : 'bg-rose-50 text-rose-700'
                                                }`}
                                            >
                                                {renewal.status === 'approved' ? (
                                                    <CheckCircle2 className="mr-1 inline h-3.5 w-3.5" />
                                                ) : null}
                                                Catatan pengelola: {renewal.review_note}
                                            </p>
                                        ) : null}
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
