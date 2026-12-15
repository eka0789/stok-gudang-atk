<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Stock\StoreStockOutRequest;
use App\Models\Item;
use App\Models\StockTransaction;
use App\Models\User;
use App\Services\StockLedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StockOutController extends Controller
{
    public function __construct(
        private readonly StockLedgerService $stockLedgerService,
    ) {
    }

    public function index(): View
    {
        $items = Item::query()->active()->orderBy('name')->get();
        $recentStockOuts = StockTransaction::query()
            ->with(['item', 'user'])
            ->where('type', StockTransaction::TYPE_OUT)
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(12);

        return view('stock-out.index', [
            'items' => $items,
            'recentStockOuts' => $recentStockOuts,
            'idempotencyKey' => (string) Str::uuid(),
            'today' => now()->toDateString(),
        ]);
    }

    public function store(StoreStockOutRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $result = $this->stockLedgerService->recordStockOut($request->validated(), $user);

        $item = $result->transaction->item;

        if ($result->wasDuplicate) {
            return redirect()
                ->route('stock-out.index')
                ->with('status', sprintf(
                    'Pengiriman ulang terdeteksi: transaksi %s (%s) sudah tersimpan sebelumnya. Tidak ada pengurangan stok ganda.',
                    $result->transaction->transaction_code,
                    $item->name,
                ));
        }

        return redirect()
            ->route('stock-out.index')
            ->with('status', sprintf(
                'Barang keluar %s berhasil dicatat (-%d %s %s). Saldo saat ini: %d %s.',
                $result->transaction->transaction_code,
                $result->transaction->quantity,
                $item->unit,
                $item->name,
                $result->newCurrentStock,
                $item->unit,
            ));
    }
}
