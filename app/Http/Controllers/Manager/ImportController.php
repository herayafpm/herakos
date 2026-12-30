<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Services\ImportService;
use App\Services\ReportExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportController extends Controller
{
    public function __construct(
        private ImportService $imports,
        private ReportExportService $exports,
    ) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()->isManager(), 403);

        $definitions = $this->imports->definitions();
        $types = [];

        foreach ($definitions as $key => $definition) {
            $types[] = [
                'key' => $key,
                'label' => $definition['label'],
                'description' => $definition['description'],
                'columns' => $definition['columns'],
            ];
        }

        return Inertia::render('Manage/Import/Index', [
            'types' => $types,
            'result' => $request->session()->get('import_result'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isManager(), 403);

        $validated = $request->validate([
            'type' => ['required', 'in:'.implode(',', ImportService::TYPES)],
            'file' => ['required', 'file', 'max:5120', 'extensions:csv,txt,xlsx'],
        ], [
            'type.required' => 'Pilih jenis data yang akan diimpor.',
            'file.required' => 'Pilih berkas CSV atau XLSX yang akan diimpor.',
            'file.extensions' => 'Berkas harus berformat CSV atau XLSX.',
            'file.max' => 'Ukuran berkas maksimal 5 MB.',
        ]);

        $result = $this->imports->import($validated['type'], $request->file('file'), $request->user());

        $message = "Impor {$result['label']} selesai: {$result['imported']} data berhasil, {$result['skipped']} dilewati.";

        return redirect()
            ->route('manage.import.index')
            ->with('success', $message)
            ->with('import_result', $result);
    }

    public function template(Request $request, string $type, string $format): StreamedResponse|\Illuminate\Http\Response
    {
        abort_unless($request->user()->isManager(), 403);

        if (! in_array($type, ImportService::TYPES, true) || ! in_array($format, ['csv', 'xlsx'], true)) {
            abort(404);
        }

        $rows = $this->imports->templateRows($type);
        $filename = 'template-impor-'.$type.'.'.$format;

        if ($format === 'xlsx') {
            $label = $this->imports->definitions()[$type]['label'];

            return $this->exports->xlsxRows($rows, 'Impor '.$label, $filename);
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
}
