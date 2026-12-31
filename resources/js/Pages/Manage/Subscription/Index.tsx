import { Head, router } from '@inertiajs/react';
import { AlertTriangle, CheckCircle2, Clock, MessageCircle, Send, ShieldCheck, Sparkles } from 'lucide-react';
import { useState } from 'react';
import { Badge, Field, PageHeader, SectionCard, formatDate, formatRupiah } from '../../../Components/ui';

interface Plan {
    value: string;
    label: string;
    price: number;
    max_properties: number;
    max_units: number;
    description: string;
}

interface OrganizationInfo {
    id: number;
    name: string;
    slug: string;
    plan: string;
    plan_label: string;
    plan_price: number;
    subscription_status: string;
    status_label: string;
    status_color: string;
    is_active: boolean;
    trial_ends_at: string | null;
    subscription_ends_at: string | null;
    days_left: number;
    requested_plan: string | null;
    requested_plan_label: string | null;
    requested_at: string | null;
    usage: { properties: number; max_properties: number; units: number; max_units: number; staff: number };
}

interface Props {
    organization: OrganizationInfo | null;
    plans: Plan[];
    platformWhatsapp: string | null;
    upgradeWhatsappUrl: string | null;
}

export default function SubscriptionIndex({ organization, plans, upgradeWhatsappUrl }: Props) {
    const [selected, setSelected] = useState(organization?.requested_plan ?? organization?.plan ?? plans[0]?.value ?? 'starter');
    const [processing, setProcessing] = useState(false);

    const requestPlan = (plan: string) => {
        setSelected(plan);
        setProcessing(true);
        router.post('/manage/langganan/pilih', { plan }, { preserveScroll: true, onFinish: () => setProcessing(false) });
    };

    const selectedPlan = plans.find((plan) => plan.value === selected) ?? plans[0];

    if (!organization) {
        return (
            <>
                <Head title="Langganan" />
                <PageHeader title="Langganan & Paket" />
                <div className="hk-card p-6 text-sm text-slate-600">Akun Anda belum terhubung ke organisasi. Hubungi admin platform.</div>
            </>
        );
    }

    const usagePercent = (used: number, max: number) => (max > 0 ? Math.min(100, Math.round((used / max) * 100)) : 0);

    return (
        <>
            <Head title="Langganan" />
            <PageHeader
                title="Langganan & Paket"
                description="Kelola paket organisasi Anda. Aktivasi dan perpanjangan dilakukan oleh admin platform setelah pembayaran dikonfirmasi."
            >
                {upgradeWhatsappUrl ? (
                    <a href={upgradeWhatsappUrl} target="_blank" rel="noreferrer" className="hk-btn hk-btn-primary">
                        <MessageCircle className="h-4 w-4" /> Konfirmasi via WhatsApp
                    </a>
                ) : null}
            </PageHeader>

            {!organization.is_active ? (
                <div className="mb-6 flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                    <AlertTriangle className="mt-0.5 h-5 w-5 shrink-0" />
                    <div>
                        <p className="font-bold">Masa aktif langganan sudah berakhir / ditangguhkan</p>
                        <p className="mt-0.5 text-xs leading-5">
                            Pilih paket di bawah lalu konfirmasi via WhatsApp agar admin platform mengaktifkan organisasi <b>{organization.name}</b>. Selama tidak aktif, menu
                            pengelola hanya dapat diakses setelah langganan diperpanjang.
                        </p>
                    </div>
                </div>
            ) : null}

            <div className="grid gap-6 lg:grid-cols-12">
                <div className="min-w-0 space-y-6 lg:col-span-5">
                    <SectionCard title="Status organisasi">
                        <div className="space-y-4">
                            <div className="rounded-2xl bg-emerald-50/70 p-4">
                                <p className="text-xs font-semibold tracking-wide text-emerald-600 uppercase">Organisasi</p>
                                <p className="mt-1 text-lg font-extrabold text-slate-900">{organization.name}</p>
                                <div className="mt-2 flex flex-wrap items-center gap-2">
                                    <Badge color={organization.status_color}>{organization.status_label}</Badge>
                                    <Badge color="violet">Paket {organization.plan_label}</Badge>
                                </div>
                            </div>
                            <dl className="space-y-2.5 text-sm">
                                <div className="flex justify-between gap-3">
                                    <dt className="text-slate-500">Harga paket</dt>
                                    <dd className="font-semibold text-slate-900">{formatRupiah(organization.plan_price)} / bulan</dd>
                                </div>
                                {organization.trial_ends_at ? (
                                    <div className="flex justify-between gap-3">
                                        <dt className="text-slate-500">Uji coba berakhir</dt>
                                        <dd className="font-medium text-slate-900">{formatDate(organization.trial_ends_at)}</dd>
                                    </div>
                                ) : null}
                                {organization.subscription_ends_at ? (
                                    <div className="flex justify-between gap-3">
                                        <dt className="text-slate-500">Langganan berakhir</dt>
                                        <dd className="font-medium text-slate-900">{formatDate(organization.subscription_ends_at)}</dd>
                                    </div>
                                ) : null}
                                <div className="flex justify-between gap-3">
                                    <dt className="text-slate-500">Sisa hari</dt>
                                    <dd className="font-semibold text-slate-900">{organization.days_left} hari</dd>
                                </div>
                                {organization.requested_plan ? (
                                    <div className="rounded-xl bg-sky-50 px-3.5 py-3 text-xs text-sky-800">
                                        Permintaan paket <b>{organization.requested_plan_label}</b> dicatat {organization.requested_at ? `pada ${formatDate(organization.requested_at)}` : ''}. Menunggu
                                        aktivasi admin platform.
                                    </div>
                                ) : null}
                            </dl>
                        </div>
                    </SectionCard>

                    <SectionCard title="Pemakaian paket" description={`Batas paket ${organization.plan_label}`}>
                        <div className="space-y-4">
                            {[
                                { label: 'Properti', used: organization.usage.properties, max: organization.usage.max_properties },
                                { label: 'Unit', used: organization.usage.units, max: organization.usage.max_units },
                            ].map((item) => (
                                <div key={item.label}>
                                    <div className="flex justify-between text-xs">
                                        <span className="font-semibold text-slate-700">{item.label}</span>
                                        <span className="text-slate-500">
                                            {item.used} / {item.max}
                                        </span>
                                    </div>
                                    <div className="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-100">
                                        <div
                                            className={`h-full rounded-full ${item.used >= item.max ? 'bg-rose-500' : 'bg-emerald-500'}`}
                                            style={{ width: `${usagePercent(item.used, item.max)}%` }}
                                        />
                                    </div>
                                </div>
                            ))}
                            <p className="text-xs text-slate-500">Staf terdaftar: {organization.usage.staff} akun (tidak dibatasi paket).</p>
                        </div>
                    </SectionCard>
                </div>

                <div className="min-w-0 space-y-6 lg:col-span-7">
                    <SectionCard title="Pilih paket" description="Klik paket untuk mengirim permintaan aktivasi/perpanjangan ke admin platform." bodyClassName="p-0">
                        <ul className="divide-y divide-slate-100">
                            {plans.map((plan) => {
                                const current = plan.value === organization.plan;
                                const requested = plan.value === organization.requested_plan;
                                const activeSelection = selected === plan.value;
                                return (
                                    <li key={plan.value} className={`p-5 ${activeSelection ? 'bg-emerald-50/40' : ''}`}>
                                        <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                            <div className="min-w-0">
                                                <p className="flex flex-wrap items-center gap-2 text-base font-extrabold text-slate-900">
                                                    {plan.label}
                                                    {current ? <Badge color="emerald">Paket saat ini</Badge> : null}
                                                    {requested ? <Badge color="sky">Diminta</Badge> : null}
                                                </p>
                                                <p className="mt-1 text-sm leading-6 text-slate-600">{plan.description}</p>
                                                <p className="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500">
                                                    <span className="inline-flex items-center gap-1">
                                                        <CheckCircle2 className="h-3.5 w-3.5 text-emerald-600" /> {plan.max_properties} properti
                                                    </span>
                                                    <span className="inline-flex items-center gap-1">
                                                        <CheckCircle2 className="h-3.5 w-3.5 text-emerald-600" /> {plan.max_units} unit
                                                    </span>
                                                    <span className="inline-flex items-center gap-1">
                                                        <ShieldCheck className="h-3.5 w-3.5 text-emerald-600" /> Semua fitur pengelolaan & portal
                                                    </span>
                                                </p>
                                            </div>
                                            <div className="shrink-0 text-left sm:text-right">
                                                <p className="text-lg font-extrabold text-emerald-700">
                                                    {formatRupiah(plan.price)}
                                                    <span className="text-xs font-normal text-slate-500"> / bulan</span>
                                                </p>
                                                <button
                                                    type="button"
                                                    disabled={processing}
                                                    onClick={() => requestPlan(plan.value)}
                                                    className={`hk-btn hk-btn-sm mt-2 w-full sm:w-auto ${current && requested ? 'hk-btn-secondary' : 'hk-btn-primary'}`}
                                                >
                                                    <Send className="h-3.5 w-3.5" /> {requested ? 'Minta ulang paket ini' : current ? 'Perpanjang paket ini' : 'Pilih paket ini'}
                                                </button>
                                            </div>
                                        </div>
                                    </li>
                                );
                            })}
                        </ul>
                    </SectionCard>

                    {selectedPlan ? (
                        <SectionCard title="Cara aktivasi">
                            <ol className="list-decimal space-y-2 pl-5 text-sm leading-6 text-slate-600">
                                <li>
                                    Pilih paket <b>{selectedPlan.label}</b> ({formatRupiah(selectedPlan.price)}/bulan) di atas — permintaan tercatat untuk admin platform.
                                </li>
                                <li>Klik <b>Konfirmasi via WhatsApp</b> untuk menghubungi admin platform dan menyelesaikan pembayaran (transfer bank).</li>
                                <li>
                                    Setelah pembayaran dikonfirmasi, admin platform mengaktifkan paket dan masa aktif organisasi <b>{organization.name}</b>. Status di kartu
                                    organisasi akan berubah menjadi <b>Aktif</b>.
                                </li>
                            </ol>
                            <p className="mt-3 flex items-center gap-1.5 text-xs text-slate-500">
                                <Clock className="h-3.5 w-3.5" /> Aktivasi manual oleh admin platform; tidak ada penagihan otomatis pada versi ini.
                            </p>
                        </SectionCard>
                    ) : null}
                </div>
            </div>
        </>
    );
}
