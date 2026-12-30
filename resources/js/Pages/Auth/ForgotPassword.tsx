import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, MailCheck, Send } from 'lucide-react';
import { Field } from '../../Components/ui';
import type { PageProps } from '../../types';

export default function ForgotPassword({ status }: { status?: string | null }) {
    const { site } = usePage<PageProps>().props;
    const form = useForm({ email: '' });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.post('/lupa-sandi');
    };

    return (
        <>
            <Head title="Lupa Kata Sandi" />
            <div className="hk-card p-7">
                <div className="flex h-11 w-11 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                    <MailCheck className="h-5 w-5" />
                </div>
                <h1 className="mt-4 text-xl font-extrabold text-slate-900">Lupa kata sandi?</h1>
                <p className="mt-1 text-sm leading-6 text-slate-500">
                    Masukkan email akun Anda. Kami akan mengirim tautan untuk membuat kata sandi baru. Tautan berlaku 60 menit dan hanya
                    dapat dipakai sekali.
                </p>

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
                    <button type="submit" disabled={form.processing} className="hk-btn hk-btn-primary w-full">
                        <Send className="h-4 w-4" />
                        {form.processing ? 'Mengirim...' : 'Kirim tautan reset'}
                    </button>
                </form>

                <p className="mt-5 text-center text-xs leading-5 text-slate-500">
                    Hanya akun yang sudah aktif yang dapat direset. Akun staf/penghuni yang belum aktif perlu undangan ulang dari
                    pengelola.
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
