<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * 18h §4 Resources: a media library (images the website and articles use), site image slots
 * (a design image on the public site → a library image), and brochures (PDFs, several per scooter).
 * products.brochure_path moves into brochures (one row per product that had one). job_openings.body = §5 editor.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $t) {
            $t->id();
            $t->string('path');                         // on the public disk, media/…
            $t->string('name');                         // original file name
            $t->string('mime', 100);
            $t->unsignedInteger('size');                // bytes
            $t->unsignedSmallInteger('width')->nullable();
            $t->unsignedSmallInteger('height')->nullable();
            $t->string('alt')->nullable();
            $t->string('folder', 60)->nullable()->index();
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        // key = a slot in config/site_images.php (the design file it replaces, e.g. "dynamo-hero.webp")
        Schema::create('site_images', function (Blueprint $t) {
            $t->string('key', 120)->primary();
            $t->foreignId('media_id')->constrained('media')->cascadeOnDelete();
            $t->timestamps();
        });

        Schema::create('brochures', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();   // null = general catalogue
            $t->string('title');
            $t->string('path');
            $t->unsignedInteger('size');
            $t->boolean('is_published')->default(true);
            $t->unsignedInteger('downloads')->default(0);
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();
        });

        $now = now();
        foreach (DB::table('products')->whereNotNull('brochure_path')->get(['id', 'name', 'brochure_path']) as $p) {
            DB::table('brochures')->insert([
                'product_id' => $p->id, 'title' => $p->name.' brochure', 'path' => $p->brochure_path,
                'size' => 0, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        Schema::table('products', fn (Blueprint $t) => $t->dropColumn('brochure_path'));

        // §5: careers get a rich-text description (editor), shown above the bullet lists
        Schema::table('job_openings', fn (Blueprint $t) => $t->longText('body')->nullable()->after('summary'));
    }

    public function down(): void
    {
        Schema::table('job_openings', fn (Blueprint $t) => $t->dropColumn('body'));
        Schema::table('products', fn (Blueprint $t) => $t->string('brochure_path')->nullable());
        foreach (DB::table('brochures')->whereNotNull('product_id')->orderBy('sort_order')->get() as $b) {
            DB::table('products')->where('id', $b->product_id)->whereNull('brochure_path')->update(['brochure_path' => $b->path]);
        }
        Schema::dropIfExists('brochures');
        Schema::dropIfExists('site_images');
        Schema::dropIfExists('media');
    }
};
