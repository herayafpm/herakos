<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Tenancy;
use App\Models\Unit;
use App\Models\User;
use App\Support\Permissions;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class ReportService
{
    /**
     * @return array<string, mixed>
     */
    public function build(User $user, CarbonInterface $from, CarbonInterface $to, ?int $propertyFilter = null): array
    {
        $from = Carbon::parse($from)->startOfDay();
        $to = Carbon::parse($to)->endOfDay();

        $accessible = $user->accessiblePropertyIds();

        if ($propertyFilter !== null) {
            $accessible = in_array($propertyFilter, $accessible, true) ? [$propertyFilter] : [];
        }

        $viewIds = array_values(array_filter($accessible, fn (int $id): bool => $user->isManager()
            || $user->hasPermissionOn($id, Permissions::REPORTS_VIEW)
            || $user->hasPermissionOn($id, Permissions::REPORTS_FINANCE)));

        $financeIds = array_values(array_filter($accessible, fn (int $id): bool => $user->isManager()
            || $user->hasPermissionOn($id, Permissions::REPORTS_FINANCE)));

        $canFinance = $financeIds !== [];

        $viewProperties = Property::query()->whereIn('id', $viewIds)->orderBy('name')->get(['id', 'name', 'city', 'type']);
        $financeProperties = Property::query()->whereIn('id', $financeIds)->orderBy('name')->get(['id', 'name', 'city', 'type']);

        $finance = $canFinance ? $this->buildFinance($from, $to, $financeIds, $financeProperties) : null;
        $occupancy = $this->buildOccupancy($viewIds, $viewProperties);
        $bookings = $this->buildBookings($from, $to, $viewIds, $canFinance ? $finance['dp_received'] : 0.0);
        $auditLogs = $user->isManager() ? $this->buildAuditLogs($from, $to, $accessible) : [];

        return [
            'period' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
            ],
            'property_filter' => $propertyFilter,
            'can_finance' => $canFinance,
            'is_owner' => $user->isManager(),
            'view_properties' => $viewProperties->map(fn (Property $property): array => [
                'id' => $property->id,
                'name' => $property->name,
                'city' => $property->city,
                'type_label' => $property->typeLabel(),
            ])->all(),
            'finance' => $finance,
            'occupancy' => $occupancy,
            'bookings' => $bookings,
            'audit_logs' => $auditLogs,
        ];
    }

    /**
     * @param  list<int>  $propertyIds
     * @param  Collection<int, Property>  $properties
     * @return array<string, mixed>
     */
    private function buildFinance(CarbonInterface $from, CarbonInterface $to, array $propertyIds, $properties): array
    {
        $payments = Payment::query()
            ->with(['property', 'verifier', 'booking.unit', 'invoice.tenancy.unit', 'invoice.tenancy.tenant'])
            ->whereIn('property_id', $propertyIds)
            ->where('status', Payment::STATUS_VERIFIED)
            ->whereBetween('paid_at', [$from, $to])
            ->orderBy('paid_at')
            ->get();

        $expenses = Expense::query()
            ->with(['property', 'category', 'recorder'])
            ->whereIn('property_id', $propertyIds)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('date')
            ->get();

        $incomeByMethod = [];
        $incomeByProperty = [];
        $monthly = [];

        foreach ($properties as $property) {
            $incomeByProperty[$property->id] = [
                'property_id' => $property->id,
                'property' => $property->name,
                'income' => 0.0,
                'expense' => 0.0,
                'net' => 0.0,
            ];
        }

        $cursor = $from->copy()->startOfMonth();

        while ($cursor->lte($to)) {
            $key = $cursor->format('Y-m');
            $monthly[$key] = [
                'month' => $key,
                'label' => $cursor->copy()->translatedFormat('M Y'),
                'income' => 0.0,
                'expense' => 0.0,
                'net' => 0.0,
            ];
            $cursor = $cursor->copy()->addMonthNoOverflow()->startOfMonth();
        }

        $incomeRecords = [];
        $dpReceived = 0.0;

        foreach ($payments as $payment) {
            $amount = (float) $payment->amount;
            $method = $payment->method;
            $incomeByMethod[$method] = ($incomeByMethod[$method] ?? 0.0) + $amount;

            if (isset($incomeByProperty[$payment->property_id])) {
                $incomeByProperty[$payment->property_id]['income'] += $amount;
            }

            $monthKey = $payment->paid_at?->format('Y-m') ?? $from->format('Y-m');

            if (isset($monthly[$monthKey])) {
                $monthly[$monthKey]['income'] += $amount;
            }

            $isBookingPayment = $payment->booking_id !== null;

            if ($isBookingPayment) {
                $dpReceived += $amount;
            }

            $unitName = $payment->booking?->unit?->name ?? $payment->invoice?->tenancy?->unit?->name;
            $tenantName = $payment->booking?->guest_name ?? $payment->invoice?->tenancy?->tenant?->name;

            $incomeRecords[] = [
                'id' => $payment->id,
                'date' => $payment->paid_at?->format('Y-m-d H:i'),
                'property' => $payment->property?->name,
                'unit' => $unitName,
                'tenant' => $tenantName,
                'type' => $isBookingPayment ? 'DP Booking' : 'Sewa',
                'method' => $payment->methodLabel(),
                'amount' => $amount,
                'verifier' => $payment->verifier?->name,
            ];
        }

        $expenseByCategory = [];
        $expenseRecords = [];

        foreach ($expenses as $expense) {
            $amount = (float) $expense->amount;
            $categoryName = $expense->category?->name ?? 'Tanpa kategori';

            if (! isset($expenseByCategory[$categoryName])) {
                $expenseByCategory[$categoryName] = ['category' => $categoryName, 'amount' => 0.0, 'count' => 0];
            }

            $expenseByCategory[$categoryName]['amount'] += $amount;
            $expenseByCategory[$categoryName]['count']++;

            if (isset($incomeByProperty[$expense->property_id])) {
                $incomeByProperty[$expense->property_id]['expense'] += $amount;
            }

            $monthKey = $expense->date->format('Y-m');

            if (isset($monthly[$monthKey])) {
                $monthly[$monthKey]['expense'] += $amount;
            }

            $expenseRecords[] = [
                'id' => $expense->id,
                'date' => $expense->date->format('Y-m-d'),
                'property' => $expense->property?->name,
                'category' => $categoryName,
                'description' => $expense->description,
                'amount' => $amount,
                'recorder' => $expense->recorder?->name,
            ];
        }

        foreach ($incomeByProperty as &$row) {
            $row['net'] = $row['income'] - $row['expense'];
        }
        unset($row);

        foreach ($monthly as &$row) {
            $row['net'] = $row['income'] - $row['expense'];
        }
        unset($row);

        $totalIncome = (float) $payments->sum('amount');
        $totalExpense = (float) $expenses->sum('amount');

        $receivables = Invoice::query()
            ->with(['property', 'tenancy.unit', 'tenancy.tenant', 'payments'])
            ->whereIn('property_id', $propertyIds)
            ->whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL])
            ->orderBy('due_date')
            ->get()
            ->map(function (Invoice $invoice): array {
                return [
                    'id' => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                    'property' => $invoice->property?->name,
                    'unit' => $invoice->tenancy?->unit?->name,
                    'tenant' => $invoice->tenancy?->tenant?->name,
                    'due_date' => $invoice->due_date->toDateString(),
                    'amount' => (float) $invoice->amount,
                    'paid' => $invoice->paidAmount(),
                    'remaining' => $invoice->remainingAmount(),
                    'status_label' => $invoice->statusLabel(),
                    'overdue' => $invoice->isOverdue(),
                    'bucket' => $invoice->overdueBucket(),
                ];
            })
            ->filter(fn (array $row): bool => $row['remaining'] > 0)
            ->values();

        $aging = [
            'Belum jatuh tempo' => 0.0,
            '1–30 hari' => 0.0,
            '31–60 hari' => 0.0,
            '> 60 hari' => 0.0,
        ];

        foreach ($receivables as $receivable) {
            $bucket = $receivable['overdue'] ? $receivable['bucket'] : 'Belum jatuh tempo';

            if (isset($aging[$bucket])) {
                $aging[$bucket] += $receivable['remaining'];
            }
        }

        $pendingPayments = Payment::query()
            ->with(['property', 'invoice.tenancy.tenant', 'booking'])
            ->whereIn('property_id', $propertyIds)
            ->where('status', Payment::STATUS_PENDING)
            ->latest()
            ->get()
            ->map(fn (Payment $payment): array => [
                'id' => $payment->id,
                'property' => $payment->property?->name,
                'invoice_number' => $payment->invoice?->invoice_number,
                'booking_code' => $payment->booking?->booking_code,
                'tenant' => $payment->invoice?->tenancy?->tenant?->name ?? $payment->booking?->guest_name,
                'amount' => (float) $payment->amount,
                'method' => $payment->methodLabel(),
                'created_at' => $payment->created_at?->format('Y-m-d H:i'),
            ])
            ->all();

        return [
            'summary' => [
                'income' => $totalIncome,
                'expense' => $totalExpense,
                'net' => $totalIncome - $totalExpense,
                'dp_received' => $dpReceived,
                'rent_income' => $totalIncome - $dpReceived,
                'outstanding' => (float) $receivables->sum('remaining'),
                'overdue' => (float) $receivables->where('overdue', true)->sum('remaining'),
                'pending_verification_count' => count($pendingPayments),
                'pending_verification_amount' => (float) collect($pendingPayments)->sum('amount'),
            ],
            'income_by_method' => collect($incomeByMethod)
                ->map(fn (float $amount, string $method): array => [
                    'method' => match ($method) {
                        Payment::METHOD_QRIS => 'QRIS',
                        Payment::METHOD_TRANSFER => 'Transfer bank',
                        Payment::METHOD_CASH => 'Tunai',
                        default => ucfirst($method),
                    },
                    'amount' => $amount,
                ])
                ->values()
                ->all(),
            'income_by_property' => array_values($incomeByProperty),
            'monthly_series' => array_values($monthly),
            'expenses_by_category' => collect(array_values($expenseByCategory))->sortByDesc('amount')->values()->all(),
            'receivables' => $receivables->all(),
            'aging' => $aging,
            'pending_payments' => $pendingPayments,
            'income_records' => $incomeRecords,
            'expense_records' => $expenseRecords,
            'dp_received' => $dpReceived,
        ];
    }

    /**
     * @param  list<int>  $propertyIds
     * @param  Collection<int, Property>  $properties
     * @return array<string, mixed>
     */
    private function buildOccupancy(array $propertyIds, $properties): array
    {
        $rows = [];
        $totalUnits = 0;
        $totalActiveUnits = 0;
        $totalOccupied = 0;

        foreach ($properties as $property) {
            $units = Unit::query()->where('property_id', $property->id)->get(['id', 'status']);
            $unitIds = $units->pluck('id')->all();

            $occupiedIds = Tenancy::query()
                ->whereIn('unit_id', $unitIds)
                ->where('status', Tenancy::STATUS_ACTIVE)
                ->whereDate('start_date', '<=', today())
                ->where(function ($query): void {
                    $query->whereNull('end_date')->orWhereDate('end_date', '>=', today());
                })
                ->pluck('unit_id')
                ->unique()
                ->all();

            $activeUnits = $units->where('status', Unit::STATUS_ACTIVE)->count();
            $occupied = count($occupiedIds);
            $maintenance = $units->where('status', Unit::STATUS_MAINTENANCE)->count();
            $inactive = $units->where('status', Unit::STATUS_INACTIVE)->count();

            $rows[] = [
                'property_id' => $property->id,
                'property' => $property->name,
                'city' => $property->city,
                'total_units' => $units->count(),
                'active_units' => $activeUnits,
                'occupied' => $occupied,
                'available' => max(0, $activeUnits - $occupied),
                'maintenance' => $maintenance,
                'inactive' => $inactive,
                'occupancy_rate' => $activeUnits > 0 ? round($occupied / $activeUnits * 100, 1) : 0.0,
            ];

            $totalUnits += $units->count();
            $totalActiveUnits += $activeUnits;
            $totalOccupied += $occupied;
        }

        return [
            'rows' => $rows,
            'summary' => [
                'total_units' => $totalUnits,
                'active_units' => $totalActiveUnits,
                'occupied' => $totalOccupied,
                'available' => max(0, $totalActiveUnits - $totalOccupied),
                'occupancy_rate' => $totalActiveUnits > 0 ? round($totalOccupied / $totalActiveUnits * 100, 1) : 0.0,
            ],
        ];
    }

    /**
     * @param  list<int>  $propertyIds
     * @return array<string, mixed>
     */
    private function buildBookings(CarbonInterface $from, CarbonInterface $to, array $propertyIds, float $dpReceived): array
    {
        $bookings = Booking::query()
            ->whereIn('property_id', $propertyIds)
            ->whereBetween('created_at', [$from, $to])
            ->get(['id', 'status', 'dp_amount', 'property_id']);

        $counts = [];

        foreach ([
            Booking::STATUS_PENDING_PAYMENT,
            Booking::STATUS_WAITING_VERIFICATION,
            Booking::STATUS_CONFIRMED,
            Booking::STATUS_CONVERTED,
            Booking::STATUS_REJECTED,
            Booking::STATUS_EXPIRED,
            Booking::STATUS_CANCELLED,
        ] as $status) {
            $counts[$status] = $bookings->where('status', $status)->count();
        }

        $total = $bookings->count();
        $converted = $counts[Booking::STATUS_CONVERTED];
        $confirmed = $counts[Booking::STATUS_CONFIRMED];

        return [
            'total' => $total,
            'counts' => [
                ['status' => 'Menunggu pembayaran', 'count' => $counts[Booking::STATUS_PENDING_PAYMENT]],
                ['status' => 'Menunggu verifikasi', 'count' => $counts[Booking::STATUS_WAITING_VERIFICATION]],
                ['status' => 'Terkonfirmasi', 'count' => $confirmed],
                ['status' => 'Dikonversi', 'count' => $converted],
                ['status' => 'Ditolak', 'count' => $counts[Booking::STATUS_REJECTED]],
                ['status' => 'Kedaluwarsa', 'count' => $counts[Booking::STATUS_EXPIRED]],
                ['status' => 'Dibatalkan', 'count' => $counts[Booking::STATUS_CANCELLED]],
            ],
            'converted' => $converted,
            'conversion_rate' => $total > 0 ? round(($converted + $confirmed) / $total * 100, 1) : 0.0,
            'dp_received' => $dpReceived,
        ];
    }

    /**
     * @param  list<int>  $propertyIds
     * @return list<array<string, mixed>>
     */
    private function buildAuditLogs(CarbonInterface $from, CarbonInterface $to, array $propertyIds): array
    {
        return ActivityLog::query()
            ->with(['user', 'property'])
            ->where(function ($query) use ($from, $to, $propertyIds): void {
                $query->whereBetween('created_at', [$from, $to])
                    ->where(function ($inner) use ($propertyIds): void {
                        $inner->whereIn('property_id', $propertyIds)->orWhereNull('property_id');
                    });
            })
            ->latest()
            ->limit(100)
            ->get()
            ->map(fn (ActivityLog $log): array => [
                'id' => $log->id,
                'created_at' => $log->created_at?->format('Y-m-d H:i'),
                'user' => $log->user?->name ?? 'Pengunjung/Sistem',
                'role' => $log->user?->roleLabel(),
                'property' => $log->property?->name,
                'action' => $log->action,
                'description' => $log->description,
            ])
            ->all();
    }
}
