<?php

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    $this->probeRoute = Route::middleware('api')
        ->prefix('api')
        ->post('/routing-probe', fn () => response()->json(['ok' => true]))
        ->name('api.routing-probe');
});

test('api middleware group has no session or csrf middleware', function () {
    $middlewareGroups = app(Kernel::class)->getMiddlewareGroups();

    expect($middlewareGroups)->toHaveKey('api')
        ->and($middlewareGroups['api'])->not->toContain(PreventRequestForgery::class)
        ->and($middlewareGroups['api'])->not->toContain(StartSession::class);
});

test('api routes are stateless', function () {
    $response = $this->postJson('/api/routing-probe', ['event_id' => 1]);

    $middleware = app('router')->gatherRouteMiddleware($this->probeRoute);

    expect($middleware)->not->toContain(PreventRequestForgery::class)
        ->and($middleware)->not->toContain(StartSession::class);

    $response->assertOk()->assertExactJson(['ok' => true]);
    expect($response->status())->not->toBe(419)
        ->and($response->headers->getCookies())->toBeEmpty();
});

test('api exceptions render as json', function () {
    $this->post('/api/missing-route')
        ->assertNotFound()
        ->assertHeader('Content-Type', 'application/json');
});
