<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ResetEventRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'total_tickets' => ['bail', 'nullable', 'integer:strict', 'min:1'],
            'payment_latency_ms' => ['bail', 'nullable', 'integer:strict', 'min:0', 'max:10000'],
        ];
    }

    /**
     * Get the requested ticket total, falling back to the configured default.
     */
    public function totalTickets(): int
    {
        $totalTickets = $this->validated('total_tickets');

        return is_int($totalTickets) ? $totalTickets : (int) config('flashsale.event.total_tickets');
    }

    /**
     * Get the requested payment latency, or null to use the configured default.
     */
    public function paymentLatencyMs(): ?int
    {
        $latency = $this->validated('payment_latency_ms');

        return is_int($latency) ? $latency : null;
    }
}
