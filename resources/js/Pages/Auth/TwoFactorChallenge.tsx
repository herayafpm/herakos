import { Head, Link, useForm } from '@inertiajs/react';
import { KeyRound, ShieldCheck } from 'lucide-react';
import { Field } from '../../Components/ui';

export default function TwoFactorChallenge({ email }: { email: string }) {
    const form = useForm({ code: '' });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.post('/masuk/dua-faktor', { onFinish: () => form.reset('code') });
    };

    return (
        <>
            <Head title="Verifikasi Dua Langkah" />
            <div className="hk-card p-7">
                <div className="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                    <ShieldCheck className="h-5 w-5" />
                </div>
                <h1 className="mt-4 text-xl font-extrabold text-slate-900">Verifikasi dua langkah</h1>
                <p className="mt-1 text-sm text-slate-500">
                    Masukkan kode 6 digit dari aplikasi autentikator untuk akun <span className="font-semibold text-slate-700">{email}</span>.
                </p>

                <form onSubmit={submit} className="mt-5 space-y-4">
                    <Field
                        label="Kode autentikator atau kode pemulihan"
                        error={form.errors.code}
                        hint="Kode autentikator berganti setiap 30 detik. Bila kehilangan perangkat, gunakan salah satu kode pemulihan (format XXXXX-XXXXX)."
                    >
                        <input
                            type="text"
                            inputMode="text"
                            autoComplete="one-time-code"
                            autoFocus
                            value={form.data.code}
                            onChange={(event) => form.setData('code', event.target.value)}
                            className="hk-input text-center font-mono text-lg tracking-[0.2em]"
                            placeholder="000000"
                            maxLength={32}
                            required
                        />
                    </Field>
                    <button type="submit" disabled={form.processing} className="hk-btn hk-btn-primary w-full">
                        <KeyRound className="h-4 w-4" />
                        {form.processing ? 'Memverifikasi...' : 'Verifikasi & masuk'}
                    </button>
                </form>

                <p className="mt-5 text-center text-xs text-slate-500">
                    <Link href="/masuk" className="font-semibold text-emerald-700 hover:underline">
                        Batalkan dan kembali ke halaman masuk
                    </Link>
                </p>
            </div>
        </>
    );
}
