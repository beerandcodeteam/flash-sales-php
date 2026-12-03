<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;

class AlreadyPurchasedException extends Exception implements ShouldntReport
{
    /**
     * Render the exception as a 409 JSON response.
     */
    public function render(): JsonResponse
    {
        return response()->json([
            'error' => 'already_purchased',
            'message' => 'Cada e-mail pode comprar uma única vez por evento.',
        ], 409);
    }
}
