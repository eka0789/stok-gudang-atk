<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Item;
use App\Models\StockTransaction;
use App\Models\User;
use App\Services\MonthlyRecapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MonthlyRecapTest extends TestCase
{
    use RefreshDatabase;

    public function test_monthly_recap_maintains_exact_opening_closing_continuity_across_months_and_month_ends(): void
    {
        $staff = User::factory()->create();
        $item = Item::query()->create([
            'code' => 'ATK-REC-1',
            'name' => 'Kertas F4 70gr',
            'unit' => 'rim',
            'min_stock' => 10,
        ]);

        // Month 1: October 2025 (including month-end 2025-10-31)
        $this->actingAs($staff)->post('/stock-in', [
            'item_id' => $item->id,
            'transaction_date' => '2025-10-05',
            'quantity' => 50,
            'supplier_name' => 'PT Sinar Dunia',
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();

        $this->actingAs($staff)->post('/stock-out', [
            'item_id' => $item->id,
            'transaction_date' => '2025-10-31',
            'quantity' => 15,
            'destination' => 'Order Akhir Bulan',
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();

        // Month 2: November 2025 (including month-end 2025-11-30 + correction)
        $this->actingAs($staff)->post('/stock-in', [
            'item_id' => $item->id,
            'transaction_date' => '2025-11-10',
            'quantity' => 20,
            'supplier_name' => 'PT Sinar Dunia',
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();

        $novIn = StockTransaction::query()->whereDate('transaction_date', '2025-11-10')->firstOrFail();

        $this->actingAs($staff)->post('/transactions/correction', [
            'reference_transaction_id' => $novIn->id,
            'direction' => 'out',
            'quantity' => 3,
            'transaction_date' => '2025-11-12',
            'notes' => 'Koreksi 3 rim rusak saat bongkar',
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();

        $this->actingAs($staff)->post('/stock-out', [
            'item_id' => $item->id,
            'transaction_date' => '2025-11-30',
            'quantity' => 12,
            'destination' => 'Kantor Kecamatan',
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();

        // Month 3: December 2025 (including 2025-12-31 + stock opname)
        $this->actingAs($staff)->post('/stock-opname', [
            'item_id' => $item->id,
            'opname_date' => '2025-12-15',
            'physical_stock' => 42,
            'notes' => 'Selisih hitung fisik +2 rim',
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();

        $this->actingAs($staff)->post('/stock-out', [
            'item_id' => $item->id,
            'transaction_date' => '2025-12-31',
            'quantity' => 10,
            'destination' => 'Penjualan Tutup Tahun',
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();

        /** @var MonthlyRecapService $recapService */
        $recapService = app(MonthlyRecapService::class);

        $oct = $recapService->generate(2025, 10);
        $nov = $recapService->generate(2025, 11);
        $dec = $recapService->generate(2025, 12);

        $octRow = $oct['rows'][0];
        $novRow = $nov['rows'][0];
        $decRow = $dec['rows'][0];

        // October: 0 + 50 - 15 = 35
        $this->assertSame(0, $octRow['opening_balance']);
        $this->assertSame(50, $octRow['total_in']);
        $this->assertSame(15, $octRow['total_out']);
        $this->assertSame(35, $octRow['closing_balance']);

        // November: opening == Oct closing (35), +20 - (3+12=15) = 40
        $this->assertSame($octRow['closing_balance'], $novRow['opening_balance']);
        $this->assertSame(35, $novRow['opening_balance']);
        $this->assertSame(20, $novRow['total_in']);
        $this->assertSame(15, $novRow['total_out']);
        $this->assertSame(40, $novRow['closing_balance']);

        // December: opening == Nov closing (40), opname +2, out 10 => 32
        $this->assertSame($novRow['closing_balance'], $decRow['opening_balance']);
        $this->assertSame(40, $decRow['opening_balance']);
        $this->assertSame(2, $decRow['total_in']);
        $this->assertSame(10, $decRow['total_out']);
        $this->assertSame(32, $decRow['closing_balance']);
        $this->assertSame(32, $item->fresh()->current_stock);

        $this->actingAs($staff)
            ->get('/reports/monthly-recap?year=2025&month=11')
            ->assertOk()
            ->assertSee('Kertas F4 70gr');

        $csvResponse = $this->actingAs($staff)->get('/reports/monthly-recap/csv?year=2025&month=11');
        $csvResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('Content-Type'));
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringContainsString('ATK-REC-1', $csvContent);
        $this->assertStringContainsString('35,20,15,40', $csvContent);
    }
}
