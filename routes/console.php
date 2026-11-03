<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('demo:reset')
    ->dailyAt((string) config('demo.reset_at'))
    ->when(fn (): bool => (bool) config('demo.enabled'))
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('queue:prune-failed --hours=168')->daily();
