<?php

namespace App\Enums;

/**
 * Cross-field checks run after extraction. Each rule maps its parameters to
 * fields (or table columns) of a document type.
 */
enum BusinessRule: string
{
    case LineItemsSumToSubtotal = 'line_items_sum_to_subtotal';
    case SubtotalPlusTaxEqualsTotal = 'subtotal_plus_tax_equals_total';
    case LineItemQuantityTimesUnitPrice = 'line_item_quantity_times_unit_price';

    public function label(): string
    {
        return match ($this) {
            self::LineItemsSumToSubtotal => 'Line items add up to the subtotal',
            self::SubtotalPlusTaxEqualsTotal => 'Subtotal + tax equals the total',
            self::LineItemQuantityTimesUnitPrice => 'Quantity × unit price equals each line amount',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::LineItemsSumToSubtotal => 'Flags the subtotal and line items when the line amounts do not add up.',
            self::SubtotalPlusTaxEqualsTotal => 'Flags the totals when subtotal plus tax differs from the total.',
            self::LineItemQuantityTimesUnitPrice => 'Flags line items whose amount is not quantity times unit price.',
        };
    }

    /**
     * The fields the rule needs, keyed by parameter name.
     *
     * "field" parameters reference a top-level field of one of the accepted
     * types; "column" parameters reference a column of the table field named
     * by "table".
     *
     * @return array<string, array{label: string, kind: 'field'|'column', accepts: list<FieldDataType>, table?: string}>
     */
    public function parameters(): array
    {
        $numeric = [FieldDataType::Currency, FieldDataType::Number];

        return match ($this) {
            self::LineItemsSumToSubtotal => [
                'line_items' => ['label' => 'Line items table', 'kind' => 'field', 'accepts' => [FieldDataType::Table]],
                'amount_column' => ['label' => 'Line amount column', 'kind' => 'column', 'accepts' => $numeric, 'table' => 'line_items'],
                'subtotal' => ['label' => 'Subtotal field', 'kind' => 'field', 'accepts' => $numeric],
            ],
            self::SubtotalPlusTaxEqualsTotal => [
                'subtotal' => ['label' => 'Subtotal field', 'kind' => 'field', 'accepts' => $numeric],
                'tax' => ['label' => 'Tax field', 'kind' => 'field', 'accepts' => $numeric],
                'total' => ['label' => 'Total field', 'kind' => 'field', 'accepts' => $numeric],
            ],
            self::LineItemQuantityTimesUnitPrice => [
                'line_items' => ['label' => 'Line items table', 'kind' => 'field', 'accepts' => [FieldDataType::Table]],
                'quantity_column' => ['label' => 'Quantity column', 'kind' => 'column', 'accepts' => $numeric, 'table' => 'line_items'],
                'unit_price_column' => ['label' => 'Unit price column', 'kind' => 'column', 'accepts' => $numeric, 'table' => 'line_items'],
                'amount_column' => ['label' => 'Line amount column', 'kind' => 'column', 'accepts' => $numeric, 'table' => 'line_items'],
            ],
        };
    }
}
