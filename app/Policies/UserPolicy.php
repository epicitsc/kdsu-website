<?php

namespace App\Policies;

use App\Models\User;

/** Only Admins manage users. An admin can never delete themself or the last admin. */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, User $model): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, User $model): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, User $model): bool
    {
        if (! $user->isAdmin() || $user->is($model)) {
            return false;
        }

        return ! ($model->isAdmin() && User::query()->where('role', User::ROLE_ADMIN)->count() <= 1);
    }

    public function deleteAny(User $user): bool
    {
        return false; // delete users one at a time, deliberately
    }
}
