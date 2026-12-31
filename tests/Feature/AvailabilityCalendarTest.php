<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Property;
use App\Models\PropertyUser;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AvailabilityCalendarTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{owner: User, propertyA: Property, propertyB: Property}
     */
    private function scenario(): array
    {
        $owner = User::factory()->manager()->create();
        $propertyA = Property::factory()->create(['name' => 'Properti A']);
        $propertyB = Property::factory()->create(['name' => 'Properti B']);

        $unitA1 = Unit::factory()->create(['property_id' => $propertyA->id, 'name' => 'Kamar A1', 'sort_order' => 1]);
        $unitA2 = Unit::factory()->create(['property_id' => $propertyA->id, 'name' => 'Kamar A2', 'sort_order' => 2]);
        Unit::factory()->create(['property_id' => $propertyA->id, 'name' => 'Kamar A3', 'sort_order' => 3, 'status' => Unit::STATUS_MAINTENANCE]);
        Unit::factory()->create(['property_id' => $propertyB->id, 'name' => 'Kamar B1', 'sort_order' => 1]);

        $tenant = Tenant::factory()->create(['property_id' => $propertyA->id, 'name' => 'Budi Santoso']);
        Tenancy::factory()->create([
            'property_id' => $propertyA->id,
            'unit_id' => $unitA1->id,
            'tenant_id' => $tenant->id,
            'start_date' => '2026-12-10',
            'end_date' => '2027-01-10',
            'status' => Tenancy::STATUS_ACTIVE,
        ]);

        $booking = Booking::factory()->create([
            'property_id' => $propertyA->id,
            'unit_id' => $unitA2->id,
            'start_date' => '2026-12-20',
            'end_date' => '2026-12-25',
            'status' => Booking::STATUS_CONFIRMED,
            'guest_name' => 'Tamu Kalender',
        ]);

        return compact('owner', 'propertyA', 'propertyB', 'booking');
    }

    public function test_owner_sees_unit_timeline_with_contract_booking_and_maintenance(): void
    {
        ['owner' => $owner] = $this->scenario();

        $this->actingAs($owner)
            ->get('/manage/kalender?month=2026-12')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Manage/Availability/Index')
                ->where('month', '2026-12')
                ->where('days_in_month', 31)
                ->where('today_day', 31)
                ->where('prev_month', '2026-11')
                ->where('next_month', '2027-01')
                ->has('units', 4)
                ->where('units.0.name', 'Kamar A1')
                ->where('units.0.events.0.type', 'contract')
                ->where('units.0.events.0.label', 'Budi Santoso')
                ->where('units.0.events.0.start_date', '2026-12-10')
                ->where('units.0.events.0.end_date', '2027-01-10')
                ->where('units.0.markers.9', 'contract')
                ->where('units.0.markers.8', 'free')
                ->where('units.0.markers.30', 'contract')
                ->where('units.0.free_days', 9)
                ->where('units.0.today_marker', 'contract')
                ->where('units.1.name', 'Kamar A2')
                ->where('units.1.events.0.type', 'booking')
                ->where('units.1.events.0.label', 'Tamu Kalender')
                ->where('units.1.markers.19', 'booking')
                ->where('units.1.markers.24', 'booking')
                ->where('units.1.markers.18', 'free')
                ->where('units.1.markers.25', 'free')
                ->where('units.1.free_days', 25)
                ->where('units.2.name', 'Kamar A3')
                ->where('units.2.events.0.type', 'maintenance')
                ->where('units.2.markers.0', 'maintenance')
                ->where('units.2.free_days', 0)
                ->where('units.3.name', 'Kamar B1')
                ->where('units.3.events', [])
                ->where('units.3.free_days', 31)
                ->where('summary.units_count', 4)
                ->where('summary.free_units', 1)
                ->where('summary.contract_units', 1)
                ->where('summary.booking_units', 1)
                ->where('summary.maintenance_units', 1));
    }

    public function test_calendar_clips_events_when_changing_month(): void
    {
        ['owner' => $owner] = $this->scenario();

        $this->actingAs($owner)
            ->get('/manage/kalender?month=2027-01')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('month', '2027-01')
                ->where('days_in_month', 31)
                ->where('today_day', null)
                ->where('prev_month', '2026-12')
                ->where('next_month', '2027-02')
                ->where('units.0.name', 'Kamar A1')
                ->where('units.0.events.0.start_day', 1)
                ->where('units.0.events.0.end_day', 10)
                ->where('units.0.markers.0', 'contract')
                ->where('units.0.markers.9', 'contract')
                ->where('units.0.markers.10', 'free')
                ->where('units.0.free_days', 21)
                ->where('units.1.events', [])
                ->where('summary.booking_units', 0)
                ->where('summary.free_units', 2));

        // Bulan tidak valid jatuh kembali ke bulan berjalan (Desember 2026).
        $this->actingAs($owner)
            ->get('/manage/kalender?month=invalid')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('month', today()->format('Y-m')));

        // Kembali ke bulan sebelum kontrak mulai: semua unit kosong kecuali perawatan.
        $this->actingAs($owner)
            ->get('/manage/kalender?month=2026-11')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('units.0.events', [])
                ->where('summary.contract_units', 0)
                ->where('summary.free_units', 3));
    }

    public function test_calendar_respects_property_assignment_and_permission(): void
    {
        ['propertyA' => $propertyA, 'propertyB' => $propertyB] = $this->scenario();

        $operations = User::factory()->staff()->create();
        PropertyUser::factory()->preset('operations')->create(['property_id' => $propertyA->id, 'user_id' => $operations->id]);

        $this->actingAs($operations)
            ->get('/manage/kalender?month=2026-12')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('units', 3)
                ->has('properties', 1)
                ->where('properties.0.name', 'Properti A'));

        // Staf keuangan hanya ditugaskan di Properti B (punya bookings.view) → hanya melihat Properti B.
        $finance = User::factory()->staff()->create();
        PropertyUser::factory()->preset('finance')->create(['property_id' => $propertyB->id, 'user_id' => $finance->id]);

        $this->actingAs($finance)
            ->get('/manage/kalender?month=2026-12')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('units', 1)
                ->where('units.0.name', 'Kamar B1')
                ->has('properties', 1)
                ->where('properties.0.name', 'Properti B'));

        // Staf tanpa penugasan tidak memiliki properti yang dapat diakses.
        $unassigned = User::factory()->staff()->create();
        $this->actingAs($unassigned)->get('/manage/kalender')->assertForbidden();

        // Filter properti tidak boleh membocorkan properti di luar wewenang.
        $this->actingAs($operations)
            ->get('/manage/kalender?month=2026-12&property_id='.$propertyB->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('units', 3)
                ->where('units.0.property', 'Properti A'));
    }
}
