<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Browse;
use Tests\Support\Catalog;
use Tests\Support\Reviews;

uses(RefreshDatabase::class);

/* Story 4 threat model (docs/lifecycle/threat-model/story-4.md). */
beforeEach(function () {
    $this->store = Reviews::memberSession('store');
    $this->category = Catalog::category('مواد غذائية', 'Groceries');
    [, $this->supplier] = Browse::supplier('شركة المجد للتوزيع');
    Browse::product($this->supplier, $this->category, 'Rice');
});

test('sec_4_visitor_gets_401', function () {
    Reviews::get(null, Browse::DIRECTORY)->assertStatus(401)->assertJsonPath('code', 'Unauthenticated');
    Reviews::get(null, Browse::catalog($this->supplier))->assertStatus(401)->assertJsonPath('code', 'Unauthenticated');
});

test('sec_4_supplier_and_admin_get_forbidden', function (string $role) {
    $session = $role === 'admin' ? Reviews::adminSession()[1] : Reviews::memberSession('supplier');

    Reviews::get($session, Browse::DIRECTORY)->assertStatus(403)->assertJsonPath('code', 'Forbidden');
    Reviews::get($session, Browse::catalog($this->supplier))->assertStatus(403)->assertJsonPath('code', 'Forbidden');
})->with(['supplier', 'admin']);

test('sec_4_unknown_parameters_are_ignored', function () {
    foreach (range(1, 60) as $i) {
        Browse::product($this->supplier, $this->category, sprintf('Item %02d', $i));
    }

    $plain = Reviews::get($this->store, Browse::catalog($this->supplier))->json();
    $crafted = Reviews::get($this->store, Browse::catalog($this->supplier, '?per_page=100000&sort=price&order=desc&supplier_id=1'))->json();
    $directory = Reviews::get($this->store, Browse::DIRECTORY.'?per_page=100000&status=pending')->json();

    expect($crafted)->toBe($plain)
        ->and($crafted['items'])->toHaveCount(50)
        ->and($directory['items'])->toHaveCount(1);
});

test('sec_4_page_outside_the_range_is_empty', function (string $page) {
    $response = Reviews::get($this->store, Browse::catalog($this->supplier, "?page={$page}"))->assertOk();

    expect($response->json('items'))->toBe([])->and($response->json('total'))->toBe(1);
})->with(['zero' => ['0'], 'after the last' => ['2']]);

test('sec_4_response_fields_are_exact', function () {
    $directory = Reviews::get($this->store, Browse::DIRECTORY)->json();
    $catalog = Reviews::get($this->store, Browse::catalog($this->supplier))->json();

    expect(array_keys($directory))->toBe(['items', 'total'])
        ->and(array_keys($directory['items'][0]))->toBe(['id', 'business_name'])
        ->and(array_keys($catalog))->toBe(['supplier', 'items', 'total'])
        ->and(array_keys($catalog['supplier']))->toBe(['id', 'business_name'])
        ->and(array_keys($catalog['items'][0]))->toBe(['id', 'name', 'category_name_ar', 'category_name_en', 'unit', 'price'])
        ->and(json_encode([$directory, $catalog]))->not->toContain('@')->not->toContain('059')->not->toContain('562-');
});

test('sec_4_rate_limit_returns_429', function () {
    foreach (range(1, 120) as $i) {
        Reviews::get($this->store, $i % 2 === 0 ? Browse::DIRECTORY : Browse::catalog($this->supplier))->assertOk();
    }

    Reviews::get($this->store, Browse::catalog($this->supplier))
        ->assertStatus(429)
        ->assertJsonPath('code', 'RateLimited')
        ->assertHeader('Retry-After');
});
