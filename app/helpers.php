<?php

use App\Models\Page;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

if (! function_exists('media_url')) {
    /** Public URL for an uploaded image path, or null if the path is missing or unsafe. */
    function media_url(mixed $path): ?string
    {
        if (is_array($path)) {
            $path = reset($path);
        }

        if (! is_string($path) || $path === '' || str_contains($path, '..') || ! preg_match('#^[A-Za-z0-9/_\-.]+$#', $path)) {
            return null;
        }

        return Storage::disk('public')->url($path);
    }
}

if (! function_exists('page_unique_slug')) {
    /** A URL slug for a page title that is unique and not reserved. */
    function page_unique_slug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'page';
        if (in_array($base, Page::RESERVED_SLUGS, true)) {
            $base .= '-page';
        }

        $slug = $base;
        $i = 2;
        while (Page::withTrashed()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
