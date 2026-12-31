<?php

namespace Tests\Feature;

use App\Models\BankMutation;
use App\Models\Invoice;
use App\Models\InvoiceInstallment;
use App\Models\Payment;
use App\Models\Property;
use App\Models\PropertyUser;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReconciliationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  list<list<string>>  $rows
     */
    private function csv(array $rows): UploadedFile
    {
        $lines = array_map(
            fn (array $row): string => implode(';', array_map(fn ($value): string => '"'.str_replace('"', '""', (string) $value).'"', $row)),
            $rows,
        );

        return UploadedFile::fake()->createWithContent('mutasi.csv', "\xEF\xBB\xBF".implode("\r\n", $lines)."\r\n");
    }

    /**
     * @return array{owner: User, property: Property, tenantUser: User, invoice: Invoice}
     */
    private function scenario(string $tenantName = 'Budi Santoso', float $amount = 1500000, array $mutationDescription = []): array
    {
        Storage::fake('local');
        Storage::fake('public');

        $owner = User::factory()->manager()->create();
        $tenantUser = User::factory()->tenant()->create(['email' => fake()->unique()->safeEmail()]);
        $property = Property::factory()->create(['name' => 'Kos Melati Jaya']);
        $unit = Unit::factory()->create(['property_id' => $property->id, 'name' => 'Kamar A1']);
        $tenant = Tenant::factory()->create([
            'property_id' => $property->id,
            'user_id' => $tenantUser->id,
            'email' => $tenantUser->email,
            'name' => $tenantName,
        ]);
        $tenancy = Tenancy::factory()->create([
            'property_id' => $property->id,
            'unit_id' => $unit->id,
            'tenant_id' => $tenant->id,
        ]);
        $invoice = Invoice::factory()->create([
            'tenancy_id' => $tenancy->id,
            'property_id' => $property->id,
            'amount' => $amount,
        ]);

        return compact('owner', 'property', 'tenantUser', 'invoice') + ['mutationDescription' => $mutationDescription];
    }

    public function test_import_mutations_creates_verified_payment_when_unique_invoice_matches(): void
    {
        ['owner' => $owner, 'property' => $property, 'tenantUser' => $tenantUser, 'invoice' => $invoice] = $this->scenario();

        $file = $this->csv([
            ['tanggal', 'nominal', 'keterangan', 'referensi', 'bank', 'metode', 'properti'],
            ['2026-12-28', '1.500.000', 'Transfer Budi Santoso sewa Januari', 'TRX-001', 'BCA', '', 'Kos Melati Jaya'],
            ['2026-12-28', '1.500.000', 'Transfer Budi Santoso sewa Januari', 'TRX-001', 'BCA', '', 'Kos Melati Jaya'],
            ['2026-12-29', '-200000', 'Biaya admin', '', 'BCA', '', ''],
            ['tanggal-salah', '500000', 'Tanggal rusak', '', 'BCA', '', ''],
        ]);

        $response = $this->actingAs($owner)->post('/manage/rekonsiliasi/impor', ['file' => $file]);

        $response->assertRedirect('/manage/rekonsiliasi')->assertSessionHas('success');
        $result = $response->getSession()->get('reconciliation_result');
        $this->assertSame(4, $result['total']);
        $this->assertSame(1, $result['imported']);
        $this->assertSame(3, $result['skipped']);
        $this->assertSame(1, $result['matched']);
        $this->assertCount(3, $result['errors']);

        $mutation = BankMutation::query()->firstOrFail();
        $this->assertSame(BankMutation::STATUS_MATCHED, $mutation->status);
        $this->assertSame($property->id, $mutation->property_id);
        $this->assertSame($invoice->id, $mutation->matched_invoice_id);
        $this->assertNotNull($mutation->matched_payment_id);
        $this->assertSame($owner->id, $mutation->matched_by);

        $payment = Payment::query()->firstOrFail();
        $this->assertSame($mutation->matched_payment_id, $payment->id);
        $this->assertSame(Payment::STATUS_VERIFIED, $payment->status);
        $this->assertSame(1500000.0, (float) $payment->amount);
        $this->assertSame(Payment::METHOD_TRANSFER, $payment->method);
        $this->assertStringContainsString('Rekonsiliasi mutasi', (string) $payment->notes);
        $this->assertSame('2026-12-28', $payment->paid_at->toDateString());

        $invoice->refresh();
        $this->assertSame(Invoice::STATUS_PAID, $invoice->status);
        $this->assertSame(0.0, $invoice->remainingAmount());

        $this->assertSame(1, $tenantUser->notifications()->count());
        $this->assertDatabaseHas('activity_logs', ['action' => 'payment.reconciled', 'subject_id' => $payment->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'mutation.matched', 'subject_id' => $mutation->id]);
    }

    public function test_ambiguous_mutation_is_left_unmatched_with_suggestions_and_name_in_description_resolves_it(): void
    {
        ['owner' => $owner, 'property' => $property, 'invoice' => $budiInvoice] = $this->scenario('Budi Santoso', 1000000);

        $otherUnit = Unit::factory()->create(['property_id' => $property->id, 'name' => 'Kamar A2']);
        $otherTenant = Tenant::factory()->create(['property_id' => $property->id, 'name' => 'Ani Lestari', 'email' => 'ani@example.com']);
        $otherTenancy = Tenancy::factory()->create([
            'property_id' => $property->id,
            'unit_id' => $otherUnit->id,
            'tenant_id' => $otherTenant->id,
        ]);
        $aniInvoice = Invoice::factory()->create([
            'tenancy_id' => $otherTenancy->id,
            'property_id' => $property->id,
            'amount' => 1000000,
        ]);

        $file = $this->csv([
            ['tanggal', 'nominal', 'keterangan', 'bank', 'properti'],
            ['2026-12-28', '1000000', 'Transfer masuk', 'BCA', 'Kos Melati Jaya'],
            ['2026-12-29', '1000000', 'Transfer dari Ani Lestari', 'BCA', 'Kos Melati Jaya'],
        ]);

        $this->actingAs($owner)
            ->post('/manage/rekonsiliasi/impor', ['file' => $file])
            ->assertRedirect('/manage/rekonsiliasi')
            ->assertSessionHas('success');

        $mutations = BankMutation::query()->orderBy('id')->get();
        $ambiguous = $mutations[0];
        $resolved = $mutations[1];

        $this->assertSame(BankMutation::STATUS_UNMATCHED, $ambiguous->status);
        $this->assertStringContainsString('2 tagihan', (string) $ambiguous->note);
        $this->assertSame(0, Payment::query()->where('invoice_id', $budiInvoice->id)->count());

        $this->assertSame(BankMutation::STATUS_MATCHED, $resolved->status);
        $this->assertSame($aniInvoice->id, $resolved->matched_invoice_id);
        $this->assertSame(Invoice::STATUS_PAID, $aniInvoice->fresh()->status);
        $this->assertSame(Invoice::STATUS_UNPAID, $budiInvoice->fresh()->status);

        $this->actingAs($owner)
            ->get('/manage/rekonsiliasi')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Manage/Reconciliation/Index')
                ->has('mutations', 2)
                ->where('mutations.1.id', $ambiguous->id)
                ->has('mutations.1.suggestions', 1)
                ->where('summary.unmatched_count', 1)
                ->where('summary.matched_count', 1));
    }

    public function test_existing_pending_payment_is_verified_instead_of_creating_a_new_payment(): void
    {
        ['owner' => $owner, 'invoice' => $invoice] = $this->scenario();

        $pending = Payment::create([
            'property_id' => $invoice->property_id,
            'invoice_id' => $invoice->id,
            'amount' => 1500000,
            'method' => Payment::METHOD_QRIS,
            'status' => Payment::STATUS_PENDING,
            'paid_at' => now()->subHour(),
            'notes' => 'Bukti dari portal',
        ]);

        $file = $this->csv([
            ['tanggal', 'nominal', 'keterangan', 'metode'],
            ['2026-12-28', '1500000', 'Pembayaran QRIS Budi Santoso', 'qris'],
        ]);

        $this->actingAs($owner)->post('/manage/rekonsiliasi/impor', ['file' => $file])->assertSessionHas('success');

        $this->assertDatabaseCount('payments', 1);
        $this->assertSame(Payment::STATUS_VERIFIED, $pending->fresh()->status);
        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);

        $mutation = BankMutation::query()->firstOrFail();
        $this->assertSame(BankMutation::STATUS_MATCHED, $mutation->status);
        $this->assertSame($pending->id, $mutation->matched_payment_id);
        $this->assertSame(Payment::METHOD_QRIS, $mutation->method);
    }

    public function test_mutation_can_be_matched_to_a_specific_installment(): void
    {
        ['owner' => $owner, 'invoice' => $invoice] = $this->scenario('Budi Santoso', 1000000);
        $invoice->update(['amount' => 1000000]);

        $installments = [];

        foreach ([1 => 333333.33, 2 => 333333.33, 3 => 333333.34] as $number => $amount) {
            $installments[$number] = InvoiceInstallment::create([
                'invoice_id' => $invoice->id,
                'installment_no' => $number,
                'amount' => $amount,
                'due_date' => today()->addMonthsNoOverflow($number - 1)->toDateString(),
            ]);
        }

        $file = $this->csv([
            ['tanggal', 'nominal', 'keterangan', 'properti'],
            ['2026-12-28', '333333.34', 'Transfer cicilan ke-3 Budi Santoso', 'Kos Melati Jaya'],
        ]);

        $this->actingAs($owner)->post('/manage/rekonsiliasi/impor', ['file' => $file])->assertSessionHas('success');

        $payment = Payment::query()->firstOrFail();
        $this->assertSame($installments[3]->id, $payment->installment_id);
        $this->assertSame(Payment::STATUS_VERIFIED, $payment->status);
        $this->assertSame(0.0, $installments[3]->fresh()->remainingAmount());
        $this->assertSame(Invoice::STATUS_PARTIAL, $invoice->fresh()->status);
        $this->assertEqualsWithDelta(666666.66, round($invoice->fresh()->remainingAmount(), 2), 0.001);
    }

    public function test_unmatched_mutation_can_be_retried_or_ignored(): void
    {
        ['owner' => $owner, 'property' => $property, 'invoice' => $invoice] = $this->scenario();
        $invoice->update(['amount' => 500000]);

        $file = $this->csv([
            ['tanggal', 'nominal', 'keterangan', 'properti'],
            ['2026-12-28', '1500000', 'Transfer masuk', 'Kos Melati Jaya'],
        ]);

        $this->actingAs($owner)->post('/manage/rekonsiliasi/impor', ['file' => $file])->assertSessionHas('success');
        $mutation = BankMutation::query()->firstOrFail();
        $this->assertSame(BankMutation::STATUS_UNMATCHED, $mutation->status);

        $this->actingAs($owner)
            ->post("/manage/rekonsiliasi/{$mutation->id}/cocokkan")
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame(BankMutation::STATUS_UNMATCHED, $mutation->fresh()->status);

        // Setelah tagihan disesuaikan, pencocokan ulang berhasil.
        $invoice->update(['amount' => 1500000]);

        $this->actingAs($owner)
            ->post("/manage/rekonsiliasi/{$mutation->id}/cocokkan")
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertSame(BankMutation::STATUS_MATCHED, $mutation->fresh()->status);

        // Mutasi lain yang tidak cocok dapat diabaikan.
        $other = BankMutation::create([
            'property_id' => $property->id,
            'mutation_date' => today()->toDateString(),
            'amount' => 12345,
            'method' => 'transfer',
            'description' => 'Setoran tidak dikenal',
            'raw_hash' => hash('sha256', 'lain'),
            'status' => BankMutation::STATUS_UNMATCHED,
        ]);

        $this->actingAs($owner)
            ->post("/manage/rekonsiliasi/{$other->id}/abaikan")
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(BankMutation::STATUS_IGNORED, $other->fresh()->status);
        $this->assertStringContainsString('Diabaikan', (string) $other->fresh()->note);

        $this->actingAs($owner)
            ->post("/manage/rekonsiliasi/{$other->id}/abaikan")
            ->assertSessionHasErrors('mutation');
    }

    public function test_templates_and_permissions_for_reconciliation(): void
    {
        ['owner' => $owner, 'property' => $property] = $this->scenario();

        $csv = $this->actingAs($owner)->get('/manage/rekonsiliasi/template/csv');
        $csv->assertOk();
        $csv->assertDownload('template-mutasi-bank.csv');
        $this->assertStringContainsString('tanggal;nominal;keterangan', (string) $csv->streamedContent());

        $xlsx = $this->actingAs($owner)->get('/manage/rekonsiliasi/template/xlsx');
        $xlsx->assertOk();
        $xlsx->assertDownload('template-mutasi-bank.xlsx');

        $this->actingAs($owner)->get('/manage/rekonsiliasi/template/pdf')->assertNotFound();

        $operations = User::factory()->staff()->create();
        PropertyUser::factory()->preset('operations')->create(['property_id' => $property->id, 'user_id' => $operations->id]);
        $this->actingAs($operations)->get('/manage/rekonsiliasi')->assertForbidden();

        $finance = User::factory()->staff()->create();
        PropertyUser::factory()->preset('finance')->create(['property_id' => $property->id, 'user_id' => $finance->id]);

        $this->actingAs($finance)
            ->get('/manage/rekonsiliasi')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Manage/Reconciliation/Index')
                ->has('properties', 1));

        $this->actingAs($finance)
            ->get('/manage/rekonsiliasi/template/csv')
            ->assertOk();
    }
}
