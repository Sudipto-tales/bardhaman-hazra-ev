<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * An image in the media library (18h §4). Site image slots point at one; article bodies embed its url.
 */
class Media extends Model
{
    protected $table = 'media';

    /** Folders offered in the library (free text is not allowed, keeps the filter short). */
    public const FOLDERS = ['Website', 'Blog', 'News', 'Careers', 'Products', 'Other'];

    protected function casts(): array
    {
        return ['size' => 'integer', 'width' => 'integer', 'height' => 'integer'];
    }

    public function uploader() { return $this->belongsTo(User::class, 'uploaded_by'); }

    public function slots() { return $this->hasMany(SiteImage::class); }

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }

    /** Store an upload under media/YYYY/MM and record its size + pixel dimensions. */
    public static function fromUpload(UploadedFile $file, ?string $folder = null, ?int $userId = null): self
    {
        $path = $file->store('media/'.now()->format('Y/m'), 'public');
        [$w, $h] = @getimagesize($file->getRealPath()) ?: [null, null];

        return static::create([
            'path' => $path,
            'name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime' => $file->getMimeType() ?: 'application/octet-stream',
            'size' => $file->getSize(),
            'width' => $w, 'height' => $h,
            'alt' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'folder' => $folder,
            'uploaded_by' => $userId,
        ]);
    }

    /**
     * Where this image is used: site image slots + articles whose body embeds its url.
     *
     * @return list<array{label: string, url: ?string}>
     */
    public function usage(): array
    {
        $out = [];
        $slots = config('site_images.slots');
        foreach ($this->slots as $slot) {
            $out[] = ['label' => 'Website · '.($slots[$slot->key]['label'] ?? $slot->key), 'url' => route('admin.media.index', ['tab' => 'site'])];
        }
        $needle = '%'.$this->path.'%';
        foreach (Post::where('body', 'like', $needle)->get(['id', 'title']) as $p) {
            $out[] = ['label' => 'Blog · '.$p->title, 'url' => route('admin.posts.edit', $p)];
        }
        foreach (NewsArticle::where('body', 'like', $needle)->get(['id', 'title']) as $a) {
            $out[] = ['label' => 'News · '.$a->title, 'url' => route('admin.news.edit', $a)];
        }
        foreach (JobOpening::where('body', 'like', $needle)->get(['id', 'title']) as $j) {
            $out[] = ['label' => 'Careers · '.$j->title, 'url' => route('admin.jobs.edit', $j)];
        }

        return $out;
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        return filled($term) ? $q->where(fn ($w) => $w->where('name', 'like', "%$term%")->orWhere('alt', 'like', "%$term%")) : $q;
    }

    public function sizeLabel(): string
    {
        return $this->size < 1048576 ? max(1, (int) round($this->size / 1024)).' KB' : number_format($this->size / 1048576, 1).' MB';
    }
}
