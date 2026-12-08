<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SessionCloseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->canManageAttendance();
    }

    public function rules(): array
    {
        return [
            'summary' => ['required', 'string', 'max:3000'],
            'documentation_photo' => ['nullable', 'image', 'max:4096'],
        ];
    }
}
