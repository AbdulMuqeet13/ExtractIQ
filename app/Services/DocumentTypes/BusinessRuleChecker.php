<?php

namespace App\Services\DocumentTypes;

use App\Enums\BusinessRule;
use App\Models\DocumentType;

/**
 * Evaluates a document type's business rules against extracted values.
 * Rules whose inputs are missing are skipped; missing required fields are
 * reported separately.
 */
class BusinessRuleChecker
{
    /**
     * Amounts within one cent are treated as equal to absorb rounding.
     */
    private const float TOLERANCE = 0.01;

    /**
     * @param  array<string, mixed>  $values  Extracted values keyed by field key.
     * @return list<RuleViolation>
     */
    public function check(DocumentType $documentType, array $values): array
    {
        $violations = [];

        foreach ($documentType->configuredRules() as ['rule' => $rule, 'fields' => $mapping]) {
            array_push($violations, ...match ($rule) {
                BusinessRule::LineItemsSumToSubtotal => $this->lineItemsSumToSubtotal($values, $mapping),
                BusinessRule::SubtotalPlusTaxEqualsTotal => $this->subtotalPlusTaxEqualsTotal($values, $mapping),
                BusinessRule::LineItemQuantityTimesUnitPrice => $this->quantityTimesUnitPrice($values, $mapping),
            });
        }

        return $violations;
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, string>  $mapping
     * @return list<RuleViolation>
     */
    private function lineItemsSumToSubtotal(array $values, array $mapping): array
    {
        $subtotal = $this->number($values[$mapping['subtotal']] ?? null);
        $amounts = array_filter(
            array_map(fn (mixed $row): ?float => $this->number($this->cell($row, $mapping['amount_column'])), $this->rows($values, $mapping['line_items'])),
            fn (?float $amount): bool => $amount !== null,
        );

        if ($subtotal === null || $amounts === []) {
            return [];
        }

        $sum = array_sum($amounts);

        if ($this->equal($sum, $subtotal)) {
            return [];
        }

        return [new RuleViolation(
            BusinessRule::LineItemsSumToSubtotal,
            sprintf('Line items add up to %s, but the subtotal is %s (difference %s).', $this->format($sum), $this->format($subtotal), $this->format($subtotal - $sum)),
            [$mapping['line_items'], $mapping['subtotal']],
        )];
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, string>  $mapping
     * @return list<RuleViolation>
     */
    private function subtotalPlusTaxEqualsTotal(array $values, array $mapping): array
    {
        $subtotal = $this->number($values[$mapping['subtotal']] ?? null);
        $tax = $this->number($values[$mapping['tax']] ?? null);
        $total = $this->number($values[$mapping['total']] ?? null);

        if ($subtotal === null || $tax === null || $total === null || $this->equal($subtotal + $tax, $total)) {
            return [];
        }

        return [new RuleViolation(
            BusinessRule::SubtotalPlusTaxEqualsTotal,
            sprintf('Subtotal %s + tax %s = %s, but the total is %s.', $this->format($subtotal), $this->format($tax), $this->format($subtotal + $tax), $this->format($total)),
            [$mapping['subtotal'], $mapping['tax'], $mapping['total']],
        )];
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, string>  $mapping
     * @return list<RuleViolation>
     */
    private function quantityTimesUnitPrice(array $values, array $mapping): array
    {
        $violations = [];

        foreach ($this->rows($values, $mapping['line_items']) as $index => $row) {
            $quantity = $this->number($this->cell($row, $mapping['quantity_column']));
            $unitPrice = $this->number($this->cell($row, $mapping['unit_price_column']));
            $amount = $this->number($this->cell($row, $mapping['amount_column']));

            if ($quantity === null || $unitPrice === null || $amount === null || $this->equal($quantity * $unitPrice, $amount)) {
                continue;
            }

            $violations[] = new RuleViolation(
                BusinessRule::LineItemQuantityTimesUnitPrice,
                sprintf('Line %d: %s × %s = %s, but the amount is %s.', $index + 1, $this->formatQuantity($quantity), $this->format($unitPrice), $this->format($quantity * $unitPrice), $this->format($amount)),
                [$mapping['line_items']],
                [$index],
            );
        }

        return $violations;
    }

    /**
     * @param  array<string, mixed>  $values
     * @return list<mixed>
     */
    private function rows(array $values, string $key): array
    {
        $rows = $values[$key] ?? null;

        return is_array($rows) ? array_values($rows) : [];
    }

    private function cell(mixed $row, string $column): mixed
    {
        return is_array($row) ? ($row[$column] ?? null) : null;
    }

    /**
     * Accepts numbers and numeric strings such as "1,180.50" from manual edits.
     */
    private function number(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        if (is_string($value)) {
            $normalized = str_replace([',', ' '], '', trim($value));

            return is_numeric($normalized) ? (float) $normalized : null;
        }

        return null;
    }

    private function equal(float $left, float $right): bool
    {
        return abs($left - $right) <= self::TOLERANCE + 1e-9;
    }

    private function format(float $amount): string
    {
        return number_format($amount, 2);
    }

    private function formatQuantity(float $quantity): string
    {
        return floor($quantity) === $quantity ? number_format($quantity) : rtrim(rtrim(number_format($quantity, 4), '0'), '.');
    }
}
