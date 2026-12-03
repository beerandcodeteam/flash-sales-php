<?php

namespace App\Services;

class PaymentSimulator
{
    /**
     * Simulate a payment gateway round trip by waiting the given latency,
     * or the configured one when none is given.
     */
    public function charge(int $amountInCents, ?int $latencyInMilliseconds = null): void
    {
        $latencyInMilliseconds ??= (int) config('flashsale.payment_latency_ms');

        if ($latencyInMilliseconds <= 0) {
            return;
        }

        usleep($latencyInMilliseconds * 1000);
    }
}
