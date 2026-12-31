import { Head, Link, router } from '@inertiajs/react';
import { CalendarDays, ChevronLeft, ChevronRight, Wrench } from 'lucide-react';
import { useState } from 'react';
import { Badge, EmptyState, Field, PageHeader, SectionCard, StatCard, formatDate } from '../../../Components/ui';

interface AvailabilityEvent {
    type: 'contract' | 'booking' | 'maintenance' | 'inactive';
    label: string;
    status_label: string;
    color: string;
    start_day: number;
    end_day: number;
    start_date: string;
    end_date: string | null;
    url: string;
}

interface UnitRow {
    id: number;
    name: string;
    property_id: number;
    property: string | null;
    unit_status: string;
    unit_status_label: string;
    unit_status_color: string;
    markers: string[];
    free_days: number;
    today_marker: string | null;
    events: AvailabilityEvent[];
}

interface Summary {
    units_count: number;
    free_units: number;
    contract_units: number;
    booking_units: number;
    maintenance_units: number;
}

interface Option {
    id: number;
    name: string;
}

interface Props {
    units: UnitRow[];
    summary: Summary;
    month: string;
    month_label: string;
    days_in_month: number;
    today_day: number | null;
    prev_month: string;
    next_month: string;
    properties: Option[];
    filters: { property_id: number | null; month: string };
}

const markerClasses: Record<string, string> = {
    free: 'border-slate-200 bg-slate-50 text-slate-400',
    contract: 'border-emerald-600 bg-emerald-500 text-white',
    booking: 'border-sky-600 bg-sky-500 text-white',
    maintenance: 'border-amber-500 bg-amber-400 text-amber-950',
    inactive: 'border-slate-400 bg-slate-300 text-slate-700',
};

const markerLabels: Record<string, string> = {
    free: 'Kosong',
    contract: 'Kontrak aktif',
    booking: 'Booking',
    maintenance: 'Perawatan',
    inactive: 'Nonaktif',
};

const eventBadgeColor: Record<string, string> = {
    contract: 'emerald',
    booking: 'sky',
    maintenance: 'amber',
    inactive: 'slate',
};

export default function AvailabilityIndex({
    units,
    summary,
    month,
    month_label,
    days_in_month,
    today_day,
    prev_month,
    next_month,
    properties,
    filters,
}: Props) {
    const [propertyId, setPropertyId] = useState(filters.property_id ? String(filters.property_id) : '');
    const [year, monthNumber] = month.split('-').map(Number);

    const go = (next: { month?: string; property_id?: string }) => {
        const targetMonth = next.month ?? month;
        const targetProperty = next.property_id !== undefined ? next.property_id : propertyId;
        router.get(
            '/manage/kalender',
            { month: targetMonth, property_id: targetProperty || undefined },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const days = Array.from({ length: days_in_month }, (_, index) => {
        const day = index + 1;
        const date = new Date(year, monthNumber - 1, day);
        const weekday = date.toLocaleDateString('id-ID', { weekday: 'narrow' });
        const isWeekend = [0, 6].includes(date.getDay());

        return { day, weekday, isWeekend };
    });

    return (
        <>
            <Head title="Kalender Ketersediaan" />
            <PageHeader
                title="Kalender Ketersediaan Unit"
                description="Timeline kontrak aktif, booking yang menahan slot, dan masa perawatan tiap unit dalam satu bulan."
            >
                <button type="button" onClick={() => go({ month: prev_month })} className="hk-btn hk-btn-secondary hk-btn-sm" title="Bulan sebelumnya">
                    <ChevronLeft className="h-4 w-4" /> Sebelumnya
                </button>
                <span className="inline-flex items-center gap-1.5 rounded-xl bg-emerald-50 px-3.5 py-2 text-sm font-bold text-emerald-800">
                    <CalendarDays className="h-4 w-4" /> {month_label}
                </span>
                <button type="button" onClick={() => go({ month: next_month })} className="hk-btn hk-btn-secondary hk-btn-sm" title="Bulan berikutnya">
                    Berikutnya <ChevronRight className="h-4 w-4" />
                </button>
            </PageHeader>

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                <StatCard label="Total unit" value={summary.units_count} hint={month_label} color="slate" icon={<CalendarDays className="h-5 w-5" />} />
                <StatCard label="Kosong sebulan penuh" value={summary.free_units} hint="Tanpa kontrak/booking/perawatan" color="emerald" icon={<CalendarDays className="h-5 w-5" />} />
                <StatCard label="Ada kontrak aktif" value={summary.contract_units} hint="Unit terisi" color="teal" icon={<CalendarDays className="h-5 w-5" />} />
                <StatCard label="Ada booking" value={summary.booking_units} hint="Hold/terkonfirmasi" color="sky" icon={<CalendarDays className="h-5 w-5" />} />
                <StatCard label="Perawatan" value={summary.maintenance_units} hint="Unit berstatus maintenance" color="amber" icon={<Wrench className="h-5 w-5" />} />
            </div>

            <SectionCard title="Filter kalender" className="mt-6">
                <div className="grid gap-4 sm:grid-cols-3">
                    <Field label="Properti">
                        <select
                            value={propertyId}
                            onChange={(event) => {
                                setPropertyId(event.target.value);
                                go({ property_id: event.target.value });
                            }}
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
                    <Field label="Bulan">
                        <input type="month" value={month} onChange={(event) => event.target.value && go({ month: event.target.value })} className="hk-input" />
                    </Field>
                    <div className="flex items-end">
                        <div className="flex flex-wrap items-center gap-2 text-[11px] font-medium text-slate-600">
                            {(['free', 'contract', 'booking', 'maintenance', 'inactive'] as const).map((marker) => (
                                <span key={marker} className="inline-flex items-center gap-1.5">
                                    <span className={`inline-block h-3.5 w-3.5 rounded border ${markerClasses[marker]}`} />
                                    {markerLabels[marker]}
                                </span>
                            ))}
                        </div>
                    </div>
                </div>
            </SectionCard>

            <div className="mt-6 space-y-5">
                {units.length === 0 ? (
                    <div className="hk-card">
                        <EmptyState title="Belum ada unit" description="Tambahkan unit pada properti terlebih dahulu untuk melihat kalender ketersediaan." />
                    </div>
                ) : (
                    units.map((unit) => (
                        <section key={unit.id} className="hk-card overflow-hidden">
                            <div className="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 px-5 py-3.5">
                                <div className="min-w-0">
                                    <p className="text-sm font-bold text-slate-900">
                                        {unit.property ?? '-'} · {unit.name}
                                    </p>
                                    <p className="mt-0.5 text-xs text-slate-500">
                                        {unit.free_days} hari kosong pada {month_label}
                                        {unit.today_marker ? ` · Hari ini: ${markerLabels[unit.today_marker] ?? unit.today_marker}` : ''}
                                    </p>
                                </div>
                                <Badge color={unit.unit_status_color}>{unit.unit_status_label}</Badge>
                            </div>

                            <div className="overflow-x-auto p-4">
                                <div className="min-w-max">
                                    <div className="flex gap-[3px]">
                                        <div className="w-32 shrink-0 pr-2 text-[11px] font-semibold tracking-wide text-slate-400 uppercase">Tanggal</div>
                                        {days.map((item) => (
                                            <div
                                                key={item.day}
                                                className={`flex h-9 w-6 shrink-0 flex-col items-center justify-center rounded-md text-[10px] leading-none ${
                                                    today_day === item.day ? 'bg-emerald-600 font-bold text-white' : item.isWeekend ? 'bg-slate-100 text-rose-500' : 'text-slate-500'
                                                }`}
                                            >
                                                <span>{item.weekday}</span>
                                                <span className="mt-0.5 font-semibold">{item.day}</span>
                                            </div>
                                        ))}
                                    </div>

                                    <div className="mt-1.5 flex items-center gap-[3px]">
                                        <div className="w-32 shrink-0 truncate pr-2 text-xs font-medium text-slate-600" title={unit.events[0]?.label ?? 'Tersedia'}>
                                            {unit.events.length > 0 ? unit.events[0].label : 'Tersedia'}
                                        </div>
                                        {unit.markers.map((marker, index) => (
                                            <div
                                                key={index}
                                                title={`${index + 1} ${month_label}: ${markerLabels[marker] ?? marker}`}
                                                className={`flex h-8 w-6 shrink-0 items-center justify-center rounded-md border text-[10px] font-semibold ${
                                                    markerClasses[marker] ?? markerClasses.free
                                                } ${today_day === index + 1 ? 'ring-2 ring-slate-900/50 ring-offset-1' : ''}`}
                                            >
                                                {index + 1}
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            </div>

                            {unit.events.length > 0 ? (
                                <div className="flex flex-wrap gap-2 border-t border-slate-100 bg-slate-50/60 px-5 py-3">
                                    {unit.events.map((event, index) => (
                                        <Link
                                            key={`${event.type}-${index}`}
                                            href={event.url}
                                            className="inline-flex max-w-full items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-700 transition hover:border-emerald-300"
                                        >
                                            <Badge color={eventBadgeColor[event.type] ?? 'slate'}>{event.status_label}</Badge>
                                            <span className="truncate font-semibold text-slate-900">{event.label}</span>
                                            <span className="whitespace-nowrap text-slate-500">
                                                {formatDate(event.start_date)} – {event.end_date ? formatDate(event.end_date) : 'tanpa batas'}
                                            </span>
                                        </Link>
                                    ))}
                                </div>
                            ) : null}
                        </section>
                    ))
                )}
            </div>
        </>
    );
}
