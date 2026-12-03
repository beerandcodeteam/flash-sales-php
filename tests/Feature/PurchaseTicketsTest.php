<?php

use App\Actions\PurchaseTickets;
use App\Exceptions\AlreadyPurchasedException;
use App\Exceptions\CheckoutConflictException;
use App\Exceptions\SoldOutException;
use App\Models\Event;
use App\Models\Order;
use App\Services\PaymentSimulator;
use Illuminate\Database\QueryException;

test('purchase decrements stock and creates order', function () {
    $event = Event::factory()->withStock(100)->create();

    $order = app(PurchaseTickets::class)->handle($event->id, 'ana@exemplo.com', 2);

    expect($event->refresh()->remaining_tickets)->toBe(98)
        ->and(Order::count())->toBe(1)
        ->and($order->event_id)->toBe($event->id)
        ->and($order->email)->toBe('ana@exemplo.com')
        ->and($order->quantity)->toBe(2)
        ->and($order->total_price)->toBe(30000);
});

test('charges the order total', function () {
    $event = Event::factory()->withStock(100)->create();

    $this->mock(PaymentSimulator::class)
        ->shouldReceive('charge')->once()->with(45000, 0);

    app(PurchaseTickets::class)->handle($event->id, 'ana@exemplo.com', 3);
});

test('sold out does not charge', function () {
    $event = Event::factory()->create(['total_tickets' => 100, 'remaining_tickets' => 1]);

    $this->mock(PaymentSimulator::class)->shouldNotReceive('charge');

    expect(fn () => app(PurchaseTickets::class)->handle($event->id, 'ana@exemplo.com', 2))
        ->toThrow(SoldOutException::class);

    expect($event->refresh()->remaining_tickets)->toBe(1)
        ->and(Order::count())->toBe(0);
});

test('duplicate email maps to already purchased', function () {
    $event = Event::factory()->withStock(100)->create();
    $purchaseTickets = app(PurchaseTickets::class);
    $purchaseTickets->handle($event->id, 'ana@exemplo.com', 1);

    expect(fn () => $purchaseTickets->handle($event->id, 'ana@exemplo.com', 1))
        ->toThrow(AlreadyPurchasedException::class);

    expect($event->refresh()->remaining_tickets)->toBe(99)
        ->and(Order::count())->toBe(1);
});

test('lock conflict maps to conflict', function (int $mysqlErrorCode, string $driverMessage) {
    $event = Event::factory()->withStock(100)->create();

    $this->mock(PaymentSimulator::class)
        ->shouldReceive('charge')
        ->andThrow(lockConflictQueryException($mysqlErrorCode, $driverMessage));

    expect(fn () => app(PurchaseTickets::class)->handle($event->id, 'ana@exemplo.com', 2))
        ->toThrow(CheckoutConflictException::class);

    expect($event->refresh()->remaining_tickets)->toBe(100)
        ->and(Order::count())->toBe(0);
})->with([
    'lock timeout maps to conflict' => [1205, 'Lock wait timeout exceeded; try restarting transaction'],
    'deadlock maps to conflict' => [1213, 'Deadlock found when trying to get lock; try restarting transaction'],
]);

test('other query errors are not mapped', function () {
    $event = Event::factory()->withStock(100)->create();

    $this->mock(PaymentSimulator::class)
        ->shouldReceive('charge')
        ->andThrow(lockConflictQueryException(2006, 'MySQL server has gone away'));

    expect(fn () => app(PurchaseTickets::class)->handle($event->id, 'ana@exemplo.com', 2))
        ->toThrow(QueryException::class);
});
