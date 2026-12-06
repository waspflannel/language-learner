<?php

namespace App\Http\Requests\Settings;

use App\Services\Credits\CreditLedger;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SpendCreditsRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(CreditLedger $ledger): array
    {
        // ponytail: balance is read before the write, not locked; fine for one user, lock the row if spends ever race.
        return [
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:'.number_format($ledger->balance($this->user()), 2, '.', '')],
            // API only, read by ReplayIdempotentRequest so a retried spend is not charged twice.
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'description.required' => 'Say what you are buying.',
            'amount.gt' => 'The amount has to be more than 0.',
            'amount.max' => 'That is more than your balance of :max credits.',
            'amount.decimal' => 'Use at most 2 decimals.',
        ];
    }
}
