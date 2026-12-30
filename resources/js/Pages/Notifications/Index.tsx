import { Head, router } from '@inertiajs/react';
import { Bell, BellRing, CheckCheck, Send, Smartphone, Trash2 } from 'lucide-react';
import { EmptyState, PageHeader, Pagination, SectionCard } from '../../Components/ui';
import type { NotificationItem, Paginator } from '../../types';

interface PushDevice {
    id: number;
    user_agent: string | null;
    created_at: string | null;
    created_label: string | null;
}

interface Props {
    items: Paginator<NotificationItem>;
    unread_count: number;
    push_devices: PushDevice[];
    push_enabled: boolean;
}

export default function NotificationsIndex({ items, unread_count, push_devices, push_enabled }: Props) {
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

    const sendTestPush = () => {
        router.post('/notifikasi/push/uji', {}, { preserveScroll: true });
    };

    const removeDevice = (device: PushDevice) => {
        router.delete(`/notifikasi/push/perangkat/${device.id}`, { preserveScroll: true });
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

            <SectionCard
                title="Notifikasi Web Push"
                description="Notifikasi browser dikirim ke perangkat yang berlangganan, termasuk saat aplikasi/PWA tertutup."
                className="mb-6"
            >
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div className="min-w-0 space-y-2 text-sm text-slate-600">
                        <p className="flex items-center gap-2">
                            <span className={`inline-flex h-2.5 w-2.5 rounded-full ${push_enabled ? 'bg-emerald-500' : 'bg-amber-400'}`} />
                            <span className="font-semibold text-slate-800">
                                {push_enabled ? 'Web Push (VAPID) aktif di server' : 'Web Push belum dikonfigurasi (hanya notifikasi saat aplikasi terbuka)'}
                            </span>
                        </p>
                        <p className="text-xs leading-5 text-slate-500">
                            Aktifkan atau matikan langganan perangkat lewat ikon <BellRing className="inline h-3.5 w-3.5" /> lonceng di header. Perangkat di bawah ini
                            akan menerima notifikasi push untuk kategori yang Anda pilih di halaman Profil.
                        </p>
                    </div>
                    <button
                        type="button"
                        onClick={sendTestPush}
                        disabled={!push_enabled || push_devices.length === 0}
                        className="hk-btn hk-btn-secondary shrink-0 disabled:cursor-not-allowed disabled:opacity-50"
                        title={push_devices.length === 0 ? 'Belum ada perangkat berlangganan' : 'Kirim notifikasi uji'}
                    >
                        <Send className="h-4 w-4" /> Kirim notifikasi uji
                    </button>
                </div>

                {push_devices.length === 0 ? (
                    <p className="mt-4 rounded-xl border border-dashed border-slate-200 px-4 py-3 text-xs text-slate-500">
                        Belum ada perangkat yang berlangganan Web Push. Buka lonceng notifikasi di header lalu pilih{' '}
                        <span className="font-semibold text-slate-700">Aktifkan notifikasi</span>.
                    </p>
                ) : (
                    <ul className="mt-4 divide-y divide-slate-100 rounded-xl border border-slate-200">
                        {push_devices.map((device) => (
                            <li key={device.id} className="flex items-center gap-3 px-4 py-3">
                                <Smartphone className="h-4 w-4 shrink-0 text-slate-400" />
                                <div className="min-w-0 flex-1">
                                    <p className="truncate text-xs font-semibold text-slate-800">{device.user_agent ?? 'Perangkat tidak dikenal'}</p>
                                    <p className="text-[11px] text-slate-400">Berlangganan sejak {device.created_label ?? device.created_at ?? '-'}</p>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => removeDevice(device)}
                                    className="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                                    title="Hapus perangkat"
                                    aria-label="Hapus perangkat notifikasi"
                                >
                                    <Trash2 className="h-4 w-4" />
                                </button>
                            </li>
                        ))}
                    </ul>
                )}
            </SectionCard>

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
