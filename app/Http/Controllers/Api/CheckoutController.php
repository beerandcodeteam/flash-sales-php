<?php

namespace App\Http\Controllers\Api;

use App\Actions\PurchaseTickets;
use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Http\Resources\OrderResource;
use Illuminate\Http\JsonResponse;

class CheckoutController extends Controller
{
    /**
     * Purchase tickets for the event.
     */
    public function __invoke(CheckoutRequest $request, PurchaseTickets $purchaseTickets): JsonResponse
    {
        $order = $purchaseTickets->handle(
            $request->integer('event_id'),
            $request->string('email')->toString(),
            $request->integer('quantity'),
        );

        return (new OrderResource($order))->response()->setStatusCode(201);
    }
}
