<?php

declare(strict_types=1);

namespace App\Lib;

/**
 * Spreadsheet programs run a CSV cell that starts with = + - @ (or a tab / carriage return) as a formula, and the
 * names and failure texts in our exports come from outside: anyone who can subscribe chooses a name, a remote SMTP
 * server chooses a failure text. A leading apostrophe makes the cell plain text (the OWASP CSV-injection guidance).
 * Numbers are left alone; only strings are touched.
 */
final class CsvSafe
{
    private const DANGEROUS_FIRST = ['=', '+', '-', '@', "\t", "\r", "\n"];

    public static function cell(mixed $value): mixed
    {
        if (!is_string($value) || $value === '') {
            return $value;
        }

        return in_array($value[0], self::DANGEROUS_FIRST, true) ? "'" . $value : $value;
    }

    /**
     * @param array<int|string, mixed> $row
     * @return array<int|string, mixed>
     */
    public static function row(array $row): array
    {
        return array_map(self::cell(...), $row);
    }
}
