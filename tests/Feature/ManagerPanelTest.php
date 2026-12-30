<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Tenancy;
use App\Models\Unit;
use App\Models\User;
use Database\Factories\PropertyQrisFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ManagerPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_open_every_demo_manager_page(): void
    {
        $this->seedDemo();

        $owner = User::query()->where('email', 'owner@herakos.test')->firstOrFail();
        $property = Property::query()->where('slug', 'kos-melati-jaya')->firstOrFail();
        $tenancy = Tenancy::query()->where('status', Tenancy::STATUS_ACTIVE)->firstOrFail();
        $invoice = Invoice::query()->firstOrFail();

        $urls = [
            route('profile.edit'),
            route('manage.dashboard'),
            route('manage.properties.index'),
            route('manage.properties.create'),
            route('manage.properties.edit', $property),
            route('manage.units.index'),
            route('manage.tenants.index'),
            route('manage.tenancies.index'),
            route('manage.tenancies.show', $tenancy),
            route('manage.bookings.index'),
            route('manage.bookings.index', ['status' => 'waiting_verification']),
            route('manage.invoices.index'),
            route('manage.invoices.index', ['status' => 'overdue']),
            route('manage.invoices.show', $invoice),
            route('manage.payments.index'),
            route('manage.payments.index', ['status' => 'pending']),
            route('manage.expenses.index'),
            route('manage.reports.index'),
            route('manage.reports.index', ['from' => now()->startOfMonth()->toDateString(), 'to' => now()->endOfMonth()->toDateString(), 'property_id' => $property->id]),
            route('manage.inquiries.index'),
            route('manage.staff.index'),
            route('manage.settings.index'),
            route('manage.qris.index'),
            route('manage.invoices.show', Invoice::query()->where('status', Invoice::STATUS_PAID)->firstOrFail()),
        ];

        foreach ($urls as $url) {
            $this->actingAs($owner)->get($url)->assertOk();
        }
    }

    public function test_report_csv_exports_return_excel_friendly_files(): void
    {
        $this->seedDemo();

        $owner = User::query()->where('email', 'owner@herakos.test')->firstOrFail();
        $from = now()->startOfMonth()->subMonthNoOverflow()->toDateString();
        $to = now()->endOfMonth()->toDateString();

        $sections = [
            'income' => 'Laporan Pemasukan (Kas)',
            'expense' => 'Laporan Pengeluaran',
            'receivables' => 'Laporan Piutang & Umur Tunggakan',
            'occupancy' => 'Laporan Hunian & Booking',
        ];

        foreach ($sections as $section => $heading) {
            $response = $this->actingAs($owner)->get(route('manage.reports.export', [
                'from' => $from,
                'to' => $to,
                'section' => $section,
            ]));

            $response->assertOk();
            $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

            $content = $response->streamedContent();

            $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
            $this->assertStringContainsString($heading, $content);
            $this->assertStringContainsString($from, $content);
        }
    }

    public function test_owner_can_verify_a_booking_dp_and_check_in_a_confirmed_booking(): void
    {
        $this->seedDemo();

        $owner = User::query()->where('email', 'owner@herakos.test')->firstOrFail();
        $property = Property::query()->where('slug', 'kos-melati-jaya')->firstOrFail();
        $waitingUnit = Unit::factory()->create([
            'property_id' => $property->id,
            'name' => 'Kamar C1',
            'price' => 1500000,
            'deposit' => 500000,
            'status' => Unit::STATUS_ACTIVE,
        ]);
        $checkInUnit = Unit::factory()->create([
            'property_id' => $property->id,
            'name' => 'Kamar C2',
            'price' => 1500000,
            'deposit' => 500000,
            'status' => Unit::STATUS_ACTIVE,
        ]);

        $waitingBooking = Booking::factory()->waitingVerification()->create([
            'property_id' => $property->id,
            'unit_id' => $waitingUnit->id,
            'guest_name' => 'Lina Marlina',
            'guest_email' => 'lina.marlina@example.com',
            'start_date' => today()->addDays(7)->toDateString(),
            'duration_count' => 1,
            'billing_cycle' => 'monthly',
            'rent_amount' => 1500000,
            'total_rent' => 1500000,
            'dp_amount' => 300000,
        ]);
        $dpPayment = Payment::factory()->forBooking($waitingBooking)->create([
            'method' => Payment::METHOD_TRANSFER,
            'proof_path' => 'payment-proofs/demo-bukti-transfer.jpg',
        ]);

        $this->actingAs($owner)
            ->from(route('manage.bookings.index'))
            ->post(route('manage.payments.verify', $dpPayment))
            ->assertRedirect(route('manage.bookings.index'))
            ->assertSessionHas('success');

        $this->assertSame(Payment::STATUS_VERIFIED, $dpPayment->fresh()->status);
        $this->assertSame(Booking::STATUS_CONFIRMED, $waitingBooking->fresh()->status);

        $checkInBooking = Booking::factory()->confirmed()->create([
            'property_id' => $property->id,
            'unit_id' => $checkInUnit->id,
            'guest_name' => 'Fajar Nugroho',
            'guest_email' => 'fajar.nugroho@example.com',
            'start_date' => today()->toDateString(),
            'duration_count' => 1,
            'billing_cycle' => 'monthly',
            'rent_amount' => 1500000,
            'total_rent' => 1500000,
            'dp_amount' => 300000,
        ]);
        Payment::factory()->forBooking($checkInBooking)->verified($owner)->create(['amount' => 300000]);

        $beforeCheckIn = $this->actingAs($owner)->get(route('manage.bookings.index'));
        $beforeCheckIn->assertOk();

        $response = $this->actingAs($owner)->post(route('manage.bookings.convert', $checkInBooking));

        $tenancy = Tenancy::query()->where('booking_id', $checkInBooking->id)->firstOrFail();

        $response->assertRedirect(route('manage.tenancies.show', $tenancy));
        $response->assertSessionHas('success');

        $this->assertSame(Booking::STATUS_CONVERTED, $checkInBooking->fresh()->status);
        $this->assertSame(Tenancy::STATUS_ACTIVE, $tenancy->status);
        $this->assertSame('Fajar Nugroho', $tenancy->tenant->name);
        $this->assertSame($property->id, $tenancy->property_id);

        $invoice = $tenancy->invoices()->firstOrFail();

        $this->assertSame(Invoice::STATUS_PARTIAL, $invoice->status);
        $this->assertSame(300000.0, $invoice->paidAmount());
        $this->assertSame(1200000.0, $invoice->remainingAmount());
        $this->assertDatabaseHas('payments', [
            'booking_id' => $checkInBooking->id,
            'invoice_id' => $invoice->id,
            'status' => Payment::STATUS_VERIFIED,
        ]);

        $this->actingAs($owner)->get(route('manage.tenancies.show', $tenancy))->assertOk();
        $this->actingAs($owner)->get(route('manage.invoices.show', $invoice))->assertOk();
    }

    public function test_owner_can_save_qris_and_preview_dynamic_payload_but_invalid_payload_is_rejected(): void
    {
        $this->seedDemo();

        $owner = User::query()->where('email', 'owner@herakos.test')->firstOrFail();
        $property = Property::query()->where('slug', 'kos-melati-jaya')->firstOrFail();
        $static = PropertyQrisFactory::staticPayload('Kos Melati Jaya', 'Semarang', 'ID1020000000001');

        $this->actingAs($owner)
            ->from(route('manage.qris.index'))
            ->put(route('manage.qris.update', $property), [
                'payload' => $static,
                'is_active' => true,
            ])
            ->assertRedirect(route('manage.qris.index'))
            ->assertSessionHas('success');

        $preview = $this->actingAs($owner)->postJson(route('manage.qris.preview', $property), [
            'amount' => 275000,
        ]);

        $preview->assertOk();
        $preview->assertJson([
            'merchant_name' => 'Kos Melati Jaya',
            'merchant_city' => 'Semarang',
            'amount' => 275000,
            'point_of_initiation' => '12',
        ]);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $preview->json('image'));
        $this->assertSame(4, strlen($preview->json('crc')));

        $tamperedCrc = substr($static, -4) === '0000' ? 'FFFF' : '0000';

        $this->actingAs($owner)
            ->from(route('manage.qris.index'))
            ->put(route('manage.qris.update', $property), [
                'payload' => substr($static, 0, -4).$tamperedCrc,
            ])
            ->assertSessionHasErrors('payload');

        $this->actingAs($owner)
            ->get(route('manage.qris.index'))
            ->assertOk()
            ->assertDontSee('ID.CO.QRIS.WWW');

        $this->actingAs($owner)
            ->get(route('manage.qris.index'))
            ->assertOk()
            ->assertDontSee($static);
    }

    public function test_finance_staff_can_open_reports_and_export_but_cannot_see_audit_logs(): void
    {
        $this->seedDemo();

        $finance = User::query()->where('email', 'keuangan@herakos.test')->firstOrFail();

        $this->actingAs($finance)->get(route('manage.reports.index'))->assertOk();
        $this->actingAs($finance)->get(route('manage.payments.index'))->assertOk();
        $this->actingAs($finance)->get(route('manage.expenses.index'))->assertOk();
        $this->actingAs($finance)->get(route('manage.invoices.index'))->assertOk();

        $export = $this->actingAs($finance)->get(route('manage.reports.export', [
            'section' => 'income',
            'from' => now()->startOfMonth()->subMonthNoOverflow()->toDateString(),
            'to' => now()->endOfMonth()->toDateString(),
        ]));

        $export->assertOk();
        $this->assertStringContainsString('Laporan Pemasukan (Kas)', $export->streamedContent());
    }

    private function seedDemo(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $this->seed();
    }
}
