<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\JsonResponse;

class EventStatsController extends Controller
{
    /**
     * Display the event's derived sales statistics.
     */
    public function __invoke(Event $event): JsonResponse
    {
        return response()->json([
            'event_id' => $event->id,
            'total_tickets' => $event->total_tickets,
            'sold_tickets' => $event->total_tickets - $event->remaining_tickets,
            'orders_count' => $event->orders()->count(),
            'remaining_tickets' => $event->remaining_tickets,
        ]);
    }
}
