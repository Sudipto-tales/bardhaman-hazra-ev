<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/** Step 16b: website product columns (16 §16.2), enquiries + visits.enquiry_id, and the simple website forms. */
return new class extends Migration
{
    public function up(): void
    {
        // ---------- Products: website columns (16 §16.2) ----------
        Schema::table('products', function (Blueprint $t) {
            $t->string('slug')->nullable()->after('name');
            $t->longText('description')->nullable();
            $t->decimal('price', 12, 2)->nullable();
            $t->boolean('show_price')->default(false);        // false = "Price on request"
            $t->boolean('is_featured')->default(false);
            $t->string('meta_title')->nullable();
            $t->string('meta_description', 300)->nullable();
        });

        // Backfill slug from name (unique), then make it required + unique
        $taken = [];
        foreach (DB::table('products')->orderBy('id')->get(['id', 'name']) as $p) {
            $base = Str::slug($p->name) ?: 'product';
            $slug = $base;
            for ($i = 2; isset($taken[$slug]); $i++) {
                $slug = "$base-$i";
            }
            $taken[$slug] = true;
            DB::table('products')->where('id', $p->id)->update(['slug' => $slug]);
        }
        Schema::table('products', function (Blueprint $t) {
            $t->string('slug')->nullable(false)->change();
            $t->unique('slug');
        });

        // ---------- Enquiries: model page form + lead popup (later: whatsapp / phone / manual) ----------
        Schema::create('enquiries', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('phone', 15);
            $t->string('email')->nullable();
            $t->string('company')->nullable();
            $t->string('city')->nullable();
            $t->string('pin', 6)->nullable();
            $t->text('message')->nullable();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->string('model', 60)->nullable();            // website model id (scripts/data.js), e.g. "matic-s1"
            $t->string('variant', 10)->nullable();          // gr | li
            $t->string('interest', 20)->nullable();         // price | finance | exchange | dealer | buy | test_ride | dealership | service
            $t->string('source', 20)->default('website');   // website | popup | whatsapp | phone | manual
            $t->string('status', 20)->default('new');       // new | contacted | assigned | visited | converted | lost
            $t->foreignId('assigned_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $t->dateTime('assigned_at')->nullable();
            $t->string('page', 100)->nullable();            // page the form was sent from
            $t->string('ip', 45)->nullable();
            $t->timestamps();
            $t->index('status');
        });

        Schema::table('visits', function (Blueprint $t) {
            $t->foreignId('enquiry_id')->nullable()->after('contact_id')->constrained()->nullOnDelete();
        });

        // ---------- Other website forms ----------
        Schema::create('contact_messages', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email');
            $t->string('phone', 15);
            $t->string('department', 20);                  // sales | service | dealers | general
            $t->string('subject', 120);
            $t->text('message');
            $t->string('status', 20)->default('new');       // new | closed
            $t->string('page', 100)->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamps();
            $t->index('status');
        });

        Schema::create('dealer_enquiries', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('phone', 15);
            $t->string('email');
            $t->string('state', 60);
            $t->string('city', 60);
            $t->string('pin', 6);
            $t->string('property', 20);                    // owned | rented | not_yet
            $t->string('format', 20);                      // showroom | sub_dealer | service_point | not_sure
            $t->string('business', 20);                    // auto_dealer | ev_dealer | electronics | retail | new | other
            $t->unsignedSmallInteger('area')->nullable();   // sq ft
            $t->unsignedTinyInteger('experience')->nullable(); // years
            $t->string('investment', 10);                  // lt10 | 10-25 | 25-50 | gt50 (lakh)
            $t->text('message')->nullable();
            $t->string('status', 20)->default('new');       // new | contacted | approved | rejected
            $t->string('page', 100)->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamps();
            $t->index('status');
        });

        Schema::create('service_requests', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 20)->unique();         // SR-YYMMDD-XXXX / CB-…
            $t->string('type', 10);                        // service | callback
            $t->string('name');
            $t->string('phone', 15);
            $t->string('model', 60)->nullable();
            $t->string('vin', 17)->nullable();
            $t->string('category', 30)->nullable();
            $t->string('centre', 60)->nullable();
            $t->text('issue')->nullable();
            $t->string('attachment_path')->nullable();     // local disk (private)
            $t->string('topic', 20)->nullable();           // callback: service | warranty | battery | other
            $t->string('preferred_time', 20)->nullable();  // callback: Any time | Morning | Afternoon | Evening
            $t->string('status', 20)->default('new');       // new | scheduled | done | closed
            $t->string('page', 100)->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamps();
            $t->index(['type', 'status']);
        });

        Schema::create('newsletter_subscribers', function (Blueprint $t) {
            $t->id();
            $t->string('email')->unique();
            $t->string('source', 100)->nullable();         // page it was sent from
            $t->string('ip', 45)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::table('visits', function (Blueprint $t) {
            $t->dropConstrainedForeignId('enquiry_id');
        });
        foreach (['newsletter_subscribers', 'service_requests', 'dealer_enquiries', 'contact_messages', 'enquiries'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('products', function (Blueprint $t) {
            $t->dropUnique(['slug']);
            $t->dropColumn(['slug', 'description', 'price', 'show_price', 'is_featured', 'meta_title', 'meta_description']);
        });
    }
};
