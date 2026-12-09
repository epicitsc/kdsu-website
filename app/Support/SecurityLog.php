<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Writes security events to the activity log ("security" log) and the daily file
 * log. Never records passwords, full IP addresses or full email addresses.
 */
class SecurityLog
{
    /** @param array<string, mixed> $properties */
    public static function record(string $event, array $properties = []): void
    {
        $request = request();
        $properties = [
            'event' => $event,
            'ip' => static::hashIp($request->ip()),
            'path' => '/'.ltrim($request->path(), '/'),
            ...$properties,
        ];

        try {
            activity('security')
                ->causedBy(auth()->user())
                ->withProperties($properties)
                ->log($event);
        } catch (Throwable) {
            // Logging must never break the request.
        }

        Log::channel(config('logging.default'))->notice('security: '.$event, $properties);
    }

    /** Keyed hash so IPs can be correlated (rate abuse) without storing them. */
    public static function hashIp(?string $ip): ?string
    {
        if (! $ip) {
            return null;
        }

        return substr(hash_hmac('sha256', $ip, (string) config('app.key')), 0, 32);
    }

    public static function emailDomain(?string $email): string
    {
        return '@'.strtolower((string) substr((string) strrchr((string) $email, '@'), 1));
    }
}
