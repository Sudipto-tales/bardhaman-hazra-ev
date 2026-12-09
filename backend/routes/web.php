<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::domain(config('app.web_domain'))->group(function () {
    // Public website (Step 16): one named route per page, see config/site.php
    foreach (config('site.pages') as $page => $uri) {
        Route::view($uri, "site.$page")->name("site.$page");
    }

    // Old "<page>.html" links (page JS still builds them) → clean URL. Keeps ?query; the browser keeps #hash.
    Route::get('{file}.html', function (Request $request, string $file) {
        $page = config("site.aliases.$file", $file);
        abort_unless(array_key_exists($page, config('site.pages')), 404);
        $query = $request->getQueryString();

        return redirect(route("site.$page").($query ? "?$query" : ''), 301);
    })->where('file', '[a-z0-9-]+')->name('site.html');

    Route::view('/privacy', 'privacy')->name('privacy');
});
