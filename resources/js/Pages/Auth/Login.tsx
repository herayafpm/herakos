import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { LogIn } from 'lucide-react';
import { Field } from '../../Components/ui';
import type { PageProps } from '../../types';

export default function Login({ status }: { status?: string | null }) {
    const { site } = usePage<PageProps>().props;
    const form = useForm({ email: '', password: '', remember: false as boolean });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.post('/masuk', { onFinish: () => form.reset('password') });
    };

    return (
        <>
            <Head title="Masuk" />
            <div className="hk-card p-7">
                <h1 className="text-xl font-extrabold text-slate-900">Masuk ke akun Anda</h1>
                <p className="mt-1 text-sm text-slate-500">Kelola properti, tagihan, dan pembayaran dari satu tempat.</p>

                {status ? (
                    <div className="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                        {status}
                    </div>
                ) : null}

                <form onSubmit={submit} className="mt-5 space-y-4">
                    <Field label="Email" error={form.errors.email}>
                        <input
                            type="email"
                            autoFocus
                            autoComplete="username"
                            value={form.data.email}
                            onChange={(event) => form.setData('email', event.target.value)}
                            className="hk-input"
                            placeholder="nama@email.com"
                            required
                        />
                    </Field>
                    <Field label="Kata sandi" error={form.errors.password}>
                        <input
                            type="password"
                            autoComplete="current-password"
                            value={form.data.password}
                            onChange={(event) => form.setData('password', event.target.value)}
                            className="hk-input"
                            placeholder="••••••••"
                            required
                        />
                    </Field>
                    <div className="-mt-2 text-right">
                        <Link href="/lupa-sandi" className="text-xs font-semibold text-emerald-700 hover:underline">
                            Lupa kata sandi?
                        </Link>
                    </div>
                    <label className="flex items-center gap-2 text-sm text-slate-600">
                        <input
                            type="checkbox"
                            checked={form.data.remember}
                            onChange={(event) => form.setData('remember', event.target.checked)}
                            className="h-4 w-4 rounded border-slate-300 text-emerald-600"
                        />
                        Ingat saya di perangkat ini
                    </label>
                    <button type="submit" disabled={form.processing} className="hk-btn hk-btn-primary w-full">
                        <LogIn className="h-4 w-4" />
                        {form.processing ? 'Memproses...' : 'Masuk'}
                    </button>
                </form>

                <p className="mt-5 text-center text-xs text-slate-500">
                    Penghuni dengan akun portal juga dapat masuk melalui halaman ini.
                </p>
                <p className="mt-2 text-center text-xs text-slate-500">
                    Belum punya akun pengelola?{' '}
                    <Link href="/daftar" className="font-semibold text-emerald-700 hover:underline">
                        Daftarkan bisnis kos Anda — gratis 14 hari
                    </Link>
                </p>

                {import.meta.env.DEV ? (
                    <div className="mt-5 rounded-xl bg-slate-50 p-4 text-xs leading-6 text-slate-500">
                        <p className="font-semibold text-slate-700">Akun demo (lokal)</p>
                        <p>Owner: <span className="font-mono">owner@herakos.test</span> / <span className="font-mono">password</span></p>
                        <p>Staf: <span className="font-mono">operasional@herakos.test</span> atau <span className="font-mono">keuangan@herakos.test</span> / <span className="font-mono">password</span></p>
                        <p>Penghuni: <span className="font-mono">penghuni@herakos.test</span> / <span className="font-mono">password</span></p>
                        <p>Admin platform: <span className="font-mono">platform@herakos.test</span> / <span className="font-mono">password</span></p>
                    </div>
                ) : null}
            </div>
            <p className="mt-4 text-center text-sm text-slate-500">
                Ingin menyewa? <Link href="/properti" className="font-semibold text-emerald-700 hover:underline">Lihat properti tersedia</Link>
            </p>
            <p className="mt-1 text-center text-xs text-slate-400">{site.tagline}</p>
        </>
    );
}
