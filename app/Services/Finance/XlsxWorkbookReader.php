<?php

namespace App\Services\Finance;

use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use SimpleXMLElement;
use ZipArchive;

class XlsxWorkbookReader
{
    private const MAX_FILE_BYTES = 5_242_880; // 5 MB

    private const MAX_ZIP_ENTRIES = 200;

    private const MAX_UNCOMPRESSED_BYTES = 20_971_520; // 20 MB

    /**
     * Validate and read an .xlsx file into normalized sheet matrices using PHP ZipArchive & SimpleXML.
     *
     * @return array<string, list<array<int, string>>>
     */
    public function read(string $path): array
    {
        $this->assertValidZipArchiveFile($path);

        $zip = new ZipArchive();
        $openResult = $zip->open($path);
        if ($openResult !== true) {
            throw ValidationException::withMessages([
                'file' => 'File .xlsx tidak dapat dibuka sebagai arsip OOXML yang valid.',
            ]);
        }

        try {
            $this->validateArchiveSafety($zip);

            $sharedStrings = $this->parseSharedStrings($zip);
            $sheetMap = $this->parseWorkbookSheetMap($zip);

            if ($sheetMap === []) {
                throw ValidationException::withMessages([
                    'file' => 'Workbook .xlsx tidak memiliki worksheet yang valid.',
                ]);
            }

            $sheets = [];
            foreach ($sheetMap as $sheetName => $sheetPath) {
                $sheetXmlRaw = $zip->getFromName($sheetPath);
                if (! is_string($sheetXmlRaw) || trim($sheetXmlRaw) === '') {
                    continue;
                }

                $sheets[$sheetName] = $this->parseWorksheetRows($sheetXmlRaw, $sharedStrings);
            }

            if ($sheets === []) {
                throw ValidationException::withMessages([
                    'file' => 'Tidak ada isi worksheet yang dapat dibaca dari file .xlsx.',
                ]);
            }

            return $sheets;
        } finally {
            $zip->close();
        }
    }

    public function assertValidZipArchiveFile(string $path): void
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw ValidationException::withMessages([
                'file' => 'File .xlsx tidak ditemukan atau tidak dapat dibaca.',
            ]);
        }

        $size = @filesize($path);
        if ($size === false || $size < 30 || $size > self::MAX_FILE_BYTES) {
            throw ValidationException::withMessages([
                'file' => 'Ukuran file .xlsx tidak valid (maksimal 5 MB).',
            ]);
        }

        $handle = @fopen($path, 'rb');
        $magic = $handle ? fread($handle, 4) : false;
        if ($handle) {
            fclose($handle);
        }

        if ($magic !== "PK\x03\x04") {
            throw ValidationException::withMessages([
                'file' => 'Format file tidak valid; unggah file Microsoft Excel (.xlsx) asli.',
            ]);
        }
    }

    private function validateArchiveSafety(ZipArchive $zip): void
    {
        $numFiles = $zip->numFiles;
        if ($numFiles < 2 || $numFiles > self::MAX_ZIP_ENTRIES) {
            throw ValidationException::withMessages([
                'file' => 'Struktur arsip .xlsx mencurigakan atau melebihi batas aman.',
            ]);
        }

        $totalUncompressed = 0;
        $hasContentTypes = false;
        $hasWorkbook = false;

        for ($i = 0; $i < $numFiles; $i++) {
            $stat = $zip->statIndex($i);
            if (! is_array($stat) || ! isset($stat['name'])) {
                throw ValidationException::withMessages([
                    'file' => 'Metadata entri arsip .xlsx rusak.',
                ]);
            }

            $entryName = (string) $stat['name'];

            if (
                str_contains($entryName, "\0")
                || str_contains($entryName, '..')
                || str_starts_with($entryName, '/')
                || str_starts_with($entryName, '\\')
            ) {
                throw ValidationException::withMessages([
                    'file' => 'File .xlsx ditolak karena mengandung jalur arsip tidak aman.',
                ]);
            }

            if (stripos($entryName, 'vbaProject') !== false || str_ends_with(strtolower($entryName), '.bin')) {
                throw ValidationException::withMessages([
                    'file' => 'File Excel bermakro (.xlsm / vbaProject) ditolak demi keamanan.',
                ]);
            }

            $uncompressed = (int) ($stat['size'] ?? 0);
            $compressed = max(1, (int) ($stat['comp_size'] ?? 1));
            $totalUncompressed += $uncompressed;

            if ($totalUncompressed > self::MAX_UNCOMPRESSED_BYTES || ($uncompressed > 1_048_576 && ($uncompressed / $compressed) > 100)) {
                throw ValidationException::withMessages([
                    'file' => 'File .xlsx ditolak karena rasio kompresi melebihi batas aman.',
                ]);
            }

            if ($entryName === '[Content_Types].xml') {
                $hasContentTypes = true;
            } elseif ($entryName === 'xl/workbook.xml') {
                $hasWorkbook = true;
            }
        }

        if (! $hasContentTypes || ! $hasWorkbook) {
            throw ValidationException::withMessages([
                'file' => 'File tidak memenuhi struktur standar Excel OOXML (.xlsx).',
            ]);
        }
    }

    private function loadSafeXml(string $xml): SimpleXMLElement
    {
        if (preg_match('/<!\s*(DOCTYPE|ENTITY)\b/i', $xml) === 1) {
            throw ValidationException::withMessages([
                'file' => 'File .xlsx ditolak karena mengandung deklarasi XML berbahaya (DOCTYPE/ENTITY).',
            ]);
        }

        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();

        $element = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        $errors = libxml_get_errors();
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if ($element === false || $errors !== []) {
            throw ValidationException::withMessages([
                'file' => 'Konten XML di dalam file .xlsx rusak atau tidak dapat diproses.',
            ]);
        }

        return $element;
    }

    /**
     * @return list<string>
     */
    private function parseSharedStrings(ZipArchive $zip): array
    {
        $raw = $zip->getFromName('xl/sharedStrings.xml');
        if (! is_string($raw) || trim($raw) === '') {
            return [];
        }

        $xml = $this->loadSafeXml($raw);
        $strings = [];

        foreach ($xml->si as $si) {
            if (isset($si->t)) {
                $strings[] = trim((string) $si->t);
            } else {
                $parts = [];
                foreach ($si->r as $run) {
                    $parts[] = (string) ($run->t ?? '');
                }
                $strings[] = trim(implode('', $parts));
            }
        }

        return $strings;
    }

    /**
     * @return array<string, string>
     */
    private function parseWorkbookSheetMap(ZipArchive $zip): array
    {
        $workbookRaw = $zip->getFromName('xl/workbook.xml');
        if (! is_string($workbookRaw)) {
            throw ValidationException::withMessages([
                'file' => 'xl/workbook.xml tidak ditemukan di dalam file .xlsx.',
            ]);
        }

        $workbookXml = $this->loadSafeXml($workbookRaw);

        $relTargets = [];
        $relsRaw = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if (is_string($relsRaw) && trim($relsRaw) !== '') {
            $relsXml = $this->loadSafeXml($relsRaw);
            foreach ($relsXml->Relationship as $rel) {
                $id = (string) ($rel['Id'] ?? '');
                $target = ltrim((string) ($rel['Target'] ?? ''), '/');
                if ($id !== '' && $target !== '') {
                    $relTargets[$id] = str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
                }
            }
        }

        $sheetMap = [];
        $sheetNumber = 1;
        $relNs = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

        if (isset($workbookXml->sheets->sheet)) {
            foreach ($workbookXml->sheets->sheet as $sheet) {
                $name = trim((string) ($sheet['name'] ?? "Sheet{$sheetNumber}"));
                $rAttrs = $sheet->attributes($relNs);
                $rId = (string) ($rAttrs['id'] ?? '');

                $target = $relTargets[$rId] ?? "xl/worksheets/sheet{$sheetNumber}.xml";
                $sheetMap[$name] = $target;
                $sheetNumber++;
            }
        }

        return $sheetMap;
    }

    /**
     * @param  list<string>  $sharedStrings
     * @return list<array<int, string>>
     */
    private function parseWorksheetRows(string $rawXml, array $sharedStrings): array
    {
        $xml = $this->loadSafeXml($rawXml);
        $rows = [];

        if (! isset($xml->sheetData->row)) {
            return [];
        }

        foreach ($xml->sheetData->row as $row) {
            $cells = [];
            $sequentialCol = 0;

            foreach ($row->c as $cell) {
                $ref = (string) ($cell['r'] ?? '');
                if ($ref !== '' && preg_match('/^([A-Z]+)\d+$/i', $ref, $m) === 1) {
                    $colIdx = $this->columnLetterToIndex(strtoupper($m[1]));
                    $sequentialCol = $colIdx + 1;
                } else {
                    $colIdx = $sequentialCol++;
                }

                $type = (string) ($cell['t'] ?? '');
                $value = '';

                if ($type === 's') {
                    $idx = (int) ($cell->v ?? -1);
                    $value = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    if (isset($cell->is->t)) {
                        $value = (string) $cell->is->t;
                    } elseif (isset($cell->is->r)) {
                        $buf = '';
                        foreach ($cell->is->r as $run) {
                            $buf .= (string) ($run->t ?? '');
                        }
                        $value = $buf;
                    }
                } elseif ($type === 'b') {
                    $value = ((string) ($cell->v ?? '0')) === '1' ? '1' : '0';
                } elseif (isset($cell->v)) {
                    $value = (string) $cell->v;
                }

                $trimmed = trim($value);
                if ($trimmed !== '') {
                    $cells[$colIdx] = $trimmed;
                }
            }

            if ($cells !== []) {
                ksort($cells);
                $rows[] = $cells;
            }
        }

        return $rows;
    }

    private function columnLetterToIndex(string $letters): int
    {
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - 64);
        }

        return $index - 1;
    }

    public static function excelSerialToDate(float|int $serial): ?string
    {
        if ($serial < 25569 || $serial > 73050) { // 1970..2100
            return null;
        }

        $days = (int) floor($serial);

        return CarbonImmutable::create(1899, 12, 30)->addDays($days)->toDateString();
    }
}
