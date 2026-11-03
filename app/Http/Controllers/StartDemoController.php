<?php

namespace App\Http\Controllers;

use App\Actions\Demo\CreateDemoAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class StartDemoController extends Controller
{
    public function __invoke(Request $request, CreateDemoAccount $createDemoAccount): RedirectResponse
    {
        abort_unless(config('demo.enabled'), 404);

        $user = $createDemoAccount->handle();

        Auth::login($user);
        $request->session()->regenerate();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Welcome! This workspace is yours to explore. It resets every night.',
        ]);

        return to_route('dashboard');
    }
}
