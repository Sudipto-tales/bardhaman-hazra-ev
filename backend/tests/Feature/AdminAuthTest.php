<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use PragmaRX\Google2FA\Google2FA;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Step 18a: Blade admin sign-in (Fortify), first-login setup, password reset, profile, shell. */
class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    private string $admin;

    private string $secret;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = 'http://'.config('app.admin_domain');
        $this->secret = app(Google2FA::class)->generateSecretKey();
    }

    /** Staff with own password + 2FA set up, unless overridden. */
    private function staff(string $role = 'manager', array $attrs = [], bool $twoFactor = true): User
    {
        $user = User::create($attrs + [
            'name' => 'Meera Iyer', 'email' => 'meera@test.local', 'password' => 'Password-123', 'must_change_password' => false,
        ]);
        $user->assignRole(Role::findOrCreate($role, 'web'));

        if ($twoFactor) {
            $user->forceFill([
                'two_factor_secret' => encrypt($this->secret),
                'two_factor_recovery_codes' => encrypt(json_encode(['AAAAA-BBBBB', 'CCCCC-DDDDD'])),
                'two_factor_confirmed_at' => now(),
            ])->save();
        }

        return $user;
    }

    private function otp(?string $secret = null): string
    {
        return app(Google2FA::class)->getCurrentOtp($secret ?? $this->secret);
    }

    public function test_admin_assets_exist_and_login_page_renders(): void
    {
        $this->assertFileExists(public_path('admin-assets/admin.css'));
        $this->assertFileExists(public_path('admin-assets/admin.js'));

        $this->get("$this->admin/login")->assertOk()
            ->assertSee('Welcome back')->assertSee('admin-assets/admin.css', false)->assertSee('Forgot password?');
        $this->get("$this->admin/")->assertRedirect("$this->admin/login");
    }

    public function test_login_with_2fa_code(): void
    {
        $user = $this->staff();

        $this->post("$this->admin/login", ['email' => $user->email, 'password' => 'Password-123'])
            ->assertRedirect("$this->admin/two-factor-challenge");
        $this->assertGuest();
        $this->get("$this->admin/two-factor-challenge")->assertOk()->assertSee('Two-step check');

        $this->post("$this->admin/two-factor-challenge", ['code' => '000000'])->assertRedirect();
        $this->assertGuest();

        $this->post("$this->admin/two-factor-challenge", ['code' => $this->otp()])->assertRedirect("$this->admin");
        $this->assertAuthenticatedAs($user);
        $this->get("$this->admin/")->assertOk()->assertSee('Meera Iyer')->assertSee('Dashboard');
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_login_with_recovery_code_uses_it_up(): void
    {
        $user = $this->staff();

        $this->post("$this->admin/login", ['email' => $user->email, 'password' => 'Password-123']);
        $this->get("$this->admin/two-factor-challenge?recovery=1")->assertOk()->assertSee('Recovery code');
        $this->post("$this->admin/two-factor-challenge", ['recovery_code' => 'AAAAA-BBBBB'])->assertRedirect("$this->admin");

        $this->assertAuthenticatedAs($user);
        $this->assertNotContains('AAAAA-BBBBB', $user->fresh()->recoveryCodes());
    }

    public function test_wrong_password_and_inactive_staff_are_refused(): void
    {
        $user = $this->staff(attrs: ['is_active' => false]);

        $this->post("$this->admin/login", ['email' => $user->email, 'password' => 'wrong-Password-1'])
            ->assertSessionHasErrors('email');
        $this->post("$this->admin/login", ['email' => $user->email, 'password' => 'Password-123'])
            ->assertSessionHasErrors(['email' => 'This account is deactivated. Ask a Super Admin.']);
        $this->assertGuest();
    }

    public function test_staff_deactivated_while_signed_in_is_signed_out(): void
    {
        $user = $this->staff();
        $this->actingAs($user)->get("$this->admin/")->assertOk();

        User::whereKey($user->id)->update(['is_active' => false]);   // by a Super Admin (no self-deactivation guard)
        $user->refresh();
        $this->get("$this->admin/")->assertRedirect("$this->admin/login");
        $this->assertGuest();
    }

    public function test_first_login_sets_own_password_then_2fa(): void
    {
        $user = $this->staff(attrs: ['must_change_password' => true, 'password' => 'Temporary-123'], twoFactor: false);

        $this->post("$this->admin/login", ['email' => $user->email, 'password' => 'Temporary-123'])->assertRedirect("$this->admin");
        $this->assertAuthenticatedAs($user);

        // 1. own password first (2FA setup and every page wait)
        $this->get("$this->admin/")->assertRedirect(route('admin.password.new'));
        $this->get("$this->admin/two-factor/setup")->assertRedirect(route('admin.password.new'));
        $this->get(route('admin.password.new'))->assertOk()->assertSee('Set a new password');

        $this->put(route('admin.password.new.save'), ['password' => 'short1A', 'password_confirmation' => 'short1A'])
            ->assertSessionHasErrors('password');
        $this->put(route('admin.password.new.save'), ['password' => 'Temporary-123', 'password_confirmation' => 'Temporary-123'])
            ->assertSessionHasErrors('password');
        $this->put(route('admin.password.new.save'), ['password' => 'My-Own-Pass-99', 'password_confirmation' => 'My-Own-Pass-99'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertFalse($user->fresh()->must_change_password);

        // 2. then 2FA: start → scan + confirm → recovery codes → dashboard
        $this->get("$this->admin/")->assertRedirect(route('admin.two-factor.setup'));
        $this->get(route('admin.two-factor.setup'))->assertOk()->assertSee('Set up two-step sign-in');

        $this->post(route('two-factor.enable'))->assertRedirect();     // sign-in counted as password confirmation
        $this->get(route('admin.two-factor.setup'))->assertOk()->assertSee('Scan with your phone')->assertSee('<svg', false);

        $this->post(route('two-factor.confirm'), ['code' => '000000'])
            ->assertSessionHasErrorsIn('confirmTwoFactorAuthentication', 'code');
        $secret = decrypt($user->fresh()->two_factor_secret);
        $this->from(route('admin.two-factor.setup'))->post(route('two-factor.confirm'), ['code' => $this->otp($secret)])
            ->assertRedirect(route('admin.two-factor.setup'));
        $this->get(route('admin.two-factor.setup'))->assertOk()->assertSee('Save your recovery codes')
            ->assertSee($user->fresh()->recoveryCodes()[0]);

        $this->get("$this->admin/")->assertOk();
        $this->get(route('admin.two-factor.setup'))->assertRedirect(route('admin.dashboard'));
    }

    public function test_password_reset_link_and_reset(): void
    {
        Notification::fake();
        $user = $this->staff();

        $this->get("$this->admin/forgot-password")->assertOk()->assertSee('Forgot your password?');
        $this->post("$this->admin/forgot-password", ['email' => $user->email])->assertSessionHas('status', __('passwords.sent'));
        Notification::assertSentTo($user, ResetPassword::class);

        // unknown email: same answer, nothing sent
        $this->post("$this->admin/forgot-password", ['email' => 'nobody@test.local'])
            ->assertSessionHas('status', __('passwords.sent'))->assertSessionHasNoErrors();
        $this->get("$this->admin/forgot-password")->assertSee('Check your email');
        Notification::assertSentTimes(ResetPassword::class, 1);

        $token = Password::broker()->createToken($user);
        $this->get("$this->admin/reset-password/$token?email={$user->email}")->assertOk()->assertSee($user->email);

        $this->post("$this->admin/reset-password", [
            'token' => 'wrong', 'email' => $user->email, 'password' => 'Brand-New-Pass-1', 'password_confirmation' => 'Brand-New-Pass-1',
        ])->assertSessionHasErrors(['email' => __('passwords.token')]);

        $this->post("$this->admin/reset-password", [
            'token' => $token, 'email' => $user->email, 'password' => 'Brand-New-Pass-1', 'password_confirmation' => 'Brand-New-Pass-1',
        ])->assertRedirect("$this->admin/login");
        $this->get("$this->admin/login")->assertSee('Password changed');

        $this->post("$this->admin/login", ['email' => $user->email, 'password' => 'Brand-New-Pass-1'])
            ->assertRedirect("$this->admin/two-factor-challenge");
    }

    public function test_expired_reset_link_shows_expired_card(): void
    {
        $user = $this->staff();

        $this->from("$this->admin/reset-password/bad?email={$user->email}")->post("$this->admin/reset-password", [
            'token' => 'bad', 'email' => $user->email, 'password' => 'Brand-New-Pass-1', 'password_confirmation' => 'Brand-New-Pass-1',
        ]);
        $this->get("$this->admin/reset-password/bad?email={$user->email}")->assertSee('This link has expired');
    }

    public function test_profile_details_and_password(): void
    {
        $user = $this->staff();
        $this->actingAs($user);

        $this->get(route('admin.profile'))->assertOk()
            ->assertSee('Two-step sign-in')->assertSee('My access')->assertSee('Manager');

        $this->put(route('user-profile-information.update'), ['name' => 'Meera I', 'email' => 'meera2@test.local', 'phone' => '98200 55441'])
            ->assertSessionHasNoErrors();
        $this->assertSame(['Meera I', 'meera2@test.local', '98200 55441'], [$user->fresh()->name, $user->fresh()->email, $user->fresh()->phone]);

        $this->put(route('user-password.update'), ['current_password' => 'nope', 'password' => 'New-Password-77', 'password_confirmation' => 'New-Password-77'])
            ->assertSessionHasErrorsIn('updatePassword', 'current_password');
        $this->put(route('user-password.update'), ['current_password' => 'Password-123', 'password' => 'weakpassword', 'password_confirmation' => 'weakpassword'])
            ->assertSessionHasErrorsIn('updatePassword', 'password');
        $this->put(route('user-password.update'), ['current_password' => 'Password-123', 'password' => 'New-Password-77', 'password_confirmation' => 'New-Password-77'])
            ->assertSessionHasNoErrors();
    }

    public function test_sign_out_other_devices(): void
    {
        $user = $this->staff();
        $other = $this->staff(attrs: ['email' => 'other@test.local']);
        $row = fn ($id, $uid) => ['id' => $id, 'user_id' => $uid, 'payload' => '', 'last_activity' => time()];
        DB::table('sessions')->insert([$row('mine', $user->id), $row('old-phone', $user->id), $row('theirs', $other->id)]);
        $token = $user->remember_token;

        $user->signOutOtherSessions('mine');

        $this->assertSame(['mine', 'theirs'], DB::table('sessions')->orderBy('id')->pluck('id')->all());
        $this->assertNotSame($token, $user->fresh()->remember_token);
    }

    public function test_recovery_codes_need_a_recent_password(): void
    {
        $user = $this->staff();
        $this->actingAs($user);

        $this->get(route('admin.profile.recovery-codes'))->assertRedirect(route('password.confirm'));
        $this->get(route('password.confirm'))->assertOk()->assertSee("Confirm it's you");
        $this->post(route('password.confirm'), ['password' => 'Password-123'])->assertRedirect(route('admin.profile.recovery-codes'));
        $this->get(route('admin.profile.recovery-codes'))->assertRedirect(route('admin.profile').'#twofa');
        $this->get(route('admin.profile'))->assertSee('AAAAA-BBBBB')->assertSee('New codes');
    }

    public function test_shell_menu_dashboard_cards_and_403_follow_the_role(): void
    {
        Route::domain(config('app.admin_domain'))->middleware(['web', 'auth'])->get('/_forbidden', fn () => abort(403));

        $this->actingAs($this->staff('super_admin'))->get("$this->admin/")->assertOk()
            ->assertSee('Snapshot')->assertSee('Field employees')->assertDontSee('Demo: view the panel as');

        $editor = $this->staff('website_editor', ['email' => 'tanvi@test.local', 'name' => 'Tanvi Kapoor']);
        $this->actingAs($editor)->get("$this->admin/")->assertOk()->assertDontSee('Snapshot')->assertSee('Good');
        $this->get("$this->admin/_forbidden")->assertForbidden()->assertSee("Website Editor can't open this page", false);
    }
}
