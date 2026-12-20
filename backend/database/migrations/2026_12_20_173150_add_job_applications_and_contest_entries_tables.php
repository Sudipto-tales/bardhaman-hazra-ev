<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Step 16c-3: career applications and social-media contest entries from the website. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_applications', function (Blueprint $t) {
            $t->id();
            $t->string('position', 60);                    // job id from the career page, or "general"
            $t->string('name');
            $t->string('phone', 15);
            $t->string('email');
            $t->string('city', 100);
            $t->string('experience', 10);                  // 0 | 1-2 | 3-5 | 6-10 | 10+
            $t->string('notice', 10);                      // now | 15 | 30 | 60 | 90 (days)
            $t->string('profile_url', 500)->nullable();
            $t->string('resume_path');                     // local disk
            $t->text('note')->nullable();
            $t->string('status', 20)->default('new');      // new | shortlisted | rejected | hired
            $t->string('page', 100)->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamps();
            $t->index('status');
        });

        Schema::create('contest_entries', function (Blueprint $t) {
            $t->id();
            $t->string('contest', 60);                     // contest id from the contest page
            $t->string('name');
            $t->string('phone', 15);
            $t->string('email');
            $t->string('city', 100);
            $t->string('post_url', 500);
            $t->string('handle', 31);                      // stored with "@"
            $t->string('owner', 3)->nullable();            // yes | no: owns a Hazra scooter
            $t->string('story', 600)->nullable();
            $t->string('status', 20)->default('new');      // new | approved | rejected | winner
            $t->string('page', 100)->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamps();
            $t->unique(['contest', 'post_url']);
            $t->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contest_entries');
        Schema::dropIfExists('job_applications');
    }
};
