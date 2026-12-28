<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Why a phone was signed out (app "Signed out" screen, 2026-12-27): the token row is deleted, so its id is kept
 * here with the reason; a 401 for that token id answers with the reason. Rows older than 30 days are pruned.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_signouts', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('token_id')->unique();      // personal_access_tokens.id that was deleted
            $t->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $t->string('reason', 20);                          // account_off | password_reset | password_changed | admin | other_phone
            $t->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_signouts');
    }
};
