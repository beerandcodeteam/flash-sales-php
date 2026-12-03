<?php

namespace App\Actions;

use App\Models\Event;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

class ResetEvent
{
    /**
     * The single flash sale event reset between benchmark rounds.
     */
    public const int EVENT_ID = 1;

    /**
     * Reset the flash sale event: delete every order, restore the stock to the given total
     * and set the payment latency for the round (null falls back to the configured default).
     *
     * Orders are removed with DELETE (not TRUNCATE, which implicitly commits on MySQL)
     * so the whole reset stays atomic while holding the event row lock.
     */
    public function handle(int $totalTickets, ?int $paymentLatencyMs = null): Event
    {
        return DB::transaction(function () use ($totalTickets, $paymentLatencyMs): Event {
            $event = Event::query()->lockForUpdate()->findOrFail(self::EVENT_ID);

            Order::query()->delete();

            $event->update([
                'total_tickets' => $totalTickets,
                'remaining_tickets' => $totalTickets,
                'payment_latency_ms' => $paymentLatencyMs,
            ]);

            return $event;
        });
    }
}
