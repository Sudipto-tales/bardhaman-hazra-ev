<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Step 16c-1: showrooms / service centres (website locator) and test-ride bookings. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('showrooms', function (Blueprint $t) {
            $t->id();
            $t->string('code', 40)->unique();              // public id used by the website ("ghz")
            $t->string('name');
            $t->string('type', 20)->default('showroom');   // showroom (sales + service + test rides) | service
            $t->string('city', 100);
            $t->string('state', 100)->nullable();
            $t->string('address', 500);
            $t->string('pin', 6)->index();
            $t->string('phone', 20);
            $t->decimal('lat', 10, 7)->nullable();
            $t->decimal('lng', 10, 7)->nullable();
            $t->string('hours')->nullable();               // display text, e.g. "Mon–Sat 10:00–20:00"
            $t->json('schedule')->nullable();              // {"0": ["11:00","18:00"], …} weekday 0 = Sunday; null = standard slots
            $t->string('maps_url', 500)->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('test_rides', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 20)->unique();         // TR-261220-K7Q2
            $t->foreignId('showroom_id')->constrained()->restrictOnDelete();
            $t->string('model', 60);                       // website model id
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->date('ride_date');                         // showroom local date (IST)
            $t->string('ride_time', 5);                    // "10:00" IST
            $t->string('name');
            $t->string('phone', 15);
            $t->string('email');
            $t->string('city', 100);
            $t->string('pin', 6);
            $t->string('contact_via', 10);                 // call | whatsapp | email
            $t->string('message', 500)->nullable();
            $t->string('search_pin', 6)->nullable();
            $t->string('status', 20)->default('requested'); // requested | confirmed | completed | cancelled | no_show
            $t->string('page', 100)->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamps();
            $t->index(['showroom_id', 'ride_date']);
            $t->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('test_rides');
        Schema::dropIfExists('showrooms');
    }
};
