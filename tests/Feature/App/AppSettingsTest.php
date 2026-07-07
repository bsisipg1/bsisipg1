<?php

use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\getJson;

uses(RefreshDatabase::class);

test('admin can save contact email in app settings', function () {
    $admin = User::factory()->admin()->create();

    actingAs($admin)
        ->put('/admin/settings/app', [
            'app_download_url' => 'https://example.com/app.apk',
            'contact_email' => 'tourism@baao.gov.ph',
        ])
        ->assertRedirect(route('admin.settings'));

    expect(AppSetting::contactEmail())->toBe('tourism@baao.gov.ph');
});

test('admin app settings validates contact email format', function () {
    $admin = User::factory()->admin()->create();

    actingAs($admin)
        ->put('/admin/settings/app', [
            'contact_email' => 'not-an-email',
        ])
        ->assertSessionHasErrors('contact_email');
});

test('app settings api returns contact email for contact us screen', function () {
    AppSetting::set(AppSetting::CONTACT_EMAIL, 'tourism@baao.gov.ph');

    getJson('/api/app/settings')
        ->assertOk()
        ->assertJsonPath('data.contact_email', 'tourism@baao.gov.ph');
});

test('app settings api returns null contact email when not configured', function () {
    getJson('/api/app/settings')
        ->assertOk()
        ->assertJsonPath('data.contact_email', null);
});

test('app settings api is publicly accessible', function () {
    getJson('/api/app/settings')->assertOk();
});
