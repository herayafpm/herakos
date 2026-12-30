<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Property;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Services\LateFeeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LateFeeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $property
     * @return array{property: Property, invoice: Invoice, tenantUser: User}
     */
    private function scenario(array $property = [], array $invoice = []): array
    {
        $tenantUser = User::factory()->tenant()->create(['email' => fake()->unique()->safeEmail()]);
        $property = Property::factory()->create([
            'late_fee_type' => 'fixed',
            'late_fee_value' => 50000,
            'late_fee_grace_days' => 3,
            ...$property,
        ]);
        $unit = Unit::factory()->create(['property_id' => $property->id]);
        $tenant = Tenant::factory()->create([
            'property_id' => $property->id,
            'user_id' => $tenantUser->id,
            'email' => $tenantUser->email,
        ]);
        $tenancy = Tenancy::factory()->create([
            'property_id' => $property->id,
            'unit_id' => $unit->id,
            'tenant_id' => $tenant->id,
        ]);
        $invoice = Invoice::factory()->overdue(10)->create([
            'tenancy_id' => $tenancy->id,
            'property_id' => $property->id,
            'amount' => 1500000,
            ...$invoice,
        ]);

        return compact('property', 'invoice', 'tenantUser');
    }

    public function test_fixed_late_fee_is_applied_once_after_grace_period(): void
    {
        ['invoice' => $invoice, 'tenantUser' => $tenantUser] = $this->scenario();
        $service = app(LateFeeService::class);

        $this->assertSame(1, $service->applyAll(today()));

        $invoice->refresh();
        $this->assertSame(1550000.0, (float) $invoice->amount);
        $this->assertSame(50000.0, (float) $invoice->late_fee_amount);
        $this->assertSame(1500000.0, $invoice->baseAmount());
        $this->assertNotNull($invoice->late_fee_applied_at);
        $this->assertSame(1550000.0, $invoice->remainingAmount());

        $notification = $tenantUser->notifications()->firstOrFail();
        $this->assertSame('Denda keterlambatan tagihan '.$invoice->invoice_number, $notification->data['title']);
        $this->assertStringContainsString('Rp 50.000', $notification->data['body']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'invoice.late_fee_applied', 'subject_id' => $invoice->id]);

        // Penerapan ulang tidak menggandakan denda.
        $this->assertSame(0, $service->applyAll(today()));
        $this->assertSame(1550000.0, (float) $invoice->fresh()->amount);
        $this->assertSame(1, $tenantUser->notifications()->count());
    }

    public function test_late_fee_is_not_applied_within_grace_period(): void
    {
        ['invoice' => $invoice] = $this->scenario(invoice: ['due_date' => today()->subDays(3)->toDateString()]);

        $this->assertSame(0, app(LateFeeService::class)->applyAll(today()));
        $this->assertSame(1500000.0, (float) $invoice->fresh()->amount);
        $this->assertNull($invoice->fresh()->late_fee_applied_at);
    }

    public function test_percentage_late_fee_is_calculated_from_invoice_amount(): void
    {
        ['invoice' => $invoice] = $this->scenario(
            property: ['late_fee_type' => 'percent', 'late_fee_value' => 5, 'late_fee_grace_days' => 0],
            invoice: ['due_date' => today()->subDay()->toDateString()],
        );

        $this->assertSame(1, app(LateFeeService::class)->applyAll(today()));

        $invoice->refresh();
        $this->assertSame(75000.0, (float) $invoice->late_fee_amount);
        $this->assertSame(1575000.0, (float) $invoice->amount);
    }

    public function test_property_without_late_fee_is_ignored(): void
    {
        ['invoice' => $invoice] = $this->scenario(property: ['late_fee_type' => 'none', 'late_fee_value' => 0]);

        $this->assertSame(0, app(LateFeeService::class)->applyAll(today()));
        $this->assertSame(0.0, (float) $invoice->fresh()->late_fee_amount);
    }

    public function test_paid_or_cancelled_invoices_are_not_charged(): void
    {
        ['invoice' => $paid] = $this->scenario(invoice: ['status' => Invoice::STATUS_PAID]);
        ['invoice' => $cancelled] = $this->scenario(invoice: ['status' => Invoice::STATUS_CANCELLED]);

        $this->assertSame(0, app(LateFeeService::class)->applyAll(today()));
        $this->assertSame(0.0, (float) $paid->fresh()->late_fee_amount);
        $this->assertSame(0.0, (float) $cancelled->fresh()->late_fee_amount);
    }

    public function test_console_command_applies_late_fees_for_given_date(): void
    {
        ['invoice' => $invoice] = $this->scenario();

        $this->artisan('fees:apply', ['--date' => today()->toDateString()])
            ->expectsOutputToContain('1 tagihan dikenai denda keterlambatan')
            ->assertSuccessful();

        $this->assertSame(50000.0, (float) $invoice->fresh()->late_fee_amount);
    }

    public function test_owner_can_configure_late_fee_on_property(): void
    {
        $owner = User::factory()->manager()->create();

        $this->actingAs($owner)
            ->post('/manage/properti', [
                'name' => 'Kos Denda',
                'type' => 'kos',
                'address' => 'Jl. Denda No. 1',
                'city' => 'Semarang',
                'booking_hold_minutes' => 60,
                'dp_type' => 'percent',
                'dp_value' => 20,
                'late_fee_type' => 'percent',
                'late_fee_value' => 150,
                'late_fee_grace_days' => 3,
            ])
            ->assertSessionHasErrors('late_fee_value');

        $this->actingAs($owner)
            ->post('/manage/properti', [
                'name' => 'Kos Denda',
                'type' => 'kos',
                'address' => 'Jl. Denda No. 1',
                'city' => 'Semarang',
                'booking_hold_minutes' => 60,
                'dp_type' => 'percent',
                'dp_value' => 20,
                'late_fee_type' => 'percent',
                'late_fee_value' => 5,
                'late_fee_grace_days' => 3,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $property = Property::query()->where('name', 'Kos Denda')->firstOrFail();
        $this->assertSame('percent', $property->late_fee_type);
        $this->assertSame(5.0, (float) $property->late_fee_value);
        $this->assertSame(3, $property->late_fee_grace_days);
        $this->assertTrue($property->hasLateFee());
    }
}
