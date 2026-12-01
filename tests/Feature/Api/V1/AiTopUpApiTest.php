<?php

use App\Models\AiTopUpPackage;
use App\Models\User;

test('the app gets active packages in order without an account', function () {
    AiTopUpPackage::factory()->create(['slug' => 'kedua', 'sort_order' => 2]);
    AiTopUpPackage::factory()->create(['slug' => 'pertama', 'name' => 'Pertama', 'tokens' => 100, 'price' => 25000, 'sort_order' => 1]);
    AiTopUpPackage::factory()->create(['slug' => 'nonaktif', 'is_active' => false]);

    $this->getJson(route('api.v1.ai.top-ups'))
        ->assertOk()
        ->assertJsonPath('data.*.slug', ['pertama', 'kedua'])
        ->assertJsonPath('data.0', [
            'slug' => 'pertama',
            'name' => 'Pertama',
            'description' => null,
            'tokens' => 100,
            'price' => 25000,
            'compare_at_price' => null,
            'currency' => 'IDR',
        ]);
});

test('the app sees package and token cost changes at once', function () {
    $package = AiTopUpPackage::factory()->create(['slug' => 'hemat', 'price' => 25000]);

    $this->getJson(route('api.v1.ai.top-ups'))
        ->assertJsonPath('data.0.price', 25000)
        ->assertJsonPath('meta.token_costs', ['assistant_message' => 1, 'deep_dive' => 0]);

    $this->actingAs(User::factory()->admin()->create());
    $this->put(route('admin.ai-top-ups.update', $package), ['name' => 'Hemat', 'slug' => 'hemat', 'tokens' => 100, 'price' => 30000, 'is_active' => '1'])->assertSessionHasNoErrors();
    $this->put(route('admin.ai-token-costs.update'), ['assistant_message' => 2, 'deep_dive' => 5])->assertSessionHasNoErrors();

    $this->getJson(route('api.v1.ai.top-ups'))
        ->assertJsonPath('data.0.price', 30000)
        ->assertJsonPath('meta.token_costs', ['assistant_message' => 2, 'deep_dive' => 5]);
});
