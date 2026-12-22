<?php

use App\Http\Controllers\Admin\AccountSetupController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\ProductCategoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductImportController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\RoleController;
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
        });

        Route::controller(RoleController::class)->group(function () {
            Route::get('roles', 'index')->name('roles.index');
            Route::post('roles', 'store')->name('roles.store');
            Route::put('roles/{role}', 'update')->name('roles.update');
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

        // Sales (18c)
        Route::controller(CustomerController::class)->group(function () {
            Route::get('customers', 'index')->name('customers.index');
            Route::post('customers', 'store')->name('customers.store');
            Route::get('customers/{customer}', 'show')->name('customers.show');
            Route::put('customers/{customer}', 'update')->name('customers.update');
            Route::post('customers/{customer}/contacts', 'storeContact')->name('customers.contacts.store');
            Route::put('customers/{customer}/contacts/{contact}', 'updateContact')->name('customers.contacts.update');
            Route::delete('customers/{customer}/contacts/{contact}', 'destroyContact')->name('customers.contacts.destroy');
        });

        Route::get('visits', [VisitController::class, 'index'])->name('visits.index');
        Route::get('visits/{visit}', [VisitController::class, 'show'])->name('visits.show');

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
    });
});
