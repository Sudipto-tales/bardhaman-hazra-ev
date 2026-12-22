<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\SettingChange;
use App\Support\DisplayTime;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

/** settings.html (Step 18e). One form, every section; saved values override config() (App\Support\Settings). */
class SettingsController extends Controller
{
    public function edit(Request $request): View
    {
        abort_unless($request->user()->can('View:Settings'), 403);

        return view('admin.settings', [
            'canEdit' => $request->user()->can('Update:Settings'),
            'consented' => Employee::where('is_active', true)->where('consent_version', config('tracker.privacy_version'))->count(),
            'activeEmployees' => Employee::where('is_active', true)->count(),
            'usage' => $this->usage(),
            'history' => SettingChange::with('user')->latest('created_at')->latest('id')->take(50)->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('Update:Settings'), 403);

        $data = $request->validate(Settings::rules(), [], $this->attributeNames());
        $changed = Settings::save($data, $request->user());

        return to_route('admin.settings')->with('toast', $changed ? 'Settings saved' : 'Nothing changed');
    }

    /** "Publish new version": phones show the notice again and ask for consent (Step 04). */
    public function publishPrivacy(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('Update:Settings'), 403);

        $version = DisplayTime::now()->toDateString();
        if (config('tracker.privacy_version') === $version) {
            return to_route('admin.settings', ['#privacy'])->with('toast', 'Already published today')->with('toast_icon', 'info');
        }
        Settings::set('tracker.privacy_version', $version, $request->user());

        return to_route('admin.settings')->with('toast', "Version {$version} published")->with('toast_icon', 'policy');
    }

    public function testMail(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('Update:Settings'), 403);

        try {
            Mail::raw('Test email from the Tracker admin (Settings → Email). If you can read this, sending works.',
                fn ($m) => $m->to($request->user()->email)->subject('Tracker test email'));
        } catch (Throwable $e) {
            report($e);

            return back()->with('toast', 'Sending failed: check MAIL_* in .env')->with('toast_icon', 'error');
        }

        return back()->with('toast', 'Test email sent to you')->with('toast_icon', 'mail');
    }

    private function attributeNames(): array
    {
        return collect(Settings::editable())->mapWithKeys(fn ($f, $key) => [$key => $f[0]])
            ->merge(['attendance.office.lat' => 'office latitude', 'attendance.office.lng' => 'office longitude',
                'attendance.office.radius_m' => 'check-in radius'])->all();
    }

    /** "Data kept" bar: bytes per kind, cached 1 h (walks folders). */
    private function usage(): array
    {
        return Cache::remember('settings.usage', 3600, function () {
            $dir = function (string $disk, string $path) {
                try {
                    return collect(Storage::disk($disk)->allFiles($path))->sum(fn ($f) => Storage::disk($disk)->size($f));
                } catch (Throwable) {
                    return 0;
                }
            };
            try {
                $locations = (int) DB::table('information_schema.tables')->where('table_schema', DB::getDatabaseName())
                    ->where('table_name', 'locations')->value(DB::raw('data_length + index_length'));
            } catch (Throwable) {
                $locations = 0;
            }

            return [
                'Locations' => $locations,
                'Selfies' => $dir('local', 'attendance'),
                'Visit photos' => $dir('public', 'visits'),
                'APKs' => $dir('public', 'app') + $dir('local', 'releases'),
            ];
        });
    }
}
