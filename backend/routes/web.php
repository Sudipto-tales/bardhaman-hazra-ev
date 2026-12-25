<?php

use App\Http\Controllers\BrochureDownloadController;
use App\Http\Controllers\Site\FormController;
use App\Http\Controllers\Site\OtpController;
use App\Http\Controllers\Site\ShowroomController;
use App\Http\Controllers\Site\WarrantyController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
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

    // Brochure PDFs (18h): published only, counts downloads, then sends the file.
    Route::get('brochures/{brochure}', BrochureDownloadController::class)->name('site.brochure');

    // Website forms (Step 16b), posted by Hazra.send() in public/scripts/chrome.js (API base = this site, set
    // in the page head). Anonymous, no session state to protect and the design JS sends no CSRF header → CSRF off;
    // abuse is limited by the 'site-forms' rate limit.
    Route::prefix('api')->name('site.form.')->middleware('throttle:site-forms')
        ->withoutMiddleware(PreventRequestForgery::class)
        ->controller(FormController::class)->group(function () {
            Route::post('enquiries', 'enquiry')->name('enquiry');
            Route::post('leads', 'lead')->name('lead');
            Route::post('contact', 'contact')->name('contact');
            Route::post('dealer-enquiries', 'dealer')->name('dealer');
            Route::post('service-requests', 'service')->name('service');
            Route::post('callbacks', 'callback')->name('callback');
            Route::post('newsletter', 'newsletter')->name('newsletter');
            Route::post('applications', 'application')->name('application');          // 16c-3
            Route::post('contest-entries', 'contestEntry')->name('contest-entry');    // 16c-3
        });

    // Showroom locator + test rides (Step 16c): lookups get their own, looser rate limit
    Route::prefix('api')->name('site.')->withoutMiddleware(PreventRequestForgery::class)
        ->controller(ShowroomController::class)->group(function () {
            Route::middleware('throttle:site-lookups')->group(function () {
                Route::get('showrooms', 'index')->name('showrooms');
                Route::get('showrooms/{code}/slots', 'slots')->name('showrooms.slots');
            });
            Route::post('test-rides', 'book')->middleware('throttle:site-forms')->name('form.test-ride');
        });

    // OTP + warranty (Step 16c-2). OTP and lookups have their own limits; per-mobile OTP limits in App\Services\Otp
    Route::prefix('api')->name('site.')->withoutMiddleware(PreventRequestForgery::class)->group(function () {
        Route::middleware('throttle:site-otp')->controller(OtpController::class)->group(function () {
            Route::post('otp/send', 'send')->name('otp.send');
            Route::post('otp/verify', 'verify')->name('otp.verify');
        });
        Route::controller(WarrantyController::class)->prefix('warranty')->name('warranty.')->group(function () {
            Route::post('registrations', 'register')->middleware('throttle:site-forms')->name('register');
            Route::post('extended', 'extended')->middleware('throttle:site-forms')->name('extended');
            Route::post('lookup', 'lookup')->middleware('throttle:site-lookups')->name('lookup');
        });
    });
});
