<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Property;
use App\Models\PropertyUser;
use App\Models\Tenancy;
use App\Models\TenancyRenewal;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Services\RenewalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RenewalTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array{0: Tenancy, 1: User, 2: Property, 3: Unit}
     */
    private function makeTenancy(array $overrides = []): array
    {
        $property = Property::factory()->create();
        $unit = Unit::factory()->create([
            'property_id' => $property->id,
            'status' => Unit::STATUS_ACTIVE,
            'price' => 1500000,
            'billing_cycle' => 'monthly',
        ]);
        $tenantUser = User::factory()->tenant()->create(['email' => 'penyewa@example.com']);
        $tenant = Tenant::factory()->create([
            'property_id' => $property->id,
            'user_id' => $tenantUser->id,
            'email' => $tenantUser->email,
        ]);

        $tenancy = Tenancy::factory()->create(array_merge([
            'property_id' => $property->id,
            'unit_id' => $unit->id,
            'tenant_id' => $tenant->id,
            'start_date' => '2027-01-01',
            'end_date' => '2027-03-09',
            'rent_amount' => 1500000,
            'billing_cycle' => 'monthly',
            'status' => Tenancy::STATUS_ACTIVE,
        ], $overrides));

        return [$tenancy, $tenantUser, $property, $unit];
    }

    public function test_tenant_can_request_renewal_from_portal_and_owner_is_notified(): void
    {
        [$tenancy, $tenantUser] = $this->makeTenancy();
        $owner = User::factory()->manager()->create();

        $this->actingAs($tenantUser)
            ->get('/portal/perpanjangan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Portal/Renewal')
                ->has('tenancies', 1)
                ->has('renewals', 0));

        $this->actingAs($tenantUser)
            ->post('/portal/perpanjangan', [
                'tenancy_id' => $tenancy->id,
                'duration_count' => 2,
                'note' => 'Mau lanjut 2 bulan',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $renewal = TenancyRenewal::query()->firstOrFail();
        $start = $tenancy->end_date->copy()->addDay()->startOfDay();
        $expectedEnd = $start->copy()->addMonthsNoOverflow(2)->subDay();

        $this->assertSame(TenancyRenewal::STATUS_PENDING, $renewal->status);
        $this->assertSame($start->toDateString(), $renewal->proposed_start_date->toDateString());
        $this->assertSame($expectedEnd->toDateString(), $renewal->proposed_end_date->toDateString());
        $this->assertSame(3000000.0, (float) $renewal->proposed_amount);
        $this->assertSame($tenantUser->id, $renewal->requested_by);
        $this->assertSame('Mau lanjut 2 bulan', $renewal->note);

        $this->assertSame(1, $owner->unreadNotifications()->count());
        $this->assertSame('Pengajuan perpanjangan sewa', $owner->notifications()->first()->data['title']);
        $this->assertSame('/manage/kontrak', $owner->notifications()->first()->data['url']);

        // Pengajuan kedua saat masih ada yang pending ditolak.
        $this->actingAs($tenantUser)
            ->post('/portal/perpanjangan', ['tenancy_id' => $tenancy->id, 'duration_count' => 1])
            ->assertSessionHasErrors('tenancy_id');

        $this->assertDatabaseCount('tenancy_renewals', 1);

        $this->actingAs($tenantUser)
            ->get('/portal/perpanjangan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('tenancies.0.has_pending', true)->has('renewals', 1));
    }

    public function test_tenant_cannot_request_renewal_for_another_tenants_contract(): void
    {
        [$tenancy] = $this->makeTenancy();
        $otherUser = User::factory()->tenant()->create();
        Tenant::factory()->create(['user_id' => $otherUser->id, 'email' => $otherUser->email]);

        $this->actingAs($otherUser)
            ->post('/portal/perpanjangan', ['tenancy_id' => $tenancy->id, 'duration_count' => 1])
            ->assertNotFound();
    }

    public function test_owner_can_approve_renewal_which_extends_contract_and_creates_invoices(): void
    {
        [$tenancy, $tenantUser] = $this->makeTenancy();
        $service = app(RenewalService::class);
        $renewal = $service->request($tenancy, $tenantUser, 2);
        $owner = User::factory()->manager()->create();
        $oldEnd = $tenancy->end_date->copy();

        $this->actingAs($owner)
            ->get('/manage/kontrak')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Manage/Tenancies/Index')
                ->has('renewals', 1)
                ->where('renewals.0.can_review', true));

        $this->actingAs($owner)
            ->post("/manage/perpanjangan/{$renewal->id}/setujui")
            ->assertRedirect()
            ->assertSessionHas('success');

        $renewal->refresh();
        $tenancy->refresh();

        $expectedEnd = $oldEnd->copy()->addMonthsNoOverflow(2);
        $this->assertSame(TenancyRenewal::STATUS_APPROVED, $renewal->status);
        $this->assertSame($expectedEnd->toDateString(), $tenancy->end_date->toDateString());
        $this->assertSame($owner->id, $renewal->reviewed_by);
        $this->assertNotNull($renewal->reviewed_at);

        $invoices = Invoice::query()->where('tenancy_id', $tenancy->id)->orderBy('period_start')->get();
        $this->assertCount(2, $invoices);
        $this->assertSame($oldEnd->copy()->addDay()->toDateString(), $invoices[0]->period_start->toDateString());
        $this->assertSame($oldEnd->copy()->addMonthNoOverflow()->toDateString(), $invoices[0]->period_end->toDateString());
        $this->assertSame(1500000.0, (float) $invoices[0]->amount);
        $this->assertSame(Invoice::STATUS_UNPAID, $invoices[0]->status);
        $this->assertSame($oldEnd->copy()->addMonthNoOverflow()->addDay()->toDateString(), $invoices[1]->period_start->toDateString());

        $this->assertContains('Perpanjangan sewa disetujui', $tenantUser->notifications()->get()->pluck('data.title')->all());
        $this->assertDatabaseHas('activity_logs', ['action' => 'renewal.approved', 'subject_id' => $renewal->id]);

        // Pengajuan yang sudah diproses tidak dapat disetujui ulang.
        $this->actingAs($owner)
            ->post("/manage/perpanjangan/{$renewal->id}/setujui")
            ->assertSessionHasErrors('renewal');
    }

    public function test_staff_can_reject_renewal_with_reason_and_tenant_is_notified(): void
    {
        [$tenancy, $tenantUser, $property] = $this->makeTenancy();
        $renewal = app(RenewalService::class)->request($tenancy, $tenantUser, 1);
        $owner = User::factory()->manager()->create();
        $oldEnd = $tenancy->end_date->toDateString();

        $this->actingAs($owner)
            ->post("/manage/perpanjangan/{$renewal->id}/tolak", ['review_note' => 'Unit akan direnovasi bulan depan.'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $renewal->refresh();
        $this->assertSame(TenancyRenewal::STATUS_REJECTED, $renewal->status);
        $this->assertSame('Unit akan direnovasi bulan depan.', $renewal->review_note);
        $this->assertSame($oldEnd, $tenancy->fresh()->end_date->toDateString());
        $this->assertDatabaseCount('invoices', 0);

        $notification = $tenantUser->notifications()->get()->firstWhere('data.title', 'Pengajuan perpanjangan sewa ditolak');
        $this->assertNotNull($notification);
        $this->assertStringContainsString('Unit akan direnovasi bulan depan.', $notification->data['body']);

        // Staf tanpa izin tenancies.manage (preset keuangan) tidak dapat memproses.
        $finance = User::factory()->staff()->create();
        PropertyUser::factory()->preset('finance')->create([
            'property_id' => $property->id,
            'user_id' => $finance->id,
        ]);
        $second = app(RenewalService::class)->request($tenancy, $tenantUser, 1);

        $this->actingAs($finance)
            ->post("/manage/perpanjangan/{$second->id}/setujui")
            ->assertForbidden();
    }

    public function test_renewal_is_blocked_when_unit_is_already_booked_for_the_new_period(): void
    {
        [$tenancy, $tenantUser, $property, $unit] = $this->makeTenancy();

        Booking::factory()->create([
            'property_id' => $property->id,
            'unit_id' => $unit->id,
            'start_date' => $tenancy->end_date->copy()->addDays(3)->toDateString(),
            'duration_count' => 1,
            'status' => Booking::STATUS_CONFIRMED,
            'expires_at' => null,
        ]);

        $this->expectException(ValidationException::class);

        app(RenewalService::class)->request($tenancy, $tenantUser, 1);
    }

    public function test_contract_without_end_date_cannot_request_renewal(): void
    {
        [$tenancy, $tenantUser] = $this->makeTenancy(['end_date' => null]);

        $this->expectException(ValidationException::class);

        app(RenewalService::class)->request($tenancy, $tenantUser, 1);
    }
}
