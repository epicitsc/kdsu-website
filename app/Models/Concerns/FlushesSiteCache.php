<?php

namespace App\Models\Concerns;

use App\Support\SiteData;

/**
 * Clears the cached site chrome (menus, settings) whenever content changes,
 * so edits made in the admin appear on the public site immediately.
 */
trait FlushesSiteCache
{
    protected static function bootFlushesSiteCache(): void
    {
        // "restored" only fires for soft-deleting models; registering it on others is harmless.
        foreach (['saved', 'deleted', 'restored'] as $event) {
            static::registerModelEvent($event, fn () => SiteData::flush());
        }
    }
}
