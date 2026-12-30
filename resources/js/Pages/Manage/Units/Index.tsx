import { Head, router, useForm } from '@inertiajs/react';
import { DoorOpen, Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { Badge, EmptyState, Field, Modal, PageHeader, formatRupiah } from '../../../Components/ui';

interface UnitRow {
    id: number;
    property_id: number;
    property: string | null;
    name: string;
    rental_type: string;
    rental_type_label: string;
    billing_cycle: string;
    billing_cycle_label: string;
    price: number;
    deposit: number;
    size_sqm: string | null;
    capacity: number;
    description: string | null;
    status: string;
    status_label: string;
    sort_order: number;
    facilities: number[];
    occupant: string | null;
    occupied: boolean;
    can_edit: boolean;
}

interface PropertyOpt {
    id: number;
    name: string;
    city?: string | null;
}

interface Facility {
    id: number;
    name: string;
}

interface Props {
    units: UnitRow[];
    properties: PropertyOpt[];
    facilities: Facility[];
    filters: { property_id: number | null };
    canManage: boolean;
}

const statusColor: Record<string, string> = {
    active: 'emerald',
    maintenance: 'amber',
    inactive: 'slate',
};

function UnitFormModal({
    open,
    onClose,
    unit,
    properties,
    facilities,
    defaultPropertyId,
}: {
    open: boolean;
    onClose: () => void;
    unit: UnitRow | null;
    properties: PropertyOpt[];
    facilities: Facility[];
    defaultPropertyId: number | null;
}) {
    const isEdit = Boolean(unit);

    const form = useForm({
        property_id: unit?.property_id ?? defaultPropertyId ?? properties[0]?.id ?? '',
        name: unit?.name ?? '',
        rental_type: unit?.rental_type ?? 'per_kamar',
        billing_cycle: unit?.billing_cycle ?? 'monthly',
        price: unit?.price ?? 1000000,
        deposit: unit?.deposit ?? 0,
        size_sqm: unit?.size_sqm ?? '',
        capacity: unit?.capacity ?? 1,
        description: unit?.description ?? '',
        status: unit?.status ?? 'active',
        sort_order: unit?.sort_order ?? 0,
        facilities: unit?.facilities ?? [],
    });

    const toggleFacility = (id: number) => {
        const current = form.data.facilities;
        form.setData('facilities', current.includes(id) ? current.filter((item) => item !== id) : [...current, id]);
    };

    const submit = (event: React.FormEvent) => {
        event.preventDefault();

        const options = {
            preserveScroll: true,
            onSuccess: () => {
                onClose();
                if (!isEdit) {
                    form.reset();
                }
            },
        };

        if (isEdit && unit) {
            form.put(`/manage/unit/${unit.id}`, options);
        } else {
            form.post('/manage/unit', options);
        }
    };

    return (
        <Modal open={open} onClose={onClose} title={isEdit ? `Edit Unit: ${unit?.name}` : 'Tambah Unit'} size="lg">
            <form onSubmit={submit} className="space-y-4">
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field label="Properti" error={form.errors.property_id}>
                        <select
                            value={form.data.property_id}
                            onChange={(e) => form.setData('property_id', e.target.value as any)}
                            className="hk-input"
                            disabled={isEdit}
                            required
                        >
                            <option value="">Pilih properti</option>
                            {properties.map((property) => (
                                <option key={property.id} value={property.id}>
                                    {property.name}
                                    {property.city ? ` — ${property.city}` : ''}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Field label="Nama unit" error={form.errors.name}>
                        <input
                            value={form.data.name}
                            onChange={(e) => form.setData('name', e.target.value)}
                            className="hk-input"
                            placeholder="Contoh: Kamar 101 / Rumah A"
                            required
                        />
                    </Field>
                    <Field label="Tipe sewa" error={form.errors.rental_type}>
                        <select value={form.data.rental_type} onChange={(e) => form.setData('rental_type', e.target.value)} className="hk-input">
                            <option value="per_kamar">Per kamar</option>
                            <option value="unit_utuh">Unit utuh</option>
                        </select>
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
                    <Field label="Harga sewa (Rp)" error={form.errors.price}>
                        <input
                            type="number"
                            min={1}
                            step={1000}
                            value={form.data.price}
                            onChange={(e) => form.setData('price', e.target.value as any)}
                            className="hk-input"
                            required
                        />
                    </Field>
                    <Field label="Deposit (Rp)" error={form.errors.deposit}>
                        <input
                            type="number"
                            min={0}
                            step={1000}
                            value={form.data.deposit}
                            onChange={(e) => form.setData('deposit', e.target.value as any)}
                            className="hk-input"
                        />
                    </Field>
                    <Field label="Kapasitas (orang)" error={form.errors.capacity}>
                        <input
                            type="number"
                            min={1}
                            max={20}
                            value={form.data.capacity}
                            onChange={(e) => form.setData('capacity', e.target.value as any)}
                            className="hk-input"
                            required
                        />
                    </Field>
                    <Field label="Luas (m²)" error={form.errors.size_sqm} hint="Opsional, contoh: 12 atau 3x4">
                        <input
                            value={form.data.size_sqm}
                            onChange={(e) => form.setData('size_sqm', e.target.value)}
                            className="hk-input"
                        />
                    </Field>
                    <Field label="Status operasional" error={form.errors.status} hint="Nonaktif tidak dapat disewakan maupun dibooking.">
                        <select value={form.data.status} onChange={(e) => form.setData('status', e.target.value)} className="hk-input">
                            <option value="active">Aktif</option>
                            <option value="maintenance">Maintenance</option>
                            <option value="inactive">Nonaktif</option>
                        </select>
                    </Field>
                    <Field label="Urutan tampil" error={form.errors.sort_order}>
                        <input
                            type="number"
                            min={0}
                            value={form.data.sort_order}
                            onChange={(e) => form.setData('sort_order', e.target.value as any)}
                            className="hk-input"
                        />
                    </Field>
                    <Field label="Deskripsi" error={form.errors.description} className="sm:col-span-2">
                        <textarea
                            rows={2}
                            value={form.data.description}
                            onChange={(e) => form.setData('description', e.target.value)}
                            className="hk-input"
                            placeholder="Fasilitas kamar, catatan khusus, dll."
                        />
                    </Field>
                </div>

                {facilities.length > 0 ? (
                    <Field label="Fasilitas unit">
                        <div className="flex flex-wrap gap-2">
                            {facilities.map((facility) => (
                                <label
                                    key={facility.id}
                                    className={`flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-1.5 text-xs font-medium transition ${
                                        form.data.facilities.includes(facility.id)
                                            ? 'border-emerald-500 bg-emerald-50 text-emerald-800'
                                            : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                                    }`}
                                >
                                    <input
                                        type="checkbox"
                                        checked={form.data.facilities.includes(facility.id)}
                                        onChange={() => toggleFacility(facility.id)}
                                        className="h-3.5 w-3.5 rounded border-slate-300 text-emerald-600"
                                    />
                                    {facility.name}
                                </label>
                            ))}
                        </div>
                    </Field>
                ) : null}

                <div className="flex justify-end gap-2 border-t border-slate-100 pt-4">
                    <button type="button" onClick={onClose} className="hk-btn hk-btn-secondary">
                        Batal
                    </button>
                    <button type="submit" disabled={form.processing} className="hk-btn hk-btn-primary">
                        {form.processing ? 'Menyimpan...' : isEdit ? 'Simpan perubahan' : 'Tambah unit'}
                    </button>
                </div>
            </form>
        </Modal>
    );
}

export default function UnitsIndex({ units, properties, facilities, filters, canManage }: Props) {
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<UnitRow | null>(null);
    const [propertyFilter, setPropertyFilter] = useState<string>(filters.property_id ? String(filters.property_id) : '');

    const applyFilter = (value: string) => {
        setPropertyFilter(value);
        router.get('/manage/unit', value ? { property_id: value } : {}, { preserveState: true, replace: true });
    };

    const openCreate = () => {
        setEditing(null);
        setModalOpen(true);
    };

    const openEdit = (unit: UnitRow) => {
        setEditing(unit);
        setModalOpen(true);
    };

    const remove = (unit: UnitRow) => {
        if (confirm(`Hapus unit "${unit.name}"? Unit yang memiliki kontrak atau booking aktif tidak dapat dihapus.`)) {
            router.delete(`/manage/unit/${unit.id}`, { preserveScroll: true });
        }
    };

    return (
        <>
            <Head title="Unit" />
            <PageHeader title="Unit" description="Kelola kamar dan unit kontrakan beserta harga dan status operasionalnya.">
                {properties.length > 1 ? (
                    <select value={propertyFilter} onChange={(e) => applyFilter(e.target.value)} className="hk-input w-auto py-2">
                        <option value="">Semua properti</option>
                        {properties.map((property) => (
                            <option key={property.id} value={property.id}>
                                {property.name}
                            </option>
                        ))}
                    </select>
                ) : null}
                {canManage ? (
                    <button type="button" onClick={openCreate} className="hk-btn hk-btn-primary">
                        <Plus className="h-4 w-4" /> Tambah unit
                    </button>
                ) : null}
            </PageHeader>

            <div className="hk-card overflow-hidden">
                {units.length === 0 ? (
                    <EmptyState
                        title="Belum ada unit"
                        description="Tambahkan unit kamar atau kontrakan pada properti Anda agar dapat disewakan dan dibooking online."
                        action={
                            canManage ? (
                                <button type="button" onClick={openCreate} className="hk-btn hk-btn-primary">
                                    <Plus className="h-4 w-4" /> Tambah unit
                                </button>
                            ) : undefined
                        }
                    />
                ) : (
                    <div className="overflow-x-auto">
                        <table className="min-w-full divide-y divide-slate-100">
                            <thead className="bg-slate-50/70">
                                <tr>
                                    <th className="hk-th">Unit</th>
                                    <th className="hk-th">Tipe</th>
                                    <th className="hk-th">Harga</th>
                                    <th className="hk-th">Status hunian</th>
                                    <th className="hk-th">Operasional</th>
                                    <th className="hk-th text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {units.map((unit) => (
                                    <tr key={unit.id}>
                                        <td className="hk-td">
                                            <p className="font-semibold text-slate-900">{unit.name}</p>
                                            <p className="mt-0.5 text-xs text-slate-500">{unit.property}</p>
                                            {unit.size_sqm || unit.capacity ? (
                                                <p className="mt-0.5 text-xs text-slate-400">
                                                    {unit.capacity} orang{unit.size_sqm ? ` · ${unit.size_sqm} m²` : ''}
                                                </p>
                                            ) : null}
                                        </td>
                                        <td className="hk-td">
                                            <p>{unit.rental_type_label}</p>
                                            <p className="text-xs text-slate-500">{unit.billing_cycle_label}</p>
                                        </td>
                                        <td className="hk-td">
                                            <p className="font-semibold text-slate-900">{formatRupiah(unit.price)}</p>
                                            <p className="text-xs text-slate-500">Deposit {formatRupiah(unit.deposit)}</p>
                                        </td>
                                        <td className="hk-td">
                                            {unit.occupied ? (
                                                <>
                                                    <Badge color="teal">Terisi</Badge>
                                                    <p className="mt-1 text-xs text-slate-500">{unit.occupant}</p>
                                                </>
                                            ) : (
                                                <Badge color={unit.status === 'active' ? 'emerald' : 'slate'}>
                                                    {unit.status === 'active' ? 'Tersedia' : 'Tidak tersedia'}
                                                </Badge>
                                            )}
                                        </td>
                                        <td className="hk-td">
                                            <Badge color={statusColor[unit.status] ?? 'slate'}>{unit.status_label}</Badge>
                                        </td>
                                        <td className="hk-td text-right whitespace-nowrap">
                                            {unit.can_edit ? (
                                                <>
                                                    <button
                                                        type="button"
                                                        onClick={() => openEdit(unit)}
                                                        className="rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-emerald-700"
                                                        title="Edit unit"
                                                    >
                                                        <Pencil className="h-4 w-4" />
                                                    </button>
                                                    <button
                                                        type="button"
                                                        onClick={() => remove(unit)}
                                                        className="rounded-lg p-2 text-slate-500 hover:bg-rose-50 hover:text-rose-600"
                                                        title="Hapus unit"
                                                    >
                                                        <Trash2 className="h-4 w-4" />
                                                    </button>
                                                </>
                                            ) : (
                                                <span className="text-xs text-slate-400">Hanya lihat</span>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>

            {!canManage && units.length > 0 ? (
                <p className="mt-3 flex items-center gap-1.5 text-xs text-slate-500">
                    <DoorOpen className="h-3.5 w-3.5" /> Anda hanya dapat melihat unit pada properti yang ditugaskan.
                </p>
            ) : null}

            {modalOpen ? (
                <UnitFormModal
                    key={editing?.id ?? 'new'}
                    open={modalOpen}
                    onClose={() => setModalOpen(false)}
                    unit={editing}
                    properties={properties}
                    facilities={facilities}
                    defaultPropertyId={filters.property_id ?? null}
                />
            ) : null}
        </>
    );
}
