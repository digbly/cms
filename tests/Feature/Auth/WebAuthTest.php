<?php

namespace Tests\Feature\Auth;

use Digbly\Core\Auth\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class WebAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_register_page_renders(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertViewIs('auth::auth.register')
            ->assertViewHas('title', __('admin_auth.register.title'))
            ->assertSee('Create an account')
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee(route('register'), false)
            ->assertSee(route('login'), false);
    }

    public function test_login_page_renders(): void
    {
        $response = $this->get('/login');

        $response->assertOk()
            ->assertViewIs('auth::auth.login')
            ->assertViewHas('title', 'Sign in')
            ->assertViewHas('redirect', null)
            ->assertSee('Sign in')
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="remember"', false)
            ->assertSee('name="redirect"', false)
            ->assertSee(route('password.request'), false)
            ->assertSee(route('register'), false);

        $this->assertMatchesRegularExpression(
            '/id="check-remember-1"[^>]*\schecked(?:\s|>)/',
            $response->getContent()
        );
    }

    public function test_login_page_renders_configured_social_providers_with_safe_redirect(): void
    {
        config([
            'services.google.client_id' => 'fake-google-id',
            'services.google.client_secret' => 'fake-google-secret',
        ]);

        $this->get('/login?redirect=/admin/posts')
            ->assertOk()
            ->assertSee('Or continue with')
            ->assertSee('Google')
            ->assertSee(route('social.redirect', ['driver' => 'google', 'redirect' => '/admin/posts']), false)
            ->assertSee('name="redirect" value="/admin/posts"', false);
    }

    public function test_failed_login_shows_inline_error_with_old_email_and_unchecked_remember(): void
    {
        User::factory()->create(['email' => 'old-input@example.com']);

        $this->from('/login')->post('/login', [
            'email' => 'old-input@example.com',
            'password' => 'wrong-password',
            'remember' => '0',
        ])->assertSessionHasErrors('email');

        $response = $this->get('/login');

        $response->assertOk()
            ->assertSee('value="old-input@example.com"', false)
            ->assertSee('These credentials do not match our records.');

        $this->assertDoesNotMatchRegularExpression(
            '/id="check-remember-1"[^>]*\schecked(?:\s|>)/',
            $response->getContent()
        );
    }

    public function test_failed_login_preserves_checked_remember_state(): void
    {
        User::factory()->create(['email' => 'remember-me@example.com']);

        $this->from('/login')->post('/login', [
            'email' => 'remember-me@example.com',
            'password' => 'wrong-password',
            'remember' => '1',
        ])->assertSessionHasErrors('email');

        $response = $this->get('/login');

        $response->assertOk()
            ->assertSee('value="remember-me@example.com"', false);

        $this->assertMatchesRegularExpression(
            '/id="check-remember-1"[^>]*\schecked(?:\s|>)/',
            $response->getContent()
        );
    }

    public function test_register_validation_errors_are_inline_with_old_input(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->from('/register')->post('/register', [
            'name' => 'Old Input Name',
            'email' => 'taken@example.com',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors('email');

        $this->get('/register')
            ->assertOk()
            ->assertSee('value="Old Input Name"', false)
            ->assertSee('value="taken@example.com"', false)
            ->assertSee('The email has already been taken.')
            ->assertSee('The password field must be at least 8 characters.');
    }

    public function test_forgot_password_page_renders(): void
    {
        $this->get('/forgot-password')
            ->assertOk()
            ->assertViewIs('auth::auth.forgot-password')
            ->assertViewHas('title', __('admin_auth.forgotPassword.title'))
            ->assertSee('name="email"', false)
            ->assertSee(route('password.email'), false)
            ->assertSee(route('login'), false)
            ->assertSee(__('admin_auth.forgotPassword.submit'));
    }

    public function test_forgot_password_success_state_renders(): void
    {
        $this->withSession(['success' => 'We have emailed your password reset link.'])
            ->get('/forgot-password')
            ->assertOk()
            ->assertViewIs('auth::auth.forgot-password')
            ->assertSee('Check your email')
            ->assertSee('We have emailed your password reset link.')
            ->assertSee('Send Another Link')
            ->assertSee(route('login'), false)
            ->assertDontSee('name="email"', false);
    }

    public function test_reset_password_page_renders_with_token_and_prefilled_email(): void
    {
        $this->get('/reset-password/reset-token?email=user%40example.com')
            ->assertOk()
            ->assertViewIs('auth::auth.reset-password')
            ->assertViewHas('title', __('admin_auth.resetPassword.title'))
            ->assertViewHas('token', 'reset-token')
            ->assertViewHas('email', 'user@example.com')
            ->assertSee('name="token" value="reset-token"', false)
            ->assertSee('value="user@example.com"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee(route('password.update'), false)
            ->assertSee(route('login'), false);
    }

    public function test_verification_notice_page_renders_for_unverified_user(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'unverified@example.com']);

        $this->actingAs($user, 'web')
            ->get('/email/verify')
            ->assertOk()
            ->assertViewIs('auth::auth.verify-email')
            ->assertViewHas('title', __('admin_auth.verifyEmail.title'))
            ->assertViewHas('email', 'unverified@example.com')
            ->assertSee('unverified@example.com')
            ->assertSee('Resend Verification Email')
            ->assertSee(route('verification.send'), false)
            ->assertSee(admin_url(), false);
    }

    public function test_verification_notice_redirects_verified_user_to_admin(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')
            ->get('/email/verify')
            ->assertRedirect(admin_url());
    }

    public function test_user_can_register_and_is_logged_in(): void
    {
        $response = $this->post('/register', [
            'name' => 'New User',
            'email' => 'new-user@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertRedirect(route('verification.notice'));
        $this->assertAuthenticated('web');
        $this->assertDatabaseHas('users', ['email' => 'new-user@example.com']);
    }

    public function test_registration_sends_the_verification_email(): void
    {
        Notification::fake();

        $this->post('/register', [
            'name' => 'New User',
            'email' => 'verify-me@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $user = User::query()->where('email', 'verify-me@example.com')->firstOrFail();

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_login_page_redirects_authenticated_user_to_admin(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')
            ->get('/login')
            ->assertRedirect(admin_url());
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        User::factory()->create(['email' => 'limited@example.com']);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', [
                'email' => 'limited@example.com',
                'password' => 'wrong-password',
            ])->assertRedirect();
        }

        $this->post('/login', [
            'email' => 'limited@example.com',
            'password' => 'wrong-password',
        ])->assertTooManyRequests();
    }

    public function test_login_with_non_scalar_email_is_rejected_not_crashed(): void
    {
        $this->post('/login', ['email' => ['x'], 'password' => 'secret'])
            ->assertSessionHasErrors('email');
    }

    public function test_login_rejects_backslash_open_redirect_target(): void
    {
        User::factory()->create(['email' => 'redirect@example.com']);

        $this->post('/login', [
            'email' => 'redirect@example.com',
            'password' => 'password',
            'redirect' => '/\\evil.example.com',
        ])->assertRedirect(admin_url());
    }

    public function test_register_validation_fails_for_duplicate_email(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->post('/register', [
            'name' => 'New User',
            'email' => 'taken@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertSessionHasErrors('email');

        $this->assertGuest('web');
    }

    public function test_forgot_password_sends_reset_link(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email])->assertRedirect();

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_reset_password_updates_password(): void
    {
        $user = User::factory()->create(['password' => 'OldPassword123!']);
        $token = Password::createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check('NewPassword123!', $user->fresh()->password));
    }

    public function test_verification_notice_requires_authentication(): void
    {
        $this->get('/email/verify')->assertRedirect('/login');
    }

    public function test_unverified_user_can_resend_verification_email(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user, 'web')
            ->post('/email/verification-notification')
            ->assertRedirect();

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_user_can_verify_email_from_signed_link(): void
    {
        $user = User::factory()->unverified()->create();

        $url = URL::temporarySignedRoute('verification.verify.web', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => sha1($user->getEmailForVerification()),
        ]);

        $this->get($url)->assertRedirect('/login');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_verify_link_with_invalid_hash_is_rejected(): void
    {
        $user = User::factory()->unverified()->create();

        $url = URL::temporarySignedRoute('verification.verify.web', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => 'invalid-hash',
        ]);

        $this->get($url)->assertForbidden();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_profile_page_renders_for_authenticated_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')
            ->get('/profile')
            ->assertOk()
            ->assertViewIs('auth::profile.index')
            ->assertViewHas('title', __('admin_auth.profile.title'))
            ->assertViewHas('profile.email', $user->email)
            ->assertViewHas('profile.name', $user->name)
            ->assertViewHas('profile.email_verified', true)
            ->assertSee($user->email)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="avatar"', false)
            ->assertSee('name="name"', false)
            ->assertSee('badge-check', false)
            ->assertSee(route('profile.update'), false)
            ->assertSee(route('profile.password'), false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('name="current_password"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false);
    }

    public function test_profile_page_shows_inline_error_for_wrong_current_password(): void
    {
        $user = User::factory()->create(['password' => 'OldPassword123!']);

        $this->actingAs($user, 'web')
            ->from('/profile')
            ->put('/profile/password', [
                'current_password' => 'WrongPassword!',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user, 'web')
            ->get('/profile')
            ->assertOk()
            ->assertSee(__('admin_auth.profile.errors.currentRequired'));
    }

    public function test_user_can_update_profile_name(): void
    {
        $user = User::factory()->create(['name' => 'Old Name']);

        $this->actingAs($user, 'web')
            ->post('/profile', ['name' => 'New Name'])
            ->assertRedirect();

        $this->assertSame('New Name', $user->fresh()->name);
    }

    public function test_user_can_change_password(): void
    {
        $user = User::factory()->create(['password' => 'OldPassword123!']);

        $this->actingAs($user, 'web')
            ->put('/profile/password', [
                'current_password' => 'OldPassword123!',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
            ->assertRedirect();

        $this->assertTrue(Hash::check('NewPassword123!', $user->fresh()->password));
    }

    public function test_change_password_rejects_wrong_current_password(): void
    {
        $user = User::factory()->create(['password' => 'OldPassword123!']);

        $this->actingAs($user, 'web')
            ->put('/profile/password', [
                'current_password' => 'WrongPassword!',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('OldPassword123!', $user->fresh()->password));
    }

    public function test_changing_password_keeps_the_current_session_authenticated(): void
    {
        $user = User::factory()->create(['password' => 'OldPassword123!']);

        $this->actingAs($user, 'web')
            ->put('/profile/password', [
                'current_password' => 'OldPassword123!',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
            ->assertRedirect();

        $this->get('/profile')->assertOk();
    }

    public function test_changing_password_invalidates_other_device_sessions(): void
    {
        $user = User::factory()->create(['password' => 'OldPassword123!']);
        $oldHash = $user->password;

        $this->actingAs($user, 'web')
            ->put('/profile/password', [
                'current_password' => 'OldPassword123!',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
            ->assertRedirect();

        $this->flushSession();

        $this->withSession(['password_hash_web' => $oldHash])
            ->actingAs($user->fresh(), 'web')
            ->get('/profile')
            ->assertRedirect('/login');
    }

    public function test_social_routes_redirect_authenticated_users(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')
            ->get('/auth/social/google/redirect')
            ->assertRedirect(admin_url());
    }
}
