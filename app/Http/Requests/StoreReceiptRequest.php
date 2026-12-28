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

    protected function prepareForValidation(): void
    {
        if ((in_array($this->input('type'), ['Persediaan', 'Kasbon Barang'], true) || ($this->input('type') === 'Pembelian' && $this->boolean('has_goods', true))) && ! $this->has('items') && $this->filled('item')) {
            $this->merge(['items' => [[
                'name' => $this->input('item'),
                'quantity' => $this->input('quantity'),
                'unit' => $this->input('unit'),
                'subtotal' => $this->input('amount', 0) ?? 0,
            ]]]);
        }
    }

    public function rules(): array
    {
        $hasItems = in_array($this->input('type'), ['Persediaan', 'Kasbon Barang'], true) || ($this->input('type') === 'Pembelian' && $this->boolean('has_goods', true));

        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'source' => ['nullable', Rule::in(['scan'])],
            'type' => ['required', Rule::in(Receipt::TYPES)],
            'party' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:255'],
            'has_goods' => ['sometimes', 'boolean'],
            'amount' => [Rule::requiredIf(fn () => in_array($this->input('type'), ['Pemasukan', 'Pengeluaran', 'Kasbon'], true) || ($this->input('type') === 'Pembelian' && ! $this->boolean('has_goods', true))), 'nullable', 'integer', 'min:0', 'max:999999999999'],
            'paid' => ['sometimes', 'boolean'],
            'financial_recorded' => ['sometimes', 'boolean'],
            'items' => [Rule::excludeIf(! $hasItems), Rule::requiredIf($hasItems), 'nullable', 'array', 'min:1', 'max:100'],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'items.*.unit' => [Rule::requiredIf($this->input('type') !== 'Kasbon Barang'), 'nullable', 'string', 'max:32'],
            'items.*.subtotal' => [Rule::requiredIf(in_array($this->input('type'), ['Pembelian', 'Kasbon Barang'], true)), 'nullable', 'integer', 'min:0', 'max:9999999999'],
            'quantity' => [Rule::requiredIf($this->input('type') === 'Panen' && ! $this->filled('ocr_lines')), 'nullable', 'numeric', 'gt:0', 'max:999999999999'],
            'unit' => [Rule::requiredIf($this->input('type') === 'Panen' && ! $this->filled('ocr_lines')), 'nullable', 'string', 'max:32'],
            'block' => [Rule::requiredIf($this->input('type') === 'Panen' && ! $this->filled('ocr_lines')), 'nullable', 'string', 'max:64'],
            'movement' => ['required_if:type,Persediaan', 'nullable', Rule::in(['in', 'out'])],
            'photo' => ['nullable', 'image', 'max:5120'],
            'ocr_lines' => ['nullable', 'array', 'max:100'],
            'ocr_lines.*.description' => ['required', 'string', 'max:255'],
            'ocr_lines.*.amount' => ['required', 'integer', 'min:0', 'max:9999999999'],
            'ocr_lines.*.note' => ['nullable', 'string', 'max:255'],
            'ocr_lines.*.quantity' => ['nullable', 'numeric', 'gt:0', 'max:999999999999'],
            'ocr_lines.*.unit' => ['nullable', 'string', 'max:32'],
            'ocr_lines.*.block' => ['nullable', 'string', 'max:64'],
        ];
    }
}
