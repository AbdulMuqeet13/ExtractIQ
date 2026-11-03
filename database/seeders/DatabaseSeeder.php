<?php

namespace Database\Seeders;

use App\Actions\Demo\SeedSampleWorkspace;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(SeedSampleWorkspace $seedSampleWorkspace): void
    {
        $admin = User::query()->updateOrCreate(
            ['email' => config('extractiq.admin.email')],
            [
                'name' => config('extractiq.admin.name'),
                'password' => config('extractiq.admin.password'),
                'email_verified_at' => now(),
            ],
        );
        $admin->forceFill(['role' => UserRole::Admin])->save();

        if ($admin->documents()->doesntExist()) {
            $seedSampleWorkspace->handle($admin);
        }
    }
}
