<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceInstallment;
use App\Models\Payment;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InstallmentService
{
    public function __construct(private AccessService $access) {}

    /**
     * @return list<InvoiceInstallment>
     */
    public function createPlan(Invoice $invoice, User $actor, int $count, CarbonInterface $firstDueDate): array
    {
        $created = DB::transaction(function () use ($invoice, $actor, $count, $firstDueDate): array {
            $invoice = Invoice::query()->with(['tenancy.tenant', 'property'])->lockForUpdate()->findOrFail($invoice->id);

            if ($invoice->status === Invoice::STATUS_CANCELLED) {
                throw ValidationException::withMessages(['installment_count' => 'Tagihan yang dibatalkan tidak dapat dibuatkan rencana cicilan.']);
            }

            if ($invoice->status === Invoice::STATUS_PAID) {
                throw ValidationException::withMessages(['installment_count' => 'Tagihan ini sudah lunas.']);
            }

            if ($invoice->installments()->exists()) {
                throw ValidationException::withMessages(['installment_count' => 'Tagihan ini sudah memiliki rencana cicilan.']);
            }

            if ($count < 2 || $count > 12) {
                throw ValidationException::withMessages(['installment_count' => 'Jumlah cicilan harus antara 2 sampai 12.']);
            }

            $base = $invoice->remainingAmount();

            if ($base <= 0) {
                throw ValidationException::withMessages(['installment_count' => 'Tidak ada sisa tagihan yang dapat dicicil.']);
            }

            $perInstallment = round($base / $count, 2);

            if ($perInstallment <= 0) {
                throw ValidationException::withMessages(['installment_count' => 'Nominal sisa tagihan terlalu kecil untuk dibagi menjadi '.$count.' cicilan.']);
            }

            $firstDue = $firstDueDate->copy()->startOfDay();
            $created = [];
            $allocated = 0.0;

            for ($index = 0; $index < $count; $index++) {
                $isLast = $index === $count - 1;
                $amount = $isLast ? round($base - $allocated, 2) : $perInstallment;
                $allocated = round($allocated + $amount, 2);

                $created[] = InvoiceInstallment::create([
                    'invoice_id' => $invoice->id,
                    'installment_no' => $index + 1,
                    'amount' => $amount,
                    'due_date' => $firstDue->copy()->addMonthsNoOverflow($index)->toDateString(),
                ]);
            }

            $this->access->logActivity(
                'invoice.installments_created',
                "Rencana cicilan {$count}x dibuat untuk tagihan {$invoice->invoice_number} (total ".rupiah($base).').',
                $invoice->property_id,
                $invoice,
                [
                    'invoice_id' => $invoice->id,
                    'count' => $count,
                    'total' => $base,
                    'first_due_date' => $firstDue->toDateString(),
                ],
                $actor,
            );

            $lastDue = $firstDue->copy()->addMonthsNoOverflow($count - 1);

            $lines = [
                "Tagihan {$invoice->invoice_number} ({$invoice->property?->name}) dapat dibayar dalam {$count} cicilan.",
                'Total cicilan: '.rupiah($base).'.',
                'Cicilan pertama jatuh tempo '.$firstDue->format('d/m/Y').', terakhir '.$lastDue->format('d/m/Y').'.',
                'Pilih cicilan yang ingin dibayar melalui portal penghuni.',
            ];

            $tenant = $invoice->tenancy?->tenant;

            if ($tenant?->email) {
                notify_email(
                    $tenant->email,
                    "Rencana cicilan tagihan {$invoice->invoice_number}",
                    $lines,
                    '/portal/tagihan/'.$invoice->id,
                    'Lihat tagihan',
                    'invoice',
                );
            } elseif ($tenant?->user) {
                notify_database(
                    $tenant->user,
                    "Rencana cicilan tagihan {$invoice->invoice_number}",
                    $lines,
                    '/portal/tagihan/'.$invoice->id,
                    'invoice',
                );
            }

            return $created;
        });

        return $created;
    }

    public function deletePlan(Invoice $invoice, User $actor): void
    {
        DB::transaction(function () use ($invoice, $actor): void {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            $installmentIds = $invoice->installments()->pluck('id')->all();

            if ($installmentIds === []) {
                throw ValidationException::withMessages(['installments' => 'Tagihan ini tidak memiliki rencana cicilan.']);
            }

            $lockedPayments = Payment::query()
                ->whereIn('installment_id', $installmentIds)
                ->whereIn('status', [Payment::STATUS_PENDING, Payment::STATUS_VERIFIED])
                ->exists();

            if ($lockedPayments) {
                throw ValidationException::withMessages([
                    'installments' => 'Rencana cicilan tidak dapat dihapus karena sudah ada pembayaran pending/terverifikasi pada cicilan.',
                ]);
            }

            Payment::query()->whereIn('installment_id', $installmentIds)->update(['installment_id' => null]);
            $invoice->installments()->delete();

            $this->access->logActivity(
                'invoice.installments_deleted',
                "Rencana cicilan tagihan {$invoice->invoice_number} dihapus.",
                $invoice->property_id,
                $invoice,
                ['invoice_id' => $invoice->id],
                $actor,
            );
        });
    }
}
