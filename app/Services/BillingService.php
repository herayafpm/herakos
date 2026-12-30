<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Tenancy;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BillingService
{
    public function __construct(private AccessService $access) {}

    public function generateAll(?CarbonInterface $asOf = null): int
    {
        $created = 0;

        Tenancy::query()
            ->where('status', Tenancy::STATUS_ACTIVE)
            ->orderBy('id')
            ->chunkById(100, function ($tenancies) use (&$created, $asOf): void {
                foreach ($tenancies as $tenancy) {
                    $created += count($this->generateForTenancy($tenancy, $asOf));
                }
            });

        return $created;
    }

    /**
     * @return list<Invoice>
     */
    public function generateForTenancy(Tenancy $tenancy, ?CarbonInterface $asOf = null): array
    {
        if ($tenancy->status !== Tenancy::STATUS_ACTIVE) {
            return [];
        }

        $asOf = ($asOf ?? now())->copy();
        $leadDays = $tenancy->billing_cycle === 'yearly' ? 30 : 7;
        $threshold = $asOf->copy()->addDays($leadDays)->endOfDay();
        $cursor = $tenancy->start_date->copy()->startOfDay();
        $created = [];
        $guard = 0;

        while ($guard < 240) {
            $guard++;

            if ($tenancy->end_date !== null && $cursor->gt($tenancy->end_date)) {
                break;
            }

            if ($cursor->gt($threshold)) {
                break;
            }

            $alreadyExists = Invoice::query()
                ->where('tenancy_id', $tenancy->id)
                ->whereDate('period_start', $cursor->toDateString())
                ->exists();

            if (! $alreadyExists) {
                $created[] = $this->createInvoiceForPeriod($tenancy, $cursor, $cursor->copy());
            }

            $cursor = $tenancy->nextPeriodStartFrom($cursor)->startOfDay();
        }

        return $created;
    }

    public function createInvoiceForPeriod(
        Tenancy $tenancy,
        CarbonInterface $periodStart,
        ?CarbonInterface $dueDate = null,
        ?CarbonInterface $periodEnd = null,
    ): Invoice {
        $periodStart = $periodStart->copy()->startOfDay();

        $existing = Invoice::query()
            ->where('tenancy_id', $tenancy->id)
            ->whereDate('period_start', $periodStart->toDateString())
            ->first();

        if ($existing) {
            return $existing;
        }

        $periodEnd ??= $tenancy->periodEndFrom($periodStart);
        $dueDate ??= $periodStart->copy();

        return Invoice::create([
            'property_id' => $tenancy->property_id,
            'tenancy_id' => $tenancy->id,
            'invoice_number' => $this->generateInvoiceNumber($periodStart),
            'period_start' => $periodStart->toDateString(),
            'period_end' => $periodEnd->toDateString(),
            'due_date' => $dueDate->toDateString(),
            'amount' => $tenancy->rent_amount,
            'status' => Invoice::STATUS_UNPAID,
        ]);
    }

    public function generateInvoiceNumber(CarbonInterface $date): string
    {
        do {
            $number = 'INV-'.$date->format('Ym').'-'.strtoupper(Str::random(6));
        } while (Invoice::query()->where('invoice_number', $number)->exists());

        return $number;
    }

    public function settleDeposit(Tenancy $tenancy, User $actor, float $deduction, ?string $note = null): Tenancy
    {
        return DB::transaction(function () use ($tenancy, $actor, $deduction, $note): Tenancy {
            $tenancy = Tenancy::query()->with(['property', 'unit', 'tenant.user'])->lockForUpdate()->findOrFail($tenancy->id);

            if ($tenancy->status === Tenancy::STATUS_ACTIVE) {
                throw ValidationException::withMessages([
                    'deposit' => 'Kontrak masih aktif. Akhiri kontrak terlebih dahulu sebelum menyelesaikan deposit.',
                ]);
            }

            if ($tenancy->deposit_settled_at !== null) {
                throw ValidationException::withMessages([
                    'deposit' => 'Deposit kontrak ini sudah diselesaikan sebelumnya.',
                ]);
            }

            $deposit = round((float) $tenancy->deposit_amount, 2);

            if ($deposit <= 0) {
                throw ValidationException::withMessages([
                    'deposit' => 'Kontrak ini tidak memiliki deposit yang perlu diselesaikan.',
                ]);
            }

            $deduction = round($deduction, 2);

            if ($deduction < 0 || $deduction > $deposit) {
                throw ValidationException::withMessages([
                    'deposit_deduction_amount' => 'Potongan deposit harus antara 0 dan '.rupiah($deposit).'.',
                ]);
            }

            $refund = round($deposit - $deduction, 2);
            $note = $note !== null ? trim($note) : null;

            $tenancy->update([
                'deposit_deduction_amount' => $deduction,
                'deposit_refund_amount' => $refund,
                'deposit_note' => $note !== '' ? $note : null,
                'deposit_settled_at' => now(),
                'deposit_settled_by' => $actor->id,
            ]);

            $this->access->logActivity(
                'tenancy.deposit_settled',
                "Deposit kontrak #{$tenancy->id} diselesaikan: potongan ".rupiah($deduction).', dikembalikan '.rupiah($refund).'.',
                $tenancy->property_id,
                $tenancy,
                [
                    'deposit_amount' => $deposit,
                    'deduction' => $deduction,
                    'refund' => $refund,
                    'note' => $note,
                ],
                $actor,
            );

            $tenant = $tenancy->tenant;
            $lines = [
                "Deposit kontrak sewa {$tenancy->unit?->name} di {$tenancy->property?->name} telah diselesaikan.",
                'Deposit awal: '.rupiah($deposit).'.',
                'Potongan: '.rupiah($deduction).'.',
                'Dana dikembalikan: '.rupiah($refund).'.',
            ];

            if ($note) {
                $lines[] = 'Catatan: '.$note;
            }

            $lines[] = 'Silakan hubungi pengelola bila ada pertanyaan mengenai perhitungan deposit.';

            if ($tenant?->email) {
                notify_email($tenant->email, 'Penyelesaian deposit sewa', $lines, '/portal', 'Buka portal', 'invoice');
            } elseif ($tenant?->user) {
                notify_database($tenant->user, 'Penyelesaian deposit sewa', $lines, '/portal', 'invoice');
            }

            return $tenancy->fresh(['property', 'unit', 'tenant', 'depositSettler']);
        });
    }

    public function endTenancy(Tenancy $tenancy, User $actor, ?CarbonInterface $endDate = null): Tenancy
    {
        return DB::transaction(function () use ($tenancy, $actor, $endDate): Tenancy {
            $tenancy = Tenancy::query()->lockForUpdate()->findOrFail($tenancy->id);

            if ($tenancy->status !== Tenancy::STATUS_ACTIVE) {
                throw ValidationException::withMessages([
                    'tenancy' => 'Kontrak ini sudah tidak aktif.',
                ]);
            }

            $endDate = ($endDate ?? today())->copy()->startOfDay();

            if ($endDate->lt($tenancy->start_date)) {
                throw ValidationException::withMessages([
                    'end_date' => 'Tanggal berakhir tidak boleh sebelum tanggal mulai kontrak.',
                ]);
            }

            $tenancy->update([
                'end_date' => $endDate->toDateString(),
                'status' => Tenancy::STATUS_ENDED,
                'ended_at' => now(),
            ]);

            Invoice::query()
                ->where('tenancy_id', $tenancy->id)
                ->whereDate('period_start', '>', $endDate->toDateString())
                ->where('status', Invoice::STATUS_UNPAID)
                ->update(['status' => Invoice::STATUS_CANCELLED]);

            $this->access->logActivity(
                'tenancy.ended',
                "Kontrak #{$tenancy->id} diakhiri per {$endDate->toDateString()}.",
                $tenancy->property_id,
                $tenancy,
                ['end_date' => $endDate->toDateString()],
                $actor,
            );

            $tenancy->load(['tenant', 'unit', 'property']);

            if ($tenancy->tenant?->email) {
                notify_email(
                    $tenancy->tenant->email,
                    'Kontrak sewa telah berakhir',
                    [
                        "Kontrak sewa {$tenancy->unit?->name} di {$tenancy->property?->name} telah diakhiri per {$endDate->format('d/m/Y')}.",
                        'Terima kasih telah menjadi penghuni kami.',
                    ],
                    null,
                    null,
                    'invoice',
                );
            }

            return $tenancy->fresh(['tenant', 'unit', 'property']);
        });
    }
}
