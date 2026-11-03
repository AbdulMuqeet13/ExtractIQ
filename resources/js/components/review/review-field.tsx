import { forwardRef } from 'react';
import { ConfidenceBadge } from '@/components/documents/confidence-badge';
import { FieldValue } from '@/components/documents/field-value';
import { ExclamationIcon } from '@/components/icons';
import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import type { ExtractedField } from '@/types';
import { ListInput } from './list-input';
import { ScalarInput } from './scalar-input';
import { TableInput } from './table-input';

type ReviewFieldProps = {
    field: ExtractedField;
    value: unknown;
    issues: string[];
    flaggedRows: number[];
    isEditable: boolean;
    isActive: boolean;
    isEdited: boolean;
    onChange: (value: unknown) => void;
    onRevert: () => void;
    onFocus: () => void;
};

export const ReviewField = forwardRef<HTMLDivElement, ReviewFieldProps>(
    function ReviewField(
        {
            field,
            value,
            issues,
            flaggedRows,
            isEditable,
            isActive,
            isEdited,
            onChange,
            onRevert,
            onFocus,
        },
        ref,
    ) {
        const inputId = `field-${field.key}`;
        const hasIssues = issues.length > 0;
        const isUncertain =
            field.confidence === 'low' || field.confidence === 'medium';

        return (
            <div
                ref={ref}
                onFocusCapture={onFocus}
                data-field-key={field.key}
                className={cn(
                    'scroll-mt-24 border-l-4 px-5 py-4 transition-colors',
                    hasIssues
                        ? 'border-rose-400 bg-rose-50/50'
                        : isUncertain && !isEdited
                          ? 'border-amber-300 bg-amber-50/40'
                          : 'border-transparent',
                    isActive && 'ring-2 ring-primary ring-inset',
                )}
            >
                <div className="mb-1.5 flex flex-wrap items-center gap-2">
                    <label
                        htmlFor={inputId}
                        className="text-xs font-semibold tracking-wide text-slate-600 uppercase"
                    >
                        {field.label}
                    </label>
                    {!isEdited && field.confidence !== 'high' && (
                        <ConfidenceBadge confidence={field.confidence} />
                    )}
                    {isEdited && <Badge tone="primary">Edited</Badge>}
                    {isEdited && isEditable && (
                        <button
                            type="button"
                            onClick={onRevert}
                            className="text-xs text-slate-500 underline hover:text-slate-800"
                        >
                            Undo edit
                        </button>
                    )}
                </div>

                {!isEditable ? (
                    <div className="text-sm text-slate-900">
                        <FieldValue field={{ ...field, value }} />
                    </div>
                ) : field.data_type === 'table' ? (
                    <TableInput
                        columns={field.columns ?? []}
                        value={value}
                        flaggedRows={flaggedRows}
                        onChange={onChange}
                    />
                ) : field.data_type === 'list' ? (
                    <ListInput id={inputId} value={value} onChange={onChange} />
                ) : (
                    <ScalarInput
                        id={inputId}
                        dataType={field.data_type}
                        value={value}
                        onChange={onChange}
                        invalid={hasIssues}
                    />
                )}

                {field.source_snippet && !isEdited && (
                    <p
                        className="mt-1.5 truncate text-xs text-slate-400"
                        title={field.source_snippet}
                    >
                        Found as “{field.source_snippet}”
                    </p>
                )}

                {issues.map((issue) => (
                    <p
                        key={issue}
                        className="mt-1.5 flex items-start gap-1 text-xs text-rose-700"
                    >
                        <ExclamationIcon className="mt-px size-3.5 shrink-0" />
                        {issue}
                    </p>
                ))}
            </div>
        );
    },
);
