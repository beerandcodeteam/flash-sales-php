<?php

use App\Models\Event;
use App\Models\Order;
use Database\Seeders\EventSeeder;

beforeEach(function () {
    $this->seed(EventSeeder::class);
});

test('rejects invalid payload', function (array $override, string $field) {
    $payload = array_merge(
        ['event_id' => 1, 'email' => 'ana@exemplo.com', 'quantity' => 2],
        $override,
    );
    $payload = array_filter($payload, fn (mixed $value): bool => $value !== '__missing__');

    $this->postJson(route('checkout'), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$field]);

    expect(Event::findOrFail(1)->remaining_tickets)->toBe(1000)
        ->and(Order::count())->toBe(0);
})->with([
    'email missing' => [['email' => '__missing__'], 'email'],
    'email incomplete' => [['email' => 'ana@'], 'email'],
    'email invalid' => [['email' => 'invalido'], 'email'],
    'quantity missing' => [['quantity' => '__missing__'], 'quantity'],
    'quantity zero' => [['quantity' => 0], 'quantity'],
    'quantity above max' => [['quantity' => 5], 'quantity'],
    'quantity negative' => [['quantity' => -1], 'quantity'],
    'quantity float' => [['quantity' => 2.5], 'quantity'],
    'quantity text' => [['quantity' => 'abc'], 'quantity'],
    'quantity numeric string' => [['quantity' => '2'], 'quantity'],
    'quantity boolean' => [['quantity' => true], 'quantity'],
    'event_id missing' => [['event_id' => '__missing__'], 'event_id'],
    'event_id unknown' => [['event_id' => 2], 'event_id'],
    'event_id numeric string' => [['event_id' => '1'], 'event_id'],
]);

test('validation envelope', function () {
    $this->postJson(route('checkout'), [])
        ->assertUnprocessable()
        ->assertJsonStructure(['error', 'message', 'errors' => ['event_id', 'email', 'quantity']])
        ->assertJsonPath('error', 'validation_failed');
});
