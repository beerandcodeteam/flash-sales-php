<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;

class SoldOutException extends Exception implements ShouldntReport
{
    /**
     * Render the exception as a 409 JSON response.
     */
    public function render(): JsonResponse
    {
        return response()->json([
            'error' => 'sold_out',
            'message' => 'Não há estoque suficiente para essa quantidade.',
        ], 409);
    }
}
