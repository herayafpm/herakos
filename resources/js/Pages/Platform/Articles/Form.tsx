import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Save } from 'lucide-react';
import { Field, PageHeader, SectionCard } from '../../../Components/ui';

interface ArticleFormData {
    id: number;
    title: string;
    slug: string;
    category: string | null;
    excerpt: string | null;
    body: string;
    meta_title: string | null;
    meta_description: string | null;
    is_published: boolean;
    published_at: string | null;
    cover_url: string | null;
    public_url: string | null;
}

export default function PlatformArticleForm({ article }: { article: ArticleFormData | null }) {
    const isEdit = Boolean(article);
    const form = useForm({
        title: article?.title ?? '',
        slug: article?.slug ?? '',
        category: article?.category ?? '',
        excerpt: article?.excerpt ?? '',
        body: article?.body ?? '',
        meta_title: article?.meta_title ?? '',
        meta_description: article?.meta_description ?? '',
        is_published: article?.is_published ?? false,
        published_at: article?.published_at ?? '',
        cover: null as File | null,
    });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.transform((data) => ({ ...data, cover: data.cover ?? undefined, published_at: data.published_at || undefined }));
        if (isEdit && article) {
            form.post(`/platform/artikel/${article.id}`, { forceFormData: true, preserveScroll: true });
        } else {
            form.post('/platform/artikel', { forceFormData: true });
        }
    };

    return (
        <>
            <Head title={isEdit ? `Edit ${article?.title}` : 'Tulis Artikel'} />
            <PageHeader
                title={isEdit ? `Edit Artikel: ${article?.title}` : 'Tulis Artikel SEO'}
                description="Artikel mendukung format Markdown (## judul bagian, **tebal**, - daftar, [tautan](https://...))."
            >
                <Link href="/platform/artikel" className="hk-btn hk-btn-secondary">
                    <ArrowLeft className="h-4 w-4" /> Kembali
                </Link>
                {article?.public_url ? (
                    <a href={article.public_url} target="_blank" rel="noreferrer" className="hk-btn hk-btn-secondary">
                        Lihat halaman publik
                    </a>
                ) : null}
            </PageHeader>

            <form onSubmit={submit} className="grid gap-6 lg:grid-cols-12">
                <div className="min-w-0 space-y-6 lg:col-span-8">
                    <SectionCard title="Konten artikel">
                        <div className="space-y-4">
                            <Field label="Judul artikel" error={form.errors.title}>
                                <input value={form.data.title} onChange={(event) => form.setData('title', event.target.value)} className="hk-input" placeholder="Contoh: Cara Menghitung Harga Sewa Kos yang Wajar" required />
                            </Field>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <Field label="Slug URL" error={form.errors.slug} hint="Kosongkan untuk dibuat otomatis dari judul. Huruf kecil, angka, tanda hubung.">
                                    <input value={form.data.slug} onChange={(event) => form.setData('slug', event.target.value)} className="hk-input font-mono text-xs" placeholder="harga-sewa-kos" />
                                </Field>
                                <Field label="Kategori" error={form.errors.category} hint="Contoh: Tips Kos, Panduan Pemilik, Keuangan.">
                                    <input value={form.data.category} onChange={(event) => form.setData('category', event.target.value)} className="hk-input" placeholder="Tips Kos" />
                                </Field>
                            </div>
                            <Field label="Ringkasan (excerpt)" error={form.errors.excerpt} hint="Tampil di kartu artikel dan daftar pencarian. Maks. 500 karakter.">
                                <textarea rows={2} value={form.data.excerpt} onChange={(event) => form.setData('excerpt', event.target.value)} className="hk-input" />
                            </Field>
                            <Field label="Isi artikel (Markdown)" error={form.errors.body} hint="Gunakan baris kosong antar paragraf; ## untuk sub-judul; - untuk daftar.">
                                <textarea rows={22} value={form.data.body} onChange={(event) => form.setData('body', event.target.value)} className="hk-input font-mono text-xs leading-6" required />
                            </Field>
                        </div>
                    </SectionCard>

                    <SectionCard title="SEO & berbagi tautan" description="Kosongkan untuk memakai judul/ringkasan otomatis.">
                        <div className="space-y-4">
                            <Field label="Meta title" error={form.errors.meta_title} hint="Idealnya 50–60 karakter. Nama situs ditambahkan otomatis di belakang.">
                                <input value={form.data.meta_title} onChange={(event) => form.setData('meta_title', event.target.value)} className="hk-input" maxLength={180} />
                            </Field>
                            <Field label="Meta description" error={form.errors.meta_description} hint="Idealnya 120–160 karakter; dipakai untuk cuplikan di Google.">
                                <textarea rows={2} value={form.data.meta_description} onChange={(event) => form.setData('meta_description', event.target.value)} className="hk-input" maxLength={300} />
                            </Field>
                        </div>
                    </SectionCard>
                </div>

                <div className="min-w-0 space-y-6 lg:col-span-4">
                    <SectionCard title="Publikasi">
                        <div className="space-y-4">
                            <label className="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3.5">
                                <input type="checkbox" checked={form.data.is_published} onChange={(event) => form.setData('is_published', event.target.checked)} className="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-600" />
                                <span>
                                    <span className="block text-sm font-semibold text-slate-800">Terbitkan artikel</span>
                                    <span className="mt-0.5 block text-xs text-slate-500">Hanya artikel terbit dengan tanggal ≤ sekarang yang tampil di website publik.</span>
                                </span>
                            </label>
                            <Field label="Tanggal & jam terbit" error={form.errors.published_at} hint="Kosongkan untuk otomatis saat diterbitkan.">
                                <input type="datetime-local" value={form.data.published_at} onChange={(event) => form.setData('published_at', event.target.value)} className="hk-input" />
                            </Field>
                        </div>
                    </SectionCard>

                    <SectionCard title="Gambar sampul">
                        <Field label="Sampul (JPG/PNG/WEBP maks. 4 MB)" error={form.errors.cover} hint="Rasio disarankan 16:9 (mis. 1200×675).">
                            {article?.cover_url ? <img src={article.cover_url} alt="Sampul saat ini" className="mb-2 aspect-video w-full rounded-xl object-cover" /> : null}
                            <input type="file" accept=".jpg,.jpeg,.png,.webp" onChange={(event) => form.setData('cover', event.target.files?.[0] ?? null)} className="hk-input p-2 text-xs" />
                        </Field>
                    </SectionCard>

                    <button type="submit" disabled={form.processing} className="hk-btn hk-btn-primary w-full">
                        <Save className="h-4 w-4" /> {form.processing ? 'Menyimpan...' : isEdit ? 'Simpan perubahan' : 'Simpan artikel'}
                    </button>
                </div>
            </form>
        </>
    );
}
