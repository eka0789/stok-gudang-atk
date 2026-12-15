<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLogService;
use App\Services\MonthlyRecapService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MonthlyRecapController extends Controller
{
    public function __construct(
        private readonly MonthlyRecapService $monthlyRecapService,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function index(Request $request): View
    {
        [$year, $month, $search] = $this->resolveFilters($request);

        $recap = $this->monthlyRecapService->generate($year, $month, $search);

        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $months[$m] = MonthlyRecapService::indonesianMonthName($m);
        }

        $currentYear = (int) now()->year;
        $years = range(max(2024, $currentYear - 3), $currentYear + 1);

        return view('reports.monthly-recap', compact('recap', 'months', 'years', 'search'));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        [$year, $month, $search] = $this->resolveFilters($request);

        $recap = $this->monthlyRecapService->generate($year, $month, $search);
        $filename = sprintf('rekap-stok-%04d-%02d.csv', $year, $month);

        /** @var User $user */
        $user = $request->user();
        $this->auditLogService->record(
            $user,
            'report_exported',
            sprintf('Mengunduh rekap bulanan %s (%s).', $recap['month_label'], $filename),
        );

        return response()->streamDownload(function () use ($recap): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM for clean Excel opening on Windows
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Kode Barang',
                'Nama Barang',
                'Satuan',
                'Saldo Awal',
                'Total Masuk',
                'Total Keluar',
                'Saldo Akhir',
                'Stok Minimum',
            ]);

            foreach ($recap['rows'] as $row) {
                fputcsv($handle, [
                    $row['code'],
                    $row['name'],
                    $row['unit'],
                    $row['opening_balance'],
                    $row['total_in'],
                    $row['total_out'],
                    $row['closing_balance'],
                    $row['min_stock'],
                ]);
            }

            fputcsv($handle, [
                'TOTAL',
                '',
                '',
                $recap['totals']['opening_balance'],
                $recap['totals']['total_in'],
                $recap['totals']['total_out'],
                $recap['totals']['closing_balance'],
                '',
            ]);

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{0: int, 1: int, 2: string}
     */
    private function resolveFilters(Request $request): array
    {
        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'min:2020', 'max:2035'],
            'month' => ['nullable', 'integer', 'min:1', 'max:12'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $year = (int) ($validated['year'] ?? now()->year);
        $month = (int) ($validated['month'] ?? now()->month);
        $search = trim((string) ($validated['search'] ?? ''));

        return [$year, $month, $search];
    }
}
