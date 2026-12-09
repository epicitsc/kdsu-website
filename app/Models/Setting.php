<?php

namespace App\Models;

use App\Models\Concerns\FlushesSiteCache;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

/**
 * Simple key/value site settings. Values are JSON encoded; keys listed in
 * ENCRYPTED are stored encrypted at rest with the APP_KEY.
 *
 * @property int $id
 * @property string $key
 * @property string|null $value
 */
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    use FlushesSiteCache;

    /** Secrets: encrypted at rest, never shown back in forms. */
    public const ENCRYPTED = ['smtp_password', 'turnstile_secret_key'];

    private const CACHE_KEY = 'settings.all';

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    /** @return array<string, mixed> */
    public static function allValues(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function () {
            $values = [];
            foreach (static::query()->get(['key', 'value']) as $row) {
                $values[$row->key] = self::decode($row->key, $row->value);
            }

            return $values;
        });
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $values = static::allValues();

        return array_key_exists($key, $values) && $values[$key] !== null ? $values[$key] : $default;
    }

    public static function put(string $key, mixed $value): void
    {
        $encoded = json_encode($value);
        if (in_array($key, self::ENCRYPTED, true) && $value !== null && $value !== '') {
            $encoded = Crypt::encryptString((string) $encoded);
        }

        static::query()->updateOrCreate(['key' => $key], ['value' => $encoded]);
        Cache::forget(self::CACHE_KEY);
    }

    /** @param array<string, mixed> $values */
    public static function putMany(array $values): void
    {
        foreach ($values as $key => $value) {
            static::put($key, $value);
        }
    }

    private static function decode(string $key, ?string $raw): mixed
    {
        if ($raw === null) {
            return null;
        }

        if (in_array($key, self::ENCRYPTED, true) && ! str_starts_with($raw, '"') && $raw !== 'null') {
            try {
                $raw = Crypt::decryptString($raw);
            } catch (DecryptException) {
                return null;
            }
        }

        return json_decode($raw, true);
    }
}
