<?php

use App\Http\Controllers\Admin\AccountSetupController;
use App\Http\Controllers\Admin\AlertController;
use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\AttendanceSheetController;
use App\Http\Controllers\Admin\BrochureController;
use App\Http\Controllers\Admin\CheckinRequestController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DistanceReportController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\ExportController;
use App\Http\Controllers\Admin\HolidayController;
use App\Http\Controllers\Admin\JobOpeningController;
use App\Http\Controllers\Admin\LiveMapController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\ProductCategoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\NewsController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\ProductImportController;
use App\Http\Controllers\Admin\ProductSalesController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\VisitController;
use Illuminate\Support\Facades\Route;

/*
 * Staff admin panel (Step 18), Blade pages copied from html/admin.
 * Sign-in, 2FA challenge, password reset and the profile/password/2FA form posts are Fortify's routes
 * (config/fortify.php, same domain).
 */
Route::domain(config('app.admin_domain'))->name('admin.')->middleware(['auth:web', 'active'])->group(function () {
    // First sign-in: own password first, then 2FA
    Route::get('password/new', [AccountSetupController::class, 'newPassword'])->name('password.new');
    Route::put('password/new', [AccountSetupController::class, 'saveNewPassword'])->name('password.new.save');
    Route::get('two-factor/setup', [AccountSetupController::class, 'twoFactor'])
        ->middleware('password.fresh')->name('two-factor.setup');

    Route::middleware(['password.fresh', '2fa'])->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('profile', [ProfileController::class, 'show'])->name('profile');
        Route::get('profile/recovery-codes', [ProfileController::class, 'recoveryCodes'])
            ->middleware('password.confirm')->name('profile.recovery-codes');
        Route::delete('profile/sessions', [ProfileController::class, 'destroyOtherSessions'])->name('profile.sessions.others');
        Route::delete('profile/sessions/{session}', [ProfileController::class, 'destroySession'])->name('profile.sessions.destroy');

        // People (18b). Each action authorizes with its policy in the controller.
        Route::controller(StaffController::class)->group(function () {
            Route::get('staff', 'index')->name('staff.index');
            Route::post('staff', 'store')->name('staff.store');
            Route::put('staff/{staff}', 'update')->name('staff.update');
            Route::post('staff/{staff}/reset', 'reset')->name('staff.reset');
            Route::delete('staff/{staff}', 'destroy')->name('staff.destroy');
        });

        Route::controller(RoleController::class)->group(function () {
            Route::get('roles', 'index')->name('roles.index');
            Route::post('roles', 'store')->name('roles.store');
            Route::put('roles/{role}', 'update')->name('roles.update');
            Route::delete('roles/{role}', 'destroy')->name('roles.destroy');
        });

        Route::controller(EmployeeController::class)->group(function () {
            Route::get('employees', 'index')->name('employees.index');
            Route::post('employees', 'store')->name('employees.store');
            Route::get('employees/{employee}', 'show')->name('employees.show');
            Route::put('employees/{employee}', 'update')->name('employees.update');
            Route::post('employees/{employee}/reset-password', 'resetPassword')->name('employees.reset-password');
            Route::post('employees/{employee}/sign-out', 'signOut')->name('employees.sign-out');
            Route::put('employees/{employee}/active', 'setActive')->name('employees.active');
        });
        Route::post('checkin-requests/{checkinRequest}', [CheckinRequestController::class, 'decide'])->name('checkin-requests.decide');

        // Sales (18c)
        Route::controller(CustomerController::class)->group(function () {
            Route::get('customers', 'index')->name('customers.index');
            Route::post('customers', 'store')->name('customers.store');
            Route::get('customers/{customer}', 'show')->name('customers.show');
            Route::put('customers/{customer}', 'update')->name('customers.update');
            Route::delete('customers/{customer}', 'destroy')->name('customers.destroy');
            Route::post('customers/{customer}/contacts', 'storeContact')->name('customers.contacts.store');
            Route::put('customers/{customer}/contacts/{contact}', 'updateContact')->name('customers.contacts.update');
            Route::delete('customers/{customer}/contacts/{contact}', 'destroyContact')->name('customers.contacts.destroy');
        });

        Route::get('visits', [VisitController::class, 'index'])->name('visits.index');
        Route::get('visits/{visit}', [VisitController::class, 'show'])->name('visits.show');

        // Monitoring (12)
        Route::get('alerts', [AlertController::class, 'index'])->name('alerts.index');

        // Step 14: live map + Distance & time report
        Route::controller(LiveMapController::class)->group(function () {
            Route::get('live-map', 'index')->name('live-map');
            Route::get('live-map/positions', 'positions')->name('live-map.positions');
            Route::get('live-map/route/{employee}', 'dayRoute')->name('live-map.route');
            Route::get('live-map/customers', 'customers')->name('live-map.customers');
        });
        Route::get('reports/distance', [DistanceReportController::class, 'index'])->name('reports.distance');

        // Step 15: reports + every Excel download
        Route::get('reports/products', [ProductSalesController::class, 'index'])->name('reports.products');
        Route::get('attendance/sheet', [AttendanceSheetController::class, 'index'])->name('attendance.sheet');
        Route::get('export/{report}', ExportController::class)->name('export');

        // Step 18e: Settings (super_admin; View:/Update:Settings)
        Route::controller(SettingsController::class)->group(function () {
            Route::get('settings', 'edit')->name('settings');
            Route::put('settings', 'update')->name('settings.update');
            Route::post('settings/privacy-version', 'publishPrivacy')->name('settings.privacy');
            Route::post('settings/test-mail', 'testMail')->name('settings.test-mail');
        });

        // Attendance (11). Static "records" before any binding; the daily page is the index.
        Route::controller(AttendanceController::class)->group(function () {
            Route::get('attendance', 'daily')->name('attendance.daily');
            Route::get('attendance/records', 'records')->name('attendance.index');
            Route::post('attendance', 'addRecord')->name('attendance.add');
        });

        Route::controller(HolidayController::class)->group(function () {
            Route::get('holidays', 'index')->name('holidays.index');
            Route::post('holidays', 'store')->name('holidays.store');
            Route::put('holidays/{holiday}', 'update')->name('holidays.update');
            Route::delete('holidays/{holiday}', 'destroy')->name('holidays.destroy');
        });

        // Products (18d). Static paths before the {product} binding.
        Route::get('products/import', [ProductImportController::class, 'form'])->name('products.import');
        Route::get('products/import/template', [ProductImportController::class, 'template'])->name('products.import.template');
        Route::post('products/import/preview', [ProductImportController::class, 'preview'])->name('products.import.preview');
        Route::post('products/import/commit', [ProductImportController::class, 'commit'])->name('products.import.commit');

        Route::controller(ProductCategoryController::class)->group(function () {
            Route::post('categories', 'store')->name('categories.store');
            Route::put('categories/{category}', 'update')->name('categories.update');
            Route::delete('categories/{category}', 'destroy')->name('categories.destroy');
        });

        Route::controller(ProductController::class)->group(function () {
            Route::get('products', 'index')->name('products.index');
            Route::post('products/bulk', 'bulk')->name('products.bulk');
            Route::get('products/create', 'create')->name('products.create');
            Route::post('products', 'store')->name('products.store');
            Route::get('products/{product}', 'show')->name('products.show');
            Route::get('products/{product}/edit', 'edit')->name('products.edit');
            Route::put('products/{product}', 'update')->name('products.update');
            Route::delete('products/{product}', 'destroy')->name('products.destroy');
            Route::post('products/{product}/duplicate', 'duplicate')->name('products.duplicate');
        });

        // Blog posts (19.3). Static paths before the {post} binding.
        Route::controller(PostController::class)->group(function () {
            Route::get('posts', 'index')->name('posts.index');
            Route::get('posts/create', 'create')->name('posts.create');
            Route::post('posts', 'store')->name('posts.store');
            Route::get('posts/{post}/edit', 'edit')->name('posts.edit');
            Route::put('posts/{post}', 'update')->name('posts.update');
            Route::delete('posts/{post}', 'destroy')->name('posts.destroy');
        });

        // Newsroom stories (19.4). Static paths before the {news} binding.
        Route::controller(NewsController::class)->group(function () {
            Route::get('news', 'index')->name('news.index');
            Route::get('news/create', 'create')->name('news.create');
            Route::post('news', 'store')->name('news.store');
            Route::get('news/{news}/edit', 'edit')->name('news.edit');
            Route::put('news/{news}', 'update')->name('news.update');
            Route::delete('news/{news}', 'destroy')->name('news.destroy');
        });

        // Career openings (19.5). Static paths before the {opening} binding.
        Route::controller(JobOpeningController::class)->group(function () {
            Route::get('jobs', 'index')->name('jobs.index');
            Route::get('jobs/create', 'create')->name('jobs.create');
            Route::post('jobs', 'store')->name('jobs.store');
            Route::get('jobs/{opening}/edit', 'edit')->name('jobs.edit');
            Route::put('jobs/{opening}', 'update')->name('jobs.update');
            Route::delete('jobs/{opening}', 'destroy')->name('jobs.destroy');
        });

        // Resources (18h): media library + site image slots, brochures. Static paths before {media}.
        Route::controller(MediaController::class)->group(function () {
            Route::get('media', 'index')->name('media.index');
            Route::get('media/picker', 'picker')->name('media.picker');          // JSON for the media picker / editor
            Route::post('media', 'store')->name('media.store');                  // upload (form or fetch → JSON)
            Route::put('media/site/{slot}', 'setSlot')->where('slot', '[a-z0-9/._-]+')->name('media.slot');
            Route::delete('media/site/{slot}', 'resetSlot')->where('slot', '[a-z0-9/._-]+')->name('media.slot.reset');
            Route::put('media/{media}', 'update')->name('media.update');
            Route::delete('media/{media}', 'destroy')->name('media.destroy');
        });
        Route::controller(BrochureController::class)->group(function () {
            Route::get('brochures', 'index')->name('brochures.index');
            Route::post('brochures', 'store')->name('brochures.store');
            Route::put('brochures/{brochure}', 'update')->name('brochures.update');
            Route::delete('brochures/{brochure}', 'destroy')->name('brochures.destroy');
        });
    });
});
