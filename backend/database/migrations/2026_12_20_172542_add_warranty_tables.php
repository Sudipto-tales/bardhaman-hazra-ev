<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Step 16c-2: website warranty registrations and paid extended-warranty requests. Rules: config/warranty.php. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warranty_registrations', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 20)->unique();             // WR-261220-K7Q2
            $t->string('name');
            $t->string('email');
            $t->string('phone', 15)->index();
            $t->string('address', 500);
            $t->string('pin', 6);
            $t->string('model', 60);                           // website model id
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->string('reg_no', 20)->nullable()->index();     // stored without spaces, upper case
            $t->string('vin', 17)->index();                    // upper case
            $t->string('motor_no', 40);
            $t->string('controller_no', 40)->nullable();
            $t->string('battery_type', 10);                    // lithium | graphene | na
            $t->string('battery_voltage', 5)->nullable();      // graphene only: 48V | 60V | 72V
            $t->string('battery_serial', 40)->nullable();
            $t->string('charger_serial', 40)->nullable();
            $t->date('purchase_date');
            $t->boolean('same_day')->default(false);           // registered on the purchase day (IST) → free extended years
            $t->foreignId('showroom_id')->nullable()->constrained()->nullOnDelete(); // dealer picked from the list
            $t->string('dealer_other')->nullable();            // "my dealer isn't listed"
            $t->string('invoice_path');                        // local disk
            $t->string('status', 20)->default('pending');      // pending | verified | rejected
            $t->dateTime('verified_at')->nullable();
            $t->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $t->text('notes')->nullable();
            $t->string('page', 100)->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamps();
            $t->index('status');
        });

        Schema::create('extended_warranties', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 20)->unique();             // EW-261220-K7Q2
            $t->foreignId('warranty_registration_id')->nullable()->constrained()->nullOnDelete(); // matched by VIN
            $t->string('plan', 10);                            // basic | premium (config/warranty.php)
            $t->unsignedTinyInteger('years');                  // snapshot of the plan
            $t->decimal('price', 10, 2);                       // snapshot, INR
            $t->string('name');
            $t->string('email');
            $t->string('phone', 15);
            $t->string('model', 60);
            $t->string('vin', 17)->index();
            $t->string('motor_no', 40);
            $t->string('controller_no', 40);
            // pending_payment → staff verify the vehicle and send a payment link by hand (no gateway) → active
            $t->string('status', 20)->default('pending_payment'); // pending_payment | active | rejected | cancelled
            $t->dateTime('paid_at')->nullable();
            $t->date('ends_on')->nullable();                   // set when activated
            $t->text('notes')->nullable();
            $t->string('page', 100)->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamps();
            $t->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('extended_warranties');
        Schema::dropIfExists('warranty_registrations');
    }
};
