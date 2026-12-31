<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The old prototype scooter photos (dark_scutie / scutie_light) are replaced by the home hero
 * pictures. Seeded posts/news already in the database still point at the old files: move them
 * over. Rows an editor gave their own image are left alone. The old files stay in public/assets.
 */
return new class extends Migration
{
    private const MAP = [
        'assets/dark_scutie.webp' => 'assets/dynamo-hero-night.webp',
        'assets/scutie_light.webp' => 'assets/dynamo-hero.webp',
    ];

    public function up(): void
    {
        foreach (['posts', 'news_articles'] as $table) {
            foreach (self::MAP as $old => $new) {
                DB::table($table)->where('image', $old)->update(['image' => $new, 'image_pos' => '50% 48%']);
            }
        }
    }

    public function down(): void
    {
        // One-way content change: the old photos are no longer referenced anywhere.
    }
};
