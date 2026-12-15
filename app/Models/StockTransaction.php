<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockTransaction extends Model
{
    public const TYPE_IN = 'in';

    public const TYPE_OUT = 'out';

    public const TYPE_CORRECTION_IN = 'correction_in';

    public const TYPE_CORRECTION_OUT = 'correction_out';

    public const TYPE_OPNAME_IN = 'opname_in';

    public const TYPE_OPNAME_OUT = 'opname_out';

    public const DIRECTION_IN = 'in';

    public const DIRECTION_OUT = 'out';

    public $timestamps = false;

    protected $fillable = [
        'transaction_code',
        'item_id',
        'user_id',
        'type',
        'direction',
        'quantity',
        'signed_quantity',
        'transaction_date',
        'supplier_name',
        'destination',
        'notes',
        'reference_transaction_id',
        'stock_opname_id',
        'idempotency_key',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'signed_quantity' => 'integer',
            'transaction_date' => 'date',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new \LogicException('Transaksi stok bersifat permanen dan tidak dapat diubah. Gunakan fitur Koreksi Transaksi.');
        });

        static::deleting(function (): void {
            throw new \LogicException('Transaksi stok bersifat permanen dan tidak dapat dihapus. Gunakan fitur Koreksi Transaksi.');
        });
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_IN => 'Barang Masuk',
            self::TYPE_OUT => 'Barang Keluar',
            self::TYPE_CORRECTION_IN => 'Koreksi (+)',
            self::TYPE_CORRECTION_OUT => 'Koreksi (-)',
            self::TYPE_OPNAME_IN => 'Opname (+)',
            self::TYPE_OPNAME_OUT => 'Opname (-)',
            default => ucfirst((string) $this->type),
        };
    }

    public function directionLabel(): string
    {
        return $this->direction === self::DIRECTION_IN ? 'Masuk' : 'Keluar';
    }

    public function partyLabel(): string
    {
        if ($this->supplier_name !== null && $this->supplier_name !== '') {
            return $this->supplier_name;
        }

        if ($this->destination !== null && $this->destination !== '') {
            return $this->destination;
        }

        if ($this->referenceTransaction) {
            return 'Ref: '.$this->referenceTransaction->transaction_code;
        }

        if ($this->stockOpname) {
            return 'Opname: '.$this->stockOpname->opname_code;
        }

        return '-';
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function referenceTransaction(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reference_transaction_id');
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(self::class, 'reference_transaction_id');
    }

    public function stockOpname(): BelongsTo
    {
        return $this->belongsTo(StockOpname::class, 'stock_opname_id');
    }
}
