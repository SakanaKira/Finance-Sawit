<?php

namespace Database\Factories;

use App\Models\Receipt;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Receipt> */
class ReceiptFactory extends Factory
{
    public function definition(): array
    {
        return [
            'number' => 'NT-'.Str::ulid(),
            'date' => '2025-10-28',
            'type' => 'Pemasukan',
            'party' => fake()->company(),
            'description' => 'Penjualan TBS',
            'amount' => 42500000,
            'paid' => true,
        ];
    }
}
