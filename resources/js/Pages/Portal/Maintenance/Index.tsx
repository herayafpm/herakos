import { Head, useForm } from '@inertiajs/react';
import { CheckCircle2, ExternalLink, Send, Wrench } from 'lucide-react';
import { Badge, EmptyState, Field, PageHeader, SectionCard, formatDateTime } from '../../../Components/ui';

interface TenancyOption {
    id: number;
    property: string | null;
    unit: string | null;
}

interface TicketRow {
    id: number;
    title: string;
    description: string;
    status: string;
    status_label: string;
    status_color: string;
    review_note: string | null;
    property: string | null;
    unit: string | null;
    handler: string | null;
    handled_at: string | null;
    photo_url: string | null;
    created_at: string | null;
}

interface Props {
    tenancies: TenancyOption[];
    tickets: TicketRow[];
}

export default function PortalMaintenance({ tenancies, tickets }: Props) {
    const form = useForm({
        tenancy_id: tenancies[0] ? String(tenancies[0].id) : '',
        title: '',
        description: '',
        photo: null as File | null,
    });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.transform((data) => ({ ...data, photo: data.photo ?? undefined }));
        form.post('/portal/laporan', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                form.reset('title', 'description', 'photo');
            },
        });
    };

    return (
        <>
            <Head title="Lapor Kerusakan" />
            <PageHeader
                title="Lapor Kerusakan"
                description="Sampaikan kerusakan fasilitas atau unit kepada pengelola dan pantau tindak lanjutnya."
            />

            <div className="grid gap-6 lg:grid-cols-12">
                <div className="min-w-0 space-y-6 lg:col-span-5">
                    <SectionCard title="Buat laporan baru" description="Jelaskan kerusakan sedetail mungkin agar teknisi mudah menanganinya.">
                        {tenancies.length === 0 ? (
                            <p className="text-sm leading-6 text-slate-500">
                                Anda belum memiliki kontrak aktif. Laporan kerusakan hanya dapat dibuat untuk kontrak yang masih aktif.
                            </p>
                        ) : (
                            <form onSubmit={submit} className="space-y-4">
                                {tenancies.length > 1 ? (
                                    <Field label="Unit / kontrak" error={form.errors.tenancy_id}>
                                        <select
                                            value={form.data.tenancy_id}
                                            onChange={(event) => form.setData('tenancy_id', event.target.value)}
                                            className="hk-input"
                                        >
                                            {tenancies.map((tenancy) => (
                                                <option key={tenancy.id} value={tenancy.id}>
                                                    {tenancy.property} · {tenancy.unit}
                                                </option>
                                            ))}
                                        </select>
                                    </Field>
                                ) : (
                                    <div className="rounded-xl border border-emerald-100 bg-emerald-50/70 px-4 py-3 text-sm text-emerald-900">
                                        <p className="font-semibold">{tenancies[0].property}</p>
                                        <p className="text-xs text-emerald-700">{tenancies[0].unit}</p>
                                    </div>
                                )}

                                <Field label="Judul laporan" error={form.errors.title}>
                                    <input
                                        value={form.data.title}
                                        onChange={(event) => form.setData('title', event.target.value)}
                                        className="hk-input"
                                        placeholder="Contoh: AC kamar tidak dingin"
                                        maxLength={150}
                                        required
                                    />
                                </Field>

                                <Field label="Deskripsi kerusakan" error={form.errors.description}>
                                    <textarea
                                        rows={4}
                                        value={form.data.description}
                                        onChange={(event) => form.setData('description', event.target.value)}
                                        className="hk-input"
                                        placeholder="Ceritakan sejak kapan, kondisi terakhir, dan hal lain yang perlu diketahui teknisi."
                                        maxLength={2000}
                                        required
                                    />
                                </Field>

                                <Field label="Foto (opsional)" error={form.errors.photo} hint="JPG, PNG, atau WEBP maks. 4 MB.">
                                    <input
                                        type="file"
                                        accept=".jpg,.jpeg,.png,.webp"
                                        onChange={(event) => form.setData('photo', event.target.files?.[0] ?? null)}
                                        className="hk-input p-2 text-xs"
                                    />
                                </Field>

                                <button type="submit" disabled={form.processing} className="hk-btn hk-btn-primary w-full">
                                    <Send className="h-4 w-4" /> {form.processing ? 'Mengirim...' : 'Kirim laporan kerusakan'}
                                </button>
                            </form>
                        )}
                    </SectionCard>
                </div>

                <div className="min-w-0 lg:col-span-7">
                    <SectionCard title="Riwayat laporan" description="Status dan catatan pengelola untuk laporan Anda." bodyClassName="p-0">
                        {tickets.length === 0 ? (
                            <EmptyState
                                title="Belum ada laporan"
                                description="Laporan kerusakan yang Anda kirim akan tampil di sini beserta status tindak lanjutnya."
                            />
                        ) : (
                            <ul className="divide-y divide-slate-100">
                                {tickets.map((ticket) => (
                                    <li key={ticket.id} className="px-4 py-4 sm:px-5">
                                        <div className="flex flex-wrap items-start justify-between gap-2">
                                            <div className="min-w-0">
                                                <p className="text-sm font-bold text-slate-900">{ticket.title}</p>
                                                <p className="mt-0.5 text-xs text-slate-500">
                                                    {ticket.property ?? '-'} · {ticket.unit ?? '-'} · {ticket.created_at ? formatDateTime(ticket.created_at) : '-'}
                                                </p>
                                            </div>
                                            <Badge color={ticket.status_color}>{ticket.status_label}</Badge>
                                        </div>
                                        <p className="mt-2 text-sm leading-6 whitespace-pre-line text-slate-700">{ticket.description}</p>
                                        {ticket.photo_url ? (
                                            <a
                                                href={ticket.photo_url}
                                                target="_blank"
                                                rel="noreferrer"
                                                className="mt-3 inline-flex items-center gap-1.5 overflow-hidden rounded-xl border border-slate-200"
                                            >
                                                <img src={ticket.photo_url} alt="Foto laporan" className="h-24 w-36 object-cover" />
                                                <span className="flex items-center gap-1 px-2 text-xs font-semibold text-emerald-700">
                                                    <ExternalLink className="h-3.5 w-3.5" /> Foto
                                                </span>
                                            </a>
                                        ) : null}
                                        {ticket.review_note ? (
                                            <p
                                                className={`mt-3 rounded-lg px-3 py-2 text-xs font-medium ${
                                                    ticket.status === 'resolved'
                                                        ? 'bg-emerald-50 text-emerald-800'
                                                        : ticket.status === 'rejected'
                                                          ? 'bg-rose-50 text-rose-700'
                                                          : 'bg-slate-50 text-slate-600'
                                                }`}
                                            >
                                                {ticket.status === 'resolved' ? <CheckCircle2 className="mr-1 inline h-3.5 w-3.5" /> : null}
                                                Catatan pengelola: {ticket.review_note}
                                            </p>
                                        ) : null}
                                        {ticket.handler ? (
                                            <p className="mt-2 flex items-center gap-1 text-xs text-slate-400">
                                                <Wrench className="h-3 w-3" /> Ditangani {ticket.handler}
                                                {ticket.handled_at ? ` · ${formatDateTime(ticket.handled_at)}` : ''}
                                            </p>
                                        ) : null}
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
