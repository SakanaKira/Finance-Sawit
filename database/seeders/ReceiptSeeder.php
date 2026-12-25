<?php

namespace Database\Seeders;

use App\Models\Receipt;
use Illuminate\Database\Seeder;

class ReceiptSeeder extends Seeder
{
    public function run(): void
    {
        $entries = [
            ['Pemasukan', 'PT Nusantara Pangan', 'Penjualan TBS Blok A-12', 42500000, []],
            ['Pembelian', 'CV Tani Makmur', 'Pembelian pupuk NPK', 8750000, ['item' => 'Pupuk NPK', 'quantity' => 50, 'unit' => 'sak']],
            ['Kasbon', 'Mandor Budi Santoso', 'Kasbon tim panen', 1500000, []],
            ['Pengeluaran', 'PT Angkut Sejahtera', 'Biaya angkut TBS', 3200000, []],
            ['Pemasukan', 'PT Nusantara Pangan', 'Penjualan TBS Blok B-04', 36750000, []],
            ['Panen', 'Tim Panen A', 'Panen TBS', 0, ['quantity' => 25400, 'unit' => 'kg', 'block' => 'A-12']],
            ['Persediaan', 'Gudang utama', 'Pemakaian pupuk', 0, ['item' => 'Pupuk NPK', 'quantity' => 10, 'unit' => 'sak', 'movement' => 'out']],
        ];

        foreach ($entries as $index => [$type, $party, $description, $amount, $details]) {
            Receipt::firstOrCreate(['number' => 'DEMO-2025-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT)], [
                'date' => '2025-10-'.(28 - $index * 2),
                'type' => $type,
                'party' => $party,
                'description' => $description,
                'amount' => $amount,
                'paid' => true,
                ...$details,
            ]);
        }
    }
}
