<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InvoiceReminderTest extends TestCase
{
    use RefreshDatabase;

    public function test_unpaid_invoice_exposes_whatsapp_reminder_link_for_staff(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $this->seed();

        $owner = User::query()->where('email', 'owner@herakos.test')->firstOrFail();

        $invoice = Invoice::query()
            ->whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL])
            ->whereHas('tenancy.tenant', fn ($query) => $query->whereNotNull('phone'))
            ->firstOrFail();

        $expected = $invoice->whatsappReminderUrl();

        $this->assertNotNull($expected);
        $this->assertStringStartsWith('https://wa.me/', $expected);
        $this->assertStringContainsString($invoice->invoice_number, $expected);
        $this->assertStringContainsString('Rp', $expected);
        $this->assertStringContainsString(rawurlencode('Sisa tagihan'), $expected);
        $this->assertStringNotContainsString('KosManager', $expected);

        $this->actingAs($owner)
            ->get(route('manage.invoices.show', $invoice))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Manage/Invoices/Show')
                ->where('invoice.whatsapp_url', $expected));

        $this->actingAs($owner)
            ->get(route('manage.invoices.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Manage/Invoices/Index'));
    }

    public function test_paid_or_cancelled_invoice_has_no_whatsapp_reminder_link(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $this->seed();

        $owner = User::query()->where('email', 'owner@herakos.test')->firstOrFail();

        $paid = Invoice::query()->where('status', Invoice::STATUS_PAID)->firstOrFail();
        $this->assertNull($paid->whatsappReminderUrl());

        $this->actingAs($owner)
            ->get(route('manage.invoices.show', $paid))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('invoice.whatsapp_url', null));

        $cancellable = Invoice::query()
            ->whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL])
            ->whereDoesntHave('payments', fn ($query) => $query->where('status', 'verified'))
            ->firstOrFail();

        $cancelled = clone $cancellable;
        $cancelled->status = Invoice::STATUS_CANCELLED;
        $this->assertNull($cancelled->whatsappReminderUrl());
    }

    public function test_whatsapp_reminder_is_null_when_tenant_has_no_phone(): void
    {
        $tenant = Tenant::factory()->create(['phone' => null]);
        $tenancy = Tenancy::factory()->create(['tenant_id' => $tenant->id]);
        $invoice = Invoice::factory()->create([
            'tenancy_id' => $tenancy->id,
            'property_id' => $tenancy->property_id,
            'status' => Invoice::STATUS_UNPAID,
            'amount' => 1500000,
        ]);

        $this->assertNull($invoice->whatsappReminderUrl());
    }
}
