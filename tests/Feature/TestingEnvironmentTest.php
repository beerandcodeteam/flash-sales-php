<?php

use Illuminate\Support\Facades\DB;

test('uses mysql connection', function () {
    expect(DB::connection()->getDriverName())->toBe('mysql')
        ->and(DB::connection()->getDatabaseName())->toBe('flashsalesphp_testing');
});

test('disables payment latency in tests', function () {
    expect(config('flashsale.payment_latency_ms'))->toBe(0);
});
