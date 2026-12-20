<?php

use App\Http\Controllers\Site\FormController;
use App\Http\Controllers\Site\ShowroomController;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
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

    // Website forms (Step 16b), posted by Hazra.send() in public/scripts/chrome.js (API base = this site, set
    // in the page head). Anonymous, no session state to protect and the design JS sends no CSRF header → CSRF off;
    // abuse is limited by the 'site-forms' rate limit.
    Route::prefix('api')->name('site.form.')->middleware('throttle:site-forms')
        ->withoutMiddleware(ValidateCsrfToken::class)
        ->controller(FormController::class)->group(function () {
            Route::post('enquiries', 'enquiry')->name('enquiry');
            Route::post('leads', 'lead')->name('lead');
            Route::post('contact', 'contact')->name('contact');
            Route::post('dealer-enquiries', 'dealer')->name('dealer');
            Route::post('service-requests', 'service')->name('service');
            Route::post('callbacks', 'callback')->name('callback');
            Route::post('newsletter', 'newsletter')->name('newsletter');
        });

    // Showroom locator + test rides (Step 16c): lookups get their own, looser rate limit
    Route::prefix('api')->name('site.')->withoutMiddleware(ValidateCsrfToken::class)
        ->controller(ShowroomController::class)->group(function () {
            Route::middleware('throttle:site-lookups')->group(function () {
                Route::get('showrooms', 'index')->name('showrooms');
                Route::get('showrooms/{code}/slots', 'slots')->name('showrooms.slots');
            });
            Route::post('test-rides', 'book')->middleware('throttle:site-forms')->name('form.test-ride');
        });
});
