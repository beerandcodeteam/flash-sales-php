<?php

use App\Models\Event;
use App\Models\Order;
use App\Services\PaymentSimulator;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Submit a checkout for the given event.
 *
 * @return TestResponse<Response>
 */
function submitCheckout(Event $event, string $email, int $quantity): TestResponse
{
    return test()->postJson(route('checkout'), [
        'event_id' => $event->id,
        'email' => $email,
        'quantity' => $quantity,
    ]);
}

test('successful purchase', function () {
    $this->travelTo('2026-12-02 12:00:00');
    $event = Event::factory()->withStock(100)->create();

    $response = submitCheckout($event, 'ana@exemplo.com', 2)->assertCreated();

    $order = Order::sole();
    $response->assertExactJson([
        'id' => $order->id,
        'event_id' => $event->id,
        'email' => 'ana@exemplo.com',
        'quantity' => 2,
        'total_price' => 30000,
        'created_at' => '2026-12-02T12:00:00Z',
    ]);
    expect($response->json('created_at'))->toMatch('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/')
        ->and($event->refresh()->remaining_tickets)->toBe(98);
    $this->assertDatabaseHas('orders', [
        'event_id' => $event->id,
        'email' => 'ana@exemplo.com',
        'quantity' => 2,
        'total_price' => 30000,
    ]);
});

test('normalizes email', function () {
    $event = Event::factory()->withStock(100)->create();

    submitCheckout($event, '  Ana@Exemplo.COM ', 1)
        ->assertCreated()
        ->assertJsonPath('email', 'ana@exemplo.com');

    $this->assertDatabaseHas('orders', ['event_id' => $event->id, 'email' => 'ana@exemplo.com']);
});

test('sold out', function () {
    $event = Event::factory()->withStock(100)->soldOut()->create();

    submitCheckout($event, 'ana@exemplo.com', 1)
        ->assertConflict()
        ->assertExactJson([
            'error' => 'sold_out',
            'message' => 'Não há estoque suficiente para essa quantidade.',
        ]);

    expect(Order::count())->toBe(0)
        ->and($event->refresh()->remaining_tickets)->toBe(0);
});

test('partial sold out', function () {
    $event = Event::factory()->create(['total_tickets' => 100, 'remaining_tickets' => 1]);

    submitCheckout($event, 'ana@exemplo.com', 2)
        ->assertConflict()
        ->assertJsonPath('error', 'sold_out');

    expect($event->refresh()->remaining_tickets)->toBe(1)
        ->and(Order::count())->toBe(0);
});

test('exhausts stock exactly', function () {
    $event = Event::factory()->create(['total_tickets' => 100, 'remaining_tickets' => 4]);

    submitCheckout($event, 'ana@exemplo.com', 4)->assertCreated();
    expect($event->refresh()->remaining_tickets)->toBe(0);

    submitCheckout($event, 'bia@exemplo.com', 1)
        ->assertConflict()
        ->assertJsonPath('error', 'sold_out');
});

test('same email twice', function () {
    $event = Event::factory()->withStock(100)->create();

    submitCheckout($event, 'ana@exemplo.com', 2)->assertCreated();
    submitCheckout($event, 'ana@exemplo.com', 1)
        ->assertConflict()
        ->assertExactJson([
            'error' => 'already_purchased',
            'message' => 'Cada e-mail pode comprar uma única vez por evento.',
        ]);

    expect($event->refresh()->remaining_tickets)->toBe(98)
        ->and(Order::count())->toBe(1);
});

test('same email different case', function () {
    $event = Event::factory()->withStock(100)->create();

    submitCheckout($event, 'ana@x.com', 1)->assertCreated();
    submitCheckout($event, 'ANA@x.com', 1)
        ->assertConflict()
        ->assertJsonPath('error', 'already_purchased');

    expect(Order::count())->toBe(1);
});

test('sold out wins over duplicate', function () {
    $event = Event::factory()->create(['total_tickets' => 100, 'remaining_tickets' => 3]);

    submitCheckout($event, 'ana@exemplo.com', 2)->assertCreated();
    submitCheckout($event, 'ana@exemplo.com', 2)
        ->assertConflict()
        ->assertJsonPath('error', 'sold_out');

    expect($event->refresh()->remaining_tickets)->toBe(1);
});

test('stock never negative', function () {
    $event = Event::factory()->withStock(10)->create();

    foreach ([3, 4, 2, 4, 1, 2, 1] as $attempt => $quantity) {
        submitCheckout($event, "comprador{$attempt}@exemplo.com", $quantity);
    }

    $event->refresh();
    expect($event->remaining_tickets)->toBeGreaterThanOrEqual(0)
        ->and($event->remaining_tickets)->toBe(0)
        ->and($event->total_tickets - $event->remaining_tickets)->toBe((int) Order::sum('quantity'));
});

test('lock conflict responds conflict', function (int $mysqlErrorCode, string $driverMessage) {
    $event = Event::factory()->withStock(100)->create();

    $this->mock(PaymentSimulator::class)
        ->shouldReceive('charge')
        ->andThrow(lockConflictQueryException($mysqlErrorCode, $driverMessage));

    submitCheckout($event, 'ana@exemplo.com', 2)
        ->assertConflict()
        ->assertExactJson([
            'error' => 'conflict',
            'message' => 'Alta concorrência no momento. Tente novamente.',
        ]);

    expect($event->refresh()->remaining_tickets)->toBe(100)
        ->and(Order::count())->toBe(0);
})->with([
    'lock timeout maps to conflict' => [1205, 'Lock wait timeout exceeded; try restarting transaction'],
    'deadlock maps to conflict' => [1213, 'Deadlock found when trying to get lock; try restarting transaction'],
]);
