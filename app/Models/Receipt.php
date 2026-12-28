<?php

namespace App\Models;

use Database\Factories\ReceiptFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Receipt extends Model
{
    /** @use HasFactory<ReceiptFactory> */
    use HasFactory;

    public const TYPES = ['Pemasukan', 'Pengeluaran', 'Kasbon', 'Pembelian', 'Panen', 'Persediaan', 'Kasbon Barang', 'Tanggungan'];

    public const FINANCE_ACCOUNTS = [
        'Pemasukan' => 'KM', 'Pengeluaran' => 'KP', 'Pembelian' => 'KP', 'Tanggungan' => 'KP',
        'Kasbon' => 'KK', 'Kasbon Barang' => 'KB', 'Panen' => 'KH',
    ];

    public const RECEIPT_CODES = [
        'Pembelian' => 'NB', 'Pemasukan' => 'NM', 'Kasbon' => 'NK',
        'Kasbon Barang' => 'NKB', 'Tanggungan' => 'NT',
    ];

    protected $fillable = ['number', 'finance_number', 'account_code', 'date', 'type', 'party', 'description', 'amount', 'paid', 'item', 'quantity', 'unit', 'block', 'movement', 'image_path', 'items', 'has_goods', 'financial_recorded', 'ocr_lines'];

    protected $hidden = ['image_path'];

    protected $appends = ['image'];

    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d', 'amount' => 'integer', 'paid' => 'boolean', 'quantity' => 'decimal:3', 'items' => 'array', 'ocr_lines' => 'array', 'has_goods' => 'boolean', 'financial_recorded' => 'boolean'];
    }

    public function getImageAttribute(): ?string
    {
        return $this->image_path ? route('receipts.image', $this) : null;
    }

    /** @return array<int, array<string, mixed>> */
    public function stockLines(): array
    {
        return $this->items ?: [['name' => $this->item, 'quantity' => $this->quantity, 'unit' => $this->unit, 'subtotal' => $this->amount]];
    }
}
