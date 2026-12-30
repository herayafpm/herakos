<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Tenancy;
use App\Models\Unit;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $propertyIds = $user->accessiblePropertyIds();

        $financeIds = array_values(array_filter($propertyIds, fn (int $id): bool => $user->isManager()
            || $user->hasPermissionOn($id, Permissions::REPORTS_FINANCE)));
        $bookingIds = array_values(array_filter($propertyIds, fn (int $id): bool => $user->isManager()
            || $user->hasPermissionOn($id, Permissions::BOOKINGS_VIEW)
            || $user->hasPermissionOn($id, Permissions::BOOKINGS_MANAGE)
            || $user->hasPermissionOn($id, Permissions::BOOKINGS_VERIFY)));
        $verifyPaymentIds = array_values(array_filter($propertyIds, fn (int $id): bool => $user->isManager()
            || $user->hasPermissionOn($id, Permissions::PAYMENTS_VERIFY)));
        $verifyBookingIds = array_values(array_filter($propertyIds, fn (int $id): bool => $user->isManager()
            || $user->hasPermissionOn($id, Permissions::BOOKINGS_VERIFY)));

        $units = Unit::query()->whereIn('property_id', $propertyIds)->get(['id', 'property_id', 'status']);
        $activeUnitIds = $units->where('status', Unit::STATUS_ACTIVE)->pluck('id')->all();

        $occupiedUnitIds = Tenancy::query()
            ->whereIn('property_id', $propertyIds)
            ->where('status', Tenancy::STATUS_ACTIVE)
            ->whereDate('start_date', '<=', today())
            ->where(function ($query): void {
                $query->whereNull('end_date')->orWhereDate('end_date', '>=', today());
            })
            ->pluck('unit_id')
            ->unique()
            ->all();

        $occupiedActive = count(array_intersect($activeUnitIds, $occupiedUnitIds));
        $activeCount = count($activeUnitIds);

        $stats = [
            'properties_count' => count($propertyIds),
            'units_count' => $units->count(),
            'active_units' => $activeCount,
            'occupied_units' => $occupiedActive,
            'available_units' => max(0, $activeCount - $occupiedActive),
            'maintenance_units' => $units->where('status', Unit::STATUS_MAINTENANCE)->count(),
            'occupancy_rate' => $activeCount > 0 ? round($occupiedActive / $activeCount * 100, 1) : 0.0,
        ];

        $finance = null;

        if ($financeIds !== []) {
            $monthIncome = (float) Payment::query()
                ->whereIn('property_id', $financeIds)
                ->where('status', Payment::STATUS_VERIFIED)
                ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->sum('amount');

            $openInvoices = Invoice::query()
                ->whereIn('property_id', $financeIds)
                ->whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL])
                ->with('payments')
                ->get();

            $finance = [
                'month_income' => $monthIncome,
                'outstanding' => (float) $openInvoices->sum(fn (Invoice $invoice): float => $invoice->remainingAmount()),
                'overdue_count' => $openInvoices->filter(fn (Invoice $invoice): bool => $invoice->isOverdue())->count(),
            ];
        }

        $pendingVerifications = [
            'payments_count' => $verifyPaymentIds === [] ? 0 : Payment::query()
                ->whereIn('property_id', $verifyPaymentIds)
                ->where('status', Payment::STATUS_PENDING)
                ->count(),
            'payments_amount' => $verifyPaymentIds === [] ? 0.0 : (float) Payment::query()
                ->whereIn('property_id', $verifyPaymentIds)
                ->where('status', Payment::STATUS_PENDING)
                ->sum('amount'),
            'bookings_count' => $verifyBookingIds === [] ? 0 : Booking::query()
                ->whereIn('property_id', $verifyBookingIds)
                ->where('status', Booking::STATUS_WAITING_VERIFICATION)
                ->count(),
        ];

        $recentPayments = $financeIds === [] ? [] : Payment::query()
            ->with(['property', 'invoice.tenancy.unit', 'invoice.tenancy.tenant', 'booking.unit'])
            ->whereIn('property_id', $financeIds)
            ->latest()
            ->limit(6)
            ->get()
            ->map(fn (Payment $payment): array => [
                'id' => $payment->id,
                'property' => $payment->property?->name,
                'type' => $payment->booking_id ? 'DP Booking' : 'Tagihan',
                'reference' => $payment->booking?->booking_code ?? $payment->invoice?->invoice_number,
                'payer' => $payment->booking?->guest_name ?? $payment->invoice?->tenancy?->tenant?->name,
                'unit' => $payment->booking?->unit?->name ?? $payment->invoice?->tenancy?->unit?->name,
                'amount' => (float) $payment->amount,
                'method' => $payment->methodLabel(),
                'status' => $payment->status,
                'status_label' => $payment->statusLabel(),
                'status_color' => $payment->statusColor(),
            ])
            ->all();

        $recentBookings = $bookingIds === [] ? [] : Booking::query()
            ->with(['property', 'unit'])
            ->whereIn('property_id', $bookingIds)
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (Booking $booking): array => [
                'id' => $booking->id,
                'booking_code' => $booking->booking_code,
                'property' => $booking->property?->name,
                'unit' => $booking->unit?->name,
                'guest_name' => $booking->guest_name,
                'start_date' => $booking->start_date->toDateString(),
                'end_date' => $booking->end_date->toDateString(),
                'dp_amount' => (float) $booking->dp_amount,
                'status' => $booking->status,
                'status_label' => $booking->statusLabel(),
                'status_color' => $booking->statusColor(),
            ])
            ->all();

        $overdueInvoices = $financeIds === [] ? [] : Invoice::query()
            ->with(['tenancy.unit', 'tenancy.tenant', 'payments'])
            ->whereIn('property_id', $financeIds)
            ->whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL])
            ->whereDate('due_date', '<', today())
            ->orderBy('due_date')
            ->limit(5)
            ->get()
            ->map(fn (Invoice $invoice): array => [
                'id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'unit' => $invoice->tenancy?->unit?->name,
                'tenant' => $invoice->tenancy?->tenant?->name,
                'due_date' => $invoice->due_date->toDateString(),
                'remaining' => $invoice->remainingAmount(),
                'days_late' => (int) $invoice->due_date->diffInDays(today()),
            ])
            ->all();

        return Inertia::render('Manage/Dashboard', [
            'stats' => $stats,
            'finance' => $finance,
            'pendingVerifications' => $pendingVerifications,
            'recentPayments' => $recentPayments,
            'recentBookings' => $recentBookings,
            'overdueInvoices' => $overdueInvoices,
            'propertiesCount' => Property::query()->whereIn('id', $propertyIds)->count(),
        ]);
    }
}
