<?php

namespace Database\Seeders;

use App\Models\Event;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class EventSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the single flash sale event (id 1) from the flashsale config, idempotently.
     */
    public function run(): void
    {
        /** @var array{name: string, price: int, total_tickets: int} $event */
        $event = config('flashsale.event');

        Event::unguarded(fn (): Event => Event::query()->updateOrCreate(
            ['id' => 1],
            [
                'name' => $event['name'],
                'price' => $event['price'],
                'total_tickets' => $event['total_tickets'],
                'remaining_tickets' => $event['total_tickets'],
            ],
        ));
    }
}
