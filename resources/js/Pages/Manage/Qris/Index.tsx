import { Head, router, useForm } from '@inertiajs/react';
import jsQR from 'jsqr';
import { Eye, ImageUp, Loader2, QrCode, RefreshCw, Save, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { Badge, Field, PageHeader, SectionCard, formatRupiah } from '../../../Components/ui';

interface QrisInfo {
    merchant_name: string | null;
    merchant_city: string | null;
    nmid: string | null;
    is_active: boolean;
    verified_at: string | null;
    updated_at: string | null;
}

interface PropertyQrisRow {
    id: number;
    name: string;
    city?: string | null;
    qris: QrisInfo | null;
}

interface PreviewResult {
    image: string;
    merchant_name: string | null;
    merchant_city: string | null;
    amount: number;
    point_of_initiation: string | null;
    crc: string | null;
}

function csrfToken(): string {
    return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
}

async function decodeQrFromFile(file: File): Promise<string | null> {
    const url = URL.createObjectURL(file);

    try {
        const image = await new Promise<HTMLImageElement>((resolve, reject) => {
            const img = new Image();
            img.onload = () => resolve(img);
            img.onerror = () => reject(new Error('Gagal memuat gambar.'));
            img.src = url;
        });

        const canvas = document.createElement('canvas');
        const maxSide = 1600;
        const largest = Math.max(image.naturalWidth, image.naturalHeight);
        const scale = largest > maxSide ? maxSide / largest : 1;

        canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
        canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));

        const context = canvas.getContext('2d', { willReadFrequently: true });

        if (!context) {
            return null;
        }

        context.drawImage(image, 0, 0, canvas.width, canvas.height);
        const imageData = context.getImageData(0, 0, canvas.width, canvas.height);
        const result = jsQR(imageData.data, imageData.width, imageData.height);

        return result?.data ?? null;
    } finally {
        URL.revokeObjectURL(url);
    }
}

function QrisPropertyCard({ property }: { property: PropertyQrisRow }) {
    const qris = property.qris;
    const [editing, setEditing] = useState(!qris);
    const [decoding, setDecoding] = useState(false);
    const [decodeError, setDecodeError] = useState<string | null>(null);
    const [decodedOk, setDecodedOk] = useState(false);

    const [amount, setAmount] = useState<number | string>(1000000);
    const [previewing, setPreviewing] = useState(false);
    const [previewError, setPreviewError] = useState<string | null>(null);
    const [preview, setPreview] = useState<PreviewResult | null>(null);

    const form = useForm({
        payload: '',
        is_active: qris?.is_active ?? true,
    });

    const handleFile = async (file: File | null) => {
        setDecodeError(null);
        setDecodedOk(false);

        if (!file) {
            return;
        }

        setDecoding(true);

        try {
            const payload = await decodeQrFromFile(file);

            if (!payload) {
                setDecodeError('QR tidak terbaca dari gambar. Coba foto/scan QR yang lebih jelas, atau tempel payload QRIS secara manual.');
                return;
            }

            form.setData('payload', payload.trim());
            setDecodedOk(true);
        } catch (error) {
            setDecodeError(error instanceof Error ? error.message : 'Gagal membaca gambar.');
        } finally {
            setDecoding(false);
        }
    };

    const submit = (event: React.FormEvent) => {
        event.preventDefault();

        form.put(`/manage/qris/${property.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                setEditing(false);
                setDecodedOk(false);
                form.setData('payload', '');
            },
        });
    };

    const toggle = () => {
        router.post(`/manage/qris/${property.id}/toggle`, {}, { preserveScroll: true });
    };

    const remove = () => {
        if (confirm(`Hapus QRIS statis untuk properti "${property.name}"? Pembayaran QRIS dinamis tidak akan tersedia sampai QRIS baru disimpan.`)) {
            router.delete(`/manage/qris/${property.id}`, { preserveScroll: true });
        }
    };

    const runPreview = async (event: React.FormEvent) => {
        event.preventDefault();
        setPreviewError(null);
        setPreview(null);

        const nominal = Math.round(Number(amount));

        if (!nominal || nominal < 1) {
            setPreviewError('Masukkan nominal yang valid.');
            return;
        }

        setPreviewing(true);

        try {
            const response = await fetch(`/manage/qris/${property.id}/preview`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken(),
                },
                body: JSON.stringify({ amount: nominal }),
            });

            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                setPreviewError(data.message ?? 'Preview QRIS gagal dibuat.');
                return;
            }

            setPreview(data as PreviewResult);
        } catch {
            setPreviewError('Tidak dapat terhubung ke server.');
        } finally {
            setPreviewing(false);
        }
    };

    return (
        <article className="hk-card overflow-hidden">
            <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 className="text-base font-bold text-slate-900">{property.name}</h2>
                    <p className="text-xs text-slate-500">{property.city}</p>
                </div>
                {qris ? (
                    <Badge color={qris.is_active ? 'emerald' : 'slate'}>{qris.is_active ? 'QRIS aktif' : 'QRIS nonaktif'}</Badge>
                ) : (
                    <Badge color="amber">Belum ada QRIS</Badge>
                )}
            </div>

            <div className="grid gap-6 p-5 lg:grid-cols-2">
                <div>
                    {qris && !editing ? (
                        <div className="space-y-4">
                            <dl className="space-y-2.5 text-sm">
                                <div className="flex justify-between gap-3">
                                    <dt className="text-slate-500">Nama merchant</dt>
                                    <dd className="text-right font-semibold text-slate-900">{qris.merchant_name ?? '-'}</dd>
                                </div>
                                <div className="flex justify-between gap-3">
                                    <dt className="text-slate-500">Kota merchant</dt>
                                    <dd className="font-medium text-slate-900">{qris.merchant_city ?? '-'}</dd>
                                </div>
                                <div className="flex justify-between gap-3">
                                    <dt className="text-slate-500">NMID</dt>
                                    <dd className="font-mono text-xs font-medium text-slate-900">{qris.nmid ?? '-'}</dd>
                                </div>
                                <div className="flex justify-between gap-3">
                                    <dt className="text-slate-500">Tervalidasi</dt>
                                    <dd className="text-xs text-slate-600">{qris.verified_at ?? '-'}</dd>
                                </div>
                            </dl>
                            <div className="rounded-xl bg-emerald-50/70 px-4 py-3 text-xs leading-5 text-emerald-800">
                                Payload QRIS statis tersimpan terenkripsi dan tidak pernah ditampilkan kembali. Sistem membuat QRIS dinamis dengan nominal sesuai
                                tagihan/DP, lalu verifikasi pembayaran tetap dilakukan manual oleh staf.
                            </div>
                            <div className="flex flex-wrap gap-2">
                                <button type="button" onClick={toggle} className="hk-btn hk-btn-secondary hk-btn-sm">
                                    <RefreshCw className="h-3.5 w-3.5" /> {qris.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                                </button>
                                <button
                                    type="button"
                                    onClick={() => {
                                        setEditing(true);
                                        setDecodedOk(false);
                                        setDecodeError(null);
                                    }}
                                    className="hk-btn hk-btn-secondary hk-btn-sm"
                                >
                                    Perbarui QRIS
                                </button>
                                <button type="button" onClick={remove} className="hk-btn hk-btn-ghost hk-btn-sm text-rose-600 hover:bg-rose-50">
                                    <Trash2 className="h-3.5 w-3.5" /> Hapus
                                </button>
                            </div>
                        </div>
                    ) : (
                        <form onSubmit={submit} className="space-y-4">
                            <Field label="Unggah gambar QRIS statis" hint="Sistem membaca QR dari gambar (JPG/PNG) dan mengisi payload otomatis di bawah.">
                                <label className="flex cursor-pointer items-center justify-center gap-2 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-4 text-sm font-semibold text-slate-600 transition hover:border-emerald-400 hover:bg-emerald-50/50">
                                    {decoding ? <Loader2 className="h-4 w-4 animate-spin text-emerald-600" /> : <ImageUp className="h-4 w-4 text-emerald-600" />}
                                    {decoding ? 'Membaca QR...' : 'Pilih gambar QRIS dari perangkat'}
                                    <input
                                        type="file"
                                        accept="image/png,image/jpeg,image/webp"
                                        className="hidden"
                                        onChange={(e) => {
                                            void handleFile(e.target.files?.[0] ?? null);
                                            e.target.value = '';
                                        }}
                                    />
                                </label>
                            </Field>
                            {decodeError ? (
                                <p className="rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-800">{decodeError}</p>
                            ) : null}
                            {decodedOk ? (
                                <p className="rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-medium text-emerald-800">
                                    Payload QRIS berhasil dibaca dari gambar. Periksa kembali lalu simpan.
                                </p>
                            ) : null}
                            <Field
                                label="Payload QRIS statis"
                                error={form.errors.payload}
                                hint="Tempel payload mentah (diawali 000201...) bila tidak mengunggah gambar. Payload akan divalidasi: CRC, NMID, dan struktur TLV."
                            >
                                <textarea
                                    rows={5}
                                    value={form.data.payload}
                                    onChange={(e) => form.setData('payload', e.target.value)}
                                    className="hk-input font-mono text-xs leading-5"
                                    placeholder="00020101021126..."
                                    required
                                />
                            </Field>
                            <label className="flex cursor-pointer items-center gap-2.5 text-sm font-medium text-slate-700">
                                <input
                                    type="checkbox"
                                    checked={form.data.is_active}
                                    onChange={(e) => form.setData('is_active', e.target.checked)}
                                    className="h-4 w-4 rounded border-slate-300 text-emerald-600"
                                />
                                Aktifkan QRIS untuk pembayaran
                            </label>
                            <div className="flex flex-wrap justify-end gap-2">
                                {qris ? (
                                    <button type="button" onClick={() => setEditing(false)} className="hk-btn hk-btn-secondary">
                                        Batal
                                    </button>
                                ) : null}
                                <button type="submit" disabled={form.processing} className="hk-btn hk-btn-primary">
                                    <Save className="h-4 w-4" />
                                    {form.processing ? 'Memvalidasi...' : 'Simpan QRIS statis'}
                                </button>
                            </div>
                        </form>
                    )}
                </div>

                <div className="rounded-2xl border border-slate-200 bg-slate-50/60 p-4">
                    <div className="flex items-center gap-2">
                        <QrCode className="h-4 w-4 text-emerald-600" />
                        <h3 className="text-sm font-bold text-slate-900">Preview QRIS dinamis</h3>
                    </div>
                    <p className="mt-1 text-xs leading-5 text-slate-500">
                        Uji payload yang tersimpan: masukkan nominal, sistem membuat QRIS dengan nominal terisi otomatis (tag 54) dan CRC baru.
                    </p>

                    {qris ? (
                        <>
                            <form onSubmit={runPreview} className="mt-3 flex gap-2">
                                <input
                                    type="number"
                                    min={1}
                                    step={1000}
                                    value={amount}
                                    onChange={(e) => setAmount(e.target.value)}
                                    className="hk-input py-2"
                                    placeholder="Nominal (Rp)"
                                    required
                                />
                                <button type="submit" disabled={previewing} className="hk-btn hk-btn-primary shrink-0">
                                    {previewing ? <Loader2 className="h-4 w-4 animate-spin" /> : <Eye className="h-4 w-4" />}
                                    Preview
                                </button>
                            </form>
                            {previewError ? <p className="mt-2 text-xs font-medium text-rose-600">{previewError}</p> : null}
                            {preview ? (
                                <div className="mt-4 rounded-2xl bg-white p-4 text-center ring-1 ring-slate-200">
                                    <p className="text-xs font-semibold text-slate-500">{preview.merchant_name}</p>
                                    <p className="text-[11px] text-slate-400">{preview.merchant_city}</p>
                                    <img src={preview.image} alt={`QRIS dinamis ${formatRupiah(preview.amount)}`} className="mx-auto mt-3 w-full max-w-[240px]" />
                                    <p className="mt-2 text-lg font-extrabold text-slate-900">{formatRupiah(preview.amount)}</p>
                                    <p className="mt-1 text-[11px] text-slate-500">
                                        Tag 01: <span className="font-mono font-semibold text-slate-700">{preview.point_of_initiation ?? '-'}</span> · CRC:{' '}
                                        <span className="font-mono font-semibold text-slate-700">{preview.crc}</span>
                                    </p>
                                </div>
                            ) : null}
                        </>
                    ) : (
                        <p className="mt-3 rounded-xl bg-white px-3.5 py-3 text-xs text-slate-500 ring-1 ring-slate-200">
                            Simpan QRIS statis terlebih dahulu untuk mencoba preview dinamis.
                        </p>
                    )}
                </div>
            </div>
        </article>
    );
}

export default function QrisIndex({ properties }: { properties: PropertyQrisRow[] }) {
    return (
        <>
            <Head title="QRIS" />
            <PageHeader
                title="QRIS Dinamis"
                description="Simpan QRIS statis resmi per properti. Sistem menyisipkan nominal tagihan/DP secara otomatis sehingga nominal langsung muncul saat discan."
            />

            <div className="mb-5 grid gap-4 lg:grid-cols-3">
                <SectionCard title="Cara kerja" className="lg:col-span-2">
                    <ol className="hk-prose list-decimal space-y-1.5 pl-5 text-sm">
                        <li>Unggah gambar QRIS statis dari bank/PJP Anda (atau tempel payload-nya). Payload disimpan terenkripsi dan hanya bisa diubah owner.</li>
                        <li>
                            Saat penghuni membuka tagihan atau tamu membayar DP, sistem mengubah tag <span className="font-mono text-xs">01</span> menjadi dinamis,
                            menghapus tag <span className="font-mono text-xs">55–57</span>, mengisi nominal di tag <span className="font-mono text-xs">54</span>, lalu
                            menghitung ulang CRC16.
                        </li>
                        <li>Pembayaran tetap dikonfirmasi manual oleh staf setelah bukti pembayaran diperiksa.</li>
                    </ol>
                </SectionCard>
                <div className="rounded-2xl border border-sky-200 bg-sky-50 p-5 text-xs leading-5 text-sky-800">
                    <p className="text-sm font-bold text-sky-900">Tips memilih QRIS statis</p>
                    <p className="mt-1">
                        Gunakan QRIS atas nama merchant yang benar (bukan QRIS pribadi tanpa NMID) agar nama merchant dan NMID tampil di halaman pembayaran. Uji
                        dengan nominal kecil sebelum dipakai produksi.
                    </p>
                </div>
            </div>

            <div className="space-y-5">
                {properties.map((property) => (
                    <QrisPropertyCard key={property.id} property={property} />
                ))}
            </div>
        </>
    );
}
