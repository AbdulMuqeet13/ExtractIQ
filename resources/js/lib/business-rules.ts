import type { ConfiguredRule } from '@/types';

export type RuleViolation = {
    rule: string;
    message: string;
    fields: string[];
    rows: number[];
};

/**
 * Mirrors App\Services\DocumentTypes\BusinessRuleChecker so reviewers see
 * totals re-check instantly while editing. The server re-validates on save.
 */
const TOLERANCE = 0.01;

export function toNumber(value: unknown): number | null {
    if (typeof value === 'number') {
        return Number.isFinite(value) ? value : null;
    }

    if (typeof value === 'string') {
        const normalized = value.replace(/[,\s]/g, '').trim();

        if (normalized === '' || Number.isNaN(Number(normalized))) {
            return null;
        }

        return Number(normalized);
    }

    return null;
}

function rows(
    values: Record<string, unknown>,
    key: string,
): Record<string, unknown>[] {
    const value = values[key];

    return Array.isArray(value) ? (value as Record<string, unknown>[]) : [];
}

function equal(left: number, right: number): boolean {
    return Math.abs(left - right) <= TOLERANCE + 1e-9;
}

function money(amount: number): string {
    return amount.toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}

function quantity(amount: number): string {
    return Number.isInteger(amount)
        ? amount.toLocaleString('en-US')
        : String(Number(amount.toFixed(4)));
}

export function checkRules(
    rules: ConfiguredRule[],
    values: Record<string, unknown>,
): RuleViolation[] {
    const violations: RuleViolation[] = [];

    for (const { rule, fields: mapping } of rules) {
        if (rule === 'line_items_sum_to_subtotal') {
            const subtotal = toNumber(values[mapping.subtotal]);
            const amounts = rows(values, mapping.line_items)
                .map((row) => toNumber(row?.[mapping.amount_column]))
                .filter((amount): amount is number => amount !== null);

            if (subtotal === null || amounts.length === 0) {
                continue;
            }

            const sum = amounts.reduce((total, amount) => total + amount, 0);

            if (!equal(sum, subtotal)) {
                violations.push({
                    rule,
                    message: `Line items add up to ${money(sum)}, but the subtotal is ${money(subtotal)} (difference ${money(subtotal - sum)}).`,
                    fields: [mapping.line_items, mapping.subtotal],
                    rows: [],
                });
            }
        }

        if (rule === 'subtotal_plus_tax_equals_total') {
            const subtotal = toNumber(values[mapping.subtotal]);
            const tax = toNumber(values[mapping.tax]);
            const total = toNumber(values[mapping.total]);

            if (
                subtotal === null ||
                tax === null ||
                total === null ||
                equal(subtotal + tax, total)
            ) {
                continue;
            }

            violations.push({
                rule,
                message: `Subtotal ${money(subtotal)} + tax ${money(tax)} = ${money(subtotal + tax)}, but the total is ${money(total)}.`,
                fields: [mapping.subtotal, mapping.tax, mapping.total],
                rows: [],
            });
        }

        if (rule === 'line_item_quantity_times_unit_price') {
            rows(values, mapping.line_items).forEach((row, index) => {
                const qty = toNumber(row?.[mapping.quantity_column]);
                const unitPrice = toNumber(row?.[mapping.unit_price_column]);
                const amount = toNumber(row?.[mapping.amount_column]);

                if (
                    qty === null ||
                    unitPrice === null ||
                    amount === null ||
                    equal(qty * unitPrice, amount)
                ) {
                    return;
                }

                violations.push({
                    rule,
                    message: `Line ${index + 1}: ${quantity(qty)} × ${money(unitPrice)} = ${money(qty * unitPrice)}, but the amount is ${money(amount)}.`,
                    fields: [mapping.line_items],
                    rows: [index],
                });
            });
        }
    }

    return violations;
}
