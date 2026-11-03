import { TrashIcon } from '@/components/icons';
import { Field } from '@/components/ui/field';
import { Select } from '@/components/ui/select';
import type { FieldDraft, RuleDraft } from '@/lib/document-type-draft';
import type { BusinessRuleOption } from '@/types';

type RuleEditorProps = {
    rule: RuleDraft;
    index: number;
    definition: BusinessRuleOption | undefined;
    fields: FieldDraft[];
    errors: Record<string, string>;
    onChange: (fields: Record<string, string>) => void;
    onRemove: () => void;
};

export function RuleEditor({
    rule,
    index,
    definition,
    fields,
    errors,
    onChange,
    onRemove,
}: RuleEditorProps) {
    if (!definition) {
        return null;
    }

    function optionsFor(parameter: BusinessRuleOption['parameters'][number]) {
        if (parameter.kind === 'field') {
            return fields
                .filter(
                    (field) =>
                        field.key &&
                        parameter.accepts.includes(field.data_type),
                )
                .map((field) => ({
                    value: field.key,
                    label: field.label || field.key,
                }));
        }

        const table = fields.find(
            (field) => field.key === rule.fields[parameter.table ?? ''],
        );

        return (table?.columns ?? [])
            .filter(
                (column) =>
                    column.key && parameter.accepts.includes(column.data_type),
            )
            .map((column) => ({
                value: column.key,
                label: column.label || column.key,
            }));
    }

    return (
        <li className="rounded-xl bg-white p-4 ring-1 ring-slate-200">
            <div className="flex items-start justify-between gap-4">
                <div>
                    <p className="text-sm font-medium text-slate-900">
                        {definition.label}
                    </p>
                    <p className="mt-0.5 text-xs text-slate-500">
                        {definition.description}
                    </p>
                </div>
                <button
                    type="button"
                    onClick={onRemove}
                    className="rounded p-1 text-slate-400 hover:bg-rose-50 hover:text-rose-600"
                >
                    <span className="sr-only">Remove check</span>
                    <TrashIcon className="size-4" />
                </button>
            </div>
            <div className="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                {definition.parameters.map((parameter) => {
                    const id = `${rule.uid}-${parameter.key}`;
                    const error =
                        errors[
                            `business_rules.${index}.fields.${parameter.key}`
                        ];

                    return (
                        <Field
                            key={parameter.key}
                            label={parameter.label}
                            htmlFor={id}
                            error={error}
                        >
                            <Select
                                id={id}
                                value={rule.fields[parameter.key] ?? ''}
                                aria-invalid={Boolean(error)}
                                onChange={(event) =>
                                    onChange({
                                        ...rule.fields,
                                        [parameter.key]: event.target.value,
                                    })
                                }
                            >
                                <option value="">Choose…</option>
                                {optionsFor(parameter).map((option) => (
                                    <option
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </option>
                                ))}
                            </Select>
                        </Field>
                    );
                })}
            </div>
        </li>
    );
}
