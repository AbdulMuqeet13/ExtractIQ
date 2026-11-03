<?php

namespace App\Enums;

enum FieldDataType: string
{
    case Text = 'text';
    case Number = 'number';
    case Date = 'date';
    case Currency = 'currency';
    case Email = 'email';
    case List = 'list';
    case Table = 'table';

    public function label(): string
    {
        return match ($this) {
            self::Text => 'Text',
            self::Number => 'Number',
            self::Date => 'Date',
            self::Currency => 'Currency amount',
            self::Email => 'Email',
            self::List => 'List',
            self::Table => 'Table / line items',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Text => 'Any text, such as a name or reference number.',
            self::Number => 'A plain number, such as a quantity.',
            self::Date => 'A calendar date, normalised to YYYY-MM-DD.',
            self::Currency => 'A money amount without the currency symbol.',
            self::Email => 'An email address.',
            self::List => 'Several short text values, such as skills.',
            self::Table => 'Repeating rows with their own columns, such as invoice line items.',
        };
    }

    /**
     * Guidance appended to the field description in the extraction schema.
     */
    public function extractionHint(): string
    {
        return match ($this) {
            self::Text => 'Copy the text as printed.',
            self::Number => 'A number without units or thousands separators.',
            self::Date => 'An ISO 8601 date (YYYY-MM-DD).',
            self::Currency => 'A decimal amount without currency symbols or thousands separators.',
            self::Email => 'An email address.',
            self::List => 'Each item as a separate string.',
            self::Table => 'One object per row, in document order.',
        };
    }

    public function isNumeric(): bool
    {
        return $this === self::Number || $this === self::Currency;
    }

    /**
     * Types allowed as columns inside a table field.
     *
     * @return list<self>
     */
    public static function columnTypes(): array
    {
        return [self::Text, self::Number, self::Currency, self::Date];
    }
}
