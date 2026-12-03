<?php

use App\Models\Event;
use Database\Seeders\EventSeeder;

beforeEach(function () {
    $this->seed(EventSeeder::class);
});

test('shows event', function () {
    $this->getJson(route('events.show', 1))
        ->assertOk()
        ->assertExactJson([
            'id' => 1,
            'name' => 'Beer and Code Fest',
            'price' => 15000,
            'remaining_tickets' => 1000,
        ]);
});

test('reflects current stock', function () {
    Event::findOrFail(1)->update(['remaining_tickets' => 87]);

    $response = $this->getJson('/api/events/1')->assertOk();

    expect($response->json('remaining_tickets'))->toBe(87);
});

test('unknown event returns 404', function () {
    $this->get('/api/events/2')
        ->assertNotFound()
        ->assertHeader('Content-Type', 'application/json');
});
