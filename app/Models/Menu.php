<?php

namespace App\Models;

use App\Models\Concerns\FlushesSiteCache;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property string $name
 * @property string $placement
 * @property string|null $heading
 * @property int $sort
 * @property bool $is_visible
 */
#[Fillable(['name', 'placement', 'heading', 'sort', 'is_visible'])]
class Menu extends Model
{
    use FlushesSiteCache, LogsActivity;

    /** Where a menu is shown on the site. */
    public const PLACEMENTS = [
        'top' => 'Header – top bar (small links, can have dropdowns)',
        'main' => 'Header – main menu',
        'footer' => 'Footer – column',
        'legal' => 'Footer – bottom legal links',
    ];

    protected function casts(): array
    {
        return ['is_visible' => 'boolean'];
    }

    /** Top-level items only; children hang off each item. */
    /** @return HasMany<MenuItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(MenuItem::class)->whereNull('parent_id')->orderBy('sort');
    }

    /** @return HasMany<MenuItem, $this> */
    public function allItems(): HasMany
    {
        return $this->hasMany(MenuItem::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['name', 'placement', 'heading', 'is_visible'])
            ->logOnlyDirty()->dontLogEmptyChanges()->useLogName('content');
    }
}
