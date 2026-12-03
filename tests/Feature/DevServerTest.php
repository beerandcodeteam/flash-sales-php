<?php

use Illuminate\Foundation\DevCommands;

use function Illuminate\Support\php_binary;

test('dev server runs the bare php built-in server bound to app url', function () {
    $server = collect(DevCommands::commands())->firstWhere('name', 'server');

    $parsedUrl = parse_url((string) config('app.url'));

    expect($server)->not->toBeNull()
        ->and($server['command'])->toBe(sprintf(
            'cd %s && %s -S %s %s',
            escapeshellarg(public_path()),
            escapeshellarg(php_binary()),
            escapeshellarg("{$parsedUrl['host']}:{$parsedUrl['port']}"),
            escapeshellarg(base_path('vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')),
        ))
        ->and($server['command'])->not->toContain('artisan serve');
});

test('dev server script exists in the framework', function () {
    expect(base_path('vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'))->toBeFile();
});
