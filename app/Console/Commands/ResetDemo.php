<?php

namespace App\Console\Commands;

use App\Actions\Demo\SeedSampleWorkspace;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\BrandingSettings;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

#[Signature('demo:reset {--force : Run even when DEMO_MODE is off} {--with-branding : Also restore the default branding}')]
#[Description('Delete visitor accounts and user-created data, then re-seed the sample documents')]
class ResetDemo extends Command
{
    public function handle(SeedSampleWorkspace $seedSampleWorkspace, BrandingSettings $branding): int
    {
        if (! config('demo.enabled') && ! $this->option('force')) {
            $this->components->error('DEMO_MODE is off. Pass --force to wipe user data anyway.');

            return self::FAILURE;
        }

        $documentsDisk = Storage::disk((string) config('extractiq.uploads.disk'));

        DB::transaction(function (): void {
            $removedUsers = User::query()->where('role', '!=', UserRole::Admin)->count();
            User::query()->where('role', '!=', UserRole::Admin)->each(fn (User $user) => $user->delete());

            User::query()->where('role', UserRole::Admin)->each(function (User $admin): void {
                $admin->documents()->delete();
                $admin->webhookDeliveries()->delete();
                $admin->webhookInboxRequests()->delete();
                $admin->documentTypes()->delete();
            });

            $this->components->task("Removed {$removedUsers} visitor accounts and all documents");
        });

        $documentsDisk->deleteDirectory('documents');
        File::deleteDirectory(storage_path('app/private/exports'));
        $this->components->task('Deleted uploaded files and temporary exports');

        if ($this->option('with-branding')) {
            $branding->reset();
            $this->components->task('Restored default branding');
        }

        User::query()->where('role', UserRole::Admin)->each(fn (User $admin) => $seedSampleWorkspace->handle($admin));
        $this->components->task('Re-seeded sample documents for admin accounts');

        $this->components->info('Demo reset complete. AI usage logs were kept so the daily spend cap stays accurate.');

        return self::SUCCESS;
    }
}
