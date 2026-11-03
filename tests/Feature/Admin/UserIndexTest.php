<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

test('admin administrators page shows only admin accounts', function () {
    $admin = User::factory()->admin()->create([
        'name' => 'Admin User',
        'email' => 'admin@baaotourism.test',
    ]);

    User::factory()->appUser()->create([
        'name' => 'Mobile User',
        'email' => 'mobile@baaotourism.test',
    ]);

    actingAs($admin)
        ->get('/admin/admins')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/users/Admins')
            ->has('users', 1)
            ->where('users.0.email', 'admin@baaotourism.test')
            ->where('users.0.role_label', 'Administrator'));
});

test('admin app users page shows only app user accounts', function () {
    $admin = User::factory()->admin()->create([
        'name' => 'Admin User',
        'email' => 'admin@baaotourism.test',
    ]);

    $appUser = User::factory()->appUser()->create([
        'name' => 'Mobile User',
        'email' => 'mobile@baaotourism.test',
        'google_id' => 'google-123',
        'email_verified_at' => now(),
    ]);

    actingAs($admin)
        ->get('/admin/app-users')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/users/AppUsers')
            ->has('users', 1)
            ->where('users.0.email', $appUser->email)
            ->where('users.0.role_label', 'App User')
            ->where('users.0.uses_google', true));
});

test('guest cannot access admin user pages', function () {
    $this->get('/admin/admins')->assertRedirect('/admin/login');
    $this->get('/admin/app-users')->assertRedirect('/admin/login');
});

test('legacy users route redirects to app users', function () {
    $admin = User::factory()->admin()->create();

    actingAs($admin)
        ->get('/admin/users')
        ->assertRedirect('/admin/app-users');
});

test('admin can delete an app user', function () {
    $admin = User::factory()->admin()->create();
    $appUser = User::factory()->appUser()->create([
        'name' => 'Mobile User',
        'email' => 'mobile@baaotourism.test',
    ]);

    actingAs($admin)
        ->delete("/admin/app-users/{$appUser->id}")
        ->assertRedirect(route('admin.app-users'))
        ->assertSessionHas('success', 'App user deleted successfully.');

    expect(User::query()->find($appUser->id))->toBeNull();
});

test('admin can create another administrator', function () {
    $admin = User::factory()->admin()->create();

    actingAs($admin)
        ->post('/admin/admins', [
            'name' => 'New Officer',
            'email_local' => 'officer',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])
        ->assertRedirect(route('admin.admins'))
        ->assertSessionHas('success', 'Administrator account created successfully.');

    $created = User::query()->where('email', 'officer@baaotourism.com')->first();

    expect($created)->not->toBeNull()
        ->and($created->name)->toBe('New Officer')
        ->and($created->isAdmin())->toBeTrue()
        ->and($created->email_verified_at)->not->toBeNull();
});

test('admin create forces baaotourism.com email domain', function () {
    $admin = User::factory()->admin()->create();

    actingAs($admin)
        ->post('/admin/admins', [
            'name' => 'Domain Officer',
            'email_local' => 'domain.officer@gmail.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])
        ->assertRedirect(route('admin.admins'));

    expect(User::query()->where('email', 'domain.officer@baaotourism.com')->exists())->toBeTrue()
        ->and(User::query()->where('email', 'domain.officer@gmail.com')->exists())->toBeFalse();
});

test('admin create validates unique email and password confirmation', function () {
    $admin = User::factory()->admin()->create([
        'email' => 'admin@baaotourism.com',
    ]);

    actingAs($admin)
        ->from('/admin/admins')
        ->post('/admin/admins', [
            'name' => 'Duplicate Officer',
            'email_local' => 'admin',
            'password' => 'password',
            'password_confirmation' => 'different',
        ])
        ->assertRedirect('/admin/admins')
        ->assertSessionHasErrors(['email', 'password']);
});

test('admin cannot delete another administrator through app users route', function () {
    $admin = User::factory()->admin()->create();
    $otherAdmin = User::factory()->admin()->create([
        'email' => 'other-admin@baaotourism.test',
    ]);

    actingAs($admin)
        ->delete("/admin/app-users/{$otherAdmin->id}")
        ->assertForbidden();

    expect(User::query()->find($otherAdmin->id))->not->toBeNull();
});

test('admin can update another administrator', function () {
    $admin = User::factory()->admin()->create();
    $otherAdmin = User::factory()->admin()->create([
        'name' => 'Old Name',
        'email' => 'old@baaotourism.com',
    ]);

    actingAs($admin)
        ->put("/admin/admins/{$otherAdmin->id}", [
            'name' => 'Updated Officer',
            'email_local' => 'updated.officer',
        ])
        ->assertRedirect(route('admin.admins'))
        ->assertSessionHas('success', 'Administrator account updated successfully.');

    $otherAdmin->refresh();

    expect($otherAdmin->name)->toBe('Updated Officer')
        ->and($otherAdmin->email)->toBe('updated.officer@baaotourism.com');
});

test('admin can reset another administrator password', function () {
    $admin = User::factory()->admin()->create();
    $otherAdmin = User::factory()->admin()->create([
        'email' => 'officer@baaotourism.com',
        'password' => 'password',
    ]);

    actingAs($admin)
        ->put("/admin/admins/{$otherAdmin->id}/password", [
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
        ->assertRedirect(route('admin.admins'))
        ->assertSessionHas('success', 'Administrator password reset successfully.');

    expect(
        \Illuminate\Support\Facades\Hash::check('new-password', $otherAdmin->fresh()->password)
    )->toBeTrue();
});

test('admin can delete another administrator', function () {
    $admin = User::factory()->admin()->create();
    $otherAdmin = User::factory()->admin()->create([
        'email' => 'officer@baaotourism.com',
    ]);

    actingAs($admin)
        ->delete("/admin/admins/{$otherAdmin->id}")
        ->assertRedirect(route('admin.admins'))
        ->assertSessionHas('success', 'Administrator account deleted successfully.');

    expect(User::query()->find($otherAdmin->id))->toBeNull();
});

test('admin cannot delete their own account', function () {
    $admin = User::factory()->admin()->create();

    actingAs($admin)
        ->from('/admin/admins')
        ->delete("/admin/admins/{$admin->id}")
        ->assertRedirect(route('admin.admins'))
        ->assertSessionHas('error', 'You cannot delete your own administrator account.');

    expect(User::query()->find($admin->id))->not->toBeNull();
});
