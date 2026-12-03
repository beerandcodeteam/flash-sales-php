<?php

namespace App\Services;

class PaymentSimulator
{
    /**
     * Simulate a payment gateway round trip by waiting the configured latency.
     */
    public function charge(int $amountInCents): void
    {
        $latencyInMilliseconds = (int) config('flashsale.payment_latency_ms');

        if ($latencyInMilliseconds <= 0) {
            return;
        }

        usleep($latencyInMilliseconds * 1000);
    }
}
