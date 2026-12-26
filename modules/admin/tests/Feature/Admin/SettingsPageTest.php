<?php

namespace Modules\Admin\Tests\Feature\Admin;

use Digbly\Core\Contracts\Setting as SettingContract;
use Digbly\Core\Models\MediaItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Admin\Tests\TestCase;
use Modules\Auth\Enums\SocialProvider;
use Modules\Auth\Models\User;

class SettingsPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->artisan('permission:generate');
    }

    public function test_super_admin_can_view_settings_page(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);

        $response = $this->actingAs($admin, 'web')->get('/admin/settings');

        $response->assertOk()
            ->assertViewIs('admin::settings.index')
            ->assertViewHas('title')
            ->assertViewHas('settings', fn ($settings): bool => is_array($settings)
                && array_key_exists('social_login_linkedin-openid_enabled', $settings)
                && array_key_exists('social_login_linkedin-openid_client_id', $settings)
                && array_key_exists('social_login_linkedin-openid_client_secret', $settings))
            ->assertViewHas('locales', fn ($locales): bool => in_array('en', $locales, true))
            ->assertViewHas('languages')
            ->assertViewHas('media')
            ->assertViewHas('socialProviders', fn ($providers): bool => count($providers) === count(SocialProvider::cases()))
            ->assertSee('action="'.route('admin.settings.update').'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('name="title[en]"', false)
            ->assertSee('name="description[en]"', false)
            ->assertSee('name="sitename"', false)
            ->assertSee('name="logo"', false)
            ->assertSee('name="favicon"', false)
            ->assertSee('name="banner"', false)
            ->assertSee('name="language"', false)
            ->assertSee('name="multiple_language"', false)
            ->assertSee('name="user_registration" value="0"', false)
            ->assertSee('name="user_verification" value="0"', false)
            ->assertSee('name="social_login_google_enabled" value="0"', false)
            ->assertSee('name="social_login_google_client_id"', false)
            ->assertSee('name="social_login_google_client_secret"', false)
            ->assertSee('name="social_login_linkedin-openid_enabled" value="0"', false)
            ->assertSee('name="social_login_linkedin-openid_client_id"', false)
            ->assertSee('name="social_login_linkedin-openid_client_secret"', false);
    }

    public function test_super_admin_can_update_language_settings(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);

        $this->actingAs($admin, 'web')
            ->put('/admin/settings', [
                'multiple_language' => 'prefix',
                'language' => 'vi',
            ])
            ->assertRedirect();

        $settings = app(SettingContract::class);
        $this->assertSame('prefix', $settings->get('multiple_language'));
        $this->assertSame('vi', $settings->get('language'));

        $this->actingAs($admin, 'web')
            ->get('/admin/settings')
            ->assertOk()
            ->assertViewIs('admin::settings.index')
            ->assertViewHas('settings', fn (array $payload): bool => $payload['multiple_language'] === 'prefix'
                && $payload['language'] === 'vi')
            ->assertSee('<option value="prefix" selected>', false)
            ->assertSee('<option value="vi" selected>', false);
    }

    public function test_super_admin_can_update_settings(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);

        $this->actingAs($admin, 'web')
            ->put('/admin/settings', [
                'sitename' => 'My Site',
                'user_registration' => true,
            ])
            ->assertRedirect();

        $settings = app(SettingContract::class);
        $this->assertSame('My Site', $settings->get('sitename'));
        $this->assertTrue($settings->boolean('user_registration'));

        $this->actingAs($admin, 'web')
            ->get('/admin/settings')
            ->assertOk()
            ->assertViewHas('settings', fn (array $payload): bool => $payload['sitename'] === 'My Site'
                && $payload['user_registration'] === true)
            ->assertSee('value="My Site"', false)
            ->assertSee('name="user_registration"', false);
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')
            ->get('/admin/settings')
            ->assertForbidden();
    }

    public function test_settings_page_resolves_branding_media(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);

        $media = MediaItem::factory()->create();
        app(SettingContract::class)->set('logo', $media->id);

        $this->actingAs($admin, 'web')
            ->get('/admin/settings')
            ->assertOk()
            ->assertViewIs('admin::settings.index')
            ->assertViewHas('media', fn (array $previews): bool => ($previews['logo']['id'] ?? null) === $media->id)
            ->assertSee('name="logo" value="'.$media->id.'"', false);
    }

    public function test_super_admin_can_update_branding(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        $media = MediaItem::factory()->create();

        $this->actingAs($admin, 'web')
            ->put('/admin/settings', ['logo' => $media->id])
            ->assertRedirect();

        $this->assertSame($media->id, app(SettingContract::class)->get('logo'));
    }

    public function test_failed_settings_save_previews_the_submitted_branding_choice(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        $current = MediaItem::factory()->create();
        $chosen = MediaItem::factory()->create();
        app(SettingContract::class)->set('logo', $current->id);

        $this->actingAs($admin, 'web')
            ->from('/admin/settings')
            ->followingRedirects()
            ->put('/admin/settings', [
                'logo' => $chosen->id,
                'multiple_language' => 'not-a-valid-mode',
            ])
            ->assertOk()
            ->assertViewIs('admin::settings.index')
            ->assertViewHas('media.logo.id', $chosen->id)
            ->assertSee('value="'.$chosen->id.'"', false);

        $this->assertSame($current->id, app(SettingContract::class)->get('logo'));
    }

    public function test_settings_form_payload_updates_translations_and_boolean_toggles(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);

        app(SettingContract::class)->sets([
            'user_registration' => true,
            'user_verification' => true,
            'social_login_google_enabled' => true,
        ]);

        $this->actingAs($admin, 'web')
            ->put('/admin/settings', [
                'title' => ['en' => 'English title', 'vi' => 'Tiêu đề'],
                'description' => ['en' => 'English description', 'vi' => 'Mô tả'],
                'user_registration' => '0',
                'user_verification' => '0',
                'social_login_google_enabled' => '0',
            ])
            ->assertRedirect();

        $settings = app(SettingContract::class);
        $this->assertSame('English title', $settings->get('title'));
        $this->assertFalse($settings->boolean('user_registration'));
        $this->assertFalse($settings->boolean('user_verification'));
        $this->assertFalse($settings->boolean('social_login_google_enabled'));

        $this->actingAs($admin, 'web')
            ->get('/admin/settings')
            ->assertOk()
            ->assertViewIs('admin::settings.index')
            ->assertViewHas('settings', fn (array $payload): bool => ($payload['title']['en'] ?? null) === 'English title'
                && ($payload['title']['vi'] ?? null) === 'Tiêu đề'
                && ($payload['description']['en'] ?? null) === 'English description'
                && ($payload['description']['vi'] ?? null) === 'Mô tả'
                && $payload['user_registration'] === false
                && $payload['user_verification'] === false
                && $payload['social_login_google_enabled'] === false);
    }

    public function test_super_admin_can_update_social_login_settings(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);

        $this->actingAs($admin, 'web')
            ->put('/admin/settings', [
                'social_login_google_enabled' => true,
                'social_login_google_client_id' => 'google-client-id',
                'social_login_google_client_secret' => 'google-client-secret',
            ])
            ->assertRedirect();

        $settings = app(SettingContract::class);
        $this->assertTrue($settings->boolean('social_login_google_enabled'));
        $this->assertSame('google-client-id', $settings->get('social_login_google_client_id'));

        $provider = SocialProvider::Google;
        $provider->configure();

        $this->assertSame('google-client-id', config('services.google.client_id'));
        $this->assertSame('google-client-secret', config('services.google.client_secret'));
        $this->assertTrue($provider->isConfigured());
    }

    public function test_social_provider_is_not_configured_when_disabled(): void
    {
        app(SettingContract::class)->sets([
            'social_login_google_enabled' => false,
            'social_login_google_client_id' => 'google-client-id',
            'social_login_google_client_secret' => 'google-client-secret',
        ]);

        $this->assertFalse(SocialProvider::Google->isConfigured());
    }

    public function test_super_admin_can_update_hyphenated_social_provider(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);

        $this->actingAs($admin, 'web')
            ->put('/admin/settings', [
                'social_login_linkedin-openid_enabled' => true,
                'social_login_linkedin-openid_client_id' => 'linkedin-client-id',
                'social_login_linkedin-openid_client_secret' => 'linkedin-client-secret',
            ])
            ->assertRedirect();

        $settings = app(SettingContract::class);
        $this->assertSame('linkedin-client-id', $settings->get('social_login_linkedin-openid_client_id'));

        $provider = SocialProvider::LinkedInOpenId;
        $provider->configure();

        $this->assertSame('linkedin-client-id', config('services.linkedin-openid.client_id'));
        $this->assertTrue($provider->isConfigured());
    }
}
