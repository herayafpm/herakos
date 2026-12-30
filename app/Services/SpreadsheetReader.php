<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use SimpleXMLElement;
use Throwable;
use ZipArchive;

class SpreadsheetReader
{
    public const MAX_ROWS = 2000;

    /**
     * Baca baris dari berkas CSV/TXT atau XLSX (sheet pertama).
     *
     * @return list<list<string>>
     */
    public function read(UploadedFile $file): array
    {
        $extension = strtolower((string) $file->getClientOriginalExtension());

        $rows = match ($extension) {
            'csv', 'txt' => $this->readCsv($file),
            'xlsx' => $this->readXlsx($file),
            default => throw ValidationException::withMessages([
                'file' => 'Format berkas tidak didukung. Gunakan CSV atau XLSX.',
            ]),
        };

        $rows = array_values(array_filter($rows, fn (array $row): bool => $this->rowHasContent($row)));

        if ($rows === []) {
            throw ValidationException::withMessages(['file' => 'Berkas kosong atau tidak memiliki data.']);
        }

        if (count($rows) - 1 > self::MAX_ROWS) {
            throw ValidationException::withMessages([
                'file' => 'Jumlah baris data melebihi batas '.number_format(self::MAX_ROWS, 0, ',', '.').' baris per impor.',
            ]);
        }

        return $rows;
    }

    /**
     * @return list<list<string>>
     */
    private function readCsv(UploadedFile $file): array
    {
        $content = (string) file_get_contents($file->getRealPath());

        if (str_starts_with($content, "\xEF\xBB\xBF")) {
            $content = substr($content, 3);
        }

        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = (string) mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }

        $firstLine = strtok($content, "\r\n") ?: '';
        $delimiter = $this->detectDelimiter($firstLine);

        $stream = fopen('php://temp', 'r+');

        if ($stream === false) {
            throw ValidationException::withMessages(['file' => 'Gagal membaca berkas CSV.']);
        }

        fwrite($stream, $content);
        rewind($stream);

        $rows = [];

        while (($row = fgetcsv($stream, 0, $delimiter, '"', '')) !== false) {
            if ($row === [null] || $row === false) {
                continue;
            }

            $rows[] = array_map(fn ($value): string => trim((string) $value), $row);
        }

        fclose($stream);

        // Dukung baris petunjuk "sep=;" dari Excel.
        if (isset($rows[0][0]) && preg_match('/^sep=(.)$/i', trim($rows[0][0]), $matches)) {
            array_shift($rows);
        }

        return $rows;
    }

    private function detectDelimiter(string $line): string
    {
        $candidates = [';' => substr_count($line, ';'), ',' => substr_count($line, ','), "\t" => substr_count($line, "\t")];
        arsort($candidates);

        return (string) array_key_first($candidates);
    }

    /**
     * @return list<list<string>>
     */
    private function readXlsx(UploadedFile $file): array
    {
        $zip = new ZipArchive;

        if ($zip->open($file->getRealPath()) !== true) {
            throw ValidationException::withMessages(['file' => 'Berkas XLSX tidak dapat dibuka atau rusak.']);
        }

        try {
            $sharedStrings = $this->readSharedStrings($zip);
            $sheetPath = $this->firstSheetPath($zip);
            $xml = $zip->getFromName($sheetPath);

            if ($xml === false) {
                throw ValidationException::withMessages(['file' => 'Sheet pertama tidak ditemukan di berkas XLSX.']);
            }

            $sheet = $this->loadXml($xml);
            $rows = [];

            foreach ($sheet->xpath('//*[local-name()="sheetData"]/*[local-name()="row"]') ?: [] as $rowNode) {
                $rowNumber = (int) ($rowNode['r'] ?? (count($rows) + 1));
                $cells = [];

                foreach ($rowNode->xpath('./*[local-name()="c"]') ?: [] as $cell) {
                    $reference = (string) ($cell['r'] ?? '');
                    $colIndex = $this->columnIndex($reference);
                    $type = (string) ($cell['t'] ?? '');
                    $value = '';

                    if ($type === 's') {
                        $index = (int) $this->firstChildText($cell, 'v');
                        $value = $sharedStrings[$index] ?? '';
                    } elseif ($type === 'inlineStr') {
                        $texts = [];

                        foreach ($cell->xpath('./*[local-name()="is"]//*[local-name()="t"]') ?: [] as $textNode) {
                            $texts[] = (string) $textNode;
                        }

                        $value = implode('', $texts);
                    } elseif ($type === 'b') {
                        $value = $this->firstChildText($cell, 'v') === '1' ? 'TRUE' : 'FALSE';
                    } else {
                        $value = $this->firstChildText($cell, 'v');

                        if ($value === '' && $type === 'str') {
                            $value = $this->firstChildText($cell, 'v');
                        }
                    }

                    $cells[$colIndex] = trim($value);
                }

                if ($cells === []) {
                    continue;
                }

                $maxCol = max(array_keys($cells));
                $row = [];

                for ($i = 0; $i <= $maxCol; $i++) {
                    $row[] = $cells[$i] ?? '';
                }

                $rows[$rowNumber] = $row;
            }

            ksort($rows);

            return array_values($rows);
        } finally {
            $zip->close();
        }
    }

    /**
     * @return list<string>
     */
    private function readSharedStrings(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');

        if ($xml === false) {
            return [];
        }

        $shared = $this->loadXml($xml);
        $strings = [];

        foreach ($shared->xpath('//*[local-name()="si"]') ?: [] as $item) {
            $texts = [];

            foreach ($item->xpath('.//*[local-name()="t"]') ?: [] as $textNode) {
                $texts[] = (string) $textNode;
            }

            $strings[] = implode('', $texts);
        }

        return $strings;
    }

    private function firstSheetPath(ZipArchive $zip): string
    {
        $default = 'xl/worksheets/sheet1.xml';
        $workbookXml = $zip->getFromName('xl/workbook.xml');
        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if ($workbookXml === false || $relsXml === false) {
            return $default;
        }

        try {
            $workbook = $this->loadXml($workbookXml);
            $sheet = ($workbook->xpath('//*[local-name()="sheets"]/*[local-name()="sheet"]') ?: [])[0] ?? null;

            if (! $sheet) {
                return $default;
            }

            $attributes = $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
            $relationId = (string) ($attributes['id'] ?? '');

            if ($relationId === '') {
                return $default;
            }

            $rels = $this->loadXml($relsXml);

            foreach ($rels->xpath('//*[local-name()="Relationship"]') ?: [] as $rel) {
                if ((string) ($rel['Id'] ?? '') !== $relationId) {
                    continue;
                }

                $target = ltrim((string) ($rel['Target'] ?? ''), '/');

                if ($target === '') {
                    return $default;
                }

                return str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
            }
        } catch (Throwable) {
            return $default;
        }

        return $default;
    }

    private function loadXml(string $xml): SimpleXMLElement
    {
        $previous = libxml_use_internal_errors(true);
        $element = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if ($element === false) {
            throw ValidationException::withMessages(['file' => 'Struktur berkas XLSX tidak valid.']);
        }

        return $element;
    }

    private function firstChildText(SimpleXMLElement $node, string $localName): string
    {
        $children = $node->xpath('./*[local-name()="'.$localName.'"]') ?: [];

        return isset($children[0]) ? (string) $children[0] : '';
    }

    private function columnIndex(string $reference): int
    {
        if (! preg_match('/^([A-Z]+)/i', $reference, $matches)) {
            return 0;
        }

        $letters = strtoupper($matches[1]);
        $index = 0;

        for ($i = 0; $i < strlen($letters); $i++) {
            $index = $index * 26 + (ord($letters[$i]) - 64);
        }

        return max(0, $index - 1);
    }

    /**
     * @param  list<string>  $row
     */
    private function rowHasContent(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return true;
            }
        }

        return false;
    }
}
