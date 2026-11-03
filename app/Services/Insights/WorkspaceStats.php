<?php

namespace App\Services\Insights;

use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\ExtractedField;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Numbers for the dashboard: throughput, time saved and how often reviewers
 * had to correct the AI.
 */
class WorkspaceStats
{
    /**
     * @return array<string, mixed>
     */
    public function for(User $user): array
    {
        $statusCounts = $user->documents()->selectRaw('status, count(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status');
        $count = fn (DocumentStatus $status): int => (int) ($statusCounts[$status->value] ?? 0);

        $approvedFields = ExtractedField::query()->whereHas('document', fn (Builder $query) => $this->approvedFor($query, $user));
        $fieldTotal = (clone $approvedFields)->count();
        $editedTotal = (clone $approvedFields)->where('was_edited', true)->count();

        return [
            'totals' => [
                'uploaded' => (int) $statusCounts->sum(),
                'processed' => $count(DocumentStatus::NeedsReview) + $count(DocumentStatus::Approved) + $count(DocumentStatus::Rejected),
                'awaiting_review' => $count(DocumentStatus::NeedsReview),
                'approved' => $count(DocumentStatus::Approved),
                'rejected' => $count(DocumentStatus::Rejected),
                'failed' => $count(DocumentStatus::Failed),
                'in_flight' => $count(DocumentStatus::Queued) + $count(DocumentStatus::Processing),
            ],
            'minutes_saved' => $this->minutesSaved($user),
            'accuracy' => $fieldTotal === 0 ? null : round(1 - $editedTotal / $fieldTotal, 4),
            'fields_reviewed' => $fieldTotal,
            'fields_edited' => $editedTotal,
            'by_type' => $this->byType($user),
            'most_edited_fields' => $this->mostEditedFields($user),
            'daily' => $this->daily($user),
        ];
    }

    /**
     * @param  Builder<Document>  $query
     * @return Builder<Document>
     */
    private function approvedFor(Builder $query, User $user): Builder
    {
        return $query->whereBelongsTo($user)->where('status', DocumentStatus::Approved);
    }

    private function minutesSaved(User $user): int
    {
        return (int) $user->documents()
            ->where('documents.status', DocumentStatus::Approved)
            ->join('document_types', 'document_types.id', '=', 'documents.document_type_id')
            ->sum('document_types.minutes_per_document');
    }

    /**
     * @return list<array{id: int, name: string, approved: int, accuracy: float|null, minutes_saved: int}>
     */
    private function byType(User $user): array
    {
        return array_values($user->documentTypes()
            ->withCount(['documents as approved_count' => fn (Builder $query) => $query->where('status', DocumentStatus::Approved)])
            ->orderBy('name')
            ->get()
            ->filter(fn (DocumentType $documentType): bool => (int) $documentType->getAttribute('approved_count') > 0)
            ->map(function (DocumentType $documentType) use ($user): array {
                $fields = ExtractedField::query()->whereHas('document', fn (Builder $query) => $this->approvedFor($query, $user)->whereBelongsTo($documentType));
                $total = (clone $fields)->count();
                $edited = (clone $fields)->where('was_edited', true)->count();
                $approved = (int) $documentType->getAttribute('approved_count');

                return [
                    'id' => $documentType->id,
                    'name' => $documentType->name,
                    'approved' => $approved,
                    'accuracy' => $total === 0 ? null : round(1 - $edited / $total, 4),
                    'minutes_saved' => $approved * $documentType->minutes_per_document,
                ];
            })
            ->all());
    }

    /**
     * @return list<array{label: string, edits: int}>
     */
    private function mostEditedFields(User $user): array
    {
        return array_values(ExtractedField::query()
            ->whereHas('document', fn (Builder $query) => $this->approvedFor($query, $user))
            ->where('was_edited', true)
            ->selectRaw('label, count(*) as edits')
            ->groupBy('label')
            ->orderByDesc('edits')
            ->orderBy('label')
            ->limit(5)
            ->get()
            ->map(fn (ExtractedField $field): array => ['label' => $field->label, 'edits' => (int) $field->getAttribute('edits')])
            ->all());
    }

    /**
     * Approvals per day for the last 14 days, including empty days.
     *
     * @return list<array{date: string, approved: int}>
     */
    private function daily(User $user): array
    {
        $start = CarbonImmutable::today()->subDays(13);

        $counts = $user->documents()
            ->where('status', DocumentStatus::Approved)
            ->where('reviewed_at', '>=', $start)
            ->selectRaw('date(reviewed_at) as day, count(*) as aggregate')
            ->groupBy('day')
            ->pluck('aggregate', 'day');

        return array_values(collect(range(0, 13))
            ->map(fn (int $offset): array => [
                'date' => $start->addDays($offset)->toDateString(),
                'approved' => (int) ($counts[$start->addDays($offset)->toDateString()] ?? 0),
            ])
            ->all());
    }
}
