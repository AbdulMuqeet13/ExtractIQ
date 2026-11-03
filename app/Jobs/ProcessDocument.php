<?php

namespace App\Jobs;

use App\Actions\Documents\ExtractDocument;
use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Services\AI\Exceptions\AiException;
use App\Services\Extraction\ExtractionException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessDocument implements ShouldQueue
{
    use Queueable;

    /**
     * AI calls already retry transient errors internally; a second job
     * attempt covers longer provider outages.
     */
    public int $tries = 2;

    public int $timeout = 300;

    /**
     * A document deleted while queued simply has nothing left to process.
     */
    public bool $deleteWhenMissingModels = true;

    /**
     * @var list<int>
     */
    public array $backoff = [60];

    public function __construct(public Document $document) {}

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [(new WithoutOverlapping((string) $this->document->id))->releaseAfter(30)->expireAfter(360)];
    }

    public function handle(ExtractDocument $extractDocument): void
    {
        try {
            $extractDocument->handle($this->document);
        } catch (ExtractionException $exception) {
            $this->markFailed($exception->userMessage(), $exception);
        } catch (AiException $exception) {
            if ($exception->isTransient() && $this->attempts() < $this->tries) {
                throw $exception;
            }

            $this->markFailed($exception->userMessage(), $exception);
        }
    }

    /**
     * Called by the queue when the job crashes or runs out of attempts.
     */
    public function failed(?Throwable $exception): void
    {
        $this->markFailed(
            $exception instanceof AiException
                ? $exception->userMessage()
                : 'Something went wrong while processing this document. Please try again.',
            $exception,
        );
    }

    private function markFailed(string $message, ?Throwable $exception): void
    {
        Log::warning("Document {$this->document->id} failed: ".($exception?->getMessage() ?? $message));

        $this->document->forceFill([
            'status' => DocumentStatus::Failed,
            'error_message' => $message,
            'processed_at' => now(),
        ])->save();
    }
}
