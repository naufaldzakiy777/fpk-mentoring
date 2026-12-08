<?php

namespace App\Http\Requests\Finance;

use App\Models\FinanceCategory;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreFinanceEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canManageFinance() === true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['income', 'expense'])],
            'category_id' => ['required', 'integer', 'exists:finance_categories,id'],
            'amount' => [
                'required',
                'integer',
                'min:1',
                'max:100000000000',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! preg_match('/^\d+$/', trim((string) $value))) {
                        $fail('Nominal harus berupa bilangan bulat positif Rupiah.');
                    }
                },
            ],
            'entry_date' => ['required', 'date_format:Y-m-d'],
            'description' => ['required', 'string', 'min:3', 'max:500'],
            'receipt' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:4096',
                'dimensions:min_width=1,min_height=1,max_width=8000,max_height=8000',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! $value instanceof UploadedFile) {
                        return;
                    }

                    $path = $value->getRealPath();
                    if (! is_string($path) || ! is_readable($path)) {
                        $fail('File bukti nota tidak dapat dibaca.');

                        return;
                    }

                    $info = @getimagesize($path);
                    $mime = is_array($info) ? ($info['mime'] ?? null) : null;
                    if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                        $fail('File bukti nota harus berupa gambar JPG, PNG, atau WEBP yang valid.');

                        return;
                    }

                    $contents = file_get_contents($path);
                    if (is_string($contents) && preg_match('/<\?php|<\?=|<script|<svg/i', $contents) === 1) {
                        $fail('File bukti nota mengandung konten berbahaya dan ditolak.');
                    }
                },
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('category_id') || $validator->errors()->has('type')) {
                    return;
                }

                $category = FinanceCategory::find($this->input('category_id'));
                if (! $category || ! $category->is_active) {
                    $validator->errors()->add('category_id', 'Kategori keuangan tidak aktif.');

                    return;
                }

                if ($category->type !== $this->input('type')) {
                    $validator->errors()->add('category_id', 'Kategori tidak sesuai dengan tipe transaksi yang dipilih.');
                }
            },
        ];
    }
}
