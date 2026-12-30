<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthAndPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_and_authentication_flow_for_owner(): void
    {
        $this->get('/masuk')->assertOk();

        $owner = User::factory()->manager()->create([
            'email' => 'pemilik@example.com',
            'password' => 'rahasia123',
        ]);

        $this->post('/masuk', [
            'email' => 'pemilik@example.com',
            'password' => 'salah-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->post('/masuk', [
            'email' => 'pemilik@example.com',
            'password' => 'rahasia123',
        ])->assertRedirect('/manage');

        $this->assertAuthenticatedAs($owner);
        $this->get('/masuk')->assertRedirect('/manage');

        $this->post('/keluar')->assertRedirect('/masuk');
        $this->assertGuest();
    }

    public function test_inactive_users_and_tenants_are_routed_correctly_after_login(): void
    {
        $inactive = User::factory()->staff()->inactive()->create([
            'email' => 'nonaktif@example.com',
            'password' => 'password',
        ]);

        $this->post('/masuk', [
            'email' => 'nonaktif@example.com',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertFalse($inactive->is_active);

        $tenantUser = User::factory()->tenant()->create([
            'email' => 'penghuni@example.com',
            'password' => 'password',
        ]);

        $this->post('/masuk', [
            'email' => 'penghuni@example.com',
            'password' => 'password',
        ])->assertRedirect('/portal');

        $this->assertAuthenticatedAs($tenantUser);
    }

    public function test_demo_tenant_can_view_portal_pay_an_invoice_and_manager_can_verify_it(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $this->seed();

        $tenantUser = User::query()->where('email', 'penghuni@herakos.test')->firstOrFail();
        $owner = User::query()->where('email', 'owner@herakos.test')->firstOrFail();
        $tenant = Tenant::query()->where('user_id', $tenantUser->id)->firstOrFail();

        $this->actingAs($tenantUser)->get('/portal')->assertOk();
        $this->actingAs($tenantUser)->get('/portal/tagihan')->assertOk();
        $this->actingAs($tenantUser)->get('/portal/pembayaran')->assertOk();

        $unpaidInvoice = Invoice::query()
            ->whereHas('tenancy', fn ($query) => $query->where('tenant_id', $tenant->id))
            ->where('status', Invoice::STATUS_UNPAID)
            ->whereDoesntHave('payments', fn ($query) => $query->where('status', Payment::STATUS_PENDING))
            ->firstOrFail();

        $this->actingAs($tenantUser)->get(route('portal.invoices.show', $unpaidInvoice))->assertOk();

        $pendingInvoice = Invoice::query()
            ->whereHas('tenancy', fn ($query) => $query->where('tenant_id', $tenant->id))
            ->whereHas('payments', fn ($query) => $query->where('status', Payment::STATUS_PENDING))
            ->firstOrFail();

        $this->actingAs($tenantUser)
            ->post(route('portal.invoices.pay', $pendingInvoice), [
                'method' => 'transfer',
                'proof' => UploadedFile::fake()->image('bukti.jpg'),
            ])
            ->assertSessionHasErrors('payment');

        $otherTenant = Tenant::query()->where('id', '!=', $tenant->id)->firstOrFail();
        $otherInvoice = Invoice::query()
            ->whereHas('tenancy', fn ($query) => $query->where('tenant_id', $otherTenant->id))
            ->firstOrFail();

        $this->actingAs($tenantUser)->get(route('portal.invoices.show', $otherInvoice))->assertNotFound();
        $this->actingAs($tenantUser)
            ->post(route('portal.invoices.pay', $otherInvoice), [
                'method' => 'transfer',
                'proof' => UploadedFile::fake()->image('bukti.jpg'),
            ])
            ->assertNotFound();

        $payResponse = $this->actingAs($tenantUser)->post(route('portal.invoices.pay', $unpaidInvoice), [
            'method' => 'qris',
            'proof' => UploadedFile::fake()->image('bukti-qris.jpg'),
            'notes' => 'Pembayaran via QRIS dinamis',
        ]);

        $payResponse->assertRedirect(route('portal.invoices.show', $unpaidInvoice));
        $payResponse->assertSessionHas('success');

        $payment = Payment::query()
            ->where('invoice_id', $unpaidInvoice->id)
            ->where('status', Payment::STATUS_PENDING)
            ->firstOrFail();

        $this->assertSame(1500000.0, (float) $payment->amount);
        $this->assertSame(Payment::METHOD_QRIS, $payment->method);
        $this->assertSame($tenantUser->id, $payment->recorded_by);
        $this->assertNotNull($payment->proof_path);
        Storage::disk('local')->assertExists($payment->proof_path);

        $this->actingAs($tenantUser)->get(route('portal.invoices.show', $unpaidInvoice))->assertOk();

        $this->actingAs($owner)
            ->from(route('manage.payments.index'))
            ->post(route('manage.payments.verify', $payment))
            ->assertRedirect(route('manage.payments.index'))
            ->assertSessionHas('success');

        $payment->refresh();
        $unpaidInvoice->refresh();

        $this->assertSame(Payment::STATUS_VERIFIED, $payment->status);
        $this->assertSame($owner->id, $payment->verified_by);
        $this->assertSame(Invoice::STATUS_PAID, $unpaidInvoice->status);
        $this->assertSame(1500000.0, $unpaidInvoice->paidAmount());
    }

    public function test_portal_invoice_detail_exposes_payment_status_so_rejected_proofs_can_be_resent(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $this->seed();

        $tenantUser = User::query()->where('email', 'penghuni@herakos.test')->firstOrFail();

        $invoice = Invoice::query()
            ->whereHas('tenancy', fn ($query) => $query->whereHas('tenant', fn ($inner) => $inner->where('user_id', $tenantUser->id)))
            ->whereHas('payments', fn ($query) => $query->where('status', Payment::STATUS_REJECTED))
            ->firstOrFail();

        $this->actingAs($tenantUser)
            ->get(route('portal.invoices.show', $invoice))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Portal/Invoices/Show')
                ->where('invoice.payments.0.status', Payment::STATUS_REJECTED)
                ->where('canPay', true));
    }

    public function test_manager_and_finance_staff_can_login_to_the_demo_accounts(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $this->seed();

        foreach ([
            'owner@herakos.test' => '/manage',
            'operasional@herakos.test' => '/manage',
            'keuangan@herakos.test' => '/manage',
        ] as $email => $expectedRedirect) {
            $this->post('/masuk', ['email' => $email, 'password' => 'password'])
                ->assertRedirect($expectedRedirect);
            $this->get('/manage')->assertOk();
            $this->post('/keluar')->assertRedirect('/masuk');
        }
    }
}
