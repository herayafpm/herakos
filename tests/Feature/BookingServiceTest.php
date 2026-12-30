<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Services\BookingService;
use App\Services\PaymentService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BookingServiceTest extends TestCase
{
    use RefreshDatabase;

    private BookingService $bookings;

    private PaymentService $payments;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bookings = app(BookingService::class);
        $this->payments = app(PaymentService::class);
    }

    public function test_create_hold_creates_pending_booking_with_dp_and_hold_expiry(): void
    {
        $this->freezeTime();

        $unit = $this->makeUnit([], ['price' => 1500000, 'deposit' => 500000]);
        $start = today()->addDays(3);

        $booking = $this->bookings->createHold($unit, $this->guestData(['start_date' => $start->toDateString(), 'duration_count' => 2]));

        $this->assertSame(Booking::STATUS_PENDING_PAYMENT, $booking->status);
        $this->assertSame($unit->property_id, $booking->property_id);
        $this->assertSame($unit->id, $booking->unit_id);
        $this->assertStringStartsWith('BK-', $booking->booking_code);
        $this->assertSame(64, strlen($booking->guest_token));
        $this->assertSame($start->toDateString(), $booking->start_date->toDateString());
        $this->assertSame($start->copy()->addMonthsNoOverflow(2)->subDay()->toDateString(), $booking->end_date->toDateString());
        $this->assertSame(2, $booking->duration_count);
        $this->assertSame('monthly', $booking->billing_cycle);
        $this->assertSame(1500000.0, (float) $booking->rent_amount);
        $this->assertSame(3000000.0, (float) $booking->total_rent);
        $this->assertSame(300000.0, (float) $booking->dp_amount);
        $this->assertTrue($booking->expires_at->between(now()->addMinutes(59), now()->addMinutes(61)));

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => Booking::STATUS_PENDING_PAYMENT,
            'guest_email' => 'tamu@example.com',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'booking.created',
            'subject_id' => $booking->id,
            'property_id' => $unit->property_id,
        ]);
    }

    public function test_create_hold_uses_fixed_dp_and_clamps_it_to_first_period_rent(): void
    {
        $unit = $this->makeUnit(
            ['dp_type' => 'fixed', 'dp_value' => 1000000],
            ['price' => 750000],
        );

        $booking = $this->bookings->createHold($unit, $this->guestData(['start_date' => today()->addDay()->toDateString()]));

        $this->assertSame(750000.0, (float) $booking->dp_amount);

        $otherUnit = $this->makeUnit(
            ['dp_type' => 'fixed', 'dp_value' => 250000],
            ['price' => 2000000],
        );

        $otherBooking = $this->bookings->createHold($otherUnit, $this->guestData(['start_date' => today()->addDay()->toDateString()]));

        $this->assertSame(250000.0, (float) $otherBooking->dp_amount);
    }

    public function test_create_hold_rejects_past_dates_inactive_units_and_disabled_booking(): void
    {
        $unit = $this->makeUnit();

        $this->assertValidationFails(
            fn () => $this->bookings->createHold($unit, $this->guestData(['start_date' => today()->subDay()->toDateString()])),
            'start_date',
        );

        $maintenanceUnit = $this->makeUnit([], ['status' => Unit::STATUS_MAINTENANCE]);

        $this->assertValidationFails(
            fn () => $this->bookings->createHold($maintenanceUnit, $this->guestData()),
            'unit_id',
        );

        $disabledProperty = Property::factory()->withoutBooking()->create();
        $disabledUnit = Unit::factory()->create(['property_id' => $disabledProperty->id]);

        $this->assertValidationFails(
            fn () => $this->bookings->createHold($disabledUnit, $this->guestData()),
            'unit_id',
        );

        $unpublishedUnit = $this->makeUnit(['is_published' => false]);

        $this->assertValidationFails(
            fn () => $this->bookings->createHold($unpublishedUnit, $this->guestData()),
            'unit_id',
        );

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_overlapping_holds_are_rejected_while_adjacent_ranges_are_allowed(): void
    {
        $unit = $this->makeUnit();
        $start = today()->addDays(5);

        $first = $this->bookings->createHold($unit, $this->guestData(['start_date' => $start->toDateString()]));
        $dayAfterEnd = $first->end_date->copy()->addDay();

        $this->assertValidationFails(
            fn () => $this->bookings->createHold($unit, $this->guestData(['start_date' => $start->copy()->addDays(10)->toDateString()])),
            'start_date',
        );

        $this->assertValidationFails(
            fn () => $this->bookings->createHold($unit, $this->guestData([
                'start_date' => $first->end_date->toDateString(),
                'duration_count' => 1,
            ])),
            'start_date',
        );

        $adjacent = $this->bookings->createHold($unit, $this->guestData([
            'start_date' => $dayAfterEnd->toDateString(),
            'guest_email' => 'kedua@example.com',
        ]));

        $this->assertSame(Booking::STATUS_PENDING_PAYMENT, $adjacent->status);
        $this->assertTrue($adjacent->start_date->gt($first->end_date));
        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_expired_pending_hold_releases_the_slot_and_can_be_expired_by_command(): void
    {
        $unit = $this->makeUnit();
        $start = today()->addDays(4);

        $expiredHold = $this->bookings->createHold($unit, $this->guestData([
            'start_date' => $start->toDateString(),
            'guest_email' => 'lama@example.com',
        ]));

        $expiredHold->update(['expires_at' => now()->subMinute()]);

        $replacement = $this->bookings->createHold($unit, $this->guestData([
            'start_date' => $start->toDateString(),
            'guest_email' => 'baru@example.com',
        ]));

        $this->assertSame($unit->id, $replacement->unit_id);

        $activeHold = $this->bookings->createHold($this->makeUnit(), $this->guestData([
            'start_date' => $start->toDateString(),
            'guest_email' => 'aktif@example.com',
        ]));

        $this->assertSame(1, $this->bookings->expirePending());
        $this->assertSame(Booking::STATUS_EXPIRED, $expiredHold->fresh()->status);
        $this->assertSame(Booking::STATUS_PENDING_PAYMENT, $replacement->fresh()->status);
        $this->assertSame(Booking::STATUS_PENDING_PAYMENT, $activeHold->fresh()->status);
        $this->assertDatabaseHas('activity_logs', ['action' => 'booking.expired', 'subject_id' => $expiredHold->id]);

        $this->assertSame(0, $this->bookings->expirePending());

        $activeHold->update(['expires_at' => now()->subSecond()]);
        $this->assertSame(1, $this->bookings->expirePending());
        $this->assertSame(Booking::STATUS_EXPIRED, $activeHold->fresh()->status);
    }

    public function test_active_tenancy_blocks_booking_in_the_same_period(): void
    {
        $unit = $this->makeUnit();
        Tenancy::factory()->create([
            'property_id' => $unit->property_id,
            'unit_id' => $unit->id,
            'start_date' => today()->subMonthNoOverflow()->toDateString(),
            'end_date' => null,
        ]);

        $this->assertValidationFails(
            fn () => $this->bookings->createHold($unit, $this->guestData(['start_date' => today()->addDays(3)->toDateString()])),
            'start_date',
        );
    }

    public function test_guest_submit_payment_moves_booking_to_waiting_verification(): void
    {
        Storage::fake('local');

        $unit = $this->makeUnit();
        $booking = $this->bookings->createHold($unit, $this->guestData(['start_date' => today()->addDay()->toDateString()]));
        $proof = UploadedFile::fake()->create('bukti-transfer.pdf', 120, 'application/pdf');

        $payment = $this->bookings->guestSubmitPayment($booking, Payment::METHOD_TRANSFER, $proof, 'Transfer BCA a.n. Tamu');

        $payment->refresh();
        $booking->refresh();

        $this->assertSame(Payment::STATUS_PENDING, $payment->status);
        $this->assertSame($booking->id, $payment->booking_id);
        $this->assertNull($payment->invoice_id);
        $this->assertSame($unit->property_id, $payment->property_id);
        $this->assertSame(300000.0, (float) $payment->amount);
        $this->assertSame(Payment::METHOD_TRANSFER, $payment->method);
        $this->assertSame('Transfer BCA a.n. Tamu', $payment->notes);
        $this->assertNotNull($payment->proof_path);
        Storage::disk('local')->assertExists($payment->proof_path);

        $this->assertSame(Booking::STATUS_WAITING_VERIFICATION, $booking->status);
        $this->assertNull($booking->expires_at);

        $this->assertValidationFails(
            fn () => $this->bookings->guestSubmitPayment($booking, Payment::METHOD_QRIS),
            'payment',
        );
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_guest_submit_payment_rejects_an_expired_hold(): void
    {
        $unit = $this->makeUnit();
        $booking = $this->bookings->createHold($unit, $this->guestData(['start_date' => today()->addDay()->toDateString()]));
        $booking->update(['expires_at' => now()->subMinute()]);

        $this->assertValidationFails(
            fn () => $this->bookings->guestSubmitPayment($booking, Payment::METHOD_TRANSFER),
            'payment',
        );

        $this->assertSame(Booking::STATUS_EXPIRED, $booking->fresh()->status);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_verifying_dp_confirms_booking_and_rejecting_releases_the_slot(): void
    {
        Storage::fake('local');

        $verifier = User::factory()->manager()->create();
        $unit = $this->makeUnit();
        $start = today()->addDays(6);

        $booking = $this->bookings->createHold($unit, $this->guestData(['start_date' => $start->toDateString()]));
        $payment = $this->bookings->guestSubmitPayment($booking, Payment::METHOD_TRANSFER, UploadedFile::fake()->create('dp.pdf', 50, 'application/pdf'));

        $this->payments->verify($payment, $verifier);

        $payment->refresh();
        $booking->refresh();

        $this->assertSame(Payment::STATUS_VERIFIED, $payment->status);
        $this->assertSame($verifier->id, $payment->verified_by);
        $this->assertNotNull($payment->verified_at);
        $this->assertSame(Booking::STATUS_CONFIRMED, $booking->status);
        $this->assertSame($verifier->id, $booking->verified_by);
        $this->assertNotNull($booking->verified_at);

        $this->assertValidationFails(
            fn () => $this->payments->verify($payment, $verifier),
            'payment',
        );

        $this->assertValidationFails(
            fn () => $this->bookings->createHold($unit, $this->guestData(['start_date' => $start->toDateString()])),
            'start_date',
        );

        $otherUnit = $this->makeUnit();
        $rejectedBooking = $this->bookings->createHold($otherUnit, $this->guestData(['start_date' => $start->toDateString()]));
        $rejectedPayment = $this->bookings->guestSubmitPayment($rejectedBooking, Payment::METHOD_QRIS);

        $this->assertValidationFails(
            fn () => $this->payments->reject($rejectedPayment, $verifier, '   '),
            'rejection_reason',
        );

        $this->payments->reject($rejectedPayment, $verifier, 'Nominal transfer tidak sesuai.');

        $this->assertSame(Payment::STATUS_REJECTED, $rejectedPayment->fresh()->status);
        $this->assertSame('Nominal transfer tidak sesuai.', $rejectedPayment->fresh()->rejection_reason);
        $this->assertSame($verifier->id, $rejectedPayment->fresh()->verified_by);
        $this->assertSame(Booking::STATUS_REJECTED, $rejectedBooking->fresh()->status);
        $this->assertSame('Nominal transfer tidak sesuai.', $rejectedBooking->fresh()->rejection_reason);

        $replacement = $this->bookings->createHold($otherUnit, $this->guestData([
            'start_date' => $start->toDateString(),
            'guest_email' => 'pengganti@example.com',
        ]));

        $this->assertSame(Booking::STATUS_PENDING_PAYMENT, $replacement->status);
    }

    public function test_convert_confirmed_booking_to_tenancy_allocates_dp_to_first_invoice(): void
    {
        Storage::fake('local');
        $this->freezeTime();

        $owner = User::factory()->manager()->create();
        $unit = $this->makeUnit(['dp_type' => 'percent', 'dp_value' => 20], ['price' => 1500000, 'deposit' => 500000]);
        $start = today();

        $booking = $this->bookings->createHold($unit, $this->guestData([
            'start_date' => $start->toDateString(),
            'duration_count' => 1,
        ]));

        $payment = $this->bookings->guestSubmitPayment($booking, Payment::METHOD_TRANSFER, UploadedFile::fake()->create('dp.pdf', 50, 'application/pdf'));
        $this->payments->verify($payment, $owner);

        $tenancy = $this->bookings->convertToTenancy($booking->fresh(), $owner);
        $tenancy->load(['invoices.payments', 'tenant', 'unit', 'booking']);

        $this->assertSame(Booking::STATUS_CONVERTED, $booking->fresh()->status);
        $this->assertSame(Tenancy::STATUS_ACTIVE, $tenancy->status);
        $this->assertSame($unit->property_id, $tenancy->property_id);
        $this->assertSame($unit->id, $tenancy->unit_id);
        $this->assertSame($booking->id, $tenancy->booking_id);
        $this->assertSame($start->toDateString(), $tenancy->start_date->toDateString());
        $this->assertSame($booking->end_date->toDateString(), $tenancy->end_date->toDateString());
        $this->assertSame(1500000.0, (float) $tenancy->rent_amount);
        $this->assertSame('monthly', $tenancy->billing_cycle);
        $this->assertSame(min(28, $start->day), $tenancy->due_day);

        $this->assertSame('Tamu Booking', $tenancy->tenant->name);
        $this->assertSame('tamu@example.com', $tenancy->tenant->email);
        $this->assertSame('081234567890', $tenancy->tenant->phone);
        $this->assertSame($unit->property_id, $tenancy->tenant->property_id);
        $this->assertSame(1, Tenant::query()->count());

        $this->assertCount(1, $tenancy->invoices);
        $invoice = $tenancy->invoices->first();

        $this->assertSame($unit->property_id, $invoice->property_id);
        $this->assertSame($start->toDateString(), $invoice->period_start->toDateString());
        $this->assertSame($start->copy()->addMonthNoOverflow()->subDay()->toDateString(), $invoice->period_end->toDateString());
        $this->assertSame($start->toDateString(), $invoice->due_date->toDateString());
        $this->assertSame(1500000.0, (float) $invoice->amount);
        $this->assertSame('partial', $invoice->status);
        $this->assertSame(300000.0, $invoice->paidAmount());
        $this->assertSame(1200000.0, $invoice->remainingAmount());

        $payment->refresh();
        $this->assertSame($invoice->id, $payment->invoice_id);
        $this->assertSame($booking->id, $payment->booking_id);
        $this->assertSame(Payment::STATUS_VERIFIED, $payment->status);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'booking.converted',
            'subject_id' => $tenancy->id,
        ]);

        $this->assertValidationFails(
            fn () => $this->bookings->convertToTenancy($booking->fresh(), $owner),
            'booking',
        );
    }

    public function test_convert_marks_first_invoice_paid_when_dp_covers_full_first_period(): void
    {
        Storage::fake('local');

        $owner = User::factory()->manager()->create();
        $unit = $this->makeUnit(['dp_type' => 'fixed', 'dp_value' => 1500000], ['price' => 1500000]);

        $booking = $this->bookings->createHold($unit, $this->guestData(['start_date' => today()->toDateString()]));
        $payment = $this->bookings->guestSubmitPayment($booking, Payment::METHOD_QRIS);
        $this->payments->verify($payment, $owner);

        $tenancy = $this->bookings->convertToTenancy($booking->fresh(), $owner);
        $invoice = $tenancy->invoices()->firstOrFail();

        $this->assertSame(1500000.0, (float) $booking->fresh()->dp_amount);
        $this->assertSame('paid', $invoice->status);
        $this->assertSame(0.0, $invoice->remainingAmount());
        $this->assertSame($invoice->id, $payment->fresh()->invoice_id);
    }

    public function test_convert_rejects_booking_whose_start_date_has_not_arrived(): void
    {
        $owner = User::factory()->manager()->create();
        $unit = $this->makeUnit();
        $booking = Booking::factory()->confirmed()->create([
            'property_id' => $unit->property_id,
            'unit_id' => $unit->id,
            'start_date' => today()->addDays(3)->toDateString(),
            'duration_count' => 1,
            'billing_cycle' => 'monthly',
        ]);

        $this->assertValidationFails(
            fn () => $this->bookings->convertToTenancy($booking, $owner),
            'booking',
        );

        $this->assertSame(Booking::STATUS_CONFIRMED, $booking->fresh()->status);
        $this->assertDatabaseCount('tenancies', 0);
    }

    public function test_cancel_by_guest_and_staff_release_the_slot_and_reject_pending_payments(): void
    {
        Storage::fake('local');

        $actor = User::factory()->manager()->create();
        $unit = $this->makeUnit();
        $start = today()->addDays(8);

        $guestBooking = $this->bookings->createHold($unit, $this->guestData(['start_date' => $start->toDateString()]));
        $this->bookings->cancelByGuest($guestBooking);

        $this->assertSame(Booking::STATUS_CANCELLED, $guestBooking->fresh()->status);

        $secondBooking = $this->bookings->createHold($unit, $this->guestData([
            'start_date' => $start->toDateString(),
            'guest_email' => 'kedua@example.com',
        ]));
        $pendingPayment = $this->bookings->guestSubmitPayment($secondBooking, Payment::METHOD_TRANSFER, UploadedFile::fake()->create('dp.pdf', 50, 'application/pdf'));

        $this->assertValidationFails(
            fn () => $this->bookings->cancelByGuest($secondBooking),
            'booking',
        );

        $this->bookings->cancelByStaff($secondBooking->fresh(), $actor, 'Jadwal bentrok dengan renovasi.');

        $secondBooking->refresh();
        $this->assertSame(Booking::STATUS_CANCELLED, $secondBooking->status);
        $this->assertSame('Jadwal bentrok dengan renovasi.', $secondBooking->rejection_reason);
        $this->assertSame(Payment::STATUS_REJECTED, $pendingPayment->fresh()->status);
        $this->assertSame($actor->id, $pendingPayment->fresh()->verified_by);

        $thirdBooking = $this->bookings->createHold($unit, $this->guestData([
            'start_date' => $start->toDateString(),
            'guest_email' => 'ketiga@example.com',
        ]));
        $this->assertSame(Booking::STATUS_PENDING_PAYMENT, $thirdBooking->status);

        $this->assertValidationFails(
            fn () => $this->bookings->cancelByStaff($guestBooking->fresh(), $actor),
            'booking',
        );
    }

    public function test_calculate_end_date_handles_monthly_yearly_and_leap_year_ranges(): void
    {
        $this->assertSame(
            '2027-02-14',
            $this->bookings->calculateEndDate(Carbon::parse('2027-01-15'), 'monthly', 1)->toDateString(),
        );
        $this->assertSame(
            '2027-04-14',
            $this->bookings->calculateEndDate(Carbon::parse('2027-01-15'), 'monthly', 3)->toDateString(),
        );
        $this->assertSame(
            '2027-02-27',
            $this->bookings->calculateEndDate(Carbon::parse('2027-01-31'), 'monthly', 1)->toDateString(),
        );
        $this->assertSame(
            '2028-01-14',
            $this->bookings->calculateEndDate(Carbon::parse('2027-01-15'), 'yearly', 1)->toDateString(),
        );
        $this->assertSame(
            '2029-02-27',
            $this->bookings->calculateEndDate(Carbon::parse('2028-02-29'), 'yearly', 1)->toDateString(),
        );
    }

    /**
     * @param  array<string, mixed>  $property
     * @param  array<string, mixed>  $unit
     */
    private function makeUnit(array $property = [], array $unit = []): Unit
    {
        $propertyModel = Property::factory()->create($property);

        return Unit::factory()->create([
            'property_id' => $propertyModel->id,
            ...$unit,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function guestData(array $overrides = []): array
    {
        return [
            'start_date' => today()->addDay()->toDateString(),
            'duration_count' => 1,
            'guest_name' => 'Tamu Booking',
            'guest_email' => 'tamu@example.com',
            'guest_phone' => '081234567890',
            'notes' => 'Mohon diproses.',
            ...$overrides,
        ];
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
