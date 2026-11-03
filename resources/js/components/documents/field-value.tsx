import { formatAmount, formatDate } from '@/lib/format';
import type { ExtractedField } from '@/types';

export function isEmptyValue(value: unknown): boolean {
    return (
        value === null ||
        value === undefined ||
        value === '' ||
        (Array.isArray(value) && value.length === 0)
    );
}

export function formatScalar(dataType: string, value: unknown): string {
    if (isEmptyValue(value)) {
        return '—';
    }

    if (dataType === 'currency') {
        return formatAmount(value);
    }

    if (dataType === 'date') {
        return formatDate(value);
    }

    return String(value);
}

/**
 * Read-only rendering of an extracted value for any data type.
 */
export function FieldValue({ field }: { field: ExtractedField }) {
    if (isEmptyValue(field.value)) {
        return <span className="text-slate-400 italic">Not found</span>;
    }

    if (field.data_type === 'list' && Array.isArray(field.value)) {
        return (
            <div className="flex flex-wrap gap-1.5">
                {field.value.map((item, index) => (
                    <span
                        key={index}
                        className="rounded-md bg-slate-100 px-2 py-0.5 text-xs text-slate-700"
                    >
                        {String(item)}
                    </span>
                ))}
            </div>
        );
    }

    if (field.data_type === 'table' && Array.isArray(field.value)) {
        const columns = field.columns ?? [];

        return (
            <div className="overflow-x-auto rounded-lg ring-1 ring-slate-200">
                <table className="min-w-full divide-y divide-slate-200 text-xs">
                    <thead className="bg-slate-50 text-left text-slate-500">
                        <tr>
                            {columns.map((column) => (
                                <th
                                    key={column.key}
                                    className={`px-3 py-2 font-medium ${column.data_type === 'currency' || column.data_type === 'number' ? 'text-right' : ''}`}
                                >
                                    {column.label}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100 bg-white">
                        {(field.value as Record<string, unknown>[]).map(
                            (row, rowIndex) => (
                                <tr key={rowIndex}>
                                    {columns.map((column) => (
                                        <td
                                            key={column.key}
                                            className={`px-3 py-2 text-slate-700 ${column.data_type === 'currency' || column.data_type === 'number' ? 'text-right tabular-nums' : ''}`}
                                        >
                                            {formatScalar(
                                                column.data_type,
                                                row[column.key],
                                            )}
                                        </td>
                                    ))}
                                </tr>
                            ),
                        )}
                    </tbody>
                </table>
            </div>
        );
    }

    return (
        <span
            className={
                field.data_type === 'currency' || field.data_type === 'number'
                    ? 'tabular-nums'
                    : ''
            }
        >
            {formatScalar(field.data_type, field.value)}
        </span>
    );
}
