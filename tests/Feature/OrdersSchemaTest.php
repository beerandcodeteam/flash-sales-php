<?php

use App\Models\Event;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Insert a raw order row for the given event.
 */
function insertOrderRow(int $eventId, string $email): void
{
    DB::table('orders')->insert([
        'event_id' => $eventId,
        'email' => $email,
        'quantity' => 1,
        'total_price' => 15000,
    ]);
}

test('orders schema', function () {
    expect(Schema::hasColumns('orders', [
        'id', 'event_id', 'email', 'quantity', 'total_price', 'created_at', 'updated_at',
    ]))->toBeTrue();

    $uniqueIndex = collect(Schema::getIndexes('orders'))->firstWhere('name', 'orders_event_id_email_unique');

    expect($uniqueIndex)->not->toBeNull()
        ->and($uniqueIndex['unique'])->toBeTrue()
        ->and($uniqueIndex['columns'])->toBe(['event_id', 'email']);
});

test('orders unique email per event', function () {
    $event = Event::factory()->create();

    insertOrderRow($event->id, 'buyer@example.com');
    insertOrderRow($event->id, 'buyer@example.com');
})->throws(UniqueConstraintViolationException::class);

test('orders accept the same email on another event', function () {
    $event = Event::factory()->create();
    $otherEvent = Event::factory()->create();

    insertOrderRow($event->id, 'buyer@example.com');
    insertOrderRow($otherEvent->id, 'buyer@example.com');

    expect(DB::table('orders')->where('email', 'buyer@example.com')->count())->toBe(2);
});

test('orders restrict deleting an event that has orders', function () {
    $event = Event::factory()->create();

    insertOrderRow($event->id, 'buyer@example.com');

    DB::table('events')->where('id', $event->id)->delete();
})->throws(QueryException::class);
