<?php

namespace App\Http\Requests\Finance;

use Illuminate\Foundation\Http\FormRequest;

class CashDuesPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canManageFinance() === true;
    }

    public function rules(): array
    {
        return [
            'is_paid' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:255'],
            'reason' => ['nullable', 'string', 'max:300'],
            'paid_date' => ['nullable', 'date_format:Y-m-d'],
            'entry_date' => ['nullable', 'date_format:Y-m-d'],
        ];
    }
}
