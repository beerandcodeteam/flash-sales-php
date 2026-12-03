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
     * Reset the flash sale event: delete every order and restore the stock to the given total.
     *
     * Orders are removed with DELETE (not TRUNCATE, which implicitly commits on MySQL)
     * so the whole reset stays atomic while holding the event row lock.
     */
    public function handle(int $totalTickets): Event
    {
        return DB::transaction(function () use ($totalTickets): Event {
            $event = Event::query()->lockForUpdate()->findOrFail(self::EVENT_ID);

            Order::query()->delete();

            $event->update([
                'total_tickets' => $totalTickets,
                'remaining_tickets' => $totalTickets,
            ]);

            return $event;
        });
    }
}
