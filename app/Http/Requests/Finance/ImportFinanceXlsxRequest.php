<?php

namespace App\Http\Requests\Finance;

use App\Services\Finance\XlsxWorkbookReader;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class ImportFinanceXlsxRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canManageFinance() === true;
    }

    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'max:5120',
                'extensions:xlsx',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! $value instanceof UploadedFile) {
                        $fail('File .xlsx wajib diunggah.');

                        return;
                    }

                    $path = $value->getRealPath();
                    if (! is_string($path) || ! is_readable($path)) {
                        $fail('File .xlsx tidak dapat dibaca.');

                        return;
                    }

                    try {
                        app(XlsxWorkbookReader::class)->assertValidZipArchiveFile($path);
                    } catch (ValidationException $e) {
                        $message = $e->validator->errors()->first('file') ?: 'File .xlsx tidak valid.';
                        $fail($message);
                    }
                },
            ],
        ];
    }
}
