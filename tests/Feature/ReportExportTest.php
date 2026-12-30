<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;
use ZipArchive;

class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    /**
     * @param  array<string, string|int>  $params
     */
    private function export(array $params, ?User $user = null): TestResponse
    {
        $user ??= User::query()->where('email', 'owner@herakos.test')->firstOrFail();

        return $this->actingAs($user)->get(route('manage.reports.export', array_merge([
            'from' => now()->startOfMonth()->subMonthNoOverflow()->toDateString(),
            'to' => now()->endOfMonth()->toDateString(),
        ], $params)));
    }

    public function test_owner_can_export_every_report_section_as_xlsx(): void
    {
        $this->seed();

        $expectedHeadings = [
            'summary' => 'Ringkasan Keuangan',
            'income' => 'Laporan Pemasukan (Kas)',
            'expense' => 'Laporan Pengeluaran',
            'receivables' => 'Laporan Piutang &amp; Umur Tunggakan',
            'occupancy' => 'Laporan Hunian &amp; Booking',
        ];

        foreach ($expectedHeadings as $section => $heading) {
            $response = $this->export(['section' => $section, 'format' => 'xlsx']);

            $response->assertOk();
            $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            $this->assertStringContainsString('laporan-'.$section.'-', (string) $response->headers->get('Content-Disposition'));

            $content = $response->getContent();
            $this->assertIsString($content);
            $this->assertStringStartsWith('PK', $content);

            $path = tempnam(sys_get_temp_dir(), 'hkxlsx-test');
            file_put_contents($path, $content);

            $zip = new ZipArchive;
            $this->assertTrue($zip->open($path) === true);

            $workbook = $zip->getFromName('xl/workbook.xml');
            $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
            $styles = $zip->getFromName('xl/styles.xml');
            $zip->close();
            @unlink($path);

            $this->assertIsString($workbook);
            $this->assertIsString($sheet);
            $this->assertIsString($styles);
            $this->assertStringContainsString('xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"', $workbook);
            $this->assertStringContainsString($heading, $sheet);
            $this->assertStringContainsString('Periode', $sheet);
        }
    }

    public function test_owner_can_export_every_report_section_as_pdf(): void
    {
        $this->seed();

        foreach (['summary', 'income', 'expense', 'receivables', 'occupancy'] as $section) {
            $response = $this->export(['section' => $section, 'format' => 'pdf']);

            $response->assertOk();
            $response->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringContainsString('laporan-'.$section.'-', (string) $response->headers->get('Content-Disposition'));
            $this->assertStringContainsString('.pdf', (string) $response->headers->get('Content-Disposition'));

            $content = $response->getContent();
            $this->assertIsString($content);
            $this->assertStringStartsWith('%PDF-', $content);
            $this->assertStringContainsString('%%EOF', $content);
            $this->assertGreaterThan(2000, strlen($content));
        }
    }

    public function test_unknown_section_and_format_fall_back_to_safe_defaults(): void
    {
        $this->seed();

        $response = $this->export(['section' => 'tidak-ada', 'format' => 'exe']);

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $content = $response->streamedContent();
        $this->assertStringContainsString('Laporan Pemasukan (Kas)', $content);
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
    }

    public function test_summary_csv_contains_cashflow_methods_categories_and_aging(): void
    {
        $this->seed();

        $response = $this->export(['section' => 'summary', 'format' => 'csv']);

        $response->assertOk();
        $content = $response->streamedContent();

        $this->assertStringContainsString('Ringkasan Keuangan', $content);
        $this->assertStringContainsString('Arus Kas Bulanan', $content);
        $this->assertStringContainsString('Pemasukan per Metode Pembayaran', $content);
        $this->assertStringContainsString('Porsi (%)', $content);
        $this->assertStringContainsString('Pengeluaran per Kategori', $content);
        $this->assertStringContainsString('Umur Tunggakan', $content);
        $this->assertStringContainsString('QRIS', $content);
        $this->assertStringContainsString('Transfer bank', $content);
    }

    public function test_staff_without_finance_permission_cannot_export_finance_sections_but_can_export_occupancy(): void
    {
        $this->seed();

        $operations = User::query()->where('email', 'operasional@herakos.test')->firstOrFail();

        foreach (['summary', 'income', 'expense', 'receivables'] as $section) {
            $this->export(['section' => $section], $operations)->assertForbidden();
            $this->export(['section' => $section, 'format' => 'xlsx'], $operations)->assertForbidden();
            $this->export(['section' => $section, 'format' => 'pdf'], $operations)->assertForbidden();
        }

        $occupancy = $this->export(['section' => 'occupancy', 'format' => 'csv'], $operations);
        $occupancy->assertOk();
        $this->assertStringContainsString('Laporan Hunian & Booking', $occupancy->streamedContent());
    }

    public function test_finance_staff_can_export_finance_reports_as_pdf_and_xlsx(): void
    {
        $this->seed();

        $finance = User::query()->where('email', 'keuangan@herakos.test')->firstOrFail();

        $this->export(['section' => 'summary', 'format' => 'xlsx'], $finance)->assertOk();
        $this->export(['section' => 'income', 'format' => 'pdf'], $finance)->assertOk();
    }
}
