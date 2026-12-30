import { Head, router, useForm } from '@inertiajs/react';
import { CheckCircle2, Clock, ExternalLink, Wrench } from 'lucide-react';
import { useState } from 'react';
import { Badge, EmptyState, Field, Modal, PageHeader, SectionCard, StatCard, formatDateTime } from '../../../Components/ui';

interface TicketRow {
    id: number;
    title: string;
    description: string;
    status: string;
    status_label: string;
    status_color: string;
    review_note: string | null;
    property_id: number;
    property: string | null;
    unit: string | null;
    tenant: string | null;
    tenant_phone: string | null;
    handler: string | null;
    handled_at: string | null;
    photo_url: string | null;
    created_at: string | null;
    created_label: string | null;
}

interface Option {
    id: number;
    name: string;
}

interface Props {
    tickets: TicketRow[];
    summary: { open: number; in_progress: number; resolved: number; total: number };
    properties: Option[];
    filters: { property_id: number | null; status: string };
}

export default function MaintenanceIndex({ tickets, summary, properties, filters }: Props) {
    const [target, setTarget] = useState<TicketRow | null>(null);
    const form = useForm({ status: 'in_progress', review_note: '' });

    const applyFilter = (next: Partial<Props['filters']>) => {
        const merged = { ...filters, ...next };
        router.get('/manage/laporan-kerusakan', {
            property_id: merged.property_id || undefined,
            status: merged.status || undefined,
        }, { preserveState: true, preserveScroll: true, replace: true });
    };

    const openReview = (ticket: TicketRow) => {
        setTarget(ticket);
        form.setData({
            status: ticket.status === 'open' ? 'in_progress' : ticket.status,
            review_note: ticket.review_note ?? '',
        });
        form.clearErrors();
    };

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        if (!target) return;
        form.put(`/manage/laporan-kerusakan/${target.id}`, {
            preserveScroll: true,
            onSuccess: () => setTarget(null),
        });
    };

    return (
        <>
            <Head title="Laporan Kerusakan" />
            <PageHeader
                title="Laporan Kerusakan"
                description="Tindak lanjuti laporan kerusakan yang dikirim penghuni dari portal."
            />

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard label="Laporan baru" value={summary.open} hint="Belum ditindaklanjuti" color="amber" icon={<Wrench className="h-5 w-5" />} />
                <StatCard label="Sedang diproses" value={summary.in_progress} hint="Sudah ditangani staf" color="sky" icon={<Clock className="h-5 w-5" />} />
                <StatCard label="Selesai" value={summary.resolved} hint="Perbaikan tuntas" color="emerald" icon={<CheckCircle2 className="h-5 w-5" />} />
                <StatCard label="Total laporan" value={summary.total} hint="Semua status" color="slate" icon={<Wrench className="h-5 w-5" />} />
            </div>

            <div className="mt-6 space-y-6">
                <SectionCard title="Filter laporan">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Properti">
                            <select
                                value={filters.property_id ?? ''}
                                onChange={(event) => applyFilter({ property_id: event.target.value ? Number(event.target.value) : null })}
                                className="hk-input"
                            >
                                <option value="">Semua properti</option>
                                {properties.map((property) => (
                                    <option key={property.id} value={property.id}>
                                        {property.name}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Field label="Status">
                            <select value={filters.status} onChange={(event) => applyFilter({ status: event.target.value })} className="hk-input">
                                <option value="">Semua status</option>
                                <option value="open">Baru</option>
                                <option value="in_progress">Diproses</option>
                                <option value="resolved">Selesai</option>
                                <option value="rejected">Ditolak</option>
                            </select>
                        </Field>
                    </div>
                </SectionCard>

                <SectionCard title="Daftar laporan" description="Klik Tinjau untuk mengubah status dan memberi catatan." bodyClassName="p-0">
                    {tickets.length === 0 ? (
                        <EmptyState
                            title="Belum ada laporan kerusakan"
                            description="Laporan yang dikirim penghuni dari portal akan tampil di sini."
                        />
                    ) : (
                        <ul className="divide-y divide-slate-100">
                            {tickets.map((ticket) => (
                                <li key={ticket.id} className="px-4 py-4 sm:px-5">
                                    <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                        <div className="min-w-0 flex-1">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <p className="text-sm font-bold text-slate-900">{ticket.title}</p>
                                                <Badge color={ticket.status_color}>{ticket.status_label}</Badge>
                                            </div>
                                            <p className="mt-1 text-xs font-medium text-slate-600">
                                                {ticket.property ?? '-'} · {ticket.unit ?? '-'} · {ticket.tenant ?? '-'}
                                                {ticket.tenant_phone ? ` (${ticket.tenant_phone})` : ''}
                                            </p>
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
                                                <p className="mt-3 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">
                                                    Catatan pengelola: {ticket.review_note}
                                                </p>
                                            ) : null}
                                            <p className="mt-2 text-xs text-slate-400">
                                                Dilaporkan {ticket.created_at ? formatDateTime(ticket.created_at) : '-'}
                                                {ticket.handler ? ` · Ditangani ${ticket.handler}` : ''}
                                                {ticket.handled_at ? ` (${formatDateTime(ticket.handled_at)})` : ''}
                                            </p>
                                        </div>
                                        <button type="button" onClick={() => openReview(ticket)} className="hk-btn hk-btn-secondary hk-btn-sm shrink-0">
                                            <Wrench className="h-3.5 w-3.5" /> Tinjau
                                        </button>
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                </SectionCard>
            </div>

            <Modal
                open={Boolean(target)}
                onClose={() => setTarget(null)}
                title="Tinjau Laporan Kerusakan"
                description={target ? `${target.title} · ${target.property ?? '-'} · ${target.unit ?? '-'}` : undefined}
            >
                {target ? (
                    <form onSubmit={submit} className="space-y-4">
                        <div className="rounded-xl bg-slate-50 p-3 text-sm leading-6 text-slate-700">{target.description}</div>
                        <Field label="Status laporan" error={form.errors.status}>
                            <select value={form.data.status} onChange={(event) => form.setData('status', event.target.value)} className="hk-input">
                                <option value="open">Baru</option>
                                <option value="in_progress">Diproses</option>
                                <option value="resolved">Selesai</option>
                                <option value="rejected">Ditolak</option>
                            </select>
                        </Field>
                        <Field
                            label="Catatan untuk penghuni"
                            error={form.errors.review_note}
                            hint="Wajib diisi bila laporan ditolak. Catatan tampil di portal penghuni."
                        >
                            <textarea
                                rows={3}
                                value={form.data.review_note}
                                onChange={(event) => form.setData('review_note', event.target.value)}
                                className="hk-input"
                                placeholder="Contoh: teknisi dijadwalkan besok pagi pukul 09.00."
                            />
                        </Field>
                        <div className="flex justify-end gap-2">
                            <button type="button" onClick={() => setTarget(null)} className="hk-btn hk-btn-secondary">
                                Batal
                            </button>
                            <button type="submit" disabled={form.processing} className="hk-btn hk-btn-primary">
                                {form.processing ? 'Menyimpan...' : 'Simpan perubahan'}
                            </button>
                        </div>
                    </form>
                ) : null}
            </Modal>
        </>
    );
}
