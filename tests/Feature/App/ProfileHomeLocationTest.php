<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\getJson;
use function Pest\Laravel\putJson;

uses(RefreshDatabase::class);

test('profile includes home location when set', function () {
    $user = User::factory()->appUser()->create([
        'home_location' => 'Bula, Camarines Sur',
    ]);

    Sanctum::actingAs($user);

    getJson('/api/app/user')
        ->assertOk()
        ->assertJsonPath('user.home_location', 'Bula, Camarines Sur');
});

test('guest cannot update home location', function () {
    putJson('/api/app/user/home-location', [
        'home_location' => 'Baao, Camarines Sur',
    ])->assertUnauthorized();
});

test('app user can set and clear home location', function () {
    $user = User::factory()->appUser()->create([
        'home_latitude' => 13.4539,
        'home_longitude' => 123.3648,
    ]);
    Sanctum::actingAs($user);

    putJson('/api/app/user/home-location', [
        'home_location' => 'Santa Elena, Baao, Camarines Sur',
    ])
        ->assertOk()
        ->assertJsonPath('user.home_location', 'Santa Elena, Baao, Camarines Sur')
        ->assertJsonPath('user.home_latitude', null)
        ->assertJsonPath('user.home_longitude', null);

    expect($user->fresh()->home_location)->toBe('Santa Elena, Baao, Camarines Sur');
    expect($user->fresh()->home_latitude)->toBeNull();
    expect($user->fresh()->home_longitude)->toBeNull();

    putJson('/api/app/user/home-location', [
        'home_location' => null,
    ])
        ->assertOk()
        ->assertJsonPath('user.home_location', null);

    expect($user->fresh()->home_location)->toBeNull();
});

test('home location validation rejects overly long values', function () {
    Sanctum::actingAs(User::factory()->appUser()->create());

    putJson('/api/app/user/home-location', [
        'home_location' => str_repeat('a', 256),
    ])->assertUnprocessable();
});

test('ph locations provinces endpoint returns cached psgc data', function () {
    Http::fake([
        'psgc.cloud/api/provinces' => Http::response([
            ['code' => '0501700000', 'name' => 'Camarines Sur'],
            ['code' => '0500500000', 'name' => 'Albay'],
        ], 200),
    ]);

    getJson('/api/app/ph-locations/provinces')
        ->assertOk()
        ->assertJsonPath('data.0.name', 'Camarines Sur');
});

test('ph locations barangays endpoint returns barangays for municipality', function () {
    Http::fake([
        'psgc.cloud/api/municipalities/0501701000/barangays' => Http::response([
            ['code' => '0501701001', 'name' => 'Agdangan Poblacion'],
            ['code' => '0501701002', 'name' => 'Antipolo'],
        ], 200),
    ]);

    getJson('/api/app/ph-locations/places/0501701000/barangays?type=Mun')
        ->assertOk()
        ->assertJsonPath('data.0.name', 'Agdangan Poblacion');
});

test('ph locations places normalize municipality type labels', function () {
    Http::fake([
        'psgc.cloud/api/provinces/0501700000/cities-municipalities' => Http::response([
            ['code' => '0501701000', 'name' => 'Baao', 'type' => 'Mun'],
        ], 200),
    ]);

    getJson('/api/app/ph-locations/provinces/0501700000/places')
        ->assertOk()
        ->assertJsonPath('data.0.type', 'Municipality');
});
