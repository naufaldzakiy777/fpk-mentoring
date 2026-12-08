<?php

namespace App\Http\Requests\Finance;

use App\Models\CashDuesPeriod;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class CashDuesPeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canManageFinance() === true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'period_date' => ['required', 'date_format:Y-m-d'],
            'due_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:period_date'],
            'amount' => [
                'required',
                'integer',
                'min:1',
                'max:100000000',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! preg_match('/^\d+$/', trim((string) $value))) {
                        $fail('Nominal kas wajib berupa bilangan bulat Rupiah.');
                    }
                },
            ],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('amount') || $this->input('amount') === null || $this->input('amount') === '') {
            $this->merge([
                'amount' => CashDuesPeriod::DEFAULT_AMOUNT,
            ]);
        }
    }
}
