<?php

use Database\Seeders\EventSeeder;

test('returns a successful response', function () {
    $this->seed(EventSeeder::class);

    $response = $this->get(route('home'));

    $response->assertOk();
});
