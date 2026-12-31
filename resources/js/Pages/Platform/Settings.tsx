import { Head, useForm } from '@inertiajs/react';
import { Save } from 'lucide-react';
import { Field, PageHeader, SectionCard } from '../../Components/ui';

interface Settings {
    site_name: string;
    site_tagline: string;
    site_description: string;
    owner_whatsapp: string;
    site_address: string;
    footer_note: string;
}

export default function PlatformSettings({ settings }: { settings: Settings }) {
    const form = useForm({ ...settings });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.put('/platform/pengaturan', { preserveScroll: true });
    };

    return (
        <>
            <Head title="Pengaturan Situs Platform" />
            <PageHeader
                title="Pengaturan Situs Platform"
                description="Identitas situs publik, kontak WhatsApp utama, dan footer yang tampil di seluruh halaman publik serta email."
            />
            <form onSubmit={submit} className="max-w-3xl">
                <SectionCard title="Identitas situs">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Nama situs / brand" error={form.errors.site_name}>
                            <input value={form.data.site_name} onChange={(event) => form.setData('site_name', event.target.value)} className="hk-input" required />
                        </Field>
                        <Field label="Tagline" error={form.errors.site_tagline}>
                            <input value={form.data.site_tagline} onChange={(event) => form.setData('site_tagline', event.target.value)} className="hk-input" />
                        </Field>
                        <Field label="Deskripsi situs" error={form.errors.site_description} className="sm:col-span-2">
                            <textarea rows={3} value={form.data.site_description} onChange={(event) => form.setData('site_description', event.target.value)} className="hk-input" />
                        </Field>
                        <Field label="Nomor WhatsApp utama" error={form.errors.owner_whatsapp} hint="Dipakai untuk tombol Hubungi Kami dan konfirmasi langganan.">
                            <input value={form.data.owner_whatsapp} onChange={(event) => form.setData('owner_whatsapp', event.target.value)} className="hk-input" placeholder="62812xxxxxxxx" />
                        </Field>
                        <Field label="Alamat" error={form.errors.site_address}>
                            <input value={form.data.site_address} onChange={(event) => form.setData('site_address', event.target.value)} className="hk-input" />
                        </Field>
                        <Field label="Catatan footer" error={form.errors.footer_note} className="sm:col-span-2">
                            <input value={form.data.footer_note} onChange={(event) => form.setData('footer_note', event.target.value)} className="hk-input" />
                        </Field>
                    </div>
                    <div className="mt-5">
                        <button type="submit" disabled={form.processing} className="hk-btn hk-btn-primary">
                            <Save className="h-4 w-4" /> {form.processing ? 'Menyimpan...' : 'Simpan pengaturan'}
                        </button>
                    </div>
                </SectionCard>
            </form>
        </>
    );
}
