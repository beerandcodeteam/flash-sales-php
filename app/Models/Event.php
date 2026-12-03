<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property int $price
 * @property int $total_tickets
 * @property int $remaining_tickets
 * @property int|null $payment_latency_ms
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['name', 'price', 'total_tickets', 'remaining_tickets', 'payment_latency_ms'])]
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    /**
     * Get the orders placed for the event.
     *
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * How long the simulated payment takes: the latency set by the benchmark reset,
     * or the configured default when the reset did not set one.
     */
    public function paymentLatencyInMilliseconds(): int
    {
        return $this->payment_latency_ms ?? (int) config('flashsale.payment_latency_ms');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'total_tickets' => 'integer',
            'remaining_tickets' => 'integer',
            'payment_latency_ms' => 'integer',
        ];
    }
}
