<?php

namespace App\Http\Controllers\Api;

use App\Actions\ResetEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\ResetEventRequest;
use Illuminate\Http\JsonResponse;

class ResetController extends Controller
{
    /**
     * Reset the flash sale event for a new benchmark round.
     */
    public function __invoke(ResetEventRequest $request, ResetEvent $resetEvent): JsonResponse
    {
        $event = $resetEvent->handle($request->totalTickets(), $request->paymentLatencyMs());

        return response()->json([
            'event_id' => $event->id,
            'total_tickets' => $event->total_tickets,
            'remaining_tickets' => $event->remaining_tickets,
            'payment_latency_ms' => $event->paymentLatencyInMilliseconds(),
        ]);
    }
}
