<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentReceiptTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
        $this->seed();
    }

    public function test_owner_can_download_pdf_receipt_for_verified_payment(): void
    {
        $owner = User::query()->where('email', 'owner@herakos.test')->firstOrFail();

        $payment = Payment::query()
            ->where('status', Payment::STATUS_VERIFIED)
            ->whereNotNull('invoice_id')
            ->firstOrFail();

        $response = $this->actingAs($owner)->get(route('manage.payments.receipt', $payment));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('inline; filename="kuitansi-KW-', (string) $response->headers->get('Content-Disposition'));

        $content = $response->getContent();
        $this->assertIsString($content);
        $this->assertStringStartsWith('%PDF-', $content);
        $this->assertStringContainsString('%%EOF', $content);
        $this->assertGreaterThan(2000, strlen($content));
    }

    public function test_receipt_is_only_available_for_verified_payments(): void
    {
        $owner = User::query()->where('email', 'owner@herakos.test')->firstOrFail();

        foreach ([Payment::STATUS_PENDING, Payment::STATUS_REJECTED] as $status) {
            $payment = Payment::query()->where('status', $status)->firstOrFail();

            $this->actingAs($owner)
                ->get(route('manage.payments.receipt', $payment))
                ->assertNotFound();
        }
    }

    public function test_receipt_requires_authentication(): void
    {
        $payment = Payment::query()->firstOrFail();

        $this->get(route('manage.payments.receipt', $payment))->assertRedirect('/masuk');
        $this->get(route('portal.payments.receipt', $payment))->assertRedirect('/masuk');
    }

    public function test_tenant_can_download_own_verified_receipt_but_not_other_tenants_payment(): void
    {
        $tenantUser = User::query()->where('email', 'penghuni@herakos.test')->firstOrFail();

        $ownPayment = Payment::query()
            ->where('status', Payment::STATUS_VERIFIED)
            ->whereHas('invoice.tenancy', fn ($query) => $query->whereHas('tenant', fn ($inner) => $inner->where('user_id', $tenantUser->id)))
            ->firstOrFail();

        $response = $this->actingAs($tenantUser)->get(route('portal.payments.receipt', $ownPayment));
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());

        // Pembayaran milik penghuni lain (tenancy berbeda) tidak dapat diakses.
        $otherPayment = Payment::query()
            ->where('status', Payment::STATUS_VERIFIED)
            ->whereNotNull('invoice_id')
            ->whereHas('invoice.tenancy', fn ($query) => $query->where('tenant_id', '!=', $ownPayment->invoice->tenancy->tenant_id))
            ->firstOrFail();

        $this->actingAs($tenantUser)
            ->get(route('portal.payments.receipt', $otherPayment))
            ->assertNotFound();

        // Pembayaran DP booking (tanpa invoice) bukan milik portal penghuni.
        $bookingPayment = Payment::query()->whereNotNull('booking_id')->firstOrFail();
        $this->actingAs($tenantUser)
            ->get(route('portal.payments.receipt', $bookingPayment))
            ->assertNotFound();
    }

    public function test_terbilang_helper_formats_rupiah_in_indonesian_words(): void
    {
        $this->assertSame('Nol rupiah', terbilang(0));
        $this->assertSame('Seribu rupiah', terbilang(1000));
        $this->assertSame('Satu juta lima ratus ribu rupiah', terbilang(1500000));
        $this->assertSame('Dua juta tiga ratus empat puluh lima ribu enam ratus tujuh puluh delapan rupiah', terbilang(2345678));
    }
}
