import { Head, useForm } from '@inertiajs/react';
import { AlertTriangle, CheckCircle2, Download, FileSpreadsheet, Upload } from 'lucide-react';
import { useState } from 'react';
import { Badge, Field, PageHeader, SectionCard, StatCard } from '../../../Components/ui';

interface ImportColumn {
    key: string;
    label: string;
    required: boolean;
    hint: string;
    example: string;
}

interface ImportType {
    key: string;
    label: string;
    description: string;
    columns: ImportColumn[];
}

interface ImportResult {
    type: string;
    label: string;
    total: number;
    imported: number;
    skipped: number;
    errors: { row: number; message: string }[];
    error_count: number;
}

interface Props {
    types: ImportType[];
    result: ImportResult | null;
}

export default function ImportIndex({ types, result }: Props) {
    const [activeKey, setActiveKey] = useState(types[0]?.key ?? 'units');
    const [fileInputKey, setFileInputKey] = useState(0);
    const active = types.find((type) => type.key === activeKey) ?? types[0];

    const form = useForm({
        type: activeKey,
        file: null as File | null,
    });

    const selectType = (key: string) => {
        setActiveKey(key);
        form.setData('type', key);
        form.clearErrors();
    };

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.transform((data) => ({ ...data, file: data.file ?? undefined }));
        form.post('/manage/impor', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                form.reset('file');
                setFileInputKey((value) => value + 1);
            },
        });
    };

    return (
        <>
            <Head title="Impor Data Awal" />
            <PageHeader
                title="Impor Data Awal"
                description="Migrasikan data unit, penghuni, kontrak, dan riwayat pembayaran/saldo awal dari spreadsheet CSV atau Excel (XLSX) ke Herakos."
            />

            <div className="mb-6 rounded-2xl border border-sky-200 bg-sky-50 px-4 py-3.5 text-sm leading-6 text-sky-900">
                <p className="font-semibold">Khusus owner · data properti harus sudah ada</p>
                <p className="mt-0.5 text-xs leading-5 text-sky-800">
                    Unduh template, isi satu baris per data (jangan ubah baris header), lalu unggah kembali. Baris yang bermasalah dilewati dan
                    dilaporkan tanpa membatalkan baris lainnya. Impor tidak mengirim email/notifikasi ke penghuni; gunakan menu Penghuni untuk
                    mengirim undangan portal setelah data masuk.
                </p>
            </div>

            <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                {types.map((type) => {
                    const isActive = type.key === active?.key;
                    return (
                        <button
                            key={type.key}
                            type="button"
                            onClick={() => selectType(type.key)}
                            className={`rounded-2xl border p-4 text-left transition ${
                                isActive ? 'border-emerald-500 bg-emerald-50/70 ring-2 ring-emerald-500/20' : 'border-slate-200 bg-white hover:border-emerald-300'
                            }`}
                        >
                            <div className="flex items-center gap-2">
                                <span className={`flex h-9 w-9 items-center justify-center rounded-xl ${isActive ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-500'}`}>
                                    <FileSpreadsheet className="h-4 w-4" />
                                </span>
                                <div>
                                    <p className="text-sm font-bold text-slate-900">{type.label}</p>
                                    <p className="text-[11px] text-slate-500">{type.columns.length} kolom</p>
                                </div>
                            </div>
                            <p className="mt-3 text-xs leading-5 text-slate-600">{type.description}</p>
                        </button>
                    );
                })}
            </div>

            {result ? (
                <div className="mt-6 space-y-4">
                    <div className="grid gap-4 sm:grid-cols-3">
                        <StatCard label="Total baris" value={result.total} hint={`Jenis: ${result.label}`} color="slate" icon={<FileSpreadsheet className="h-5 w-5" />} />
                        <StatCard label="Berhasil diimpor" value={result.imported} hint="Tersimpan ke database" color="emerald" icon={<CheckCircle2 className="h-5 w-5" />} />
                        <StatCard label="Dilewati / gagal" value={result.skipped} hint="Lihat rincian di bawah" color={result.skipped > 0 ? 'amber' : 'slate'} icon={<AlertTriangle className="h-5 w-5" />} />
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
                <div className="min-w-0 space-y-6 lg:col-span-5">
                    <SectionCard title={`Unggah data ${active?.label ?? ''}`} description="Berkas CSV (pemisah ; atau ,) atau XLSX, maksimal 5 MB dan 2.000 baris data.">
                        <form onSubmit={submit} className="space-y-4">
                            <Field label="Jenis data">
                                <select value={activeKey} onChange={(event) => selectType(event.target.value)} className="hk-input">
                                    {types.map((type) => (
                                        <option key={type.key} value={type.key}>
                                            {type.label}
                                        </option>
                                    ))}
                                </select>
                            </Field>

                            <Field label="Berkas impor" error={form.errors.file ?? form.errors.type} hint="Baris pertama harus berisi nama kolom sesuai template.">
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
                                <a href={`/manage/impor/template/${activeKey}/csv`} className="hk-btn hk-btn-secondary hk-btn-sm">
                                    <Download className="h-3.5 w-3.5" /> Template CSV
                                </a>
                                <a href={`/manage/impor/template/${activeKey}/xlsx`} className="hk-btn hk-btn-secondary hk-btn-sm">
                                    <Download className="h-3.5 w-3.5" /> Template XLSX
                                </a>
                            </div>

                            <button type="submit" disabled={form.processing} className="hk-btn hk-btn-primary w-full">
                                <Upload className="h-4 w-4" /> {form.processing ? 'Mengimpor...' : `Impor ${active?.label ?? 'data'}`}
                            </button>
                        </form>
                    </SectionCard>

                    <SectionCard title="Tips agar impor lancar">
                        <ul className="list-disc space-y-1.5 pl-5 text-sm leading-6 text-slate-600">
                            <li>Nama properti harus sama persis (tidak peka huruf besar/kecil) dengan nama atau slug properti di Herakos.</li>
                            <li>Urutan yang disarankan: impor <b>Unit</b> → <b>Penghuni</b> → <b>Kontrak</b> → <b>Pembayaran / Saldo Awal</b>.</li>
                            <li>Format tanggal yang diterima: <span className="font-mono text-xs">YYYY-MM-DD</span> atau <span className="font-mono text-xs">DD/MM/YYYY</span>; tanggal bayar boleh ditambah jam <span className="font-mono text-xs">HH:MM</span>.</li>
                            <li>Angka boleh memakai titik ribuan (mis. <span className="font-mono text-xs">1.500.000</span>) atau angka biasa.</li>
                            <li>Kontrak aktif otomatis membuat tagihan pertama; kontrak yang bentrok dengan kontrak aktif lain pada unit yang sama dilewati.</li>
                            <li>Impor pembayaran mencocokkan <b>nomor tagihan</b> yang sudah ada; pembayaran terverifikasi langsung mengurangi sisa tagihan/cicilan dan tidak mengirim notifikasi.</li>
                        </ul>
                    </SectionCard>
                </div>

                <div className="min-w-0 lg:col-span-7">
                    <SectionCard title={`Format kolom: ${active?.label ?? ''}`} description="Nama kolom di baris pertama berkas (tidak peka huruf besar/kecil; spasi/tanda hubung diganti garis bawah)." bodyClassName="p-0">
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-slate-100">
                                <thead className="bg-slate-50/70">
                                    <tr>
                                        <th className="hk-th">Kolom</th>
                                        <th className="hk-th">Wajib</th>
                                        <th className="hk-th">Keterangan</th>
                                        <th className="hk-th">Contoh</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {(active?.columns ?? []).map((column) => (
                                        <tr key={column.key}>
                                            <td className="hk-td font-mono text-xs font-semibold whitespace-nowrap text-slate-900">{column.label}</td>
                                            <td className="hk-td">
                                                <Badge color={column.required ? 'rose' : 'slate'}>{column.required ? 'Wajib' : 'Opsional'}</Badge>
                                            </td>
                                            <td className="hk-td text-xs leading-5 text-slate-600">{column.hint}</td>
                                            <td className="hk-td font-mono text-xs text-slate-500">{column.example}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </SectionCard>
                </div>
            </div>
        </>
    );
}
