<?php

namespace App\Http\Requests\Finance;

use App\Models\FinanceCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class FinanceCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canManageFinance() === true;
    }

    public function rules(): array
    {
        /** @var FinanceCategory|null $category */
        $category = $this->route('category');
        $type = (string) $this->input('type');

        return [
            'code' => [
                'required',
                'string',
                'max:40',
                'alpha_dash',
                Rule::unique('finance_categories', 'code')->ignore($category?->id),
            ],
            'slug' => [
                'required',
                'string',
                'max:80',
                'alpha_dash',
                Rule::unique('finance_categories', 'slug')->ignore($category?->id),
            ],
            'name' => [
                'required',
                'string',
                'min:2',
                'max:100',
                Rule::unique('finance_categories', 'name')
                    ->where(fn ($query) => $query->where('type', $type))
                    ->ignore($category?->id),
            ],
            'type' => ['required', Rule::in(FinanceCategory::TYPES)],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        /** @var FinanceCategory|null $category */
        $category = $this->route('category');
        $type = strtolower(trim((string) $this->input('type', $category?->type ?? '')));
        $name = trim((string) $this->input('name', ''));

        $rawCode = trim((string) $this->input('code', ''));
        if ($rawCode === '') {
            if ($category) {
                $rawCode = $category->code;
            } else {
                $prefix = $type === 'expense' ? 'EXP-' : 'INC-';
                $rawCode = Str::limit($prefix.strtoupper(Str::slug($name, '-')), 40, '');
            }
        } else {
            $rawCode = strtoupper($rawCode);
        }

        $rawSlug = trim((string) $this->input('slug', ''));
        if ($rawSlug === '') {
            $rawSlug = $category
                ? $category->slug
                : Str::limit(Str::slug($type.'-'.$name), 80, '');
        } else {
            $rawSlug = Str::slug($rawSlug);
        }

        $this->merge([
            'type' => $type,
            'name' => $name,
            'code' => $rawCode,
            'slug' => $rawSlug,
            'is_active' => $this->has('is_active')
                ? $this->boolean('is_active')
                : ($category?->is_active ?? true),
        ]);
    }
}
