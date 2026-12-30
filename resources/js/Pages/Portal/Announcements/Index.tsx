import { Head } from '@inertiajs/react';
import { Megaphone } from 'lucide-react';
import { EmptyState, PageHeader, SectionCard, formatDateTime } from '../../../Components/ui';

interface AnnouncementRow {
    id: number;
    title: string;
    body: string;
    property: string | null;
    author: string | null;
    published_at: string | null;
    published_label: string | null;
}

export default function PortalAnnouncements({ announcements }: { announcements: AnnouncementRow[] }) {
    return (
        <>
            <Head title="Pengumuman" />
            <PageHeader title="Pengumuman" description="Informasi dan pemberitahuan terbaru dari pengelola properti Anda." />

            <SectionCard title="Daftar pengumuman" bodyClassName="p-0">
                {announcements.length === 0 ? (
                    <EmptyState
                        title="Belum ada pengumuman"
                        description="Pengumuman dari pengelola properti Anda akan tampil di sini."
                    />
                ) : (
                    <ul className="divide-y divide-slate-100">
                        {announcements.map((announcement) => (
                            <li key={announcement.id} className="px-4 py-5 sm:px-5">
                                <div className="flex items-start gap-3">
                                    <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                                        <Megaphone className="h-4 w-4" />
                                    </div>
                                    <div className="min-w-0 flex-1">
                                        <p className="text-sm font-bold text-slate-900">{announcement.title}</p>
                                        <p className="mt-0.5 text-xs text-slate-500">
                                            {announcement.property ?? '-'}
                                            {announcement.author ? ` · ${announcement.author}` : ''}
                                            {announcement.published_at ? ` · ${formatDateTime(announcement.published_at)}` : ''}
                                        </p>
                                        <p className="mt-2 text-sm leading-6 whitespace-pre-line text-slate-700">{announcement.body}</p>
                                    </div>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </SectionCard>
        </>
    );
}
