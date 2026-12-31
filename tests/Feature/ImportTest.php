<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\InvoiceInstallment;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Services\ReportExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ImportTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  list<list<string>>  $rows
     */
    private function csv(string $filename, array $rows, string $delimiter = ';'): UploadedFile
    {
        $lines = array_map(
            fn (array $row): string => implode($delimiter, array_map(fn ($value): string => '"'.str_replace('"', '""', (string) $value).'"', $row)),
            $rows,
        );

        return UploadedFile::fake()->createWithContent($filename, "\xEF\xBB\xBF".implode("\r\n", $lines)."\r\n");
    }

    /**
     * @param  list<list<string|int|float|null>>  $rows
     */
    private function xlsx(string $filename, array $rows): UploadedFile
    {
        $response = app(ReportExportService::class)->xlsxRows($rows, 'Impor', $filename);

        return UploadedFile::fake()->createWithContent($filename, (string) $response->getContent());
    }

    public function test_owner_can_import_units_from_csv_and_invalid_rows_are_reported(): void
    {
        $owner = User::factory()->manager()->create();
        $property = Property::factory()->create(['name' => 'Kos Melati Jaya']);

        $file = $this->csv('unit.csv', [
            ['properti', 'nama_unit', 'tipe_sewa', 'siklus', 'harga', 'deposit', 'luas_m2', 'kapasitas', 'status', 'deskripsi'],
            ['Kos Melati Jaya', 'Kamar C1', 'per_kamar', 'bulanan', '1.500.000', '500.000', '12', '1', 'active', 'Dekat taman.'],
            ['Kos Melati Jaya', 'Kamar C2', 'unit_utuh', 'tahunan', '15.000.000', '0', '24', '2', 'maintenance', 'Rumah utuh.'],
            ['Properti Tidak Ada', 'Kamar X', 'per_kamar', 'bulanan', '1000000', '0', '10', '1', 'active', ''],
            ['Kos Melati Jaya', 'Kamar C3', 'per_kamar', 'bulanan', '0', '0', '10', '1', 'active', ''],
            ['Kos Melati Jaya', 'Kamar C1', 'per_kamar', 'bulanan', '1500000', '0', '10', '1', 'active', 'Duplikat.'],
        ]);

        $response = $this->actingAs($owner)->post('/manage/impor', ['type' => 'units', 'file' => $file]);

        $response->assertRedirect('/manage/impor')->assertSessionHas('success');

        $result = $response->getSession()->get('import_result');
        $this->assertSame(5, $result['total']);
        $this->assertSame(2, $result['imported']);
        $this->assertSame(3, $result['skipped']);
        $this->assertCount(3, $result['errors']);
        $this->assertSame(4, $result['errors'][0]['row']);

        $unit = Unit::query()->where('name', 'Kamar C1')->firstOrFail();
        $this->assertSame($property->id, $unit->property_id);
        $this->assertSame(1500000.0, (float) $unit->price);
        $this->assertSame(500000.0, (float) $unit->deposit);
        $this->assertSame('per_kamar', $unit->rental_type);
        $this->assertSame('monthly', $unit->billing_cycle);
        $this->assertSame('active', $unit->status);
        $this->assertSame('Dekat taman.', $unit->description);

        $second = Unit::query()->where('name', 'Kamar C2')->firstOrFail();
        $this->assertSame('unit_utuh', $second->rental_type);
        $this->assertSame('yearly', $second->billing_cycle);
        $this->assertSame('maintenance', $second->status);

        $this->assertDatabaseHas('activity_logs', ['action' => 'data.imported', 'user_id' => $owner->id]);
    }

    public function test_owner_can_import_tenants_from_comma_separated_csv(): void
    {
        $owner = User::factory()->manager()->create();
        $property = Property::factory()->create(['name' => 'Kos Melati Jaya']);
        Tenant::factory()->create(['property_id' => $property->id, 'email' => 'sudah@example.com']);

        $file = $this->csv('penghuni.csv', [
            ['properti', 'nama', 'email', 'telepon', 'nik', 'alamat', 'kontak_darurat_nama', 'kontak_darurat_telepon', 'catatan'],
            ['Kos Melati Jaya', 'Rani Kusuma', 'rani@example.com', '081234567890', '3374010101010001', 'Jl. Contoh No. 1', 'Budi Kusuma', '081234567891', 'Butuh parkir motor'],
            ['Kos Melati Jaya', 'Duplikat', 'SUDAH@example.com', '081200000000', '', '', '', '', ''],
            ['Kos Melati Jaya', 'Tanpa Email', '', '081211112222', '', '', '', '', ''],
        ], ',');

        $response = $this->actingAs($owner)->post('/manage/impor', ['type' => 'tenants', 'file' => $file]);

        $response->assertRedirect('/manage/impor')->assertSessionHas('success');
        $result = $response->getSession()->get('import_result');
        $this->assertSame(3, $result['total']);
        $this->assertSame(2, $result['imported']);
        $this->assertSame(1, $result['skipped']);

        $rani = Tenant::query()->where('email', 'rani@example.com')->firstOrFail();
        $this->assertSame($property->id, $rani->property_id);
        $this->assertSame('Rani Kusuma', $rani->name);
        $this->assertSame('3374010101010001', $rani->id_number);
        $this->assertSame('Budi Kusuma', $rani->emergency_name);
        $this->assertSame('Butuh parkir motor', $rani->notes);

        $this->assertDatabaseHas('tenants', ['name' => 'Tanpa Email', 'email' => null]);
    }

    public function test_owner_can_import_tenancies_which_create_tenant_and_first_invoice(): void
    {
        $owner = User::factory()->manager()->create();
        $property = Property::factory()->create(['name' => 'Kos Melati Jaya']);
        Unit::factory()->create(['property_id' => $property->id, 'name' => 'Kamar A3']);

        $file = $this->csv('kontrak.csv', [
            ['properti', 'unit', 'nama_penghuni', 'email_penghuni', 'telepon_penghuni', 'tanggal_mulai', 'tanggal_akhir', 'harga_sewa', 'siklus', 'tanggal_jatuh_tempo', 'deposit', 'status', 'catatan'],
            ['Kos Melati Jaya', 'Kamar A3', 'Rani Kusuma', 'rani.kontrak@example.com', '081234567890', '2026-01-01', '2026-12-31', '1.500.000', 'bulanan', '5', '500.000', 'active', 'Kontrak 12 bulan.'],
            ['Kos Melati Jaya', 'Kamar A3', 'Bentrok', 'bentrok@example.com', '081200000000', '2026-06-01', '2027-05-31', '1500000', 'bulanan', '5', '0', 'active', ''],
            ['Kos Melati Jaya', 'Kamar A3', 'Kontrak Selesai', '', '', '01/01/2025', '31/12/2025', '1500000', 'bulanan', '1', '0', 'ended', 'Sudah selesai.'],
        ]);

        $response = $this->actingAs($owner)->post('/manage/impor', ['type' => 'tenancies', 'file' => $file]);

        $response->assertRedirect('/manage/impor')->assertSessionHas('success');
        $result = $response->getSession()->get('import_result');
        $this->assertSame(3, $result['total']);
        $this->assertSame(2, $result['imported']);
        $this->assertSame(1, $result['skipped']);

        $tenant = Tenant::query()->where('email', 'rani.kontrak@example.com')->firstOrFail();
        $this->assertSame('Rani Kusuma', $tenant->name);
        $this->assertSame('081234567890', $tenant->phone);

        $tenancy = Tenancy::query()->where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertSame('2026-01-01', $tenancy->start_date->toDateString());
        $this->assertSame('2026-12-31', $tenancy->end_date->toDateString());
        $this->assertSame('monthly', $tenancy->billing_cycle);
        $this->assertSame(5, $tenancy->due_day);
        $this->assertSame(1500000.0, (float) $tenancy->rent_amount);
        $this->assertSame(500000.0, (float) $tenancy->deposit_amount);
        $this->assertSame(Tenancy::STATUS_ACTIVE, $tenancy->status);

        $invoice = Invoice::query()->where('tenancy_id', $tenancy->id)->firstOrFail();
        $this->assertSame('2026-01-01', $invoice->period_start->toDateString());
        $this->assertSame('2026-01-01', $invoice->due_date->toDateString());
        $this->assertSame(1500000.0, (float) $invoice->amount);

        $ended = Tenancy::query()->whereHas('tenant', fn ($query) => $query->where('name', 'Kontrak Selesai'))->firstOrFail();
        $this->assertSame(Tenancy::STATUS_ENDED, $ended->status);
        $this->assertNotNull($ended->ended_at);
        $this->assertSame(0, Invoice::query()->where('tenancy_id', $ended->id)->count());
    }

    public function test_owner_can_import_payments_and_balance_history_for_existing_invoices(): void
    {
        $owner = User::factory()->manager()->create();
        $property = Property::factory()->create(['name' => 'Kos Melati Jaya']);
        $unit = Unit::factory()->create(['property_id' => $property->id]);
        $tenant = Tenant::factory()->create(['property_id' => $property->id]);
        $tenancy = Tenancy::factory()->create([
            'property_id' => $property->id,
            'unit_id' => $unit->id,
            'tenant_id' => $tenant->id,
        ]);
        $invoice = Invoice::factory()->create([
            'tenancy_id' => $tenancy->id,
            'property_id' => $property->id,
            'amount' => 2000000,
        ]);
        $planInvoice = Invoice::factory()->create([
            'tenancy_id' => $tenancy->id,
            'property_id' => $property->id,
            'period_start' => today()->addMonthNoOverflow()->startOfMonth()->toDateString(),
            'period_end' => today()->addMonthsNoOverflow(2)->startOfMonth()->subDay()->toDateString(),
            'amount' => 1000000,
        ]);

        foreach ([1 => 333333.33, 2 => 333333.33, 3 => 333333.34] as $number => $amount) {
            InvoiceInstallment::create([
                'invoice_id' => $planInvoice->id,
                'installment_no' => $number,
                'amount' => $amount,
                'due_date' => today()->addMonthsNoOverflow($number + 1)->toDateString(),
            ]);
        }

        $file = $this->csv('pembayaran.csv', [
            ['properti', 'nomor_tagihan', 'tanggal_bayar', 'nominal', 'metode', 'status', 'cicilan_ke', 'referensi', 'catatan'],
            ['Kos Melati Jaya', $invoice->invoice_number, '2026-12-10', '1.500.000', 'transfer', 'verified', '', 'TRF-001', 'Saldo awal migrasi.'],
            ['Kos Melati Jaya', $invoice->invoice_number, '2026-12-11', '100.000', 'tunai', '', '', '', ''],
            ['Kos Melati Jaya', $planInvoice->invoice_number, '2026-12-12 14:30', '333333.34', 'qris', 'verified', '3', '', 'Cicilan ketiga.'],
            ['Kos Melati Jaya', 'INV-TIDAK-ADA', '2026-12-10', '500000', 'transfer', '', '', '', ''],
            ['Kos Melati Jaya', $invoice->invoice_number, '2026-12-10', '900000', 'transfer', '', '', '', 'Melebihi sisa.'],
        ]);

        $response = $this->actingAs($owner)->post('/manage/impor', ['type' => 'payments', 'file' => $file]);

        $response->assertRedirect('/manage/impor')->assertSessionHas('success');
        $result = $response->getSession()->get('import_result');
        $this->assertSame(5, $result['total']);
        $this->assertSame(3, $result['imported']);
        $this->assertSame(2, $result['skipped']);

        $invoice->refresh();
        $this->assertSame(400000.0, $invoice->remainingAmount());
        $this->assertSame(Invoice::STATUS_PARTIAL, $invoice->status);
        $this->assertSame(2, $invoice->payments()->count());

        $first = $invoice->payments()->where('amount', 1500000)->firstOrFail();
        $this->assertSame('transfer', $first->method);
        $this->assertSame('verified', $first->status);
        $this->assertSame($owner->id, $first->verified_by);
        $this->assertSame('2026-12-10', $first->paid_at->toDateString());
        $this->assertStringContainsString('Impor riwayat: Saldo awal migrasi. Ref: TRF-001', (string) $first->notes);

        $second = $invoice->payments()->where('amount', 100000)->firstOrFail();
        $this->assertSame('cash', $second->method);
        $this->assertSame('verified', $second->status);

        $installmentPayment = Payment::query()->where('invoice_id', $planInvoice->id)->firstOrFail();
        $this->assertNotNull($installmentPayment->installment_id);
        $this->assertSame(3, $installmentPayment->installment->installment_no);
        $this->assertSame('qris', $installmentPayment->method);
        $this->assertSame('14:30', $installmentPayment->paid_at->format('H:i'));
        $this->assertSame(0.0, $installmentPayment->installment->fresh()->remainingAmount());
        $this->assertSame(666666.66, round($planInvoice->fresh()->remainingAmount(), 2));
    }

    public function test_owner_can_import_units_from_xlsx_file(): void
    {
        $owner = User::factory()->manager()->create();
        Property::factory()->create(['name' => 'Griya Asri Kontrakan', 'slug' => 'griya-asri-kontrakan']);

        $file = $this->xlsx('unit.xlsx', [
            ['properti', 'nama_unit', 'tipe_sewa', 'siklus', 'harga', 'deposit', 'kapasitas', 'status'],
            ['griya-asri-kontrakan', 'Rumah Type 50', 'unit_utuh', 'tahunan', 45000000, 2000000, 5, 'active'],
            ['Griya Asri Kontrakan', 'Rumah Type 36 C', 'unit_utuh', 'bulanan', 3200000, 1000000, 4, 'active'],
        ]);

        $response = $this->actingAs($owner)->post('/manage/impor', ['type' => 'units', 'file' => $file]);

        $response->assertRedirect('/manage/impor')->assertSessionHas('success');
        $result = $response->getSession()->get('import_result');
        $this->assertSame(2, $result['imported']);
        $this->assertSame(0, $result['skipped']);

        $unit = Unit::query()->where('name', 'Rumah Type 50')->firstOrFail();
        $this->assertSame(45000000.0, (float) $unit->price);
        $this->assertSame('yearly', $unit->billing_cycle);
        $this->assertSame(5, $unit->capacity);
        $this->assertSame('unit_utuh', $unit->rental_type);
    }

    public function test_missing_required_header_or_unsupported_extension_returns_validation_error(): void
    {
        $owner = User::factory()->manager()->create();

        $missingHeader = $this->csv('unit.csv', [
            ['properti', 'harga'],
            ['Kos Melati Jaya', '1500000'],
        ]);

        $this->actingAs($owner)
            ->post('/manage/impor', ['type' => 'units', 'file' => $missingHeader])
            ->assertSessionHasErrors('file');

        $wrongExtension = UploadedFile::fake()->createWithContent('unit.pdf', 'bukan spreadsheet');

        $this->actingAs($owner)
            ->post('/manage/impor', ['type' => 'units', 'file' => $wrongExtension])
            ->assertSessionHasErrors('file');

        $this->actingAs($owner)
            ->post('/manage/impor', ['type' => 'tidak-dikenal', 'file' => $missingHeader])
            ->assertSessionHasErrors('type');
    }

    public function test_templates_can_be_downloaded_in_csv_and_xlsx_formats(): void
    {
        $owner = User::factory()->manager()->create();

        $csv = $this->actingAs($owner)->get('/manage/impor/template/tenants/csv');
        $csv->assertOk();
        $csv->assertDownload('template-impor-tenants.csv');
        $this->assertStringContainsString('properti;nama;email', (string) $csv->streamedContent());

        $xlsx = $this->actingAs($owner)->get('/manage/impor/template/units/xlsx');
        $xlsx->assertOk();
        $xlsx->assertDownload('template-impor-units.xlsx');
        $this->assertStringContainsString('spreadsheetml', (string) $xlsx->headers->get('content-type'));

        $this->actingAs($owner)->get('/manage/impor/template/tidak-ada/csv')->assertNotFound();
        $this->actingAs($owner)->get('/manage/impor/template/units/pdf')->assertNotFound();
    }

    public function test_import_pages_and_endpoints_are_owner_only(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get('/manage/impor')->assertRedirect('/manage');
        $this->actingAs($staff)->get('/manage/impor/template/units/csv')->assertRedirect('/manage');
        $this->actingAs($staff)
            ->post('/manage/impor', ['type' => 'units', 'file' => $this->csv('unit.csv', [['properti', 'nama_unit', 'harga'], ['A', 'B', '1']])])
            ->assertRedirect('/manage');

        $owner = User::factory()->manager()->create();

        $this->actingAs($owner)
            ->get('/manage/impor')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Manage/Import/Index')
                ->has('types', 4)
                ->where('types.0.key', 'units')
                ->where('types.2.key', 'tenancies')
                ->where('types.3.key', 'payments'));
    }
}
