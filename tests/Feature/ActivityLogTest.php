<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Organization;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    private function log(array $attributes = []): ActivityLog
    {
        $log = ActivityLog::create([
            'organization_id' => $attributes['organization_id'] ?? Organization::query()->orderBy('id')->value('id'),
            'user_id' => $attributes['user_id'] ?? null,
            'property_id' => $attributes['property_id'] ?? null,
            'action' => $attributes['action'] ?? 'test.action',
            'subject_type' => $attributes['subject_type'] ?? null,
            'subject_id' => $attributes['subject_id'] ?? null,
            'description' => $attributes['description'] ?? 'Log uji.',
            'changes' => $attributes['changes'] ?? [],
            'ip_address' => $attributes['ip_address'] ?? '127.0.0.1',
        ]);

        if (isset($attributes['created_at'])) {
            $log->forceFill(['created_at' => $attributes['created_at']])->saveQuietly();
        }

        return $log;
    }

    public function test_owner_can_view_and_filter_activity_logs(): void
    {
        $organizationId = Organization::query()->orderBy('id')->value('id');
        $owner = User::factory()->manager()->create(['organization_id' => $organizationId]);
        $staff = User::factory()->staff()->create(['organization_id' => $organizationId]);
        $propertyA = Property::factory()->create(['name' => 'Kos Melati Jaya']);
        $propertyB = Property::factory()->create(['name' => 'Griya Asri']);

        $this->log([
            'user_id' => $owner->id,
            'property_id' => $propertyA->id,
            'action' => 'payment.verified',
            'description' => 'Pembayaran INV-001 diverifikasi.',
            'changes' => ['payment_id' => 10, 'amount' => 1500000],
            'created_at' => Carbon::parse('2026-12-10 09:00:00'),
        ]);
        $this->log([
            'user_id' => $staff->id,
            'property_id' => $propertyB->id,
            'action' => 'booking.cancelled',
            'description' => 'Booking dibatalkan tamu.',
            'created_at' => Carbon::parse('2026-12-15 11:30:00'),
        ]);
        $this->log([
            'user_id' => null,
            'property_id' => $propertyA->id,
            'action' => 'invoice.late_fee_applied',
            'description' => 'Denda keterlambatan diterapkan.',
            'created_at' => Carbon::parse('2026-12-20 01:30:00'),
        ]);

        $this->actingAs($owner)
            ->get('/manage/log-aktivitas')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Manage/ActivityLogs/Index')
                ->has('logs.data', 3)
                ->where('logs.total', 3)
                ->has('actions', 3)
                ->has('users', 2)
                ->has('properties', 2)
                ->where('filters.action', ''));

        $this->actingAs($owner)
            ->get('/manage/log-aktivitas?user_id='.$staff->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('logs.data', 1)
                ->where('logs.data.0.action', 'booking.cancelled')
                ->where('logs.data.0.user.name', $staff->name)
                ->where('logs.data.0.property.name', 'Griya Asri'));

        $this->actingAs($owner)
            ->get('/manage/log-aktivitas?action=payment.verified')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('logs.data', 1)
                ->where('logs.data.0.description', 'Pembayaran INV-001 diverifikasi.')
                ->where('logs.data.0.changes.payment_id', 10)
                ->where('logs.data.0.user.name', $owner->name)
                ->where('logs.data.0.property.name', 'Kos Melati Jaya'));

        $this->actingAs($owner)
            ->get('/manage/log-aktivitas?property_id='.$propertyA->id.'&from=2026-12-15&to=2026-12-31')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('logs.data', 1)
                ->where('logs.data.0.action', 'invoice.late_fee_applied')
                ->where('logs.data.0.user', null));

        $this->actingAs($owner)
            ->get('/manage/log-aktivitas?q=denda')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('logs.data', 1)
                ->where('logs.data.0.description', 'Denda keterlambatan diterapkan.'));
    }

    public function test_activity_log_is_paginated(): void
    {
        $owner = User::factory()->manager()->create(['organization_id' => Organization::query()->orderBy('id')->value('id')]);

        foreach (range(1, 35) as $index) {
            $this->log([
                'user_id' => $owner->id,
                'action' => 'test.bulk',
                'description' => 'Log massal #'.$index,
                'created_at' => Carbon::parse('2026-12-01 10:00:00')->addMinutes($index),
            ]);
        }

        $this->actingAs($owner)
            ->get('/manage/log-aktivitas?action=test.bulk')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('logs.data', 30)
                ->where('logs.total', 35)
                ->where('logs.last_page', 2));

        $this->actingAs($owner)
            ->get('/manage/log-aktivitas?action=test.bulk&page=2')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('logs.data', 5)
                ->where('logs.current_page', 2));
    }

    public function test_activity_log_page_is_owner_only(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $this->seed();

        $staff = User::query()->where('email', 'operasional@herakos.test')->firstOrFail();
        $this->actingAs($staff)->get('/manage/log-aktivitas')->assertRedirect('/manage');

        $owner = User::query()->where('email', 'owner@herakos.test')->firstOrFail();
        $this->actingAs($owner)
            ->get('/manage/log-aktivitas')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Manage/ActivityLogs/Index')
                ->where('logs.total', fn (int $total): bool => $total > 0));
    }
}
