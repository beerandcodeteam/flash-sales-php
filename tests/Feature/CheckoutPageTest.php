<?php

use App\Models\Event;
use Database\Seeders\EventSeeder;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->seed(EventSeeder::class);
});

test('checkout page renders', function () {
    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Checkout')
            ->where('event.id', 1)
            ->where('event.name', 'Beer and Code Fest')
            ->where('event.price', 15000)
            ->where('event.total_tickets', 1000)
            ->where('event.remaining_tickets', 1000)
        );
});

test('checkout page reflects current stock', function () {
    Event::findOrFail(1)->update(['total_tickets' => 100, 'remaining_tickets' => 37]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Checkout')
            ->where('event.total_tickets', 100)
            ->where('event.remaining_tickets', 37)
        );
});

test('checkout page is public', function () {
    $this->assertGuest()
        ->get('/')
        ->assertOk();
});
