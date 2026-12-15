<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\StockTransaction;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $monthStart = now()->startOfMonth()->toDateString();
        $today = now()->toDateString();

        $totalActiveItems = Item::query()->active()->count();
        $outOfStockCount = Item::query()->active()->where('current_stock', 0)->count();
        $lowStockItems = Item::query()
            ->active()
            ->lowStock()
            ->orderByRaw('CASE WHEN current_stock = 0 THEN 0 ELSE 1 END')
            ->orderByRaw('(min_stock - current_stock) DESC')
            ->orderBy('name')
            ->get();

        $monthlyIn = (int) StockTransaction::query()
            ->whereDate('transaction_date', '>=', $monthStart)
            ->whereDate('transaction_date', '<=', $today)
            ->where('direction', StockTransaction::DIRECTION_IN)
            ->sum('quantity');

        $monthlyOut = (int) StockTransaction::query()
            ->whereDate('transaction_date', '>=', $monthStart)
            ->whereDate('transaction_date', '<=', $today)
            ->where('direction', StockTransaction::DIRECTION_OUT)
            ->sum('quantity');

        $monthlyTxCount = StockTransaction::query()
            ->whereDate('transaction_date', '>=', $monthStart)
            ->whereDate('transaction_date', '<=', $today)
            ->count();

        $recentTransactions = StockTransaction::query()
            ->with(['item', 'user'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        $monthLabel = Carbon::now()->locale('id')->translatedFormat('F Y');

        return view('dashboard', [
            'totalActiveItems' => $totalActiveItems,
            'lowStockCount' => $lowStockItems->count(),
            'outOfStockCount' => $outOfStockCount,
            'lowStockItems' => $lowStockItems,
            'monthlyIn' => $monthlyIn,
            'monthlyOut' => $monthlyOut,
            'monthlyTxCount' => $monthlyTxCount,
            'recentTransactions' => $recentTransactions,
            'monthLabel' => $monthLabel,
        ]);
    }
}
