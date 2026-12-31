<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Property;
use App\Models\Tenancy;
use App\Models\Unit;
use App\Support\Permissions;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class AvailabilityController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $propertyIds = array_values(array_filter(
            $user->accessiblePropertyIds(),
            fn (int $id): bool => $user->hasPermissionOn($id, Permissions::UNITS_MANAGE)
                || $user->hasPermissionOn($id, Permissions::TENANCIES_MANAGE)
                || $user->hasPermissionOn($id, Permissions::BOOKINGS_VIEW)
                || $user->hasPermissionOn($id, Permissions::BOOKINGS_MANAGE),
        ));

        abort_if($propertyIds === [], 403);

        $month = $this->parseMonth($request->query('month'));
        $monthStart = $month->copy()->startOfMonth();
        $monthEnd = $month->copy()->endOfMonth();
        $daysInMonth = $month->daysInMonth;
        $isCurrentMonth = $monthStart->isSameMonth(today());
        $todayDay = $isCurrentMonth ? today()->day : null;

        $query = Unit::query()
            ->with('property')
            ->whereIn('property_id', $propertyIds);

        if ($request->filled('property_id')) {
            $requestedProperty = $request->integer('property_id');

            if (in_array($requestedProperty, $propertyIds, true)) {
                $query->where('property_id', $requestedProperty);
            }
        }

        $units = $query->get()
            ->sortBy(fn (Unit $unit): string => sprintf('%s|%05d|%s', (string) $unit->property?->name, (int) $unit->sort_order, $unit->name))
            ->values();

        $unitIds = $units->pluck('id')->all();

        $tenancies = Tenancy::query()
            ->with('tenant')
            ->whereIn('unit_id', $unitIds)
            ->where('status', Tenancy::STATUS_ACTIVE)
            ->whereDate('start_date', '<=', $monthEnd->toDateString())
            ->where(function ($inner) use ($monthStart): void {
                $inner->whereNull('end_date')->orWhereDate('end_date', '>=', $monthStart->toDateString());
            })
            ->get()
            ->groupBy('unit_id');

        $bookings = Booking::query()
            ->whereIn('unit_id', $unitIds)
            ->whereIn('status', [Booking::STATUS_PENDING_PAYMENT, Booking::STATUS_WAITING_VERIFICATION, Booking::STATUS_CONFIRMED])
            ->whereDate('start_date', '<=', $monthEnd->toDateString())
            ->whereDate('end_date', '>=', $monthStart->toDateString())
            ->get()
            ->groupBy('unit_id');

        $rows = $units->map(function (Unit $unit) use ($tenancies, $bookings, $monthStart, $monthEnd, $daysInMonth, $todayDay): array {
            $events = [];

            foreach ($tenancies->get($unit->id, collect()) as $tenancy) {
                $range = $this->clipRange($tenancy->start_date, $tenancy->end_date, $monthStart, $monthEnd, $daysInMonth);

                $events[] = [
                    'type' => 'contract',
                    'label' => $tenancy->tenant?->name ?? 'Penghuni',
                    'status_label' => 'Kontrak aktif',
                    'color' => 'emerald',
                    'start_day' => $range['start_day'],
                    'end_day' => $range['end_day'],
                    'start_date' => $tenancy->start_date->toDateString(),
                    'end_date' => $tenancy->end_date?->toDateString(),
                    'url' => '/manage/kontrak/'.$tenancy->id,
                ];
            }

            foreach ($bookings->get($unit->id, collect()) as $booking) {
                $range = $this->clipRange($booking->start_date, $booking->end_date, $monthStart, $monthEnd, $daysInMonth);

                $events[] = [
                    'type' => 'booking',
                    'label' => $booking->guest_name,
                    'status_label' => $booking->statusLabel(),
                    'color' => 'sky',
                    'start_day' => $range['start_day'],
                    'end_day' => $range['end_day'],
                    'start_date' => $booking->start_date->toDateString(),
                    'end_date' => $booking->end_date->toDateString(),
                    'url' => '/manage/booking',
                ];
            }

            if ($unit->status === Unit::STATUS_MAINTENANCE) {
                $events[] = [
                    'type' => 'maintenance',
                    'label' => 'Unit dalam perawatan',
                    'status_label' => 'Perawatan',
                    'color' => 'amber',
                    'start_day' => 1,
                    'end_day' => $daysInMonth,
                    'start_date' => $monthStart->toDateString(),
                    'end_date' => $monthEnd->toDateString(),
                    'url' => '/manage/unit',
                ];
            } elseif ($unit->status === Unit::STATUS_INACTIVE) {
                $events[] = [
                    'type' => 'inactive',
                    'label' => 'Unit nonaktif',
                    'status_label' => 'Nonaktif',
                    'color' => 'slate',
                    'start_day' => 1,
                    'end_day' => $daysInMonth,
                    'start_date' => $monthStart->toDateString(),
                    'end_date' => $monthEnd->toDateString(),
                    'url' => '/manage/unit',
                ];
            }

            $priorities = ['free' => 0, 'inactive' => 1, 'maintenance' => 1, 'booking' => 2, 'contract' => 3];
            $markers = array_fill(0, $daysInMonth, 'free');

            foreach ($events as $event) {
                for ($day = $event['start_day']; $day <= $event['end_day']; $day++) {
                    $current = $markers[$day - 1];

                    if ($priorities[$event['type']] >= $priorities[$current]) {
                        $markers[$day - 1] = $event['type'];
                    }
                }
            }

            return [
                'id' => $unit->id,
                'name' => $unit->name,
                'property_id' => $unit->property_id,
                'property' => $unit->property?->name,
                'unit_status' => $unit->status,
                'unit_status_label' => $unit->statusLabel(),
                'unit_status_color' => match ($unit->status) {
                    Unit::STATUS_ACTIVE => 'emerald',
                    Unit::STATUS_MAINTENANCE => 'amber',
                    default => 'slate',
                },
                'markers' => $markers,
                'free_days' => count(array_filter($markers, fn (string $marker): bool => $marker === 'free')),
                'today_marker' => $todayDay ? $markers[$todayDay - 1] : null,
                'events' => $events,
            ];
        })->all();

        $summary = [
            'units_count' => count($rows),
            'free_units' => count(array_filter($rows, fn (array $row): bool => $row['events'] === [])),
            'contract_units' => count(array_filter($rows, fn (array $row): bool => collect($row['events'])->contains('type', 'contract'))),
            'booking_units' => count(array_filter($rows, fn (array $row): bool => collect($row['events'])->contains('type', 'booking'))),
            'maintenance_units' => count(array_filter($rows, fn (array $row): bool => collect($row['events'])->contains('type', 'maintenance'))),
        ];

        return Inertia::render('Manage/Availability/Index', [
            'units' => $rows,
            'summary' => $summary,
            'month' => $monthStart->format('Y-m'),
            'month_label' => $monthStart->translatedFormat('F Y'),
            'days_in_month' => $daysInMonth,
            'today_day' => $todayDay,
            'prev_month' => $monthStart->copy()->subMonthNoOverflow()->format('Y-m'),
            'next_month' => $monthStart->copy()->addMonthNoOverflow()->format('Y-m'),
            'properties' => Property::query()
                ->whereIn('id', $propertyIds)
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (Property $property): array => ['id' => $property->id, 'name' => $property->name])
                ->all(),
            'filters' => [
                'property_id' => $request->integer('property_id') ?: null,
                'month' => $monthStart->format('Y-m'),
            ],
        ]);
    }

    /**
     * @return array{start_day: int, end_day: int}
     */
    private function clipRange(Carbon $start, ?Carbon $end, Carbon $monthStart, Carbon $monthEnd, int $daysInMonth): array
    {
        $startDay = $start->lt($monthStart) ? 1 : $start->day;
        $endDay = ! $end || $end->gt($monthEnd) ? $daysInMonth : $end->day;

        return [
            'start_day' => max(1, min($daysInMonth, $startDay)),
            'end_day' => max(1, min($daysInMonth, $endDay)),
        ];
    }

    private function parseMonth(mixed $value): Carbon
    {
        if (is_string($value) && preg_match('/^\d{4}-\d{2}$/', $value)) {
            try {
                return Carbon::createFromFormat('!Y-m', $value)->startOfMonth();
            } catch (Throwable) {
                // abaikan dan pakai bulan berjalan
            }
        }

        return today()->startOfMonth();
    }
}
