<?php

namespace App\Services\Demo;

use App\Enums\DocumentStatus;
use Carbon\CarbonImmutable;

/**
 * Realistic sample documents for fictional companies and people. The same
 * values render the PDF and pre-fill the extraction, so the demo works with
 * no AI calls. Each sample is placed in a review state that shows off a
 * feature: a total that does not add up, a smudged invoice number, a
 * reviewer correction, and so on.
 *
 * @phpstan-type Sample array{
 *     key: string,
 *     type: 'invoice'|'receipt'|'cv',
 *     file_name: string,
 *     status: DocumentStatus,
 *     uploaded_days_ago: int,
 *     reviewed_days_ago?: int,
 *     rejection_reason?: string,
 *     values: array<string, mixed>,
 *     ai_values?: array<string, mixed>,
 *     confidence?: array<string, 'high'|'medium'|'low'>,
 *     snippets?: array<string, string>,
 *     render?: array<string, mixed>
 * }
 */
class SampleDocuments
{
    public const string BUYER = 'Tallowbrook Trading Ltd';

    public const string BUYER_ADDRESS = '400 Harbour Row, Suite 12, Portwell, OR 97035';

    /**
     * @return list<Sample>
     */
    public function all(?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::today();
        $date = fn (int $daysAgo): string => $today->subDays($daysAgo)->toDateString();
        $due = fn (int $daysAgo, int $terms = 30): string => $today->subDays($daysAgo)->addDays($terms)->toDateString();

        return [
            [
                'key' => 'invoice-halvorsen',
                'type' => 'invoice',
                'file_name' => 'Halvorsen-Industrial-INV-20931.pdf',
                'status' => DocumentStatus::Approved,
                'uploaded_days_ago' => 9,
                'reviewed_days_ago' => 8,
                'values' => [
                    'supplier_name' => 'Halvorsen Industrial Supply',
                    'supplier_address' => '12 Quarry Lane, Brightfield, OH 44101',
                    'invoice_number' => 'INV-20931',
                    'invoice_date' => $date(11),
                    'due_date' => $due(11),
                    'purchase_order_number' => 'PO-4471',
                    'currency' => 'USD',
                    'subtotal' => 1400.00,
                    'tax' => 115.50,
                    'total' => 1515.50,
                    'line_items' => [
                        ['description' => 'Heavy-duty pallet racking bay', 'quantity' => 4, 'unit_price' => 212.50, 'amount' => 850.00],
                        ['description' => 'Installation labour (hours)', 'quantity' => 6, 'unit_price' => 75.00, 'amount' => 450.00],
                        ['description' => 'Floor anchor kit', 'quantity' => 8, 'unit_price' => 12.50, 'amount' => 100.00],
                    ],
                ],
                'snippets' => ['invoice_number' => 'Invoice No. INV-20931', 'total' => 'TOTAL DUE $1,515.50'],
                'render' => ['tax_label' => 'Sales tax (8.25%)', 'terms' => 'Net 30'],
            ],
            [
                'key' => 'invoice-brightwater',
                'type' => 'invoice',
                'file_name' => 'Brightwater-Office-Co-BW-7781.pdf',
                'status' => DocumentStatus::Approved,
                'uploaded_days_ago' => 6,
                'reviewed_days_ago' => 5,
                'values' => [
                    'supplier_name' => 'Brightwater Office Co.',
                    'supplier_address' => '88 Linden Avenue, Clearfield, PA 16830',
                    'invoice_number' => 'BW-7781',
                    'invoice_date' => $date(8),
                    'due_date' => $due(8, 15),
                    'purchase_order_number' => 'PO-4502',
                    'currency' => 'USD',
                    'subtotal' => 3325.00,
                    'tax' => 232.75,
                    'total' => 3557.75,
                    'line_items' => [
                        ['description' => 'Ergonomic task chair', 'quantity' => 5, 'unit_price' => 289.00, 'amount' => 1445.00],
                        ['description' => 'Sit-stand desk frame', 'quantity' => 5, 'unit_price' => 340.00, 'amount' => 1700.00],
                        ['description' => 'Delivery and assembly', 'quantity' => 1, 'unit_price' => 180.00, 'amount' => 180.00],
                    ],
                ],
                // The AI read the US-style date as day/month; the reviewer corrected it.
                'ai_values' => ['invoice_date' => $this->misreadDate($today->subDays(8))],
                'confidence' => ['invoice_date' => 'medium'],
                'render' => ['tax_label' => 'Sales tax (7%)', 'terms' => 'Net 15'],
            ],
            [
                'key' => 'invoice-kestrel',
                'type' => 'invoice',
                'file_name' => 'Kestrel-Logistics-KL-1093.pdf',
                'status' => DocumentStatus::NeedsReview,
                'uploaded_days_ago' => 1,
                'values' => [
                    'supplier_name' => 'Kestrel Logistics',
                    'supplier_address' => '1550 Freightway Drive, Millbrook, NE 68046',
                    'invoice_number' => 'KL-1093',
                    'invoice_date' => $date(3),
                    'due_date' => $due(3),
                    'purchase_order_number' => null,
                    'currency' => 'USD',
                    // The supplier's subtotal is 90.00 higher than its own line items.
                    'subtotal' => 2742.40,
                    'tax' => 0.00,
                    'total' => 2742.40,
                    'line_items' => [
                        ['description' => 'Full truckload, Denver to Omaha', 'quantity' => 1, 'unit_price' => 2150.00, 'amount' => 2150.00],
                        ['description' => 'Liftgate service', 'quantity' => 2, 'unit_price' => 95.00, 'amount' => 190.00],
                        ['description' => 'Fuel surcharge', 'quantity' => 1, 'unit_price' => 312.40, 'amount' => 312.40],
                    ],
                ],
                'confidence' => ['purchase_order_number' => 'low'],
                'snippets' => ['subtotal' => 'Subtotal 2,742.40'],
                'render' => ['tax_label' => 'Tax (exempt)', 'terms' => 'Net 30'],
            ],
            [
                'key' => 'invoice-mapleford',
                'type' => 'invoice',
                'file_name' => 'Mapleford-Print-Studio-MPS-0457.pdf',
                'status' => DocumentStatus::NeedsReview,
                'uploaded_days_ago' => 1,
                'values' => [
                    'supplier_name' => 'Mapleford Print Studio',
                    'supplier_address' => '7 Tannery Yard, Ashcombe, VT 05401',
                    'invoice_number' => 'MPS-0457',
                    'invoice_date' => $date(2),
                    'due_date' => $due(2),
                    'purchase_order_number' => 'PO-4519',
                    'currency' => 'USD',
                    'subtotal' => 1310.00,
                    'tax' => 78.60,
                    'total' => 1388.60,
                    'line_items' => [
                        ['description' => 'Trade show banner, 3 m', 'quantity' => 2, 'unit_price' => 145.00, 'amount' => 290.00],
                        ['description' => 'Tri-fold brochures, A4', 'quantity' => 2000, 'unit_price' => 0.42, 'amount' => 840.00],
                        ['description' => 'Design proof rounds', 'quantity' => 3, 'unit_price' => 60.00, 'amount' => 180.00],
                    ],
                ],
                // Due date only stated as "Net 30"; the PO number is handwritten.
                'confidence' => ['due_date' => 'medium', 'purchase_order_number' => 'low'],
                'snippets' => ['due_date' => 'Terms: Net 30', 'purchase_order_number' => 'PO 4519 (handwritten)'],
                'render' => ['tax_label' => 'Sales tax (6%)', 'terms' => 'Net 30', 'hide_due_date' => true, 'handwritten_po' => true],
            ],
            [
                'key' => 'invoice-nordlicht',
                'type' => 'invoice',
                'file_name' => 'Nordlicht-Kaffeeroesterei-scan.pdf',
                'status' => DocumentStatus::NeedsReview,
                'uploaded_days_ago' => 0,
                'values' => [
                    'supplier_name' => 'Nordlicht Kaffeerösterei GmbH',
                    'supplier_address' => 'Speicherstraße 21, 20457 Hafenstadt, Germany',
                    'invoice_number' => null,
                    'invoice_date' => $date(4),
                    'due_date' => $due(4, 14),
                    'purchase_order_number' => null,
                    'currency' => 'EUR',
                    'subtotal' => 366.20,
                    'tax' => 69.58,
                    'total' => 435.78,
                    'line_items' => [
                        ['description' => 'Espresso blend, 1 kg', 'quantity' => 12, 'unit_price' => 18.50, 'amount' => 222.00],
                        ['description' => 'Decaf blend, 1 kg', 'quantity' => 4, 'unit_price' => 19.80, 'amount' => 79.20],
                        ['description' => 'Grinder service', 'quantity' => 1, 'unit_price' => 65.00, 'amount' => 65.00],
                    ],
                ],
                // The invoice number is smudged on the scan.
                'confidence' => ['invoice_number' => 'low', 'supplier_address' => 'medium'],
                'render' => ['tax_label' => 'MwSt. / VAT (19%)', 'terms' => '14 Tage netto', 'smudged_number' => true],
            ],
            [
                'key' => 'invoice-orchid-lane',
                'type' => 'invoice',
                'file_name' => 'Orchid-Lane-Catering-OLC-332.pdf',
                'status' => DocumentStatus::Rejected,
                'uploaded_days_ago' => 4,
                'reviewed_days_ago' => 3,
                'rejection_reason' => 'Duplicate of another document',
                'values' => [
                    'supplier_name' => 'Orchid Lane Catering',
                    'supplier_address' => '230 Orchid Lane, Fairhaven, MA 02719',
                    'invoice_number' => 'OLC-332',
                    'invoice_date' => $date(6),
                    'due_date' => $due(6, 14),
                    'purchase_order_number' => null,
                    'currency' => 'USD',
                    'subtotal' => 450.00,
                    'tax' => 36.00,
                    'total' => 486.00,
                    'line_items' => [
                        ['description' => 'Working lunch, per person', 'quantity' => 18, 'unit_price' => 22.00, 'amount' => 396.00],
                        ['description' => 'Coffee and tea service', 'quantity' => 1, 'unit_price' => 54.00, 'amount' => 54.00],
                    ],
                ],
                'render' => ['tax_label' => 'Sales tax (8%)', 'terms' => 'Due in 14 days'],
            ],
            [
                'key' => 'invoice-ridgeback',
                'type' => 'invoice',
                'file_name' => 'Ridgeback-Software-RS-2026-118.pdf',
                'status' => DocumentStatus::Approved,
                'uploaded_days_ago' => 3,
                'reviewed_days_ago' => 2,
                'values' => [
                    'supplier_name' => 'Ridgeback Software Ltd',
                    'supplier_address' => 'Unit 4, Wharfside Studios, Kingsmere KM3 9TX, United Kingdom',
                    'invoice_number' => 'RS-2026-118',
                    'invoice_date' => $date(5),
                    'due_date' => $due(5),
                    'purchase_order_number' => 'PO-4488',
                    'currency' => 'GBP',
                    'subtotal' => 3050.00,
                    'tax' => 610.00,
                    'total' => 3660.00,
                    'line_items' => [
                        ['description' => 'Annual licence, 25 seats', 'quantity' => 25, 'unit_price' => 96.00, 'amount' => 2400.00],
                        ['description' => 'Onboarding workshop', 'quantity' => 1, 'unit_price' => 650.00, 'amount' => 650.00],
                    ],
                ],
                // The AI misread the VAT; the reviewer fixed it.
                'ai_values' => ['tax' => 601.00],
                'confidence' => ['tax' => 'medium'],
                'render' => ['tax_label' => 'VAT (20%)', 'terms' => 'Net 30'],
            ],
            [
                'key' => 'receipt-copper-kettle',
                'type' => 'receipt',
                'file_name' => 'receipt-copper-kettle-cafe.pdf',
                'status' => DocumentStatus::Approved,
                'uploaded_days_ago' => 2,
                'reviewed_days_ago' => 1,
                'values' => [
                    'merchant_name' => 'The Copper Kettle Café',
                    'merchant_address' => '5 Market Steps, Portwell, OR 97035',
                    'receipt_number' => '000482',
                    'purchase_date' => $date(3),
                    'payment_method' => 'Visa ending 4421',
                    'currency' => 'USD',
                    'subtotal' => 14.00,
                    'tax' => 1.12,
                    'total' => 15.12,
                    'line_items' => [
                        ['description' => 'Flat white', 'quantity' => 2, 'amount' => 7.60],
                        ['description' => 'Almond croissant', 'quantity' => 2, 'amount' => 6.40],
                    ],
                ],
            ],
            [
                'key' => 'receipt-fernhill',
                'type' => 'receipt',
                'file_name' => 'receipt-fernhill-hardware-photo.pdf',
                'status' => DocumentStatus::NeedsReview,
                'uploaded_days_ago' => 0,
                'values' => [
                    'merchant_name' => 'Fernhill Hardware',
                    'merchant_address' => '19 Mill Road, Fernhill, OR 97121',
                    'receipt_number' => 'T-55190',
                    'purchase_date' => $date(1),
                    'payment_method' => 'Mastercard ending 0938',
                    'currency' => 'USD',
                    'subtotal' => 49.98,
                    'tax' => 4.12,
                    'total' => 54.10,
                    'line_items' => [
                        ['description' => 'Masonry drill bit set', 'quantity' => 1, 'amount' => 24.99],
                        ['description' => 'Wall plugs, pack of 100', 'quantity' => 1, 'amount' => 6.49],
                        ['description' => 'Spirit level, 600 mm', 'quantity' => 1, 'amount' => 18.50],
                    ],
                ],
                // A crumpled photo: the total is hard to read.
                'confidence' => ['total' => 'low', 'receipt_number' => 'medium'],
                'render' => ['faded_total' => true],
            ],
            [
                'key' => 'cv-okonkwo-reyes',
                'type' => 'cv',
                'file_name' => 'CV-Amara-Okonkwo-Reyes.pdf',
                'status' => DocumentStatus::Approved,
                'uploaded_days_ago' => 7,
                'reviewed_days_ago' => 6,
                'values' => [
                    'full_name' => 'Amara Okonkwo-Reyes',
                    'email' => 'amara.okonkwo@mailbox.test',
                    'phone' => '+1 503 555 0142',
                    'location' => 'Portwell, Oregon, USA',
                    'profile_url' => 'portfolio.amara-or.test',
                    'summary' => 'Finance operations lead with nine years in accounts payable automation. Cut invoice processing time by 60% at a 400-person distributor.',
                    'skills' => ['Accounts payable', 'ERP migrations', 'Excel and Power Query', 'SQL', 'Process design', 'Team leadership'],
                    'work_history' => [
                        ['employer' => 'Granite Peak Distribution', 'job_title' => 'Finance Operations Lead', 'start_date' => '2021-04', 'end_date' => 'Present', 'highlights' => 'Led AP automation; invoice cycle time down from 9 to 3.5 days.'],
                        ['employer' => 'Bluefern Health Partners', 'job_title' => 'Senior AP Analyst', 'start_date' => '2017-08', 'end_date' => '2021-03', 'highlights' => 'Ran month-end close for 14 clinics.'],
                    ],
                    'education' => [
                        ['institution' => 'Cascade State University', 'qualification' => 'BSc', 'field_of_study' => 'Accounting', 'graduation_year' => '2016'],
                    ],
                ],
            ],
            [
                'key' => 'cv-lindqvist',
                'type' => 'cv',
                'file_name' => 'Tobias_Lindqvist_Resume.pdf',
                'status' => DocumentStatus::NeedsReview,
                'uploaded_days_ago' => 1,
                'values' => [
                    'full_name' => 'Tobias Lindqvist',
                    'email' => 'tobias.lindqvist@post.test',
                    'phone' => '+46 70 555 01 88',
                    'location' => 'Norrhamn, Sweden',
                    'profile_url' => null,
                    'summary' => 'Warehouse operations supervisor moving into supply chain analytics. Certified in lean warehousing.',
                    'skills' => ['Warehouse management systems', 'Lean', 'Forklift certification', 'Python (basic)', 'Swedish', 'English'],
                    'work_history' => [
                        ['employer' => 'Nordvik Freight AB', 'job_title' => 'Operations Supervisor', 'start_date' => '2020', 'end_date' => 'Present', 'highlights' => 'Supervises 22 staff across two shifts.'],
                        ['employer' => 'Lövgren Retail Group', 'job_title' => 'Inventory Coordinator', 'start_date' => '2016', 'end_date' => '2020', 'highlights' => 'Introduced cycle counting; shrinkage down 18%.'],
                    ],
                    'education' => [
                        ['institution' => 'Norrhamn Polytechnic', 'qualification' => 'Diploma', 'field_of_study' => 'Logistics', 'graduation_year' => '2015'],
                    ],
                ],
                // Only years are given for each role.
                'confidence' => ['work_history' => 'medium', 'profile_url' => 'low'],
            ],
            [
                'key' => 'cv-hartwell',
                'type' => 'cv',
                'file_name' => 'Mei-Ling-Hartwell-CV-2026.pdf',
                'status' => DocumentStatus::NeedsReview,
                'uploaded_days_ago' => 0,
                'values' => [
                    'full_name' => 'Mei-Ling Hartwell',
                    'email' => 'meiling.hartwell@inbox.test',
                    'phone' => '+1 415 555 0177',
                    'location' => 'Bayview, California, USA',
                    'profile_url' => 'meilinghartwell.dev.test',
                    'summary' => 'Full-stack developer focused on internal tools for finance teams.',
                    'skills' => ['PHP', 'Laravel', 'TypeScript', 'React', 'PostgreSQL', 'Testing'],
                    'work_history' => [
                        ['employer' => 'Quillstone Labs', 'job_title' => 'Software Engineer', 'start_date' => '2022-01', 'end_date' => 'Present', 'highlights' => 'Built the expense approval platform used by 3,000 staff.'],
                        ['employer' => 'Harbourline Insurance', 'job_title' => 'Junior Developer', 'start_date' => '2019-09', 'end_date' => '2021-12', 'highlights' => 'Maintained claims intake forms and reporting.'],
                    ],
                    'education' => [
                        ['institution' => 'Bayview Institute of Technology', 'qualification' => 'BSc', 'field_of_study' => 'Computer Science', 'graduation_year' => '2019'],
                    ],
                ],
                'confidence' => ['phone' => 'medium'],
            ],
        ];
    }

    /**
     * A plausible misreading of a date that always differs from it: day and
     * month swapped when that is a valid, different date, otherwise a month
     * earlier.
     */
    private function misreadDate(CarbonImmutable $date): string
    {
        return $date->day <= 12 && $date->day !== $date->month
            ? sprintf('%04d-%02d-%02d', $date->year, $date->day, $date->month)
            : $date->subMonthNoOverflow()->toDateString();
    }
}
