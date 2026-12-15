<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Item;
use App\Models\StockTransaction;
use App\Models\User;
use App\Services\StockLedgerService;
use Illuminate\Database\Seeder;

class StockTransactionSeeder extends Seeder
{
    public function run(): void
    {
        if (StockTransaction::query()->exists()) {
            return;
        }

        /** @var StockLedgerService $ledger */
        $ledger = app(StockLedgerService::class);

        $budi = User::query()->where('email', 'budi@tokoatk.id')->firstOrFail();
        $siti = User::query()->where('email', 'siti@tokoatk.id')->firstOrFail();
        $agus = User::query()->where('email', 'agus@tokoatk.id')->firstOrFail();

        $items = Item::query()->get()->keyBy('code');

        $prevMonthStart = now()->subMonthNoOverflow()->startOfMonth();
        $prevDate = fn (int $dayOffset): string => $prevMonthStart->copy()->addDays($dayOffset)->toDateString();

        $currMonthStart = now()->startOfMonth();
        $maxCurrOffset = max(0, now()->day - 1);
        $currDate = fn (int $dayOffset): string => $currMonthStart->copy()->addDays(min($dayOffset, $maxCurrOffset))->toDateString();

        // Month N-1 (Last month) transactions — establishes realistic opening balances for current month
        $lastMonthPlan = [
            ['ATK-001', 'in', 80, $prevDate(1), 'PT Sinar Dunia Makmur', 'Stok awal bulan lalu', $budi, 'seed-m1-001'],
            ['ATK-001', 'out', 45, $prevDate(10), 'Penjualan Grosir Kantor Pemda', 'Faktur #G-101', $siti, 'seed-m1-002'],
            ['ATK-002', 'in', 40, $prevDate(2), 'PT Sinar Dunia Makmur', 'Kiriman rutin awal bulan', $budi, 'seed-m1-003'],
            ['ATK-002', 'out', 22, $prevDate(14), 'Order SMP Negeri 2', 'Pengiriman paket sekolah', $agus, 'seed-m1-004'],
            ['ATK-003', 'in', 35, $prevDate(2), 'CV Sumber Alat Tulis', 'Stok awal pulpen', $siti, 'seed-m1-005'],
            ['ATK-003', 'out', 20, $prevDate(16), 'Penjualan Eceran & Toko Cabang', 'Rekap mingguan', $budi, 'seed-m1-006'],
            ['ATK-004', 'in', 30, $prevDate(3), 'CV Sumber Alat Tulis', 'Stok pensil ujian', $agus, 'seed-m1-007'],
            ['ATK-004', 'out', 12, $prevDate(18), 'SD Harapan Bangsa', 'Persiapan UTS', $siti, 'seed-m1-008'],
            ['ATK-005', 'in', 20, $prevDate(4), 'PT Stationindo Jaya', 'Penghapus putih', $budi, 'seed-m1-009'],
            ['ATK-005', 'out', 8, $prevDate(19), 'Penjualan Counter Toko', 'Pemakaian harian', $agus, 'seed-m1-010'],
            ['ATK-006', 'in', 50, $prevDate(4), 'PT Stationindo Jaya', 'Spidol papan tulis', $siti, 'seed-m1-011'],
            ['ATK-006', 'out', 35, $prevDate(20), 'SMK Karya Mandiri', 'Pesanan ruang kelas', $budi, 'seed-m1-012'],
            ['ATK-007', 'in', 100, $prevDate(5), 'Toko Grosir Jaya', 'Map plastik folio', $agus, 'seed-m1-013'],
            ['ATK-007', 'out', 40, $prevDate(21), 'Kantor Notaris Suryo', 'Arsip dokumen', $siti, 'seed-m1-014'],
            ['ATK-008', 'in', 30, $prevDate(5), 'Toko Grosir Jaya', 'Amplop putih polos', $budi, 'seed-m1-015'],
            ['ATK-008', 'out', 10, $prevDate(22), 'Penjualan Eceran Toko', 'Pelanggan umum', $agus, 'seed-m1-016'],
            ['ATK-009', 'in', 50, $prevDate(6), 'PT Sinar Dunia Makmur', 'Buku tulis Sidu 38', $siti, 'seed-m1-017'],
            ['ATK-009', 'out', 20, $prevDate(23), 'Koperasi Sekolah', 'Stok koperasi', $budi, 'seed-m1-018'],
            ['ATK-010', 'in', 60, $prevDate(7), 'PT Stationindo Jaya', 'Lem stick Kenko', $agus, 'seed-m1-019'],
            ['ATK-010', 'out', 25, $prevDate(24), 'Penjualan Counter Toko', 'Eceran', $siti, 'seed-m1-020'],
            ['ATK-011', 'in', 25, $prevDate(8), 'CV Sumber Alat Tulis', 'Stapler Joyko', $budi, 'seed-m1-021'],
            ['ATK-011', 'out', 10, $prevDate(24), 'PT Maju Bersama', 'Perlengkapan kantor', $agus, 'seed-m1-022'],
            ['ATK-012', 'in', 45, $prevDate(8), 'CV Sumber Alat Tulis', 'Isi staples No.10', $siti, 'seed-m1-023'],
            ['ATK-012', 'out', 15, $prevDate(25), 'Penjualan Counter Toko', 'Eceran', $budi, 'seed-m1-024'],
        ];

        // Current Month (Month N) transactions — leaves ATK-002 (low), ATK-003 (low), ATK-006 (out of stock = 0)
        $currentMonthPlan = [
            ['ATK-001', 'in', 30, $currDate(1), 'PT Sinar Dunia Makmur', 'Restock HVS A4', $budi, 'seed-m2-001'],
            ['ATK-001', 'out', 20, $currDate(4), 'Kantor Pajak Pratama', 'Order bulanan', $siti, 'seed-m2-002'],
            ['ATK-002', 'out', 10, $currDate(3), 'Penjualan Grosir Kecamatan', 'Sisa tinggal 8 rim (di bawah min)', $agus, 'seed-m2-003'],
            ['ATK-003', 'out', 10, $currDate(5), 'Toko Buku Pelita', 'Sisa tinggal 5 box (di bawah min)', $budi, 'seed-m2-004'],
            ['ATK-004', 'in', 15, $currDate(2), 'CV Sumber Alat Tulis', 'Tambah stok pensil', $siti, 'seed-m2-005'],
            ['ATK-004', 'out', 8, $currDate(6), 'Bimbel Cerdas', 'Paket tryout', $agus, 'seed-m2-006'],
            ['ATK-005', 'out', 4, $currDate(4), 'Penjualan Counter Toko', 'Eceran', $budi, 'seed-m2-007'],
            ['ATK-006', 'out', 15, $currDate(7), 'SMA Negeri 1', 'Habis terjual untuk semester baru', $siti, 'seed-m2-008'],
            ['ATK-007', 'in', 20, $currDate(3), 'Toko Grosir Jaya', 'Tambah map plastik', $agus, 'seed-m2-009'],
            ['ATK-007', 'out', 30, $currDate(8), 'Dinas Pendidikan', 'Pesanan seminar', $budi, 'seed-m2-010'],
            ['ATK-008', 'out', 5, $currDate(5), 'Penjualan Counter Toko', 'Eceran', $siti, 'seed-m2-011'],
            ['ATK-009', 'in', 20, $currDate(2), 'PT Sinar Dunia Makmur', 'Tambah buku tulis', $agus, 'seed-m2-012'],
            ['ATK-009', 'out', 12, $currDate(9), 'Koperasi Karyawan', 'Pengambilan rutin', $budi, 'seed-m2-013'],
            ['ATK-010', 'out', 10, $currDate(6), 'SD Negeri 3', 'Prakarya kelas', $siti, 'seed-m2-014'],
            ['ATK-011', 'in', 10, $currDate(3), 'CV Sumber Alat Tulis', 'Tambah stapler', $agus, 'seed-m2-015'],
            ['ATK-011', 'out', 6, $currDate(9), 'Penjualan Counter Toko', 'Eceran', $budi, 'seed-m2-016'],
            ['ATK-012', 'out', 8, $currDate(7), 'PT Maju Bersama', 'Kebutuhan admin', $siti, 'seed-m2-017'],
        ];

        foreach (array_merge($lastMonthPlan, $currentMonthPlan) as $row) {
            [$code, $dir, $qty, $date, $party, $notes, $actor, $key] = $row;
            $item = $items->get($code);
            if (! $item) {
                continue;
            }

            if ($dir === 'in') {
                $ledger->recordStockIn([
                    'item_id' => $item->id,
                    'transaction_date' => $date,
                    'quantity' => $qty,
                    'supplier_name' => $party,
                    'notes' => $notes,
                    'idempotency_key' => $key,
                ], $actor);
            } else {
                $ledger->recordStockOut([
                    'item_id' => $item->id,
                    'transaction_date' => $date,
                    'quantity' => $qty,
                    'destination' => $party,
                    'notes' => $notes,
                    'idempotency_key' => $key,
                ], $actor);
            }
        }
    }
}
