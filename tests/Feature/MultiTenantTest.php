<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\BankAccount;
use App\Models\BankMutation;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\Property;
use App\Models\Setting;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MultiTenantTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{org: Organization, owner: User, property: Property, unit: Unit}
     */
    private function makeOrganization(string $name, array $orgAttributes = [], string $plan = 'starter'): array
    {
        $org = Organization::create([
            'name' => $name,
            'slug' => strtolower(str_replace(' ', '-', $name)).'-'.uniqid(),
            'plan' => $plan,
            'subscription_status' => Organization::STATUS_TRIAL,
            'trial_ends_at' => now()->addDays(14),
            ...$orgAttributes,
        ]);

        $owner = User::factory()->manager()->create([
            'email' => strtolower(str_replace(' ', '.', $name)).'.'.uniqid().'@example.com',
            'organization_id' => $org->id,
        ]);
        $org->update(['owner_user_id' => $owner->id]);

        $property = Property::factory()->create([
            'organization_id' => $org->id,
            'name' => $name.' Properti',
        ]);
        $unit = Unit::factory()->create(['property_id' => $property->id, 'name' => 'Kamar 1']);

        return compact('org', 'owner', 'property', 'unit');
    }

    public function test_self_service_registration_creates_trial_organization_and_owner(): void
    {
        $response = $this->post('/daftar', [
            'organization_name' => 'Kos Nusantara',
            'name' => 'Sari Pemilik',
            'email' => 'sari@nusantara.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'plan' => 'pro',
        ]);

        $response->assertRedirect('/manage')->assertSessionHas('success');
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'sari@nusantara.test')->firstOrFail();
        $this->assertSame(User::ROLE_MANAGER, $user->role);
        $this->assertNotNull($user->organization_id);

        $org = Organization::query()->findOrFail($user->organization_id);
        $this->assertSame('Kos Nusantara', $org->name);
        $this->assertSame('pro', $org->plan);
        $this->assertSame(Organization::STATUS_TRIAL, $org->subscription_status);
        $this->assertTrue($org->trial_ends_at->isFuture());
        $this->assertSame($user->id, $org->owner_user_id);
        $this->assertTrue($org->isActive());

        $log = ActivityLog::query()->where('action', 'organization.registered')->firstOrFail();
        $this->assertSame($org->id, $log->organization_id);
        $this->assertSame($user->id, $log->user_id);

        // Email yang sama tidak dapat mendaftar lagi.
        $this->post('/keluar');
        $this->post('/daftar', [
            'organization_name' => 'Kos Lain',
            'name' => 'Orang Lain',
            'email' => 'sari@nusantara.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'plan' => 'starter',
        ])->assertSessionHasErrors('email');
    }

    public function test_registration_form_and_pricing_page_are_public(): void
    {
        $this->get('/daftar')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Register')
                ->has('plans', 3)
                ->where('trialDays', 14));

        $this->get('/harga')
            ->assertOk()
            ->assertSee('Harga sederhana untuk setiap skala pengelola kos')
            ->assertSee('Rp 99.000')
            ->assertSee('Gratis uji coba 14 hari');
    }

    public function test_organizations_are_isolated_across_properties_users_staff_tenants_and_bank_accounts(): void
    {
        $a = $this->makeOrganization('Alpha Kos');
        $b = $this->makeOrganization('Beta Kos');

        $propertyB = $b['property'];
        $ownerB = $b['owner'];
        $tenantB = Tenant::factory()->create(['property_id' => $propertyB->id]);
        $bankB = BankAccount::factory()->create(['property_id' => $propertyB->id]);

        $ownerA = $a['owner'];

        // Daftar properti hanya milik organisasi A.
        $this->actingAs($ownerA)
            ->get('/manage/properti')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Manage/Properties/Index')
                ->has('properties', 1)
                ->where('properties.0.id', $a['property']->id));

        // Tidak dapat mengedit, memperbarui, atau menghapus properti organisasi lain.
        $this->actingAs($ownerA)->get("/manage/properti/{$propertyB->id}/edit")->assertForbidden();
        $this->actingAs($ownerA)->put("/manage/properti/{$propertyB->id}", [
            'name' => 'Dibajak', 'type' => 'kos', 'address' => 'Jl. X', 'city' => 'Semarang',
            'booking_hold_minutes' => 60, 'dp_type' => 'percent', 'dp_value' => 20,
        ])->assertForbidden();
        $this->actingAs($ownerA)->delete("/manage/properti/{$propertyB->id}")->assertNotFound();
        $this->assertDatabaseHas('properties', ['id' => $propertyB->id, 'name' => 'Beta Kos Properti']);

        // Menugaskan staf ke properti organisasi lain ditolak.
        $this->actingAs($ownerA)
            ->post('/manage/staf', [
                'name' => 'Staf Lintas', 'email' => 'lintas@example.com', 'phone' => '0812',
                'assignments' => [['property_id' => $propertyB->id, 'preset' => 'operations']],
            ])
            ->assertSessionHasErrors('assignments');
        $this->assertDatabaseMissing('users', ['email' => 'lintas@example.com']);

        // Staf yang dibuat mewarisi organisasi owner.
        $this->actingAs($ownerA)
            ->post('/manage/staf', [
                'name' => 'Staf Alpha', 'email' => 'staf.alpha@example.com', 'phone' => '0812',
                'assignments' => [['property_id' => $a['property']->id, 'preset' => 'operations']],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseHas('users', ['email' => 'staf.alpha@example.com', 'organization_id' => $a['org']->id]);

        // Owner A tidak dapat mengubah/menghapus staf organisasi B.
        $this->actingAs($ownerA)->put("/manage/staf/{$ownerB->id}", [
            'name' => 'X', 'email' => $ownerB->email, 'assignments' => [['property_id' => $a['property']->id, 'preset' => 'operations']],
        ])->assertNotFound();
        $this->assertDatabaseHas('users', ['id' => $ownerB->id, 'name' => $ownerB->name]);

        // Penghuni & rekening bank organisasi lain tidak dapat diubah/dihapus.
        $this->actingAs($ownerA)->put("/manage/penghuni/{$tenantB->id}", [
            'property_id' => $a['property']->id, 'name' => 'Bajak', 'email' => 'bajak@example.com',
        ])->assertForbidden();
        $this->actingAs($ownerA)->delete("/manage/penghuni/{$tenantB->id}")->assertForbidden();
        $this->actingAs($ownerA)->delete("/manage/pengaturan/rekening/{$bankB->id}")->assertNotFound();

        // Daftar penghuni & staf hanya menampilkan milik sendiri.
        $this->actingAs($ownerA)
            ->get('/manage/penghuni')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('tenants', 0));
        $this->actingAs($ownerA)
            ->get('/manage/staf')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('staff', 1)
                ->where('staff.0.email', 'staf.alpha@example.com')
                ->has('properties', 1));

        // Pengaturan rekening hanya memuat properti sendiri.
        $this->actingAs($ownerA)
            ->get('/manage/pengaturan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('properties', 1)
                ->where('properties.0.id', $a['property']->id)
                ->where('canEditSite', false));
    }

    public function test_invoice_documents_logs_and_mutations_are_scoped_to_organization(): void
    {
        Storage::fake('public');
        $a = $this->makeOrganization('Alpha Kos');
        $b = $this->makeOrganization('Beta Kos');

        $tenantB = Tenant::factory()->create(['property_id' => $b['property']->id]);
        $tenancyB = Tenancy::factory()->create([
            'property_id' => $b['property']->id,
            'unit_id' => $b['unit']->id,
            'tenant_id' => $tenantB->id,
        ]);
        $invoiceB = Invoice::factory()->create([
            'tenancy_id' => $tenancyB->id,
            'property_id' => $b['property']->id,
        ]);

        // Tagihan organisasi lain tidak dapat diakses PDF maupun detailnya.
        $this->actingAs($a['owner'])->get("/manage/tagihan/{$invoiceB->id}/pdf")->assertForbidden();
        $this->actingAs($a['owner'])->get("/manage/tagihan/{$invoiceB->id}")->assertForbidden();

        // Log aktivitas & mutasi bank tidak bocor antar organisasi.
        $logB = ActivityLog::create([
            'organization_id' => $b['org']->id,
            'user_id' => $b['owner']->id,
            'property_id' => $b['property']->id,
            'action' => 'payment.verified',
            'description' => 'Rahasia Beta',
        ]);
        BankMutation::create([
            'organization_id' => $b['org']->id,
            'property_id' => $b['property']->id,
            'mutation_date' => today()->toDateString(),
            'amount' => 1234567,
            'method' => 'transfer',
            'description' => 'Mutasi Rahasia Beta',
            'raw_hash' => hash('sha256', 'beta-mutation'),
            'status' => BankMutation::STATUS_UNMATCHED,
        ]);

        $this->actingAs($a['owner'])
            ->get('/manage/log-aktivitas')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('logs.total', 0)
                ->has('users', 1)
                ->has('properties', 1));

        $this->actingAs($a['owner'])
            ->get('/manage/rekonsiliasi')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('mutations', 0));

        $this->actingAs($b['owner'])
            ->get('/manage/log-aktivitas')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('logs.total', 1)
                ->where('logs.data.0.description', 'Rahasia Beta'));

        $this->assertNotNull($logB->organization_id);
    }

    public function test_plan_limits_block_creating_properties_and_units_beyond_package(): void
    {
        $a = $this->makeOrganization('Limit Kos', [], 'starter');
        $owner = $a['owner'];

        // Starter: maksimal 2 properti; sudah ada 1, tambah 1 lagi berhasil.
        $payload = [
            'name' => 'Properti Kedua', 'type' => 'kos', 'address' => 'Jl. Dua', 'city' => 'Semarang',
            'booking_hold_minutes' => 60, 'dp_type' => 'percent', 'dp_value' => 20,
        ];

        $this->actingAs($owner)->post('/manage/properti', $payload)->assertRedirect()->assertSessionHas('success');
        $this->assertSame(2, $a['org']->properties()->count());

        // Properti ketiga ditolak karena batas paket.
        $this->actingAs($owner)
            ->post('/manage/properti', [...$payload, 'name' => 'Properti Ketiga'])
            ->assertSessionHasErrors('name');
        $this->assertSame(2, $a['org']->properties()->count());

        // Starter: maksimal 25 unit; sudah ada 1 unit, isi sampai 25 lalu unit ke-26 ditolak.
        Unit::factory()->count(24)->create(['property_id' => $a['property']->id]);
        $this->assertSame(25, Unit::query()->whereIn('property_id', $a['org']->properties()->pluck('id'))->count());

        $this->actingAs($owner)
            ->post('/manage/unit', [
                'property_id' => $a['property']->id,
                'name' => 'Kamar Kelebihan',
                'rental_type' => 'per_kamar',
                'billing_cycle' => 'monthly',
                'price' => 1500000,
                'capacity' => 1,
                'status' => 'active',
            ])
            ->assertSessionHasErrors('name');
        $this->assertDatabaseMissing('units', ['name' => 'Kamar Kelebihan']);
    }

    public function test_expired_owner_is_redirected_to_subscription_and_can_request_plan(): void
    {
        $expired = $this->makeOrganization('Expired Kos', [
            'subscription_status' => Organization::STATUS_TRIAL,
            'trial_ends_at' => now()->subDay(),
        ]);
        $owner = $expired['owner'];

        $staff = User::factory()->staff()->create(['organization_id' => $expired['org']->id]);

        $this->actingAs($owner)
            ->get('/manage')
            ->assertRedirect('/manage/langganan')
            ->assertSessionHas('error');

        $this->actingAs($owner)->get('/manage/properti')->assertRedirect('/manage/langganan');

        // Staf pada organisasi kedaluwarsa tidak dapat mengakses menu pengelola.
        $this->actingAs($staff)->get('/manage')->assertForbidden();

        $this->actingAs($owner)
            ->get('/manage/langganan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Manage/Subscription/Index')
                ->where('organization.is_active', false)
                ->where('organization.subscription_status', 'expired')
                ->has('plans', 3));

        $this->actingAs($owner)
            ->post('/manage/langganan/pilih', ['plan' => 'pro'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $expired['org']->refresh();
        $this->assertSame('pro', $expired['org']->requested_plan);
        $this->assertNotNull($expired['org']->requested_at);

        // Setelah diaktifkan kembali, menu pengelola dapat diakses.
        $expired['org']->update([
            'subscription_status' => Organization::STATUS_ACTIVE,
            'subscription_ends_at' => now()->addMonth(),
        ]);

        $this->actingAs($owner)->get('/manage')->assertOk();
    }

    public function test_platform_admin_can_manage_organizations_and_site_settings_but_regular_owner_cannot(): void
    {
        $a = $this->makeOrganization('Kelola Kos');
        $platform = User::factory()->create([
            'email' => 'platform@example.com',
            'role' => User::ROLE_PLATFORM,
            'is_platform_admin' => true,
            'organization_id' => null,
        ]);

        $this->actingAs($a['owner'])->get('/platform')->assertForbidden();
        $this->actingAs($a['owner'])->put('/platform/pengaturan', ['site_name' => 'X'])->assertForbidden();

        $this->actingAs($platform)
            ->get('/platform')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Platform/Index')
                ->has('organizations', 2)
                ->where('organizations.0.name', 'Kelola Kos')
                ->where('summary.total', 2)
                ->has('plans', 3));

        $this->actingAs($platform)
            ->put("/platform/organisasi/{$a['org']->id}", [
                'plan' => 'pro',
                'subscription_status' => Organization::STATUS_ACTIVE,
                'trial_ends_at' => null,
                'subscription_ends_at' => now()->addMonth()->toDateString(),
                'notes' => 'Transfer dikonfirmasi.',
                'fulfill_request' => true,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $a['org']->refresh();
        $this->assertSame('pro', $a['org']->plan);
        $this->assertSame(Organization::STATUS_ACTIVE, $a['org']->subscription_status);
        $this->assertTrue($a['org']->isActive());
        $this->assertSame('Transfer dikonfirmasi.', $a['org']->notes);

        $this->actingAs($platform)
            ->put('/platform/pengaturan', [
                'site_name' => 'Herakos Platform',
                'site_tagline' => 'Tagline platform',
                'site_description' => 'Deskripsi platform.',
                'owner_whatsapp' => '6281234567890',
                'site_address' => 'Semarang',
                'footer_note' => 'Footer platform.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('Herakos Platform', Setting::get('site_name'));
    }
}
