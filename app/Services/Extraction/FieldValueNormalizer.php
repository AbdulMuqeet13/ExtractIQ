<?php

namespace App\Services\Extraction;

use App\Enums\FieldDataType;

/**
 * Cleans extracted values into a consistent shape per data type and reports
 * values that could not be interpreted.
 */
class FieldValueNormalizer
{
    /**
     * @param  list<array{key: string, label: string, data_type: string}>|null  $columns
     * @return array{value: mixed, issues: list<string>}
     */
    public function normalize(FieldDataType $dataType, mixed $value, ?array $columns = null): array
    {
        if ($this->isBlank($value)) {
            return ['value' => null, 'issues' => []];
        }

        return match ($dataType) {
            FieldDataType::List => $this->normalizeList($value),
            FieldDataType::Table => $this->normalizeTable($value, $columns ?? []),
            default => $this->normalizeScalar($dataType, $value),
        };
    }

    /**
     * @return array{value: mixed, issues: list<string>}
     */
    public function normalizeScalar(FieldDataType $dataType, mixed $value): array
    {
        if ($this->isBlank($value)) {
            return ['value' => null, 'issues' => []];
        }

        return match ($dataType) {
            FieldDataType::Number, FieldDataType::Currency => $this->normalizeNumber($value, $dataType === FieldDataType::Currency),
            FieldDataType::Date => $this->normalizeDate($value),
            FieldDataType::Email => $this->normalizeEmail($value),
            default => ['value' => is_scalar($value) ? trim((string) $value) : json_encode($value), 'issues' => []],
        };
    }

    /**
     * @return array{value: mixed, issues: list<string>}
     */
    private function normalizeNumber(mixed $value, bool $isCurrency): array
    {
        if (is_int($value) || is_float($value)) {
            return ['value' => $isCurrency ? round((float) $value, 2) : $value + 0, 'issues' => []];
        }

        $text = trim((string) (is_scalar($value) ? $value : ''));
        $isNegative = str_starts_with($text, '-') || (str_starts_with($text, '(') && str_ends_with($text, ')'));
        $digits = (string) preg_replace('/[^0-9.,]/', '', $text);

        // "1.234,56" (European) vs "1,234.56": the last separator is the decimal one.
        if (str_contains($digits, ',') && str_contains($digits, '.')) {
            $digits = strrpos($digits, ',') > strrpos($digits, '.')
                ? str_replace(['.', ','], ['', '.'], $digits)
                : str_replace(',', '', $digits);
        } elseif (preg_match('/,\d{1,2}$/', $digits) === 1) {
            $digits = str_replace(',', '.', $digits);
        } else {
            $digits = str_replace(',', '', $digits);
        }

        if (! is_numeric($digits)) {
            return ['value' => $text, 'issues' => ["\"{$text}\" is not a number."]];
        }

        $number = (float) $digits * ($isNegative ? -1 : 1);

        return ['value' => $isCurrency ? round($number, 2) : $number, 'issues' => []];
    }

    /**
     * @return array{value: mixed, issues: list<string>}
     */
    private function normalizeDate(mixed $value): array
    {
        $text = trim((string) (is_scalar($value) ? $value : ''));
        $parsed = date_parse($text);

        // date_parse() flags impossible dates (e.g. 30 February) as warnings
        // instead of silently rolling them over like Carbon does.
        $isValid = $parsed['error_count'] === 0
            && $parsed['warning_count'] === 0
            && is_int($parsed['year']) && is_int($parsed['month']) && is_int($parsed['day'])
            && checkdate($parsed['month'], $parsed['day'], $parsed['year']);

        return $isValid
            ? ['value' => sprintf('%04d-%02d-%02d', $parsed['year'], $parsed['month'], $parsed['day']), 'issues' => []]
            : ['value' => $text, 'issues' => ["\"{$text}\" is not a valid date."]];
    }

    /**
     * @return array{value: mixed, issues: list<string>}
     */
    private function normalizeEmail(mixed $value): array
    {
        $email = mb_strtolower(trim((string) (is_scalar($value) ? $value : '')));

        return filter_var($email, FILTER_VALIDATE_EMAIL) === false
            ? ['value' => $email, 'issues' => ["\"{$email}\" is not a valid email address."]]
            : ['value' => $email, 'issues' => []];
    }

    /**
     * @return array{value: list<string>|null, issues: list<string>}
     */
    private function normalizeList(mixed $value): array
    {
        $items = is_array($value) ? $value : preg_split('/[,;\n]/', (string) (is_scalar($value) ? $value : ''));
        $clean = array_values(array_unique(array_filter(
            array_map(fn (mixed $item): string => trim((string) (is_scalar($item) ? $item : '')), $items ?: []),
            fn (string $item): bool => $item !== '',
        )));

        return ['value' => $clean === [] ? null : $clean, 'issues' => []];
    }

    /**
     * @param  list<array{key: string, label: string, data_type: string}>  $columns
     * @return array{value: list<array<string, mixed>>|null, issues: list<string>}
     */
    private function normalizeTable(mixed $value, array $columns): array
    {
        $rows = [];
        $issues = [];

        foreach (is_array($value) ? array_values($value) : [] as $index => $row) {
            if (! is_array($row)) {
                continue;
            }

            $normalizedRow = [];

            foreach ($columns as $column) {
                $cell = $this->normalizeScalar(FieldDataType::from($column['data_type']), $row[$column['key']] ?? null);
                $normalizedRow[$column['key']] = $cell['value'];

                foreach ($cell['issues'] as $issue) {
                    $issues[] = sprintf('Row %d, %s: %s', $index + 1, $column['label'], $issue);
                }
            }

            if (array_filter($normalizedRow, fn (mixed $cell): bool => $cell !== null) !== []) {
                $rows[] = $normalizedRow;
            }
        }

        return ['value' => $rows === [] ? null : $rows, 'issues' => $issues];
    }

    private function isBlank(mixed $value): bool
    {
        return $value === null || $value === '' || $value === [] || (is_string($value) && trim($value) === '');
    }
}
