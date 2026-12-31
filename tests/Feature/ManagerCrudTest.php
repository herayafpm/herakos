<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\Inquiry;
use App\Models\Invitation;
use App\Models\Property;
use App\Models\PropertyUser;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ManagerCrudTest extends TestCase
{
    use RefreshDatabase;

    private function seedDemo(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $this->seed();
    }

    private function owner(): User
    {
        return User::query()->where('email', 'owner@herakos.test')->firstOrFail();
    }

    public function test_owner_can_create_update_and_delete_a_property(): void
    {
        $this->seedDemo();
        $owner = $this->owner();

        $this->actingAs($owner)
            ->post('/manage/properti', [
                'name' => 'Kos Uji Coba',
                'type' => 'kos',
                'description' => 'Properti untuk pengujian CRUD.',
                'address' => 'Jl. Uji No. 1',
                'city' => 'Semarang',
                'province' => 'Jawa Tengah',
                'postal_code' => '50263',
                'latitude' => -7.0512,
                'longitude' => 110.4381,
                'whatsapp' => '081234567890',
                'is_published' => true,
                'booking_enabled' => true,
                'booking_hold_minutes' => 90,
                'dp_type' => 'percent',
                'dp_value' => 25,
                'sort_order' => 5,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $property = Property::query()->where('name', 'Kos Uji Coba')->firstOrFail();
        $this->assertTrue($property->is_published);
        $this->assertSame('kos-uji-coba', $property->slug);
        $this->assertSame(25.0, (float) $property->dp_value);

        $this->actingAs($owner)
            ->put("/manage/properti/{$property->id}", [
                'name' => 'Kos Uji Coba Diperbarui',
                'type' => 'campuran',
                'address' => 'Jl. Uji No. 2',
                'city' => 'Salatiga',
                'is_published' => false,
                'booking_enabled' => false,
                'booking_hold_minutes' => 45,
                'dp_type' => 'fixed',
                'dp_value' => 500000,
                'sort_order' => 1,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $property->refresh();
        $this->assertSame('Kos Uji Coba Diperbarui', $property->name);
        $this->assertSame('campuran', $property->type);
        $this->assertFalse($property->is_published);
        $this->assertSame(45, $property->booking_hold_minutes);
        $this->assertSame('fixed', $property->dp_type);

        $this->actingAs($owner)
            ->delete("/manage/properti/{$property->id}")
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('properties', ['id' => $property->id]);
    }

    public function test_operations_staff_can_manage_units_on_assigned_property(): void
    {
        $this->seedDemo();
        $staff = User::query()->where('email', 'operasional@herakos.test')->firstOrFail();
        $property = Property::query()->where('slug', 'kos-melati-jaya')->firstOrFail();

        $this->actingAs($staff)
            ->post('/manage/unit', [
                'property_id' => $property->id,
                'name' => 'Kamar Z9',
                'rental_type' => 'per_kamar',
                'billing_cycle' => 'monthly',
                'price' => 1750000,
                'deposit' => 500000,
                'size_sqm' => '14',
                'capacity' => 1,
                'description' => 'Unit baru dari test CRUD.',
                'status' => 'active',
                'sort_order' => 9,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $unit = Unit::query()->where('name', 'Kamar Z9')->firstOrFail();
        $this->assertSame($property->id, $unit->property_id);
        $this->assertSame(1750000.0, (float) $unit->price);

        $this->actingAs($staff)
            ->put("/manage/unit/{$unit->id}", [
                'name' => 'Kamar Z9 Update',
                'rental_type' => 'unit_utuh',
                'billing_cycle' => 'yearly',
                'price' => 18000000,
                'deposit' => 1000000,
                'capacity' => 2,
                'status' => 'maintenance',
                'sort_order' => 2,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $unit->refresh();
        $this->assertSame('Kamar Z9 Update', $unit->name);
        $this->assertSame('yearly', $unit->billing_cycle);
        $this->assertSame('maintenance', $unit->status);

        $this->actingAs($staff)
            ->delete("/manage/unit/{$unit->id}")
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('units', ['id' => $unit->id]);
    }

    public function test_owner_can_create_update_and_delete_a_tenant(): void
    {
        $this->seedDemo();
        $owner = $this->owner();
        $property = Property::query()->where('slug', 'kos-melati-jaya')->firstOrFail();

        $this->actingAs($owner)
            ->post('/manage/penghuni', [
                'property_id' => $property->id,
                'name' => 'Penghuni CRUD',
                'email' => 'penghuni.crud@example.com',
                'phone' => '081122334455',
                'id_number' => '3322010101010001',
                'address' => 'Jl. Asal No. 3',
                'emergency_name' => 'Kontak Darurat',
                'emergency_phone' => '081122334466',
                'notes' => 'Catatan awal.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $tenant = Tenant::query()->where('name', 'Penghuni CRUD')->firstOrFail();
        $this->assertSame('penghuni.crud@example.com', $tenant->email);

        $this->actingAs($owner)
            ->put("/manage/penghuni/{$tenant->id}", [
                'property_id' => $property->id,
                'name' => 'Penghuni CRUD Update',
                'email' => 'penghuni.crud@example.com',
                'phone' => '081122334477',
                'notes' => 'Catatan diperbarui.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $tenant->refresh();
        $this->assertSame('Penghuni CRUD Update', $tenant->name);
        $this->assertSame('081122334477', $tenant->phone);

        $this->actingAs($owner)
            ->delete("/manage/penghuni/{$tenant->id}")
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('tenants', ['id' => $tenant->id]);
    }

    public function test_owner_can_invite_update_and_remove_staff_with_property_assignments(): void
    {
        $this->seedDemo();
        $owner = $this->owner();
        $property = Property::query()->where('slug', 'kos-melati-jaya')->firstOrFail();

        $this->actingAs($owner)
            ->post('/manage/staf', [
                'name' => 'Staf Baru',
                'email' => 'staf.baru@example.com',
                'phone' => '081299990000',
                'assignments' => [
                    ['property_id' => $property->id, 'preset' => 'operations', 'permissions' => null],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success')
            ->assertSessionHas('invite_url');

        $staff = User::query()->where('email', 'staf.baru@example.com')->firstOrFail();
        $this->assertSame(User::ROLE_STAFF, $staff->role);
        $this->assertFalse($staff->is_active);
        $this->assertDatabaseHas('property_user', ['user_id' => $staff->id, 'property_id' => $property->id, 'preset' => 'operations', 'status' => 'invited']);
        $this->assertSame(1, Invitation::query()->where('user_id', $staff->id)->count());

        $this->actingAs($owner)
            ->put("/manage/staf/{$staff->id}", [
                'name' => 'Staf Baru Diperbarui',
                'email' => 'staf.baru@example.com',
                'phone' => '081299990001',
                'assignments' => [
                    ['property_id' => $property->id, 'preset' => 'finance', 'permissions' => ['bookings.view', 'payments.verify']],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $staff->refresh();
        $assignment = PropertyUser::query()->where('user_id', $staff->id)->where('property_id', $property->id)->firstOrFail();
        $this->assertSame('Staf Baru Diperbarui', $staff->name);
        $this->assertSame('finance', $assignment->preset);
        $this->assertSame(['bookings.view', 'payments.verify'], $assignment->permissions);

        $this->actingAs($owner)
            ->delete("/manage/staf/{$staff->id}")
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $staff->id]);
        $this->assertDatabaseMissing('property_user', ['user_id' => $staff->id]);
    }

    public function test_owner_can_update_site_settings_and_bank_accounts(): void
    {
        $this->seedDemo();
        $owner = $this->owner();
        $property = Property::query()->where('slug', 'kos-melati-jaya')->firstOrFail();

        $platform = User::query()->where('email', 'platform@herakos.test')->firstOrFail();

        $this->actingAs($platform)
            ->put('/platform/pengaturan', [
                'site_name' => 'Herakos Baru',
                'site_tagline' => 'Tagline baru',
                'site_description' => 'Deskripsi baru situs.',
                'owner_whatsapp' => '628111222333',
                'site_address' => 'Jl. Baru No. 9',
                'footer_note' => 'Catatan footer baru.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('Herakos Baru', Setting::get('site_name'));
        $this->assertSame('Catatan footer baru.', Setting::get('footer_note'));

        // Pengaturan identitas situs platform tidak dapat diubah dari menu pengelola organisasi.
        $this->actingAs($owner)
            ->put('/manage/pengaturan', ['site_name' => 'Tidak Boleh'])
            ->assertForbidden();

        $this->actingAs($owner)
            ->post('/manage/pengaturan/rekening', [
                'property_id' => $property->id,
                'bank_name' => 'Bank Uji',
                'account_number' => '1230001234',
                'account_holder' => 'Pemilik Uji',
                'is_active' => true,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $account = BankAccount::query()->where('account_number', '1230001234')->firstOrFail();
        $this->assertSame($property->id, $account->property_id);

        $this->actingAs($owner)
            ->delete("/manage/pengaturan/rekening/{$account->id}")
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('bank_accounts', ['id' => $account->id]);
    }

    public function test_staff_with_inquiry_permission_can_update_and_delete_an_inquiry(): void
    {
        $this->seedDemo();
        $staff = User::query()->where('email', 'operasional@herakos.test')->firstOrFail();
        $property = Property::query()->where('slug', 'kos-melati-jaya')->firstOrFail();

        $inquiry = Inquiry::factory()->create(['property_id' => $property->id, 'unit_id' => null, 'status' => 'new']);

        $this->actingAs($staff)
            ->put("/manage/prospek/{$inquiry->id}", ['status' => 'contacted'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('contacted', $inquiry->fresh()->status);

        $this->actingAs($staff)
            ->delete("/manage/prospek/{$inquiry->id}")
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('inquiries', ['id' => $inquiry->id]);
    }
}
