<?php

namespace App\Http\Requests\Finance;

use App\Models\FinanceEntry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FinanceReportFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canViewFinance() === true;
    }

    public function rules(): array
    {
        return [
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'type' => ['nullable', Rule::in(FinanceEntry::TYPES)],
            'category_id' => ['nullable', 'integer', 'exists:finance_categories,id'],
            'search' => ['nullable', 'string', 'max:120'],
        ];
    }
}
