import { Head, Link, useForm } from '@inertiajs/react';
import { Building2, CheckCircle2, UserPlus } from 'lucide-react';
import { Field } from '../../Components/ui';

interface Plan {
    value: string;
    label: string;
    price: number;
    max_properties: number;
    max_units: number;
    description: string;
}

interface Props {
    plans: Plan[];
    trialDays: number;
}

function rupiah(value: number): string {
    return 'Rp ' + Math.round(value).toLocaleString('id-ID');
}

export default function Register({ plans, trialDays }: Props) {
    const requestedPlan = typeof window !== 'undefined' ? new URLSearchParams(window.location.search).get('plan') : null;
    const initialPlan = plans.find((plan) => plan.value === requestedPlan)?.value ?? plans[1]?.value ?? plans[0]?.value ?? 'starter';

    const form = useForm({
        organization_name: '',
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
        plan: initialPlan,
    });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.post('/daftar', { onFinish: () => form.reset('password', 'password_confirmation') });
    };

    return (
        <>
            <Head title="Daftar Bisnis Kos" />
            <div className="hk-card p-7">
                <div className="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                    <Building2 className="h-5 w-5" />
                </div>
                <h1 className="mt-4 text-xl font-extrabold text-slate-900">Daftarkan bisnis kos Anda</h1>
                <p className="mt-1 text-sm leading-6 text-slate-500">
                    Buat organisasi Anda sendiri di Herakos — data properti, penghuni, dan keuangan terisolasi dari pengguna lain. Gratis uji coba {trialDays} hari, tanpa
                    kartu kredit.
                </p>

                <form onSubmit={submit} className="mt-5 space-y-4">
                    <div>
                        <p className="hk-label">Pilih paket (uji coba gratis {trialDays} hari)</p>
                        <div className="grid gap-2.5 sm:grid-cols-3">
                            {plans.map((plan) => (
                                <button
                                    key={plan.value}
                                    type="button"
                                    onClick={() => form.setData('plan', plan.value)}
                                    className={`rounded-xl border p-3 text-left transition ${
                                        form.data.plan === plan.value ? 'border-emerald-500 bg-emerald-50 ring-2 ring-emerald-500/20' : 'border-slate-200 bg-white hover:border-emerald-300'
                                    }`}
                                >
                                    <p className="flex items-center justify-between text-sm font-bold text-slate-900">
                                        {plan.label}
                                        {form.data.plan === plan.value ? <CheckCircle2 className="h-4 w-4 text-emerald-600" /> : null}
                                    </p>
                                    <p className="mt-1 text-sm font-extrabold text-emerald-700">{rupiah(plan.price)}<span className="text-[11px] font-normal text-slate-500">/bln</span></p>
                                    <p className="mt-1 text-[11px] leading-4 text-slate-500">
                                        {plan.max_properties} properti · {plan.max_units} unit
                                    </p>
                                </button>
                            ))}
                        </div>
                        {form.errors.plan ? <p className="mt-1 text-xs font-medium text-rose-600">{form.errors.plan}</p> : null}
                    </div>

                    <Field label="Nama bisnis / organisasi" error={form.errors.organization_name}>
                        <input
                            value={form.data.organization_name}
                            onChange={(event) => form.setData('organization_name', event.target.value)}
                            className="hk-input"
                            placeholder="Contoh: Kos Nusantara"
                            required
                        />
                    </Field>
                    <Field label="Nama lengkap Anda" error={form.errors.name}>
                        <input value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} className="hk-input" placeholder="Nama pemilik" required />
                    </Field>
                    <Field label="Email" error={form.errors.email}>
                        <input
                            type="email"
                            autoComplete="username"
                            value={form.data.email}
                            onChange={(event) => form.setData('email', event.target.value)}
                            className="hk-input"
                            placeholder="nama@bisnis.com"
                            required
                        />
                    </Field>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Kata sandi" error={form.errors.password} hint="Minimal 8 karakter.">
                            <input
                                type="password"
                                autoComplete="new-password"
                                value={form.data.password}
                                onChange={(event) => form.setData('password', event.target.value)}
                                className="hk-input"
                                required
                            />
                        </Field>
                        <Field label="Ulangi kata sandi">
                            <input
                                type="password"
                                autoComplete="new-password"
                                value={form.data.password_confirmation}
                                onChange={(event) => form.setData('password_confirmation', event.target.value)}
                                className="hk-input"
                                required
                            />
                        </Field>
                    </div>
                    <button type="submit" disabled={form.processing} className="hk-btn hk-btn-primary w-full">
                        <UserPlus className="h-4 w-4" /> {form.processing ? 'Mendaftarkan...' : `Daftar & mulai uji coba ${trialDays} hari`}
                    </button>
                </form>

                <p className="mt-5 text-center text-xs text-slate-500">
                    Sudah punya akun?{' '}
                    <Link href="/masuk" className="font-semibold text-emerald-700 hover:underline">
                        Masuk di sini
                    </Link>
                </p>
            </div>
        </>
    );
}
