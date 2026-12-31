import { Head, router, useForm } from '@inertiajs/react';
import { Building2, Globe, Landmark, Pencil, Plus, Save, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { Badge, Field, Modal, PageHeader, SectionCard } from '../../../Components/ui';

interface BankAccount {
    id: number;
    bank_name: string;
    account_number: string;
    account_holder: string;
    is_active: boolean;
    sort_order: number;
}

interface PropertyBank {
    id: number;
    name: string;
    city?: string | null;
    whatsapp?: string | null;
    bank_accounts: BankAccount[];
}

interface Props {
    settings: {
        site_name: string;
        site_tagline: string;
        site_description: string;
        owner_whatsapp: string;
        site_address: string;
        footer_note: string;
    };
    properties: PropertyBank[];
    canEditSite: boolean;
}

function BankFormModal({
    open,
    onClose,
    account,
    properties,
    defaultPropertyId,
}: {
    open: boolean;
    onClose: () => void;
    account: BankAccount | null;
    properties: PropertyBank[];
    defaultPropertyId: number | null;
}) {
    const isEdit = Boolean(account);
    const ownerPropertyId = properties.find((property) => property.bank_accounts.some((item) => item.id === account?.id))?.id;

    const form = useForm({
        property_id: ownerPropertyId ?? defaultPropertyId ?? properties[0]?.id ?? '',
        bank_name: account?.bank_name ?? '',
        account_number: account?.account_number ?? '',
        account_holder: account?.account_holder ?? '',
        is_active: account?.is_active ?? true,
        sort_order: account?.sort_order ?? 0,
    });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();

        const options = {
            preserveScroll: true,
            onSuccess: () => {
                onClose();
                if (!isEdit) form.reset();
            },
        };

        if (isEdit && account) {
            form.put(`/manage/pengaturan/rekening/${account.id}`, options);
        } else {
            form.post('/manage/pengaturan/rekening', options);
        }
    };

    return (
        <Modal open={open} onClose={onClose} title={isEdit ? 'Edit Rekening Bank' : 'Tambah Rekening Bank'} description="Rekening tampil di halaman publik properti dan portal penghuni untuk pembayaran transfer.">
            <form onSubmit={submit} className="space-y-4">
                <Field label="Properti" error={form.errors.property_id}>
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
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field label="Nama bank" error={form.errors.bank_name}>
                        <input
                            value={form.data.bank_name}
                            onChange={(e) => form.setData('bank_name', e.target.value)}
                            className="hk-input"
                            placeholder="Contoh: BCA / BRI / Mandiri"
                            required
                        />
                    </Field>
                    <Field label="Nomor rekening" error={form.errors.account_number}>
                        <input
                            value={form.data.account_number}
                            onChange={(e) => form.setData('account_number', e.target.value)}
                            className="hk-input"
                            placeholder="1234567890"
                            required
                        />
                    </Field>
                    <Field label="Atas nama" error={form.errors.account_holder} className="sm:col-span-2">
                        <input
                            value={form.data.account_holder}
                            onChange={(e) => form.setData('account_holder', e.target.value)}
                            className="hk-input"
                            placeholder="Nama pemilik rekening"
                            required
                        />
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
                    <div className="flex items-end">
                        <label className="flex cursor-pointer items-center gap-2.5 rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-medium text-slate-700">
                            <input
                                type="checkbox"
                                checked={form.data.is_active}
                                onChange={(e) => form.setData('is_active', e.target.checked)}
                                className="h-4 w-4 rounded border-slate-300 text-emerald-600"
                            />
                            Aktif ditampilkan
                        </label>
                    </div>
                </div>
                <div className="flex justify-end gap-2 border-t border-slate-100 pt-4">
                    <button type="button" onClick={onClose} className="hk-btn hk-btn-secondary">
                        Batal
                    </button>
                    <button type="submit" disabled={form.processing} className="hk-btn hk-btn-primary">
                        {form.processing ? 'Menyimpan...' : isEdit ? 'Simpan perubahan' : 'Tambah rekening'}
                    </button>
                </div>
            </form>
        </Modal>
    );
}

export default function SettingsIndex({ settings, properties, canEditSite }: Props) {
    const [bankModalOpen, setBankModalOpen] = useState(false);
    const [editingBank, setEditingBank] = useState<BankAccount | null>(null);
    const [bankPropertyId, setBankPropertyId] = useState<number | null>(null);

    const siteForm = useForm({
        site_name: settings.site_name,
        site_tagline: settings.site_tagline,
        site_description: settings.site_description,
        owner_whatsapp: settings.owner_whatsapp,
        site_address: settings.site_address,
        footer_note: settings.footer_note,
    });

    const submitSite = (event: React.FormEvent) => {
        event.preventDefault();
        siteForm.put('/manage/pengaturan', { preserveScroll: true });
    };

    const openAddBank = (propertyId: number | null) => {
        setEditingBank(null);
        setBankPropertyId(propertyId);
        setBankModalOpen(true);
    };

    const openEditBank = (account: BankAccount) => {
        setEditingBank(account);
        setBankModalOpen(true);
    };

    const removeBank = (account: BankAccount) => {
        if (confirm(`Hapus rekening ${account.bank_name} ${account.account_number}?`)) {
            router.delete(`/manage/pengaturan/rekening/${account.id}`, { preserveScroll: true });
        }
    };

    return (
        <>
            <Head title="Pengaturan" />
            <PageHeader title="Pengaturan" description="Identitas situs publik dan rekening bank resmi per properti. Hanya owner yang dapat mengubah pengaturan ini." />

            <div className="grid gap-6 xl:grid-cols-12">
                {canEditSite ? (
                <div className="xl:col-span-7">
                    <SectionCard title="Identitas situs" description="Tampil di website publik, judul halaman, dan informasi kontak.">
                        <form onSubmit={submitSite} className="space-y-4">
                            <div className="grid gap-4 sm:grid-cols-2">
                                <Field label="Nama situs / brand" error={siteForm.errors.site_name}>
                                    <input
                                        value={siteForm.data.site_name}
                                        onChange={(e) => siteForm.setData('site_name', e.target.value)}
                                        className="hk-input"
                                        required
                                    />
                                </Field>
                                <Field label="Tagline" error={siteForm.errors.site_tagline}>
                                    <input
                                        value={siteForm.data.site_tagline}
                                        onChange={(e) => siteForm.setData('site_tagline', e.target.value)}
                                        className="hk-input"
                                        placeholder="Kos & kontrakan nyaman, pengelolaan rapi."
                                    />
                                </Field>
                                <Field label="Deskripsi situs" error={siteForm.errors.site_description} hint="Dipakai untuk meta description dan teks pembuka beranda." className="sm:col-span-2">
                                    <textarea
                                        rows={3}
                                        value={siteForm.data.site_description}
                                        onChange={(e) => siteForm.setData('site_description', e.target.value)}
                                        className="hk-input"
                                    />
                                </Field>
                                <Field label="Nomor WhatsApp utama" error={siteForm.errors.owner_whatsapp} hint="Format 08xxxxxxxxxx atau 628xxxxxxxxxx. Dipakai untuk tautan wa.me.">
                                    <input
                                        value={siteForm.data.owner_whatsapp}
                                        onChange={(e) => siteForm.setData('owner_whatsapp', e.target.value)}
                                        className="hk-input"
                                        placeholder="08xxxxxxxxxx"
                                    />
                                </Field>
                                <Field label="Alamat kantor / properti" error={siteForm.errors.site_address}>
                                    <input
                                        value={siteForm.data.site_address}
                                        onChange={(e) => siteForm.setData('site_address', e.target.value)}
                                        className="hk-input"
                                    />
                                </Field>
                                <Field label="Catatan footer" error={siteForm.errors.footer_note} className="sm:col-span-2">
                                    <input
                                        value={siteForm.data.footer_note}
                                        onChange={(e) => siteForm.setData('footer_note', e.target.value)}
                                        className="hk-input"
                                        placeholder="Contoh: Melayani sewa kos bulanan & tahunan."
                                    />
                                </Field>
                            </div>
                            <div className="flex items-center justify-between gap-3 border-t border-slate-100 pt-4">
                                <p className="flex items-center gap-1.5 text-xs text-slate-500">
                                    <Globe className="h-3.5 w-3.5" /> Perubahan langsung berlaku di website publik.
                                </p>
                                <button type="submit" disabled={siteForm.processing} className="hk-btn hk-btn-primary">
                                    <Save className="h-4 w-4" />
                                    {siteForm.processing ? 'Menyimpan...' : 'Simpan pengaturan'}
                                </button>
                            </div>
                        </form>
                    </SectionCard>
                </div>
                ) : (
                    <div className="xl:col-span-12">
                        <div className="rounded-2xl border border-sky-200 bg-sky-50 px-4 py-3.5 text-sm leading-6 text-sky-900">
                            <p className="font-semibold">Identitas situs dikelola admin platform</p>
                            <p className="mt-0.5 text-xs leading-5 text-sky-800">
                                Nama situs, tagline, deskripsi, nomor WhatsApp utama, dan footer diatur oleh admin platform. Hubungi admin platform bila perlu mengubahnya.
                            </p>
                        </div>
                    </div>
                )}

                <div className={canEditSite ? 'xl:col-span-5' : 'xl:col-span-12'}>
                    <SectionCard title="Rekening bank resmi" description="Dikelompokkan per properti. Hanya rekening aktif yang tampil ke publik.">
                        {properties.length === 0 ? (
                            <p className="text-sm text-slate-500">Belum ada properti.</p>
                        ) : (
                            <div className="space-y-4">
                                {properties.map((property) => (
                                    <div key={property.id} className="rounded-2xl border border-slate-200 bg-slate-50/60 p-4">
                                        <div className="flex items-start justify-between gap-2">
                                            <div className="flex items-start gap-2.5">
                                                <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white text-emerald-600 ring-1 ring-slate-200">
                                                    <Building2 className="h-4 w-4" />
                                                </div>
                                                <div>
                                                    <p className="text-sm font-bold text-slate-900">{property.name}</p>
                                                    <p className="text-xs text-slate-500">{property.city}</p>
                                                </div>
                                            </div>
                                            <button type="button" onClick={() => openAddBank(property.id)} className="hk-btn hk-btn-secondary hk-btn-sm">
                                                <Plus className="h-3.5 w-3.5" /> Rekening
                                            </button>
                                        </div>

                                        {property.bank_accounts.length === 0 ? (
                                            <p className="mt-3 rounded-xl bg-white px-3.5 py-3 text-xs text-slate-500 ring-1 ring-slate-200">
                                                Belum ada rekening untuk properti ini.
                                            </p>
                                        ) : (
                                            <ul className="mt-3 space-y-2">
                                                {property.bank_accounts.map((account) => (
                                                    <li key={account.id} className="flex items-start justify-between gap-2 rounded-xl bg-white px-3.5 py-2.5 ring-1 ring-slate-200">
                                                        <div className="min-w-0">
                                                            <p className="flex flex-wrap items-center gap-1.5 text-sm font-semibold text-slate-900">
                                                                {account.bank_name}
                                                                <Badge color={account.is_active ? 'emerald' : 'slate'}>{account.is_active ? 'Aktif' : 'Nonaktif'}</Badge>
                                                            </p>
                                                            <p className="font-mono text-xs text-slate-700">{account.account_number}</p>
                                                            <p className="text-xs text-slate-500">a.n. {account.account_holder}</p>
                                                        </div>
                                                        <div className="flex shrink-0 gap-0.5">
                                                            <button
                                                                type="button"
                                                                onClick={() => openEditBank(account)}
                                                                className="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-emerald-700"
                                                                title="Edit rekening"
                                                            >
                                                                <Pencil className="h-3.5 w-3.5" />
                                                            </button>
                                                            <button
                                                                type="button"
                                                                onClick={() => removeBank(account)}
                                                                className="rounded-lg p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600"
                                                                title="Hapus rekening"
                                                            >
                                                                <Trash2 className="h-3.5 w-3.5" />
                                                            </button>
                                                        </div>
                                                    </li>
                                                ))}
                                            </ul>
                                        )}
                                    </div>
                                ))}
                            </div>
                        )}
                    </SectionCard>

                    <div className="mt-4 flex items-start gap-2.5 rounded-2xl border border-teal-200 bg-teal-50 px-4 py-3 text-xs leading-5 text-teal-800">
                        <Landmark className="mt-0.5 h-4 w-4 shrink-0" />
                        <span>
                            Pengaturan QRIS statis per properti dikelola di menu <strong>QRIS</strong>. Rekening, QRIS, staf, dan log audit hanya dapat diubah
                            oleh owner.
                        </span>
                    </div>
                </div>
            </div>

            {bankModalOpen ? (
                <BankFormModal
                    key={editingBank?.id ?? 'new'}
                    open={bankModalOpen}
                    onClose={() => setBankModalOpen(false)}
                    account={editingBank}
                    properties={properties}
                    defaultPropertyId={bankPropertyId}
                />
            ) : null}
        </>
    );
}
