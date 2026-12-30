import { Head, router, useForm } from '@inertiajs/react';
import { FileImage, Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { EmptyState, Field, Modal, PageHeader, Pagination, StatCard, formatDate, formatRupiah, todayString } from '../../../Components/ui';

interface ExpenseRow {
    id: number;
    property_id: number;
    property: string | null;
    category_id: number | null;
    category: string;
    date: string;
    amount: number;
    description: string | null;
    has_receipt: boolean;
    receipt_url: string | null;
    recorder: string | null;
    can_edit: boolean;
}

interface Props {
    expenses: {
        data: ExpenseRow[];
        current_page: number;
        last_page: number;
        from: number | null;
        to: number | null;
        total: number;
        links: { url: string | null; label: string; active: boolean }[];
    };
    categories: { id: number; name: string }[];
    properties: { id: number; name: string }[];
    summary: { filtered_total: number; month_total: number };
    filters: { property_id: number | null; category_id: number | null; from: string; to: string };
}

function ExpenseFormModal({
    open,
    onClose,
    expense,
    properties,
    categories,
    defaultPropertyId,
}: {
    open: boolean;
    onClose: () => void;
    expense: ExpenseRow | null;
    properties: { id: number; name: string }[];
    categories: { id: number; name: string }[];
    defaultPropertyId: number | null;
}) {
    const isEdit = Boolean(expense);

    const form = useForm({
        property_id: expense?.property_id ?? defaultPropertyId ?? properties[0]?.id ?? '',
        expense_category_id: expense?.category_id ?? '',
        date: expense?.date ?? todayString(),
        amount: expense?.amount ?? ('' as string | number),
        description: expense?.description ?? '',
        receipt: null as File | null,
    });

    const submit = (event: React.FormEvent) => {
        event.preventDefault();

        form.transform((data) => ({ ...data, receipt: data.receipt ?? undefined }));
        const options = {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                onClose();
                form.reset();
            },
        };

        if (isEdit && expense) {
            form.put(`/manage/pengeluaran/${expense.id}`, options);
        } else {
            form.post('/manage/pengeluaran', options);
        }
    };

    return (
        <Modal open={open} onClose={onClose} title={isEdit ? 'Edit Pengeluaran' : 'Catat Pengeluaran'} size="lg">
            <form onSubmit={submit} className="space-y-4">
                <div className="grid gap-4 sm:grid-cols-2">
                    {!isEdit ? (
                        <Field label="Properti" error={form.errors.property_id}>
                            <select
                                value={form.data.property_id}
                                onChange={(e) => form.setData('property_id', e.target.value as any)}
                                className="hk-input"
                                required
                            >
                                <option value="">Pilih properti</option>
                                {properties.map((property) => (
                                    <option key={property.id} value={property.id}>
                                        {property.name}
                                    </option>
                                ))}
                            </select>
                        </Field>
                    ) : (
                        <Field label="Properti">
                            <input value={expense?.property ?? ''} disabled className="hk-input" />
                        </Field>
                    )}
                    <Field label="Kategori" error={form.errors.expense_category_id}>
                        <select
                            value={form.data.expense_category_id}
                            onChange={(e) => form.setData('expense_category_id', e.target.value as any)}
                            className="hk-input"
                        >
                            <option value="">Tanpa kategori</option>
                            {categories.map((category) => (
                                <option key={category.id} value={category.id}>
                                    {category.name}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Field label="Tanggal" error={form.errors.date}>
                        <input type="date" value={form.data.date} onChange={(e) => form.setData('date', e.target.value)} className="hk-input" required />
                    </Field>
                    <Field label="Nominal (Rp)" error={form.errors.amount}>
                        <input
                            type="number"
                            min={1}
                            step={1000}
                            value={form.data.amount}
                            onChange={(e) => form.setData('amount', e.target.value as any)}
                            className="hk-input"
                            required
                        />
                    </Field>
                    <Field label="Deskripsi" error={form.errors.description} className="sm:col-span-2">
                        <textarea
                            rows={2}
                            value={form.data.description}
                            onChange={(e) => form.setData('description', e.target.value)}
                            className="hk-input"
                            placeholder="Contoh: Perbaikan keran kamar mandi lantai 2."
                        />
                    </Field>
                    <Field
                        label={isEdit ? 'Ganti bukti/nota (opsional)' : 'Bukti/nota (opsional)'}
                        error={form.errors.receipt}
                        hint="JPG, PNG, atau PDF maks. 5 MB."
                        className="sm:col-span-2"
                    >
                        <input
                            type="file"
                            accept=".jpg,.jpeg,.png,.pdf"
                            onChange={(e) => form.setData('receipt', e.target.files?.[0] ?? null)}
                            className="hk-input p-2 text-xs"
                        />
                    </Field>
                </div>
                <div className="flex justify-end gap-2 border-t border-slate-100 pt-4">
                    <button type="button" onClick={onClose} className="hk-btn hk-btn-secondary">
                        Batal
                    </button>
                    <button type="submit" disabled={form.processing} className="hk-btn hk-btn-primary">
                        {form.processing ? 'Menyimpan...' : isEdit ? 'Simpan perubahan' : 'Catat pengeluaran'}
                    </button>
                </div>
            </form>
        </Modal>
    );
}

export default function ExpensesIndex({ expenses, categories, properties, summary, filters }: Props) {
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<ExpenseRow | null>(null);
    const [categoryOpen, setCategoryOpen] = useState(false);

    const [filterState, setFilterState] = useState({
        property_id: filters.property_id ? String(filters.property_id) : '',
        category_id: filters.category_id ? String(filters.category_id) : '',
        from: filters.from,
        to: filters.to,
    });

    const categoryForm = useForm({ name: '' });

    const applyFilters = (next: typeof filterState) => {
        setFilterState(next);
        const query: Record<string, string> = {};
        Object.entries(next).forEach(([key, value]) => {
            if (value) query[key] = value;
        });
        router.get('/manage/pengeluaran', query, { preserveState: true, replace: true });
    };

    const openCreate = () => {
        setEditing(null);
        setModalOpen(true);
    };

    const openEdit = (expense: ExpenseRow) => {
        setEditing(expense);
        setModalOpen(true);
    };

    const remove = (expense: ExpenseRow) => {
        if (confirm(`Hapus pengeluaran ${formatRupiah(expense.amount)} (${expense.category})?`)) {
            router.delete(`/manage/pengeluaran/${expense.id}`, { preserveScroll: true });
        }
    };

    const submitCategory = (event: React.FormEvent) => {
        event.preventDefault();
        categoryForm.post('/manage/pengeluaran/kategori', {
            preserveScroll: true,
            onSuccess: () => {
                setCategoryOpen(false);
                categoryForm.reset();
            },
        });
    };

    return (
        <>
            <Head title="Pengeluaran" />
            <PageHeader title="Pengeluaran" description="Catat biaya operasional, perbaikan, dan pengeluaran lain per properti.">
                <button type="button" onClick={() => setCategoryOpen(true)} className="hk-btn hk-btn-secondary">
                    <Plus className="h-4 w-4" /> Kategori baru
                </button>
                {properties.length > 0 ? (
                    <button type="button" onClick={openCreate} className="hk-btn hk-btn-primary">
                        <Plus className="h-4 w-4" /> Catat pengeluaran
                    </button>
                ) : null}
            </PageHeader>

            <div className="mb-5 grid gap-4 sm:grid-cols-2">
                <StatCard label="Total pengeluaran (filter)" value={formatRupiah(summary.filtered_total)} hint="Sesuai properti & periode filter" color="rose" />
                <StatCard label="Pengeluaran bulan ini" value={formatRupiah(summary.month_total)} hint="Semua properti yang Anda kelola" color="amber" />
            </div>

            <div className="mb-4 grid gap-3 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-5">
                <select
                    value={filterState.property_id}
                    onChange={(e) => applyFilters({ ...filterState, property_id: e.target.value })}
                    className="hk-input py-2"
                >
                    <option value="">Semua properti</option>
                    {properties.map((property) => (
                        <option key={property.id} value={property.id}>
                            {property.name}
                        </option>
                    ))}
                </select>
                <select
                    value={filterState.category_id}
                    onChange={(e) => applyFilters({ ...filterState, category_id: e.target.value })}
                    className="hk-input py-2"
                >
                    <option value="">Semua kategori</option>
                    {categories.map((category) => (
                        <option key={category.id} value={category.id}>
                            {category.name}
                        </option>
                    ))}
                </select>
                <input
                    type="date"
                    value={filterState.from}
                    onChange={(e) => applyFilters({ ...filterState, from: e.target.value })}
                    className="hk-input py-2"
                    aria-label="Dari tanggal"
                />
                <input
                    type="date"
                    value={filterState.to}
                    onChange={(e) => applyFilters({ ...filterState, to: e.target.value })}
                    className="hk-input py-2"
                    aria-label="Sampai tanggal"
                />
                <button
                    type="button"
                    onClick={() => applyFilters({ property_id: '', category_id: '', from: '', to: '' })}
                    className="hk-btn hk-btn-secondary"
                >
                    Reset filter
                </button>
            </div>

            <div className="hk-card overflow-hidden">
                {expenses.data.length === 0 ? (
                    <EmptyState
                        title="Belum ada pengeluaran"
                        description="Catat pengeluaran operasional seperti listrik, air, kebersihan, perbaikan, atau pajak agar laporan laba-rugi akurat."
                    />
                ) : (
                    <div className="overflow-x-auto">
                        <table className="min-w-full divide-y divide-slate-100">
                            <thead className="bg-slate-50/70">
                                <tr>
                                    <th className="hk-th">Tanggal</th>
                                    <th className="hk-th">Kategori &amp; Deskripsi</th>
                                    <th className="hk-th">Properti</th>
                                    <th className="hk-th text-right">Nominal</th>
                                    <th className="hk-th text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {expenses.data.map((expense) => (
                                    <tr key={expense.id}>
                                        <td className="hk-td whitespace-nowrap">{formatDate(expense.date)}</td>
                                        <td className="hk-td">
                                            <p className="font-semibold text-slate-900">{expense.category}</p>
                                            {expense.description ? <p className="mt-0.5 text-xs text-slate-500">{expense.description}</p> : null}
                                            {expense.recorder ? <p className="mt-0.5 text-[11px] text-slate-400">Dicatat oleh {expense.recorder}</p> : null}
                                        </td>
                                        <td className="hk-td">{expense.property}</td>
                                        <td className="hk-td text-right font-bold whitespace-nowrap text-slate-900">{formatRupiah(expense.amount)}</td>
                                        <td className="hk-td text-right whitespace-nowrap">
                                            {expense.receipt_url ? (
                                                <a
                                                    href={expense.receipt_url}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="inline-flex rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-emerald-700"
                                                    title="Lihat bukti"
                                                >
                                                    <FileImage className="h-4 w-4" />
                                                </a>
                                            ) : null}
                                            {expense.can_edit ? (
                                                <>
                                                    <button
                                                        type="button"
                                                        onClick={() => openEdit(expense)}
                                                        className="rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-emerald-700"
                                                        title="Edit"
                                                    >
                                                        <Pencil className="h-4 w-4" />
                                                    </button>
                                                    <button
                                                        type="button"
                                                        onClick={() => remove(expense)}
                                                        className="rounded-lg p-2 text-slate-500 hover:bg-rose-50 hover:text-rose-600"
                                                        title="Hapus"
                                                    >
                                                        <Trash2 className="h-4 w-4" />
                                                    </button>
                                                </>
                                            ) : null}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
                <Pagination paginator={expenses as any} />
            </div>

            {modalOpen ? (
                <ExpenseFormModal
                    key={editing?.id ?? 'new'}
                    open={modalOpen}
                    onClose={() => setModalOpen(false)}
                    expense={editing}
                    properties={properties}
                    categories={categories}
                    defaultPropertyId={filters.property_id}
                />
            ) : null}

            <Modal open={categoryOpen} onClose={() => setCategoryOpen(false)} title="Kategori Pengeluaran Baru">
                <form onSubmit={submitCategory} className="space-y-4">
                    <Field label="Nama kategori" error={categoryForm.errors.name}>
                        <input
                            value={categoryForm.data.name}
                            onChange={(e) => categoryForm.setData('name', e.target.value)}
                            className="hk-input"
                            placeholder="Contoh: Listrik & Air"
                            required
                        />
                    </Field>
                    <div className="flex justify-end gap-2">
                        <button type="button" onClick={() => setCategoryOpen(false)} className="hk-btn hk-btn-secondary">
                            Batal
                        </button>
                        <button type="submit" disabled={categoryForm.processing} className="hk-btn hk-btn-primary">
                            {categoryForm.processing ? 'Menyimpan...' : 'Tambah kategori'}
                        </button>
                    </div>
                </form>
            </Modal>
        </>
    );
}
