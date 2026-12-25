<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Models\SiteImage;
use App\Support\ListQuery;
use App\Support\SiteImages;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Resources › Media (18h §4). Library tab: upload / alt / folder / delete images. Site images tab: the
 * slots in config/site_images.php — replace a design image on the public site with a library image, or reset.
 * picker() feeds the media picker (image inputs + the article editor).
 */
class MediaController extends Controller
{
    private const IMAGE_RULE = ['image', 'mimes:jpg,jpeg,png,webp,gif,svg', 'max:8192'];

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Media::class);

        if ($request->query('tab') === 'site') {
            $set = SiteImage::with('media')->get()->keyBy('key');
            $slots = collect(config('site_images.slots'))->map(fn ($s, $key) => $s + [
                'key' => $key,
                'url' => site_image($key),
                'media' => $set[$key]->media ?? null,
            ]);

            return view('admin.media.site', [
                'groups' => $slots->groupBy('group')->sortBy(fn ($_, $g) => array_search($g, config('site_images.groups'), true)),
                'replaced' => $set->count(),
            ]);
        }

        $query = Media::query()->withCount('slots');
        ListQuery::search($query, $request->query('q'), ['name', 'alt']);
        $query->when(in_array($request->query('folder'), Media::FOLDERS, true), fn ($q) => $q->where('folder', $request->query('folder')));
        ListQuery::sort($query, $request, ['name' => 'name', 'size' => 'size', 'date' => 'created_at'], '-date');
        $media = $query->paginate(ListQuery::perPage(gridable: true))->withQueryString();

        return view('admin.media.index', [
            'media' => $media,
            'usage' => $media->getCollection()->mapWithKeys(fn (Media $m) => [$m->id => $m->usage()]),
            'folders' => Media::FOLDERS,
            'stats' => [
                'total' => Media::count(),
                'size' => Media::sum('size'),
                'site' => SiteImage::count(),
            ],
        ]);
    }

    /** JSON list for the media picker: ?q= search, ?page=. */
    public function picker(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Media::class);

        $query = Media::query()->latest();
        ListQuery::search($query, $request->query('q'), ['name', 'alt']);
        $page = $query->paginate(24);

        return response()->json([
            'items' => collect($page->items())->map(fn (Media $m) => $this->item($m))->all(),
            'more' => $page->hasMorePages(),
        ]);
    }

    /** Upload one or more images. From fetch (Accept: json) → the new items; from the page form → back. */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $this->authorize('create', Media::class);
        $data = $request->validate([
            'files' => ['required', 'array', 'max:20'],
            'files.*' => self::IMAGE_RULE,
            'folder' => ['nullable', Rule::in(Media::FOLDERS)],
        ]);

        $items = collect($request->file('files'))
            ->map(fn ($f) => Media::fromUpload($f, $data['folder'] ?? null, $request->user()->id));

        if ($request->expectsJson()) {
            return response()->json(['items' => $items->map(fn (Media $m) => $this->item($m))->values()], 201);
        }

        return back()->with('toast', $items->count() === 1 ? 'Image uploaded.' : $items->count().' images uploaded.');
    }

    public function update(Request $request, Media $media): RedirectResponse
    {
        $this->authorize('update', $media);
        $media->update($request->validate([
            'alt' => ['nullable', 'string', 'max:255'],
            'folder' => ['nullable', Rule::in(Media::FOLDERS)],
        ]));

        return back()->with('toast', 'Image details saved.');
    }

    /** Blocked while the image is on the site or inside an article (deleting would leave a broken image). */
    public function destroy(Media $media): RedirectResponse
    {
        $this->authorize('delete', $media);
        if ($used = $media->usage()) {
            return back()->with('toast_icon', 'error')->with('toast', 'This image is in use ('.collect($used)->pluck('label')->take(3)->implode(', ').'). Replace it there first.');
        }
        Storage::disk('public')->delete($media->path);
        $media->delete();

        return back()->with('toast', 'Image deleted.');
    }

    /** Point a site slot at a library image (media_id) or a fresh upload (file). */
    public function setSlot(Request $request, string $slot): RedirectResponse
    {
        $this->authorize('update', Media::class);
        abort_unless(array_key_exists($slot, config('site_images.slots')), 404);
        $data = $request->validate([
            'media_id' => ['required_without:file', 'nullable', 'integer', 'exists:media,id'],
            'file' => ['required_without:media_id', 'nullable', ...self::IMAGE_RULE],
        ]);

        $mediaId = $request->hasFile('file')
            ? Media::fromUpload($request->file('file'), 'Website', $request->user()->id)->id
            : (int) $data['media_id'];
        SiteImage::updateOrCreate(['key' => $slot], ['media_id' => $mediaId]);
        SiteImages::flush();

        return redirect()->route('admin.media.index', ['tab' => 'site'])
            ->with('toast', config("site_images.slots.$slot.label").' replaced on the website.');
    }

    /** Back to the design image. The library image stays in the library. */
    public function resetSlot(string $slot): RedirectResponse
    {
        $this->authorize('update', Media::class);
        abort_unless(array_key_exists($slot, config('site_images.slots')), 404);
        SiteImage::whereKey($slot)->delete();
        SiteImages::flush();

        return redirect()->route('admin.media.index', ['tab' => 'site'])
            ->with('toast', config("site_images.slots.$slot.label").' is back to the original image.');
    }

    private function item(Media $m): array
    {
        return [
            'id' => $m->id, 'url' => $m->url(), 'name' => $m->name, 'alt' => $m->alt,
            'w' => $m->width, 'h' => $m->height, 'size' => $m->sizeLabel(),
        ];
    }
}
