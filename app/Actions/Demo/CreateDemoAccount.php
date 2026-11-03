<?php

namespace App\Actions\Demo;

use App\Models\User;
use Illuminate\Support\Str;

/**
 * A throwaway account with its own copy of the sample documents. Demo
 * accounts are deleted by the nightly demo:reset.
 */
class CreateDemoAccount
{
    public function __construct(private SeedSampleWorkspace $seedSampleWorkspace) {}

    public function handle(): User
    {
        $user = User::query()->create([
            'name' => 'Demo Visitor',
            'email' => 'visitor-'.Str::lower(Str::random(12)).'@demo.extractiq.test',
            'password' => Str::password(32),
        ]);

        $user->forceFill(['is_demo' => true, 'email_verified_at' => now()])->save();

        $this->seedSampleWorkspace->handle($user);

        return $user;
    }
}
