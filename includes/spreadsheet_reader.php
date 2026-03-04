<?php

function normalize_header_name(string $header): string
{
    $header = strtolower(trim($header));
    $header = preg_replace('/[^a-z0-9]+/', '_', $header);
    return trim((string) $header, '_');
}

function spreadsheet_col_to_index(string $col): int
{
    $col = strtoupper($col);
    $index = 0;
    for ($i = 0; $i < strlen($col); $i++) {
        $index = $index * 26 + (ord($col[$i]) - 64);
    }
    return $index - 1;
}

function read_csv_rows(string $path): array
{
    $rows = [];
    $handle = fopen($path, 'rb');
    if (!$handle) {
        return $rows;
    }

    while (($data = fgetcsv($handle)) !== false) {
        $rows[] = $data;
    }
    fclose($handle);
    return $rows;
}

function read_xlsx_rows(string $path): array
{
    if (!class_exists('ZipArchive')) {
        return [];
    }

    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        return [];
    }

    $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
    if ($sheetXml === false) {
        $zip->close();
        return [];
    }

    $sharedStrings = [];
    $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
    if ($sharedXml !== false) {
        $shared = @simplexml_load_string($sharedXml);
        if ($shared) {
            foreach ($shared->si as $si) {
                if (isset($si->t)) {
                    $sharedStrings[] = (string) $si->t;
                    continue;
                }
                $text = '';
                if (isset($si->r)) {
                    foreach ($si->r as $run) {
                        $text .= (string) $run->t;
                    }
                }
                $sharedStrings[] = $text;
            }
        }
    }

    $sheet = @simplexml_load_string($sheetXml);
    if (!$sheet || !isset($sheet->sheetData)) {
        $zip->close();
        return [];
    }

    $rows = [];
    foreach ($sheet->sheetData->row as $row) {
        $cells = [];
        foreach ($row->c as $cell) {
            $ref = (string) $cell['r'];
            preg_match('/[A-Z]+/', $ref, $m);
            $col = $m[0] ?? 'A';
            $index = spreadsheet_col_to_index($col);

            $value = '';
            $type = (string) $cell['t'];
            if ($type === 's') {
                $sid = (int) ($cell->v ?? 0);
                $value = $sharedStrings[$sid] ?? '';
            } elseif ($type === 'inlineStr' && isset($cell->is->t)) {
                $value = (string) $cell->is->t;
            } else {
                $value = (string) ($cell->v ?? '');
            }
            $cells[$index] = trim($value);
        }

        if (!$cells) {
            continue;
        }

        ksort($cells);
        $max = max(array_keys($cells));
        $line = [];
        for ($i = 0; $i <= $max; $i++) {
            $line[] = $cells[$i] ?? '';
        }
        $rows[] = $line;
    }

    $zip->close();
    return $rows;
}

function parse_spreadsheet_assoc(string $path): array
{
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    $rows = $ext === 'xlsx' ? read_xlsx_rows($path) : read_csv_rows($path);
    if (!$rows) {
        return [];
    }

    $header = array_shift($rows);
    $header = array_map(static fn($h) => normalize_header_name((string) $h), $header);

    $assoc = [];
    foreach ($rows as $row) {
        $empty = true;
        foreach ($row as $cell) {
            if (trim((string) $cell) !== '') {
                $empty = false;
                break;
            }
        }
        if ($empty) {
            continue;
        }

        $item = [];
        foreach ($header as $index => $name) {
            if ($name === '') {
                continue;
            }
            $item[$name] = trim((string) ($row[$index] ?? ''));
        }
        $assoc[] = $item;
    }

    return $assoc;
}
