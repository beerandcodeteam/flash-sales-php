<?php

use App\Exceptions\AlreadyPurchasedException;
use App\Exceptions\CheckoutConflictException;
use App\Exceptions\SoldOutException;
use Illuminate\Contracts\Debug\ExceptionHandler;

test('business exceptions are not reported', function (string $exceptionClass) {
    expect(app(ExceptionHandler::class)->shouldReport(new $exceptionClass))->toBeFalse();
})->with([
    SoldOutException::class,
    AlreadyPurchasedException::class,
    CheckoutConflictException::class,
]);
