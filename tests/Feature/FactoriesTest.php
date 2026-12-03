<?php

use App\Models\Event;
use App\Models\Order;

test('event factory defaults', function () {
    $event = Event::factory()->create();

    expect($event->name)->toBeString()->not->toBeEmpty()
        ->and($event->price)->toBe(15000)
        ->and($event->total_tickets)->toBe(100)
        ->and($event->remaining_tickets)->toBe($event->total_tickets);
});

test('event factory sold out state', function () {
    $event = Event::factory()->soldOut()->create();

    expect($event->remaining_tickets)->toBe(0);
});

test('event factory with stock state', function () {
    $event = Event::factory()->withStock(7)->create();

    expect($event->total_tickets)->toBe(7)
        ->and($event->remaining_tickets)->toBe(7);
});

test('order factory creates its event and prices the order', function () {
    $order = Order::factory()->create();

    expect($order->event)->toBeInstanceOf(Event::class)
        ->and($order->quantity)->toBeGreaterThanOrEqual(1)->toBeLessThanOrEqual(4)
        ->and($order->total_price)->toBe($order->quantity * $order->event->price)
        ->and($order->email)->toBe(mb_strtolower($order->email));
});

test('order factory uses the given event price', function () {
    $event = Event::factory()->create(['price' => 2500]);

    $order = Order::factory()->for($event)->create(['quantity' => 3]);

    expect($order->event_id)->toBe($event->id)
        ->and($order->total_price)->toBe(7500);
});

test('order factory generates unique emails', function () {
    $event = Event::factory()->create();

    $orders = Order::factory()->count(10)->for($event)->create();

    expect($orders->pluck('email')->unique())->toHaveCount(10);
});
