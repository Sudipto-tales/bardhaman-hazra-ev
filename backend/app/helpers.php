<?php

use App\Support\SiteImages;

if (! function_exists('site_image')) {
    /** Url for a site image slot: the replacement from Resources › Media, else public/assets/{key} (18h). */
    function site_image(string $key): string
    {
        return SiteImages::url($key);
    }
}
