<?php

use Illuminate\Support\Facades\Http;

test('ph locations search requires at least two characters', function () {
    $this->getJson('/api/app/ph-locations/search?q=a')
        ->assertUnprocessable();
});

test('ph locations search returns matching places', function () {
    Http::fake([
        'psgc.cloud/api/provinces' => Http::response([
            ['code' => '0501700000', 'name' => 'Camarines Sur'],
        ], 200),
        'psgc.cloud/api/provinces/0501700000/cities-municipalities' => Http::response([
            ['code' => '0501703000', 'name' => 'Bula', 'type' => 'Municipality'],
            ['code' => '0501702000', 'name' => 'Baao', 'type' => 'Municipality'],
        ], 200),
    ]);

    $this->getJson('/api/app/ph-locations/search?q=bula')
        ->assertOk()
        ->assertJsonPath('data.0.name', 'Bula')
        ->assertJsonPath('data.0.label', 'Bula, Camarines Sur');
});
