export type FieldDataType =
    | 'text'
    | 'number'
    | 'date'
    | 'currency'
    | 'email'
    | 'list'
    | 'table';

export type TableColumn = {
    key: string;
    label: string;
    data_type: FieldDataType;
    description?: string | null;
};

export type DocumentTypeField = {
    id: number;
    key: string;
    label: string;
    data_type: FieldDataType;
    description: string | null;
    is_required: boolean;
    columns: TableColumn[] | null;
};

export type ConfiguredRule = {
    rule: string;
    fields: Record<string, string>;
};

export type DocumentType = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    is_builtin: boolean;
    minutes_per_document: number;
    fields_count?: number;
    business_rules: ConfiguredRule[];
    fields?: DocumentTypeField[];
    updated_at: string | null;
};

export type DataTypeOption = {
    value: FieldDataType;
    label: string;
    description?: string;
};

export type RuleParameter = {
    key: string;
    label: string;
    kind: 'field' | 'column';
    accepts: FieldDataType[];
    table: string | null;
};

export type BusinessRuleOption = {
    value: string;
    label: string;
    description: string;
    parameters: RuleParameter[];
};
