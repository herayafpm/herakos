import { Head, router } from '@inertiajs/react';
import { MessageCircle, Trash2 } from 'lucide-react';
import { Badge, EmptyState, PageHeader, formatDateTime } from '../../../Components/ui';

interface InquiryRow {
    id: number;
    property: string | null;
    unit: string | null;
    name: string;
    email: string | null;
    phone: string;
    message: string | null;
    status: string;
    status_label: string;
    created_at: string | null;
    whatsapp_url: string | null;
}

interface Props {
    inquiries: InquiryRow[];
    filters: { status: string };
}

const statusColor: Record<string, string> = {
    new: 'amber',
    contacted: 'sky',
    closed: 'slate',
};

export default function InquiriesIndex({ inquiries, filters }: Props) {
    const applyStatus = (status: string) => {
        router.get('/manage/prospek', status ? { status } : {}, { preserveState: true, replace: true });
    };

    const updateStatus = (inquiry: InquiryRow, status: string) => {
        router.put(`/manage/prospek/${inquiry.id}`, { status }, { preserveScroll: true });
    };

    const remove = (inquiry: InquiryRow) => {
        if (confirm(`Hapus pesan dari ${inquiry.name}?`)) {
            router.delete(`/manage/prospek/${inquiry.id}`, { preserveScroll: true });
        }
    };

    return (
        <>
            <Head title="Prospek" />
            <PageHeader title="Prospek & Pertanyaan" description="Pesan masuk dari halaman properti publik. Tindak lanjuti via WhatsApp atau telepon.">
                <div className="flex gap-1 rounded-xl border border-slate-200 bg-white p-1">
                    {[
                        { value: '', label: 'Semua' },
                        { value: 'new', label: 'Baru' },
                        { value: 'contacted', label: 'Dihubungi' },
                        { value: 'closed', label: 'Selesai' },
                    ].map((tab) => (
                        <button
                            key={tab.value}
                            type="button"
                            onClick={() => applyStatus(tab.value)}
                            className={`rounded-lg px-3 py-1.5 text-xs font-semibold transition ${
                                filters.status === tab.value ? 'bg-emerald-600 text-white' : 'text-slate-600 hover:bg-slate-100'
                            }`}
                        >
                            {tab.label}
                        </button>
                    ))}
                </div>
            </PageHeader>

            {inquiries.length === 0 ? (
                <div className="hk-card">
                    <EmptyState title="Belum ada prospek" description="Pesan dari formulir 'Tertarik atau ingin survei?' di halaman properti akan muncul di sini." />
                </div>
            ) : (
                <div className="space-y-4">
                    {inquiries.map((inquiry) => (
                        <article key={inquiry.id} className="hk-card p-5">
                            <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                <div className="min-w-0 flex-1">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <h3 className="text-base font-bold text-slate-900">{inquiry.name}</h3>
                                        <Badge color={statusColor[inquiry.status] ?? 'slate'}>{inquiry.status_label}</Badge>
                                    </div>
                                    <p className="mt-1 text-sm text-slate-600">
                                        {inquiry.phone}
                                        {inquiry.email ? <span className="text-slate-400"> · {inquiry.email}</span> : null}
                                    </p>
                                    <p className="mt-0.5 text-xs text-slate-500">
                                        {inquiry.property ? `Properti: ${inquiry.property}` : 'Pertanyaan umum'}
                                        {inquiry.unit ? ` · Unit ${inquiry.unit}` : ''}
                                        {inquiry.created_at ? ` · ${formatDateTime(inquiry.created_at)}` : ''}
                                    </p>
                                    {inquiry.message ? (
                                        <p className="mt-3 rounded-xl bg-slate-50 px-4 py-3 text-sm leading-6 whitespace-pre-line text-slate-700">{inquiry.message}</p>
                                    ) : null}
                                </div>
                                <div className="flex shrink-0 flex-col gap-2 sm:w-44">
                                    <select
                                        value={inquiry.status}
                                        onChange={(e) => updateStatus(inquiry, e.target.value)}
                                        className="hk-input py-2 text-sm"
                                    >
                                        <option value="new">Baru</option>
                                        <option value="contacted">Sudah dihubungi</option>
                                        <option value="closed">Selesai</option>
                                    </select>
                                    {inquiry.whatsapp_url ? (
                                        <a href={inquiry.whatsapp_url} target="_blank" rel="noopener noreferrer" className="hk-btn hk-btn-primary hk-btn-sm">
                                            <MessageCircle className="h-3.5 w-3.5" /> WhatsApp
                                        </a>
                                    ) : null}
                                    <button
                                        type="button"
                                        onClick={() => remove(inquiry)}
                                        className="hk-btn hk-btn-ghost hk-btn-sm text-rose-600 hover:bg-rose-50"
                                    >
                                        <Trash2 className="h-3.5 w-3.5" /> Hapus
                                    </button>
                                </div>
                            </div>
                        </article>
                    ))}
                </div>
            )}
        </>
    );
}
