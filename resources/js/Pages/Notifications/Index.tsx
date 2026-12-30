import { Head, router } from '@inertiajs/react';
import { Bell, CheckCheck } from 'lucide-react';
import { EmptyState, PageHeader, Pagination } from '../../Components/ui';
import type { NotificationItem, Paginator } from '../../types';

interface Props {
    items: Paginator<NotificationItem>;
    unread_count: number;
}

export default function NotificationsIndex({ items, unread_count }: Props) {
    const openItem = (item: NotificationItem) => {
        const visit = () => {
            if (item.url) {
                router.visit(item.url);
            }
        };

        if (item.read_at) {
            visit();

            return;
        }

        router.post(`/notifikasi/${item.id}/baca`, {}, { preserveScroll: true, preserveState: true, onSuccess: visit });
    };

    const markAllRead = () => {
        router.post('/notifikasi/baca-semua', {}, { preserveScroll: true, preserveState: true });
    };

    return (
        <>
            <Head title="Notifikasi" />
            <PageHeader
                title="Notifikasi"
                description={unread_count > 0 ? `${unread_count} notifikasi belum dibaca.` : 'Semua notifikasi sudah dibaca.'}
            >
                {unread_count > 0 ? (
                    <button type="button" onClick={markAllRead} className="hk-btn hk-btn-secondary">
                        <CheckCheck className="h-4 w-4" /> Tandai semua dibaca
                    </button>
                ) : null}
            </PageHeader>

            <div className="hk-card overflow-hidden">
                {items.data.length === 0 ? (
                    <EmptyState
                        title="Belum ada notifikasi"
                        description="Pemberitahuan tentang booking, pembayaran, tagihan, dan aktivitas lain akan muncul di sini."
                    />
                ) : (
                    <ul className="divide-y divide-slate-100">
                        {items.data.map((item) => (
                            <li key={item.id}>
                                <button
                                    type="button"
                                    onClick={() => openItem(item)}
                                    className={`block w-full px-4 py-4 text-left transition hover:bg-slate-50 sm:px-5 ${item.read_at ? '' : 'bg-emerald-50/40'}`}
                                >
                                    <div className="flex items-start gap-3">
                                        <span
                                            className={`mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl ${
                                                item.read_at ? 'bg-slate-100 text-slate-400' : 'bg-emerald-100 text-emerald-700'
                                            }`}
                                        >
                                            <Bell className="h-4 w-4" />
                                        </span>
                                        <div className="min-w-0 flex-1">
                                            <div className="flex flex-wrap items-start justify-between gap-x-3 gap-y-1">
                                                <p className={`text-sm ${item.read_at ? 'font-medium text-slate-700' : 'font-bold text-slate-900'}`}>
                                                    {item.title}
                                                </p>
                                                <span className="text-[11px] whitespace-nowrap text-slate-400">{item.created_label}</span>
                                            </div>
                                            <p className="mt-1 text-xs leading-5 whitespace-pre-line text-slate-500 sm:text-sm">{item.body}</p>
                                        </div>
                                        {!item.read_at ? <span className="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-emerald-500" /> : null}
                                    </div>
                                </button>
                            </li>
                        ))}
                    </ul>
                )}
                <Pagination paginator={items} />
            </div>
        </>
    );
}
