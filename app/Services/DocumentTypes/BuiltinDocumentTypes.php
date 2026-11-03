<?php

namespace App\Services\DocumentTypes;

use App\Enums\BusinessRule;
use App\Enums\FieldDataType;

/**
 * The document types every workspace starts with. Each account receives its
 * own editable copy, identified by builtin_key.
 *
 * @phpstan-type BuiltinDefinition array{
 *     builtin_key: string,
 *     name: string,
 *     description: string,
 *     minutes_per_document: int,
 *     fields: list<array{key: string, label: string, data_type: FieldDataType, is_required?: bool, description?: string, columns?: list<array{key: string, label: string, data_type: string, description?: string}>}>,
 *     business_rules: list<array{rule: string, fields: array<string, string>}>
 * }
 */
class BuiltinDocumentTypes
{
    /**
     * @return list<BuiltinDefinition>
     */
    public function definitions(): array
    {
        return [$this->invoice(), $this->receipt(), $this->resume()];
    }

    /**
     * @return BuiltinDefinition
     */
    private function invoice(): array
    {
        return [
            'builtin_key' => 'invoice',
            'name' => 'Invoice',
            'description' => 'Supplier invoices and bills with line items, tax and totals.',
            'minutes_per_document' => 6,
            'fields' => [
                ['key' => 'supplier_name', 'label' => 'Supplier', 'data_type' => FieldDataType::Text, 'is_required' => true, 'description' => 'The company that issued the invoice, not the customer being billed.'],
                ['key' => 'supplier_address', 'label' => 'Supplier address', 'data_type' => FieldDataType::Text, 'description' => 'Full postal address of the supplier on one line.'],
                ['key' => 'invoice_number', 'label' => 'Invoice number', 'data_type' => FieldDataType::Text, 'is_required' => true, 'description' => 'The invoice or bill reference, exactly as printed.'],
                ['key' => 'invoice_date', 'label' => 'Invoice date', 'data_type' => FieldDataType::Date, 'is_required' => true, 'description' => 'The date the invoice was issued.'],
                ['key' => 'due_date', 'label' => 'Due date', 'data_type' => FieldDataType::Date, 'description' => 'The payment due date. Calculate it if only payment terms such as "Net 30" are given.'],
                ['key' => 'purchase_order_number', 'label' => 'PO number', 'data_type' => FieldDataType::Text, 'description' => 'The customer purchase order reference, if any.'],
                ['key' => 'currency', 'label' => 'Currency', 'data_type' => FieldDataType::Text, 'is_required' => true, 'description' => 'The three-letter ISO 4217 code, such as USD, EUR or GBP. Infer it from the currency symbol if needed.'],
                ['key' => 'subtotal', 'label' => 'Subtotal', 'data_type' => FieldDataType::Currency, 'description' => 'Total before tax.'],
                ['key' => 'tax', 'label' => 'Tax', 'data_type' => FieldDataType::Currency, 'description' => 'Total tax (VAT, GST or sales tax). Use 0 if the invoice states no tax.'],
                ['key' => 'total', 'label' => 'Total', 'data_type' => FieldDataType::Currency, 'is_required' => true, 'description' => 'The final amount due including tax.'],
                ['key' => 'line_items', 'label' => 'Line items', 'data_type' => FieldDataType::Table, 'description' => 'Every billed item or service line.', 'columns' => [
                    ['key' => 'description', 'label' => 'Description', 'data_type' => 'text'],
                    ['key' => 'quantity', 'label' => 'Qty', 'data_type' => 'number'],
                    ['key' => 'unit_price', 'label' => 'Unit price', 'data_type' => 'currency'],
                    ['key' => 'amount', 'label' => 'Amount', 'data_type' => 'currency', 'description' => 'Line total before tax.'],
                ]],
            ],
            'business_rules' => [
                ['rule' => BusinessRule::LineItemsSumToSubtotal->value, 'fields' => ['line_items' => 'line_items', 'amount_column' => 'amount', 'subtotal' => 'subtotal']],
                ['rule' => BusinessRule::SubtotalPlusTaxEqualsTotal->value, 'fields' => ['subtotal' => 'subtotal', 'tax' => 'tax', 'total' => 'total']],
                ['rule' => BusinessRule::LineItemQuantityTimesUnitPrice->value, 'fields' => ['line_items' => 'line_items', 'quantity_column' => 'quantity', 'unit_price_column' => 'unit_price', 'amount_column' => 'amount']],
            ],
        ];
    }

    /**
     * @return BuiltinDefinition
     */
    private function receipt(): array
    {
        return [
            'builtin_key' => 'receipt',
            'name' => 'Receipt',
            'description' => 'Till receipts and card slips for expenses.',
            'minutes_per_document' => 3,
            'fields' => [
                ['key' => 'merchant_name', 'label' => 'Merchant', 'data_type' => FieldDataType::Text, 'is_required' => true, 'description' => 'The shop, restaurant or service provider.'],
                ['key' => 'merchant_address', 'label' => 'Merchant address', 'data_type' => FieldDataType::Text],
                ['key' => 'receipt_number', 'label' => 'Receipt number', 'data_type' => FieldDataType::Text, 'description' => 'Receipt, transaction or order number.'],
                ['key' => 'purchase_date', 'label' => 'Purchase date', 'data_type' => FieldDataType::Date, 'is_required' => true],
                ['key' => 'payment_method', 'label' => 'Payment method', 'data_type' => FieldDataType::Text, 'description' => 'For example "Visa ending 4421" or "Cash".'],
                ['key' => 'currency', 'label' => 'Currency', 'data_type' => FieldDataType::Text, 'is_required' => true, 'description' => 'The three-letter ISO 4217 code. Infer it from the currency symbol or the merchant address if needed.'],
                ['key' => 'subtotal', 'label' => 'Subtotal', 'data_type' => FieldDataType::Currency],
                ['key' => 'tax', 'label' => 'Tax', 'data_type' => FieldDataType::Currency, 'description' => 'Use 0 if the receipt states no tax.'],
                ['key' => 'total', 'label' => 'Total', 'data_type' => FieldDataType::Currency, 'is_required' => true, 'description' => 'The amount paid, including tax.'],
                ['key' => 'line_items', 'label' => 'Items', 'data_type' => FieldDataType::Table, 'columns' => [
                    ['key' => 'description', 'label' => 'Item', 'data_type' => 'text'],
                    ['key' => 'quantity', 'label' => 'Qty', 'data_type' => 'number'],
                    ['key' => 'amount', 'label' => 'Amount', 'data_type' => 'currency'],
                ]],
            ],
            'business_rules' => [
                ['rule' => BusinessRule::LineItemsSumToSubtotal->value, 'fields' => ['line_items' => 'line_items', 'amount_column' => 'amount', 'subtotal' => 'subtotal']],
                ['rule' => BusinessRule::SubtotalPlusTaxEqualsTotal->value, 'fields' => ['subtotal' => 'subtotal', 'tax' => 'tax', 'total' => 'total']],
            ],
        ];
    }

    /**
     * @return BuiltinDefinition
     */
    private function resume(): array
    {
        return [
            'builtin_key' => 'cv',
            'name' => 'CV / Resume',
            'description' => 'Candidate CVs and resumes for recruitment pipelines.',
            'minutes_per_document' => 8,
            'fields' => [
                ['key' => 'full_name', 'label' => 'Full name', 'data_type' => FieldDataType::Text, 'is_required' => true],
                ['key' => 'email', 'label' => 'Email', 'data_type' => FieldDataType::Email],
                ['key' => 'phone', 'label' => 'Phone', 'data_type' => FieldDataType::Text, 'description' => 'Include the country code if printed.'],
                ['key' => 'location', 'label' => 'Location', 'data_type' => FieldDataType::Text, 'description' => 'City and country.'],
                ['key' => 'profile_url', 'label' => 'Profile / portfolio URL', 'data_type' => FieldDataType::Text],
                ['key' => 'summary', 'label' => 'Summary', 'data_type' => FieldDataType::Text, 'description' => 'The candidate\'s own profile statement, or a two-sentence summary if there is none.'],
                ['key' => 'skills', 'label' => 'Skills', 'data_type' => FieldDataType::List, 'description' => 'Distinct skills, tools and languages, without duplicates.'],
                ['key' => 'work_history', 'label' => 'Work history', 'data_type' => FieldDataType::Table, 'description' => 'Most recent role first.', 'columns' => [
                    ['key' => 'employer', 'label' => 'Employer', 'data_type' => 'text'],
                    ['key' => 'job_title', 'label' => 'Job title', 'data_type' => 'text'],
                    ['key' => 'start_date', 'label' => 'Start', 'data_type' => 'text', 'description' => 'YYYY-MM if the month is known, otherwise YYYY.'],
                    ['key' => 'end_date', 'label' => 'End', 'data_type' => 'text', 'description' => 'YYYY-MM, YYYY, or "Present".'],
                    ['key' => 'highlights', 'label' => 'Highlights', 'data_type' => 'text', 'description' => 'Key achievements in one or two sentences.'],
                ]],
                ['key' => 'education', 'label' => 'Education', 'data_type' => FieldDataType::Table, 'columns' => [
                    ['key' => 'institution', 'label' => 'Institution', 'data_type' => 'text'],
                    ['key' => 'qualification', 'label' => 'Qualification', 'data_type' => 'text'],
                    ['key' => 'field_of_study', 'label' => 'Field of study', 'data_type' => 'text'],
                    ['key' => 'graduation_year', 'label' => 'Year', 'data_type' => 'text'],
                ]],
            ],
            'business_rules' => [],
        ];
    }
}
