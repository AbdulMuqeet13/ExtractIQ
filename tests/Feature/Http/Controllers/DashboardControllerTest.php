<?php

use App\Enums\DocumentStatus;
use App\Models\AiUsageLog;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('reports throughput, time saved and accuracy from approved documents', function () {
    $user = User::factory()->create();
    $approved = reviewableInvoice($user);
    $approved->extractedFields()->where('key', 'subtotal')->update(['was_edited' => true]);
    $approved->forceFill(['status' => DocumentStatus::Approved, 'reviewed_at' => now()])->save();
    reviewableInvoice($user);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->missing('stats')
            ->has('recentDocuments', 2)
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('stats.totals.processed', 2)
                ->where('stats.totals.awaiting_review', 1)
                ->where('stats.totals.approved', 1)
                ->where('stats.minutes_saved', 6)
                ->where('stats.fields_reviewed', 11)
                ->where('stats.fields_edited', 1)
                ->where('stats.accuracy', 0.9091)
                ->where('stats.most_edited_fields', [['label' => 'Subtotal', 'edits' => 1]])
                ->where('stats.by_type.0.name', 'Invoice')
                ->has('stats.daily', 14)
                ->where('stats.daily.13.approved', 1)));
});

it('shows ai spend only to admins', function (bool $isAdmin, bool $sees) {
    AiUsageLog::factory()->create(['estimated_cost' => 0.1234]);
    $user = $isAdmin ? User::factory()->admin()->create() : User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $sees
            ? $page->where('aiSpend.spent_today', 0.1234)
            : $page->where('aiSpend', null));
})->with(['admin' => [true, true], 'member' => [false, false]]);
