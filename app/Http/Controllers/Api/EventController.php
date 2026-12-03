<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EventResource;
use App\Models\Event;

class EventController extends Controller
{
    /**
     * Display the event with its current stock.
     */
    public function show(Event $event): EventResource
    {
        return new EventResource($event);
    }
}
