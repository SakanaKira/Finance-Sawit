<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReadReceiptOcrRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'photo' => ['required', 'file', 'mimes:jpeg,png,webp', 'max:5120'],
            'full_photo' => ['nullable', 'file', 'mimes:jpeg,png,webp', 'max:5120'],
        ];
    }
}
