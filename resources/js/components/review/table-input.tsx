import { PlusIcon, TrashIcon } from '@/components/icons';
import { Button } from '@/components/ui/button';
import { toNumber } from '@/lib/business-rules';
import { formatAmount } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { TableColumn } from '@/types';
import { ScalarInput } from './scalar-input';

type Row = Record<string, unknown>;

type TableInputProps = {
    columns: TableColumn[];
    value: unknown;
    flaggedRows: number[];
    onChange: (rows: Row[]) => void;
};

/**
 * Spreadsheet-style editor for line items, with live column totals.
 */
export function TableInput({
    columns,
    value,
    flaggedRows,
    onChange,
}: TableInputProps) {
    const rows: Row[] = Array.isArray(value) ? (value as Row[]) : [];
    const numericColumns = columns.filter(
        (column) =>
            column.data_type === 'currency' || column.data_type === 'number',
    );
    const totalColumns = columns.filter(
        (column) => column.data_type === 'currency',
    );

    function updateCell(rowIndex: number, key: string, cell: string) {
        onChange(
            rows.map((row, index) =>
                index === rowIndex ? { ...row, [key]: cell } : row,
            ),
        );
    }

    function addRow() {
        onChange([
            ...rows,
            Object.fromEntries(columns.map((column) => [column.key, null])),
        ]);
    }

    function removeRow(rowIndex: number) {
        onChange(rows.filter((_, index) => index !== rowIndex));
    }

    return (
        <div className="space-y-2">
            <div className="overflow-x-auto rounded-lg ring-1 ring-slate-200">
                <table className="min-w-full text-xs">
                    <thead className="bg-slate-50 text-left text-slate-500">
                        <tr>
                            <th className="w-8 px-2 py-2 font-medium">#</th>
                            {columns.map((column) => (
                                <th
                                    key={column.key}
                                    className={cn(
                                        'px-1.5 py-2 font-medium',
                                        numericColumns.includes(column) &&
                                            'text-right',
                                    )}
                                >
                                    {column.label}
                                </th>
                            ))}
                            <th className="w-8" />
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100 bg-white">
                        {rows.map((row, rowIndex) => (
                            <tr
                                key={rowIndex}
                                className={cn(
                                    flaggedRows.includes(rowIndex) &&
                                        'bg-rose-50',
                                )}
                            >
                                <td
                                    className={cn(
                                        'px-2 text-slate-400 tabular-nums',
                                        flaggedRows.includes(rowIndex) &&
                                            'font-semibold text-rose-600',
                                    )}
                                >
                                    {rowIndex + 1}
                                </td>
                                {columns.map((column) => (
                                    <td
                                        key={column.key}
                                        className={cn(
                                            'px-1 py-1',
                                            column.data_type === 'text'
                                                ? 'min-w-40'
                                                : 'min-w-24',
                                        )}
                                    >
                                        <ScalarInput
                                            compact
                                            dataType={column.data_type}
                                            value={row[column.key]}
                                            onChange={(cell) =>
                                                updateCell(
                                                    rowIndex,
                                                    column.key,
                                                    cell,
                                                )
                                            }
                                            aria-label={`${column.label}, line ${rowIndex + 1}`}
                                        />
                                    </td>
                                ))}
                                <td className="px-1">
                                    <button
                                        type="button"
                                        onClick={() => removeRow(rowIndex)}
                                        className="rounded p-1 text-slate-300 hover:bg-rose-50 hover:text-rose-600"
                                    >
                                        <span className="sr-only">
                                            Remove line {rowIndex + 1}
                                        </span>
                                        <TrashIcon className="size-3.5" />
                                    </button>
                                </td>
                            </tr>
                        ))}
                        {rows.length === 0 && (
                            <tr>
                                <td
                                    colSpan={columns.length + 2}
                                    className="px-3 py-4 text-center text-slate-400"
                                >
                                    No rows were found. Add them manually if
                                    needed.
                                </td>
                            </tr>
                        )}
                    </tbody>
                    {rows.length > 0 && totalColumns.length > 0 && (
                        <tfoot className="border-t border-slate-200 bg-slate-50 font-medium text-slate-700">
                            <tr>
                                <td className="px-2 py-2 text-slate-500">Σ</td>
                                {columns.map((column) => (
                                    <td
                                        key={column.key}
                                        className="px-2.5 py-2 text-right tabular-nums"
                                    >
                                        {totalColumns.includes(column)
                                            ? formatAmount(
                                                  rows.reduce(
                                                      (sum, row) =>
                                                          sum +
                                                          (toNumber(
                                                              row[column.key],
                                                          ) ?? 0),
                                                      0,
                                                  ),
                                              )
                                            : ''}
                                    </td>
                                ))}
                                <td />
                            </tr>
                        </tfoot>
                    )}
                </table>
            </div>
            <Button size="sm" variant="ghost" onClick={addRow}>
                <PlusIcon className="size-3.5" />
                Add line
            </Button>
        </div>
    );
}
