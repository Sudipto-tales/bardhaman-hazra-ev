<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Newsroom content (Step 19.4): the public /news + /news-single pages read these instead of the
 * hardcoded window.HZ.NEWS in public/scripts/data.js. Managed in the admin (Content › News).
 * Simpler than posts (19.3): category is a fixed set (NewsArticle::CATEGORIES) and the author is a
 * plain press-office byline, so there are no separate category/author tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news_articles', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('title');
            $t->string('category');                 // one of NewsArticle::CATEGORIES
            $t->string('author')->default('Hazra Newsroom');
            $t->text('excerpt')->nullable();
            $t->longText('body')->nullable();       // sanitised HTML
            $t->string('pending')->nullable();      // "content to be supplied" note (stub stories)
            $t->string('link')->nullable();         // optional "related page" URL
            $t->string('image')->nullable();        // storage path, or an assets/* design path
            $t->string('image_pos')->default('50% 50%');
            $t->boolean('is_featured')->default(false);
            $t->string('status')->default('draft'); // draft | published
            $t->timestamp('published_at')->nullable();
            $t->timestamps();

            $t->index(['status', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_articles');
    }
};
