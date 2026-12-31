<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class MasterData extends Model
{
    /** @use HasFactory<\Database\Factories\MasterDataFactory> */
    use HasFactory;

    public const CATEGORIES = ['Unit', 'Blok', 'Barang', 'Pihak'];

    protected const CATEGORY = null;

    public const CATEGORY_MODELS = [
        'Unit' => MasterUnit::class,
        'Blok' => MasterBlok::class,
        'Barang' => MasterBarang::class,
        'Pihak' => MasterPihak::class,
    ];

    protected $table = 'master_data';

    protected $fillable = ['category', 'name'];

    protected static function booted(): void
    {
        if (static::CATEGORY === null) {
            return;
        }

        static::addGlobalScope('category', function (Builder $query): void {
            $query->where('category', static::CATEGORY);
        });

        static::creating(function (MasterData $entry): void {
            $entry->category = static::CATEGORY;
        });
    }
}
