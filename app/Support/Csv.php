<?php

namespace App\Support;

use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CSV files that open correctly in Excel: accents, semicolons, one line at a time.
 */
class Csv
{
    /**
     * @param  list<string>  $headers
     * @param  iterable<array<int, mixed>>  $rows
     */
    public static function download(string $name, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                throw new RuntimeException('Cannot open the output stream.');
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers, ';');

            foreach ($rows as $row) {
                fputcsv($handle, array_map(self::withoutFormula(...), $row), ';');
            }

            fclose($handle);
        }, $name.'-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Clients write some of these values themselves. Excel would run a cell
     * starting with one of these characters as a formula. Negative amounts stay.
     */
    private static function withoutFormula(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) === 1 && preg_match('/^-\d+(,\d+)?$/', $value) !== 1
            ? "'{$value}"
            : $value;
    }
}
