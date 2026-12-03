<?php

use App\Models\Event;
use App\Models\Order;
use Database\Seeders\EventSeeder;

beforeEach(function () {
    $this->seed(EventSeeder::class);
});

test('reset with total', function () {
    $event = Event::findOrFail(1);
    Order::factory()->for($event)->count(3)->create();
    $event->update(['remaining_tickets' => 994]);

    $this->postJson(route('admin.reset'), ['total_tickets' => 100])
        ->assertOk()
        ->assertExactJson([
            'event_id' => 1,
            'total_tickets' => 100,
            'remaining_tickets' => 100,
            'payment_latency_ms' => 0,
        ]);

    expect(Order::count())->toBe(0)
        ->and($event->refresh()->total_tickets)->toBe(100)
        ->and($event->remaining_tickets)->toBe(100);
});

test('reset without body', function () {
    Event::findOrFail(1)->update(['total_tickets' => 50, 'remaining_tickets' => 10]);

    $this->post(route('admin.reset'))
        ->assertOk()
        ->assertExactJson([
            'event_id' => 1,
            'total_tickets' => 1000,
            'remaining_tickets' => 1000,
            'payment_latency_ms' => 0,
        ]);

    $event = Event::findOrFail(1);
    expect($event->total_tickets)->toBe(1000)
        ->and($event->remaining_tickets)->toBe(1000);
});

test('reset with null total uses default', function () {
    $this->postJson(route('admin.reset'), ['total_tickets' => null])
        ->assertOk()
        ->assertExactJson([
            'event_id' => 1,
            'total_tickets' => 1000,
            'remaining_tickets' => 1000,
            'payment_latency_ms' => 0,
        ]);
});

test('reset rejects invalid total', function (mixed $totalTickets) {
    $event = Event::findOrFail(1);
    Order::factory()->for($event)->create(['quantity' => 2]);
    $event->update(['remaining_tickets' => 998]);

    $this->postJson(route('admin.reset'), ['total_tickets' => $totalTickets])
        ->assertUnprocessable()
        ->assertJsonPath('error', 'validation_failed')
        ->assertJsonValidationErrors(['total_tickets']);

    $event->refresh();
    expect(Order::count())->toBe(1)
        ->and($event->total_tickets)->toBe(1000)
        ->and($event->remaining_tickets)->toBe(998);
})->with([
    'zero' => [0],
    'negative' => [-5],
    'text' => ['abc'],
    'float' => [1.5],
]);

test('email can buy again after reset', function () {
    $payload = ['event_id' => 1, 'email' => 'ana@exemplo.com', 'quantity' => 2];

    $this->postJson(route('checkout'), $payload)->assertCreated();
    $this->postJson(route('checkout'), $payload)->assertConflict();

    $this->postJson(route('admin.reset'))->assertOk();

    $this->postJson(route('checkout'), $payload)->assertCreated();
    expect(Order::count())->toBe(1);
});

test('stats after reset', function () {
    $this->postJson(route('checkout'), ['event_id' => 1, 'email' => 'ana@exemplo.com', 'quantity' => 2])
        ->assertCreated();

    $this->postJson(route('admin.reset'))->assertOk();

    $this->getJson(route('events.stats', 1))
        ->assertOk()
        ->assertJsonPath('sold_tickets', 0)
        ->assertJsonPath('orders_count', 0)
        ->assertJsonPath('total_tickets', 1000)
        ->assertJsonPath('remaining_tickets', 1000);
});

test('reset sets the payment latency until the next reset', function () {
    $this->postJson(route('admin.reset'), ['payment_latency_ms' => 120])
        ->assertOk()
        ->assertJsonPath('payment_latency_ms', 120);
    expect(Event::findOrFail(1)->payment_latency_ms)->toBe(120);

    $this->postJson(route('admin.reset'))
        ->assertOk()
        ->assertJsonPath('payment_latency_ms', 0);
    expect(Event::findOrFail(1)->payment_latency_ms)->toBeNull();
});

test('reset rejects invalid payment latency', function (mixed $latency) {
    $this->postJson(route('admin.reset'), ['payment_latency_ms' => $latency])
        ->assertUnprocessable()
        ->assertJsonPath('error', 'validation_failed')
        ->assertJsonValidationErrors(['payment_latency_ms']);

    expect(Event::findOrFail(1)->payment_latency_ms)->toBeNull();
})->with([
    'negative' => [-1],
    'too high' => [10001],
    'float' => [1.5],
    'text' => ['abc'],
]);

test('checkout waits the payment latency set by reset', function () {
    $this->postJson(route('admin.reset'), ['payment_latency_ms' => 150])->assertOk();

    $startedAt = hrtime(true);
    $this->postJson(route('checkout'), ['event_id' => 1, 'email' => 'ana@exemplo.com', 'quantity' => 2])
        ->assertCreated();
    $elapsedMilliseconds = (hrtime(true) - $startedAt) / 1_000_000;

    expect($elapsedMilliseconds)->toBeGreaterThanOrEqual(150);
});
