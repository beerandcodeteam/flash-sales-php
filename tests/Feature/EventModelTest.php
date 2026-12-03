<?php

use App\Models\Event;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

test('event has many orders', function () {
    $event = Event::create([
        'name' => 'Beer and Code Fest',
        'price' => 15000,
        'total_tickets' => 100,
        'remaining_tickets' => 100,
    ]);
    $otherEvent = Event::create([
        'name' => 'Other Fest',
        'price' => 5000,
        'total_tickets' => 10,
        'remaining_tickets' => 10,
    ]);

    DB::table('orders')->insert([
        ['event_id' => $event->id, 'email' => 'first@example.com', 'quantity' => 1, 'total_price' => 15000],
        ['event_id' => $event->id, 'email' => 'second@example.com', 'quantity' => 2, 'total_price' => 30000],
        ['event_id' => $otherEvent->id, 'email' => 'first@example.com', 'quantity' => 1, 'total_price' => 5000],
    ]);

    $orders = $event->orders;

    expect($orders)->toHaveCount(2)
        ->each->toBeInstanceOf(Order::class)
        ->and($orders->pluck('email')->sort()->values()->all())->toBe(['first@example.com', 'second@example.com']);
});

test('event numeric attributes are cast to integers', function () {
    $eventId = DB::table('events')->insertGetId([
        'name' => 'Beer and Code Fest',
        'price' => 15000,
        'total_tickets' => 100,
        'remaining_tickets' => 42,
    ]);

    $event = Event::findOrFail($eventId);

    expect($event->price)->toBe(15000)
        ->and($event->total_tickets)->toBe(100)
        ->and($event->remaining_tickets)->toBe(42);
});

test('event fillable attributes', function () {
    expect((new Event)->getFillable())->toBe(['name', 'price', 'total_tickets', 'remaining_tickets', 'payment_latency_ms']);
});
