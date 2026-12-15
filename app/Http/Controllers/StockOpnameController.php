<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Stock\StoreStockOpnameRequest;
use App\Models\Item;
use App\Models\StockOpname;
use App\Models\User;
use App\Services\StockLedgerService;
use App\Services\StockOpnameService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StockOpnameController extends Controller
{
    public function __construct(
        private readonly StockOpnameService $stockOpnameService,
        private readonly StockLedgerService $stockLedgerService,
    ) {
    }

    public function index(): View
    {
        $items = Item::query()->active()->orderBy('name')->get();
        $opnames = StockOpname::query()
            ->with(['item', 'user', 'transaction'])
            ->orderByDesc('opname_date')
            ->orderByDesc('id')
            ->paginate(12);

        return view('stock-opname.index', [
            'items' => $items,
            'opnames' => $opnames,
            'idempotencyKey' => (string) Str::uuid(),
            'today' => now()->toDateString(),
        ]);
    }

    public function store(StoreStockOpnameRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $result = $this->stockOpnameService->recordOpname($request->validated(), $user);

        $opname = $result->opname->loadMissing('item');

        if ($result->wasDuplicate) {
            return redirect()
                ->route('stock-opname.index')
                ->with('status', sprintf(
                    'Pengiriman ulang terdeteksi: stock opname %s sudah tercatat sebelumnya.',
                    $opname->opname_code,
                ));
        }

        if ($opname->difference === 0) {
            return redirect()
                ->route('stock-opname.index')
                ->with('status', sprintf(
                    'Stock opname %s untuk %s selesai dicatat. Hitung fisik sama dengan saldo sistem (%d %s), tidak ada selisih.',
                    $opname->opname_code,
                    $opname->item->name,
                    $opname->physical_stock,
                    $opname->item->unit,
                ));
        }

        return redirect()
            ->route('stock-opname.index')
            ->with('status', sprintf(
                'Stock opname %s berhasil dicatat (%+d %s untuk %s). Saldo saat ini: %d %s.',
                $opname->opname_code,
                $opname->difference,
                $opname->item->unit,
                $opname->item->name,
                $result->newCurrentStock,
                $opname->item->unit,
            ));
    }

    public function systemStock(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'item_id' => ['required', 'integer', 'exists:items,id'],
            'date' => ['required', 'date', 'before_or_equal:today'],
        ]);

        $item = Item::query()->findOrFail((int) $validated['item_id']);
        $systemStock = $this->stockLedgerService->computeBalanceAsOf($item->id, (string) $validated['date']);

        return response()->json([
            'item_id' => $item->id,
            'system_stock' => $systemStock,
            'unit' => $item->unit,
        ]);
    }
}
