import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import type { FieldDataType } from '@/types';

type ScalarInputProps = {
    id?: string;
    dataType: FieldDataType;
    value: unknown;
    onChange: (value: string) => void;
    compact?: boolean;
    invalid?: boolean;
    'aria-label'?: string;
};

export function toInputString(value: unknown): string {
    if (value === null || value === undefined) {
        return '';
    }

    return typeof value === 'number' || typeof value === 'string'
        ? String(value)
        : '';
}

/**
 * One editable value. Numbers stay as typed text so "1,180.50" can be entered
 * naturally; the server normalises it on save.
 */
export function ScalarInput({
    id,
    dataType,
    value,
    onChange,
    compact = false,
    invalid = false,
    ...props
}: ScalarInputProps) {
    const isNumeric = dataType === 'number' || dataType === 'currency';
    const type =
        dataType === 'date' && /^\d{4}-\d{2}-\d{2}$/.test(toInputString(value))
            ? 'date'
            : dataType === 'email'
              ? 'email'
              : 'text';

    return (
        <Input
            id={id}
            type={type}
            inputMode={isNumeric ? 'decimal' : undefined}
            value={toInputString(value)}
            onChange={(event) => onChange(event.target.value)}
            aria-invalid={invalid}
            aria-label={props['aria-label']}
            placeholder={compact ? '' : 'Not found'}
            className={cn(
                isNumeric && 'text-right tabular-nums',
                compact && 'h-8 rounded-md px-2 text-xs shadow-none',
            )}
        />
    );
}
