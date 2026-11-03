<?php

use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

describe('saving edits', function () {
    it('saves edits and re-runs the checks', function () {
        $document = reviewableInvoice();

        $this->actingAs($document->user)
            ->from(route('documents.show', $document))
            ->put(route('documents.fields.update', $document), ['fields' => ['subtotal' => '1000', 'total' => '1210']])
            ->assertRedirect(route('documents.show', $document))
            ->assertInertiaFlash('toast.message', 'Changes saved.');

        expect($document->refresh()->validation_issues)->toBe([]);
    });

    it('refuses edits once the document is approved', function () {
        $document = reviewableInvoice();
        $document->forceFill(['status' => DocumentStatus::Approved])->save();

        $this->actingAs($document->user)
            ->put(route('documents.fields.update', $document), ['fields' => ['subtotal' => '1']])
            ->assertForbidden();
    });

    it('hides other workspaces\' documents', function () {
        $document = reviewableInvoice();

        $this->actingAs(User::factory()->create())
            ->put(route('documents.fields.update', $document), ['fields' => ['subtotal' => '1']])
            ->assertNotFound();

        expect($document->extractedFields()->where('key', 'subtotal')->sole()->value)->toEqual(1050);
    });
});

describe('approving', function () {
    it('requires acknowledging unresolved checks', function () {
        $document = reviewableInvoice();

        $this->actingAs($document->user)
            ->post(route('documents.approve', $document))
            ->assertSessionHasErrors(['issues' => 'This document still has 1 unresolved check. Fix it or approve anyway.']);

        expect($document->refresh()->status)->toBe(DocumentStatus::NeedsReview);
    });

    it('approves with acknowledged checks and records the reviewer', function () {
        $document = reviewableInvoice();

        $this->actingAs($document->user)
            ->post(route('documents.approve', $document), ['acknowledge_issues' => true])
            ->assertRedirect(route('documents.index', ['status' => 'needs_review']))
            ->assertInertiaFlash('toast.message', 'Approved. All caught up, nothing left to review.');

        expect($document->refresh())
            ->status->toBe(DocumentStatus::Approved)
            ->reviewed_by->toBe($document->user_id)
            ->reviewed_at->not->toBeNull();
    });

    it('saves final edits that fix the checks and approves in one step', function () {
        $document = reviewableInvoice();

        $this->actingAs($document->user)
            ->post(route('documents.approve', $document), ['fields' => ['subtotal' => '1000', 'total' => '1210']])
            ->assertSessionHasNoErrors();

        expect($document->refresh()->status)->toBe(DocumentStatus::Approved)
            ->and($document->extractedFields()->where('key', 'subtotal')->sole()->was_edited)->toBeTrue();
    });

    it('moves on to the next document in the queue', function () {
        $user = User::factory()->create();
        $first = reviewableInvoice($user, ['subtotal' => 1000.0, 'total' => 1210.0]);
        $this->travel(1)->minute();
        $second = reviewableInvoice($user);

        $this->actingAs($user)
            ->post(route('documents.approve', $first))
            ->assertRedirect(route('documents.show', $second))
            ->assertInertiaFlash('toast.message', "Approved. Here's the next one.");
    });

    it('refuses documents that are not waiting for review', function () {
        $document = Document::factory()->status(DocumentStatus::Processing)->create();

        $this->actingAs($document->user)
            ->post(route('documents.approve', $document), ['acknowledge_issues' => true])
            ->assertForbidden();
    });
});

describe('rejecting', function () {
    it('requires a reason', function () {
        $document = reviewableInvoice();

        $this->actingAs($document->user)
            ->post(route('documents.reject', $document), ['reason' => ''])
            ->assertSessionHasErrors(['reason' => 'Tell the uploader why this document was rejected.']);

        expect($document->refresh()->status)->toBe(DocumentStatus::NeedsReview);
    });

    it('rejects with the reason', function () {
        $document = reviewableInvoice();

        $this->actingAs($document->user)
            ->post(route('documents.reject', $document), ['reason' => 'Duplicate of another document'])
            ->assertRedirect(route('documents.index', ['status' => 'needs_review']));

        expect($document->refresh())
            ->status->toBe(DocumentStatus::Rejected)
            ->rejection_reason->toBe('Duplicate of another document');
    });

    it('hides other workspaces\' documents', function () {
        $document = reviewableInvoice();

        $this->actingAs(User::factory()->create())
            ->post(route('documents.reject', $document), ['reason' => 'Nope'])
            ->assertNotFound();
    });
});

describe('reopening', function () {
    it('puts a decided document back in the queue', function (DocumentStatus $status) {
        $document = reviewableInvoice();
        $document->forceFill(['status' => $status, 'reviewed_by' => $document->user_id, 'reviewed_at' => now(), 'rejection_reason' => 'x'])->save();

        $this->actingAs($document->user)->post(route('documents.reopen', $document))->assertRedirect();

        expect($document->refresh())
            ->status->toBe(DocumentStatus::NeedsReview)
            ->reviewed_by->toBeNull()
            ->rejection_reason->toBeNull();
    })->with([DocumentStatus::Approved, DocumentStatus::Rejected]);

    it('refuses documents that are still waiting for review', function () {
        $document = reviewableInvoice();

        $this->actingAs($document->user)->post(route('documents.reopen', $document))->assertForbidden();
    });
});

it('shows the queue position and required fields on the review page', function () {
    $user = User::factory()->create();
    $first = reviewableInvoice($user);
    $this->travel(1)->minute();
    $second = reviewableInvoice($user);

    $this->actingAs($user)
        ->get(route('documents.show', $first))
        ->assertInertia(fn (Assert $page) => $page
            ->where('queue', ['position' => 1, 'total' => 2, 'previous_id' => null, 'next_id' => $second->id])
            ->where('requiredKeys', ['supplier_name', 'invoice_number', 'invoice_date', 'currency', 'total'])
            ->has('businessRules', 3));
});
