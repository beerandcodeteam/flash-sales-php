<?php

use App\Services\PaymentSimulator;

test('payment waits configured latency', function () {
    config(['flashsale.payment_latency_ms' => 100]);

    $startedAt = hrtime(true);
    app(PaymentSimulator::class)->charge(30000);
    $elapsedMilliseconds = (hrtime(true) - $startedAt) / 1_000_000;

    expect($elapsedMilliseconds)->toBeGreaterThanOrEqual(100);
});

test('payment zero latency', function () {
    config(['flashsale.payment_latency_ms' => 0]);

    $startedAt = hrtime(true);
    app(PaymentSimulator::class)->charge(30000);
    $elapsedMilliseconds = (hrtime(true) - $startedAt) / 1_000_000;

    expect($elapsedMilliseconds)->toBeLessThan(20);
});

test('payment waits the given latency over the configured one', function () {
    config(['flashsale.payment_latency_ms' => 0]);

    $startedAt = hrtime(true);
    app(PaymentSimulator::class)->charge(30000, 100);
    $elapsedMilliseconds = (hrtime(true) - $startedAt) / 1_000_000;

    expect($elapsedMilliseconds)->toBeGreaterThanOrEqual(100);
});
