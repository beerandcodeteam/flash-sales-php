<?php

use App\Models\Event;
use App\Models\Order;

test('concurrency invariant', function () {
    $event = Event::factory()->withStock(25)->create();
    $quantities = [3, 4, 1, 2, 4, 4, 2, 3, 1, 4, 3, 2, 4, 1];
    $statuses = [];

    foreach ($quantities as $attempt => $quantity) {
        $response = $this->postJson(route('checkout'), [
            'event_id' => $event->id,
            'email' => "comprador{$attempt}@exemplo.com",
            'quantity' => $quantity,
        ]);

        $statuses[] = $response->status();

        $event->refresh();
        expect($event->remaining_tickets)->toBeGreaterThanOrEqual(0)
            ->and($event->total_tickets - $event->remaining_tickets)->toBe((int) Order::sum('quantity'));
    }

    expect($event->remaining_tickets)->toBe(0)
        ->and($statuses)->each->toBeIn([201, 409])
        ->and(Order::count())->toBe(count(array_keys($statuses, 201, true)));
});
