<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'user_id' => $request->string('user_id')->toString(),
            'action' => $request->string('action')->toString(),
        ];

        $logs = AuditLog::query()
            ->with('user')
            ->when($filters['user_id'] !== '', fn (Builder $q) => $q->where('user_id', $filters['user_id']))
            ->when($filters['action'] !== '', fn (Builder $q) => $q->where('action', $filters['action']))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $users = User::query()->orderBy('name')->get(['id', 'name']);

        $actions = [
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
        ];

        return view('audit-logs.index', compact('logs', 'users', 'actions', 'filters'));
    }
}
