<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'email' => mb_strtolower(fake()->unique()->safeEmail()),
            'quantity' => fake()->numberBetween(1, 4),
            'total_price' => fn (array $attributes): int => $attributes['quantity'] * Event::query()->whereKey($attributes['event_id'])->firstOrFail()->price,
        ];
    }
}
