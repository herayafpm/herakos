<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\Tenancy;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $periodStart = today()->startOfMonth();

        return [
            'tenancy_id' => Tenancy::factory(),
            'invoice_number' => 'INV-'.$periodStart->format('Ym').'-'.strtoupper(Str::random(6)),
            'period_start' => $periodStart->toDateString(),
            'period_end' => $periodStart->copy()->addMonthNoOverflow()->subDay()->toDateString(),
            'due_date' => $periodStart->toDateString(),
            'amount' => 1500000,
            'status' => Invoice::STATUS_UNPAID,
            'notes' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Invoice $invoice): void {
            if (! $invoice->property_id) {
                $invoice->property_id = Tenancy::query()->whereKey($invoice->tenancy_id)->value('property_id');
            }
        });
    }

    public function overdue(int $days = 10): static
    {
        return $this->state(function (array $attributes) use ($days): array {
            $periodStart = today()->subDays($days)->startOfMonth();

            return [
                'period_start' => $periodStart->toDateString(),
                'period_end' => $periodStart->copy()->addMonthNoOverflow()->subDay()->toDateString(),
                'due_date' => today()->subDays($days)->toDateString(),
            ];
        });
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Invoice::STATUS_PAID,
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Invoice::STATUS_CANCELLED,
        ]);
    }
}
