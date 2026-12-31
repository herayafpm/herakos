import { Head, router, useForm } from '@inertiajs/react';
import { BellRing, KeyRound, LogOut, MonitorSmartphone, RefreshCw, Save, ShieldCheck, ShieldOff } from 'lucide-react';
import { Field, PageHeader, SectionCard } from '../Components/ui';

interface TwoFactorState {
    enabled: boolean;
    pending: boolean;
    secret: string | null;
    otpauth_uri: string | null;
    qr_data_uri: string | null;
    recovery_codes_remaining: number;
    recovery_codes: string[] | null;
}

interface SessionItem {
    id: string;
    device: string;
    ip_address: string | null;
    user_agent: string | null;
    last_activity: string;
    last_activity_label: string;
    current: boolean;
}

interface SessionState {
    enabled: boolean;
    items: SessionItem[];
}

interface Props {
    profile: { name: string; email: string; phone: string | null; role_label: string };
    pushPreferences: Record<string, boolean>;
    pushCategories: Record<string, string>;
    twoFactor: TwoFactorState | null;
    sessions: SessionState;
}

export default function Profile({ profile, pushPreferences, pushCategories, twoFactor, sessions }: Props) {
    const prefForm = useForm({ preferences: { ...pushPreferences } });
    const startForm = useForm({});
    const confirmForm = useForm({ code: '' });
    const disableForm = useForm({ password: '', code: '' });
    const regenForm = useForm({ password: '' });

    const startTwoFactor = (event: React.FormEvent) => {
        event.preventDefault();
        startForm.post('/profil/dua-faktor/mulai', { preserveScroll: true });
    };

    const confirmTwoFactor = (event: React.FormEvent) => {
        event.preventDefault();
        confirmForm.post('/profil/dua-faktor/konfirmasi', {
            preserveScroll: true,
            onSuccess: () => confirmForm.reset('code'),
        });
    };

    const disableTwoFactor = (event: React.FormEvent) => {
        event.preventDefault();
        disableForm.post('/profil/dua-faktor/nonaktifkan', {
            preserveScroll: true,
            onSuccess: () => disableForm.reset('password', 'code'),
        });
    };

    const regenerateRecoveryCodes = (event: React.FormEvent) => {
        event.preventDefault();
        regenForm.post('/profil/dua-faktor/kode-pemulihan', {
            preserveScroll: true,
            onSuccess: () => regenForm.reset('password'),
        });
    };

    const revokeSession = (session: SessionItem) => {
        if (confirm(`Keluarkan sesi ${session.device}${session.ip_address ? ` (${session.ip_address})` : ''}? Perangkat tersebut harus masuk kembali.`)) {
            router.delete(`/profil/sesi/${session.id}`, { preserveScroll: true });
        }
    };

    const revokeOtherSessions = () => {
        if (confirm('Keluarkan semua perangkat lain yang sedang masuk ke akun Anda? Sesi ini tetap aktif.')) {
            router.delete('/profil/sesi', { preserveScroll: true });
        }
    };

    const otherSessionsCount = sessions.items.filter((session) => !session.current).length;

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

            {twoFactor ? (
                <SectionCard
                    title="Verifikasi dua langkah (2FA)"
                    description="Lindungi akun owner dengan kode 6 digit dari aplikasi autentikator (Google Authenticator, Authy, Microsoft Authenticator, atau 1Password)."
                    className="mt-6"
                >
                    {twoFactor.recovery_codes && twoFactor.recovery_codes.length > 0 ? (
                        <div className="mb-5 rounded-2xl border border-amber-200 bg-amber-50 p-4">
                            <p className="text-sm font-bold text-amber-900">Simpan kode pemulihan berikut sekarang</p>
                            <p className="mt-1 text-xs leading-5 text-amber-800">
                                Kode ini hanya ditampilkan sekali dan masing-masing dapat dipakai satu kali bila Anda kehilangan akses ke aplikasi
                                autentikator. Simpan di tempat aman (pengelola kata sandi atau kertas tercetak).
                            </p>
                            <div className="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-4">
                                {twoFactor.recovery_codes.map((code) => (
                                    <span key={code} className="rounded-lg bg-white px-2.5 py-2 text-center font-mono text-sm font-semibold text-amber-900 ring-1 ring-amber-200">
                                        {code}
                                    </span>
                                ))}
                            </div>
                        </div>
                    ) : null}

                    {twoFactor.enabled ? (
                        <div className="space-y-5">
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-600/20">
                                    <ShieldCheck className="h-3.5 w-3.5" /> 2FA aktif
                                </span>
                                <span className="text-xs text-slate-500">{twoFactor.recovery_codes_remaining} kode pemulihan tersisa</span>
                            </div>
                            <p className="text-sm leading-6 text-slate-600">
                                Saat masuk sebagai owner, Anda diminta kata sandi lalu kode 6 digit dari aplikasi autentikator (atau kode pemulihan).
                            </p>
                            <div className="grid gap-4 lg:grid-cols-2">
                                <form onSubmit={regenerateRecoveryCodes} className="space-y-3 rounded-xl border border-slate-200 p-4">
                                    <p className="flex items-center gap-1.5 text-sm font-bold text-slate-900">
                                        <RefreshCw className="h-4 w-4 text-emerald-600" /> Buat ulang kode pemulihan
                                    </p>
                                    <Field label="Kata sandi saat ini" error={regenForm.errors.password}>
                                        <input
                                            type="password"
                                            autoComplete="current-password"
                                            value={regenForm.data.password}
                                            onChange={(event) => regenForm.setData('password', event.target.value)}
                                            className="hk-input"
                                            required
                                        />
                                    </Field>
                                    <button type="submit" disabled={regenForm.processing} className="hk-btn hk-btn-secondary w-full">
                                        {regenForm.processing ? 'Memproses...' : 'Buat kode pemulihan baru'}
                                    </button>
                                </form>

                                <form onSubmit={disableTwoFactor} className="space-y-3 rounded-xl border border-rose-200 bg-rose-50/40 p-4">
                                    <p className="flex items-center gap-1.5 text-sm font-bold text-rose-800">
                                        <ShieldOff className="h-4 w-4" /> Nonaktifkan 2FA
                                    </p>
                                    <Field label="Kata sandi saat ini" error={disableForm.errors.password}>
                                        <input
                                            type="password"
                                            autoComplete="current-password"
                                            value={disableForm.data.password}
                                            onChange={(event) => disableForm.setData('password', event.target.value)}
                                            className="hk-input"
                                            required
                                        />
                                    </Field>
                                    <Field label="Kode autentikator / kode pemulihan" error={disableForm.errors.code}>
                                        <input
                                            value={disableForm.data.code}
                                            onChange={(event) => disableForm.setData('code', event.target.value)}
                                            className="hk-input font-mono"
                                            placeholder="000000"
                                            maxLength={32}
                                            required
                                        />
                                    </Field>
                                    <button type="submit" disabled={disableForm.processing} className="hk-btn hk-btn-danger w-full">
                                        {disableForm.processing ? 'Memproses...' : 'Nonaktifkan verifikasi dua langkah'}
                                    </button>
                                </form>
                            </div>
                        </div>
                    ) : twoFactor.pending ? (
                        <div className="grid gap-6 lg:grid-cols-12">
                            <div className="lg:col-span-5">
                                <div className="rounded-2xl border border-slate-200 bg-white p-4 text-center">
                                    {twoFactor.qr_data_uri ? (
                                        <img src={twoFactor.qr_data_uri} alt="Kode QR verifikasi dua langkah" className="mx-auto h-52 w-52" />
                                    ) : null}
                                    <p className="mt-2 text-xs text-slate-500">Pindai dengan aplikasi autentikator.</p>
                                </div>
                            </div>
                            <div className="space-y-4 lg:col-span-7">
                                <ol className="list-decimal space-y-1.5 pl-5 text-sm leading-6 text-slate-600">
                                    <li>Buka aplikasi autentikator di ponsel → pilih tambah akun → pindai kode QR.</li>
                                    <li>Bila tidak dapat memindai, masukkan kunci manual berikut:</li>
                                </ol>
                                <div className="rounded-xl bg-slate-900 px-4 py-3 font-mono text-sm font-semibold break-all text-emerald-300 select-all">
                                    {twoFactor.secret}
                                </div>
                                <p className="text-xs text-slate-500">
                                    Atau buka tautan ini di perangkat yang memiliki aplikasi autentikator:{' '}
                                    <a href={twoFactor.otpauth_uri ?? '#'} className="font-mono text-emerald-700 underline break-all">
                                        otpauth://
                                    </a>
                                </p>
                                <form onSubmit={confirmTwoFactor} className="space-y-3 rounded-xl border border-emerald-200 bg-emerald-50/60 p-4">
                                    <Field label="Kode 6 digit dari aplikasi autentikator" error={confirmForm.errors.code}>
                                        <input
                                            inputMode="numeric"
                                            autoComplete="one-time-code"
                                            value={confirmForm.data.code}
                                            onChange={(event) => confirmForm.setData('code', event.target.value)}
                                            className="hk-input text-center font-mono text-lg tracking-[0.3em]"
                                            placeholder="000000"
                                            maxLength={6}
                                            required
                                        />
                                    </Field>
                                    <button type="submit" disabled={confirmForm.processing} className="hk-btn hk-btn-primary w-full">
                                        <ShieldCheck className="h-4 w-4" />
                                        {confirmForm.processing ? 'Memverifikasi...' : 'Verifikasi & aktifkan 2FA'}
                                    </button>
                                </form>
                            </div>
                        </div>
                    ) : (
                        <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <p className="text-sm leading-6 text-slate-600">
                                Verifikasi dua langkah belum aktif. Setelah diaktifkan, setiap login owner memerlukan kata sandi dan kode dari
                                aplikasi autentikator. Anda juga akan mendapatkan 8 kode pemulihan sekali pakai.
                            </p>
                            <form onSubmit={startTwoFactor} className="shrink-0">
                                <button type="submit" disabled={startForm.processing} className="hk-btn hk-btn-primary">
                                    <KeyRound className="h-4 w-4" />
                                    {startForm.processing ? 'Menyiapkan...' : 'Aktifkan verifikasi dua langkah'}
                                </button>
                            </form>
                        </div>
                    )}
                </SectionCard>
            ) : null}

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

            <SectionCard
                title="Perangkat & sesi login"
                description="Daftar perangkat yang sedang masuk ke akun Anda. Keluarkan sesi yang tidak Anda kenali."
                className="mt-6"
                action={
                    sessions.enabled && otherSessionsCount > 0 ? (
                        <button type="button" onClick={revokeOtherSessions} className="hk-btn hk-btn-secondary hk-btn-sm text-rose-600">
                            <LogOut className="h-3.5 w-3.5" /> Keluarkan semua perangkat lain
                        </button>
                    ) : undefined
                }
                bodyClassName="p-0"
            >
                {!sessions.enabled ? (
                    <p className="px-5 py-5 text-sm leading-6 text-slate-500">
                        Manajemen sesi perangkat memerlukan <span className="font-mono text-xs">SESSION_DRIVER=database</span> pada konfigurasi server. Hubungi pengelola
                        server untuk mengaktifkannya.
                    </p>
                ) : sessions.items.length === 0 ? (
                    <p className="px-5 py-5 text-sm text-slate-500">Belum ada data sesi aktif.</p>
                ) : (
                    <ul className="divide-y divide-slate-100">
                        {sessions.items.map((session) => (
                            <li key={session.id} className="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                                <div className="flex min-w-0 items-start gap-3">
                                    <div
                                        className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ${
                                            session.current ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-500'
                                        }`}
                                    >
                                        <MonitorSmartphone className="h-5 w-5" />
                                    </div>
                                    <div className="min-w-0">
                                        <p className="flex flex-wrap items-center gap-2 text-sm font-bold text-slate-900">
                                            {session.device}
                                            {session.current ? (
                                                <span className="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-emerald-600/20 ring-inset">
                                                    Sesi ini
                                                </span>
                                            ) : null}
                                        </p>
                                        <p className="mt-0.5 text-xs text-slate-500">
                                            {session.ip_address ? `IP ${session.ip_address} · ` : ''}
                                            Terakhir aktif {session.last_activity} ({session.last_activity_label})
                                        </p>
                                        {session.user_agent ? (
                                            <p className="mt-0.5 truncate text-[11px] text-slate-400" title={session.user_agent}>
                                                {session.user_agent}
                                            </p>
                                        ) : null}
                                    </div>
                                </div>
                                {session.current ? (
                                    <span className="shrink-0 text-xs font-medium text-emerald-700">Sedang digunakan</span>
                                ) : (
                                    <button type="button" onClick={() => revokeSession(session)} className="hk-btn hk-btn-secondary hk-btn-sm shrink-0 text-rose-600">
                                        <LogOut className="h-3.5 w-3.5" /> Keluarkan
                                    </button>
                                )}
                            </li>
                        ))}
                    </ul>
                )}
            </SectionCard>
        </>
    );
}
