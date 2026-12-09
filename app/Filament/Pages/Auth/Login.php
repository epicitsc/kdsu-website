<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Schemas\Schema;

/**
 * Admin login without "Remember me" (sessions end on browser close / idle timeout).
 * Filament provides rate limiting (5 attempts/minute), timing-safe checks and a
 * generic error message that does not reveal whether an email exists.
 */
class Login extends BaseLogin
{
    public function form(Schema $schema): Schema
    {
        return $schema->components([
            $this->getEmailFormComponent(),
            $this->getPasswordFormComponent(),
        ]);
    }
}
