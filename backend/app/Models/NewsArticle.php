<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class NewsArticle extends Model
{
    /** Fixed newsroom categories (HZ.NEWS), in display order. */
    public const CATEGORIES = ['Industry news', 'West Bengal', 'Government & policy', 'Guides', 'Company announcements', 'Events & launches'];

    protected $fillable = [
        'slug', 'title', 'category', 'author', 'excerpt', 'body', 'pending', 'link',
        'image', 'image_pos', 'is_featured', 'status', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    /** Live on the public site: published and the publish date has arrived. */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', Carbon::now());
    }

    public function isLive(): bool
    {
        return $this->status === 'published'
            && $this->published_at !== null
            && $this->published_at->lessThanOrEqualTo(Carbon::now());
    }
}
