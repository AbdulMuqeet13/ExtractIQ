import type { BusinessRuleOption, DocumentType, FieldDataType } from '@/types';

export type ColumnDraft = {
    uid: string;
    key: string;
    label: string;
    data_type: FieldDataType;
    description: string;
    keyTouched: boolean;
};

export type FieldDraft = {
    uid: string;
    id: number | null;
    key: string;
    label: string;
    data_type: FieldDataType;
    is_required: boolean;
    description: string;
    columns: ColumnDraft[];
    keyTouched: boolean;
};

export type RuleDraft = {
    uid: string;
    rule: string;
    fields: Record<string, string>;
};

export type DocumentTypeDraft = {
    name: string;
    description: string;
    minutes_per_document: number;
    fields: FieldDraft[];
    business_rules: RuleDraft[];
};

let uidCounter = 0;

export function uid(): string {
    uidCounter += 1;

    return `draft-${uidCounter}`;
}

/**
 * Turn a human label into a snake_case key, e.g. "Invoice No." → "invoice_no".
 */
export function toKey(label: string): string {
    const key = label
        .normalize('NFKD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '_')
        .replace(/^_+|_+$/g, '')
        .replace(/^(\d)/, 'f_$1');

    return key.slice(0, 60);
}

export function newColumn(): ColumnDraft {
    return {
        uid: uid(),
        key: '',
        label: '',
        data_type: 'text',
        description: '',
        keyTouched: false,
    };
}

export function newField(): FieldDraft {
    return {
        uid: uid(),
        id: null,
        key: '',
        label: '',
        data_type: 'text',
        is_required: false,
        description: '',
        columns: [],
        keyTouched: false,
    };
}

export function draftFrom(
    documentType: DocumentType | null,
): DocumentTypeDraft {
    if (!documentType) {
        return {
            name: '',
            description: '',
            minutes_per_document: 5,
            fields: [newField()],
            business_rules: [],
        };
    }

    return {
        name: documentType.name,
        description: documentType.description ?? '',
        minutes_per_document: documentType.minutes_per_document,
        fields: (documentType.fields ?? []).map((field) => ({
            uid: uid(),
            id: field.id,
            key: field.key,
            label: field.label,
            data_type: field.data_type,
            is_required: field.is_required,
            description: field.description ?? '',
            columns: (field.columns ?? []).map((column) => ({
                uid: uid(),
                key: column.key,
                label: column.label,
                data_type: column.data_type,
                description: column.description ?? '',
                keyTouched: true,
            })),
            // Saved fields keep their key so stored extractions stay linked.
            keyTouched: true,
        })),
        business_rules: documentType.business_rules.map((rule) => ({
            uid: uid(),
            rule: rule.rule,
            fields: { ...rule.fields },
        })),
    };
}

/**
 * The payload the server expects, without client-only bookkeeping.
 */
export function toPayload(draft: DocumentTypeDraft) {
    return {
        name: draft.name,
        description: draft.description,
        minutes_per_document: draft.minutes_per_document,
        fields: draft.fields.map((field) => ({
            ...(field.id ? { id: field.id } : {}),
            key: field.key,
            label: field.label,
            data_type: field.data_type,
            is_required: field.is_required,
            description: field.description,
            columns:
                field.data_type === 'table'
                    ? field.columns.map((column) => ({
                          key: column.key,
                          label: column.label,
                          data_type: column.data_type,
                          description: column.description,
                      }))
                    : null,
        })),
        business_rules: draft.business_rules.map((rule) => ({
            rule: rule.rule,
            fields: rule.fields,
        })),
    };
}

/**
 * Pre-fill a new rule's mapping by matching parameter names to field and
 * column keys, e.g. "subtotal" → the "subtotal" field.
 */
export function suggestMapping(
    rule: BusinessRuleOption,
    fields: FieldDraft[],
): Record<string, string> {
    const mapping: Record<string, string> = {};

    for (const parameter of rule.parameters) {
        if (parameter.kind === 'field') {
            const candidates = fields.filter((field) =>
                parameter.accepts.includes(field.data_type),
            );
            const match =
                candidates.find((field) => field.key === parameter.key) ??
                (parameter.accepts.includes('table')
                    ? candidates[0]
                    : undefined);
            mapping[parameter.key] = match?.key ?? '';
        }
    }

    for (const parameter of rule.parameters) {
        if (parameter.kind === 'column' && parameter.table) {
            const table = fields.find(
                (field) => field.key === mapping[parameter.table!],
            );
            const columnName = parameter.key.replace(/_column$/, '');
            const match = table?.columns.find(
                (column) =>
                    column.key === columnName &&
                    parameter.accepts.includes(column.data_type),
            );
            mapping[parameter.key] = match?.key ?? '';
        }
    }

    return mapping;
}
