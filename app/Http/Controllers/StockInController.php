<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Stock\StoreStockInRequest;
use App\Models\Item;
use App\Models\StockTransaction;
use App\Models\User;
use App\Services\StockLedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StockInController extends Controller
{
    public function __construct(
        private readonly StockLedgerService $stockLedgerService,
    ) {
    }

    public function index(): View
    {
        $items = Item::query()->active()->orderBy('name')->get();
        $recentStockIns = StockTransaction::query()
            ->with(['item', 'user'])
            ->where('type', StockTransaction::TYPE_IN)
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(12);

        return view('stock-in.index', [
            'items' => $items,
            'recentStockIns' => $recentStockIns,
            'idempotencyKey' => (string) Str::uuid(),
            'today' => now()->toDateString(),
        ]);
    }

    public function store(StoreStockInRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $result = $this->stockLedgerService->recordStockIn($request->validated(), $user);

        $item = $result->transaction->item;

        if ($result->wasDuplicate) {
            return redirect()
                ->route('stock-in.index')
                ->with('status', sprintf(
                    'Pengiriman ulang terdeteksi: transaksi %s (%s) sudah tersimpan sebelumnya. Tidak ada pencatatan ganda.',
                    $result->transaction->transaction_code,
                    $item->name,
                ));
        }

        return redirect()
            ->route('stock-in.index')
            ->with('status', sprintf(
                'Barang masuk %s berhasil dicatat (+%d %s %s). Saldo saat ini: %d %s.',
                $result->transaction->transaction_code,
                $result->transaction->quantity,
                $item->unit,
                $item->name,
                $result->newCurrentStock,
                $item->unit,
            ));
    }
}
