import { Head, useForm } from '@inertiajs/react';
import { Building2, CalendarClock, CheckCircle2, Clock, PauseCircle, Settings2, Sparkles } from 'lucide-react';
import { useState } from 'react';
import { Badge, EmptyState, Field, Modal, PageHeader, SectionCard, StatCard, formatDateTime, formatRupiah } from '../../Components/ui';

interface Plan {
    value: string;
    label: string;
    price: number;
    max_properties: number;
    max_units: number;
    description: string;
}

interface OrganizationRow {
    id: number;
    name: string;
    slug: string;
    owner: string | null;
    owner_email: string | null;
    plan: string;
    plan_label: string;
    plan_price: number;
    subscription_status: string;
    status_label: string;
    status_color: string;
    trial_ends_at: string | null;
    subscription_ends_at: string | null;
    requested_plan: string | null;
    requested_plan_label: string | null;
    requested_at: string | null;
    notes: string | null;
    properties_count: number;
    units_count: number;
    users_count: number;
    created_at: string | null;
    plan_limits: { max_properties: number; max_units: number };
}

interface Props {
    organizations: OrganizationRow[];
    summary: { total: number; active: number; trial: number; expired: number; suspended: number; requested: number };
    plans: Plan[];
}

export default function PlatformIndex({ organizations, summary, plans }: Props) {
    const [target, setTarget] = useState<OrganizationRow | null>(null);
    const [fulfillRequest, setFulfillRequest] = useState(false);

    const form = useForm({
        plan: 'starter',
        subscription_status: 'active',
        trial_ends_at: '',
        subscription_ends_at: '',
        notes: '',
        fulfill_request: false as boolean,
    });

    const openEdit = (organization: OrganizationRow) => {
        setTarget(organization);
        setFulfillRequest(Boolean(organization.requested_plan));
        form.setData({
            plan: organization.requested_plan ?? organization.plan,
            subscription_status: organization.subscription_status === 'expired' ? 'active' : organization.subscription_status,
            trial_ends_at: organization.trial_ends_at ?? '',
            subscription_ends_at: organization.subscription_ends_at ?? '',
            notes: organization.notes ?? '',
            fulfill_request: Boolean(organization.requested_plan),
        });
        form.clearErrors();
    };

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        if (!target) return;
        form.transform((data) => ({ ...data, fulfill_request: fulfillRequest }));
        form.put(`/platform/organisasi/${target.id}`, {
            preserveScroll: true,
            onSuccess: () => setTarget(null),
        });
    };

    const activateNow = (organization: OrganizationRow) => {
        setTarget(organization);
        form.setData({
            plan: organization.plan,
            subscription_status: 'active',
            trial_ends_at: organization.trial_ends_at ?? '',
            subscription_ends_at: organization.subscription_ends_at && organization.subscription_ends_at >= new Date().toISOString().slice(0, 10) ? organization.subscription_ends_at : new Date(Date.now() + 30 * 86400000).toISOString().slice(0, 10),
            notes: organization.notes ?? '',
            fulfill_request: false,
        });
        form.clearErrors();
    };

    return (
        <>
            <Head title="Admin Platform" />
            <PageHeader
                title="Organisasi & Langganan"
                description="Kelola organisasi (tenant SaaS) yang terdaftar: paket, status langganan, permintaan aktivasi, dan pemakaian."
            />

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                <StatCard label="Total organisasi" value={summary.total} hint="Terdaftar di platform" color="slate" icon={<Building2 className="h-5 w-5" />} />
                <StatCard label="Aktif" value={summary.active} hint="Berlangganan aktif" color="emerald" icon={<CheckCircle2 className="h-5 w-5" />} />
                <StatCard label="Uji coba" value={summary.trial} hint="Masa trial 14 hari" color="sky" icon={<Clock className="h-5 w-5" />} />
                <StatCard label="Kedaluwarsa" value={summary.expired} hint="Perlu perpanjangan" color="amber" icon={<CalendarClock className="h-5 w-5" />} />
                <StatCard label="Permintaan paket" value={summary.requested} hint="Menunggu aktivasi" color="violet" icon={<Sparkles className="h-5 w-5" />} />
            </div>

            <div className="mt-6">
                <SectionCard title="Daftar organisasi" description="Klik Kelola untuk mengubah paket, status, tanggal berakhir, dan catatan." bodyClassName="p-0">
                    {organizations.length === 0 ? (
                        <EmptyState title="Belum ada organisasi" description="Organisasi akan muncul setelah pengguna mendaftar di /daftar." />
                    ) : (
                        <ul className="divide-y divide-slate-100">
                            {organizations.map((organization) => (
                                <li key={organization.id} className="px-4 py-4 sm:px-5">
                                    <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                        <div className="min-w-0 flex-1">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <p className="text-sm font-extrabold text-slate-900">{organization.name}</p>
                                                <Badge color={organization.status_color}>{organization.status_label}</Badge>
                                                <Badge color="violet">Paket {organization.plan_label}</Badge>
                                                {organization.requested_plan ? <Badge color="sky">Minta {organization.requested_plan_label}</Badge> : null}
                                            </div>
                                            <p className="mt-1 text-xs text-slate-500">
                                                {organization.owner ? `Owner: ${organization.owner} (${organization.owner_email})` : 'Owner belum tercatat'} · terdaftar {organization.created_at ?? '-'}
                                            </p>
                                            <p className="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-600">
                                                <span>
                                                    Properti: <b>{organization.properties_count}</b> / {organization.plan_limits.max_properties}
                                                </span>
                                                <span>
                                                    Unit: <b>{organization.units_count}</b> / {organization.plan_limits.max_units}
                                                </span>
                                                <span>Pengguna: {organization.users_count}</span>
                                                <span>Harga: {formatRupiah(organization.plan_price)}/bulan</span>
                                            </p>
                                            <p className="mt-1 text-xs text-slate-500">
                                                {organization.trial_ends_at ? `Uji coba s/d ${organization.trial_ends_at}` : ''}
                                                {organization.subscription_ends_at ? `${organization.trial_ends_at ? ' · ' : ''}Langganan s/d ${organization.subscription_ends_at}` : ''}
                                            </p>
                                            {organization.requested_at ? (
                                                <p className="mt-2 rounded-lg bg-sky-50 px-3 py-1.5 text-xs text-sky-800">
                                                    Permintaan paket <b>{organization.requested_plan_label}</b> pada {formatDateTime(organization.requested_at)}
                                                </p>
                                            ) : null}
                                            {organization.notes ? <p className="mt-1 text-xs text-slate-500">Catatan: {organization.notes}</p> : null}
                                        </div>
                                        <div className="flex shrink-0 flex-wrap gap-2 sm:flex-col">
                                            <button type="button" onClick={() => openEdit(organization)} className="hk-btn hk-btn-primary hk-btn-sm">
                                                <Settings2 className="h-3.5 w-3.5" /> Kelola
                                            </button>
                                            {organization.subscription_status !== 'active' ? (
                                                <button type="button" onClick={() => activateNow(organization)} className="hk-btn hk-btn-secondary hk-btn-sm">
                                                    Aktifkan 30 hari
                                                </button>
                                            ) : null}
                                        </div>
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
                title="Kelola Organisasi"
                description={target ? `${target.name} · ${target.owner_email ?? '-'}` : undefined}
                size="lg"
            >
                {target ? (
                    <form onSubmit={submit} className="space-y-4">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field label="Paket" error={form.errors.plan}>
                                <select value={form.data.plan} onChange={(event) => form.setData('plan', event.target.value)} className="hk-input">
                                    {plans.map((plan) => (
                                        <option key={plan.value} value={plan.value}>
                                            {plan.label} · {formatRupiah(plan.price)}/bln · {plan.max_properties} properti / {plan.max_units} unit
                                        </option>
                                    ))}
                                </select>
                            </Field>
                            <Field label="Status langganan" error={form.errors.subscription_status}>
                                <select value={form.data.subscription_status} onChange={(event) => form.setData('subscription_status', event.target.value)} className="hk-input">
                                    <option value="trial">Uji coba (trial)</option>
                                    <option value="active">Aktif</option>
                                    <option value="expired">Kedaluwarsa</option>
                                    <option value="suspended">Ditangguhkan</option>
                                </select>
                            </Field>
                            <Field label="Uji coba berakhir" error={form.errors.trial_ends_at} hint="Kosongkan bila tidak memakai trial.">
                                <input type="date" value={form.data.trial_ends_at} onChange={(event) => form.setData('trial_ends_at', event.target.value)} className="hk-input" />
                            </Field>
                            <Field label="Langganan berakhir" error={form.errors.subscription_ends_at} hint="Kosongkan untuk tanpa batas (khusus status aktif).">
                                <input type="date" value={form.data.subscription_ends_at} onChange={(event) => form.setData('subscription_ends_at', event.target.value)} className="hk-input" />
                            </Field>
                            <Field label="Catatan internal" error={form.errors.notes} className="sm:col-span-2">
                                <textarea rows={2} value={form.data.notes} onChange={(event) => form.setData('notes', event.target.value)} className="hk-input" placeholder="Contoh: transfer BCA 31/12, perpanjang 1 bulan." />
                            </Field>
                        </div>
                        {target.requested_plan ? (
                            <label className="flex items-start gap-2.5 rounded-xl border border-sky-200 bg-sky-50 p-3 text-sm text-sky-900">
                                <input type="checkbox" checked={fulfillRequest} onChange={(event) => setFulfillRequest(event.target.checked)} className="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-600" />
                                <span>
                                    Tandai permintaan paket <b>{target.requested_plan_label}</b> sudah dipenuhi (hapus dari daftar permintaan).
                                </span>
                            </label>
                        ) : null}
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
