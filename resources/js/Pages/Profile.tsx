import { Head, useForm } from '@inertiajs/react';
import { BellRing, Save } from 'lucide-react';
import { Field, PageHeader, SectionCard } from '../Components/ui';

interface Props {
    profile: { name: string; email: string; phone: string | null; role_label: string };
    pushPreferences: Record<string, boolean>;
    pushCategories: Record<string, string>;
}

export default function Profile({ profile, pushPreferences, pushCategories }: Props) {
    const prefForm = useForm({ preferences: { ...pushPreferences } });

    const submitPreferences = (event: React.FormEvent) => {
        event.preventDefault();
        prefForm.put('/profil/notifikasi', { preserveScroll: true });
    };

    const form = useForm({
        name: profile.name,
        email: profile.email,
        phone: profile.phone ?? '',
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.put('/profil', {
            preserveScroll: true,
            onSuccess: () => form.reset('current_password', 'password', 'password_confirmation'),
        });
    };

    return (
        <>
            <Head title="Profil" />
            <PageHeader title="Profil Saya" description={`Peran akun: ${profile.role_label}`} />
            <form onSubmit={submit} className="grid gap-6 lg:grid-cols-12">
                <SectionCard title="Informasi akun" className="lg:col-span-7">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Nama lengkap" error={form.errors.name} className="sm:col-span-2">
                            <input value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} className="hk-input" required />
                        </Field>
                        <Field label="Email" error={form.errors.email}>
                            <input type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} className="hk-input" required />
                        </Field>
                        <Field label="Nomor WhatsApp" error={form.errors.phone}>
                            <input value={form.data.phone} onChange={(e) => form.setData('phone', e.target.value)} className="hk-input" placeholder="08xxxxxxxxxx" />
                        </Field>
                    </div>
                </SectionCard>

                <SectionCard title="Ubah kata sandi" description="Kosongkan bila tidak ingin mengganti kata sandi." className="lg:col-span-5">
                    <div className="space-y-4">
                        <Field label="Kata sandi saat ini" error={form.errors.current_password}>
                            <input
                                type="password"
                                autoComplete="current-password"
                                value={form.data.current_password}
                                onChange={(e) => form.setData('current_password', e.target.value)}
                                className="hk-input"
                            />
                        </Field>
                        <Field label="Kata sandi baru" error={form.errors.password} hint="Minimal 8 karakter.">
                            <input
                                type="password"
                                autoComplete="new-password"
                                value={form.data.password}
                                onChange={(e) => form.setData('password', e.target.value)}
                                className="hk-input"
                            />
                        </Field>
                        <Field label="Ulangi kata sandi baru">
                            <input
                                type="password"
                                autoComplete="new-password"
                                value={form.data.password_confirmation}
                                onChange={(e) => form.setData('password_confirmation', e.target.value)}
                                className="hk-input"
                            />
                        </Field>
                    </div>
                </SectionCard>

                <div className="lg:col-span-12">
                    <button type="submit" disabled={form.processing} className="hk-btn hk-btn-primary">
                        <Save className="h-4 w-4" />
                        {form.processing ? 'Menyimpan...' : 'Simpan perubahan'}
                    </button>
                </div>
            </form>

            <form onSubmit={submitPreferences} className="mt-6">
                <SectionCard
                    title="Preferensi notifikasi push"
                    description="Pilih kategori notifikasi yang dikirim sebagai Web Push (notifikasi saat aplikasi tertutup) ke perangkat Anda."
                >
                    <div className="grid gap-2.5 sm:grid-cols-2">
                        {Object.entries(pushCategories).map(([key, label]) => (
                            <label
                                key={key}
                                className="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-3.5 py-3 text-sm font-medium text-slate-700 transition has-checked:border-emerald-500 has-checked:bg-emerald-50"
                            >
                                <input
                                    type="checkbox"
                                    checked={Boolean(prefForm.data.preferences[key])}
                                    onChange={(event) => prefForm.setData('preferences', { ...prefForm.data.preferences, [key]: event.target.checked })}
                                    className="h-4 w-4 rounded border-slate-300 text-emerald-600"
                                />
                                {label}
                            </label>
                        ))}
                    </div>
                    {prefForm.errors.preferences ? <p className="mt-2 text-xs font-medium text-rose-600">{prefForm.errors.preferences}</p> : null}
                    <div className="mt-4 flex flex-wrap items-center justify-between gap-3">
                        <p className="text-xs text-slate-500">
                            Notifikasi in-app dan email tetap tercatat meskipun push untuk kategori tersebut dimatikan.
                        </p>
                        <button type="submit" disabled={prefForm.processing} className="hk-btn hk-btn-secondary">
                            <BellRing className="h-4 w-4" />
                            {prefForm.processing ? 'Menyimpan...' : 'Simpan preferensi'}
                        </button>
                    </div>
                </SectionCard>
            </form>
        </>
    );
}
