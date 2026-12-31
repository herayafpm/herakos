import { Head, Link, router } from '@inertiajs/react';
import { ExternalLink, Eye, FileText, Pencil, Plus, Trash2 } from 'lucide-react';
import { Badge, EmptyState, PageHeader, SectionCard, formatDateTime } from '../../../Components/ui';

interface ArticleRow {
    id: number;
    title: string;
    slug: string;
    category: string | null;
    is_published: boolean;
    published_at: string | null;
    published_label: string | null;
    views: number;
    author: string | null;
    public_url: string | null;
    cover_url: string | null;
}

export default function PlatformArticlesIndex({ articles }: { articles: ArticleRow[] }) {
    const remove = (article: ArticleRow) => {
        if (confirm(`Hapus artikel "${article.title}"? Artikel yang sudah terbit tidak akan dapat diakses lagi.`)) {
            router.delete(`/platform/artikel/${article.id}`, { preserveScroll: true });
        }
    };

    return (
        <>
            <Head title="Artikel SEO" />
            <PageHeader title="Artikel SEO" description="Kelola artikel panduan & tips yang tampil di halaman publik /artikel dan masuk ke sitemap.">
                <Link href="/platform/artikel/baru" className="hk-btn hk-btn-primary">
                    <Plus className="h-4 w-4" /> Tulis artikel
                </Link>
            </PageHeader>

            <SectionCard title="Daftar artikel" description={`${articles.length} artikel`} bodyClassName="p-0">
                {articles.length === 0 ? (
                    <EmptyState
                        title="Belum ada artikel"
                        description="Tulis artikel pertama untuk menarik pengunjung dari mesin pencari."
                        action={
                            <Link href="/platform/artikel/baru" className="hk-btn hk-btn-primary hk-btn-sm">
                                <Plus className="h-3.5 w-3.5" /> Tulis artikel
                            </Link>
                        }
                    />
                ) : (
                    <ul className="divide-y divide-slate-100">
                        {articles.map((article) => (
                            <li key={article.id} className="px-4 py-4 sm:px-5">
                                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                    <div className="flex min-w-0 flex-1 items-start gap-3">
                                        {article.cover_url ? (
                                            <img src={article.cover_url} alt="" className="hidden h-16 w-24 shrink-0 rounded-xl object-cover sm:block" />
                                        ) : (
                                            <div className="hidden h-16 w-24 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-400 sm:flex">
                                                <FileText className="h-5 w-5" />
                                            </div>
                                        )}
                                        <div className="min-w-0">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <p className="text-sm font-bold text-slate-900">{article.title}</p>
                                                <Badge color={article.is_published ? 'emerald' : 'slate'}>{article.is_published ? 'Terbit' : 'Draf'}</Badge>
                                                {article.category ? <Badge color="sky">{article.category}</Badge> : null}
                                            </div>
                                            <p className="mt-1 font-mono text-[11px] text-slate-400">/artikel/{article.slug}</p>
                                            <p className="mt-1 text-xs text-slate-500">
                                                {article.published_at ? `Terbit ${formatDateTime(article.published_at)}` : 'Belum dijadwalkan'}
                                                {article.author ? ` · ${article.author}` : ''} · {article.views} tampilan
                                            </p>
                                        </div>
                                    </div>
                                    <div className="flex shrink-0 flex-wrap items-center gap-2">
                                        {article.public_url ? (
                                            <a href={article.public_url} target="_blank" rel="noreferrer" className="hk-btn hk-btn-secondary hk-btn-sm">
                                                <ExternalLink className="h-3.5 w-3.5" /> Lihat
                                            </a>
                                        ) : null}
                                        <Link href={`/platform/artikel/${article.id}/edit`} className="hk-btn hk-btn-secondary hk-btn-sm">
                                            <Pencil className="h-3.5 w-3.5" /> Edit
                                        </Link>
                                        <button type="button" onClick={() => remove(article)} className="hk-btn hk-btn-secondary hk-btn-sm text-rose-600">
                                            <Trash2 className="h-3.5 w-3.5" /> Hapus
                                        </button>
                                    </div>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </SectionCard>

            <p className="mt-4 flex items-center gap-1.5 text-xs text-slate-500">
                <Eye className="h-3.5 w-3.5" /> Artikel berstatus Terbit dengan tanggal terbit ≤ sekarang otomatis muncul di /artikel, sitemap.xml, dan rekomendasi artikel terkait.
            </p>
        </>
    );
}
