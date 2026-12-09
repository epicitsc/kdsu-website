<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    /** `role` is not mass assignable; never allow demoting the last admin. */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var User $record */
        $role = in_array($data['role'] ?? null, array_keys(User::ROLES), true) ? $data['role'] : $record->role;
        unset($data['role']);

        if ($record->isAdmin() && $role !== User::ROLE_ADMIN
            && User::query()->where('role', User::ROLE_ADMIN)->count() <= 1) {
            throw ValidationException::withMessages(['data.role' => 'There must always be at least one Admin.']);
        }

        $record->fill($data);
        $record->role = $role;
        $record->save();

        return $record;
    }
}
