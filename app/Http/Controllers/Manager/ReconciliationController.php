<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\BankMutation;
use App\Models\Property;
use App\Services\ReconciliationService;
use App\Services\ReportExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReconciliationController extends Controller
{
    public function __construct(
        private ReconciliationService $reconciliation,
        private ReportExportService $exports,
    ) {}

    public function index(Request $request): Response
    {
        $propertyIds = $this->propertyIds($request);
        abort_if($propertyIds === [], 403);

        $organizationId = $request->user()->organization_id;
        $base = BankMutation::query()->where('organization_id', $organizationId);
        $summaryRows = (clone $base)->get(['status', 'amount']);

        $query = BankMutation::query()
            ->with(['property', 'invoice', 'payment', 'matcher'])
            ->where('organization_id', $organizationId)
            ->where(function ($inner) use ($propertyIds): void {
                $inner->whereNull('property_id')->orWhereIn('property_id', $propertyIds);
            });

        $status = (string) $request->query('status', '');

        if (in_array($status, [BankMutation::STATUS_UNMATCHED, BankMutation::STATUS_MATCHED, BankMutation::STATUS_IGNORED], true)) {
            $query->where('status', $status);
        }

        if ($request->filled('property_id')) {
            $query->where('property_id', (int) $request->integer('property_id'));
        }

        $mutations = $query->orderByDesc('mutation_date')->orderByDesc('id')->limit(200)->get();

        return Inertia::render('Manage/Reconciliation/Index', [
            'mutations' => $mutations->map(fn (BankMutation $mutation): array => [
                'id' => $mutation->id,
                'mutation_date' => $mutation->mutation_date->toDateString(),
                'amount' => (float) $mutation->amount,
                'bank_name' => $mutation->bank_name,
                'method' => $mutation->method,
                'method_label' => $mutation->methodLabel(),
                'description' => $mutation->description,
                'reference' => $mutation->reference,
                'status' => $mutation->status,
                'status_label' => $mutation->statusLabel(),
                'status_color' => $mutation->statusColor(),
                'property_id' => $mutation->property_id,
                'property' => $mutation->property?->name,
                'invoice_id' => $mutation->matched_invoice_id,
                'invoice_number' => $mutation->invoice?->invoice_number,
                'payment_id' => $mutation->matched_payment_id,
                'matched_by' => $mutation->matcher?->name,
                'matched_at' => $mutation->matched_at?->format('Y-m-d H:i'),
                'note' => $mutation->note,
                'suggestions' => $mutation->isUnmatched()
                    ? $this->reconciliation->suggestions($mutation, $propertyIds)
                    : [],
            ])->all(),
            'summary' => [
                'unmatched_count' => $summaryRows->where('status', BankMutation::STATUS_UNMATCHED)->count(),
                'unmatched_amount' => (float) $summaryRows->where('status', BankMutation::STATUS_UNMATCHED)->sum('amount'),
                'matched_count' => $summaryRows->where('status', BankMutation::STATUS_MATCHED)->count(),
                'matched_amount' => (float) $summaryRows->where('status', BankMutation::STATUS_MATCHED)->sum('amount'),
                'ignored_count' => $summaryRows->where('status', BankMutation::STATUS_IGNORED)->count(),
            ],
            'properties' => Property::query()
                ->whereIn('id', $propertyIds)
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (Property $property): array => ['id' => $property->id, 'name' => $property->name])
                ->all(),
            'filters' => [
                'status' => $status,
                'property_id' => $request->integer('property_id') ?: null,
            ],
            'result' => $request->session()->get('reconciliation_result'),
        ]);
    }

    public function import(Request $request): RedirectResponse
    {
        $propertyIds = $this->propertyIds($request);
        abort_if($propertyIds === [], 403);

        $validated = $request->validate([
            'file' => ['required', 'file', 'max:5120', 'extensions:csv,txt,xlsx'],
        ], [
            'file.required' => 'Pilih berkas mutasi CSV atau XLSX yang akan diimpor.',
            'file.extensions' => 'Berkas harus berformat CSV atau XLSX.',
            'file.max' => 'Ukuran berkas maksimal 5 MB.',
        ]);

        $result = $this->reconciliation->import($request->file('file'), $request->user(), $propertyIds);

        $message = "Impor mutasi selesai: {$result['imported']} berhasil, {$result['skipped']} dilewati, {$result['matched']} otomatis tercocokkan.";

        return redirect()
            ->route('manage.reconciliation.index')
            ->with('success', $message)
            ->with('reconciliation_result', $result);
    }

    public function match(Request $request, BankMutation $mutation): RedirectResponse
    {
        $propertyIds = $this->propertyIds($request);
        abort_if($propertyIds === [], 403);
        $this->authorizeMutation($mutation, $propertyIds);

        if ($this->reconciliation->matchMutation($mutation, $request->user(), $propertyIds)) {
            return back()->with('success', 'Mutasi berhasil dicocokkan dan pembayaran tagihan tercatat terverifikasi.');
        }

        return back()->with('error', 'Mutasi belum dapat dicocokkan otomatis. Periksa saran tagihan atau catat pembayaran manual dari detail tagihan.');
    }

    public function matchAll(Request $request): RedirectResponse
    {
        $propertyIds = $this->propertyIds($request);
        abort_if($propertyIds === [], 403);

        $matched = $this->reconciliation->matchAll($request->user(), $propertyIds);

        return $matched > 0
            ? back()->with('success', "{$matched} mutasi berhasil dicocokkan otomatis.")
            : back()->with('error', 'Tidak ada mutasi baru yang dapat dicocokkan otomatis.');
    }

    public function ignore(Request $request, BankMutation $mutation): RedirectResponse
    {
        $propertyIds = $this->propertyIds($request);
        abort_if($propertyIds === [], 403);
        $this->authorizeMutation($mutation, $propertyIds);

        $this->reconciliation->ignore($mutation, $request->user());

        return back()->with('success', 'Mutasi ditandai diabaikan.');
    }

    public function template(Request $request, string $format): StreamedResponse|\Illuminate\Http\Response
    {
        $propertyIds = $this->propertyIds($request);
        abort_if($propertyIds === [], 403);

        if (! in_array($format, ['csv', 'xlsx'], true)) {
            abort(404);
        }

        $rows = $this->reconciliation->templateRows();
        $filename = 'template-mutasi-bank.'.$format;

        if ($format === 'xlsx') {
            return $this->exports->xlsxRows($rows, 'Mutasi Bank', $filename);
        }

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            foreach ($rows as $row) {
                fputcsv($handle, $row, ';', '"', '');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return list<int>
     */
    private function propertyIds(Request $request): array
    {
        return $this->reconciliation->propertyIdsFor($request->user());
    }

    /**
     * @param  list<int>  $propertyIds
     */
    private function authorizeMutation(BankMutation $mutation, array $propertyIds): void
    {
        if ($mutation->property_id !== null) {
            abort_unless(in_array($mutation->property_id, $propertyIds, true), 403);
        }
    }
}
