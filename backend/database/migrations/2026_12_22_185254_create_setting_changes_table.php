<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Step 18e: "Change history" drawer on the Settings page.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('setting_changes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('key', 100);
            $t->json('old_value')->nullable();
            $t->json('new_value')->nullable();
            $t->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('setting_changes');
    }
};
