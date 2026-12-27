<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Check in again after a check-out (2026-12-27): the employee asks, an admin approves or rejects,
     * for that day only. An approved request opens the next session (attendances.session 2, 3, …).
     */
    public function up(): void
    {
        Schema::create('checkin_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $t->date('date');                                  // local (Asia/Kolkata) day it is for
            $t->string('reason', 255);
            $t->string('status', 10)->default('pending');      // pending | approved | rejected (expired = past date, derived)
            $t->foreignId('decided_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->dateTime('decided_at')->nullable();
            $t->string('note', 255)->nullable();               // admin's note, shown on the phone
            $t->foreignId('used_by_attendance_id')->nullable()->constrained('attendances')->nullOnDelete();
            $t->timestamps();
            $t->index(['employee_id', 'date']);
            $t->index(['status', 'date']);
        });

        Schema::table('attendances', function (Blueprint $t) {
            $t->unsignedTinyInteger('session')->default(1)->after('type');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', fn (Blueprint $t) => $t->dropColumn('session'));
        Schema::dropIfExists('checkin_requests');
    }
};
