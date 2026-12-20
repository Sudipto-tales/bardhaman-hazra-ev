<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** profile.html. Details/password/2FA forms post to Fortify's routes; sessions are handled here. */
class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $confirmedAt = (int) $request->session()->get('auth.password_confirmed_at', 0);

        return view('admin.profile', [
            'user' => $user,
            'sessions' => $this->sessions($request),
            'access' => $this->access($user),
            'codesVisible' => session('status') === 'recovery-codes-generated' || session('show_codes'),
            'passwordConfirmed' => time() - $confirmedAt < config('auth.password_timeout', 10800),
            'recoveryCodes' => $user->two_factor_recovery_codes ? $user->recoveryCodes() : [],
        ]);
    }

    /** "Show" recovery codes: behind password.confirm, then back to the 2FA section with the codes open. */
    public function recoveryCodes(): RedirectResponse
    {
        return redirect()->to(route('admin.profile').'#twofa')->with('show_codes', true);
    }

    public function destroySession(Request $request, string $session): RedirectResponse
    {
        abort_if($session === $request->session()->getId(), 422);

        DB::table(config('session.table', 'sessions'))
            ->where('user_id', $request->user()->id)->where('id', $session)->delete();

        return redirect()->to(route('admin.profile').'#sessions')->with('toast', __('Device signed out'));
    }

    public function destroyOtherSessions(Request $request): RedirectResponse
    {
        $request->user()->signOutOtherSessions();

        return redirect()->to(route('admin.profile').'#sessions')->with('toast', __('Other devices signed out'));
    }

    /** Signed-in devices from the database session table (only with SESSION_DRIVER=database). */
    private function sessions(Request $request): array
    {
        if (config('session.driver') !== 'database') {
            return [];
        }

        return DB::table(config('session.table', 'sessions'))
            ->where('user_id', $request->user()->id)->orderByDesc('last_activity')->get()
            ->map(function ($row) use ($request) {
                $agent = (string) $row->user_agent;
                $browser = match (true) {
                    str_contains($agent, 'Edg/') => 'Edge',
                    str_contains($agent, 'Chrome/') => 'Chrome',
                    str_contains($agent, 'Firefox/') => 'Firefox',
                    str_contains($agent, 'Safari/') => 'Safari',
                    default => 'Browser',
                };
                $os = match (true) {
                    str_contains($agent, 'Android') => 'Android',
                    str_contains($agent, 'iPhone') || str_contains($agent, 'iPad') => 'iOS',
                    str_contains($agent, 'Windows') => 'Windows',
                    str_contains($agent, 'Mac OS') => 'macOS',
                    str_contains($agent, 'Linux') => 'Linux',
                    default => 'unknown device',
                };
                $current = $row->id === $request->session()->getId();

                return [
                    'id' => $row->id,
                    'icon' => in_array($os, ['Android', 'iOS']) ? 'smartphone' : ($os === 'macOS' ? 'laptop_mac' : 'computer'),
                    'name' => "$browser on $os",
                    'where' => $row->ip_address ?: '—',
                    'when' => $current ? __('This device') : Carbon::createFromTimestamp($row->last_activity)->diffForHumans(),
                    'current' => $current,
                ];
            })->all();
    }

    /** "My access": module => letters (V C E D X) from the user's permissions. */
    private function access($user): array
    {
        $all = $user->hasRole('super_admin');
        $letters = ['ViewAny' => 'V', 'Create' => 'C', 'Update' => 'E', 'Delete' => 'D', 'Export' => 'X'];

        return collect(config('admin.modules'))->map(function (array $module) use ($user, $all, $letters) {
            [$label, $subject] = $module;
            $granted = $all ? array_values($letters) : ($subject === null ? ['V'] : collect($letters)
                ->filter(fn ($letter, $action) => $user->checkPermissionTo("$action:$subject"))->values()->all());

            return ['label' => $label, 'letters' => $granted];
        })->values()->all();
    }
}
