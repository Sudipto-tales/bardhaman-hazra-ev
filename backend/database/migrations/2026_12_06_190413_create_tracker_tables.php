<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---------- People ----------

        Schema::create('employees', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('phone', 15)->unique();          // app login
            $t->string('email')->nullable();
            $t->string('password');
            $t->char('color', 7)->default('#2563EB');   // identity colour: avatar + route (never a status colour)
            $t->string('photo_path')->nullable();
            $t->time('duty_start')->default('09:00');   // local time (Asia/Kolkata)
            $t->time('duty_end')->default('19:00');
            $t->string('fcm_token')->nullable();        // push notifications
            $t->boolean('is_active')->default(true);
            // latest position, updated on each batch upload
            $t->decimal('last_lat', 10, 7)->nullable();
            $t->decimal('last_lng', 10, 7)->nullable();
            $t->unsignedSmallInteger('last_bearing')->nullable();
            $t->float('last_speed')->nullable();        // m/s
            $t->unsignedTinyInteger('last_battery')->nullable();
            $t->dateTime('last_seen_at')->nullable();
            $t->string('consent_version', 20)->nullable(); // privacy notice version accepted in the app (Step 4)
            $t->dateTime('consented_at')->nullable();
            $t->timestamps();
        });

        Schema::create('customers', function (Blueprint $t) {   // stores / companies
            $t->id();
            $t->string('name');
            $t->string('phone', 15)->unique();          // duplicate-store check
            $t->string('email')->nullable();
            $t->string('address')->nullable();          // prefilled from GPS on the phone
            $t->string('city', 100)->nullable();
            $t->string('area', 100)->nullable();
            $t->string('pincode', 10)->nullable();
            $t->string('store_type', 20)->nullable();   // retail | wholesale | distributor | other
            $t->string('owner_name')->nullable();
            $t->string('gst_number', 15)->nullable();
            $t->string('photo_path')->nullable();       // storefront
            $t->decimal('lat', 10, 7)->nullable();      // set from first visit
            $t->decimal('lng', 10, 7)->nullable();
            $t->unsignedSmallInteger('radius_m')->default(100); // visit location check
            $t->foreignId('created_by_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->index(['lat', 'lng']);                  // nearby-store lookup
        });

        Schema::create('customer_contacts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('phone', 15);
            $t->string('email')->nullable();
            $t->string('designation', 50)->nullable(); // owner | manager | purchase | other
            $t->timestamps();
            $t->unique(['customer_id', 'phone']);
        });

        // ---------- Catalog ----------

        Schema::create('product_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('image_path')->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_category_id')->constrained();
            $t->string('name');
            $t->string('sku')->nullable()->unique();
            $t->string('short_description', 500)->nullable();
            $t->json('specs')->nullable();              // {"Weight": "2 kg", "Material": "Steel"}
            $t->json('images')->nullable();             // ["products/a.webp", ...] (Filament multi-upload)
            $t->string('brochure_path')->nullable();    // PDF (app opens it, Step 10)
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        // ---------- Tracking ----------

        Schema::create('locations', function (Blueprint $t) {
            $t->foreignId('employee_id')->constrained();
            $t->decimal('lat', 10, 7);
            $t->decimal('lng', 10, 7);
            $t->float('accuracy');                      // meters
            $t->float('speed')->nullable();             // m/s
            $t->unsignedSmallInteger('bearing')->nullable(); // 0–359
            $t->string('activity', 12)->nullable();     // still | walking | vehicle | unknown
            $t->unsignedTinyInteger('battery')->nullable();
            $t->boolean('is_mock')->default(false);
            $t->boolean('is_heartbeat')->default(false); // keep-alive fix while still (09 §9.9): shows presence, never adds distance
            $t->dateTime('recorded_at');                // GPS fix time
            $t->dateTime('received_at');                // server time
            $t->primary(['employee_id', 'recorded_at']); // dedupe retries + main query index (no id column)
            $t->index('received_at');                   // summary cron finds new uploads + prune; InnoDB secondary index carries the PK → covering
        });

        Schema::create('stops', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained();
            $t->decimal('lat', 10, 7);
            $t->decimal('lng', 10, 7);
            $t->string('address')->nullable();          // filled by geocode cron
            $t->dateTime('start_at');
            $t->dateTime('end_at');
            $t->unsignedInteger('duration_sec');
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedBigInteger('visit_id')->nullable(); // derived on every recompute (Step 6), no FK
            $t->index(['employee_id', 'start_at']);
            $t->index('start_at');                      // all-employee date-range reports
        });

        Schema::create('daily_summaries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained();
            $t->date('date');                           // local date (Asia/Kolkata)
            $t->unsignedInteger('distance_m')->default(0);
            $t->unsignedInteger('moving_sec')->default(0);
            $t->unsignedInteger('stopped_sec')->default(0);
            $t->unsignedSmallInteger('stop_count')->default(0);
            $t->unsignedInteger('longest_stop_sec')->default(0);
            $t->float('max_speed')->default(0);         // m/s
            $t->unsignedSmallInteger('mock_points')->default(0);
            $t->dateTime('first_at')->nullable();
            $t->dateTime('last_at')->nullable();
            $t->timestamps();
            $t->unique(['employee_id', 'date']);
            $t->index('date');                          // all-employee date-range reports
        });

        // ---------- Field work ----------

        Schema::create('attendances', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();                 // generated on phone
            $t->foreignId('employee_id')->constrained();
            $t->string('type', 3);                      // in | out
            $t->decimal('lat', 10, 7);
            $t->decimal('lng', 10, 7);
            $t->float('accuracy')->nullable();
            $t->string('selfie_path')->nullable();
            $t->dateTime('at');
            $t->timestamps();
            $t->index(['employee_id', 'at']);
            $t->index('at');                            // all-employee date-range reports
        });

        // Visit report (Step 8): store → deal → proof
        Schema::create('visits', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();                 // generated on phone (offline retry safety)
            $t->foreignId('employee_id')->constrained();
            $t->foreignId('customer_id')->constrained();
            $t->foreignId('contact_id')->nullable()->constrained('customer_contacts')->nullOnDelete();
            $t->string('outcome', 20);                  // order | follow_up | not_interested | closed
            $t->string('not_interested_reason', 30)->nullable();
            $t->date('follow_up_on')->nullable();
            $t->text('store_remarks')->nullable();      // employee's remarks about the store (step 1)
            $t->text('notes')->nullable();              // visit notes (step 3)
            $t->unsignedTinyInteger('rating')->nullable(); // 1–5 whole stars, employee's store rating
            $t->string('payment_mode', 10)->nullable(); // cash | online (when anything paid)
            $t->decimal('total_amount', 12, 2)->default(0); // sum of visit_items
            $t->decimal('paid_amount', 12, 2)->default(0);
            // where/when the form was opened (visit start) and submitted
            $t->dateTime('started_at');
            $t->decimal('start_lat', 10, 7)->nullable();
            $t->decimal('start_lng', 10, 7)->nullable();
            $t->float('start_accuracy')->nullable();
            $t->dateTime('submitted_at');
            $t->decimal('lat', 10, 7);
            $t->decimal('lng', 10, 7);
            $t->float('accuracy')->nullable();
            $t->boolean('is_mock')->default(false);
            $t->dateTime('start_location_at')->nullable(); // time of the GPS fix used for start
            $t->dateTime('location_at')->nullable();    // time of the GPS fix used for submit (old fix = flag)
            $t->boolean('clock_suspect')->default(false); // phone clock changed / time in future
            $t->unsignedInteger('distance_from_store_m')->nullable(); // null = new store (no saved location yet)
            $t->string('review_token', 64)->nullable()->unique(); // QR store review link (feature deferred to Step 16; null until then)
            $t->timestamps();
            $t->index(['employee_id', 'started_at']);
            $t->index(['customer_id', 'started_at']);
            $t->index('started_at');                    // all-employee date-range reports
        });

        Schema::create('visit_items', function (Blueprint $t) {   // deal lines
            $t->id();
            $t->foreignId('visit_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->string('product_name');                 // snapshot
            $t->decimal('quantity', 10, 2)->nullable();
            $t->decimal('deal_amount', 12, 2)->nullable(); // null for follow-up interest lines
            $t->decimal('paid_amount', 12, 2)->default(0); // pending = deal − paid (computed)
        });

        Schema::create('visit_photos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('visit_id')->constrained()->cascadeOnDelete();
            $t->string('path');
            $t->string('source', 10);                   // camera | gallery
            $t->dateTime('taken_at')->nullable();
            $t->decimal('lat', 10, 7)->nullable();
            $t->decimal('lng', 10, 7)->nullable();
        });

        Schema::create('store_reviews', function (Blueprint $t) {  // submitted by the store via QR
            $t->id();
            $t->string('review_token', 64)->unique();   // matches visits.review_token (visit may sync later)
            $t->unsignedTinyInteger('rating');          // 1–5 whole stars
            $t->text('comment')->nullable();
            $t->string('reviewer_name')->nullable();
            $t->string('ip', 45)->nullable();
            $t->string('user_agent')->nullable();
            $t->timestamps();
        });

        Schema::create('alerts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained();
            $t->string('type', 30);                     // gps_off | mock_location | low_battery | offline | app_killed | long_stop
            $t->string('message');
            $t->json('data')->nullable();
            $t->dateTime('occurred_at');
            $t->timestamps();
            $t->index(['employee_id', 'occurred_at']); // read state lives in Filament bell notifications (12.2), no read_at
        });
    }

    public function down(): void
    {
        foreach ([
            'alerts', 'store_reviews', 'visit_photos', 'visit_items', 'visits', 'attendances',
            'daily_summaries', 'stops', 'locations', 'products',
            'product_categories', 'customer_contacts', 'customers', 'employees',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
