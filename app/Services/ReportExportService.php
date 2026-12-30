<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class ReportExportService
{
    /** @var list<string> */
    public const SECTIONS = ['summary', 'income', 'expense', 'receivables', 'occupancy'];

    /** @var list<string> */
    public const FORMATS = ['csv', 'xlsx', 'pdf'];

    public function sectionTitle(string $section): string
    {
        return match ($section) {
            'summary' => 'Ringkasan Keuangan',
            'income' => 'Laporan Pemasukan (Kas)',
            'expense' => 'Laporan Pengeluaran',
            'receivables' => 'Laporan Piutang & Umur Tunggakan',
            default => 'Laporan Hunian & Booking',
        };
    }

    public function filename(string $section, string $format, CarbonInterface $from, CarbonInterface $to): string
    {
        return 'laporan-'.$section.'-'.$from->format('Ymd').'-'.$to->format('Ymd').'.'.$format;
    }

    /**
     * Susun baris laporan (judul, periode, tabel) yang dipakai bersama oleh CSV & XLSX.
     *
     * @param  array<string, mixed>  $report
     * @return list<list<string|int|float|null>>
     */
    public function rows(array $report, string $section): array
    {
        $period = ['Periode', $report['period']['from'].' s.d. '.$report['period']['to']];
        $finance = $report['finance'] ?? null;

        if ($section === 'summary' && $finance) {
            $summary = $finance['summary'];
            $totalIncome = (float) $summary['income'];

            $rows = [
                [$this->sectionTitle('summary')],
                $period,
                [],
                ['Metrik', 'Nilai'],
                ['Pemasukan (Kas)', $summary['income']],
                ['Pengeluaran', $summary['expense']],
                ['Laba-Rugi Kas', $summary['net']],
                ['DP Booking Diterima', $summary['dp_received']],
                ['Pendapatan Sewa', $summary['rent_income']],
                ['Total Piutang Belum Lunas', $summary['outstanding']],
                ['Piutang Terlambat', $summary['overdue']],
                ['Pembayaran Menunggu Verifikasi (Transaksi)', $summary['pending_verification_count']],
                ['Pembayaran Menunggu Verifikasi (Nominal)', $summary['pending_verification_amount']],
                [],
                ['Arus Kas Bulanan'],
                ['Bulan', 'Pemasukan', 'Pengeluaran', 'Laba-Rugi Kas'],
            ];

            foreach ($finance['monthly_series'] as $row) {
                $rows[] = [$row['label'], $row['income'], $row['expense'], $row['net']];
            }

            $rows[] = [];
            $rows[] = ['Pemasukan per Metode Pembayaran'];
            $rows[] = ['Metode', 'Nominal', 'Porsi (%)'];

            foreach ($finance['income_by_method'] as $row) {
                $share = $totalIncome > 0 ? round(($row['amount'] / $totalIncome) * 100, 1) : 0.0;
                $rows[] = [$row['method'], $row['amount'], $share];
            }

            $rows[] = [];
            $rows[] = ['Pengeluaran per Kategori'];
            $rows[] = ['Kategori', 'Jumlah Transaksi', 'Nominal'];

            foreach ($finance['expenses_by_category'] as $row) {
                $rows[] = [$row['category'], $row['count'], $row['amount']];
            }

            $rows[] = [];
            $rows[] = ['Umur Tunggakan'];
            $rows[] = ['Kelompok', 'Nominal'];

            foreach ($finance['aging'] as $bucket => $amount) {
                $rows[] = [$bucket, $amount];
            }

            return $rows;
        }

        if ($section === 'income' && $finance) {
            $rows = [
                [$this->sectionTitle('income')],
                $period,
                [],
                ['Tanggal', 'Properti', 'Unit', 'Penyewa', 'Jenis', 'Metode', 'Nominal', 'Verifikator'],
            ];

            foreach ($finance['income_records'] as $row) {
                $rows[] = [$row['date'], $row['property'], $row['unit'], $row['tenant'], $row['type'], $row['method'], $row['amount'], $row['verifier']];
            }

            $rows[] = [];
            $rows[] = ['Total Pemasukan', $finance['summary']['income']];

            return $rows;
        }

        if ($section === 'expense' && $finance) {
            $rows = [
                [$this->sectionTitle('expense')],
                $period,
                [],
                ['Tanggal', 'Properti', 'Kategori', 'Deskripsi', 'Nominal', 'Dicatat Oleh'],
            ];

            foreach ($finance['expense_records'] as $row) {
                $rows[] = [$row['date'], $row['property'], $row['category'], $row['description'], $row['amount'], $row['recorder']];
            }

            $rows[] = [];
            $rows[] = ['Total Pengeluaran', $finance['summary']['expense']];
            $rows[] = ['Laba-Rugi Kas', $finance['summary']['net']];

            return $rows;
        }

        if ($section === 'receivables' && $finance) {
            $rows = [
                [$this->sectionTitle('receivables')],
                $period,
                [],
                ['No. Tagihan', 'Properti', 'Unit', 'Penghuni', 'Jatuh Tempo', 'Nominal', 'Dibayar', 'Sisa', 'Status', 'Umur'],
            ];

            foreach ($finance['receivables'] as $row) {
                $rows[] = [
                    $row['invoice_number'],
                    $row['property'],
                    $row['unit'],
                    $row['tenant'],
                    $row['due_date'],
                    $row['amount'],
                    $row['paid'],
                    $row['remaining'],
                    $row['status_label'],
                    $row['overdue'] ? $row['bucket'] : 'Belum jatuh tempo',
                ];
            }

            $rows[] = [];
            $rows[] = ['Total Piutang', $finance['summary']['outstanding']];
            $rows[] = ['Total Terlambat', $finance['summary']['overdue']];

            return $rows;
        }

        $rows = [
            [$this->sectionTitle('occupancy')],
            $period,
            [],
            ['Properti', 'Kota', 'Total Unit', 'Unit Aktif', 'Terisi', 'Tersedia', 'Maintenance', 'Nonaktif', 'Tingkat Hunian (%)'],
        ];

        foreach ($report['occupancy']['rows'] as $row) {
            $rows[] = [$row['property'], $row['city'], $row['total_units'], $row['active_units'], $row['occupied'], $row['available'], $row['maintenance'], $row['inactive'], $row['occupancy_rate']];
        }

        $rows[] = [];
        $rows[] = ['Ringkasan Booking'];
        $rows[] = ['Total Booking', $report['bookings']['total']];
        $rows[] = ['Konversi (%)', $report['bookings']['conversion_rate']];

        foreach ($report['bookings']['counts'] as $row) {
            $rows[] = [$row['status'], $row['count']];
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $report
     */
    public function csv(array $report, string $section, string $filename): StreamedResponse
    {
        $rows = $this->rows($report, $section);

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            foreach ($rows as $row) {
                fputcsv($handle, array_map(fn ($value): string => $value === null ? '' : (string) $value, $row), ';');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  array<string, mixed>  $report
     */
    public function xlsx(array $report, string $section, string $filename): Response
    {
        return $this->xlsxRows($this->rows($report, $section), $this->sheetName($section), $filename);
    }

    /**
     * @param  list<list<string|int|float|null>>  $rows
     */
    public function xlsxRows(array $rows, string $sheetName, string $filename): Response
    {
        $sheetXml = $this->worksheetXml($rows);

        $files = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                .'<Default Extension="xml" ContentType="application/xml"/>'
                .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
                .'</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                .'</Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                .'<sheets><sheet name="'.e($sheetName).'" sheetId="1" r:id="rId1"/></sheets>'
                .'</workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
                .'</Relationships>',
            'xl/styles.xml' => $this->stylesXml(),
            'xl/worksheets/sheet1.xml' => $sheetXml,
        ];

        $zipPath = tempnam(sys_get_temp_dir(), 'hkxlsx');
        $zip = new ZipArchive;

        if ($zipPath === false || $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            abort(500, 'Gagal membuat berkas Excel.');
        }

        foreach ($files as $name => $content) {
            $zip->addFromString($name, $content);
        }

        $zip->close();
        $binary = (string) file_get_contents($zipPath);
        @unlink($zipPath);

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * @param  array<string, mixed>  $report
     */
    public function pdf(array $report, string $section, string $period, string $scope, string $filename): Response
    {
        $html = view('reports.pdf', [
            'report' => $report,
            'section' => $section,
            'title' => $this->sectionTitle($section),
            'period' => $period,
            'scope' => $scope,
            'generatedAt' => now()->format('d/m/Y H:i'),
        ])->render();

        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('isJavascriptEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    private function sheetName(string $section): string
    {
        return match ($section) {
            'summary' => 'Ringkasan',
            'income' => 'Pemasukan',
            'expense' => 'Pengeluaran',
            'receivables' => 'Piutang',
            default => 'Hunian & Booking',
        };
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="2">'
            .'<font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="2">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'</fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="2">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }

    /**
     * @param  list<list<string|int|float|null>>  $rows
     */
    private function worksheetXml(array $rows): string
    {
        $colWidths = [34, 26, 26, 26, 24, 18, 18, 16, 16, 18, 14];
        $cols = '<cols>';

        foreach ($colWidths as $index => $width) {
            $cols .= '<col min="'.($index + 1).'" max="'.($index + 1).'" width="'.$width.'" customWidth="1"/>';
        }

        $cols .= '</cols>';

        $sheetData = '<sheetData>';
        $boldRows = [];

        foreach ($rows as $rowIndex => $row) {
            $rowNumber = $rowIndex + 1;
            $first = $row[0] ?? null;

            // Judul laporan, baris header tabel, dan label bagian dibuat tebal.
            if ($rowIndex === 0 || ($row !== [] && is_string($first) && $this->isHeadingRow($rows, $rowIndex))) {
                $boldRows[$rowNumber] = true;
            }

            if ($row === []) {
                continue;
            }

            $sheetData .= '<row r="'.$rowNumber.'">';

            foreach ($row as $colIndex => $value) {
                $cellRef = $this->columnLetter($colIndex).$rowNumber;
                $style = isset($boldRows[$rowNumber]) ? ' s="1"' : '';

                if ($value === null || $value === '') {
                    continue;
                }

                if (is_int($value) || is_float($value)) {
                    $sheetData .= '<c r="'.$cellRef.'"'.$style.'><v>'.$value.'</v></c>';
                } else {
                    $text = $this->xmlText((string) $value);
                    $sheetData .= '<c r="'.$cellRef.'" t="inlineStr"'.$style.'><is><t xml:space="preserve">'.$text.'</t></is></c>';
                }
            }

            $sheetData .= '</row>';
        }

        $sheetData .= '</sheetData>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .$cols.$sheetData
            .'</worksheet>';
    }

    /**
     * Baris heading: teks pertama diikuti baris kosong sebelumnya, atau header tabel yang baris berikutnya berisi data.
     *
     * @param  list<list<string|int|float|null>>  $rows
     */
    private function isHeadingRow(array $rows, int $index): bool
    {
        $row = $rows[$index];
        $previous = $rows[$index - 1] ?? null;

        if ($row === [] || count($row) < 2) {
            return false;
        }

        return $previous === [] || $this->isHeaderLabels($row);
    }

    /**
     * @param  list<string|int|float|null>  $row
     */
    private function isHeaderLabels(array $row): bool
    {
        $first = (string) ($row[0] ?? '');

        foreach (['Tanggal', 'No. Tagihan', 'Properti', 'Bulan', 'Metode', 'Kategori', 'Kelompok', 'Total Booking'] as $label) {
            if ($first === $label) {
                return true;
            }
        }

        return false;
    }

    private function columnLetter(int $index): string
    {
        $letter = '';
        $index++;

        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letter = chr(65 + $mod).$letter;
            $index = intdiv($index - 1, 26);
        }

        return $letter;
    }

    private function xmlText(string $value): string
    {
        // Buang karakter kontrol yang tidak valid di XML 1.0.
        $clean = preg_replace('/[^\x09\x0A\x0D\x20-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $value) ?? $value;

        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
