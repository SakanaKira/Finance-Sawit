<?php

namespace App\Http\Requests;

use App\Models\Receipt;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'type' => ['required', Rule::in(Receipt::TYPES)],
            'party' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => [Rule::requiredIf(fn () => in_array($this->input('type'), ['Pemasukan', 'Pengeluaran', 'Kasbon', 'Pembelian'], true)), 'nullable', 'integer', 'min:0', 'max:999999999999'],
            'paid' => ['sometimes', 'boolean'],
            'item' => [Rule::requiredIf(fn () => in_array($this->input('type'), ['Pembelian', 'Persediaan'], true)), 'nullable', 'string', 'max:255'],
            'quantity' => [Rule::requiredIf(fn () => in_array($this->input('type'), ['Pembelian', 'Persediaan', 'Panen'], true)), 'nullable', 'numeric', 'gt:0', 'max:999999999999'],
            'unit' => [Rule::requiredIf(fn () => in_array($this->input('type'), ['Pembelian', 'Persediaan', 'Panen'], true)), 'nullable', 'string', 'max:32'],
            'block' => ['required_if:type,Panen', 'nullable', 'string', 'max:64'],
            'movement' => ['required_if:type,Persediaan', 'nullable', Rule::in(['in', 'out'])],
            'photo' => ['nullable', 'image', 'max:5120'],
        ];
    }
}
