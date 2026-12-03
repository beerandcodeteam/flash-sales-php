<?php

/**
 * Load config/flashsale.php with an environment variable overridden (or removed when null),
 * restoring the original environment afterwards.
 *
 * @return array{payment_latency_ms: int, event: array{name: string, price: int, total_tickets: int}}
 */
function loadFlashSaleConfigWithEnv(string $variable, ?string $value): array
{
    $originalPutenv = getenv($variable);
    $originalEnv = $_ENV[$variable] ?? null;
    $originalServer = $_SERVER[$variable] ?? null;

    putenv($value === null ? $variable : "{$variable}={$value}");
    unset($_ENV[$variable], $_SERVER[$variable]);

    if ($value !== null) {
        $_ENV[$variable] = $_SERVER[$variable] = $value;
    }

    try {
        return require config_path('flashsale.php');
    } finally {
        putenv($originalPutenv === false ? $variable : "{$variable}={$originalPutenv}");
        unset($_ENV[$variable], $_SERVER[$variable]);

        if ($originalEnv !== null) {
            $_ENV[$variable] = $originalEnv;
        }

        if ($originalServer !== null) {
            $_SERVER[$variable] = $originalServer;
        }
    }
}

test('payment latency defaults to 50 ms when the variable is missing', function () {
    $config = loadFlashSaleConfigWithEnv('PAYMENT_LATENCY_MS', null);

    expect($config['payment_latency_ms'])->toBe(50);
});

test('payment latency accepts zero', function () {
    $config = loadFlashSaleConfigWithEnv('PAYMENT_LATENCY_MS', '0');

    expect($config['payment_latency_ms'])->toBe(0);
});

test('event defaults come from the flashsale config', function () {
    expect(config('flashsale.event'))->toBe([
        'name' => 'Beer and Code Fest',
        'price' => 15000,
        'total_tickets' => 1000,
    ])->and(config('flashsale.event.total_tickets'))->toBe(1000);
});
