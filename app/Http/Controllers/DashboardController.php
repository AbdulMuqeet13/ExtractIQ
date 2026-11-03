<?php

namespace App\Http\Controllers;

use App\Http\Resources\DocumentResource;
use App\Services\AI\SpendGuard;
use App\Services\Insights\WorkspaceStats;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, WorkspaceStats $stats, SpendGuard $spendGuard): Response
    {
        $user = $request->user();

        return Inertia::render('dashboard', [
            'stats' => Inertia::defer(fn (): array => $stats->for($user)),
            'recentDocuments' => DocumentResource::collection(
                $user->documents()->with('documentType:id,name')->latest()->orderByDesc('id')->limit(6)->get(),
            ),
            'aiSpend' => $user->isAdmin() ? [
                'spent_today' => round($spendGuard->spentToday(), 4),
                'cap' => $spendGuard->isEnforced() ? $spendGuard->dailyCap() : null,
            ] : null,
        ]);
    }
}
