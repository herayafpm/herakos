<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Services\ReportService;
use App\Support\Permissions;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $propertyIds = $this->reportPropertyIds($request);

        abort_if($propertyIds === [], 403, 'Anda tidak memiliki akses laporan.');

        $from = $this->parseDate($request->query('from'), now()->startOfMonth());
        $to = $this->parseDate($request->query('to'), now()->endOfMonth());
        $propertyFilter = $request->integer('property_id') ?: null;

        if ($propertyFilter !== null && ! in_array($propertyFilter, $propertyIds, true)) {
            $propertyFilter = null;
        }

        $report = $this->reports->build($user, $from, $to, $propertyFilter);

        $properties = Property::query()
            ->whereIn('id', $propertyIds)
            ->orderBy('name')
            ->get(['id', 'name', 'city'])
            ->map(fn (Property $property): array => [
                'id' => $property->id,
                'name' => $property->name,
                'city' => $property->city,
            ])
            ->all();

        return Inertia::render('Manage/Reports/Index', [
            'report' => $report,
            'properties' => $properties,
            'filters' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'property_id' => $propertyFilter,
            ],
            'generatedAt' => now()->format('d/m/Y H:i'),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $user = $request->user();
        $propertyIds = $this->reportPropertyIds($request);

        abort_if($propertyIds === [], 403);

        $from = $this->parseDate($request->query('from'), now()->startOfMonth());
        $to = $this->parseDate($request->query('to'), now()->endOfMonth());
        $propertyFilter = $request->integer('property_id') ?: null;

        if ($propertyFilter !== null && ! in_array($propertyFilter, $propertyIds, true)) {
            $propertyFilter = null;
        }

        $report = $this->reports->build($user, $from, $to, $propertyFilter);
        $section = (string) $request->query('section', 'income');

        $filename = 'laporan-'.$section.'-'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($report, $section): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            $put = function (array $row) use ($handle): void {
                fputcsv($handle, $row, ';');
            };

            if ($section === 'income' && $report['finance']) {
                $put(['Laporan Pemasukan (Kas)']);
                $put(['Periode', $report['period']['from'].' s.d. '.$report['period']['to']]);
                $put([]);
                $put(['Tanggal', 'Properti', 'Unit', 'Penyewa', 'Jenis', 'Metode', 'Nominal', 'Verifikator']);

                foreach ($report['finance']['income_records'] as $row) {
                    $put([$row['date'], $row['property'], $row['unit'], $row['tenant'], $row['type'], $row['method'], $row['amount'], $row['verifier']]);
                }

                $put([]);
                $put(['Total Pemasukan', $report['finance']['summary']['income']]);
            } elseif ($section === 'expense' && $report['finance']) {
                $put(['Laporan Pengeluaran']);
                $put(['Periode', $report['period']['from'].' s.d. '.$report['period']['to']]);
                $put([]);
                $put(['Tanggal', 'Properti', 'Kategori', 'Deskripsi', 'Nominal', 'Dicatat Oleh']);

                foreach ($report['finance']['expense_records'] as $row) {
                    $put([$row['date'], $row['property'], $row['category'], $row['description'], $row['amount'], $row['recorder']]);
                }

                $put([]);
                $put(['Total Pengeluaran', $report['finance']['summary']['expense']]);
                $put(['Laba-Rugi Kas', $report['finance']['summary']['net']]);
            } elseif ($section === 'receivables' && $report['finance']) {
                $put(['Laporan Piutang & Umur Tunggakan']);
                $put(['Periode', $report['period']['from'].' s.d. '.$report['period']['to']]);
                $put([]);
                $put(['No. Tagihan', 'Properti', 'Unit', 'Penghuni', 'Jatuh Tempo', 'Nominal', 'Dibayar', 'Sisa', 'Status', 'Umur']);

                foreach ($report['finance']['receivables'] as $row) {
                    $put([$row['invoice_number'], $row['property'], $row['unit'], $row['tenant'], $row['due_date'], $row['amount'], $row['paid'], $row['remaining'], $row['status_label'], $row['overdue'] ? $row['bucket'] : 'Belum jatuh tempo']);
                }

                $put([]);
                $put(['Total Piutang', $report['finance']['summary']['outstanding']]);
                $put(['Total Terlambat', $report['finance']['summary']['overdue']]);
            } else {
                $put(['Laporan Hunian & Booking']);
                $put(['Periode', $report['period']['from'].' s.d. '.$report['period']['to']]);
                $put([]);
                $put(['Properti', 'Kota', 'Total Unit', 'Unit Aktif', 'Terisi', 'Tersedia', 'Maintenance', 'Nonaktif', 'Tingkat Hunian (%)']);

                foreach ($report['occupancy']['rows'] as $row) {
                    $put([$row['property'], $row['city'], $row['total_units'], $row['active_units'], $row['occupied'], $row['available'], $row['maintenance'], $row['inactive'], $row['occupancy_rate']]);
                }

                $put([]);
                $put(['Ringkasan Booking']);
                $put(['Total Booking', $report['bookings']['total']]);
                $put(['Konversi (%)', $report['bookings']['conversion_rate']]);

                foreach ($report['bookings']['counts'] as $row) {
                    $put([$row['status'], $row['count']]);
                }
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return list<int>
     */
    private function reportPropertyIds(Request $request): array
    {
        $user = $request->user();

        return array_values(array_filter(
            $user->accessiblePropertyIds(),
            fn (int $id): bool => $user->isManager()
                || $user->hasPermissionOn($id, Permissions::REPORTS_VIEW)
                || $user->hasPermissionOn($id, Permissions::REPORTS_FINANCE),
        ));
    }

    private function parseDate(mixed $value, Carbon $default): Carbon
    {
        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            try {
                return Carbon::parse($value);
            } catch (\Throwable) {
                return $default->copy();
            }
        }

        return $default->copy();
    }
}
