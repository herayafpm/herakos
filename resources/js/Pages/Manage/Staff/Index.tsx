import { Head, router, useForm } from '@inertiajs/react';
import { MailPlus, Pencil, Plus, Send, ShieldCheck, Trash2, X } from 'lucide-react';
import { useState } from 'react';
import { Badge, EmptyState, Field, Modal, PageHeader } from '../../../Components/ui';

interface AssignmentRow {
    property_id: number;
    property: string | null;
    preset: string;
    preset_label: string;
    permissions: string[];
    status: string;
}

interface StaffRow {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    is_active: boolean;
    created_at: string | null;
    assignments: AssignmentRow[];
    last_invitation: { expires_at: string; accepted_at: string | null } | null;
}

interface Preset {
    value: string;
    label: string;
    description: string;
    permissions: string[];
}

interface Props {
    staff: StaffRow[];
    properties: { id: number; name: string; city?: string | null }[];
    presets: Preset[];
    permissionLabels: Record<string, string>;
}

interface AssignmentDraft {
    property_id: string;
    preset: string;
    custom: boolean;
    permissions: string[];
}

interface StaffFormData {
    name: string;
    email: string;
    phone: string;
    assignments: AssignmentDraft[];
}

function sameSet(a: string[], b: string[]): boolean {
    if (a.length !== b.length) return false;
    const sortedA = [...a].sort();
    const sortedB = [...b].sort();
    return sortedA.every((value, index) => value === sortedB[index]);
}

function presetsMap(presets: Preset[]): Record<string, Preset> {
    return Object.fromEntries(presets.map((preset) => [preset.value, preset]));
}

function StaffFormModal({
    open,
    onClose,
    member,
    properties,
    presets,
    permissionLabels,
}: {
    open: boolean;
    onClose: () => void;
    member: StaffRow | null;
    properties: { id: number; name: string; city?: string | null }[];
    presets: Preset[];
    permissionLabels: Record<string, string>;
}) {
    const isEdit = Boolean(member);
    const presetByKey = presetsMap(presets);
    const allPermissions = Object.keys(permissionLabels);

    const initialAssignments: AssignmentDraft[] = member
        ? member.assignments.map((assignment) => {
              const presetPermissions = presetByKey[assignment.preset]?.permissions ?? allPermissions;
              return {
                  property_id: String(assignment.property_id),
                  preset: assignment.preset,
                  custom: !sameSet(assignment.permissions, presetPermissions),
                  permissions: assignment.permissions,
              };
          })
        : properties[0]
          ? [
                {
                    property_id: String(properties[0].id),
                    preset: 'operations',
                    custom: false,
                    permissions: presetByKey['operations']?.permissions ?? [],
                },
            ]
          : [];

    const form = useForm<StaffFormData>({
        name: member?.name ?? '',
        email: member?.email ?? '',
        phone: member?.phone ?? '',
        assignments: initialAssignments,
    });

    const updateAssignment = (index: number, patch: Partial<AssignmentDraft>) => {
        const next = form.data.assignments.map((assignment, i) => (i === index ? { ...assignment, ...patch } : assignment));
        form.setData('assignments', next);
    };

    const changePreset = (index: number, presetKey: string) => {
        const preset = presetByKey[presetKey];
        updateAssignment(index, {
            preset: presetKey,
            custom: false,
            permissions: preset ? [...preset.permissions] : [],
        });
    };

    const togglePermission = (index: number, permission: string) => {
        const current = form.data.assignments[index].permissions;
        const nextPermissions = current.includes(permission) ? current.filter((item) => item !== permission) : [...current, permission];
        updateAssignment(index, { custom: true, permissions: nextPermissions });
    };

    const addAssignment = () => {
        const used = new Set(form.data.assignments.map((assignment) => assignment.property_id));
        const available = properties.find((property) => !used.has(String(property.id)));
        if (!available) return;

        form.setData('assignments', [
            ...form.data.assignments,
            {
                property_id: String(available.id),
                preset: 'operations',
                custom: false,
                permissions: presetByKey['operations']?.permissions ?? [],
            },
        ]);
    };

    const removeAssignment = (index: number) => {
        form.setData(
            'assignments',
            form.data.assignments.filter((_, i) => i !== index),
        );
    };

    const submit = (event: React.FormEvent) => {
        event.preventDefault();

        form.transform((data) => ({
            name: data.name,
            email: data.email,
            phone: data.phone,
            assignments: data.assignments.map((assignment) => ({
                property_id: Number(assignment.property_id),
                preset: assignment.preset,
                ...(assignment.custom ? { permissions: assignment.permissions } : {}),
            })),
        }));

        const options = {
            preserveScroll: true,
            onSuccess: () => onClose(),
        };

        if (isEdit && member) {
            form.put(`/manage/staf/${member.id}`, options);
        } else {
            form.post('/manage/staf', options);
        }
    };

    const errorText = (key: string): string | undefined => {
        const errors = form.errors as Record<string, string | undefined>;
        if (errors[key]) return errors[key];
        const match = Object.keys(errors).find((name) => name.startsWith(key + '.'));
        return match ? errors[match] : undefined;
    };

    return (
        <Modal
            open={open}
            onClose={onClose}
            title={isEdit ? `Edit Staf: ${member?.name}` : 'Tambah Staf'}
            description="Tentukan properti yang dikelola dan izin akses setiap staf."
            size="xl"
        >
            <form onSubmit={submit} className="space-y-5">
                <div className="grid gap-4 sm:grid-cols-3">
                    <Field label="Nama lengkap" error={form.errors.name}>
                        <input value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} className="hk-input" required />
                    </Field>
                    <Field
                        label="Email"
                        error={form.errors.email}
                        hint={isEdit ? 'Email tidak dapat diubah setelah akun dibuat.' : 'Undangan aktivasi dikirim ke email ini.'}
                    >
                        <input
                            type="email"
                            value={form.data.email}
                            onChange={(e) => form.setData('email', e.target.value)}
                            className="hk-input"
                            disabled={isEdit}
                            required
                        />
                    </Field>
                    <Field label="Nomor WhatsApp" error={form.errors.phone}>
                        <input
                            value={form.data.phone}
                            onChange={(e) => form.setData('phone', e.target.value)}
                            className="hk-input"
                            placeholder="08xxxxxxxxxx"
                        />
                    </Field>
                </div>

                <div>
                    <div className="mb-2 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p className="text-sm font-bold text-slate-900">Penugasan properti &amp; izin</p>
                            <p className="text-xs text-slate-500">Staf hanya dapat mengakses data properti yang ditugaskan di bawah ini.</p>
                        </div>
                        <button
                            type="button"
                            onClick={addAssignment}
                            disabled={form.data.assignments.length >= properties.length}
                            className="hk-btn hk-btn-secondary hk-btn-sm"
                        >
                            <Plus className="h-3.5 w-3.5" /> Tambah properti
                        </button>
                    </div>
                    {errorText('assignments') ? <p className="mb-2 text-xs font-medium text-rose-600">{errorText('assignments')}</p> : null}

                    <div className="space-y-4">
                        {form.data.assignments.map((assignment, index) => {
                            const preset = presetByKey[assignment.preset];
                            const usedElsewhere = new Set(
                                form.data.assignments.filter((_, i) => i !== index).map((item) => item.property_id),
                            );

                            return (
                                <div key={index} className="rounded-2xl border border-slate-200 bg-slate-50/60 p-4">
                                    <div className="grid gap-3 sm:grid-cols-2">
                                        <Field label="Properti" error={errorText(`assignments.${index}.property_id`)}>
                                            <select
                                                value={assignment.property_id}
                                                onChange={(e) => updateAssignment(index, { property_id: e.target.value })}
                                                className="hk-input"
                                                required
                                            >
                                                <option value="">Pilih properti</option>
                                                {properties
                                                    .filter((property) => !usedElsewhere.has(String(property.id)))
                                                    .map((property) => (
                                                        <option key={property.id} value={property.id}>
                                                            {property.name}
                                                            {property.city ? ` — ${property.city}` : ''}
                                                        </option>
                                                    ))}
                                            </select>
                                        </Field>
                                        <Field label="Preset izin" error={errorText(`assignments.${index}.preset`)} hint={preset?.description}>
                                            <select
                                                value={assignment.preset}
                                                onChange={(e) => changePreset(index, e.target.value)}
                                                className="hk-input"
                                            >
                                                {presets.map((item) => (
                                                    <option key={item.value} value={item.value}>
                                                        {item.label}
                                                    </option>
                                                ))}
                                            </select>
                                        </Field>
                                    </div>

                                    <div className="mt-3 flex flex-wrap items-center justify-between gap-2">
                                        <p className="text-xs font-semibold text-slate-600">
                                            Izin berlaku:{' '}
                                            <span className="font-normal text-slate-500">
                                                {assignment.permissions.length} dari {allPermissions.length} izin
                                                {assignment.custom ? ' (kustom)' : ' (mengikuti preset)'}
                                            </span>
                                        </p>
                                        <div className="flex gap-1">
                                            <button
                                                type="button"
                                                onClick={() => updateAssignment(index, { custom: !assignment.custom })}
                                                className="hk-btn hk-btn-ghost hk-btn-sm"
                                            >
                                                {assignment.custom ? 'Kembali ke preset' : 'Sesuaikan izin'}
                                            </button>
                                            {form.data.assignments.length > 1 ? (
                                                <button
                                                    type="button"
                                                    onClick={() => removeAssignment(index)}
                                                    className="rounded-lg p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600"
                                                    title="Hapus penugasan"
                                                >
                                                    <X className="h-4 w-4" />
                                                </button>
                                            ) : null}
                                        </div>
                                    </div>

                                    {assignment.custom ? (
                                        <div className="mt-3 grid gap-1.5 sm:grid-cols-2">
                                            {allPermissions.map((permission) => (
                                                <label
                                                    key={permission}
                                                    className={`flex cursor-pointer items-center gap-2 rounded-lg border px-2.5 py-1.5 text-xs font-medium transition ${
                                                        assignment.permissions.includes(permission)
                                                            ? 'border-emerald-400 bg-emerald-50 text-emerald-800'
                                                            : 'border-slate-200 bg-white text-slate-500 hover:bg-slate-50'
                                                    }`}
                                                >
                                                    <input
                                                        type="checkbox"
                                                        checked={assignment.permissions.includes(permission)}
                                                        onChange={() => togglePermission(index, permission)}
                                                        className="h-3.5 w-3.5 rounded border-slate-300 text-emerald-600"
                                                    />
                                                    {permissionLabels[permission] ?? permission}
                                                </label>
                                            ))}
                                        </div>
                                    ) : (
                                        <div className="mt-3 flex flex-wrap gap-1.5">
                                            {(preset?.permissions ?? []).map((permission) => (
                                                <span key={permission} className="rounded-full bg-white px-2.5 py-0.5 text-[11px] font-medium text-slate-600 ring-1 ring-slate-200">
                                                    {permissionLabels[permission] ?? permission}
                                                </span>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            );
                        })}
                    </div>
                </div>

                <div className="rounded-xl bg-amber-50 px-4 py-3 text-xs leading-5 text-amber-800">
                    Rekening bank, QRIS, pengaturan situs, manajemen staf, dan log audit hanya dapat diakses oleh Anda sebagai pemilik (owner).
                </div>

                <div className="flex justify-end gap-2 border-t border-slate-100 pt-4">
                    <button type="button" onClick={onClose} className="hk-btn hk-btn-secondary">
                        Batal
                    </button>
                    <button type="submit" disabled={form.processing} className="hk-btn hk-btn-primary">
                        {form.processing ? 'Menyimpan...' : isEdit ? 'Simpan perubahan' : 'Tambah & kirim undangan'}
                    </button>
                </div>
            </form>
        </Modal>
    );
}

export default function StaffIndex({ staff, properties, presets, permissionLabels }: Props) {
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<StaffRow | null>(null);

    const openCreate = () => {
        setEditing(null);
        setModalOpen(true);
    };

    const openEdit = (member: StaffRow) => {
        setEditing(member);
        setModalOpen(true);
    };

    const resend = (member: StaffRow) => {
        if (confirm(`Kirim ulang undangan aktivasi ke ${member.email}?`)) {
            router.post(`/manage/staf/${member.id}/kirim-ulang`, {}, { preserveScroll: true });
        }
    };

    const remove = (member: StaffRow) => {
        if (confirm(`Hapus staf "${member.name}" (${member.email})? Akses staf ke semua properti akan dicabut.`)) {
            router.delete(`/manage/staf/${member.id}`, { preserveScroll: true });
        }
    };

    return (
        <>
            <Head title="Staf" />
            <PageHeader title="Staf" description="Tambahkan staf dan atur properti serta izin yang dapat mereka akses. Hanya owner yang dapat mengelola staf.">
                <button type="button" onClick={openCreate} disabled={properties.length === 0} className="hk-btn hk-btn-primary">
                    <Plus className="h-4 w-4" /> Tambah staf
                </button>
            </PageHeader>

            {properties.length === 0 ? (
                <div className="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    Tambahkan properti terlebih dahulu sebelum mengundang staf.
                </div>
            ) : null}

            {staff.length === 0 ? (
                <div className="hk-card">
                    <EmptyState
                        title="Belum ada staf"
                        description="Staf dapat membantu operasional (unit, penghuni, kontrak, booking) atau keuangan (tagihan, verifikasi pembayaran, pengeluaran)."
                        action={
                            properties.length > 0 ? (
                                <button type="button" onClick={openCreate} className="hk-btn hk-btn-primary">
                                    <Plus className="h-4 w-4" /> Tambah staf
                                </button>
                            ) : undefined
                        }
                    />
                </div>
            ) : (
                <div className="space-y-4">
                    {staff.map((member) => (
                        <article key={member.id} className="hk-card p-5">
                            <div className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                                <div className="min-w-0 flex-1">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <h3 className="text-base font-bold text-slate-900">{member.name}</h3>
                                        <Badge color={member.is_active ? 'emerald' : 'amber'}>
                                            {member.is_active ? 'Aktif' : 'Menunggu aktivasi'}
                                        </Badge>
                                    </div>
                                    <p className="mt-1 text-sm text-slate-600">
                                        {member.email}
                                        {member.phone ? <span className="text-slate-400"> · {member.phone}</span> : null}
                                    </p>
                                    {member.last_invitation && !member.is_active ? (
                                        <p className="mt-1 text-xs text-amber-700">
                                            Undangan terakhir berlaku sampai {member.last_invitation.expires_at}. Gunakan tombol kirim ulang bila tautan undangan sudah
                                            tidak berlaku.
                                        </p>
                                    ) : null}

                                    <div className="mt-4 grid gap-2.5 sm:grid-cols-2">
                                        {member.assignments.map((assignment) => (
                                            <div key={assignment.property_id} className="rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3">
                                                <div className="flex items-start justify-between gap-2">
                                                    <div>
                                                        <p className="text-sm font-semibold text-slate-900">{assignment.property ?? '-'}</p>
                                                        <p className="text-xs text-slate-500">{assignment.preset_label}</p>
                                                    </div>
                                                    <ShieldCheck className="h-4 w-4 shrink-0 text-emerald-600" />
                                                </div>
                                                <p className="mt-1.5 text-[11px] text-slate-500">{assignment.permissions.length} izin aktif</p>
                                            </div>
                                        ))}
                                    </div>
                                </div>

                                <div className="flex shrink-0 flex-wrap gap-2 lg:flex-col">
                                    <button type="button" onClick={() => openEdit(member)} className="hk-btn hk-btn-secondary hk-btn-sm">
                                        <Pencil className="h-3.5 w-3.5" /> Edit &amp; izin
                                    </button>
                                    {!member.is_active ? (
                                        <button type="button" onClick={() => resend(member)} className="hk-btn hk-btn-primary hk-btn-sm">
                                            <Send className="h-3.5 w-3.5" /> Kirim ulang undangan
                                        </button>
                                    ) : null}
                                    <button
                                        type="button"
                                        onClick={() => remove(member)}
                                        className="hk-btn hk-btn-ghost hk-btn-sm text-rose-600 hover:bg-rose-50"
                                    >
                                        <Trash2 className="h-3.5 w-3.5" /> Hapus
                                    </button>
                                </div>
                            </div>
                        </article>
                    ))}
                </div>
            )}

            <p className="mt-4 flex items-center gap-1.5 text-xs text-slate-500">
                <MailPlus className="h-3.5 w-3.5" /> Tautan undangan aktivasi akun muncul setelah staf ditambahkan (juga dikirim via email bila mailer aktif).
            </p>

            {modalOpen ? (
                <StaffFormModal
                    key={editing?.id ?? 'new'}
                    open={modalOpen}
                    onClose={() => setModalOpen(false)}
                    member={editing}
                    properties={properties}
                    presets={presets}
                    permissionLabels={permissionLabels}
                />
            ) : null}
        </>
    );
}
