<?php

use App\Models\Event;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\EventSeeder;

test('seeds the single event', function () {
    $this->seed(EventSeeder::class);

    $event = Event::findOrFail(1);

    expect($event->name)->toBe('Beer and Code Fest')
        ->and($event->price)->toBe(15000)
        ->and($event->total_tickets)->toBe(1000)
        ->and($event->remaining_tickets)->toBe(1000);
});

test('seed twice keeps one event', function () {
    $this->seed(EventSeeder::class);
    $this->seed(EventSeeder::class);

    expect(Event::count())->toBe(1)
        ->and(Event::sole()->id)->toBe(1);
});

test('seeder restores the event defaults when they drifted', function () {
    $this->seed(EventSeeder::class);

    Event::findOrFail(1)->update(['name' => 'Changed', 'remaining_tickets' => 3]);

    $this->seed(EventSeeder::class);

    $event = Event::findOrFail(1);

    expect(Event::count())->toBe(1)
        ->and($event->name)->toBe('Beer and Code Fest')
        ->and($event->remaining_tickets)->toBe(1000);
});

test('seeder uses the flashsale event config', function () {
    config()->set('flashsale.event', [
        'name' => 'Config Fest',
        'price' => 9900,
        'total_tickets' => 50,
    ]);

    $this->seed(EventSeeder::class);

    $event = Event::findOrFail(1);

    expect($event->name)->toBe('Config Fest')
        ->and($event->price)->toBe(9900)
        ->and($event->total_tickets)->toBe(50)
        ->and($event->remaining_tickets)->toBe(50);
});

test('database seeder seeds only the event', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(Event::count())->toBe(1)
        ->and(User::count())->toBe(0);
});
