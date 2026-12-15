<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'action',
        'entity_type',
        'entity_id',
        'summary',
        'ip_address',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new \LogicException('Log audit bersifat permanen dan tidak dapat diubah.');
        });

        static::deleting(function (): void {
            throw new \LogicException('Log audit bersifat permanen dan tidak dapat dihapus.');
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actionLabel(): string
    {
        return match ($this->action) {
            'login_success' => 'Login Berhasil',
            'login_failed' => 'Login Gagal',
            'logout' => 'Logout',
            'item_created' => 'Tambah Barang',
            'item_updated' => 'Ubah Barang',
            'item_toggled' => 'Ubah Status Barang',
            'stock_in' => 'Barang Masuk',
            'stock_out' => 'Barang Keluar',
            'stock_correction' => 'Koreksi Stok',
            'stock_opname' => 'Stock Opname',
            'user_created' => 'Tambah Petugas',
            'user_toggled' => 'Ubah Status Petugas',
            'report_exported' => 'Ekspor Laporan',
            default => ucfirst(str_replace('_', ' ', $this->action)),
        };
    }
}
