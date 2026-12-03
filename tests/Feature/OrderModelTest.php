<?php

use App\Models\Event;
use App\Models\Order;
use Carbon\CarbonInterface;

test('order belongs to event', function () {
    $event = Event::create([
        'name' => 'Beer and Code Fest',
        'price' => 15000,
        'total_tickets' => 100,
        'remaining_tickets' => 100,
    ]);

    $order = Order::create([
        'event_id' => $event->id,
        'email' => 'buyer@example.com',
        'quantity' => 2,
        'total_price' => 30000,
    ]);

    $order = Order::findOrFail($order->id);

    expect($order->event)->toBeInstanceOf(Event::class)
        ->and($order->event->id)->toBe($order->event_id)
        ->and($order->event_id)->toBe($event->id)
        ->and($order->quantity)->toBe(2)
        ->and($order->total_price)->toBe(30000)
        ->and($order->created_at)->toBeInstanceOf(CarbonInterface::class);
});

test('order fillable attributes', function () {
    expect((new Order)->getFillable())->toBe(['event_id', 'email', 'quantity', 'total_price']);
});
