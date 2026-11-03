import type { DragEvent } from 'react';
import {
    ChevronDownIcon,
    ChevronUpIcon,
    GripIcon,
    PlusIcon,
    TrashIcon,
} from '@/components/icons';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { InputError } from '@/components/ui/input-error';
import { Select } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import type { ColumnDraft, FieldDraft } from '@/lib/document-type-draft';
import { newColumn, toKey } from '@/lib/document-type-draft';
import { cn } from '@/lib/utils';
import type { DataTypeOption, FieldDataType } from '@/types';

type FieldEditorProps = {
    field: FieldDraft;
    index: number;
    total: number;
    expanded: boolean;
    dataTypes: DataTypeOption[];
    columnDataTypes: DataTypeOption[];
    errors: Record<string, string>;
    isDragTarget: boolean;
    onToggle: () => void;
    onChange: (patch: Partial<FieldDraft>) => void;
    onRemove: () => void;
    onMove: (direction: -1 | 1) => void;
    onDragStart: () => void;
    onDragOver: (event: DragEvent) => void;
    onDrop: () => void;
    onDragEnd: () => void;
};

export function FieldEditor({
    field,
    index,
    total,
    expanded,
    dataTypes,
    columnDataTypes,
    errors,
    isDragTarget,
    onToggle,
    onChange,
    onRemove,
    onMove,
    onDragStart,
    onDragOver,
    onDrop,
    onDragEnd,
}: FieldEditorProps) {
    const prefix = `fields.${index}`;
    const errorFor = (name: string) => errors[`${prefix}.${name}`];
    const hasErrors = Object.keys(errors).some((key) =>
        key.startsWith(`${prefix}.`),
    );
    const typeLabel =
        dataTypes.find((type) => type.value === field.data_type)?.label ??
        field.data_type;
    const selectedType = dataTypes.find(
        (type) => type.value === field.data_type,
    );

    function changeLabel(label: string) {
        onChange(field.keyTouched ? { label } : { label, key: toKey(label) });
    }

    function changeType(dataType: FieldDataType) {
        onChange({
            data_type: dataType,
            columns:
                dataType === 'table' && field.columns.length === 0
                    ? [newColumn()]
                    : field.columns,
        });
    }

    function changeColumn(columnIndex: number, patch: Partial<ColumnDraft>) {
        onChange({
            columns: field.columns.map((column, position) =>
                position === columnIndex ? { ...column, ...patch } : column,
            ),
        });
    }

    return (
        <li
            onDragOver={onDragOver}
            onDrop={onDrop}
            className={cn(
                'rounded-xl bg-white ring-1 transition',
                hasErrors ? 'ring-rose-300' : 'ring-slate-200',
                isDragTarget && 'ring-2 ring-primary',
            )}
        >
            <div className="flex items-center gap-2 px-3 py-2.5">
                <span
                    draggable
                    onDragStart={onDragStart}
                    onDragEnd={onDragEnd}
                    className="cursor-grab rounded p-1 text-slate-300 hover:text-slate-500 active:cursor-grabbing"
                    title="Drag to reorder"
                >
                    <GripIcon className="size-4" />
                </span>
                <button
                    type="button"
                    onClick={onToggle}
                    className="flex min-w-0 flex-1 items-center gap-3 text-left"
                    aria-expanded={expanded}
                >
                    <span className="truncate text-sm font-medium text-slate-900">
                        {field.label || (
                            <span className="text-slate-400">
                                Untitled field
                            </span>
                        )}
                    </span>
                    {field.key && (
                        <code className="hidden truncate text-xs text-slate-400 sm:inline">
                            {field.key}
                        </code>
                    )}
                    <span className="ml-auto flex shrink-0 items-center gap-1.5">
                        {field.is_required && (
                            <Badge tone="warning">Required</Badge>
                        )}
                        <Badge>{typeLabel}</Badge>
                        {hasErrors && (
                            <Badge tone="danger">Needs attention</Badge>
                        )}
                    </span>
                </button>
                <div className="flex shrink-0 items-center">
                    <button
                        type="button"
                        onClick={() => onMove(-1)}
                        disabled={index === 0}
                        className="rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700 disabled:opacity-30"
                    >
                        <span className="sr-only">Move up</span>
                        <ChevronUpIcon className="size-4" />
                    </button>
                    <button
                        type="button"
                        onClick={() => onMove(1)}
                        disabled={index === total - 1}
                        className="rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700 disabled:opacity-30"
                    >
                        <span className="sr-only">Move down</span>
                        <ChevronDownIcon className="size-4" />
                    </button>
                    <button
                        type="button"
                        onClick={onRemove}
                        disabled={total === 1}
                        className="rounded p-1 text-slate-400 hover:bg-rose-50 hover:text-rose-600 disabled:opacity-30"
                    >
                        <span className="sr-only">Remove field</span>
                        <TrashIcon className="size-4" />
                    </button>
                </div>
            </div>

            {expanded && (
                <div className="grid gap-4 border-t border-slate-100 px-4 py-4 sm:grid-cols-2">
                    <Field
                        label="Label"
                        htmlFor={`${field.uid}-label`}
                        error={errorFor('label')}
                    >
                        <Input
                            id={`${field.uid}-label`}
                            value={field.label}
                            onChange={(event) =>
                                changeLabel(event.target.value)
                            }
                            placeholder="e.g. Invoice number"
                            aria-invalid={Boolean(errorFor('label'))}
                            autoFocus={!field.label}
                        />
                    </Field>
                    <Field
                        label="Key"
                        htmlFor={`${field.uid}-key`}
                        error={errorFor('key')}
                        hint="Used in exports and webhooks."
                    >
                        <Input
                            id={`${field.uid}-key`}
                            value={field.key}
                            onChange={(event) =>
                                onChange({
                                    key: event.target.value,
                                    keyTouched: true,
                                })
                            }
                            className="font-mono"
                            aria-invalid={Boolean(errorFor('key'))}
                        />
                    </Field>
                    <Field
                        label="Type"
                        htmlFor={`${field.uid}-type`}
                        error={errorFor('data_type')}
                        hint={selectedType?.description}
                    >
                        <Select
                            id={`${field.uid}-type`}
                            value={field.data_type}
                            onChange={(event) =>
                                changeType(event.target.value as FieldDataType)
                            }
                        >
                            {dataTypes.map((type) => (
                                <option key={type.value} value={type.value}>
                                    {type.label}
                                </option>
                            ))}
                        </Select>
                    </Field>
                    <div className="flex items-end pb-2">
                        <label className="flex items-center gap-2 text-sm text-slate-700">
                            <Checkbox
                                checked={field.is_required}
                                onChange={(event) =>
                                    onChange({
                                        is_required: event.target.checked,
                                    })
                                }
                            />
                            Required: flag the document if this is missing
                        </label>
                    </div>
                    <Field
                        label="Guidance for the AI"
                        htmlFor={`${field.uid}-description`}
                        error={errorFor('description')}
                        hint="Explain where to find the value or how to format it."
                        className="sm:col-span-2"
                    >
                        <Textarea
                            id={`${field.uid}-description`}
                            value={field.description}
                            onChange={(event) =>
                                onChange({ description: event.target.value })
                            }
                            rows={2}
                            maxLength={300}
                            placeholder="e.g. The company that issued the invoice, not the customer."
                        />
                    </Field>

                    {field.data_type === 'table' && (
                        <ColumnsEditor
                            field={field}
                            prefix={prefix}
                            errors={errors}
                            columnDataTypes={columnDataTypes}
                            onChangeColumn={changeColumn}
                            onChange={onChange}
                        />
                    )}
                </div>
            )}
        </li>
    );
}

function ColumnsEditor({
    field,
    prefix,
    errors,
    columnDataTypes,
    onChangeColumn,
    onChange,
}: {
    field: FieldDraft;
    prefix: string;
    errors: Record<string, string>;
    columnDataTypes: DataTypeOption[];
    onChangeColumn: (index: number, patch: Partial<ColumnDraft>) => void;
    onChange: (patch: Partial<FieldDraft>) => void;
}) {
    return (
        <div className="rounded-lg bg-slate-50 p-4 ring-1 ring-slate-200 sm:col-span-2">
            <div className="mb-3 flex items-center justify-between">
                <p className="text-sm font-medium text-slate-700">
                    Table columns
                </p>
                <Button
                    size="sm"
                    variant="secondary"
                    onClick={() =>
                        onChange({ columns: [...field.columns, newColumn()] })
                    }
                    disabled={field.columns.length >= 12}
                >
                    <PlusIcon className="size-3.5" />
                    Add column
                </Button>
            </div>
            <InputError
                message={errors[`${prefix}.columns`]}
                className="mb-2"
            />
            <div className="space-y-2">
                {field.columns.map((column, columnIndex) => {
                    const columnPrefix = `${prefix}.columns.${columnIndex}`;
                    const columnError =
                        errors[`${columnPrefix}.label`] ??
                        errors[`${columnPrefix}.key`] ??
                        errors[`${columnPrefix}.data_type`];

                    return (
                        <div key={column.uid}>
                            <div className="grid grid-cols-[minmax(0,1fr)_minmax(0,1fr)_9rem_auto] items-center gap-2">
                                <Input
                                    aria-label="Column label"
                                    value={column.label}
                                    placeholder="Column label"
                                    onChange={(event) =>
                                        onChangeColumn(
                                            columnIndex,
                                            column.keyTouched
                                                ? { label: event.target.value }
                                                : {
                                                      label: event.target.value,
                                                      key: toKey(
                                                          event.target.value,
                                                      ),
                                                  },
                                        )
                                    }
                                    className="h-9"
                                />
                                <Input
                                    aria-label="Column key"
                                    value={column.key}
                                    placeholder="key"
                                    onChange={(event) =>
                                        onChangeColumn(columnIndex, {
                                            key: event.target.value,
                                            keyTouched: true,
                                        })
                                    }
                                    className="h-9 font-mono"
                                />
                                <Select
                                    aria-label="Column type"
                                    value={column.data_type}
                                    onChange={(event) =>
                                        onChangeColumn(columnIndex, {
                                            data_type: event.target
                                                .value as FieldDataType,
                                        })
                                    }
                                    className="h-9"
                                >
                                    {columnDataTypes.map((type) => (
                                        <option
                                            key={type.value}
                                            value={type.value}
                                        >
                                            {type.label}
                                        </option>
                                    ))}
                                </Select>
                                <button
                                    type="button"
                                    onClick={() =>
                                        onChange({
                                            columns: field.columns.filter(
                                                (_, position) =>
                                                    position !== columnIndex,
                                            ),
                                        })
                                    }
                                    disabled={field.columns.length === 1}
                                    className="rounded p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600 disabled:opacity-30"
                                >
                                    <span className="sr-only">
                                        Remove column
                                    </span>
                                    <TrashIcon className="size-4" />
                                </button>
                            </div>
                            <InputError
                                message={columnError}
                                className="mt-1"
                            />
                        </div>
                    );
                })}
            </div>
        </div>
    );
}
