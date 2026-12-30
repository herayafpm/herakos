<?php

namespace Tests\Feature;

use App\Models\MaintenanceTicket;
use App\Models\Property;
use App\Models\PropertyUser;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MaintenanceTicketTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{tenantUser: User, tenant: Tenant, tenancy: Tenancy, property: Property, unit: Unit}
     */
    private function scenario(): array
    {
        Storage::fake('public');

        $tenantUser = User::factory()->tenant()->create();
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
        ]);

        return compact('tenantUser', 'tenant', 'tenancy', 'property', 'unit');
    }

    public function test_tenant_can_submit_maintenance_ticket_and_staff_are_notified(): void
    {
        ['tenantUser' => $tenantUser, 'tenancy' => $tenancy, 'property' => $property, 'unit' => $unit] = $this->scenario();

        $staff = User::factory()->staff()->create();
        PropertyUser::factory()->preset('operations')->create([
            'property_id' => $property->id,
            'user_id' => $staff->id,
        ]);

        $this->actingAs($tenantUser)
            ->get('/portal/laporan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Portal/Maintenance/Index')
                ->has('tenancies', 1)
                ->has('tickets', 0));

        $this->actingAs($tenantUser)
            ->post('/portal/laporan', [
                'tenancy_id' => $tenancy->id,
                'title' => 'AC tidak dingin',
                'description' => 'AC menyala tetapi tidak dingin sejak kemarin malam.',
                'photo' => UploadedFile::fake()->image('ac.jpg'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $ticket = MaintenanceTicket::query()->firstOrFail();
        $this->assertSame('open', $ticket->status);
        $this->assertSame($tenantUser->id, $ticket->created_by);
        $this->assertSame($property->id, $ticket->property_id);
        $this->assertSame($unit->id, $ticket->unit_id);
        $this->assertNotNull($ticket->photo_path);
        Storage::disk('public')->assertExists($ticket->photo_path);

        $notification = $staff->notifications()->firstOrFail();
        $this->assertSame('Laporan kerusakan baru', $notification->data['title']);
        $this->assertStringContainsString('AC tidak dingin', $notification->data['body']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'maintenance.created', 'subject_id' => $ticket->id]);
    }

    public function test_tenant_cannot_report_on_another_tenants_contract_or_see_other_tickets(): void
    {
        ['tenantUser' => $tenantUser] = $this->scenario();

        $otherTenantUser = User::factory()->tenant()->create();
        $otherProperty = Property::factory()->create();
        $otherUnit = Unit::factory()->create(['property_id' => $otherProperty->id]);
        $otherTenant = Tenant::factory()->create([
            'property_id' => $otherProperty->id,
            'user_id' => $otherTenantUser->id,
            'email' => $otherTenantUser->email,
        ]);
        $otherTenancy = Tenancy::factory()->create([
            'property_id' => $otherProperty->id,
            'unit_id' => $otherUnit->id,
            'tenant_id' => $otherTenant->id,
        ]);
        MaintenanceTicket::create([
            'property_id' => $otherProperty->id,
            'unit_id' => $otherUnit->id,
            'tenancy_id' => $otherTenancy->id,
            'tenant_id' => $otherTenant->id,
            'created_by' => $otherTenantUser->id,
            'title' => 'Laporan tetangga',
            'description' => 'Tidak boleh terlihat.',
            'status' => 'open',
        ]);

        $this->actingAs($tenantUser)
            ->post('/portal/laporan', [
                'tenancy_id' => $otherTenancy->id,
                'title' => 'Laporan palsu',
                'description' => 'Mencoba mengirim untuk kontrak orang lain.',
            ])
            ->assertSessionHasErrors('tenancy_id');

        $this->assertDatabaseCount('maintenance_tickets', 1);

        $this->actingAs($tenantUser)
            ->get('/portal/laporan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('tickets', 0));
    }

    public function test_staff_with_maintenance_permission_can_review_and_resolve_ticket(): void
    {
        ['tenantUser' => $tenantUser, 'tenancy' => $tenancy, 'property' => $property, 'tenant' => $tenant, 'unit' => $unit] = $this->scenario();

        $staff = User::factory()->staff()->create();
        PropertyUser::factory()->preset('operations')->create([
            'property_id' => $property->id,
            'user_id' => $staff->id,
        ]);

        $ticket = MaintenanceTicket::create([
            'property_id' => $property->id,
            'unit_id' => $unit->id,
            'tenancy_id' => $tenancy->id,
            'tenant_id' => $tenant->id,
            'created_by' => $tenantUser->id,
            'title' => 'Keran bocor',
            'description' => 'Keran kamar mandi menetes terus.',
            'status' => 'open',
        ]);

        $this->actingAs($staff)
            ->get('/manage/laporan-kerusakan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Manage/Maintenance/Index')
                ->has('tickets', 1)
                ->where('summary.open', 1));

        $this->actingAs($staff)
            ->put("/manage/laporan-kerusakan/{$ticket->id}", [
                'status' => 'in_progress',
                'review_note' => 'Teknisi dijadwalkan besok pagi.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $ticket->refresh();
        $this->assertSame('in_progress', $ticket->status);
        $this->assertSame('Teknisi dijadwalkan besok pagi.', $ticket->review_note);
        $this->assertSame($staff->id, $ticket->handled_by);
        $this->assertNotNull($ticket->handled_at);

        $notification = $tenantUser->notifications()->latest()->first();
        $this->assertSame('Laporan kerusakan: Diproses', $notification->data['title']);
        $this->assertStringContainsString('Teknisi dijadwalkan besok pagi.', $notification->data['body']);

        // Penolakan wajib menyertakan alasan.
        $this->actingAs($staff)
            ->put("/manage/laporan-kerusakan/{$ticket->id}", ['status' => 'rejected'])
            ->assertSessionHasErrors('review_note');

        $this->actingAs($staff)
            ->put("/manage/laporan-kerusakan/{$ticket->id}", [
                'status' => 'resolved',
                'review_note' => 'Keran sudah diganti.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('resolved', $ticket->fresh()->status);
    }

    public function test_finance_staff_without_maintenance_permission_cannot_manage_tickets(): void
    {
        ['tenancy' => $tenancy, 'property' => $property, 'tenant' => $tenant] = $this->scenario();

        $finance = User::factory()->staff()->create();
        PropertyUser::factory()->preset('finance')->create([
            'property_id' => $property->id,
            'user_id' => $finance->id,
        ]);

        $ticket = MaintenanceTicket::create([
            'property_id' => $property->id,
            'unit_id' => $tenancy->unit_id,
            'tenancy_id' => $tenancy->id,
            'tenant_id' => $tenant->id,
            'title' => 'Lampu mati',
            'description' => 'Lampu teras mati.',
            'status' => 'open',
        ]);

        $this->actingAs($finance)->get('/manage/laporan-kerusakan')->assertForbidden();
        $this->actingAs($finance)
            ->put("/manage/laporan-kerusakan/{$ticket->id}", ['status' => 'resolved'])
            ->assertForbidden();
    }
}
