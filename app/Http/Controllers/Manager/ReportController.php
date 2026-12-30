<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Services\ReportExportService;
use App\Services\ReportService;
use App\Support\Permissions;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private ReportService $reports,
        private ReportExportService $exporter,
    ) {}

    public function index(Request $request): InertiaResponse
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
            'exportFormats' => ReportExportService::FORMATS,
            'exportSections' => ReportExportService::SECTIONS,
        ]);
    }

    public function export(Request $request): Response|StreamedResponse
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

        if (! in_array($section, ReportExportService::SECTIONS, true)) {
            $section = 'income';
        }

        if ($section !== 'occupancy' && empty($report['finance'])) {
            abort(403, 'Anda tidak memiliki akses laporan keuangan.');
        }

        $format = strtolower((string) $request->query('format', 'csv'));

        if (! in_array($format, ReportExportService::FORMATS, true)) {
            $format = 'csv';
        }

        $filename = $this->exporter->filename($section, $format, $from, $to);

        $scope = $propertyFilter !== null
            ? (Property::query()->whereKey($propertyFilter)->value('name') ?? 'Properti')
            : 'Semua properti yang dapat diakses';

        $periodLabel = $from->format('d/m/Y').' s.d. '.$to->format('d/m/Y');

        return match ($format) {
            'xlsx' => $this->exporter->xlsx($report, $section, $filename),
            'pdf' => $this->exporter->pdf($report, $section, $periodLabel, $scope, $filename),
            default => $this->exporter->csv($report, $section, $filename),
        };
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
