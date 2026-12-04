<?php

declare(strict_types=1);

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Small CSV helpers for the back office: spreadsheet-friendly downloads
 * (UTF-8 with BOM, ";" is not used: Excel and Google Sheets both open ",")
 * and a tolerant reader for uploaded files.
 */
final class Csv
{
    /**
     * Streams a CSV download. Cells that a spreadsheet could read as a formula
     * are prefixed with an apostrophe so exported data can never run code.
     *
     * @param  list<string>  $headers
     * @param  iterable<list<scalar|null>>  $rows
     */
    public static function download(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers, ',', '"', '\\');

            foreach ($rows as $row) {
                fputcsv($out, array_map(self::cell(...), $row), ',', '"', '\\');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public static function cell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        $text = (string) $value;

        return $text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true) && ! is_numeric($text)
            ? "'".$text
            : $text;
    }

    /**
     * Reads a CSV file into rows keyed by the (lower-cased) header names.
     * The delimiter ("," or ";") is detected from the header line.
     *
     * @return array{headers: list<string>, rows: list<array<string, string>>}
     */
    public static function read(string $path, int $maxRows = 1000): array
    {
        $handle = fopen($path, 'r');

        if ($handle === false) {
            return ['headers' => [], 'rows' => []];
        }

        $first = (string) fgets($handle);
        rewind($handle);
        $first = ltrim($first, "\xEF\xBB\xBF");
        $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';

        $headers = [];
        $rows = [];
        $line = 0;

        while (($data = fgetcsv($handle, 0, $delimiter, '"', '\\')) !== false) {
            if ($line === 0) {
                $data[0] = ltrim((string) ($data[0] ?? ''), "\xEF\xBB\xBF");
                $headers = array_map(fn ($h): string => strtolower(trim((string) $h)), $data);
                $line++;

                continue;
            }

            $line++;

            if ($data === [null] || count(array_filter($data, fn ($v): bool => trim((string) $v) !== '')) === 0) {
                continue;
            }

            if (count($rows) >= $maxRows) {
                break;
            }

            $row = [];

            foreach ($headers as $i => $name) {
                $row[$name] = trim((string) ($data[$i] ?? ''));
            }

            $rows[] = $row;
        }

        fclose($handle);

        return ['headers' => $headers, 'rows' => $rows];
    }
}
