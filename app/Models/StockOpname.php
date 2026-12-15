<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class StockOpname extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'opname_code',
        'item_id',
        'user_id',
        'opname_date',
        'system_stock',
        'physical_stock',
        'difference',
        'notes',
        'idempotency_key',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'opname_date' => 'date',
            'system_stock' => 'integer',
            'physical_stock' => 'integer',
            'difference' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new \LogicException('Data stock opname bersifat permanen dan tidak dapat diubah.');
        });

        static::deleting(function (): void {
            throw new \LogicException('Data stock opname bersifat permanen dan tidak dapat dihapus.');
        });
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transaction(): HasOne
    {
        return $this->hasOne(StockTransaction::class, 'stock_opname_id');
    }
}
