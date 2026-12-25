<?php

namespace App\Support;

use App\Models\SiteImage;

/** Resolves site image slots (config/site_images.php) to a library image url or the design file (18h §4). */
class SiteImages
{
    /** @var array<string, string>|null slot key => url, loaded once per request */
    private static ?array $map = null;

    public static function url(string $key): string
    {
        if (self::$map === null) {
            self::$map = SiteImage::with('media')->get()
                ->filter(fn (SiteImage $s) => $s->media)
                ->mapWithKeys(fn (SiteImage $s) => [$s->key => $s->media->url()])->all();
        }

        return self::$map[$key] ?? asset('assets/'.$key);
    }

    /** Forget the cached map (after a slot changes, and between tests). */
    public static function flush(): void
    {
        self::$map = null;
    }
}
