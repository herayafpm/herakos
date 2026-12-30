<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PaymentServiceTest extends TestCase
{
    use RefreshDatabase;

    private PaymentService $payments;

    private User $actor;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->payments = app(PaymentService::class);
        $this->actor = User::factory()->manager()->create();
    }

    public function test_submit_invoice_payment_creates_pending_payment_for_the_remaining_amount(): void
    {
        $invoice = $this->makeInvoice(1500000);
        Payment::factory()->create([
            'invoice_id' => $invoice->id,
            'property_id' => $invoice->property_id,
            'amount' => 500000,
            'status' => Payment::STATUS_VERIFIED,
        ]);
        $invoice->recalculateStatus();
        $this->assertSame(Invoice::STATUS_PARTIAL, $invoice->fresh()->status);

        $proof = UploadedFile::fake()->create('bukti-qris.pdf', 200, 'application/pdf');
        $payment = $this->payments->submitInvoicePayment($invoice->fresh(), Payment::METHOD_QRIS, $proof, 'QRIS dinamis', $this->actor);

        $payment->refresh();

        $this->assertSame(Payment::STATUS_PENDING, $payment->status);
        $this->assertSame($invoice->id, $payment->invoice_id);
        $this->assertNull($payment->booking_id);
        $this->assertSame($invoice->property_id, $payment->property_id);
        $this->assertSame(1000000.0, (float) $payment->amount);
        $this->assertSame(Payment::METHOD_QRIS, $payment->method);
        $this->assertSame($this->actor->id, $payment->recorded_by);
        $this->assertSame('QRIS dinamis', $payment->notes);
        $this->assertNotNull($payment->proof_path);
        Storage::disk('local')->assertExists($payment->proof_path);

        $invoice->refresh();
        $this->assertSame(Invoice::STATUS_PARTIAL, $invoice->status);
        $this->assertTrue($invoice->hasPendingPayment());
        $this->assertSame(1000000.0, $invoice->remainingAmount());
        $this->assertDatabaseHas('activity_logs', ['action' => 'payment.submitted', 'subject_id' => $payment->id]);

        $this->assertValidationFails(
            fn () => $this->payments->submitInvoicePayment($invoice->fresh(), Payment::METHOD_TRANSFER, UploadedFile::fake()->create('kedua.pdf', 50, 'application/pdf')),
            'payment',
        );
        $this->assertDatabaseCount('payments', 2);
    }

    public function test_verifying_pending_payment_updates_invoice_status_until_paid(): void
    {
        $invoice = $this->makeInvoice(1000000);

        $first = $this->payments->recordManualInvoicePayment($invoice, [
            'amount' => 400000,
            'method' => Payment::METHOD_TRANSFER,
            'paid_at' => '2027-03-05 10:00:00',
            'notes' => 'Cicilan pertama',
        ], $this->actor);

        $this->assertSame(Payment::STATUS_VERIFIED, $first->status);
        $this->assertSame(Invoice::STATUS_PARTIAL, $invoice->fresh()->status);
        $this->assertSame(400000.0, $invoice->fresh()->paidAmount());

        $submitted = $this->payments->submitInvoicePayment(
            $invoice->fresh(),
            Payment::METHOD_QRIS,
            UploadedFile::fake()->create('pelunasan.png', 60, 'image/png'),
            'Pelunasan via QRIS',
            $this->actor,
        );

        $this->assertSame(600000.0, (float) $submitted->amount);

        $this->payments->verify($submitted, $this->actor);

        $submitted->refresh();
        $invoice->refresh();

        $this->assertSame(Payment::STATUS_VERIFIED, $submitted->status);
        $this->assertSame($this->actor->id, $submitted->verified_by);
        $this->assertNotNull($submitted->verified_at);
        $this->assertSame(Invoice::STATUS_PAID, $invoice->status);
        $this->assertSame(1000000.0, $invoice->paidAmount());
        $this->assertSame(0.0, $invoice->remainingAmount());
        $this->assertFalse($invoice->hasPendingPayment());
        $this->assertFalse($invoice->isOverdue());
        $this->assertDatabaseHas('activity_logs', ['action' => 'payment.verified', 'subject_id' => $submitted->id]);

        $this->assertValidationFails(
            fn () => $this->payments->verify($submitted, $this->actor),
            'payment',
        );
        $this->assertValidationFails(
            fn () => $this->payments->submitInvoicePayment($invoice->fresh(), Payment::METHOD_TRANSFER, UploadedFile::fake()->create('lagi.pdf', 50, 'application/pdf')),
            'payment',
        );
    }

    public function test_rejecting_payment_requires_reason_and_leaves_invoice_payable(): void
    {
        $invoice = $this->makeInvoice(1500000);
        $payment = $this->payments->submitInvoicePayment(
            $invoice,
            Payment::METHOD_TRANSFER,
            UploadedFile::fake()->create('bukti.pdf', 50, 'application/pdf'),
        );

        $this->assertValidationFails(
            fn () => $this->payments->reject($payment, $this->actor, '   '),
            'rejection_reason',
        );

        $this->payments->reject($payment, $this->actor, 'Dana masuk Rp 1.400.000, tidak sesuai nominal.');

        $payment->refresh();
        $invoice->refresh();

        $this->assertSame(Payment::STATUS_REJECTED, $payment->status);
        $this->assertSame('Dana masuk Rp 1.400.000, tidak sesuai nominal.', $payment->rejection_reason);
        $this->assertSame($this->actor->id, $payment->verified_by);
        $this->assertNotNull($payment->verified_at);
        $this->assertSame(Invoice::STATUS_UNPAID, $invoice->status);
        $this->assertFalse($invoice->hasPendingPayment());
        $this->assertSame(1500000.0, $invoice->remainingAmount());
        $this->assertDatabaseHas('activity_logs', ['action' => 'payment.rejected', 'subject_id' => $payment->id]);

        $this->assertValidationFails(
            fn () => $this->payments->verify($payment, $this->actor),
            'payment',
        );

        $replacement = $this->payments->submitInvoicePayment(
            $invoice,
            Payment::METHOD_TRANSFER,
            UploadedFile::fake()->create('bukti-baru.pdf', 50, 'application/pdf'),
        );

        $this->assertSame(Payment::STATUS_PENDING, $replacement->status);
        $this->assertSame(1500000.0, (float) $replacement->amount);
    }

    public function test_submit_invoice_payment_rejects_cancelled_invoices(): void
    {
        $invoice = $this->makeInvoice(1500000, Invoice::STATUS_CANCELLED);

        $this->assertValidationFails(
            fn () => $this->payments->submitInvoicePayment($invoice, Payment::METHOD_TRANSFER, UploadedFile::fake()->create('bukti.pdf', 50, 'application/pdf')),
            'payment',
        );

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_record_manual_payment_validates_amount_and_marks_invoice_paid_when_settled(): void
    {
        $invoice = $this->makeInvoice(1500000);

        $this->assertValidationFails(
            fn () => $this->payments->recordManualInvoicePayment($invoice, ['amount' => 0, 'method' => Payment::METHOD_CASH], $this->actor),
            'amount',
        );
        $this->assertValidationFails(
            fn () => $this->payments->recordManualInvoicePayment($invoice, ['amount' => 1600000, 'method' => Payment::METHOD_CASH], $this->actor),
            'amount',
        );

        $first = $this->payments->recordManualInvoicePayment($invoice, [
            'amount' => 500000,
            'method' => Payment::METHOD_CASH,
            'paid_at' => '2027-03-02 09:30:00',
            'notes' => 'Bayar tunai sebagian',
        ], $this->actor);

        $this->assertSame(Payment::STATUS_VERIFIED, $first->status);
        $this->assertSame($this->actor->id, $first->verified_by);
        $this->assertSame($this->actor->id, $first->recorded_by);
        $this->assertSame('2027-03-02 09:30:00', $first->paid_at->format('Y-m-d H:i:s'));
        $this->assertSame(Invoice::STATUS_PARTIAL, $invoice->fresh()->status);
        $this->assertSame(500000.0, $invoice->fresh()->paidAmount());
        $this->assertSame(1000000.0, $invoice->fresh()->remainingAmount());

        $this->assertValidationFails(
            fn () => $this->payments->recordManualInvoicePayment($invoice->fresh(), ['amount' => 1000001, 'method' => Payment::METHOD_TRANSFER], $this->actor),
            'amount',
        );

        $second = $this->payments->recordManualInvoicePayment($invoice->fresh(), [
            'amount' => 1000000,
            'method' => Payment::METHOD_TRANSFER,
            'paid_at' => '2027-03-04 14:00:00',
        ], $this->actor);

        $this->assertSame(1000000.0, (float) $second->amount);
        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);
        $this->assertSame(1500000.0, $invoice->fresh()->paidAmount());
        $this->assertSame(0.0, $invoice->fresh()->remainingAmount());
        $this->assertDatabaseHas('activity_logs', ['action' => 'payment.recorded', 'subject_id' => $first->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'payment.recorded', 'subject_id' => $second->id]);

        $this->assertValidationFails(
            fn () => $this->payments->recordManualInvoicePayment($invoice->fresh(), ['amount' => 1, 'method' => Payment::METHOD_CASH], $this->actor),
            'amount',
        );

        $cancelled = $this->makeInvoice(1500000, Invoice::STATUS_CANCELLED);

        $this->assertValidationFails(
            fn () => $this->payments->recordManualInvoicePayment($cancelled, ['amount' => 100000, 'method' => Payment::METHOD_CASH], $this->actor),
            'amount',
        );
    }

    private function makeInvoice(float $amount, string $status = Invoice::STATUS_UNPAID): Invoice
    {
        $property = Property::factory()->create();
        $unit = Unit::factory()->create(['property_id' => $property->id]);
        $tenant = Tenant::factory()->create(['property_id' => $property->id]);
        $tenancy = Tenancy::factory()->create([
            'property_id' => $property->id,
            'unit_id' => $unit->id,
            'tenant_id' => $tenant->id,
        ]);

        return Invoice::factory()->create([
            'property_id' => $property->id,
            'tenancy_id' => $tenancy->id,
            'amount' => $amount,
            'status' => $status,
        ]);
    }

    private function assertValidationFails(callable $callback, string $field): void
    {
        try {
            $callback();
            $this->fail("Expected ValidationException for field [{$field}] was not thrown.");
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($field, $exception->errors(), $exception->getMessage());
        }
    }
}
