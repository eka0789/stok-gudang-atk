<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Stock\StoreCorrectionRequest;
use App\Models\Item;
use App\Models\StockTransaction;
use App\Models\User;
use App\Services\StockLedgerService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StockTransactionController extends Controller
{
    public function __construct(
        private readonly StockLedgerService $stockLedgerService,
    ) {
    }

    public function index(Request $request): View
    {
        $filters = [
            'item_id' => $request->string('item_id')->toString(),
            'type' => $request->string('type')->toString(),
            'user_id' => $request->string('user_id')->toString(),
            'date_from' => $request->string('date_from')->toString(),
            'date_to' => $request->string('date_to')->toString(),
            'search' => trim($request->string('search')->toString()),
        ];

        $transactions = StockTransaction::query()
            ->with(['item', 'user', 'referenceTransaction', 'stockOpname'])
            ->when($filters['item_id'] !== '', fn (Builder $q) => $q->where('item_id', $filters['item_id']))
            ->when($filters['type'] !== '', fn (Builder $q) => $q->where('type', $filters['type']))
            ->when($filters['user_id'] !== '', fn (Builder $q) => $q->where('user_id', $filters['user_id']))
            ->when($filters['date_from'] !== '', fn (Builder $q) => $q->whereDate('transaction_date', '>=', $filters['date_from']))
            ->when($filters['date_to'] !== '', fn (Builder $q) => $q->whereDate('transaction_date', '<=', $filters['date_to']))
            ->when($filters['search'] !== '', function (Builder $q) use ($filters): void {
                $search = $filters['search'];
                $q->where(function (Builder $sub) use ($search): void {
                    $sub->where('transaction_code', 'like', "%{$search}%")
                        ->orWhere('supplier_name', 'like', "%{$search}%")
                        ->orWhere('destination', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%")
                        ->orWhereHas('item', fn (Builder $iq) => $iq->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $items = Item::query()->orderBy('name')->get(['id', 'code', 'name']);
        $users = User::query()->orderBy('name')->get(['id', 'name', 'role']);

        $typeOptions = [
            StockTransaction::TYPE_IN => 'Barang Masuk',
            StockTransaction::TYPE_OUT => 'Barang Keluar',
            StockTransaction::TYPE_CORRECTION_IN => 'Koreksi (+)',
            StockTransaction::TYPE_CORRECTION_OUT => 'Koreksi (-)',
            StockTransaction::TYPE_OPNAME_IN => 'Opname (+)',
            StockTransaction::TYPE_OPNAME_OUT => 'Opname (-)',
        ];

        return view('transactions.index', compact('transactions', 'items', 'users', 'filters', 'typeOptions'));
    }

    public function createCorrection(StockTransaction $transaction): View
    {
        $transaction->load(['item', 'user', 'referenceTransaction', 'corrections.user']);

        return view('transactions.correction', [
            'transaction' => $transaction,
            'idempotencyKey' => (string) Str::uuid(),
            'today' => now()->toDateString(),
        ]);
    }

    public function storeCorrection(StoreCorrectionRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $result = $this->stockLedgerService->recordCorrection($request->validated(), $user);

        $tx = $result->transaction->loadMissing('item');

        if ($result->wasDuplicate) {
            return redirect()
                ->route('transactions.index')
                ->with('status', sprintf(
                    'Pengiriman ulang terdeteksi: koreksi %s sudah tercatat sebelumnya.',
                    $tx->transaction_code,
                ));
        }

        return redirect()
            ->route('items.show', $tx->item_id)
            ->with('status', sprintf(
                'Transaksi koreksi %s (%s %d %s) berhasil dicatat. Saldo %s saat ini: %d %s.',
                $tx->transaction_code,
                $tx->direction === StockTransaction::DIRECTION_IN ? '+' : '-',
                $tx->quantity,
                $tx->item->unit,
                $tx->item->name,
                $result->newCurrentStock,
                $tx->item->unit,
            ));
    }
}
