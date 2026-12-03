<?php

use App\Models\Event;
use App\Models\Order;
use Database\Seeders\EventSeeder;

test('stats after seed', function () {
    $this->seed(EventSeeder::class);

    $this->getJson(route('events.stats', 1))
        ->assertOk()
        ->assertExactJson([
            'event_id' => 1,
            'total_tickets' => 1000,
            'sold_tickets' => 0,
            'orders_count' => 0,
            'remaining_tickets' => 1000,
        ]);
});

test('stats with orders', function () {
    $event = Event::factory()->create([
        'total_tickets' => 100,
        'remaining_tickets' => 93,
    ]);

    foreach ([2, 2, 3] as $quantity) {
        Order::factory()->for($event)->create(['quantity' => $quantity]);
    }

    $response = $this->getJson(route('events.stats', $event))
        ->assertOk()
        ->assertExactJson([
            'event_id' => $event->id,
            'total_tickets' => 100,
            'sold_tickets' => 7,
            'orders_count' => 3,
            'remaining_tickets' => 93,
        ]);

    expect($response->json('sold_tickets'))->toBe((int) $event->orders()->sum('quantity'));
});

test('stats unknown event', function () {
    $this->seed(EventSeeder::class);

    $this->get('/api/events/2/stats')
        ->assertNotFound()
        ->assertHeader('Content-Type', 'application/json');
});
