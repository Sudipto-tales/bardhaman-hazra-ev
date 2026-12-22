<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $t) {
            $t->string('type', 12)->change();                  // in | out | break_start | break_end
            $t->string('break_type', 20)->nullable()->after('type');   // break_start: lunch | tea | prayer | personal | other
            $t->decimal('lat', 10, 7)->nullable()->change();   // admin-entered records have no location
            $t->decimal('lng', 10, 7)->nullable()->change();
            $t->boolean('is_mock')->default(false)->after('accuracy');
            $t->dateTime('location_at')->nullable()->after('is_mock');   // time of the GPS fix used
            $t->boolean('clock_suspect')->default(false)->after('location_at');
            $t->unsignedInteger('distance_from_office_m')->nullable()->after('clock_suspect');
            $t->string('source', 10)->default('app')->after('at');      // app | admin | auto (midnight check-out, 11.7)
            $t->string('note')->nullable()->after('source');            // required for admin records
            $t->foreignId('created_by_user_id')->nullable()->after('note')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        // Rows the Step 3 shape can't hold: breaks, and admin / auto records without a location
        DB::table('attendances')->whereIn('type', ['break_start', 'break_end'])->orWhereNull('lat')->delete();

        Schema::table('attendances', function (Blueprint $t) {
            $t->dropConstrainedForeignId('created_by_user_id');
            $t->dropColumn(['break_type', 'is_mock', 'location_at', 'clock_suspect', 'distance_from_office_m', 'source', 'note']);
            $t->string('type', 3)->change();
            $t->decimal('lat', 10, 7)->nullable(false)->change();
            $t->decimal('lng', 10, 7)->nullable(false)->change();
        });
    }
};
