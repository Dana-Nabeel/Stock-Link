<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Support\Accounts;

uses(RefreshDatabase::class);

/*
 * AC 1.10 and NFR-3. No supplier-only route exists before Story 3, so the test adds its own inside the same guard the
 * real routes use; Story 3 runs the same check against its routes (owner decision, 2026-12-24).
 */
beforeEach(function () {
    Route::middleware(['api', 'auth:sanctum', 'account.active', 'role:supplier'])
        ->post('/api/test-only/supplier-action', function () {
            DB::table('login_attempts')->insert(['email' => 'written@by.test', 'failed_count' => 0]);

            return response()->json(['done' => true]);
        });
});

test('ac_1_10', function () {
    Accounts::member('owner@alnoor.test', 'store');
    $session = Accounts::sessionId(Accounts::login('owner@alnoor.test'));
    Accounts::forgetRequest();

    test()->withCredentials()->withCookie(config('session.cookie'), $session)
        ->postJson('/api/test-only/supplier-action', [], Accounts::SPA)
        ->assertStatus(403)
        ->assertJsonPath('code', 'Forbidden');

    expect(DB::table('login_attempts')->where('email', 'written@by.test')->exists())->toBeFalse();
});

test('ac_1_10_the_supplier_itself_is_allowed', function () {
    Accounts::member('sales@almajd.test');
    $session = Accounts::sessionId(Accounts::login('sales@almajd.test'));
    Accounts::forgetRequest();

    test()->withCredentials()->withCookie(config('session.cookie'), $session)
        ->postJson('/api/test-only/supplier-action', [], Accounts::SPA)
        ->assertOk();
});

test('sec_1_every_api_route_is_public_or_guarded', function () {
    $public = ['api/registrations', 'api/email-verifications', 'api/reapplications', 'api/sessions'];

    $unguarded = collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RouteDefinition $route) => str_starts_with($route->uri(), 'api/'))
        ->reject(fn (RouteDefinition $route) => in_array($route->uri(), $public, true))
        ->reject(function (RouteDefinition $route) {
            $middleware = $route->gatherMiddleware();

            return in_array('auth:sanctum', $middleware, true) && in_array('account.active', $middleware, true);
        })
        ->map(fn (RouteDefinition $route) => $route->uri())
        ->values()
        ->all();

    expect($unguarded)->toBe([]);
});
