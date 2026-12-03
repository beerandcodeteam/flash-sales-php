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
