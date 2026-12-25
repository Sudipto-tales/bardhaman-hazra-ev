<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JobOpening;
use App\Support\ListQuery;
use App\Support\RichText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Careers admin (Step 19.5). Openings that the public /career page lists (via the site.career
 * composer). Department is a fixed set (JobOpening::DEPARTMENTS); the "You will" / "You have" bullet
 * lists are entered one per line and stored as JSON. Applications still POST to JobApplication (16c-3).
 */
class JobOpeningController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', JobOpening::class);

        $query = JobOpening::query();
        ListQuery::search($query, $request->query('q'), ['title', 'location', 'summary']);
        $query->when($request->query('department'), fn ($q, $d) => $q->where('department', $d))
            ->when(in_array($request->query('status'), ['open', 'closed'], true),
                fn ($q) => $q->where('is_open', $request->query('status') === 'open'));
        ListQuery::sort($query, $request, [
            'title' => 'title', 'department' => 'department', 'location' => 'location', 'order' => 'sort_order',
        ], 'order');

        return view('admin.jobs.index', [
            'openings' => $query->paginate(ListQuery::perPage(gridable: true))->withQueryString(),
            'departments' => JobOpening::DEPARTMENTS,
            'stats' => [
                'total' => JobOpening::count(),
                'open' => JobOpening::open()->count(),
                'closed' => JobOpening::where('is_open', false)->count(),
                'teams' => JobOpening::open()->distinct('department')->count('department'),
            ],
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', JobOpening::class);

        return $this->form(new JobOpening([
            'type' => 'Full-time', 'is_open' => true, 'department' => JobOpening::DEPARTMENTS[0],
            'sort_order' => (int) JobOpening::max('sort_order') + 1,
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', JobOpening::class);
        $opening = new JobOpening();
        $this->save($opening, $request);

        return redirect()->route('admin.jobs.edit', $opening)->with('toast', __('Opening created'));
    }

    public function edit(JobOpening $opening): View
    {
        $this->authorize('update', $opening);

        return $this->form($opening);
    }

    public function update(Request $request, JobOpening $opening): RedirectResponse
    {
        $this->authorize('update', $opening);
        $this->save($opening, $request);

        return redirect()->route('admin.jobs.edit', $opening)->with('toast', __('Saved'));
    }

    public function destroy(JobOpening $opening): RedirectResponse
    {
        $this->authorize('delete', $opening);
        $opening->delete();

        return redirect()->route('admin.jobs.index')->with('toast', __('Opening deleted'));
    }

    private function form(JobOpening $opening): View
    {
        return view('admin.jobs.form', [
            'opening' => $opening,
            'departments' => JobOpening::DEPARTMENTS,
        ]);
    }

    private function save(JobOpening $opening, Request $request): void
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', Rule::unique('job_openings', 'slug')->ignore($opening)],
            'department' => ['required', 'string', Rule::in(JobOpening::DEPARTMENTS)],
            'location' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'max:255'],
            'experience' => ['nullable', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:1000'],
            'body' => ['nullable', 'string', 'max:100000'],
            'responsibilities' => ['nullable', 'string'],
            'requirements' => ['nullable', 'string'],
            'is_open' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $opening->fill([
            'title' => $data['title'],
            'department' => $data['department'],
            'location' => $data['location'],
            'type' => $data['type'],
            'experience' => $data['experience'] ?? null,
            'summary' => $data['summary'] ?? null,
            'body' => RichText::clean($data['body'] ?? null),      // editor (18h)
            'responsibilities' => $this->lines($data['responsibilities'] ?? ''),
            'requirements' => $this->lines($data['requirements'] ?? ''),
            'is_open' => $request->boolean('is_open'),
            'sort_order' => $data['sort_order'] ?? 0,
        ]);

        $opening->slug = $this->uniqueSlug(($data['slug'] ?? '') ?: $data['title'], $opening);
        $opening->save();
    }

    /** Split a textarea (one bullet per line) into a trimmed, non-empty list. */
    private function lines(string $text): array
    {
        return collect(preg_split('/\r\n|\r|\n/', $text))
            ->map(fn ($l) => trim($l))->filter()->values()->all();
    }

    /** Slugify and de-duplicate (append -2, -3, …), ignoring the opening itself. */
    private function uniqueSlug(string $source, JobOpening $opening): string
    {
        $base = Str::slug($source) ?: 'opening';
        $slug = $base;
        $n = 2;
        while (JobOpening::where('slug', $slug)->whereKeyNot($opening->getKey())->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }
}
