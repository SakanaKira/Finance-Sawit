<?php

namespace App\Models;

use Database\Factories\ReceiptFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Receipt extends Model
{
    /** @use HasFactory<ReceiptFactory> */
    use HasFactory;

    public const TYPES = ['Pemasukan', 'Pengeluaran', 'Kasbon', 'Pembelian', 'Panen', 'Persediaan'];

    protected $fillable = ['number', 'date', 'type', 'party', 'description', 'amount', 'paid', 'item', 'quantity', 'unit', 'block', 'movement', 'image_path'];

    protected $hidden = ['image_path'];

    protected $appends = ['image'];

    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d', 'amount' => 'integer', 'paid' => 'boolean', 'quantity' => 'decimal:3'];
    }

    public function getImageAttribute(): ?string
    {
        return $this->image_path ? route('receipts.image', $this) : null;
    }
}
