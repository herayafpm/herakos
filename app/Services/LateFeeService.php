<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Property;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class LateFeeService
{
    public function __construct(private AccessService $access) {}

    public function applyAll(?CarbonInterface $asOf = null): int
    {
        $asOf = ($asOf ?? today())->copy()->startOfDay();

        $properties = Property::query()
            ->whereIn('late_fee_type', ['fixed', 'percent'])
            ->where('late_fee_value', '>', 0)
            ->get()
            ->keyBy('id');

        if ($properties->isEmpty()) {
            return 0;
        }

        $applied = 0;

        Invoice::query()
            ->whereIn('property_id', $properties->keys()->all())
            ->whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL])
            ->whereNull('late_fee_applied_at')
            ->whereDate('due_date', '<', $asOf->toDateString())
            ->orderBy('id')
            ->chunkById(100, function ($invoices) use ($properties, $asOf, &$applied): void {
                foreach ($invoices as $invoice) {
                    $property = $properties->get($invoice->property_id);

                    if ($property && $this->applyToInvoice($invoice, $property, $asOf)) {
                        $applied++;
                    }
                }
            });

        return $applied;
    }

    public function applyToInvoice(Invoice $invoice, ?Property $property = null, ?CarbonInterface $asOf = null): bool
    {
        $asOf = ($asOf ?? today())->copy()->startOfDay();

        return DB::transaction(function () use ($invoice, $property, $asOf): bool {
            $invoice = Invoice::query()->with(['property', 'tenancy.tenant.user'])->lockForUpdate()->findOrFail($invoice->id);
            $property ??= $invoice->property;

            if (! $property || ! $property->hasLateFee()) {
                return false;
            }

            if (! in_array($invoice->status, [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL], true) || $invoice->late_fee_applied_at !== null) {
                return false;
            }

            $graceEnd = $invoice->due_date->copy()->startOfDay()->addDays((int) $property->late_fee_grace_days);

            if ($asOf->lte($graceEnd)) {
                return false;
            }

            $baseAmount = (float) $invoice->amount;
            $fee = $property->late_fee_type === 'percent'
                ? round($baseAmount * (float) $property->late_fee_value / 100, 2)
                : round((float) $property->late_fee_value, 2);

            if ($fee <= 0) {
                return false;
            }

            $newAmount = round($baseAmount + $fee, 2);

            $invoice->update([
                'amount' => $newAmount,
                'late_fee_amount' => $fee,
                'late_fee_applied_at' => now(),
            ]);

            // Bila tagihan memiliki rencana cicilan, denda ditambahkan ke cicilan terakhir yang belum lunas.
            $installments = $invoice->installments()->with('payments')->get();

            if ($installments->isNotEmpty()) {
                $target = $installments->reverse()->first(fn ($installment): bool => $installment->remainingAmount() > 0);

                if ($target) {
                    $target->update(['amount' => round((float) $target->amount + $fee, 2)]);
                }
            }

            $invoice->recalculateStatus();

            $this->access->logActivity(
                'invoice.late_fee_applied',
                'Denda keterlambatan '.rupiah($fee)." diterapkan pada tagihan {$invoice->invoice_number}.",
                $invoice->property_id,
                $invoice,
                [
                    'invoice_number' => $invoice->invoice_number,
                    'late_fee_amount' => $fee,
                    'previous_amount' => $baseAmount,
                    'new_amount' => $newAmount,
                    'as_of' => $asOf->toDateString(),
                ],
            );

            $tenancy = $invoice->tenancy;
            $tenant = $tenancy?->tenant;
            $lines = [
                "Tagihan {$invoice->invoice_number} telah melewati jatuh tempo ({$invoice->due_date->format('d/m/Y')}) melebihi masa tenggang.",
                'Denda keterlambatan: '.rupiah($fee).'.',
                'Total tagihan menjadi '.rupiah($newAmount).'.',
                'Segera selesaikan pembayaran melalui portal penghuni.',
            ];

            if ($tenant?->email) {
                notify_email(
                    $tenant->email,
                    'Denda keterlambatan tagihan '.$invoice->invoice_number,
                    $lines,
                    '/portal/tagihan/'.$invoice->id,
                    'Lihat tagihan',
                    'invoice',
                );
            } elseif ($tenant?->user) {
                notify_database(
                    $tenant->user,
                    'Denda keterlambatan tagihan '.$invoice->invoice_number,
                    $lines,
                    '/portal/tagihan/'.$invoice->id,
                    'invoice',
                );
            }

            return true;
        });
    }
}
