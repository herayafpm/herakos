<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Property;
use App\Models\PropertyUser;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Services\AccessService;
use App\Services\BookingService;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReportServiceTest extends TestCase
{
    use RefreshDatabase;

    private ReportService $reports;

    protected function setUp(): void
    {
        parent::setUp();

        $this->reports = app(ReportService::class);
    }

    public function test_dp_is_counted_once_even_after_booking_is_converted_and_allocated_to_the_first_invoice(): void
    {
        Storage::fake('local');
        $this->travelTo(Carbon::parse('2027-03-15 10:00:00'));

        $owner = User::factory()->manager()->create(['name' => 'Rina Wijaya']);
        $property = Property::factory()->create(['name' => 'Kos Melati Jaya', 'dp_type' => 'percent', 'dp_value' => 20]);
        $unit = Unit::factory()->create([
            'property_id' => $property->id,
            'name' => 'Kamar A3',
            'price' => 1500000,
            'billing_cycle' => 'monthly',
        ]);

        $booking = Booking::factory()->confirmed()->create([
            'property_id' => $property->id,
            'unit_id' => $unit->id,
            'guest_name' => 'Tamu Konversi',
            'guest_email' => 'tamu.konversi@example.com',
            'guest_phone' => '081200001111',
            'start_date' => '2027-03-01',
            'duration_count' => 1,
            'billing_cycle' => 'monthly',
            'rent_amount' => 1500000,
            'total_rent' => 1500000,
            'dp_amount' => 300000,
        ]);

        $dpPayment = Payment::factory()->forBooking($booking)->verified($owner)->create([
            'amount' => 300000,
            'method' => Payment::METHOD_TRANSFER,
            'paid_at' => Carbon::parse('2027-03-01 10:00:00'),
            'notes' => 'DP booking',
        ]);

        $tenancy = app(BookingService::class)->convertToTenancy($booking->fresh(), $owner);
        $invoice = $tenancy->invoices()->firstOrFail();

        $this->assertSame($invoice->id, $dpPayment->fresh()->invoice_id);
        $this->assertSame(Invoice::STATUS_PARTIAL, $invoice->fresh()->status);

        Payment::factory()->create([
            'property_id' => $property->id,
            'invoice_id' => $invoice->id,
            'amount' => 1200000,
            'method' => Payment::METHOD_QRIS,
            'status' => Payment::STATUS_VERIFIED,
            'paid_at' => Carbon::parse('2027-03-05 09:00:00'),
            'verified_by' => $owner->id,
            'verified_at' => Carbon::parse('2027-03-05 09:30:00'),
        ]);
        $invoice->recalculateStatus();
        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);

        $category = ExpenseCategory::factory()->create(['name' => 'Listrik']);
        Expense::factory()->create([
            'property_id' => $property->id,
            'expense_category_id' => $category->id,
            'date' => '2027-03-06',
            'amount' => 200000,
            'description' => 'Token listrik',
            'recorded_by' => $owner->id,
        ]);

        $report = $this->reports->build($owner, Carbon::parse('2027-03-01'), Carbon::parse('2027-03-31'));
        $finance = $report['finance'];

        $this->assertTrue($report['can_finance']);
        $this->assertTrue($report['is_owner']);
        $this->assertSame('2027-03-01', $report['period']['from']);
        $this->assertSame('2027-03-31', $report['period']['to']);

        $this->assertSame(1500000.0, $finance['summary']['income']);
        $this->assertSame(300000.0, $finance['summary']['dp_received']);
        $this->assertSame(1200000.0, $finance['summary']['rent_income']);
        $this->assertSame(200000.0, $finance['summary']['expense']);
        $this->assertSame(1300000.0, $finance['summary']['net']);
        $this->assertSame(0.0, $finance['summary']['outstanding']);
        $this->assertSame(0.0, $finance['summary']['overdue']);
        $this->assertSame(0, $finance['summary']['pending_verification_count']);
        $this->assertSame(0.0, $finance['summary']['pending_verification_amount']);

        $this->assertSame(300000.0, $finance['dp_received']);
        $this->assertCount(2, $finance['income_records']);

        [$dpRow, $rentRow] = $finance['income_records'];

        $this->assertSame('DP Booking', $dpRow['type']);
        $this->assertSame('Transfer bank', $dpRow['method']);
        $this->assertSame(300000.0, $dpRow['amount']);
        $this->assertSame('Tamu Konversi', $dpRow['tenant']);
        $this->assertSame('Kamar A3', $dpRow['unit']);
        $this->assertSame('Kos Melati Jaya', $dpRow['property']);
        $this->assertSame('Rina Wijaya', $dpRow['verifier']);

        $this->assertSame('Sewa', $rentRow['type']);
        $this->assertSame('QRIS', $rentRow['method']);
        $this->assertSame(1200000.0, $rentRow['amount']);
        $this->assertSame('Tamu Konversi', $rentRow['tenant']);

        $this->assertSame([
            ['method' => 'Transfer bank', 'amount' => 300000.0],
            ['method' => 'QRIS', 'amount' => 1200000.0],
        ], $finance['income_by_method']);

        $this->assertCount(1, $finance['income_by_property']);
        $this->assertSame($property->id, $finance['income_by_property'][0]['property_id']);
        $this->assertSame(1500000.0, $finance['income_by_property'][0]['income']);
        $this->assertSame(200000.0, $finance['income_by_property'][0]['expense']);
        $this->assertSame(1300000.0, $finance['income_by_property'][0]['net']);

        $this->assertCount(1, $finance['monthly_series']);
        $this->assertSame('2027-03', $finance['monthly_series'][0]['month']);
        $this->assertSame(1500000.0, $finance['monthly_series'][0]['income']);
        $this->assertSame(200000.0, $finance['monthly_series'][0]['expense']);
        $this->assertSame(1300000.0, $finance['monthly_series'][0]['net']);

        $this->assertCount(1, $finance['expenses_by_category']);
        $this->assertSame('Listrik', $finance['expenses_by_category'][0]['category']);
        $this->assertSame(200000.0, $finance['expenses_by_category'][0]['amount']);
        $this->assertSame(1, $finance['expenses_by_category'][0]['count']);

        $this->assertSame([], $finance['receivables']);
        $this->assertSame(0.0, array_sum($finance['aging']));
        $this->assertSame([], $finance['pending_payments']);
        $this->assertCount(1, $finance['expense_records']);

        $bookings = $report['bookings'];
        $this->assertSame(1, $bookings['total']);
        $this->assertSame(1, $bookings['converted']);
        $this->assertSame(100.0, $bookings['conversion_rate']);
        $this->assertSame(300000.0, $bookings['dp_received']);
        $this->assertSame(1, collect($bookings['counts'])->firstWhere('status', 'Dikonversi')['count']);

        $occupancy = $report['occupancy'];
        $this->assertCount(1, $occupancy['rows']);
        $this->assertSame($property->id, $occupancy['rows'][0]['property_id']);
        $this->assertSame(1, $occupancy['rows'][0]['total_units']);
        $this->assertSame(1, $occupancy['rows'][0]['active_units']);
        $this->assertSame(1, $occupancy['rows'][0]['occupied']);
        $this->assertSame(0, $occupancy['rows'][0]['available']);
        $this->assertSame(100.0, $occupancy['rows'][0]['occupancy_rate']);
        $this->assertSame(100.0, $occupancy['summary']['occupancy_rate']);

        $this->assertNotEmpty($report['audit_logs']);
        $this->assertContains('booking.converted', array_column($report['audit_logs'], 'action'));
    }

    public function test_receivables_are_grouped_into_aging_buckets_and_fully_paid_or_cancelled_invoices_are_excluded(): void
    {
        $this->travelTo(Carbon::parse('2027-03-15 10:00:00'));

        $owner = User::factory()->manager()->create();
        $property = Property::factory()->create();
        $tenancy = $this->makeTenancy($property, ['start_date' => '2026-10-01']);

        $notDue = $this->makeInvoice($tenancy, 'INV-AGING-001', 1000000, '2027-03-25');
        $overdueOneToThirty = $this->makeInvoice($tenancy, 'INV-AGING-002', 1000000, '2027-02-20');
        $overdueThirtyOneToSixty = $this->makeInvoice($tenancy, 'INV-AGING-003', 1000000, '2027-01-20');
        $overdueOverSixty = $this->makeInvoice($tenancy, 'INV-AGING-004', 1000000, '2026-12-01');
        $paid = $this->makeInvoice($tenancy, 'INV-AGING-005', 1000000, '2026-11-01');
        $cancelled = $this->makeInvoice($tenancy, 'INV-AGING-006', 500000, '2026-10-15', Invoice::STATUS_CANCELLED);

        Payment::factory()->create([
            'property_id' => $property->id,
            'invoice_id' => $overdueOneToThirty->id,
            'amount' => 400000,
            'status' => Payment::STATUS_VERIFIED,
        ]);
        $overdueOneToThirty->recalculateStatus();

        Payment::factory()->create([
            'property_id' => $property->id,
            'invoice_id' => $paid->id,
            'amount' => 1000000,
            'status' => Payment::STATUS_VERIFIED,
        ]);
        $paid->recalculateStatus();

        $report = $this->reports->build($owner, Carbon::parse('2027-03-01'), Carbon::parse('2027-03-31'));
        $finance = $report['finance'];

        $this->assertSame(3600000.0, $finance['summary']['outstanding']);
        $this->assertSame(2600000.0, $finance['summary']['overdue']);

        $this->assertSame([
            'Belum jatuh tempo' => 1000000.0,
            '1–30 hari' => 600000.0,
            '31–60 hari' => 1000000.0,
            '> 60 hari' => 1000000.0,
        ], $finance['aging']);

        $this->assertCount(4, $finance['receivables']);
        $this->assertSame(
            ['INV-AGING-004', 'INV-AGING-003', 'INV-AGING-002', 'INV-AGING-001'],
            array_column($finance['receivables'], 'invoice_number'),
        );

        [$overSixty, $thirtyOneToSixty, $oneToThirty, $notDueRow] = $finance['receivables'];

        $this->assertTrue($overSixty['overdue']);
        $this->assertSame('> 60 hari', $overSixty['bucket']);
        $this->assertSame(1000000.0, $overSixty['remaining']);
        $this->assertSame('Terlambat', $overSixty['status_label']);

        $this->assertSame('31–60 hari', $thirtyOneToSixty['bucket']);

        $this->assertFalse($notDueRow['overdue']);
        $this->assertSame('Berjalan', $notDueRow['bucket']);
        $this->assertSame('Belum bayar', $notDueRow['status_label']);

        $this->assertSame(400000.0, $oneToThirty['paid']);
        $this->assertSame(600000.0, $oneToThirty['remaining']);
        $this->assertSame('Terlambat', $oneToThirty['status_label']);
        $this->assertSame('1–30 hari', $oneToThirty['bucket']);

        $this->assertNotContains($paid->id, array_column($finance['receivables'], 'id'));
        $this->assertNotContains($cancelled->id, array_column($finance['receivables'], 'id'));

        $this->assertNotNull($notDue);
        $this->assertSame(1400000.0, $finance['summary']['income'], 'Dua pembayaran terverifikasi pada Maret dihitung sebagai pemasukan kas.');
    }

    public function test_staff_report_scope_respects_permissions_and_property_assignment(): void
    {
        $this->travelTo(Carbon::parse('2027-03-15 10:00:00'));

        $owner = User::factory()->manager()->create();
        $first = Property::factory()->create(['name' => 'Properti Satu']);
        $second = Property::factory()->create(['name' => 'Properti Dua']);

        $firstTenancy = $this->makeTenancy($first);
        $secondTenancy = $this->makeTenancy($second);

        $firstInvoice = $this->makeInvoice($firstTenancy, 'INV-P1-001', 1000000, '2027-03-20');
        $secondInvoice = $this->makeInvoice($secondTenancy, 'INV-P2-001', 2000000, '2027-03-20');

        Payment::factory()->create([
            'property_id' => $first->id,
            'invoice_id' => $firstInvoice->id,
            'amount' => 1000000,
            'status' => Payment::STATUS_VERIFIED,
            'paid_at' => Carbon::parse('2027-03-10 09:00:00'),
            'verified_by' => $owner->id,
        ]);
        $firstInvoice->recalculateStatus();

        Payment::factory()->create([
            'property_id' => $second->id,
            'invoice_id' => $secondInvoice->id,
            'amount' => 2000000,
            'status' => Payment::STATUS_VERIFIED,
            'paid_at' => Carbon::parse('2027-03-11 09:00:00'),
            'verified_by' => $owner->id,
        ]);
        $secondInvoice->recalculateStatus();

        app(AccessService::class)->logActivity('test.event', 'Catatan uji pada properti satu.', $first, null, [], $owner);

        $operations = User::factory()->staff()->create();
        PropertyUser::factory()->preset('operations')->create([
            'property_id' => $first->id,
            'user_id' => $operations->id,
        ]);

        $operationsReport = $this->reports->build($operations, Carbon::parse('2027-03-01'), Carbon::parse('2027-03-31'));

        $this->assertFalse($operationsReport['can_finance']);
        $this->assertFalse($operationsReport['is_owner']);
        $this->assertNull($operationsReport['finance']);
        $this->assertSame([$first->id], array_column($operationsReport['view_properties'], 'id'));
        $this->assertSame([$first->id], array_column($operationsReport['occupancy']['rows'], 'property_id'));
        $this->assertSame(0.0, $operationsReport['bookings']['dp_received']);
        $this->assertSame([], $operationsReport['audit_logs']);

        $finance = User::factory()->staff()->create();
        PropertyUser::factory()->preset('finance')->create([
            'property_id' => $second->id,
            'user_id' => $finance->id,
        ]);

        $financeReport = $this->reports->build($finance, Carbon::parse('2027-03-01'), Carbon::parse('2027-03-31'));

        $this->assertTrue($financeReport['can_finance']);
        $this->assertFalse($financeReport['is_owner']);
        $this->assertSame(2000000.0, $financeReport['finance']['summary']['income']);
        $this->assertSame([$second->id], array_column($financeReport['view_properties'], 'id'));
        $this->assertSame([$second->id], array_column($financeReport['occupancy']['rows'], 'property_id'));
        $this->assertSame([], $financeReport['audit_logs'], 'Audit log hanya untuk owner.');

        $foreignFilter = $this->reports->build($finance, Carbon::parse('2027-03-01'), Carbon::parse('2027-03-31'), $first->id);

        $this->assertFalse($foreignFilter['can_finance']);
        $this->assertNull($foreignFilter['finance']);
        $this->assertSame([], $foreignFilter['view_properties']);
        $this->assertSame([], $foreignFilter['occupancy']['rows']);
        $this->assertSame(0, $foreignFilter['bookings']['total']);

        $ownerFirst = $this->reports->build($owner, Carbon::parse('2027-03-01'), Carbon::parse('2027-03-31'), $first->id);

        $this->assertTrue($ownerFirst['can_finance']);
        $this->assertTrue($ownerFirst['is_owner']);
        $this->assertSame(1000000.0, $ownerFirst['finance']['summary']['income']);
        $this->assertSame([$first->id], array_column($ownerFirst['view_properties'], 'id'));
        $this->assertContains('test.event', array_column($ownerFirst['audit_logs'], 'action'));

        $ownerSecond = $this->reports->build($owner, Carbon::parse('2027-03-01'), Carbon::parse('2027-03-31'), $second->id);

        $this->assertNotContains('test.event', array_column($ownerSecond['audit_logs'], 'action'));
    }

    public function test_finance_report_excludes_unverified_out_of_period_payments_and_out_of_period_expenses(): void
    {
        $this->travelTo(Carbon::parse('2027-03-15 10:00:00'));

        $owner = User::factory()->manager()->create();
        $property = Property::factory()->create();
        $tenancy = $this->makeTenancy($property);
        $invoice = $this->makeInvoice($tenancy, 'INV-PERIODE-001', 1500000, '2027-03-10');

        Payment::factory()->create([
            'property_id' => $property->id,
            'invoice_id' => $invoice->id,
            'amount' => 500000,
            'method' => Payment::METHOD_TRANSFER,
            'status' => Payment::STATUS_VERIFIED,
            'paid_at' => Carbon::parse('2027-03-10 10:00:00'),
            'verified_by' => $owner->id,
        ]);
        Payment::factory()->create([
            'property_id' => $property->id,
            'invoice_id' => $invoice->id,
            'amount' => 300000,
            'method' => Payment::METHOD_QRIS,
            'status' => Payment::STATUS_PENDING,
            'paid_at' => Carbon::parse('2027-03-11 10:00:00'),
        ]);
        Payment::factory()->create([
            'property_id' => $property->id,
            'invoice_id' => $invoice->id,
            'amount' => 200000,
            'method' => Payment::METHOD_TRANSFER,
            'status' => Payment::STATUS_REJECTED,
            'paid_at' => Carbon::parse('2027-03-12 10:00:00'),
        ]);
        $previousInvoice = $this->makeInvoice($tenancy, 'INV-PERIODE-002', 400000, '2027-02-10');
        Payment::factory()->create([
            'property_id' => $property->id,
            'invoice_id' => $previousInvoice->id,
            'amount' => 400000,
            'method' => Payment::METHOD_TRANSFER,
            'status' => Payment::STATUS_VERIFIED,
            'paid_at' => Carbon::parse('2027-02-28 23:59:59'),
            'verified_by' => $owner->id,
        ]);
        $previousInvoice->recalculateStatus();
        $invoice->recalculateStatus();

        $this->assertSame(Invoice::STATUS_PAID, $previousInvoice->fresh()->status);

        $this->assertSame(Invoice::STATUS_PARTIAL, $invoice->fresh()->status);
        $this->assertSame(500000.0, $invoice->fresh()->paidAmount());

        $category = ExpenseCategory::factory()->create(['name' => 'Kebersihan']);

        Expense::factory()->create([
            'property_id' => $property->id,
            'expense_category_id' => $category->id,
            'date' => '2027-03-05',
            'amount' => 100000,
        ]);
        Expense::factory()->create([
            'property_id' => $property->id,
            'expense_category_id' => $category->id,
            'date' => '2027-02-27',
            'amount' => 50000,
        ]);

        $report = $this->reports->build($owner, Carbon::parse('2027-03-01'), Carbon::parse('2027-03-31'));
        $finance = $report['finance'];

        $this->assertSame(500000.0, $finance['summary']['income']);
        $this->assertSame(100000.0, $finance['summary']['expense']);
        $this->assertSame(400000.0, $finance['summary']['net']);
        $this->assertSame(1, $finance['summary']['pending_verification_count']);
        $this->assertSame(300000.0, $finance['summary']['pending_verification_amount']);
        $this->assertSame(1000000.0, $finance['summary']['outstanding']);
        $this->assertSame(1000000.0, $finance['summary']['overdue']);

        $this->assertCount(1, $finance['income_records']);
        $this->assertSame(500000.0, $finance['income_records'][0]['amount']);
        $this->assertCount(1, $finance['expense_records']);
        $this->assertCount(1, $finance['pending_payments']);
        $this->assertSame('INV-PERIODE-001', $finance['pending_payments'][0]['invoice_number']);
        $this->assertSame(300000.0, $finance['pending_payments'][0]['amount']);
        $this->assertSame('QRIS', $finance['pending_payments'][0]['method']);
        $this->assertSame('Belum jatuh tempo', array_key_first($finance['aging']));
        $this->assertSame(1000000.0, $finance['aging']['1–30 hari']);
    }

    public function test_booking_report_counts_statuses_and_ignores_bookings_created_outside_the_period(): void
    {
        $this->travelTo(Carbon::parse('2027-03-15 10:00:00'));

        $owner = User::factory()->manager()->create();
        $property = Property::factory()->create();
        $unit = Unit::factory()->create(['property_id' => $property->id]);

        $makeBooking = fn (array $attributes): Booking => Booking::factory()->create([
            'property_id' => $property->id,
            'unit_id' => $unit->id,
            'start_date' => '2027-04-01',
            'duration_count' => 1,
            'billing_cycle' => 'monthly',
            ...$attributes,
        ]);

        $converted = $makeBooking([
            'status' => Booking::STATUS_CONVERTED,
            'guest_email' => 'converted@example.com',
            'created_at' => Carbon::parse('2027-03-02 09:00:00'),
        ]);
        $makeBooking([
            'status' => Booking::STATUS_CONFIRMED,
            'guest_email' => 'confirmed@example.com',
            'created_at' => Carbon::parse('2027-03-03 09:00:00'),
        ]);
        $makeBooking([
            'status' => Booking::STATUS_EXPIRED,
            'guest_email' => 'expired@example.com',
            'expires_at' => Carbon::parse('2027-03-04 09:00:00'),
            'created_at' => Carbon::parse('2027-03-04 08:00:00'),
        ]);
        $makeBooking([
            'status' => Booking::STATUS_CANCELLED,
            'guest_email' => 'cancelled@example.com',
            'created_at' => Carbon::parse('2027-03-05 09:00:00'),
        ]);
        $makeBooking([
            'status' => Booking::STATUS_PENDING_PAYMENT,
            'guest_email' => 'pending@example.com',
            'expires_at' => Carbon::parse('2027-03-16 09:00:00'),
            'created_at' => Carbon::parse('2027-03-14 09:00:00'),
        ]);
        $makeBooking([
            'status' => Booking::STATUS_CONFIRMED,
            'guest_email' => 'february@example.com',
            'created_at' => Carbon::parse('2027-02-20 09:00:00'),
        ]);

        Payment::factory()->forBooking($converted)->verified($owner)->create([
            'amount' => 350000,
            'method' => Payment::METHOD_TRANSFER,
            'paid_at' => Carbon::parse('2027-03-12 11:00:00'),
        ]);

        $report = $this->reports->build($owner, Carbon::parse('2027-03-01'), Carbon::parse('2027-03-31'));
        $bookings = $report['bookings'];
        $counts = collect($bookings['counts'])->pluck('count', 'status')->all();

        $this->assertSame(5, $bookings['total']);
        $this->assertSame(1, $counts['Menunggu pembayaran']);
        $this->assertSame(0, $counts['Menunggu verifikasi']);
        $this->assertSame(1, $counts['Terkonfirmasi']);
        $this->assertSame(1, $counts['Dikonversi']);
        $this->assertSame(0, $counts['Ditolak']);
        $this->assertSame(1, $counts['Kedaluwarsa']);
        $this->assertSame(1, $counts['Dibatalkan']);
        $this->assertSame(1, $bookings['converted']);
        $this->assertSame(40.0, $bookings['conversion_rate']);
        $this->assertSame(350000.0, $bookings['dp_received']);
        $this->assertSame(350000.0, $report['finance']['summary']['dp_received']);
        $this->assertSame(0.0, $report['finance']['summary']['rent_income']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeTenancy(Property $property, array $overrides = []): Tenancy
    {
        $unit = Unit::factory()->create(['property_id' => $property->id]);
        $tenant = Tenant::factory()->create(['property_id' => $property->id]);

        return Tenancy::factory()->create([
            'property_id' => $property->id,
            'unit_id' => $unit->id,
            'tenant_id' => $tenant->id,
            'start_date' => today()->subMonthsNoOverflow(2)->toDateString(),
            'end_date' => null,
            'status' => Tenancy::STATUS_ACTIVE,
            'rent_amount' => 1000000,
            ...$overrides,
        ]);
    }

    private function makeInvoice(Tenancy $tenancy, string $number, float $amount, string $dueDate, string $status = Invoice::STATUS_UNPAID): Invoice
    {
        $due = Carbon::parse($dueDate);
        $periodStart = $due->copy()->startOfMonth();

        return Invoice::factory()->create([
            'property_id' => $tenancy->property_id,
            'tenancy_id' => $tenancy->id,
            'invoice_number' => $number,
            'period_start' => $periodStart->toDateString(),
            'period_end' => $periodStart->copy()->addMonthNoOverflow()->toDateString(),
            'amount' => $amount,
            'due_date' => $dueDate,
            'status' => $status,
        ]);
    }
}
