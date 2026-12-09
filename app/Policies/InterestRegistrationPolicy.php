<?php

namespace App\Policies;

use App\Models\InterestRegistration;
use App\Models\User;

/**
 * Registrations are personal data: Admins and Editors can review and export them;
 * only Admins can delete. Registrations are only ever created by the public form.
 */
class InterestRegistrationPolicy
{
    private function staff(User $user): bool
    {
        return in_array($user->role, [User::ROLE_ADMIN, User::ROLE_EDITOR], true);
    }

    public function viewAny(User $user): bool
    {
        return $this->staff($user);
    }

    public function view(User $user, InterestRegistration $registration): bool
    {
        return $this->staff($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, InterestRegistration $registration): bool
    {
        return $this->staff($user);
    }

    public function export(User $user): bool
    {
        return $this->staff($user);
    }

    public function delete(User $user, InterestRegistration $registration): bool
    {
        return $user->isAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return $user->isAdmin();
    }
}
