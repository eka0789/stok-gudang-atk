<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Item;
use App\Models\StockTransaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class MonthlyRecapService
{
    /**
     * @return array{
     *     year: int,
     *     month: int,
     *     month_label: string,
     *     start_date: string,
     *     end_date: string,
     *     rows: list<array{
     *         id: int,
     *         code: string,
     *         name: string,
     *         unit: string,
     *         min_stock: int,
     *         is_active: bool,
     *         opening_balance: int,
     *         total_in: int,
     *         total_out: int,
     *         regular_in: int,
     *         adjustment_in: int,
     *         regular_out: int,
     *         adjustment_out: int,
     *         closing_balance: int
     *     }>,
     *     totals: array{
     *         opening_balance: int,
     *         total_in: int,
     *         total_out: int,
     *         closing_balance: int
     *     }
     * }
     */
    public function generate(int $year, int $month, ?string $search = null): array
    {
        $periodStart = Carbon::create($year, $month, 1)->startOfMonth();
        $periodEnd = $periodStart->copy()->endOfMonth();

        $startDate = $periodStart->toDateString();
        $endDate = $periodEnd->toDateString();

        $cleanSearch = $search !== null ? trim($search) : '';

        $aggregates = DB::table('stock_transactions as st')
            ->selectRaw('st.item_id')
            ->selectRaw('COALESCE(SUM(CASE WHEN DATE(st.transaction_date) < ? THEN st.signed_quantity ELSE 0 END), 0) as opening_balance', [$startDate])
            ->selectRaw('COALESCE(SUM(CASE WHEN DATE(st.transaction_date) >= ? AND DATE(st.transaction_date) <= ? AND st.direction = ? THEN st.quantity ELSE 0 END), 0) as total_in', [$startDate, $endDate, StockTransaction::DIRECTION_IN])
            ->selectRaw('COALESCE(SUM(CASE WHEN DATE(st.transaction_date) >= ? AND DATE(st.transaction_date) <= ? AND st.direction = ? THEN st.quantity ELSE 0 END), 0) as total_out', [$startDate, $endDate, StockTransaction::DIRECTION_OUT])
            ->selectRaw('COALESCE(SUM(CASE WHEN DATE(st.transaction_date) >= ? AND DATE(st.transaction_date) <= ? AND st.type = ? THEN st.quantity ELSE 0 END), 0) as regular_in', [$startDate, $endDate, StockTransaction::TYPE_IN])
            ->selectRaw('COALESCE(SUM(CASE WHEN DATE(st.transaction_date) >= ? AND DATE(st.transaction_date) <= ? AND st.type IN (?, ?) THEN st.quantity ELSE 0 END), 0) as adjustment_in', [$startDate, $endDate, StockTransaction::TYPE_CORRECTION_IN, StockTransaction::TYPE_OPNAME_IN])
            ->selectRaw('COALESCE(SUM(CASE WHEN DATE(st.transaction_date) >= ? AND DATE(st.transaction_date) <= ? AND st.type = ? THEN st.quantity ELSE 0 END), 0) as regular_out', [$startDate, $endDate, StockTransaction::TYPE_OUT])
            ->selectRaw('COALESCE(SUM(CASE WHEN DATE(st.transaction_date) >= ? AND DATE(st.transaction_date) <= ? AND st.type IN (?, ?) THEN st.quantity ELSE 0 END), 0) as adjustment_out', [$startDate, $endDate, StockTransaction::TYPE_CORRECTION_OUT, StockTransaction::TYPE_OPNAME_OUT])
            ->groupBy('st.item_id')
            ->get()
            ->keyBy('item_id');

        $items = Item::query()
            ->when($cleanSearch !== '', function ($query) use ($cleanSearch): void {
                $query->where(function ($sub) use ($cleanSearch): void {
                    $sub->where('code', 'like', "%{$cleanSearch}%")
                        ->orWhere('name', 'like', "%{$cleanSearch}%");
                });
            })
            ->orderBy('name')
            ->get();

        $rows = [];
        $totals = [
            'opening_balance' => 0,
            'total_in' => 0,
            'total_out' => 0,
            'closing_balance' => 0,
        ];

        foreach ($items as $item) {
            $agg = $aggregates->get($item->id);
            $opening = (int) ($agg->opening_balance ?? 0);
            $totalIn = (int) ($agg->total_in ?? 0);
            $totalOut = (int) ($agg->total_out ?? 0);
            $closing = $opening + $totalIn - $totalOut;

            if (! $item->is_active && $opening === 0 && $totalIn === 0 && $totalOut === 0) {
                continue;
            }

            $rows[] = [
                'id' => $item->id,
                'code' => $item->code,
                'name' => $item->name,
                'unit' => $item->unit,
                'min_stock' => (int) $item->min_stock,
                'is_active' => (bool) $item->is_active,
                'opening_balance' => $opening,
                'total_in' => $totalIn,
                'total_out' => $totalOut,
                'regular_in' => (int) ($agg->regular_in ?? 0),
                'adjustment_in' => (int) ($agg->adjustment_in ?? 0),
                'regular_out' => (int) ($agg->regular_out ?? 0),
                'adjustment_out' => (int) ($agg->adjustment_out ?? 0),
                'closing_balance' => $closing,
            ];

            $totals['opening_balance'] += $opening;
            $totals['total_in'] += $totalIn;
            $totals['total_out'] += $totalOut;
            $totals['closing_balance'] += $closing;
        }

        return [
            'year' => $year,
            'month' => $month,
            'month_label' => self::indonesianMonthName($month).' '.$year,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'rows' => $rows,
            'totals' => $totals,
        ];
    }

    public static function indonesianMonthName(int $month): string
    {
        return match ($month) {
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
            default => (string) $month,
        };
    }
}
