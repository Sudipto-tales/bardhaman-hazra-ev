<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** A PDF brochure (18h §4): several per scooter, or a general catalogue (product_id null). */
class Brochure extends Model
{
    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'size' => 'integer', 'downloads' => 'integer'];
    }

    public function product() { return $this->belongsTo(Product::class); }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('is_published', true);
    }

    /** Direct file url (the app downloads it; counts are only kept for website downloads). */
    public function fileUrl(): string
    {
        return Storage::disk('public')->url($this->path);
    }

    /** Public download link on the website (counts downloads). */
    public function downloadUrl(): string
    {
        return route('site.brochure', $this);
    }

    public function sizeLabel(): string
    {
        if (! $this->size) {
            return 'PDF';
        }

        return $this->size < 1048576 ? max(1, (int) round($this->size / 1024)).' KB' : number_format($this->size / 1048576, 1).' MB';
    }
}
