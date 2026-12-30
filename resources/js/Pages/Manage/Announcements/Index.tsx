import { Head, router, useForm } from '@inertiajs/react';
import { Megaphone, Send, Trash2 } from 'lucide-react';
import { EmptyState, Field, PageHeader, SectionCard, formatDateTime } from '../../../Components/ui';

interface AnnouncementRow {
    id: number;
    title: string;
    body: string;
    property_id: number | null;
    property: string | null;
    author: string | null;
    published_at: string | null;
    published_label: string | null;
}

interface Option {
    id: number;
    name: string;
}

interface Props {
    announcements: AnnouncementRow[];
    properties: Option[];
}

export default function AnnouncementIndex({ announcements, properties }: Props) {
    const form = useForm({
        property_id: properties[0] ? String(properties[0].id) : '',
        title: '',
        body: '',
    });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.post('/manage/pengumuman', {
            preserveScroll: true,
            onSuccess: () => form.reset('title', 'body'),
        });
    };

    const remove = (announcement: AnnouncementRow) => {
        if (confirm(`Hapus pengumuman "${announcement.title}"? Penghuni tidak akan lagi melihat pengumuman ini di portal.`)) {
            router.delete(`/manage/pengumuman/${announcement.id}`, { preserveScroll: true });
        }
    };

    return (
        <>
            <Head title="Pengumuman" />
            <PageHeader
                title="Pengumuman"
                description="Kirim informasi penting kepada seluruh penghuni aktif pada sebuah properti."
            />

            <div className="grid gap-6 lg:grid-cols-12">
                <div className="min-w-0 space-y-6 lg:col-span-5">
                    <SectionCard title="Buat pengumuman" description="Pengumuman langsung tampil di portal penghuni dan dikirim sebagai notifikasi.">
                        {properties.length === 0 ? (
                            <p className="text-sm text-slate-500">Anda belum memiliki properti yang dapat diumumkan.</p>
                        ) : (
                            <form onSubmit={submit} className="space-y-4">
                                <Field label="Properti" error={form.errors.property_id}>
                                    <select
                                        value={form.data.property_id}
                                        onChange={(event) => form.setData('property_id', event.target.value)}
                                        className="hk-input"
                                    >
                                        {properties.map((property) => (
                                            <option key={property.id} value={property.id}>
                                                {property.name}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                                <Field label="Judul" error={form.errors.title}>
                                    <input
                                        value={form.data.title}
                                        onChange={(event) => form.setData('title', event.target.value)}
                                        className="hk-input"
                                        placeholder="Contoh: Pemeliharaan air PAM hari Sabtu"
                                        maxLength={150}
                                        required
                                    />
                                </Field>
                                <Field label="Isi pengumuman" error={form.errors.body} hint="Maksimal 2.000 karakter.">
                                    <textarea
                                        rows={6}
                                        value={form.data.body}
                                        onChange={(event) => form.setData('body', event.target.value)}
                                        className="hk-input"
                                        placeholder="Tuliskan informasi lengkap, waktu, dan dampaknya bagi penghuni."
                                        maxLength={2000}
                                        required
                                    />
                                </Field>
                                <p className="text-xs text-slate-500">
                                    Notifikasi dikirim ke penghuni yang memiliki kontrak aktif pada properti ini (email, in-app, dan Web Push
                                    sesuai preferensi mereka).
                                </p>
                                <button type="submit" disabled={form.processing} className="hk-btn hk-btn-primary w-full">
                                    <Send className="h-4 w-4" /> {form.processing ? 'Mengirim...' : 'Kirim pengumuman'}
                                </button>
                            </form>
                        )}
                    </SectionCard>
                </div>

                <div className="min-w-0 lg:col-span-7">
                    <SectionCard title="Riwayat pengumuman" description="Pengumuman yang pernah dikirim." bodyClassName="p-0">
                        {announcements.length === 0 ? (
                            <EmptyState
                                title="Belum ada pengumuman"
                                description="Pengumuman yang Anda kirim akan tercatat di sini."
                            />
                        ) : (
                            <ul className="divide-y divide-slate-100">
                                {announcements.map((announcement) => (
                                    <li key={announcement.id} className="px-4 py-4 sm:px-5">
                                        <div className="flex items-start justify-between gap-3">
                                            <div className="min-w-0">
                                                <p className="flex items-center gap-1.5 text-sm font-bold text-slate-900">
                                                    <Megaphone className="h-4 w-4 shrink-0 text-emerald-600" />
                                                    {announcement.title}
                                                </p>
                                                <p className="mt-1 text-xs text-slate-500">
                                                    {announcement.property ?? '-'}
                                                    {announcement.author ? ` · oleh ${announcement.author}` : ''}
                                                    {announcement.published_at ? ` · ${formatDateTime(announcement.published_at)}` : ''}
                                                </p>
                                            </div>
                                            <button
                                                type="button"
                                                onClick={() => remove(announcement)}
                                                className="rounded-lg p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600"
                                                title="Hapus pengumuman"
                                            >
                                                <Trash2 className="h-4 w-4" />
                                            </button>
                                        </div>
                                        <p className="mt-2 text-sm leading-6 whitespace-pre-line text-slate-700">{announcement.body}</p>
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
