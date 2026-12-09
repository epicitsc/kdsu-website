<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A blocked email address ("someone@example.com") or a whole domain ("@example.com").
 *
 * @property int $id
 * @property string $pattern
 * @property string|null $note
 */
#[Fillable(['pattern', 'note'])]
class BlockedEmail extends Model
{
    use LogsActivity;

    protected static function booted(): void
    {
        static::saving(function (BlockedEmail $blocked) {
            $pattern = Str::lower(trim($blocked->pattern));
            // A bare domain ("example.com") is stored as "@example.com".
            if (! str_contains($pattern, '@')) {
                $pattern = '@'.$pattern;
            }
            $blocked->pattern = $pattern;
        });
    }

    public static function isBlocked(string $email): bool
    {
        $email = Str::lower(trim($email));
        $domain = Str::after($email, '@');

        return static::query()->whereIn('pattern', [$email, '@'.$domain])->exists();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['pattern', 'note'])->logOnlyDirty()->dontLogEmptyChanges()->useLogName('registrations');
    }
}
