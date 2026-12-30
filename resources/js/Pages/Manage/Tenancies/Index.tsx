import { Head, Link, router, useForm } from '@inertiajs/react';
import { CalendarClock, Check, Eye, Plus, X } from 'lucide-react';
import { useState } from 'react';
import { Badge, EmptyState, Field, Modal, PageHeader, formatDate, formatRupiah } from '../../../Components/ui';

interface TenancyRow {
    id: number;
    property_id: number;
    property: string | null;
    unit: string | null;
    tenant: string | null;
    tenant_phone: string | null;
    start_date: string;
    end_date: string | null;
    rent_amount: number;
    billing_cycle: string;
    billing_cycle_label: string;
    status: string;
    status_label: string;
    occupied: boolean;
    total_billed: number;
    total_paid: number;
    outstanding: number;
    can_manage: boolean;
}

interface PropertyOpt {
    id: number;
    name: string;
    city?: string | null;
}

interface UnitOpt {
    id: number;
    property_id: number;
    name: string;
    price: number;
    billing_cycle: string;
    status: string;
}

interface TenantOpt {
    id: number;
    property_id: number | null;
    name: string;
    email: string | null;
    phone: string | null;
}

interface RenewalRow {
    id: number;
    tenancy_id: number;
    property: string | null;
    unit: string | null;
    tenant: string | null;
    current_end_date: string | null;
    duration_count: number;
    cycle_label: string;
    proposed_start_date: string;
    proposed_end_date: string;
    proposed_amount: number;
    note: string | null;
    created_label: string | null;
    can_review: boolean;
}

interface Props {
    tenancies: TenancyRow[];
    renewals: RenewalRow[];
    properties: PropertyOpt[];
    filters: { property_id: number | null; status: string };
    options: { units: UnitOpt[]; tenants: TenantOpt[] };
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

function CreateTenancyModal({
    open,
    onClose,
    properties,
    options,
    defaultPropertyId,
}: {
    open: boolean;
    onClose: () => void;
    properties: PropertyOpt[];
    options: { units: UnitOpt[]; tenants: TenantOpt[] };
    defaultPropertyId: number | null;
}) {
    const form = useForm({
        property_id: defaultPropertyId ?? properties[0]?.id ?? '',
        unit_id: '',
        tenant_id: '',
        new_tenant_name: '',
        new_tenant_email: '',
        new_tenant_phone: '',
        start_date: todayString(),
        end_date: '',
        rent_amount: '' as string | number,
        billing_cycle: 'monthly',
        due_day: 5,
        deposit_amount: 0,
        notes: '',
    });

    const units = options.units.filter((unit) => unit.property_id === Number(form.data.property_id) && unit.status !== 'inactive');
    const tenants = options.tenants.filter((tenant) => tenant.property_id === Number(form.data.property_id));
    const selectedUnit = units.find((unit) => unit.id === Number(form.data.unit_id));

    const onPropertyChange = (value: string) => {
        form.setData((data) => ({
            ...data,
            property_id: value as any,
            unit_id: '',
            tenant_id: '',
        }));
    };

    const onUnitChange = (value: string) => {
        const unit = units.find((item) => item.id === Number(value));
        form.setData((data) => ({
            ...data,
            unit_id: value,
            rent_amount: unit ? unit.price : data.rent_amount,
            billing_cycle: unit ? unit.billing_cycle : data.billing_cycle,
        }));
    };

    const useNewTenant = form.data.tenant_id === '';

    const submit = (event: React.FormEvent) => {
        event.preventDefault();

        form.post('/manage/kontrak', {
            preserveScroll: true,
            onSuccess: () => {
                onClose();
                form.reset();
            },
        });
    };

    return (
        <Modal open={open} onClose={onClose} title="Buat Kontrak Sewa" description="Kontrak aktif akan langsung menerbitkan tagihan periode pertama." size="lg">
            <form onSubmit={submit} className="space-y-4">
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field label="Properti" error={form.errors.property_id}>
                        <select value={form.data.property_id} onChange={(e) => onPropertyChange(e.target.value)} className="hk-input" required>
                            <option value="">Pilih properti</option>
                            {properties.map((property) => (
                                <option key={property.id} value={property.id}>
                                    {property.name}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Field label="Unit" error={form.errors.unit_id} hint={units.length === 0 ? 'Tidak ada unit tersedia di properti ini.' : undefined}>
                        <select value={form.data.unit_id} onChange={(e) => onUnitChange(e.target.value)} className="hk-input" required disabled={!form.data.property_id}>
                            <option value="">Pilih unit</option>
                            {units.map((unit) => (
                                <option key={unit.id} value={unit.id}>
                                    {unit.name} — {formatRupiah(unit.price)}/{unit.billing_cycle === 'yearly' ? 'tahun' : 'bulan'}
                                </option>
                            ))}
                        </select>
                    </Field>

                    <Field label="Penghuni" error={form.errors.tenant_id} className="sm:col-span-2">
                        <select
                            value={form.data.tenant_id}
                            onChange={(e) => form.setData('tenant_id', e.target.value)}
                            className="hk-input"
                            disabled={!form.data.property_id}
                        >
                            <option value="">+ Penghuni baru</option>
                            {tenants.map((tenant) => (
                                <option key={tenant.id} value={tenant.id}>
                                    {tenant.name}
                                    {tenant.phone ? ` — ${tenant.phone}` : ''}
                                </option>
                            ))}
                        </select>
                    </Field>

                    {useNewTenant ? (
                        <>
                            <Field label="Nama penghuni baru" error={form.errors.new_tenant_name}>
                                <input
                                    value={form.data.new_tenant_name}
                                    onChange={(e) => form.setData('new_tenant_name', e.target.value)}
                                    className="hk-input"
                                    required
                                />
                            </Field>
                            <Field label="Email penghuni baru" error={form.errors.new_tenant_email}>
                                <input
                                    type="email"
                                    value={form.data.new_tenant_email}
                                    onChange={(e) => form.setData('new_tenant_email', e.target.value)}
                                    className="hk-input"
                                />
                            </Field>
                            <Field label="Nomor WhatsApp penghuni baru" error={form.errors.new_tenant_phone} className="sm:col-span-2">
                                <input
                                    value={form.data.new_tenant_phone}
                                    onChange={(e) => form.setData('new_tenant_phone', e.target.value)}
                                    className="hk-input"
                                    placeholder="08xxxxxxxxxx"
                                />
                            </Field>
                        </>
                    ) : null}

                    <Field label="Tanggal mulai" error={form.errors.start_date}>
                        <input
                            type="date"
                            value={form.data.start_date}
                            onChange={(e) => form.setData('start_date', e.target.value)}
                            className="hk-input"
                            required
                        />
                    </Field>
                    <Field label="Tanggal selesai" error={form.errors.end_date} hint="Kosongkan untuk kontrak tanpa batas waktu.">
                        <input type="date" value={form.data.end_date} onChange={(e) => form.setData('end_date', e.target.value)} className="hk-input" />
                    </Field>
                    <Field label="Harga sewa per periode (Rp)" error={form.errors.rent_amount}>
                        <input
                            type="number"
                            min={1}
                            step={1000}
                            value={form.data.rent_amount}
                            onChange={(e) => form.setData('rent_amount', e.target.value as any)}
                            className="hk-input"
                            required
                        />
                    </Field>
                    <Field label="Siklus tagihan" error={form.errors.billing_cycle}>
                        <select
                            value={form.data.billing_cycle}
                            onChange={(e) => form.setData('billing_cycle', e.target.value)}
                            className="hk-input"
                        >
                            <option value="monthly">Bulanan</option>
                            <option value="yearly">Tahunan</option>
                        </select>
                    </Field>
                    <Field label="Tanggal jatuh tempo" error={form.errors.due_day} hint="Tanggal 1–28 setiap bulan.">
                        <input
                            type="number"
                            min={1}
                            max={28}
                            value={form.data.due_day}
                            onChange={(e) => form.setData('due_day', e.target.value as any)}
                            className="hk-input"
                            required
                        />
                    </Field>
                    <Field label="Deposit (Rp)" error={form.errors.deposit_amount}>
                        <input
                            type="number"
                            min={0}
                            step={1000}
                            value={form.data.deposit_amount}
                            onChange={(e) => form.setData('deposit_amount', e.target.value as any)}
                            className="hk-input"
                        />
                    </Field>
                    <Field label="Catatan" error={form.errors.notes} className="sm:col-span-2">
                        <textarea rows={2} value={form.data.notes} onChange={(e) => form.setData('notes', e.target.value)} className="hk-input" />
                    </Field>
                </div>

                {selectedUnit ? (
                    <div className="rounded-xl bg-emerald-50/70 px-4 py-3 text-xs leading-5 text-emerald-800">
                        Unit <span className="font-semibold">{selectedUnit.name}</span> akan tercatat terisi sejak tanggal mulai. Sistem menolak kontrak
                        jika unit sedang memiliki kontrak aktif pada rentang tanggal yang sama.
                    </div>
                ) : null}

                <div className="flex justify-end gap-2 border-t border-slate-100 pt-4">
                    <button type="button" onClick={onClose} className="hk-btn hk-btn-secondary">
                        Batal
                    </button>
                    <button type="submit" disabled={form.processing} className="hk-btn hk-btn-primary">
                        {form.processing ? 'Menyimpan...' : 'Buat kontrak'}
                    </button>
                </div>
            </form>
        </Modal>
    );
}

export default function TenanciesIndex({ tenancies, renewals, properties, filters, options }: Props) {
    const [modalOpen, setModalOpen] = useState(false);
    const [rejectTarget, setRejectTarget] = useState<RenewalRow | null>(null);
    const rejectForm = useForm({ review_note: '' });

    const hasManage = tenancies.some((tenancy) => tenancy.can_manage) || properties.length > 0;

    const approveRenewal = (renewal: RenewalRow) => {
        router.post(`/manage/perpanjangan/${renewal.id}/setujui`, {}, { preserveScroll: true });
    };

    const submitReject = (event: React.FormEvent) => {
        event.preventDefault();
        if (!rejectTarget) {
            return;
        }

        rejectForm.post(`/manage/perpanjangan/${rejectTarget.id}/tolak`, {
            preserveScroll: true,
            onSuccess: () => {
                setRejectTarget(null);
                rejectForm.reset();
            },
        });
    };

    const applyFilter = (key: 'property_id' | 'status', value: string) => {
        const next: Record<string, string> = {};
        if (key !== 'property_id' && filters.property_id) {
            next.property_id = String(filters.property_id);
        }
        if (key !== 'status' && filters.status) {
            next.status = filters.status;
        }
        if (value) {
            next[key] = value;
        }
        router.get('/manage/kontrak', next, { preserveState: true, replace: true });
    };

    return (
        <>
            <Head title="Kontrak" />
            <PageHeader title="Kontrak Sewa" description="Kontrak aktif, riwayat kontrak, dan tagihan yang sudah diterbitkan.">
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
                    <option value="active">Aktif</option>
                    <option value="ended">Selesai</option>
                    <option value="cancelled">Dibatalkan</option>
                </select>
                {hasManage ? (
                    <button type="button" onClick={() => setModalOpen(true)} className="hk-btn hk-btn-primary">
                        <Plus className="h-4 w-4" /> Buat kontrak
                    </button>
                ) : null}
            </PageHeader>

            {renewals.length > 0 ? (
                <div className="hk-card mb-6 overflow-hidden">
                    <div className="flex items-center gap-2 border-b border-slate-100 bg-amber-50/50 px-4 py-3.5 sm:px-5">
                        <CalendarClock className="h-4 w-4 text-amber-600" />
                        <h2 className="text-sm font-extrabold text-slate-900">Pengajuan perpanjangan sewa</h2>
                        <span className="ml-auto rounded-full bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-800">{renewals.length} menunggu</span>
                    </div>
                    <ul className="divide-y divide-slate-100">
                        {renewals.map((renewal) => (
                            <li key={renewal.id} className="flex flex-col gap-3 px-4 py-4 sm:px-5 lg:flex-row lg:items-center lg:justify-between">
                                <div className="min-w-0">
                                    <p className="text-sm font-bold text-slate-900">
                                        {renewal.tenant ?? '-'} <span className="font-normal text-slate-400">·</span>{' '}
                                        <span className="font-semibold text-slate-700">
                                            {renewal.property ?? '-'} · {renewal.unit ?? '-'}
                                        </span>
                                    </p>
                                    <p className="mt-1 text-xs leading-5 text-slate-600">
                                        Usulan: <span className="font-semibold text-slate-900">{formatDate(renewal.proposed_start_date)} – {formatDate(renewal.proposed_end_date)}</span> (
                                        {renewal.duration_count} {renewal.cycle_label}) · total{' '}
                                        <span className="font-semibold text-slate-900">{formatRupiah(renewal.proposed_amount)}</span>
                                    </p>
                                    <p className="mt-0.5 text-[11px] text-slate-400">
                                        Berakhir saat ini: {formatDate(renewal.current_end_date)} · diajukan {renewal.created_label ?? '-'}
                                    </p>
                                    {renewal.note ? <p className="mt-1 text-xs text-slate-500">Catatan penghuni: {renewal.note}</p> : null}
                                </div>
                                {renewal.can_review ? (
                                    <div className="flex shrink-0 flex-wrap gap-2">
                                        <button type="button" onClick={() => approveRenewal(renewal)} className="hk-btn hk-btn-primary hk-btn-sm">
                                            <Check className="h-3.5 w-3.5" /> Setujui
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => {
                                                rejectForm.reset();
                                                setRejectTarget(renewal);
                                            }}
                                            className="hk-btn hk-btn-secondary hk-btn-sm text-rose-600"
                                        >
                                            <X className="h-3.5 w-3.5" /> Tolak
                                        </button>
                                    </div>
                                ) : null}
                            </li>
                        ))}
                    </ul>
                </div>
            ) : null}

            <div className="hk-card overflow-hidden">
                {tenancies.length === 0 ? (
                    <EmptyState
                        title="Belum ada kontrak"
                        description="Buat kontrak untuk penghuni yang menempati unit. Tagihan periode pertama akan dibuat otomatis."
                    />
                ) : (
                    <div className="overflow-x-auto">
                        <table className="min-w-full divide-y divide-slate-100">
                            <thead className="bg-slate-50/70">
                                <tr>
                                    <th className="hk-th">Penghuni &amp; Unit</th>
                                    <th className="hk-th">Periode</th>
                                    <th className="hk-th">Sewa</th>
                                    <th className="hk-th">Tagihan</th>
                                    <th className="hk-th">Status</th>
                                    <th className="hk-th text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {tenancies.map((tenancy) => (
                                    <tr key={tenancy.id}>
                                        <td className="hk-td">
                                            <p className="font-semibold text-slate-900">{tenancy.tenant ?? '-'}</p>
                                            <p className="mt-0.5 text-xs text-slate-500">
                                                {tenancy.unit} · {tenancy.property}
                                            </p>
                                        </td>
                                        <td className="hk-td whitespace-nowrap">
                                            <p>{formatDate(tenancy.start_date)}</p>
                                            <p className="text-xs text-slate-500">s.d. {tenancy.end_date ? formatDate(tenancy.end_date) : 'tanpa batas'}</p>
                                        </td>
                                        <td className="hk-td whitespace-nowrap">
                                            <p className="font-semibold text-slate-900">{formatRupiah(tenancy.rent_amount)}</p>
                                            <p className="text-xs text-slate-500">per {tenancy.billing_cycle_label.toLowerCase()}</p>
                                        </td>
                                        <td className="hk-td whitespace-nowrap">
                                            <p className="text-xs text-slate-500">
                                                Tertagih {formatRupiah(tenancy.total_billed)} · Dibayar {formatRupiah(tenancy.total_paid)}
                                            </p>
                                            {tenancy.outstanding > 0 ? (
                                                <p className="mt-0.5 text-xs font-semibold text-amber-700">Sisa {formatRupiah(tenancy.outstanding)}</p>
                                            ) : (
                                                <p className="mt-0.5 text-xs font-medium text-emerald-700">Lunas</p>
                                            )}
                                        </td>
                                        <td className="hk-td">
                                            <Badge color={statusColor[tenancy.status] ?? 'slate'}>{tenancy.status_label}</Badge>
                                            {tenancy.status === 'active' ? (
                                                <p className="mt-1 text-[11px] text-slate-500">{tenancy.occupied ? 'Sedang ditempati' : 'Belum mulai'}</p>
                                            ) : null}
                                        </td>
                                        <td className="hk-td text-right">
                                            <Link href={`/manage/kontrak/${tenancy.id}`} className="hk-btn hk-btn-secondary hk-btn-sm">
                                                <Eye className="h-3.5 w-3.5" /> Detail
                                            </Link>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>

            {modalOpen ? (
                <CreateTenancyModal
                    open={modalOpen}
                    onClose={() => setModalOpen(false)}
                    properties={properties}
                    options={options}
                    defaultPropertyId={filters.property_id}
                />
            ) : null}

            <Modal open={rejectTarget !== null} onClose={() => setRejectTarget(null)} title="Tolak pengajuan perpanjangan">
                <form onSubmit={submitReject} className="space-y-4">
                    {rejectTarget ? (
                        <p className="text-sm leading-6 text-slate-600">
                            Tolak pengajuan perpanjangan dari <span className="font-semibold text-slate-900">{rejectTarget.tenant}</span> untuk{' '}
                            {rejectTarget.property} · {rejectTarget.unit}?
                        </p>
                    ) : null}
                    <Field label="Alasan penolakan (opsional)" error={rejectForm.errors.review_note}>
                        <textarea
                            rows={3}
                            value={rejectForm.data.review_note}
                            onChange={(event) => rejectForm.setData('review_note', event.target.value)}
                            className="hk-input"
                            placeholder="Contoh: unit akan digunakan untuk renovasi / harga sewa berubah."
                        />
                    </Field>
                    <div className="flex justify-end gap-2">
                        <button type="button" onClick={() => setRejectTarget(null)} className="hk-btn hk-btn-secondary">
                            Batal
                        </button>
                        <button type="submit" disabled={rejectForm.processing} className="hk-btn hk-btn-danger">
                            {rejectForm.processing ? 'Memproses...' : 'Tolak pengajuan'}
                        </button>
                    </div>
                </form>
            </Modal>
        </>
    );
}
