<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alerts', function (Blueprint $t) {
            $t->string('severity', 10)->default('warning')->after('type');   // critical | warning | info
            $t->dateTime('resolved_at')->nullable()->after('occurred_at');  // state alerts only
            $t->index(['type', 'resolved_at']);                              // no read_at: read state = bell notifications (12.2)
        });

        Schema::table('employees', function (Blueprint $t) {
            $t->json('device_state')->nullable();            // last heartbeat body
            $t->dateTime('heartbeat_at')->nullable();
            $t->dateTime('last_contact_at')->nullable();     // any app API call
        });
    }

    public function down(): void
    {
        Schema::table('alerts', function (Blueprint $t) {
            $t->dropIndex(['type', 'resolved_at']);
            $t->dropColumn(['severity', 'resolved_at']);
        });
        Schema::table('employees', fn (Blueprint $t) => $t->dropColumn(['device_state', 'heartbeat_at', 'last_contact_at']));
    }
};
