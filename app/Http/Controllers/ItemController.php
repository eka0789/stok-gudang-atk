<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Item\StoreItemRequest;
use App\Http\Requests\Item\UpdateItemRequest;
use App\Models\Item;
use App\Models\User;
use App\Services\ItemService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ItemController extends Controller
{
    public function __construct(
        private readonly ItemService $itemService,
    ) {
    }

    public function index(Request $request): View
    {
        $filters = [
            'search' => $request->string('search')->toString(),
            'status' => $request->string('status')->toString(),
        ];

        $items = $this->itemService->paginate($filters);

        $summary = [
            'total_active' => Item::query()->active()->count(),
            'low_stock' => Item::query()->active()->lowStock()->count(),
            'out_of_stock' => Item::query()->active()->where('current_stock', 0)->count(),
        ];

        return view('items.index', compact('items', 'filters', 'summary'));
    }

    public function create(): View
    {
        return view('items.create', [
            'commonUnits' => Item::COMMON_UNITS,
        ]);
    }

    public function store(StoreItemRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $item = $this->itemService->create($request->validated(), $user);

        return redirect()
            ->route('items.show', $item)
            ->with('status', sprintf('Barang "%s" (%s) berhasil ditambahkan.', $item->name, $item->code));
    }

    public function show(Item $item): View
    {
        $chronologicalTransactions = $item->transactions()
            ->with(['user', 'referenceTransaction'])
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        $running = 0;
        $ledgerRows = [];

        foreach ($chronologicalTransactions as $transaction) {
            $running += $transaction->signed_quantity;
            $ledgerRows[] = [
                'transaction' => $transaction,
                'running_balance' => $running,
            ];
        }

        $ledgerRows = array_reverse($ledgerRows);

        return view('items.show', compact('item', 'ledgerRows'));
    }

    public function edit(Item $item): View
    {
        return view('items.edit', [
            'item' => $item,
            'commonUnits' => Item::COMMON_UNITS,
        ]);
    }

    public function update(UpdateItemRequest $request, Item $item): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $updated = $this->itemService->update($item, $request->validated(), $user);

        return redirect()
            ->route('items.show', $updated)
            ->with('status', sprintf('Data barang "%s" berhasil diperbarui.', $updated->name));
    }

    public function toggleActive(Request $request, Item $item): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $updated = $this->itemService->toggleActive($item, $user);

        return redirect()
            ->route('items.index')
            ->with('status', sprintf(
                'Barang "%s" berhasil %s.',
                $updated->name,
                $updated->is_active ? 'diaktifkan' : 'dinonaktifkan',
            ));
    }
}
