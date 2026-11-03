import type { FieldDataType, TableColumn } from './document-types';

export type DocumentStatus =
    | 'queued'
    | 'processing'
    | 'needs_review'
    | 'approved'
    | 'rejected'
    | 'failed';

export type Confidence = 'high' | 'medium' | 'low';

export type ValidationIssue = {
    type: 'field' | 'rule';
    rule?: string;
    message: string;
    fields: string[];
    rows: number[];
};

export type ExtractedField = {
    id: number;
    key: string;
    label: string;
    data_type: FieldDataType;
    columns: TableColumn[] | null;
    value: unknown;
    ai_value: unknown;
    confidence: Confidence | null;
    source_snippet: string | null;
    issues: string[];
    was_edited: boolean;
};

export type DocumentSummary = {
    id: number;
    original_name: string;
    mime_type: string;
    is_pdf: boolean;
    size_bytes: number;
    page_count: number | null;
    status: DocumentStatus;
    status_label: string;
    is_in_flight: boolean;
    document_type: { id: number; name: string } | null;
    was_auto_detected: boolean;
    classification_confidence: Confidence | null;
    issues_count: number;
    validation_issues: ValidationIssue[];
    error_message: string | null;
    is_sample: boolean;
    created_at: string | null;
    processed_at: string | null;
    reviewed_at: string | null;
    rejection_reason: string | null;
    fields?: ExtractedField[];
};

export type Paginated<T> = {
    data: T[];
    links: {
        first: string | null;
        last: string | null;
        prev: string | null;
        next: string | null;
    };
    meta: {
        current_page: number;
        last_page: number;
        from: number | null;
        to: number | null;
        total: number;
        per_page: number;
    };
};
