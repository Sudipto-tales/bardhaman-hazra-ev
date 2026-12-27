<?php

use App\Support\SiteImages;

if (! function_exists('site_image')) {
    /** Url for a site image slot: the replacement from Resources › Media, else public/assets/{key} (18h). */
    function site_image(string $key): string
    {
        return SiteImages::url($key);
    }
}

if (! function_exists('asset_v')) {
    /** asset() + ?v=<file mtime>, so a changed CSS/JS file gets a new URL (the host caches them for 7 days). */
    function asset_v(string $path): string
    {
        $file = public_path($path);

        return asset($path).(is_file($file) ? '?v='.filemtime($file) : '');
    }
}
