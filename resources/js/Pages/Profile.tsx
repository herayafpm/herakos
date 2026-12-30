import { Head, useForm } from '@inertiajs/react';
import { Save } from 'lucide-react';
import { Field, PageHeader, SectionCard } from '../Components/ui';

interface Props {
    profile: { name: string; email: string; phone: string | null; role_label: string };
}

export default function Profile({ profile }: Props) {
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
        </>
    );
}
