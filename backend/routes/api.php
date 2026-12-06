<?php

use Illuminate\Support\Facades\Route;

Route::domain(config('app.api_domain'))->group(function () {
    Route::get('/ping', fn () => ['ok' => true, 'time' => now()->toIso8601String()]);
});
