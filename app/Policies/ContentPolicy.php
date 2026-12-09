<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Website content (pages, news, menus, global sections): Admins and Editors can
 * manage it; only Admins can permanently delete from the trash.
 */
abstract class ContentPolicy
{
    protected function staff(User $user): bool
    {
        return in_array($user->role, [User::ROLE_ADMIN, User::ROLE_EDITOR], true);
    }

    public function viewAny(User $user): bool
    {
        return $this->staff($user);
    }

    public function view(User $user, Model $model): bool
    {
        return $this->staff($user);
    }

    public function create(User $user): bool
    {
        return $this->staff($user);
    }

    public function update(User $user, Model $model): bool
    {
        return $this->staff($user);
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->staff($user);
    }

    public function deleteAny(User $user): bool
    {
        return $this->staff($user);
    }

    public function restore(User $user, Model $model): bool
    {
        return $this->staff($user);
    }

    public function restoreAny(User $user): bool
    {
        return $this->staff($user);
    }

    public function replicate(User $user, Model $model): bool
    {
        return $this->staff($user);
    }

    public function reorder(User $user): bool
    {
        return $this->staff($user);
    }

    public function forceDelete(User $user, Model $model): bool
    {
        return $user->isAdmin();
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->isAdmin();
    }
}
