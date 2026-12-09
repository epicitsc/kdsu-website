<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    /** `role` is not mass assignable; set it explicitly (this screen is admin-only). */
    protected function handleRecordCreation(array $data): Model
    {
        $role = in_array($data['role'] ?? null, array_keys(User::ROLES), true) ? $data['role'] : User::ROLE_EDITOR;
        unset($data['role']);

        $user = new User($data);
        $user->role = $role;
        $user->save();

        return $user;
    }
}
