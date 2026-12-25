<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Career openings (Step 19.5): the public /career page lists these instead of the hardcoded JOBS
 * array in public/scripts/pages/career.js. Managed in the admin (Content › Careers). Department is a
 * fixed set (JobOpening::DEPARTMENTS, matching career.js's DC colour map); responsibilities and
 * requirements are bullet lists stored as JSON. Applications still POST to JobApplication (16c-3).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_openings', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('title');
            $t->string('department');               // one of JobOpening::DEPARTMENTS
            $t->string('location');
            $t->string('type')->default('Full-time'); // Full-time | Part-time | Trainee | …
            $t->string('experience')->nullable();     // "1–3 yrs", "Fresher", …
            $t->text('summary')->nullable();
            $t->json('responsibilities')->nullable();  // "You will" bullets
            $t->json('requirements')->nullable();      // "You have" bullets
            $t->boolean('is_open')->default(true);
            $t->integer('sort_order')->default(0);
            $t->timestamps();

            $t->index(['is_open', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_openings');
    }
};
