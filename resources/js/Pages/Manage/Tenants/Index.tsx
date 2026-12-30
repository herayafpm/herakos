import { Head, Link, router, useForm } from '@inertiajs/react';
import { KeyRound, MessageCircle, Pencil, Plus, Search, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { Badge, EmptyState, Field, Modal, PageHeader } from '../../../Components/ui';

interface TenantRow {
    id: number;
    property_id: number | null;
    property: string | null;
    name: string;
    email: string | null;
    phone: string | null;
    id_number: string | null;
    address: string | null;
    emergency_name: string | null;
    emergency_phone: string | null;
    notes: string | null;
    has_portal: boolean;
    portal_active: boolean;
    portal_email: string | null;
    active_unit: string | null;
    active_property: string | null;
    whatsapp_url: string | null;
    can_edit: boolean;
}

interface PropertyOpt {
    id: number;
    name: string;
}

interface Props {
    tenants: TenantRow[];
    properties: PropertyOpt[];
    filters: { q: string };
}

function TenantFormModal({
    open,
    onClose,
    tenant,
    properties,
}: {
    open: boolean;
    onClose: () => void;
    tenant: TenantRow | null;
    properties: PropertyOpt[];
}) {
    const isEdit = Boolean(tenant);

    const form = useForm({
        property_id: tenant?.property_id ?? properties[0]?.id ?? '',
        name: tenant?.name ?? '',
        email: tenant?.email ?? '',
        phone: tenant?.phone ?? '',
        id_number: tenant?.id_number ?? '',
        address: tenant?.address ?? '',
        emergency_name: tenant?.emergency_name ?? '',
        emergency_phone: tenant?.emergency_phone ?? '',
        notes: tenant?.notes ?? '',
    });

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

        if (isEdit && tenant) {
            form.put(`/manage/penghuni/${tenant.id}`, options);
        } else {
            form.post('/manage/penghuni', options);
        }
    };

    return (
        <Modal open={open} onClose={onClose} title={isEdit ? `Edit Penghuni: ${tenant?.name}` : 'Tambah Penghuni'} size="lg">
            <form onSubmit={submit} className="space-y-4">
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field label="Properti" error={form.errors.property_id} hint="Properti asal/penanggung jawab data penghuni.">
                        <select
                            value={form.data.property_id}
                            onChange={(e) => form.setData('property_id', e.target.value as any)}
                            className="hk-input"
                            required
                        >
                            <option value="">Pilih properti</option>
                            {properties.map((property) => (
                                <option key={property.id} value={property.id}>
                                    {property.name}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Field label="Nama lengkap" error={form.errors.name}>
                        <input value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} className="hk-input" required />
                    </Field>
                    <Field label="Email" error={form.errors.email} hint="Dipakai untuk undangan portal penghuni.">
                        <input
                            type="email"
                            value={form.data.email}
                            onChange={(e) => form.setData('email', e.target.value)}
                            className="hk-input"
                            placeholder="nama@email.com"
                        />
                    </Field>
                    <Field label="Nomor WhatsApp" error={form.errors.phone}>
                        <input
                            value={form.data.phone}
                            onChange={(e) => form.setData('phone', e.target.value)}
                            className="hk-input"
                            placeholder="08xxxxxxxxxx"
                        />
                    </Field>
                    <Field label="NIK / No. KTP" error={form.errors.id_number}>
                        <input value={form.data.id_number} onChange={(e) => form.setData('id_number', e.target.value)} className="hk-input" />
                    </Field>
                    <Field label="Alamat asal" error={form.errors.address}>
                        <input value={form.data.address} onChange={(e) => form.setData('address', e.target.value)} className="hk-input" />
                    </Field>
                    <Field label="Kontak darurat" error={form.errors.emergency_name}>
                        <input
                            value={form.data.emergency_name}
                            onChange={(e) => form.setData('emergency_name', e.target.value)}
                            className="hk-input"
                            placeholder="Nama"
                        />
                    </Field>
                    <Field label="Telepon darurat" error={form.errors.emergency_phone}>
                        <input
                            value={form.data.emergency_phone}
                            onChange={(e) => form.setData('emergency_phone', e.target.value)}
                            className="hk-input"
                            placeholder="08xxxxxxxxxx"
                        />
                    </Field>
                    <Field label="Catatan" error={form.errors.notes} className="sm:col-span-2">
                        <textarea rows={2} value={form.data.notes} onChange={(e) => form.setData('notes', e.target.value)} className="hk-input" />
                    </Field>
                </div>

                <div className="flex justify-end gap-2 border-t border-slate-100 pt-4">
                    <button type="button" onClick={onClose} className="hk-btn hk-btn-secondary">
                        Batal
                    </button>
                    <button type="submit" disabled={form.processing} className="hk-btn hk-btn-primary">
                        {form.processing ? 'Menyimpan...' : isEdit ? 'Simpan perubahan' : 'Tambah penghuni'}
                    </button>
                </div>
            </form>
        </Modal>
    );
}

export default function TenantsIndex({ tenants, properties, filters }: Props) {
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<TenantRow | null>(null);
    const [search, setSearch] = useState(filters.q);

    const canCreate = properties.length > 0;

    const applySearch = (event: React.FormEvent) => {
        event.preventDefault();
        router.get('/manage/penghuni', search ? { q: search } : {}, { preserveState: true, replace: true });
    };

    const openCreate = () => {
        setEditing(null);
        setModalOpen(true);
    };

    const openEdit = (tenant: TenantRow) => {
        setEditing(tenant);
        setModalOpen(true);
    };

    const invite = (tenant: TenantRow) => {
        const message = tenant.has_portal
            ? `Kirim ulang undangan portal ke ${tenant.email}?`
            : `Buat akun portal dan kirim undangan ke ${tenant.email}?`;

        if (confirm(message)) {
            router.post(`/manage/penghuni/${tenant.id}/undangan-portal`, {}, { preserveScroll: true });
        }
    };

    const remove = (tenant: TenantRow) => {
        if (confirm(`Hapus data penghuni "${tenant.name}"?`)) {
            router.delete(`/manage/penghuni/${tenant.id}`, { preserveScroll: true });
        }
    };

    return (
        <>
            <Head title="Penghuni" />
            <PageHeader title="Penghuni" description="Data penghuni, kontak, dan akses portal penghuni.">
                {canCreate ? (
                    <button type="button" onClick={openCreate} className="hk-btn hk-btn-primary">
                        <Plus className="h-4 w-4" /> Tambah penghuni
                    </button>
                ) : null}
            </PageHeader>

            <form onSubmit={applySearch} className="mb-4 flex max-w-md gap-2">
                <div className="relative flex-1">
                    <Search className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Cari nama, email, atau nomor HP..."
                        className="hk-input pl-9"
                    />
                </div>
                <button type="submit" className="hk-btn hk-btn-secondary">
                    Cari
                </button>
            </form>

            <div className="hk-card overflow-hidden">
                {tenants.length === 0 ? (
                    <EmptyState
                        title="Belum ada penghuni"
                        description="Penghuni dapat ditambahkan manual di sini, atau otomatis terdaftar saat booking online dikonversi menjadi kontrak."
                    />
                ) : (
                    <div className="overflow-x-auto">
                        <table className="min-w-full divide-y divide-slate-100">
                            <thead className="bg-slate-50/70">
                                <tr>
                                    <th className="hk-th">Penghuni</th>
                                    <th className="hk-th">Kontak</th>
                                    <th className="hk-th">Hunian aktif</th>
                                    <th className="hk-th">Portal</th>
                                    <th className="hk-th text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {tenants.map((tenant) => (
                                    <tr key={tenant.id}>
                                        <td className="hk-td">
                                            <p className="font-semibold text-slate-900">{tenant.name}</p>
                                            {tenant.id_number ? <p className="mt-0.5 text-xs text-slate-500">KTP: {tenant.id_number}</p> : null}
                                            {tenant.property ? <p className="mt-0.5 text-xs text-slate-400">{tenant.property}</p> : null}
                                        </td>
                                        <td className="hk-td">
                                            {tenant.phone ? <p>{tenant.phone}</p> : <p className="text-slate-400">-</p>}
                                            {tenant.email ? <p className="text-xs text-slate-500">{tenant.email}</p> : null}
                                            {tenant.whatsapp_url && tenant.phone ? (
                                                <a
                                                    href={tenant.whatsapp_url}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    className="hk-link mt-1 inline-flex items-center gap-1 text-xs"
                                                >
                                                    <MessageCircle className="h-3.5 w-3.5" /> WhatsApp
                                                </a>
                                            ) : null}
                                        </td>
                                        <td className="hk-td">
                                            {tenant.active_unit ? (
                                                <>
                                                    <p className="font-medium text-slate-800">{tenant.active_unit}</p>
                                                    <p className="text-xs text-slate-500">{tenant.active_property}</p>
                                                </>
                                            ) : (
                                                <span className="text-xs text-slate-400">Tidak ada kontrak aktif</span>
                                            )}
                                        </td>
                                        <td className="hk-td">
                                            {tenant.has_portal ? (
                                                <Badge color={tenant.portal_active ? 'emerald' : 'amber'}>
                                                    {tenant.portal_active ? 'Aktif' : 'Undangan terkirim'}
                                                </Badge>
                                            ) : (
                                                <Badge color="slate">Belum ada</Badge>
                                            )}
                                        </td>
                                        <td className="hk-td text-right whitespace-nowrap">
                                            {tenant.can_edit ? (
                                                <>
                                                    {tenant.email ? (
                                                        <button
                                                            type="button"
                                                            onClick={() => invite(tenant)}
                                                            className="rounded-lg p-2 text-slate-500 hover:bg-emerald-50 hover:text-emerald-700"
                                                            title={tenant.portal_active ? 'Kirim ulang undangan' : 'Undang ke portal'}
                                                        >
                                                            <KeyRound className="h-4 w-4" />
                                                        </button>
                                                    ) : null}
                                                    <button
                                                        type="button"
                                                        onClick={() => openEdit(tenant)}
                                                        className="rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-emerald-700"
                                                        title="Edit penghuni"
                                                    >
                                                        <Pencil className="h-4 w-4" />
                                                    </button>
                                                    <button
                                                        type="button"
                                                        onClick={() => remove(tenant)}
                                                        className="rounded-lg p-2 text-slate-500 hover:bg-rose-50 hover:text-rose-600"
                                                        title="Hapus penghuni"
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

            <p className="mt-3 text-xs text-slate-500">
                Ingin membuat kontrak untuk penghuni? Buka menu{' '}
                <Link href="/manage/kontrak" className="hk-link">
                    Kontrak
                </Link>{' '}
                lalu pilih &ldquo;Buat kontrak&rdquo;.
            </p>

            {modalOpen ? (
                <TenantFormModal
                    key={editing?.id ?? 'new'}
                    open={modalOpen}
                    onClose={() => setModalOpen(false)}
                    tenant={editing}
                    properties={properties}
                />
            ) : null}
        </>
    );
}
