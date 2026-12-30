<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Property;
use App\Models\PropertyUser;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AnnouncementTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_publishes_announcement_and_active_tenants_are_notified(): void
    {
        $owner = User::factory()->manager()->create();
        $property = Property::factory()->create();
        $unit = Unit::factory()->create(['property_id' => $property->id]);
        $tenantUser = User::factory()->tenant()->create();
        $tenant = Tenant::factory()->create([
            'property_id' => $property->id,
            'user_id' => $tenantUser->id,
            'email' => $tenantUser->email,
        ]);
        Tenancy::factory()->create([
            'property_id' => $property->id,
            'unit_id' => $unit->id,
            'tenant_id' => $tenant->id,
        ]);

        // Penghuni di properti lain tidak boleh menerima pengumuman.
        $otherTenantUser = User::factory()->tenant()->create();
        $otherProperty = Property::factory()->create();
        $otherTenant = Tenant::factory()->create([
            'property_id' => $otherProperty->id,
            'user_id' => $otherTenantUser->id,
            'email' => $otherTenantUser->email,
        ]);
        $otherTenancy = Tenancy::factory()->create([
            'property_id' => $otherProperty->id,
            'unit_id' => Unit::factory()->create(['property_id' => $otherProperty->id])->id,
            'tenant_id' => $otherTenant->id,
        ]);

        $this->actingAs($owner)
            ->get('/manage/pengumuman')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Manage/Announcements/Index'));

        $this->actingAs($owner)
            ->post('/manage/pengumuman', [
                'property_id' => $property->id,
                'title' => 'Pemeliharaan air PAM',
                'body' => 'Air PAM akan dimatikan Sabtu pukul 08.00-12.00 untuk perbaikan pipa.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $announcement = Announcement::query()->firstOrFail();
        $this->assertSame($owner->id, $announcement->created_by);
        $this->assertNotNull($announcement->published_at);

        $notification = $tenantUser->notifications()->firstOrFail();
        $this->assertSame('Pengumuman: Pemeliharaan air PAM', $notification->data['title']);
        $this->assertStringContainsString('Sabtu pukul 08.00-12.00', $notification->data['body']);
        $this->assertSame(0, $otherTenantUser->notifications()->count());
        $this->assertDatabaseHas('activity_logs', ['action' => 'announcement.published', 'subject_id' => $announcement->id]);

        // Penghuni melihat pengumuman di portal dan dashboard.
        $this->actingAs($tenantUser)
            ->get('/portal/pengumuman')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Portal/Announcements/Index')
                ->has('announcements', 1)
                ->where('announcements.0.title', 'Pemeliharaan air PAM'));

        $this->actingAs($tenantUser)
            ->get('/portal')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Portal/Dashboard')
                ->has('announcements', 1));

        $this->actingAs($otherTenantUser)
            ->get('/portal/pengumuman')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('announcements', 0));
        $this->assertSame($otherTenancy->property_id, $otherProperty->id);
    }

    public function test_operations_staff_can_publish_and_owner_can_delete_announcement(): void
    {
        $owner = User::factory()->manager()->create();
        $property = Property::factory()->create();
        $staff = User::factory()->staff()->create();
        PropertyUser::factory()->preset('operations')->create([
            'property_id' => $property->id,
            'user_id' => $staff->id,
        ]);

        $this->actingAs($staff)
            ->post('/manage/pengumuman', [
                'property_id' => $property->id,
                'title' => 'Kerja bakti',
                'body' => 'Kerja bakti bersama Minggu pagi.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $announcement = Announcement::query()->firstOrFail();
        $this->assertSame($staff->id, $announcement->created_by);

        $this->actingAs($staff)
            ->delete("/manage/pengumuman/{$announcement->id}")
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('announcements', ['id' => $announcement->id]);

        $this->actingAs($owner)->get('/manage/pengumuman')->assertOk();
    }

    public function test_finance_staff_cannot_manage_announcements(): void
    {
        $property = Property::factory()->create();
        $finance = User::factory()->staff()->create();
        PropertyUser::factory()->preset('finance')->create([
            'property_id' => $property->id,
            'user_id' => $finance->id,
        ]);

        $this->actingAs($finance)->get('/manage/pengumuman')->assertForbidden();
        $this->actingAs($finance)
            ->post('/manage/pengumuman', [
                'property_id' => $property->id,
                'title' => 'Tidak boleh',
                'body' => 'Staf keuangan tidak berwenang.',
            ])
            ->assertForbidden();
    }
}
