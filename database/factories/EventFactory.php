<?php

namespace Database\Factories;

use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'price' => 15000,
            'total_tickets' => 100,
            'remaining_tickets' => 100,
        ];
    }

    /**
     * Indicate that the event has no tickets left.
     */
    public function soldOut(): static
    {
        return $this->state(fn (array $attributes) => [
            'remaining_tickets' => 0,
        ]);
    }

    /**
     * Indicate that the event has the given number of tickets, all still available.
     */
    public function withStock(int $tickets): static
    {
        return $this->state(fn (array $attributes) => [
            'total_tickets' => $tickets,
            'remaining_tickets' => $tickets,
        ]);
    }
}
