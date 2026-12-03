<?php

use Illuminate\Foundation\DevCommands;

test('dev server runs without reload so it honors php cli server workers', function () {
    $server = collect(DevCommands::commands())->firstWhere('name', 'server');

    expect($server)->not->toBeNull()
        ->and($server['command'])->toBe('php artisan serve --no-reload');
});
