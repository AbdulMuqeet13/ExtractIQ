<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

test('only admins may manage branding', function (UserRole $role, bool $allowed) {
    $user = User::factory()->create(['role' => $role]);

    expect(Gate::forUser($user)->allows('manage-branding'))->toBe($allowed);
})->with([
    'admin' => [UserRole::Admin, true],
    'member' => [UserRole::Member, false],
]);
