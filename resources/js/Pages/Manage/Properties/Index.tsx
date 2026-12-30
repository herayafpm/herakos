import { Head, Link, router } from '@inertiajs/react';
import { Building2, ExternalLink, Pencil, Plus, Trash2 } from 'lucide-react';
import { Badge, EmptyState, PageHeader } from '../../../Components/ui';

export default function PropertiesIndex({
    properties,
    canCreate,
    canDelete,
}: {
    properties: any[];
    canCreate: boolean;
    canDelete: boolean;
}) {
    const remove = (property: any) => {
        if (confirm(`Hapus properti "${property.name}"? Tindakan ini tidak dapat dibatalkan.`)) {
            router.delete(`/manage/properti/${property.id}`, { preserveScroll: true });
        }
    };

    return (
        <>
            <Head title="Properti" />
            <PageHeader title="Properti" description="Kelola data kos dan kontrakan yang Anda kelola.">
                {canCreate ? (
                    <Link href="/manage/properti/baru" className="hk-btn hk-btn-primary">
                        <Plus className="h-4 w-4" /> Tambah properti
                    </Link>
                ) : null}
            </PageHeader>

            {properties.length === 0 ? (
                <div className="hk-card">
                    <EmptyState
                        title="Belum ada properti"
                        description={canCreate ? 'Mulai dengan menambahkan properti pertama Anda, lalu tambahkan unit kamar atau kontrakan.' : 'Anda belum ditugaskan untuk mengelola properti apa pun.'}
                        action={
                            canCreate ? (
                                <Link href="/manage/properti/baru" className="hk-btn hk-btn-primary">
                                    <Plus className="h-4 w-4" /> Tambah properti
                                </Link>
                            ) : undefined
                        }
                    />
                </div>
            ) : (
                <div className="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                    {properties.map((property) => (
                        <article key={property.id} className="hk-card flex flex-col overflow-hidden">
                            <div className="relative aspect-[16/9] bg-gradient-to-br from-emerald-100 via-teal-50 to-emerald-50">
                                {property.cover_url ? (
                                    <img src={property.cover_url} alt={property.name} className="h-full w-full object-cover" />
                                ) : (
                                    <div className="flex h-full w-full items-center justify-center text-emerald-700/50">
                                        <Building2 className="h-12 w-12" />
                                    </div>
                                )}
                                <div className="absolute top-3 left-3 flex flex-wrap gap-1.5">
                                    <Badge color={property.is_published ? 'emerald' : 'slate'}>{property.is_published ? 'Tayang' : 'Draf'}</Badge>
                                    {property.booking_enabled ? <Badge color="sky">Booking online</Badge> : <Badge color="slate">Booking nonaktif</Badge>}
                                </div>
                            </div>
                            <div className="flex flex-1 flex-col p-5">
                                <div className="flex items-start justify-between gap-2">
                                    <div className="min-w-0">
                                        <h3 className="truncate text-base font-bold text-slate-900">{property.name}</h3>
                                        <p className="mt-0.5 text-sm text-slate-500">
                                            {property.type_label} · {property.city}
                                        </p>
                                    </div>
                                </div>
                                <p className="mt-2 line-clamp-2 text-xs leading-5 text-slate-500">{property.address}</p>
                                <div className="mt-4 grid grid-cols-2 gap-2">
                                    <div className="rounded-xl bg-slate-50 px-3 py-2">
                                        <p className="text-[10px] font-semibold tracking-wide text-slate-400 uppercase">Unit</p>
                                        <p className="text-sm font-bold text-slate-900">{property.units_count}</p>
                                    </div>
                                    <div className="rounded-xl bg-slate-50 px-3 py-2">
                                        <p className="text-[10px] font-semibold tracking-wide text-slate-400 uppercase">Terisi</p>
                                        <p className="text-sm font-bold text-slate-900">{property.occupied_units}</p>
                                    </div>
                                </div>
                                <div className="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4">
                                    {property.can_edit ? (
                                        <Link href={`/manage/properti/${property.id}/edit`} className="hk-btn hk-btn-secondary hk-btn-sm">
                                            <Pencil className="h-3.5 w-3.5" /> Edit
                                        </Link>
                                    ) : null}
                                    {property.is_published ? (
                                        <a href={`/properti/${property.slug}`} target="_blank" rel="noreferrer" className="hk-btn hk-btn-ghost hk-btn-sm">
                                            <ExternalLink className="h-3.5 w-3.5" /> Lihat
                                        </a>
                                    ) : null}
                                    {canDelete ? (
                                        <button type="button" onClick={() => remove(property)} className="hk-btn hk-btn-ghost hk-btn-sm ml-auto text-rose-600 hover:bg-rose-50">
                                            <Trash2 className="h-3.5 w-3.5" />
                                        </button>
                                    ) : null}
                                </div>
                            </div>
                        </article>
                    ))}
                </div>
            )}
        </>
    );
}
