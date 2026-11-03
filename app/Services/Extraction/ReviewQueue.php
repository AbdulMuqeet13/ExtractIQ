<?php

namespace App\Services\Extraction;

use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The order reviewers work through documents: oldest first, so nothing waits
 * forever.
 */
class ReviewQueue
{
    /**
     * @return array{position: int|null, total: int, previous_id: int|null, next_id: int|null}
     */
    public function around(Document $document): array
    {
        $ids = $this->pendingIds($document->user);
        $index = array_search($document->id, $ids, true);

        if ($index === false) {
            return ['position' => null, 'total' => count($ids), 'previous_id' => null, 'next_id' => $ids[0] ?? null];
        }

        return [
            'position' => $index + 1,
            'total' => count($ids),
            'previous_id' => $ids[$index - 1] ?? null,
            'next_id' => $ids[$index + 1] ?? null,
        ];
    }

    /**
     * The next document to review after the given one in queue order,
     * wrapping to the start. Works even once the given document has left the
     * queue (for example right after it was approved).
     */
    public function nextAfter(Document $document): ?int
    {
        $later = $this->pending($document->user)
            ->where(fn (Builder $query) => $query
                ->where('created_at', '>', $document->created_at)
                ->orWhere(fn (Builder $query) => $query->where('created_at', $document->created_at)->where('id', '>', $document->id)))
            ->value('id');

        return $later ?? $this->pending($document->user)->whereKeyNot($document->id)->value('id');
    }

    /**
     * @return list<int>
     */
    private function pendingIds(User $user): array
    {
        /** @var list<int> */
        return $this->pending($user)->pluck('id')->all();
    }

    /**
     * @return HasMany<Document, User>
     */
    private function pending(User $user): HasMany
    {
        return $user->documents()
            ->where('status', DocumentStatus::NeedsReview)
            ->oldest()
            ->orderBy('id');
    }
}
