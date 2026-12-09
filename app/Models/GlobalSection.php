<?php

namespace App\Models;

use App\Models\Concerns\FlushesSiteCache;
use App\Support\Html;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A reusable block (or small group of blocks) that can be inserted on many pages.
 *
 * @property int $id
 * @property string $name
 * @property array<int, array<string, mixed>>|null $blocks
 */
#[Fillable(['name', 'blocks'])]
class GlobalSection extends Model
{
    use FlushesSiteCache, LogsActivity;

    protected function casts(): array
    {
        return ['blocks' => 'array'];
    }

    protected static function booted(): void
    {
        static::saving(function (GlobalSection $section) {
            $section->blocks = Html::sanitizeBlocks($section->blocks ?? []);
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['name'])->logOnlyDirty()->dontLogEmptyChanges()->useLogName('content');
    }
}
