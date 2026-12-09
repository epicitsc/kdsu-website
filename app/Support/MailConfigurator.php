<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Mail;

/**
 * Applies the SMTP settings saved on the admin "Email settings" page at runtime.
 * Off by default: nothing is sent until an admin switches it on in production.
 */
class MailConfigurator
{
    public static function enabled(): bool
    {
        return (bool) Setting::get('mail_enabled', false) && filled(Setting::get('smtp_host'));
    }

    /** Returns true when SMTP is enabled and has been applied. */
    public static function apply(): bool
    {
        if (! static::enabled()) {
            return false;
        }

        $encryption = Setting::get('smtp_encryption', 'tls');

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.scheme' => $encryption === 'ssl' ? 'smtps' : 'smtp',
            'mail.mailers.smtp.host' => Setting::get('smtp_host'),
            'mail.mailers.smtp.port' => (int) Setting::get('smtp_port', 587),
            'mail.mailers.smtp.username' => Setting::get('smtp_username'),
            'mail.mailers.smtp.password' => Setting::get('smtp_password'),
            'mail.from.address' => Setting::get('mail_from_address', config('mail.from.address')),
            'mail.from.name' => Setting::get('mail_from_name', config('mail.from.name')),
        ]);

        Mail::purge('smtp');

        return true;
    }
}
