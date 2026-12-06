<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('phone', 15)->nullable()->after('email');
            $t->boolean('is_active')->default(true)->after('password');
            $t->boolean('must_change_password')->default(true)->after('is_active');
            $t->dateTime('last_login_at')->nullable();
            // Filament app (TOTP) 2FA
            $t->text('app_authentication_secret')->nullable();
            $t->text('app_authentication_recovery_codes')->nullable();
        });

        Schema::table('employees', function (Blueprint $t) {
            $t->string('employee_code', 30)->nullable()->unique()->after('id');
            // false: rows created outside the panel (seeder, tests) aren't locked out; CreateEmployee / reset set true
            $t->boolean('must_change_password')->default(false)->after('password');
            $t->dateTime('deactivated_at')->nullable(); // purge clock (7.10 tracker:purge-employee)
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn([
            'phone', 'is_active', 'must_change_password', 'last_login_at',
            'app_authentication_secret', 'app_authentication_recovery_codes',
        ]));
        Schema::table('employees', fn (Blueprint $t) => $t->dropColumn(['employee_code', 'must_change_password', 'deactivated_at']));
    }
};
