<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Services\BillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DepositSettlementTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{owner: User, tenantUser: User, tenancy: Tenancy}
     */
    private function scenario(bool $ended = true): array
    {
        $owner = User::factory()->manager()->create();
        $tenantUser = User::factory()->tenant()->create(['email' => 'penyewa@example.com']);
        $property = Property::factory()->create();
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
            'deposit_amount' => 500000,
            'status' => $ended ? Tenancy::STATUS_ENDED : Tenancy::STATUS_ACTIVE,
            'end_date' => $ended ? today()->subDay()->toDateString() : today()->addMonths(6)->toDateString(),
            'ended_at' => $ended ? now()->subDay() : null,
        ]);

        return compact('owner', 'tenantUser', 'tenancy');
    }

    public function test_owner_can_settle_deposit_with_deduction_and_notifies_tenant(): void
    {
        ['owner' => $owner, 'tenantUser' => $tenantUser, 'tenancy' => $tenancy] = $this->scenario();

        $this->actingAs($owner)
            ->get("/manage/kontrak/{$tenancy->id}")
            ->assertOk();

        $this->actingAs($owner)
            ->post("/manage/kontrak/{$tenancy->id}/deposit", [
                'deposit_deduction_amount' => 150000,
                'deposit_note' => 'Potongan perbaikan kunci dan pembersihan kamar.',
            ])
            ->assertRedirect("/manage/kontrak/{$tenancy->id}")
            ->assertSessionHas('success');

        $tenancy->refresh();

        $this->assertSame(150000.0, (float) $tenancy->deposit_deduction_amount);
        $this->assertSame(350000.0, (float) $tenancy->deposit_refund_amount);
        $this->assertSame('Potongan perbaikan kunci dan pembersihan kamar.', $tenancy->deposit_note);
        $this->assertNotNull($tenancy->deposit_settled_at);
        $this->assertSame($owner->id, $tenancy->deposit_settled_by);

        $notification = $tenantUser->notifications()->firstOrFail();
        $this->assertSame('Penyelesaian deposit sewa', $notification->data['title']);
        $this->assertStringContainsString('Rp 350.000', $notification->data['body']);

        $this->assertDatabaseHas('activity_logs', ['action' => 'tenancy.deposit_settled', 'subject_id' => $tenancy->id]);
    }

    public function test_deposit_cannot_be_settled_while_contract_is_active(): void
    {
        ['owner' => $owner, 'tenancy' => $tenancy] = $this->scenario(ended: false);

        $this->actingAs($owner)
            ->post("/manage/kontrak/{$tenancy->id}/deposit", ['deposit_deduction_amount' => 0])
            ->assertSessionHasErrors('deposit');

        $this->assertNull($tenancy->fresh()->deposit_settled_at);
    }

    public function test_deposit_deduction_must_not_exceed_deposit_amount(): void
    {
        ['owner' => $owner, 'tenancy' => $tenancy] = $this->scenario();

        $this->actingAs($owner)
            ->post("/manage/kontrak/{$tenancy->id}/deposit", ['deposit_deduction_amount' => 600000])
            ->assertSessionHasErrors('deposit_deduction_amount');

        $this->assertNull($tenancy->fresh()->deposit_settled_at);
    }

    public function test_deposit_cannot_be_settled_twice(): void
    {
        ['owner' => $owner, 'tenancy' => $tenancy] = $this->scenario();
        $service = app(BillingService::class);

        $service->settleDeposit($tenancy, $owner, 0, 'Tanpa potongan.');

        $this->expectException(ValidationException::class);
        $service->settleDeposit($tenancy->fresh(), $owner, 0, 'Coba lagi.');
    }

    public function test_contract_without_deposit_cannot_be_settled(): void
    {
        ['owner' => $owner, 'tenancy' => $tenancy] = $this->scenario();
        $tenancy->update(['deposit_amount' => 0]);

        $this->actingAs($owner)
            ->post("/manage/kontrak/{$tenancy->id}/deposit", ['deposit_deduction_amount' => 0])
            ->assertSessionHasErrors('deposit');
    }

    public function test_staff_without_tenancy_permission_cannot_settle_deposit(): void
    {
        ['tenancy' => $tenancy] = $this->scenario();
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)
            ->post("/manage/kontrak/{$tenancy->id}/deposit", ['deposit_deduction_amount' => 0])
            ->assertForbidden();
    }
}
