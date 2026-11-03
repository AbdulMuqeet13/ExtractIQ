<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Services\AI\Exceptions\AiException;
use App\Services\AI\Exceptions\AiSpendCapReachedException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->validateCsrfTokens(except: ['webhook-inbox/*']);

        $middleware->web(append: [
            'throttle:demo-requests',
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->dontReport([AiSpendCapReachedException::class]);

        $exceptions->render(function (ThrottleRequestsException $exception, Request $request) {
            $minutes = max(1, (int) ceil(((int) ($exception->getHeaders()['Retry-After'] ?? 60)) / 60));
            $message = "You're going a little fast for the demo. Please try again in {$minutes} ".($minutes === 1 ? 'minute' : 'minutes').'.';

            if ($request->expectsJson() || $request->is('webhook-inbox/*')) {
                return response()->json(['message' => $message], 429, $exception->getHeaders());
            }

            return Inertia::flash('toast', ['type' => 'error', 'message' => $message])->back();
        });

        $exceptions->render(function (AiException $exception, Request $request) {
            if ($request->expectsJson()) {
                $isTemporary = $exception->isTransient() || $exception instanceof AiSpendCapReachedException;

                return response()->json(['message' => $exception->userMessage()], $isTemporary ? 503 : 422);
            }

            return Inertia::flash('toast', ['type' => 'error', 'message' => $exception->userMessage()])->back();
        });
    })->create();
