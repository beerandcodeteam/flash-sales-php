<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Inertia\Inertia;
use Inertia\Response;

class CheckoutPageController extends Controller
{
    /**
     * Identifier of the single flash sale event created by the seeder.
     */
    private const int FLASH_SALE_EVENT_ID = 1;

    /**
     * Render the public checkout page for the flash sale event.
     */
    public function __invoke(): Response
    {
        $event = Event::query()->findOrFail(self::FLASH_SALE_EVENT_ID);

        return Inertia::render('Checkout', [
            'event' => [
                'id' => $event->id,
                'name' => $event->name,
                'price' => $event->price,
                'total_tickets' => $event->total_tickets,
                'remaining_tickets' => $event->remaining_tickets,
            ],
        ]);
    }
}
