<?php

namespace App\Actions;

use App\Exceptions\AlreadyPurchasedException;
use App\Exceptions\CheckoutConflictException;
use App\Exceptions\SoldOutException;
use App\Models\Event;
use App\Models\Order;
use App\Services\PaymentSimulator;
use Illuminate\Database\DeadlockException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Throwable;

class PurchaseTickets
{
    /**
     * MySQL error codes raised by lock contention: lock wait timeout and deadlock.
     *
     * @var list<int>
     */
    private const array LOCK_CONFLICT_ERROR_CODES = [1205, 1213];

    public function __construct(private PaymentSimulator $paymentSimulator) {}

    /**
     * Purchase tickets while holding the event row lock.
     *
     * Fixed flow: lock event → check stock → charge → decrement → create order.
     * The transaction runs a single attempt: lock conflicts become a 409, never a retry.
     *
     * @throws SoldOutException
     * @throws AlreadyPurchasedException
     * @throws CheckoutConflictException
     */
    public function handle(int $eventId, string $email, int $quantity): Order
    {
        try {
            return DB::transaction(function () use ($eventId, $email, $quantity): Order {
                $event = Event::query()->lockForUpdate()->findOrFail($eventId);

                if ($event->remaining_tickets < $quantity) {
                    throw new SoldOutException;
                }

                $totalPrice = $quantity * $event->price;

                $this->paymentSimulator->charge($totalPrice, $event->paymentLatencyInMilliseconds());

                $event->decrement('remaining_tickets', $quantity);

                return $event->orders()->create([
                    'email' => $email,
                    'quantity' => $quantity,
                    'total_price' => $totalPrice,
                ]);
            }, attempts: 1);
        } catch (UniqueConstraintViolationException) {
            throw new AlreadyPurchasedException;
        } catch (QueryException|DeadlockException $exception) {
            if ($this->isLockConflict($exception)) {
                throw new CheckoutConflictException;
            }

            throw $exception;
        }
    }

    /**
     * Determine if the failure was a lock wait timeout or a deadlock.
     *
     * A nested transaction wraps the original QueryException in a DeadlockException,
     * so the exception chain is walked until the query exception is found.
     */
    private function isLockConflict(Throwable $exception): bool
    {
        for ($current = $exception; $current !== null; $current = $current->getPrevious()) {
            if ($current instanceof QueryException) {
                return in_array((int) ($current->errorInfo[1] ?? 0), self::LOCK_CONFLICT_ERROR_CODES, true);
            }
        }

        return false;
    }
}
