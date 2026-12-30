import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, KeyRound, ShieldAlert } from 'lucide-react';
import { Field } from '../../Components/ui';
import type { PageProps } from '../../types';

interface Props {
    token: string;
    email: string;
    valid: boolean;
}

export default function ResetPassword({ token, email, valid }: Props) {
    const { site } = usePage<PageProps>().props;
    const form = useForm({
        token,
        email,
        password: '',
        password_confirmation: '',
    });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.post('/reset-sandi');
    };

    if (!valid) {
        return (
            <>
                <Head title="Tautan Reset Tidak Valid" />
                <div className="hk-card p-7">
                    <div className="flex h-11 w-11 items-center justify-center rounded-2xl bg-rose-50 text-rose-600">
                        <ShieldAlert className="h-5 w-5" />
                    </div>
                    <h1 className="mt-4 text-xl font-extrabold text-slate-900">Tautan reset tidak valid</h1>
                    <p className="mt-2 text-sm leading-6 text-slate-500">
                        Tautan ini tidak ditemukan, sudah kedaluwarsa (lebih dari 60 menit), atau sudah pernah dipakai. Silakan minta
                        tautan baru untuk mengatur ulang kata sandi.
                    </p>
                    <Link href="/lupa-sandi" className="hk-btn hk-btn-primary mt-5 w-full">
                        Minta tautan baru
                    </Link>
                    <Link href="/masuk" className="hk-btn hk-btn-ghost mt-2 w-full">
                        <ArrowLeft className="h-4 w-4" /> Kembali ke halaman masuk
                    </Link>
                </div>
                <p className="mt-1 text-center text-xs text-slate-400">{site.tagline}</p>
            </>
        );
    }

    return (
        <>
            <Head title="Atur Ulang Kata Sandi" />
            <div className="hk-card p-7">
                <div className="flex h-11 w-11 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                    <KeyRound className="h-5 w-5" />
                </div>
                <h1 className="mt-4 text-xl font-extrabold text-slate-900">Buat kata sandi baru</h1>
                <p className="mt-1 text-sm leading-6 text-slate-500">
                    Atur kata sandi baru untuk akun <span className="font-semibold text-slate-700">{email || 'Anda'}</span>. Setelah
                    berhasil, Anda dapat langsung masuk dengan kata sandi tersebut.
                </p>

                <form onSubmit={submit} className="mt-5 space-y-4">
                    <Field label="Email akun">
                        <input type="email" value={email} readOnly className="hk-input bg-slate-50 text-slate-500" />
                    </Field>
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
                    <Field label="Ulangi kata sandi baru" error={form.errors.password_confirmation}>
                        <input
                            type="password"
                            autoComplete="new-password"
                            value={form.data.password_confirmation}
                            onChange={(event) => form.setData('password_confirmation', event.target.value)}
                            className="hk-input"
                            required
                        />
                    </Field>
                    {form.errors.token ? (
                        <p className="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700">
                            {form.errors.token}
                        </p>
                    ) : null}
                    <button type="submit" disabled={form.processing} className="hk-btn hk-btn-primary w-full">
                        <KeyRound className="h-4 w-4" />
                        {form.processing ? 'Menyimpan...' : 'Simpan kata sandi baru'}
                    </button>
                </form>

                <p className="mt-5 text-center text-xs text-slate-500">
                    Tautan sudah tidak berlaku?{' '}
                    <Link href="/lupa-sandi" className="font-semibold text-emerald-700 hover:underline">
                        Minta tautan baru
                    </Link>
                </p>
            </div>
            <p className="mt-4 text-center text-sm text-slate-500">
                <Link href="/masuk" className="inline-flex items-center gap-1.5 font-semibold text-emerald-700 hover:underline">
                    <ArrowLeft className="h-3.5 w-3.5" /> Kembali ke halaman masuk
                </Link>
            </p>
            <p className="mt-1 text-center text-xs text-slate-400">{site.tagline}</p>
        </>
    );
}
