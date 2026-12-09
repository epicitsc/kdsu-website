<?php

namespace App\Models;

use App\Models\Concerns\FlushesSiteCache;
use App\Support\Html;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property Carbon $published_on
 * @property string|null $date_label
 * @property string|null $cover_image
 * @property string|null $cover_alt
 * @property string|null $excerpt
 * @property string|null $body
 * @property array<int, array<string, mixed>>|null $gallery
 * @property string $status
 */
#[Fillable(['title', 'slug', 'published_on', 'date_label', 'cover_image', 'cover_alt', 'excerpt', 'body', 'gallery', 'status'])]
class NewsPost extends Model
{
    use FlushesSiteCache, LogsActivity, SoftDeletes;

    protected function casts(): array
    {
        return [
            'published_on' => 'date',
            'gallery' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (NewsPost $post) {
            $post->body = Html::purify($post->body);
        });
    }

    /** @param Builder<NewsPost> $query */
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
        return route('news.show', $this->slug);
    }

    /** Human date shown on the site; an optional label (e.g. "May 2025") overrides the full date. */
    public function displayDate(): string
    {
        return $this->date_label ?: $this->published_on->format('j F Y');
    }

    /** Machine-readable value for <time datetime>. */
    public function machineDate(): string
    {
        return $this->published_on->format('Y-m-d');
    }

    public function coverUrl(): ?string
    {
        return $this->cover_image ? Storage::disk('public')->url($this->cover_image) : null;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['title', 'slug', 'status', 'published_on'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName('content');
    }
}
