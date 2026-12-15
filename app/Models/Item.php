<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Item extends Model
{
    use HasFactory;

    public const COMMON_UNITS = ['rim', 'pcs', 'box', 'pack', 'lusin', 'botol', 'roll', 'buku'];

    /**
     * current_stock intentionally excluded to prevent mass-assignment bypass;
     * stock changes must go through StockLedgerService.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'unit',
        'min_stock',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'min_stock' => 'integer',
            'current_stock' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereColumn('current_stock', '<', 'min_stock');
    }

    public function isOutOfStock(): bool
    {
        return $this->current_stock === 0;
    }

    public function isLowStock(): bool
    {
        return $this->current_stock < $this->min_stock;
    }

    public function stockStatus(): string
    {
        if ($this->current_stock === 0) {
            return 'out_of_stock';
        }

        if ($this->current_stock < $this->min_stock) {
            return 'low_stock';
        }

        return 'safe';
    }

    public function stockStatusLabel(): string
    {
        return match ($this->stockStatus()) {
            'out_of_stock' => 'Habis',
            'low_stock' => 'Di Bawah Minimum',
            default => 'Aman',
        };
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(StockTransaction::class);
    }

    public function opnames(): HasMany
    {
        return $this->hasMany(StockOpname::class);
    }
}
