import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, ImagePlus, Save, Trash2 } from 'lucide-react';
import { Field, PageHeader, SectionCard } from '../../../Components/ui';

interface Facility {
    id: number;
    name: string;
}

export default function PropertyForm({ property, facilities }: { property: any | null; facilities: Facility[] }) {
    const isEdit = Boolean(property);

    const form = useForm({
        name: property?.name ?? '',
        type: property?.type ?? 'kos',
        description: property?.description ?? '',
        address: property?.address ?? '',
        city: property?.city ?? '',
        province: property?.province ?? '',
        postal_code: property?.postal_code ?? '',
        latitude: property?.latitude ?? '',
        longitude: property?.longitude ?? '',
        whatsapp: property?.whatsapp ?? '',
        is_published: property?.is_published ?? false,
        booking_enabled: property?.booking_enabled ?? true,
        booking_hold_minutes: property?.booking_hold_minutes ?? 60,
        dp_type: property?.dp_type ?? 'percent',
        dp_value: property?.dp_value ?? 20,
        late_fee_type: property?.late_fee_type ?? 'none',
        late_fee_value: property?.late_fee_value ?? 0,
        late_fee_grace_days: property?.late_fee_grace_days ?? 0,
        sort_order: property?.sort_order ?? 0,
        facilities: (property?.facilities ?? []) as number[],
        cover: null as File | null,
        photos: [] as File[],
        _method: isEdit ? 'put' : 'post',
    });

    const toggleFacility = (id: number) => {
        const current = form.data.facilities;
        form.setData('facilities', current.includes(id) ? current.filter((item) => item !== id) : [...current, id]);
    };

    const submit = (event: React.FormEvent) => {
        event.preventDefault();

        form.transform((data) => ({
            ...data,
            cover: data.cover ?? undefined,
            photos: data.photos.length > 0 ? data.photos : undefined,
        }));

        if (isEdit) {
            form.post(`/manage/properti/${property.id}`, { forceFormData: true, preserveScroll: true });
        } else {
            form.post('/manage/properti', { forceFormData: true });
        }
    };

    const removePhoto = (photoId: number) => {
        if (confirm('Hapus foto ini?')) {
            router.delete(`/manage/properti/${property.id}/foto/${photoId}`, { preserveScroll: true });
        }
    };

    return (
        <>
            <Head title={isEdit ? `Edit ${property.name}` : 'Tambah Properti'} />
            <PageHeader
                title={isEdit ? `Edit Properti: ${property.name}` : 'Tambah Properti'}
                description="Lengkapi informasi properti, pengaturan publikasi, booking online, dan DP."
            >
                <Link href="/manage/properti" className="hk-btn hk-btn-secondary">
                    <ArrowLeft className="h-4 w-4" /> Kembali
                </Link>
                {property?.public_url ? (
                    <a href={property.public_url} target="_blank" rel="noreferrer" className="hk-btn hk-btn-secondary">
                        Lihat halaman publik
                    </a>
                ) : null}
            </PageHeader>

            <form onSubmit={submit} className="space-y-6">
                <div className="grid gap-6 lg:grid-cols-12">
                    <div className="space-y-6 lg:col-span-8">
                        <SectionCard title="Informasi dasar">
                            <div className="grid gap-4 sm:grid-cols-2">
                                <Field label="Nama properti" error={form.errors.name} className="sm:col-span-2">
                                    <input value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} className="hk-input" placeholder="Contoh: Kos Melati Putri" required />
                                </Field>
                                <Field label="Jenis properti" error={form.errors.type}>
                                    <select value={form.data.type} onChange={(e) => form.setData('type', e.target.value)} className="hk-input">
                                        <option value="kos">Kos</option>
                                        <option value="kontrakan">Kontrakan</option>
                                        <option value="campuran">Kos &amp; Kontrakan (campuran)</option>
                                    </select>
                                </Field>
                                <Field label="Nomor WhatsApp properti" error={form.errors.whatsapp} hint="Kosongkan untuk memakai nomor WhatsApp utama di Pengaturan.">
                                    <input value={form.data.whatsapp} onChange={(e) => form.setData('whatsapp', e.target.value)} className="hk-input" placeholder="08xxxxxxxxxx" />
                                </Field>
                                <Field label="Deskripsi" error={form.errors.description} className="sm:col-span-2">
                                    <textarea rows={5} value={form.data.description} onChange={(e) => form.setData('description', e.target.value)} className="hk-input" placeholder="Ceritakan keunggulan properti, suasana lingkungan, aturan sewa, dll." />
                                </Field>
                            </div>
                        </SectionCard>

                        <SectionCard title="Lokasi">
                            <div className="grid gap-4 sm:grid-cols-2">
                                <Field label="Alamat lengkap" error={form.errors.address} className="sm:col-span-2">
                                    <input value={form.data.address} onChange={(e) => form.setData('address', e.target.value)} className="hk-input" required />
                                </Field>
                                <Field label="Kota/Kabupaten" error={form.errors.city}>
                                    <input value={form.data.city} onChange={(e) => form.setData('city', e.target.value)} className="hk-input" required />
                                </Field>
                                <Field label="Provinsi" error={form.errors.province}>
                                    <input value={form.data.province} onChange={(e) => form.setData('province', e.target.value)} className="hk-input" />
                                </Field>
                                <Field label="Kode pos" error={form.errors.postal_code}>
                                    <input value={form.data.postal_code} onChange={(e) => form.setData('postal_code', e.target.value)} className="hk-input" />
                                </Field>
                                <div className="grid grid-cols-2 gap-3">
                                    <Field label="Latitude" error={form.errors.latitude}>
                                        <input value={form.data.latitude} onChange={(e) => form.setData('latitude', e.target.value)} className="hk-input" placeholder="-6.xxxx" />
                                    </Field>
                                    <Field label="Longitude" error={form.errors.longitude}>
                                        <input value={form.data.longitude} onChange={(e) => form.setData('longitude', e.target.value)} className="hk-input" placeholder="106.xxxx" />
                                    </Field>
                                </div>
                            </div>
                            <p className="mt-2 text-xs text-slate-500">Koordinat opsional, dipakai untuk tautan "Lihat peta" di halaman publik (Google Maps).</p>
                        </SectionCard>

                        <SectionCard title="Fasilitas properti">
                            {facilities.length === 0 ? (
                                <p className="text-sm text-slate-500">Belum ada data fasilitas.</p>
                            ) : (
                                <div className="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                                    {facilities.map((facility) => (
                                        <label
                                            key={facility.id}
                                            className={`flex cursor-pointer items-center gap-2.5 rounded-xl border px-3.5 py-2.5 text-sm font-medium transition ${
                                                form.data.facilities.includes(facility.id)
                                                    ? 'border-emerald-500 bg-emerald-50 text-emerald-800'
                                                    : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                                            }`}
                                        >
                                            <input type="checkbox" checked={form.data.facilities.includes(facility.id)} onChange={() => toggleFacility(facility.id)} className="h-4 w-4 rounded border-slate-300 text-emerald-600" />
                                            {facility.name}
                                        </label>
                                    ))}
                                </div>
                            )}
                        </SectionCard>
                    </div>

                    <div className="space-y-6 lg:col-span-4">
                        <SectionCard title="Publikasi & booking">
                            <div className="space-y-3">
                                <label className="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3.5">
                                    <input type="checkbox" checked={form.data.is_published} onChange={(e) => form.setData('is_published', e.target.checked)} className="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-600" />
                                    <span>
                                        <span className="block text-sm font-semibold text-slate-800">Tayangkan di website publik</span>
                                        <span className="mt-0.5 block text-xs text-slate-500">Properti dapat ditemukan dan dilihat pengunjung.</span>
                                    </span>
                                </label>
                                <label className="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3.5">
                                    <input type="checkbox" checked={form.data.booking_enabled} onChange={(e) => form.setData('booking_enabled', e.target.checked)} className="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-600" />
                                    <span>
                                        <span className="block text-sm font-semibold text-slate-800">Aktifkan booking online</span>
                                        <span className="mt-0.5 block text-xs text-slate-500">Pengunjung dapat menahan slot dan membayar DP.</span>
                                    </span>
                                </label>
                                <Field label="Batas waktu pembayaran DP (menit)" error={form.errors.booking_hold_minutes} hint="5 – 10080 menit. Slot ditahan selama waktu ini.">
                                    <input type="number" min={5} max={10080} value={form.data.booking_hold_minutes} onChange={(e) => form.setData('booking_hold_minutes', e.target.value as any)} className="hk-input" required />
                                </Field>
                            </div>
                        </SectionCard>

                        <SectionCard title="Pengaturan DP">
                            <div className="space-y-4">
                                <Field label="Tipe DP" error={form.errors.dp_type}>
                                    <select value={form.data.dp_type} onChange={(e) => form.setData('dp_type', e.target.value)} className="hk-input">
                                        <option value="percent">Persentase dari sewa periode pertama</option>
                                        <option value="fixed">Nominal tetap (rupiah)</option>
                                    </select>
                                </Field>
                                <Field
                                    label={form.data.dp_type === 'percent' ? 'Persentase DP (%)' : 'Nominal DP (Rp)'}
                                    error={form.errors.dp_value}
                                    hint={form.data.dp_type === 'percent' ? 'Maksimal 100% dari harga sewa periode pertama.' : 'Otomatis dibatasi maksimal sebesar sewa periode pertama.'}
                                >
                                    <input type="number" step="0.01" min={1} value={form.data.dp_value} onChange={(e) => form.setData('dp_value', e.target.value as any)} className="hk-input" required />
                                </Field>
                                <Field label="Urutan tampil" error={form.errors.sort_order} hint="Angka kecil tampil lebih dulu.">
                                    <input type="number" min={0} value={form.data.sort_order} onChange={(e) => form.setData('sort_order', e.target.value as any)} className="hk-input" />
                                </Field>
                            </div>
                        </SectionCard>

                        <SectionCard title="Denda keterlambatan" description="Dikenakan otomatis oleh scheduler harian pada tagihan yang melewati jatuh tempo dan masa tenggang.">
                            <div className="space-y-4">
                                <Field label="Jenis denda" error={form.errors.late_fee_type}>
                                    <select value={form.data.late_fee_type} onChange={(e) => form.setData('late_fee_type', e.target.value)} className="hk-input">
                                        <option value="none">Tanpa denda</option>
                                        <option value="fixed">Nominal tetap (rupiah)</option>
                                        <option value="percent">Persentase dari nilai sewa</option>
                                    </select>
                                </Field>
                                {form.data.late_fee_type !== 'none' ? (
                                    <>
                                        <Field
                                            label={form.data.late_fee_type === 'percent' ? 'Denda (%)' : 'Denda (Rp)'}
                                            error={form.errors.late_fee_value}
                                            hint={form.data.late_fee_type === 'percent' ? 'Dihitung dari nilai tagihan sewa, maksimal 100%.' : 'Nominal tetap per tagihan terlambat.'}
                                        >
                                            <input
                                                type="number"
                                                step="0.01"
                                                min={0.01}
                                                max={form.data.late_fee_type === 'percent' ? 100 : 999999999}
                                                value={form.data.late_fee_value}
                                                onChange={(e) => form.setData('late_fee_value', e.target.value as any)}
                                                className="hk-input"
                                                required
                                            />
                                        </Field>
                                        <Field
                                            label="Masa tenggang (hari)"
                                            error={form.errors.late_fee_grace_days}
                                            hint="Jumlah hari setelah jatuh tempo sebelum denda dikenakan. Isi 0 untuk langsung dikenakan sehari setelah jatuh tempo."
                                        >
                                            <input
                                                type="number"
                                                min={0}
                                                max={90}
                                                value={form.data.late_fee_grace_days}
                                                onChange={(e) => form.setData('late_fee_grace_days', e.target.value as any)}
                                                className="hk-input"
                                            />
                                        </Field>
                                        <p className="rounded-xl bg-amber-50 p-3 text-xs leading-5 text-amber-800">
                                            Denda hanya dikenakan sekali per tagihan selama tagihan belum lunas/dibatalkan. Penghuni menerima notifikasi saat denda diterapkan.
                                        </p>
                                    </>
                                ) : null}
                            </div>
                        </SectionCard>

                        <SectionCard title="Foto properti">
                            <div className="space-y-4">
                                <Field label="Sampul (cover)" error={form.errors.cover}>
                                    {property?.cover_url ? (
                                        <img src={property.cover_url} alt="Sampul saat ini" className="mb-2 aspect-[16/9] w-full rounded-xl object-cover" />
                                    ) : null}
                                    <input type="file" accept=".jpg,.jpeg,.png,.webp" onChange={(e) => form.setData('cover', e.target.files?.[0] ?? null)} className="hk-input p-2 text-xs" />
                                </Field>
                                <Field label="Foto tambahan (maks. 8)" error={form.errors.photos}>
                                    <input type="file" multiple accept=".jpg,.jpeg,.png,.webp" onChange={(e) => form.setData('photos', Array.from(e.target.files ?? []))} className="hk-input p-2 text-xs" />
                                </Field>
                                {property?.photos?.length > 0 ? (
                                    <div className="grid grid-cols-3 gap-2">
                                        {property.photos.map((photo: any) => (
                                            <div key={photo.id} className="group relative aspect-square overflow-hidden rounded-lg bg-slate-100">
                                                <img src={photo.url} alt="" className="h-full w-full object-cover" />
                                                <button type="button" onClick={() => removePhoto(photo.id)} className="absolute top-1 right-1 rounded-md bg-white/90 p-1 text-rose-600 shadow-sm hover:bg-white" title="Hapus foto">
                                                    <Trash2 className="h-3.5 w-3.5" />
                                                </button>
                                            </div>
                                        ))}
                                    </div>
                                ) : (
                                    <p className="flex items-center gap-1.5 text-xs text-slate-400">
                                        <ImagePlus className="h-3.5 w-3.5" /> Belum ada foto tambahan.
                                    </p>
                                )}
                            </div>
                        </SectionCard>
                    </div>
                </div>

                <div className="flex flex-wrap items-center justify-end gap-2">
                    <Link href="/manage/properti" className="hk-btn hk-btn-secondary">
                        Batal
                    </Link>
                    <button type="submit" disabled={form.processing} className="hk-btn hk-btn-primary">
                        <Save className="h-4 w-4" />
                        {form.processing ? 'Menyimpan...' : isEdit ? 'Simpan perubahan' : 'Simpan & lanjut tambah unit'}
                    </button>
                </div>
            </form>
        </>
    );
}
