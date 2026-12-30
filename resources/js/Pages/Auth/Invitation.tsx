import { Head, Link, useForm } from '@inertiajs/react';
import { KeyRound } from 'lucide-react';
import { Field } from '../../Components/ui';

interface Props {
    token: string;
    valid: boolean;
    email?: string | null;
    name?: string | null;
    role_label?: string | null;
    reason?: string | null;
}

export default function Invitation({ token, valid, email, name, role_label, reason }: Props) {
    const form = useForm({ password: '', password_confirmation: '' });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.post(`/undangan/${token}`);
    };

    return (
        <>
            <Head title="Aktivasi Akun" />
            <div className="hk-card p-7">
                {valid ? (
                    <>
                        <h1 className="text-xl font-extrabold text-slate-900">Halo, {name}!</h1>
                        <p className="mt-1 text-sm text-slate-500">
                            Buat kata sandi untuk mengaktifkan akun <span className="font-semibold text-slate-700">{role_label}</span> Anda
                            {email ? (
                                <>
                                    {' '}
                                    dengan email <span className="font-semibold text-slate-700">{email}</span>
                                </>
                            ) : null}
                            .
                        </p>
                        <form onSubmit={submit} className="mt-5 space-y-4">
                            <Field label="Kata sandi baru" error={form.errors.password} hint="Minimal 8 karakter.">
                                <input
                                    type="password"
                                    autoFocus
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
                            <button type="submit" disabled={form.processing} className="hk-btn hk-btn-primary w-full">
                                <KeyRound className="h-4 w-4" />
                                {form.processing ? 'Menyimpan...' : 'Aktifkan akun'}
                            </button>
                        </form>
                    </>
                ) : (
                    <>
                        <h1 className="text-xl font-extrabold text-slate-900">Undangan tidak berlaku</h1>
                        <p className="mt-2 text-sm leading-6 text-slate-500">{reason ?? 'Undangan ini tidak dapat digunakan.'}</p>
                        <p className="mt-3 text-sm text-slate-500">
                            Hubungi pengelola properti untuk meminta undangan baru, atau masuk bila akun Anda sudah aktif.
                        </p>
                        <Link href="/masuk" className="hk-btn hk-btn-primary mt-5 w-full">
                            Ke halaman masuk
                        </Link>
                    </>
                )}
            </div>
        </>
    );
}
