<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('holidays', function (Blueprint $t) {
            $t->id();
            $t->string('type', 10);                              // weekly | annual | once
            $t->unsignedTinyInteger('day_of_week')->nullable();  // weekly: 0 = Sunday … 6 = Saturday
            $t->json('weeks')->nullable();                       // weekly: [2, 4] = 2nd + 4th only; empty = every week
            $t->date('date')->nullable();                        // once: that date · annual: month + day, every year
            $t->date('valid_from')->nullable();                  // weekly: pattern start date (11.6 "Weekly pattern")
            $t->foreignId('employee_id')->nullable()->constrained()->cascadeOnDelete(); // set = leave (once rules only)
            $t->string('reason');
            $t->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        // Every Sunday off (replaces a hard-coded default)
        DB::table('holidays')->insert(['type' => 'weekly', 'day_of_week' => 0, 'valid_from' => '2000-01-01',
            'reason' => 'Weekly off', 'created_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        Schema::dropIfExists('holidays');
    }
};
