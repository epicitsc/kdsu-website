<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property string $email
 * @property string $country
 * @property string|null $source
 * @property string $status
 * @property string|null $flag_reason
 * @property string|null $ip_hash
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable(['email', 'country', 'source', 'status', 'flag_reason', 'ip_hash'])]
class InterestRegistration extends Model
{
    use LogsActivity;

    public const STATUSES = [
        'valid' => 'Valid',
        'suspicious' => 'Suspicious',
        'blocked' => 'Blocked',
    ];

    /** @param Builder<InterestRegistration> $query */
    public function scopeValid(Builder $query): void
    {
        $query->where('status', 'valid');
    }

    public function getActivitylogOptions(): LogOptions
    {
        // Personal data minimisation: log status changes only, never the email itself.
        return LogOptions::defaults()->logOnly(['status'])->logOnlyDirty()->dontLogEmptyChanges()->useLogName('registrations');
    }
}
