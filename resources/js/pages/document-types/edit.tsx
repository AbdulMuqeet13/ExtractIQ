import { Head, router, useForm } from '@inertiajs/react';
import type { DragEvent, FormEvent } from 'react';
import { useEffect, useState } from 'react';
import { FieldEditor } from '@/components/document-types/field-editor';
import { RuleEditor } from '@/components/document-types/rule-editor';
import type { WebhookConfig } from '@/components/document-types/webhook-settings';
import { WebhookSettings } from '@/components/document-types/webhook-settings';
import { PlusIcon, ShieldCheckIcon, TrashIcon } from '@/components/icons';
import { Alert } from '@/components/ui/alert';
import { Button, ButtonLink } from '@/components/ui/button';
import { Card, CardBody, CardHeader } from '@/components/ui/card';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Select } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import type {
    ColumnDraft,
    DocumentTypeDraft,
    FieldDraft,
} from '@/lib/document-type-draft';
import {
    draftFrom,
    newField,
    suggestMapping,
    toPayload,
    uid,
} from '@/lib/document-type-draft';
import { destroy, index, store, update } from '@/routes/document-types';
import type { BusinessRuleOption, DataTypeOption, DocumentType } from '@/types';

type EditProps = {
    documentType: DocumentType | null;
    schemaPreview: Record<string, unknown> | null;
    webhook: WebhookConfig | null;
    dataTypes: DataTypeOption[];
    columnDataTypes: DataTypeOption[];
    businessRules: BusinessRuleOption[];
};

export default function EditDocumentType({
    documentType,
    schemaPreview,
    webhook,
    dataTypes,
    columnDataTypes,
    businessRules,
}: EditProps) {
    const form = useForm<DocumentTypeDraft>(draftFrom(documentType));
    const errors = form.errors as Record<string, string>;
    const [expanded, setExpanded] = useState<Set<string>>(
        () =>
            new Set(
                documentType ? [] : form.data.fields.map((field) => field.uid),
            ),
    );
    const [dragIndex, setDragIndex] = useState<number | null>(null);
    const [overIndex, setOverIndex] = useState<number | null>(null);
    const [isConfirmingDelete, setIsConfirmingDelete] = useState(false);
    const [isDeleting, setIsDeleting] = useState(false);

    useEffect(() => {
        const fieldsWithErrors = Object.keys(form.errors)
            .map((key) => /^fields\.(\d+)\./.exec(key)?.[1])
            .filter((position): position is string => position !== undefined)
            .map((position) => form.data.fields[Number(position)]?.uid)
            .filter((fieldUid): fieldUid is string => Boolean(fieldUid));

        if (fieldsWithErrors.length > 0) {
            setExpanded(
                (current) => new Set([...current, ...fieldsWithErrors]),
            );
        }
        // Only react to a new set of server errors.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [form.errors]);

    function setFields(fields: FieldDraft[]) {
        form.setData('fields', fields);
    }

    function updateField(position: number, patch: Partial<FieldDraft>) {
        const previous = form.data.fields[position];
        const next = { ...previous, ...patch };
        const fields = form.data.fields.map((field, current) =>
            current === position ? next : field,
        );

        form.setData((data) => ({
            ...data,
            fields,
            business_rules: renameRuleReferences(
                data.business_rules,
                previous,
                next,
            ),
        }));
    }

    function renameRuleReferences(
        rules: DocumentTypeDraft['business_rules'],
        previous: FieldDraft,
        next: FieldDraft,
    ) {
        const renamedColumns = new Map<string, string>();
        previous.columns.forEach((column: ColumnDraft) => {
            const updated = next.columns.find(
                (candidate) => candidate.uid === column.uid,
            );

            if (updated && updated.key !== column.key) {
                renamedColumns.set(column.key, updated.key);
            }
        });

        if (previous.key === next.key && renamedColumns.size === 0) {
            return rules;
        }

        return rules.map((rule) => {
            const definition = businessRules.find(
                (option) => option.value === rule.rule,
            );
            const fields = { ...rule.fields };

            definition?.parameters.forEach((parameter) => {
                if (
                    parameter.kind === 'field' &&
                    fields[parameter.key] === previous.key
                ) {
                    fields[parameter.key] = next.key;
                }

                if (
                    parameter.kind === 'column' &&
                    fields[parameter.table ?? ''] === next.key &&
                    renamedColumns.has(fields[parameter.key])
                ) {
                    fields[parameter.key] = renamedColumns.get(
                        fields[parameter.key],
                    )!;
                }
            });

            return { ...rule, fields };
        });
    }

    function addField() {
        const field = newField();
        setFields([...form.data.fields, field]);
        setExpanded((current) => new Set([...current, field.uid]));
    }

    function removeField(position: number) {
        setFields(
            form.data.fields.filter((_, current) => current !== position),
        );
    }

    function moveField(from: number, to: number) {
        if (to < 0 || to >= form.data.fields.length || from === to) {
            return;
        }

        const fields = [...form.data.fields];
        const [moved] = fields.splice(from, 1);
        fields.splice(to, 0, moved);
        setFields(fields);
    }

    function toggleField(fieldUid: string) {
        setExpanded((current) => {
            const next = new Set(current);

            if (next.has(fieldUid)) {
                next.delete(fieldUid);
            } else {
                next.add(fieldUid);
            }

            return next;
        });
    }

    function addRule(value: string) {
        const definition = businessRules.find(
            (option) => option.value === value,
        );

        if (!definition) {
            return;
        }

        form.setData('business_rules', [
            ...form.data.business_rules,
            {
                uid: uid(),
                rule: value,
                fields: suggestMapping(definition, form.data.fields),
            },
        ]);
    }

    function submit(event: FormEvent) {
        event.preventDefault();
        form.transform(toPayload);

        const options = { preserveScroll: true };

        if (documentType) {
            form.put(update.url(documentType.id), options);
        } else {
            form.post(store.url(), options);
        }
    }

    function deleteDocumentType() {
        if (!documentType) {
            return;
        }

        router.delete(destroy.url(documentType.id), {
            onStart: () => setIsDeleting(true),
            onFinish: () => {
                setIsDeleting(false);
                setIsConfirmingDelete(false);
            },
        });
    }

    const availableRules = businessRules.filter(
        (option) =>
            !form.data.business_rules.some(
                (rule) => rule.rule === option.value,
            ),
    );
    const hasErrors = Object.keys(form.errors).length > 0;

    return (
        <>
            <Head
                title={documentType ? documentType.name : 'New document type'}
            />

            <div className="space-y-8 pb-24">
                <form onSubmit={submit} className="space-y-8">
                    {documentType?.is_builtin && (
                        <Alert tone="info">
                            This is a built-in type. Changes only affect your
                            workspace, and documents you upload from now on.
                        </Alert>
                    )}

                    <Card>
                        <CardHeader
                            title="Details"
                            description="How this document type appears when uploading and reviewing."
                        />
                        <CardBody className="grid gap-5 sm:grid-cols-2">
                            <Field
                                label="Name"
                                htmlFor="name"
                                error={form.errors.name}
                            >
                                <Input
                                    id="name"
                                    value={form.data.name}
                                    onChange={(event) =>
                                        form.setData('name', event.target.value)
                                    }
                                    placeholder="e.g. Purchase order"
                                    maxLength={80}
                                    aria-invalid={Boolean(form.errors.name)}
                                    required
                                />
                            </Field>
                            <Field
                                label="Manual entry time (minutes)"
                                htmlFor="minutes_per_document"
                                error={form.errors.minutes_per_document}
                                hint="How long typing one up by hand takes. Used for the time saved estimate."
                            >
                                <Input
                                    id="minutes_per_document"
                                    type="number"
                                    min={1}
                                    max={240}
                                    value={form.data.minutes_per_document}
                                    onChange={(event) =>
                                        form.setData(
                                            'minutes_per_document',
                                            Number(event.target.value),
                                        )
                                    }
                                    className="w-32"
                                />
                            </Field>
                            <Field
                                label="Description"
                                htmlFor="description"
                                error={form.errors.description}
                                hint="Also helps the AI tell document types apart when auto-detecting."
                                className="sm:col-span-2"
                            >
                                <Textarea
                                    id="description"
                                    value={form.data.description}
                                    onChange={(event) =>
                                        form.setData(
                                            'description',
                                            event.target.value,
                                        )
                                    }
                                    rows={2}
                                    maxLength={500}
                                    placeholder="e.g. Purchase orders we send to suppliers, with ordered items and delivery dates."
                                />
                            </Field>
                        </CardBody>
                    </Card>

                    <section>
                        <div className="mb-3 flex items-end justify-between gap-4">
                            <div>
                                <h2 className="text-base font-semibold text-slate-900">
                                    Fields
                                </h2>
                                <p className="text-sm text-slate-500">
                                    What to extract, in the order reviewers will
                                    see it.
                                </p>
                            </div>
                            <Button
                                variant="secondary"
                                onClick={addField}
                                disabled={form.data.fields.length >= 40}
                            >
                                <PlusIcon className="size-4" />
                                Add field
                            </Button>
                        </div>
                        {errors.fields && (
                            <Alert tone="error" className="mb-3">
                                {errors.fields}
                            </Alert>
                        )}
                        <ol className="space-y-2">
                            {form.data.fields.map((field, position) => (
                                <FieldEditor
                                    key={field.uid}
                                    field={field}
                                    index={position}
                                    total={form.data.fields.length}
                                    expanded={expanded.has(field.uid)}
                                    dataTypes={dataTypes}
                                    columnDataTypes={columnDataTypes}
                                    errors={errors}
                                    isDragTarget={
                                        overIndex === position &&
                                        dragIndex !== position
                                    }
                                    onToggle={() => toggleField(field.uid)}
                                    onChange={(patch) =>
                                        updateField(position, patch)
                                    }
                                    onRemove={() => removeField(position)}
                                    onMove={(direction) =>
                                        moveField(
                                            position,
                                            position + direction,
                                        )
                                    }
                                    onDragStart={() => setDragIndex(position)}
                                    onDragOver={(event: DragEvent) => {
                                        event.preventDefault();
                                        setOverIndex(position);
                                    }}
                                    onDrop={() => {
                                        if (dragIndex !== null) {
                                            moveField(dragIndex, position);
                                        }
                                        setDragIndex(null);
                                        setOverIndex(null);
                                    }}
                                    onDragEnd={() => {
                                        setDragIndex(null);
                                        setOverIndex(null);
                                    }}
                                />
                            ))}
                        </ol>
                    </section>

                    <section>
                        <div className="mb-3 flex flex-wrap items-end justify-between gap-4">
                            <div>
                                <h2 className="text-base font-semibold text-slate-900">
                                    Validation checks
                                </h2>
                                <p className="text-sm text-slate-500">
                                    Cross-field checks that flag documents for a
                                    closer look.
                                </p>
                            </div>
                            {availableRules.length > 0 && (
                                <Select
                                    aria-label="Add a check"
                                    value=""
                                    onChange={(event) =>
                                        addRule(event.target.value)
                                    }
                                    className="w-auto"
                                >
                                    <option value="">+ Add a check…</option>
                                    {availableRules.map((option) => (
                                        <option
                                            key={option.value}
                                            value={option.value}
                                        >
                                            {option.label}
                                        </option>
                                    ))}
                                </Select>
                            )}
                        </div>
                        {form.data.business_rules.length === 0 ? (
                            <div className="flex items-center gap-3 rounded-xl border-2 border-dashed border-slate-200 px-5 py-6 text-sm text-slate-500">
                                <ShieldCheckIcon className="size-5 text-slate-300" />
                                No checks yet. Required fields are always
                                checked.
                            </div>
                        ) : (
                            <ul className="space-y-2">
                                {form.data.business_rules.map(
                                    (rule, position) => (
                                        <RuleEditor
                                            key={rule.uid}
                                            rule={rule}
                                            index={position}
                                            definition={businessRules.find(
                                                (option) =>
                                                    option.value === rule.rule,
                                            )}
                                            fields={form.data.fields}
                                            errors={errors}
                                            onChange={(fields) =>
                                                form.setData(
                                                    'business_rules',
                                                    form.data.business_rules.map(
                                                        (
                                                            current,
                                                            currentPosition,
                                                        ) =>
                                                            currentPosition ===
                                                            position
                                                                ? {
                                                                      ...current,
                                                                      fields,
                                                                  }
                                                                : current,
                                                    ),
                                                )
                                            }
                                            onRemove={() =>
                                                form.setData(
                                                    'business_rules',
                                                    form.data.business_rules.filter(
                                                        (_, currentPosition) =>
                                                            currentPosition !==
                                                            position,
                                                    ),
                                                )
                                            }
                                        />
                                    ),
                                )}
                            </ul>
                        )}
                    </section>

                    {schemaPreview && (
                        <details className="group rounded-xl bg-white ring-1 ring-slate-200">
                            <summary className="cursor-pointer px-5 py-4 text-sm font-medium text-slate-700">
                                Preview the schema sent to the AI
                                <span className="ml-2 text-xs font-normal text-slate-400">
                                    (last saved version)
                                </span>
                            </summary>
                            <pre className="max-h-96 overflow-auto border-t border-slate-100 bg-slate-950 p-5 text-xs leading-relaxed text-slate-200">
                                {JSON.stringify(schemaPreview, null, 2)}
                            </pre>
                        </details>
                    )}

                    <div className="fixed inset-x-0 bottom-0 z-20 border-t border-slate-200 bg-white/95 backdrop-blur lg:left-64">
                        <div className="mx-auto flex max-w-7xl items-center gap-3 px-4 py-3 sm:px-6 lg:px-8">
                            {documentType && !documentType.is_builtin && (
                                <Button
                                    variant="ghost"
                                    onClick={() => setIsConfirmingDelete(true)}
                                    className="text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                                >
                                    <TrashIcon className="size-4" />
                                    Delete
                                </Button>
                            )}
                            <div className="ml-auto flex items-center gap-3">
                                {hasErrors ? (
                                    <span className="text-sm text-rose-600">
                                        Fix the highlighted fields to save.
                                    </span>
                                ) : (
                                    form.isDirty && (
                                        <span className="text-sm text-slate-500">
                                            Unsaved changes
                                        </span>
                                    )
                                )}
                                <ButtonLink href={index()} variant="secondary">
                                    Cancel
                                </ButtonLink>
                                <Button type="submit" loading={form.processing}>
                                    {documentType
                                        ? 'Save changes'
                                        : 'Create document type'}
                                </Button>
                            </div>
                        </div>
                    </div>
                </form>

                {documentType && webhook && (
                    <WebhookSettings
                        documentTypeId={documentType.id}
                        webhook={webhook}
                    />
                )}
            </div>

            <ConfirmDialog
                open={isConfirmingDelete}
                title={`Delete ${documentType?.name}?`}
                description="This removes the document type and its fields. This cannot be undone."
                confirmLabel="Delete document type"
                tone="danger"
                processing={isDeleting}
                onConfirm={deleteDocumentType}
                onCancel={() => setIsConfirmingDelete(false)}
            />
        </>
    );
}

EditDocumentType.layout = (props: EditProps) => ({
    title: props.documentType ? props.documentType.name : 'New document type',
    description: props.documentType
        ? 'Edit the fields and checks for this document type.'
        : 'Define the fields the AI should extract.',
});
