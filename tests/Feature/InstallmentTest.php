<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Property;
use App\Models\PropertyUser;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Services\LateFeeService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InstallmentTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{owner: User, tenantUser: User, property: Property, tenancy: Tenancy, invoice: Invoice}
     */
    private function scenario(array $property = []): array
    {
        Storage::fake('local');
        Storage::fake('public');

        $owner = User::factory()->manager()->create();
        $tenantUser = User::factory()->tenant()->create(['email' => fake()->unique()->safeEmail()]);
        $property = Property::factory()->create($property);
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
        $invoice = Invoice::factory()->create([
            'tenancy_id' => $tenancy->id,
            'property_id' => $property->id,
            'amount' => 1500000,
            'due_date' => today()->addDays(5)->toDateString(),
        ]);

        return compact('owner', 'tenantUser', 'property', 'tenancy', 'invoice');
    }

    private function createPlan(User $owner, Invoice $invoice, int $count = 3): array
    {
        $this->actingAs($owner)
            ->post("/manage/tagihan/{$invoice->id}/cicilan", [
                'installment_count' => $count,
                'first_due_date' => today()->addDays(5)->toDateString(),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        return $invoice->fresh()->installments()->with('payments')->get()->all();
    }

    public function test_manager_can_split_invoice_into_monthly_installments(): void
    {
        ['owner' => $owner, 'tenantUser' => $tenantUser, 'invoice' => $invoice] = $this->scenario();

        $this->actingAs($owner)
            ->post("/manage/tagihan/{$invoice->id}/cicilan", [
                'installment_count' => 3,
                'first_due_date' => today()->addDays(5)->toDateString(),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $installments = $invoice->fresh()->installments()->get();
        $this->assertCount(3, $installments);
        $this->assertSame([1, 2, 3], $installments->pluck('installment_no')->all());
        $this->assertEqualsWithDelta(1500000, (float) $installments->sum('amount'), 0.01);
        $this->assertSame(500000.0, (float) $installments[0]->amount);
        $this->assertSame(today()->addDays(5)->toDateString(), $installments[0]->due_date->toDateString());
        $this->assertSame(today()->addDays(5)->addMonthNoOverflow()->toDateString(), $installments[1]->due_date->toDateString());
        $this->assertSame(today()->addDays(5)->addMonthsNoOverflow(2)->toDateString(), $installments[2]->due_date->toDateString());

        $notification = $tenantUser->notifications()->firstOrFail();
        $this->assertSame('Rencana cicilan tagihan '.$invoice->invoice_number, $notification->data['title']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'invoice.installments_created', 'subject_id' => $invoice->id]);

        $this->actingAs($owner)
            ->get("/manage/tagihan/{$invoice->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Manage/Invoices/Show')
                ->has('invoice.installments', 3)
                ->where('invoice.installments.0.amount', 500000));
    }

    public function test_plan_amounts_remain_exact_when_remaining_is_not_evenly_divisible(): void
    {
        ['owner' => $owner, 'invoice' => $invoice] = $this->scenario();
        $invoice->update(['amount' => 1000000]);

        $this->actingAs($owner)
            ->post("/manage/tagihan/{$invoice->id}/cicilan", [
                'installment_count' => 3,
                'first_due_date' => today()->toDateString(),
            ])
            ->assertSessionHas('success');

        $installments = $invoice->fresh()->installments;
        $this->assertEqualsWithDelta(1000000, (float) $installments->sum('amount'), 0.01);
        $this->assertSame(333333.33, (float) $installments[0]->amount);
        $this->assertSame(333333.33, (float) $installments[1]->amount);
        $this->assertSame(333333.34, (float) $installments[2]->amount);
    }

    public function test_plan_validation_rejects_invalid_count_duplicate_plan_and_cancelled_invoice(): void
    {
        ['owner' => $owner, 'invoice' => $invoice] = $this->scenario();

        $this->actingAs($owner)
            ->post("/manage/tagihan/{$invoice->id}/cicilan", [
                'installment_count' => 1,
                'first_due_date' => today()->toDateString(),
            ])
            ->assertSessionHasErrors('installment_count');

        $this->actingAs($owner)
            ->post("/manage/tagihan/{$invoice->id}/cicilan", [
                'installment_count' => 13,
                'first_due_date' => today()->toDateString(),
            ])
            ->assertSessionHasErrors('installment_count');

        $this->createPlan($owner, $invoice, 2);

        $this->actingAs($owner)
            ->post("/manage/tagihan/{$invoice->id}/cicilan", [
                'installment_count' => 3,
                'first_due_date' => today()->toDateString(),
            ])
            ->assertSessionHasErrors('installment_count');

        $cancelled = Invoice::factory()->cancelled()->create([
            'tenancy_id' => $invoice->tenancy_id,
            'property_id' => $invoice->property_id,
            'period_start' => today()->addMonthNoOverflow()->startOfMonth()->toDateString(),
            'period_end' => today()->addMonthsNoOverflow(2)->startOfMonth()->subDay()->toDateString(),
            'amount' => 1000000,
        ]);

        $this->actingAs($owner)
            ->post("/manage/tagihan/{$cancelled->id}/cicilan", [
                'installment_count' => 2,
                'first_due_date' => today()->toDateString(),
            ])
            ->assertSessionHasErrors('installment_count');
    }

    public function test_tenant_pays_a_single_installment_and_manager_verification_updates_installment_status(): void
    {
        ['owner' => $owner, 'tenantUser' => $tenantUser, 'invoice' => $invoice] = $this->scenario();
        $installments = $this->createPlan($owner, $invoice, 3);
        $second = $installments[1];

        $this->actingAs($tenantUser)
            ->get("/portal/tagihan/{$invoice->id}?cicilan={$second->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Portal/Invoices/Show')
                ->where('invoice.selected_installment_id', $second->id)
                ->where('invoice.pay_amount', 500000)
                ->where('invoice.total_remaining', 1500000)
                ->where('canPay', true)
                ->has('invoice.installments', 3));

        $this->actingAs($tenantUser)
            ->post("/portal/tagihan/{$invoice->id}/bayar", [
                'method' => 'transfer',
                'installment_id' => $second->id,
                'proof' => UploadedFile::fake()->image('cicilan.jpg'),
                'notes' => 'Transfer cicilan kedua',
            ])
            ->assertRedirect("/portal/tagihan/{$invoice->id}")
            ->assertSessionHas('success');

        $payment = Payment::query()->firstOrFail();
        $this->assertSame($second->id, $payment->installment_id);
        $this->assertSame(500000.0, (float) $payment->amount);
        $this->assertSame(Payment::STATUS_PENDING, $payment->status);

        // Selama cicilan kedua pending, cicilan tersebut tidak dapat dibayar lagi; cicilan pertama tetap bisa dipilih.
        $this->actingAs($tenantUser)
            ->post("/portal/tagihan/{$invoice->id}/bayar", [
                'method' => 'transfer',
                'installment_id' => $second->id,
                'proof' => UploadedFile::fake()->image('lagi.jpg'),
            ])
            ->assertSessionHasErrors('installment_id');

        $this->actingAs($tenantUser)
            ->get("/portal/tagihan/{$invoice->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('invoice.selected_installment_id', $installments[0]->id)
                ->where('invoice.pay_amount', 500000));

        app(PaymentService::class)->verify($payment->fresh(), $owner);

        $this->assertSame(Invoice::STATUS_PARTIAL, $invoice->fresh()->status);
        $this->assertSame(500000.0, $invoice->fresh()->paidAmount());
        $this->assertSame(1000000.0, $invoice->fresh()->remainingAmount());
        $this->assertSame(0.0, $second->fresh()->remainingAmount());
        $this->assertSame('paid', $second->fresh()->status());
        $this->assertSame('unpaid', $installments[0]->fresh()->status());
    }

    public function test_tenant_payment_for_plan_requires_installment_selection(): void
    {
        ['owner' => $owner, 'tenantUser' => $tenantUser, 'invoice' => $invoice] = $this->scenario();
        $this->createPlan($owner, $invoice, 2);

        $this->actingAs($tenantUser)
            ->post("/portal/tagihan/{$invoice->id}/bayar", [
                'method' => 'transfer',
                'proof' => UploadedFile::fake()->image('tanpa-cicilan.jpg'),
            ])
            ->assertSessionHasErrors('installment_id');

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_manager_manual_payment_is_allocated_to_selected_or_first_unpaid_installment(): void
    {
        ['owner' => $owner, 'invoice' => $invoice] = $this->scenario();
        $installments = $this->createPlan($owner, $invoice, 3);

        $this->actingAs($owner)
            ->post("/manage/tagihan/{$invoice->id}/pembayaran-manual", [
                'amount' => 500000,
                'method' => 'cash',
                'paid_at' => today()->toDateString(),
                'notes' => 'Cicilan pertama tunai',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $firstPayment = Payment::query()->firstOrFail();
        $this->assertSame($installments[0]->id, $firstPayment->installment_id);
        $this->assertSame(500000.0, (float) $firstPayment->amount);
        $this->assertSame('paid', $installments[0]->fresh()->status());
        $this->assertSame(Invoice::STATUS_PARTIAL, $invoice->fresh()->status);

        $this->actingAs($owner)
            ->post("/manage/tagihan/{$invoice->id}/pembayaran-manual", [
                'amount' => 500000,
                'method' => 'transfer',
                'installment_id' => $installments[2]->id,
                'paid_at' => today()->toDateString(),
            ])
            ->assertSessionHas('success');

        $secondPayment = Payment::query()->latest('id')->firstOrFail();
        $this->assertSame($installments[2]->id, $secondPayment->installment_id);
        $this->assertSame('paid', $installments[2]->fresh()->status());
        $this->assertSame('unpaid', $installments[1]->fresh()->status());

        // Melebihi sisa cicilan terpilih ditolak.
        $this->actingAs($owner)
            ->post("/manage/tagihan/{$invoice->id}/pembayaran-manual", [
                'amount' => 600000,
                'method' => 'transfer',
                'installment_id' => $installments[1]->id,
                'paid_at' => today()->toDateString(),
            ])
            ->assertSessionHasErrors('amount');
    }

    public function test_plan_can_only_be_deleted_when_no_pending_or_verified_installment_payments_exist(): void
    {
        ['owner' => $owner, 'invoice' => $invoice] = $this->scenario();
        $installments = $this->createPlan($owner, $invoice, 2);

        $this->actingAs($owner)
            ->delete("/manage/tagihan/{$invoice->id}/cicilan")
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(0, $invoice->fresh()->installments()->count());

        $installments = $this->createPlan($owner, $invoice, 2);

        $this->actingAs($owner)
            ->post("/manage/tagihan/{$invoice->id}/pembayaran-manual", [
                'amount' => 500000,
                'method' => 'cash',
                'installment_id' => $installments[0]->id,
                'paid_at' => today()->toDateString(),
            ])
            ->assertSessionHas('success');

        $this->actingAs($owner)
            ->delete("/manage/tagihan/{$invoice->id}/cicilan")
            ->assertSessionHasErrors('installments');

        $this->assertSame(2, $invoice->fresh()->installments()->count());
    }

    public function test_late_fee_is_added_to_last_unpaid_installment(): void
    {
        ['owner' => $owner, 'invoice' => $invoice] = $this->scenario([
            'late_fee_type' => 'fixed',
            'late_fee_value' => 50000,
            'late_fee_grace_days' => 0,
        ]);
        $invoice->update(['due_date' => today()->subDays(10)->toDateString()]);
        $installments = $this->createPlan($owner, $invoice, 3);

        $this->assertSame(1, app(LateFeeService::class)->applyAll(today()));

        $invoice->refresh();
        $this->assertSame(1550000.0, (float) $invoice->amount);
        $this->assertSame(50000.0, (float) $invoice->late_fee_amount);
        $this->assertSame(550000.0, (float) $installments[2]->fresh()->amount);
        $this->assertEqualsWithDelta(1550000, (float) $invoice->fresh()->installments()->sum('amount'), 0.01);
    }

    public function test_finance_staff_can_manage_plan_but_operations_staff_cannot(): void
    {
        ['owner' => $owner, 'invoice' => $invoice, 'property' => $property] = $this->scenario();

        $operations = User::factory()->staff()->create();
        PropertyUser::factory()->preset('operations')->create(['property_id' => $property->id, 'user_id' => $operations->id]);

        $this->actingAs($operations)
            ->post("/manage/tagihan/{$invoice->id}/cicilan", [
                'installment_count' => 2,
                'first_due_date' => today()->toDateString(),
            ])
            ->assertForbidden();

        $finance = User::factory()->staff()->create();
        PropertyUser::factory()->preset('finance')->create(['property_id' => $property->id, 'user_id' => $finance->id]);

        $this->actingAs($finance)
            ->post("/manage/tagihan/{$invoice->id}/cicilan", [
                'installment_count' => 2,
                'first_due_date' => today()->toDateString(),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(2, $invoice->fresh()->installments()->count());
        $this->assertNotNull($owner->fresh());
    }
}
