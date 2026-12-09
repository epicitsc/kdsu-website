<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

#[Signature('kdsu:create-admin {email : Login email} {--name=Site Admin : Display name} {--editor : Create an Editor instead of an Admin}')]
#[Description('Create an admin (or editor) user with a strong random password, shown once')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Please give a valid email address.');

            return self::FAILURE;
        }
        if (User::query()->where('email', $email)->exists()) {
            $this->error('A user with this email already exists.');

            return self::FAILURE;
        }

        // 20 chars with guaranteed upper, lower, digit and symbol.
        $password = Str::password(16).'Aa1!';
        $password = str_shuffle($password);

        $user = new User(['name' => (string) $this->option('name'), 'email' => $email, 'password' => $password]);
        $user->role = $this->option('editor') ? User::ROLE_EDITOR : User::ROLE_ADMIN;
        $user->email_verified_at = now();
        $user->save();

        $this->newLine();
        $this->info(ucfirst($user->role).' created.');
        $this->line('  Email:    '.$email);
        $this->line('  Password: '.$password);
        $this->newLine();
        $this->warn('This password is shown only once. Store it in a password manager and change it after first sign-in.');
        if ($user->isAdmin() && config('kdsu.require_admin_2fa')) {
            $this->warn('At first sign-in you will be asked to set up two-factor authentication with an authenticator app.');
        }

        return self::SUCCESS;
    }
}
