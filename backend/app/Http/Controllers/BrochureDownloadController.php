<?php

namespace App\Http\Controllers;

use App\Models\Brochure;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Public brochure download (18h): /brochures/{id} on the website. Unpublished → 404. */
class BrochureDownloadController extends Controller
{
    public function __invoke(Brochure $brochure): StreamedResponse
    {
        abort_unless($brochure->is_published && Storage::disk('public')->exists($brochure->path), 404);
        $brochure->increment('downloads');

        return Storage::disk('public')->response($brochure->path, Str::slug($brochure->title).'.pdf', [
            'Content-Type' => 'application/pdf',
        ]);
    }
}
