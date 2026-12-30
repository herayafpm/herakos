<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Services\BillingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BillingServiceTest extends TestCase
{
    use RefreshDatabase;

    private BillingService $billing;

    protected function setUp(): void
    {
        parent::setUp();

        $this->billing = app(BillingService::class);
    }

    public function test_generate_for_tenancy_creates_due_and_upcoming_invoices_without_duplicates(): void
    {
        $tenancy = $this->makeTenancy([
            'start_date' => '2027-01-15',
            'end_date' => null,
            'rent_amount' => 1500000,
            'billing_cycle' => 'monthly',
        ]);

        $asOf = Carbon::parse('2027-03-10 09:00:00');

        $created = $this->billing->generateForTenancy($tenancy, $asOf);

        $this->assertCount(3, $created);

        $invoices = Invoice::query()->where('tenancy_id', $tenancy->id)->orderBy('period_start')->get();

        $this->assertCount(3, $invoices);
        $this->assertSame(['2027-01-15', '2027-02-15', '2027-03-15'], $invoices->map(fn (Invoice $invoice): string => $invoice->period_start->toDateString())->all());
        $this->assertSame(['2027-02-14', '2027-03-14', '2027-04-14'], $invoices->map(fn (Invoice $invoice): string => $invoice->period_end->toDateString())->all());
        $this->assertSame(['2027-01-15', '2027-02-15', '2027-03-15'], $invoices->map(fn (Invoice $invoice): string => $invoice->due_date->toDateString())->all());
        $this->assertSame([1500000.0, 1500000.0, 1500000.0], $invoices->map(fn (Invoice $invoice): float => (float) $invoice->amount)->all());
        $this->assertSame([Invoice::STATUS_UNPAID], $invoices->pluck('status')->unique()->values()->all());
        $this->assertTrue($invoices->every(fn (Invoice $invoice): bool => $invoice->property_id === $tenancy->property_id));
        $this->assertStringStartsWith('INV-202701-', $invoices[0]->invoice_number);
        $this->assertStringStartsWith('INV-202703-', $invoices[2]->invoice_number);
        $this->assertSame(3, $invoices->pluck('invoice_number')->unique()->count());

        $this->assertSame([], $this->billing->generateForTenancy($tenancy, $asOf));
        $this->assertDatabaseCount('invoices', 3);
    }

    public function test_generate_for_tenancy_respects_lead_time_and_end_date_for_yearly_cycle(): void
    {
        $tenancy = $this->makeTenancy([
            'start_date' => '2027-01-10',
            'end_date' => '2028-12-31',
            'rent_amount' => 42000000,
            'billing_cycle' => 'yearly',
        ]);

        $beforeLead = $this->billing->generateForTenancy($tenancy, Carbon::parse('2027-12-05'));

        $this->assertCount(1, $beforeLead);
        $this->assertSame('2027-01-10', $beforeLead[0]->period_start->toDateString());
        $this->assertSame('2028-01-09', $beforeLead[0]->period_end->toDateString());

        $withinLead = $this->billing->generateForTenancy($tenancy, Carbon::parse('2027-12-20'));

        $this->assertCount(1, $withinLead);
        $this->assertSame('2028-01-10', $withinLead[0]->period_start->toDateString());
        $this->assertSame('2029-01-09', $withinLead[0]->period_end->toDateString());
        $this->assertSame(42000000.0, (float) $withinLead[0]->amount);

        $this->assertSame([], $this->billing->generateForTenancy($tenancy, Carbon::parse('2028-12-31')));
        $this->assertDatabaseCount('invoices', 2);
    }

    public function test_generate_for_tenancy_skips_inactive_tenancies_and_respects_monthly_lead_time(): void
    {
        $active = $this->makeTenancy([
            'start_date' => '2027-03-20',
            'end_date' => null,
            'billing_cycle' => 'monthly',
        ]);

        $ended = $this->makeTenancy([
            'start_date' => '2027-01-01',
            'end_date' => '2027-02-28',
            'status' => Tenancy::STATUS_ENDED,
        ]);

        $this->assertSame([], $this->billing->generateForTenancy($ended, Carbon::parse('2027-03-10')));

        $created = $this->billing->generateForTenancy($active, Carbon::parse('2027-03-10'));

        $this->assertSame([], $created, 'Periode 20 Maret 2027 belum masuk ambang H-7.');
        $this->assertSame('2027-04-19', $active->periodEndFrom(Carbon::parse('2027-03-20'))->toDateString());
        $this->assertSame(1, count($this->billing->generateForTenancy($active, Carbon::parse('2027-03-14'))));
    }

    public function test_generate_for_tenancy_stops_at_tenancy_end_date(): void
    {
        $tenancy = $this->makeTenancy([
            'start_date' => '2027-01-05',
            'end_date' => '2027-03-31',
            'billing_cycle' => 'monthly',
        ]);

        $created = $this->billing->generateForTenancy($tenancy, Carbon::parse('2027-06-01'));

        $this->assertSame(3, count($created));
        $this->assertSame(
            ['2027-01-05', '2027-02-05', '2027-03-05'],
            Invoice::query()->where('tenancy_id', $tenancy->id)->orderBy('period_start')->get()
                ->map(fn (Invoice $invoice): string => $invoice->period_start->toDateString())->all(),
        );
    }

    public function test_generate_all_only_processes_active_tenancies(): void
    {
        $active = $this->makeTenancy([
            'start_date' => today()->subMonthsNoOverflow(2)->toDateString(),
            'end_date' => null,
            'billing_cycle' => 'monthly',
        ]);

        $ended = $this->makeTenancy([
            'start_date' => today()->subMonthsNoOverflow(4)->toDateString(),
            'end_date' => today()->subMonthsNoOverflow(2)->toDateString(),
            'status' => Tenancy::STATUS_ENDED,
        ]);

        $cancelled = $this->makeTenancy([
            'start_date' => today()->toDateString(),
            'end_date' => null,
            'status' => Tenancy::STATUS_CANCELLED,
        ]);

        $created = $this->billing->generateAll();

        $this->assertGreaterThanOrEqual(3, $created);
        $this->assertSame(3, Invoice::query()->where('tenancy_id', $active->id)->count());
        $this->assertSame(0, Invoice::query()->where('tenancy_id', $ended->id)->count());
        $this->assertSame(0, Invoice::query()->where('tenancy_id', $cancelled->id)->count());

        $this->assertSame(0, $this->billing->generateAll());
    }

    public function test_create_invoice_for_period_is_idempotent_and_supports_custom_period_and_due_date(): void
    {
        $tenancy = $this->makeTenancy([
            'start_date' => '2027-05-10',
            'end_date' => null,
            'rent_amount' => 2000000,
            'billing_cycle' => 'monthly',
        ]);

        $periodStart = Carbon::parse('2027-06-10');
        $dueDate = Carbon::parse('2027-06-15');
        $periodEnd = Carbon::parse('2027-07-09');

        $first = $this->billing->createInvoiceForPeriod($tenancy, $periodStart, $dueDate, $periodEnd);
        $second = $this->billing->createInvoiceForPeriod($tenancy, $periodStart, $dueDate, $periodEnd);

        $this->assertSame($first->id, $second->id);
        $this->assertSame('2027-06-10', $first->period_start->toDateString());
        $this->assertSame('2027-07-09', $first->period_end->toDateString());
        $this->assertSame('2027-06-15', $first->due_date->toDateString());
        $this->assertSame(2000000.0, (float) $first->amount);
        $this->assertSame(Invoice::STATUS_UNPAID, $first->status);
        $this->assertStringStartsWith('INV-202706-', $first->invoice_number);
        $this->assertDatabaseCount('invoices', 1);
    }

    public function test_end_tenancy_cancels_future_unpaid_invoices_and_keeps_other_invoices(): void
    {
        $actor = User::factory()->manager()->create();

        $tenancy = $this->makeTenancy([
            'start_date' => '2027-01-10',
            'end_date' => '2027-12-09',
            'rent_amount' => 1000000,
            'billing_cycle' => 'monthly',
        ]);

        $pastPaid = $this->billing->createInvoiceForPeriod($tenancy, Carbon::parse('2027-01-10'));
        Payment::factory()->create([
            'invoice_id' => $pastPaid->id,
            'property_id' => $tenancy->property_id,
            'amount' => 1000000,
            'status' => Payment::STATUS_VERIFIED,
        ]);
        $pastPaid->recalculateStatus();

        $currentPartial = $this->billing->createInvoiceForPeriod($tenancy, Carbon::parse('2027-02-10'));
        Payment::factory()->create([
            'invoice_id' => $currentPartial->id,
            'property_id' => $tenancy->property_id,
            'amount' => 400000,
            'status' => Payment::STATUS_VERIFIED,
        ]);
        $currentPartial->recalculateStatus();

        $futureUnpaid = $this->billing->createInvoiceForPeriod($tenancy, Carbon::parse('2027-03-10'));
        $futurePartial = $this->billing->createInvoiceForPeriod($tenancy, Carbon::parse('2027-04-10'));
        Payment::factory()->create([
            'invoice_id' => $futurePartial->id,
            'property_id' => $tenancy->property_id,
            'amount' => 100000,
            'status' => Payment::STATUS_VERIFIED,
        ]);
        $futurePartial->recalculateStatus();

        $this->assertSame(Invoice::STATUS_PAID, $pastPaid->fresh()->status);
        $this->assertSame(Invoice::STATUS_PARTIAL, $currentPartial->fresh()->status);
        $this->assertSame(Invoice::STATUS_UNPAID, $futureUnpaid->fresh()->status);
        $this->assertSame(Invoice::STATUS_PARTIAL, $futurePartial->fresh()->status);

        $ended = $this->billing->endTenancy($tenancy, $actor, Carbon::parse('2027-02-20'));

        $this->assertSame(Tenancy::STATUS_ENDED, $ended->status);
        $this->assertSame('2027-02-20', $ended->end_date->toDateString());
        $this->assertNotNull($ended->ended_at);

        $this->assertSame(Invoice::STATUS_PAID, $pastPaid->fresh()->status);
        $this->assertSame(Invoice::STATUS_PARTIAL, $currentPartial->fresh()->status);
        $this->assertSame(Invoice::STATUS_CANCELLED, $futureUnpaid->fresh()->status);
        $this->assertSame(Invoice::STATUS_PARTIAL, $futurePartial->fresh()->status, 'Tagihan yang sudah dibayar sebagian tidak dibatalkan otomatis.');

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'tenancy.ended',
            'subject_id' => $tenancy->id,
            'user_id' => $actor->id,
        ]);

        try {
            $this->billing->endTenancy($tenancy->fresh(), $actor);
            $this->fail('Mengakhiri kontrak dua kali seharusnya gagal.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('tenancy', $exception->errors());
        }
    }

    public function test_end_tenancy_rejects_end_date_before_start_date(): void
    {
        $actor = User::factory()->manager()->create();
        $tenancy = $this->makeTenancy([
            'start_date' => '2027-03-10',
            'end_date' => null,
        ]);

        try {
            $this->billing->endTenancy($tenancy, $actor, Carbon::parse('2027-03-09'));
            $this->fail('Tanggal berakhir sebelum mulai seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('end_date', $exception->errors());
        }

        $this->assertSame(Tenancy::STATUS_ACTIVE, $tenancy->fresh()->status);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeTenancy(array $overrides = []): Tenancy
    {
        $property = Property::factory()->create();
        $unit = Unit::factory()->create([
            'property_id' => $property->id,
            'price' => $overrides['rent_amount'] ?? 1500000,
            'billing_cycle' => $overrides['billing_cycle'] ?? 'monthly',
        ]);
        $tenant = Tenant::factory()->create(['property_id' => $property->id]);

        return Tenancy::factory()->create([
            'property_id' => $property->id,
            'unit_id' => $unit->id,
            'tenant_id' => $tenant->id,
            'status' => Tenancy::STATUS_ACTIVE,
            ...$overrides,
        ]);
    }
}
