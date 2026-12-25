<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Blog content (Step 19.3): the public /blog + /blog-single pages read these instead of the
 * hardcoded window.HZ.POSTS/POST_CATS/AUTHORS in public/scripts/data.js. Managed in the admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('authors', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();          // HZ.AUTHORS key ("editorial", "priya")
            $t->string('name');
            $t->string('role')->nullable();
            $t->string('color', 7)->nullable();    // byline avatar colour, "#rrggbb"
            $t->timestamps();
        });

        Schema::create('post_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();          // chip label, also stored on each post
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('posts', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('title');
            $t->string('category');                 // one of post_categories.name
            $t->foreignId('author_id')->nullable()->constrained()->nullOnDelete();
            $t->text('excerpt')->nullable();
            $t->longText('body')->nullable();       // sanitised HTML
            $t->string('pending')->nullable();      // "content to be supplied" note (stub posts)
            $t->string('link')->nullable();         // optional "related page" URL
            $t->string('image')->nullable();        // storage path, or an assets/* design path
            $t->string('image_pos')->default('50% 50%');
            $t->unsignedSmallInteger('read_minutes')->nullable();
            $t->boolean('is_featured')->default(false);
            $t->string('status')->default('draft'); // draft | published
            $t->timestamp('published_at')->nullable();
            $t->timestamps();

            $t->index(['status', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
        Schema::dropIfExists('post_categories');
        Schema::dropIfExists('authors');
    }
};
