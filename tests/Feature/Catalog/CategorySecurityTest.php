<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\Accounts;
use Tests\Support\Catalog;
use Tests\Support\Reviews;
use Tests\Support\StrictCsrf;

uses(RefreshDatabase::class);

beforeEach(function () {
    [$this->adminId, $this->admin] = Reviews::adminSession();
});

test('sec_12_without_csrf_returns_419', function (string $method, string $suffix) {
    config(['sanctum.middleware.validate_csrf_token' => StrictCsrf::class]);
    $category = Catalog::category('مواد غذائية', 'Groceries');
    $before = Catalog::snapshot();

    Accounts::forgetRequest();
    $this->withCredentials()->withCookie(config('session.cookie'), $this->admin)
        ->{$method.'Json'}('/api/admin/categories'.str_replace('{id}', (string) $category, $suffix),
            ['name_ar' => 'خضار', 'name_en' => 'Vegetables'], Accounts::SPA)
        ->assertStatus(419)
        ->assertJsonPath('code', 'CsrfTokenMismatch');

    expect(Catalog::snapshot())->toBe($before);
})->with([
    'create' => ['post', ''],
    'rename' => ['patch', '/{id}'],
    'deactivate' => ['post', '/{id}/deactivation'],
]);

test('sec_12_501st_category_returns_limit_reached', function () {
    $now = now();
    DB::table('categories')->insert(array_map(fn (int $i) => [
        'name_ar' => "فئة {$i}", 'name_en' => "Category {$i}", 'name_ar_key' => "فئه {$i}", 'name_en_key' => "category {$i}",
        'is_active' => $i % 2 === 0, 'created_at' => $now, 'updated_at' => $now,
    ], range(1, 500)));

    Reviews::post($this->admin, '/api/admin/categories', ['name_ar' => 'أخرى', 'name_en' => 'Other'])
        ->assertStatus(409)
        ->assertJsonPath('code', 'CategoryLimitReached');

    expect(DB::table('categories')->count())->toBe(500);
});

test('sec_12_category_changes_write_audit_entries', function () {
    Reviews::post($this->admin, '/api/admin/categories', ['name_ar' => 'مواد غذائية', 'name_en' => 'Groceries'])->assertStatus(201);
    $id = (int) DB::table('categories')->value('id');
    Accounts::forgetRequest();
    $this->withCredentials()->withCookie(config('session.cookie'), $this->admin)
        ->patchJson("/api/admin/categories/{$id}", ['name_ar' => 'أغذية', 'name_en' => 'Food'], Accounts::SPA)->assertOk();
    Reviews::post($this->admin, "/api/admin/categories/{$id}/deactivation")->assertOk();
    // Unchanged names and a second deactivation write nothing.
    Accounts::forgetRequest();
    $this->withCredentials()->withCookie(config('session.cookie'), $this->admin)
        ->patchJson("/api/admin/categories/{$id}", ['name_ar' => 'أغذية', 'name_en' => 'Food'], Accounts::SPA)->assertOk();
    Reviews::post($this->admin, "/api/admin/categories/{$id}/deactivation")->assertOk();

    $entries = DB::table('audit_log')->orderBy('id')->get()
        ->map(fn ($row) => [(int) $row->actor_id, $row->action, $row->target_type, (int) $row->target_id,
            json_decode($row->old_values, true), json_decode($row->new_values, true)])
        ->all();

    expect($entries)->toBe([
        [$this->adminId, 'category.created', 'category', $id, [], ['name_ar' => 'مواد غذائية', 'name_en' => 'Groceries']],
        [$this->adminId, 'category.renamed', 'category', $id, ['name_ar' => 'مواد غذائية', 'name_en' => 'Groceries'], ['name_ar' => 'أغذية', 'name_en' => 'Food']],
        [$this->adminId, 'category.deactivated', 'category', $id, ['is_active' => true], ['is_active' => false]],
    ]);
});

test('sec_12_category_reads_rate_limit_is_120', function () {
    $supplier = Reviews::memberSession('supplier');
    foreach (range(1, 120) as $i) {
        Reviews::get($supplier, '/api/categories')->assertOk();
    }

    Reviews::get($supplier, '/api/categories')->assertStatus(429)->assertJsonPath('code', 'RateLimited')->assertHeader('Retry-After');
});
