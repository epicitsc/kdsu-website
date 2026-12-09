<?php

namespace App\Models;

use App\Models\Concerns\FlushesSiteCache;
use App\Support\Html;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property bool $is_home
 * @property string $status
 * @property array<int, array<string, mixed>>|null $blocks
 * @property string|null $meta_description
 * @property bool $noindex
 */
#[Fillable(['title', 'slug', 'is_home', 'status', 'blocks', 'meta_description', 'noindex'])]
class Page extends Model
{
    use FlushesSiteCache, LogsActivity, SoftDeletes;

    public const STATUSES = ['draft' => 'Draft', 'published' => 'Published'];

    /** Slugs that would collide with application routes. */
    public const RESERVED_SLUGS = [
        'admin', 'news', 'register-interest', 'storage', 'up', 'css', 'js', 'fonts', 'images',
        'livewire', 'filament', 'login', 'logout', 'api', 'vendor', 'build', 'robots.txt', 'favicon.ico',
    ];

    protected function casts(): array
    {
        return [
            'is_home' => 'boolean',
            'noindex' => 'boolean',
            'blocks' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Page $page) {
            // Defence in depth: sanitise every rich-text field inside blocks on save.
            $page->blocks = Html::sanitizeBlocks($page->blocks ?? []);
        });

        static::saved(function (Page $page) {
            // Only one home page at a time.
            if ($page->is_home) {
                static::query()->whereKeyNot($page->getKey())->where('is_home', true)->update(['is_home' => false]);
            }
        });
    }

    /** @param Builder<Page> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', 'published');
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function url(): string
    {
        return $this->is_home ? url('/') : url('/'.$this->slug);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['title', 'slug', 'status', 'is_home'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('content');
    }
}
