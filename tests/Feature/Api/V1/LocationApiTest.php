<?php

use App\Models\User;
use App\Models\UserLocation;
use Laravel\Sanctum\Sanctum;

test('the phone saves the reader place names and replaces them later', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->putJson(route('api.v1.me.location.update'), [
        'city' => '  Kota   Bandung ',
        'province' => 'Jawa Barat',
        'country' => 'Indonesia',
        'country_code' => 'id',
    ])->assertOk();

    expect($user->location)->city->toBe('Kota Bandung')->province->toBe('Jawa Barat')->country_code->toBe('ID');

    $this->putJson(route('api.v1.me.location.update'), ['city' => 'Kabupaten Sleman', 'province' => 'Daerah Istimewa Yogyakarta'])->assertOk();

    expect(UserLocation::query()->count())->toBe(1)
        ->and($user->fresh()->location)->city->toBe('Kabupaten Sleman')->country->toBeNull();
});

test('a place needs at least one name and a two letter country code', function (array $payload, string $field) {
    Sanctum::actingAs(User::factory()->create());

    $this->putJson(route('api.v1.me.location.update'), $payload)->assertUnprocessable()->assertJsonValidationErrors($field);

    expect(UserLocation::query()->count())->toBe(0);
})->with([
    'nothing' => [[], 'city'],
    'bad country code' => [['country' => 'Indonesia', 'country_code' => 'IDN'], 'country_code'],
    'too long' => [['city' => str_repeat('a', 121)], 'city'],
]);

test('the reader can remove their place', function () {
    $location = UserLocation::factory()->create();
    Sanctum::actingAs($location->user);

    $this->deleteJson(route('api.v1.me.location.destroy'))->assertOk();

    $this->assertModelMissing($location);
});

test('guests cannot send a place', function () {
    $this->putJson(route('api.v1.me.location.update'), ['city' => 'Kota Bandung'])->assertUnauthorized();
});
