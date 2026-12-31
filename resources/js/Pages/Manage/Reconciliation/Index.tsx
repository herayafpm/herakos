import { Head, Link, router, useForm } from '@inertiajs/react';
import { AlertTriangle, CheckCircle2, Download, HelpCircle, Landmark, RefreshCw, Upload } from 'lucide-react';
import { useState } from 'react';
import { Badge, EmptyState, Field, PageHeader, SectionCard, StatCard, formatDate, formatDateTime, formatRupiah } from '../../../Components/ui';

interface Suggestion {
    invoice_id: number;
    invoice_number: string;
    property: string | null;
    tenant: string | null;
    unit: string | null;
    remaining: number;
    due_date: string;
    installment_id: number | null;
    installment_no: number | null;
    has_pending: boolean;
}

interface MutationRow {
    id: number;
    mutation_date: string;
    amount: number;
    bank_name: string | null;
    method: string;
    method_label: string;
    description: string | null;
    reference: string | null;
    status: string;
    status_label: string;
    status_color: string;
    property_id: number | null;
    property: string | null;
    invoice_id: number | null;
    invoice_number: string | null;
    payment_id: number | null;
    matched_by: string | null;
    matched_at: string | null;
    note: string | null;
    suggestions: Suggestion[];
}

interface Summary {
    unmatched_count: number;
    unmatched_amount: number;
    matched_count: number;
    matched_amount: number;
    ignored_count: number;
}

interface Result {
    total: number;
    imported: number;
    skipped: number;
    matched: number;
    errors: { row: number; message: string }[];
    error_count: number;
}

interface Option {
    id: number;
    name: string;
}

interface Props {
    mutations: MutationRow[];
    summary: Summary;
    properties: Option[];
    filters: { status: string; property_id: number | null };
    result: Result | null;
}

export default function ReconciliationIndex({ mutations, summary, properties, filters, result }: Props) {
    const [fileInputKey, setFileInputKey] = useState(0);
    const form = useForm({ file: null as File | null });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.transform((data) => ({ ...data, file: data.file ?? undefined }));
        form.post('/manage/rekonsiliasi/impor', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                form.reset('file');
                setFileInputKey((value) => value + 1);
            },
        });
    };

    const applyFilter = (next: Partial<Props['filters']>) => {
        const merged = { ...filters, ...next };
        router.get(
            '/manage/rekonsiliasi',
            {
                status: merged.status || undefined,
                property_id: merged.property_id || undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const matchAll = () => {
        router.post('/manage/rekonsiliasi/cocokkan-semua', {}, { preserveScroll: true });
    };

    const matchOne = (mutation: MutationRow) => {
        router.post(`/manage/rekonsiliasi/${mutation.id}/cocokkan`, {}, { preserveScroll: true });
    };

    const ignore = (mutation: MutationRow) => {
        if (confirm('Tandai mutasi ini diabaikan? Mutasi tidak akan dicocokkan otomatis lagi.')) {
            router.post(`/manage/rekonsiliasi/${mutation.id}/abaikan`, {}, { preserveScroll: true });
        }
    };

    return (
        <>
            <Head title="Rekonsiliasi Mutasi" />
            <PageHeader
                title="Rekonsiliasi Mutasi Bank & QRIS"
                description="Impor mutasi rekening masuk, lalu cocokkan otomatis dengan tagihan atau bukti pembayaran yang menunggu verifikasi."
            >
                <button type="button" onClick={matchAll} disabled={summary.unmatched_count === 0} className="hk-btn hk-btn-primary">
                    <RefreshCw className="h-4 w-4" /> Cocokkan semua otomatis
                </button>
            </PageHeader>

            <div className="mb-6 rounded-2xl border border-sky-200 bg-sky-50 px-4 py-3.5 text-sm leading-6 text-sky-900">
                <p className="font-semibold">Cara kerja pencocokan otomatis</p>
                <p className="mt-0.5 text-xs leading-5 text-sky-800">
                    Sistem mencari tagihan belum lunas (atau cicilan) dengan sisa yang <b>sama persis</b> dengan nominal mutasi. Bila hanya ada satu kandidat, atau
                    keterangan mutasi menyebut nomor tagihan/nama penghuni, mutasi langsung dicocokkan: bukti pembayaran pending diverifikasi, atau dibuat pembayaran
                    terverifikasi. Bila ada beberapa kandidat yang sama kuat, mutasi dibiarkan <b>Belum cocok</b> beserta saran tagihannya.
                </p>
            </div>

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard label="Belum cocok" value={summary.unmatched_count} hint={formatRupiah(summary.unmatched_amount)} color="amber" icon={<HelpCircle className="h-5 w-5" />} />
                <StatCard label="Tercocokkan" value={summary.matched_count} hint={formatRupiah(summary.matched_amount)} color="emerald" icon={<CheckCircle2 className="h-5 w-5" />} />
                <StatCard label="Diabaikan" value={summary.ignored_count} hint="Tidak dicocokkan" color="slate" icon={<AlertTriangle className="h-5 w-5" />} />
                <StatCard label="Total mutasi" value={summary.matched_count + summary.unmatched_count + summary.ignored_count} hint="Tersimpan di Herakos" color="sky" icon={<Landmark className="h-5 w-5" />} />
            </div>

            {result ? (
                <div className="mt-6 space-y-4">
                    <div className="grid gap-4 sm:grid-cols-4">
                        <StatCard label="Baris diproses" value={result.total} color="slate" icon={<Landmark className="h-5 w-5" />} />
                        <StatCard label="Berhasil diimpor" value={result.imported} color="emerald" icon={<CheckCircle2 className="h-5 w-5" />} />
                        <StatCard label="Otomatis tercocokkan" value={result.matched} color="emerald" icon={<RefreshCw className="h-5 w-5" />} />
                        <StatCard label="Dilewati / gagal" value={result.skipped} color={result.skipped > 0 ? 'amber' : 'slate'} icon={<AlertTriangle className="h-5 w-5" />} />
                    </div>
                    {result.errors.length > 0 ? (
                        <SectionCard title="Rincian baris yang dilewati" description="Perbaiki baris terkait di berkas lalu unggah ulang hanya baris tersebut." bodyClassName="p-0">
                            <div className="overflow-x-auto">
                                <table className="min-w-full divide-y divide-slate-100">
                                    <thead className="bg-slate-50/70">
                                        <tr>
                                            <th className="hk-th w-24">Baris</th>
                                            <th className="hk-th">Pesan</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {result.errors.map((error, index) => (
                                            <tr key={`${error.row}-${index}`}>
                                                <td className="hk-td font-mono text-xs">Baris {error.row}</td>
                                                <td className="hk-td text-sm text-slate-700">{error.message}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                            {result.error_count > result.errors.length ? (
                                <p className="border-t border-slate-100 px-5 py-3 text-xs text-slate-500">
                                    Menampilkan {result.errors.length} dari {result.error_count} baris yang dilewati.
                                </p>
                            ) : null}
                        </SectionCard>
                    ) : null}
                </div>
            ) : null}

            <div className="mt-6 grid gap-6 lg:grid-cols-12">
                <div className="min-w-0 space-y-6 lg:col-span-4">
                    <SectionCard title="Impor mutasi" description="CSV/TXT atau XLSX, maks. 5 MB dan 2.000 baris.">
                        <form onSubmit={submit} className="space-y-4">
                            <Field label="Berkas mutasi" error={form.errors.file} hint="Kolom wajib: tanggal dan nominal. Kolom opsional: keterangan, referensi, bank, metode, properti.">
                                <input
                                    key={fileInputKey}
                                    type="file"
                                    accept=".csv,.txt,.xlsx"
                                    onChange={(event) => form.setData('file', event.target.files?.[0] ?? null)}
                                    className="hk-input p-2 text-xs"
                                    required
                                />
                            </Field>
                            <div className="flex flex-wrap gap-2">
                                <a href="/manage/rekonsiliasi/template/csv" className="hk-btn hk-btn-secondary hk-btn-sm">
                                    <Download className="h-3.5 w-3.5" /> Template CSV
                                </a>
                                <a href="/manage/rekonsiliasi/template/xlsx" className="hk-btn hk-btn-secondary hk-btn-sm">
                                    <Download className="h-3.5 w-3.5" /> Template XLSX
                                </a>
                            </div>
                            <button type="submit" disabled={form.processing} className="hk-btn hk-btn-primary w-full">
                                <Upload className="h-4 w-4" /> {form.processing ? 'Mengimpor...' : 'Impor & cocokkan otomatis'}
                            </button>
                        </form>
                    </SectionCard>

                    <SectionCard title="Format kolom mutasi" bodyClassName="p-0">
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-slate-100">
                                <thead className="bg-slate-50/70">
                                    <tr>
                                        <th className="hk-th">Kolom</th>
                                        <th className="hk-th">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {[
                                        ['tanggal', 'Wajib. Tanggal mutasi (YYYY-MM-DD / DD/MM/YYYY).'],
                                        ['nominal', 'Wajib. Nominal masuk > 0; boleh 1.500.000 atau Rp 1.500.000.'],
                                        ['keterangan', 'Opsional. Berita transfer; dipakai untuk mencocokkan nama penghuni/no. tagihan.'],
                                        ['referensi', 'Opsional. Nomor referensi transaksi bank.'],
                                        ['bank', 'Opsional. Nama bank/e-wallet.'],
                                        ['metode', 'Opsional: transfer, qris, atau tunai (default transfer; otomatis QRIS bila keterangan mengandung "QRIS").'],
                                        ['properti', 'Opsional. Nama/slug properti untuk membatasi pencocokan (kosong = semua properti yang Anda kelola).'],
                                    ].map(([column, hint]) => (
                                        <tr key={column}>
                                            <td className="hk-td font-mono text-xs font-semibold whitespace-nowrap text-slate-900">{column}</td>
                                            <td className="hk-td text-xs leading-5 text-slate-600">{hint}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </SectionCard>
                </div>

                <div className="min-w-0 lg:col-span-8">
                    <SectionCard title="Daftar mutasi" description="Mutasi terbaru (maks. 200). Klik Cocokkan otomatis untuk mencoba ulang." bodyClassName="p-0">
                        <div className="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-2">
                            <Field label="Status">
                                <select value={filters.status} onChange={(event) => applyFilter({ status: event.target.value })} className="hk-input">
                                    <option value="">Semua status</option>
                                    <option value="unmatched">Belum cocok</option>
                                    <option value="matched">Tercocokkan</option>
                                    <option value="ignored">Diabaikan</option>
                                </select>
                            </Field>
                            <Field label="Properti">
                                <select
                                    value={filters.property_id ?? ''}
                                    onChange={(event) => applyFilter({ property_id: event.target.value ? Number(event.target.value) : null })}
                                    className="hk-input"
                                >
                                    <option value="">Semua properti</option>
                                    {properties.map((property) => (
                                        <option key={property.id} value={property.id}>
                                            {property.name}
                                        </option>
                                    ))}
                                </select>
                            </Field>
                        </div>

                        {mutations.length === 0 ? (
                            <EmptyState
                                title="Belum ada mutasi"
                                description="Unggah berkas mutasi rekening/QRIS untuk mulai mencocokkan pembayaran masuk dengan tagihan."
                            />
                        ) : (
                            <ul className="divide-y divide-slate-100">
                                {mutations.map((mutation) => (
                                    <li key={mutation.id} className="px-4 py-4 sm:px-5">
                                        <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                            <div className="min-w-0 flex-1">
                                                <div className="flex flex-wrap items-center gap-2">
                                                    <p className="text-sm font-extrabold text-slate-900">{formatRupiah(mutation.amount)}</p>
                                                    <Badge color={mutation.status_color}>{mutation.status_label}</Badge>
                                                    <span className="text-xs text-slate-500">
                                                        {formatDate(mutation.mutation_date)} · {mutation.method_label}
                                                        {mutation.bank_name ? ` · ${mutation.bank_name}` : ''}
                                                    </span>
                                                </div>
                                                {mutation.description ? <p className="mt-1 text-sm text-slate-700">{mutation.description}</p> : null}
                                                <p className="mt-1 text-xs text-slate-500">
                                                    {mutation.property ? `${mutation.property} · ` : ''}
                                                    {mutation.reference ? `Ref: ${mutation.reference}` : 'Tanpa referensi'}
                                                </p>

                                                {mutation.status === 'matched' && mutation.invoice_id ? (
                                                    <p className="mt-2 rounded-lg bg-emerald-50 px-3 py-2 text-xs text-emerald-800">
                                                        Tercocokkan dengan tagihan{' '}
                                                        <Link href={`/manage/tagihan/${mutation.invoice_id}`} className="font-semibold underline">
                                                            {mutation.invoice_number}
                                                        </Link>
                                                        {mutation.payment_id ? ` · pembayaran #${mutation.payment_id}` : ''}
                                                        {mutation.matched_at ? ` · ${formatDateTime(mutation.matched_at)}` : ''}
                                                        {mutation.matched_by ? ` oleh ${mutation.matched_by}` : ''}
                                                    </p>
                                                ) : null}

                                                {mutation.note ? (
                                                    <p className={`mt-2 rounded-lg px-3 py-2 text-xs ${mutation.status === 'ignored' ? 'bg-slate-50 text-slate-500' : 'bg-amber-50 text-amber-800'}`}>
                                                        {mutation.note}
                                                    </p>
                                                ) : null}

                                                {mutation.status === 'unmatched' && mutation.suggestions.length > 0 ? (
                                                    <div className="mt-2 rounded-xl border border-slate-200 p-3">
                                                        <p className="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">Saran tagihan dengan sisa yang sama</p>
                                                        <ul className="mt-1.5 space-y-1">
                                                            {mutation.suggestions.map((suggestion) => (
                                                                <li key={`${suggestion.invoice_id}-${suggestion.installment_id ?? 'full'}`} className="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600">
                                                                    <span>
                                                                        <Link href={`/manage/tagihan/${suggestion.invoice_id}`} className="font-mono font-semibold text-emerald-700 hover:underline">
                                                                            {suggestion.invoice_number}
                                                                        </Link>{' '}
                                                                        · {suggestion.tenant ?? '-'} · {suggestion.unit ?? '-'}
                                                                        {suggestion.installment_no ? ` · Cicilan ke-${suggestion.installment_no}` : ''}
                                                                        {suggestion.has_pending ? ' · ada bukti pending' : ''} · jatuh tempo {formatDate(suggestion.due_date)}
                                                                    </span>
                                                                    <span className="font-semibold text-slate-800">{formatRupiah(suggestion.remaining)}</span>
                                                                </li>
                                                            ))}
                                                        </ul>
                                                    </div>
                                                ) : null}
                                            </div>

                                            {mutation.status === 'unmatched' ? (
                                                <div className="flex shrink-0 flex-wrap gap-2 sm:flex-col">
                                                    <button type="button" onClick={() => matchOne(mutation)} className="hk-btn hk-btn-primary hk-btn-sm">
                                                        <RefreshCw className="h-3.5 w-3.5" /> Cocokkan otomatis
                                                    </button>
                                                    <button type="button" onClick={() => ignore(mutation)} className="hk-btn hk-btn-secondary hk-btn-sm">
                                                        Abaikan
                                                    </button>
                                                </div>
                                            ) : null}
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </SectionCard>
                </div>
            </div>
        </>
    );
}
