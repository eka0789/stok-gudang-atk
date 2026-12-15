<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Item;
use App\Models\StockTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StockLedgerTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_in_and_stock_out_update_balance_and_record_actor(): void
    {
        $budi = User::factory()->create(['name' => 'Budi']);
        $siti = User::factory()->create(['name' => 'Siti']);

        $item = Item::query()->create([
            'code' => 'ATK-T01',
            'name' => 'Kertas HVS A4',
            'unit' => 'rim',
            'min_stock' => 10,
        ]);

        $this->actingAs($budi)->post('/stock-in', [
            'item_id' => $item->id,
            'transaction_date' => now()->toDateString(),
            'quantity' => 25,
            'supplier_name' => 'PT Sinar Dunia',
            'notes' => 'Kiriman pagi',
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect('/stock-in');

        $this->assertSame(25, $item->fresh()->current_stock);

        $this->actingAs($siti)->post('/stock-out', [
            'item_id' => $item->id,
            'transaction_date' => now()->toDateString(),
            'quantity' => 18,
            'destination' => 'Penjualan Toko',
            'notes' => 'Order kantor',
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect('/stock-out');

        $this->assertSame(7, $item->fresh()->current_stock);
        $this->assertTrue($item->fresh()->isLowStock());

        $this->assertDatabaseHas('stock_transactions', [
            'item_id' => $item->id,
            'user_id' => $budi->id,
            'type' => 'in',
            'supplier_name' => 'PT Sinar Dunia',
        ]);

        $this->assertDatabaseHas('stock_transactions', [
            'item_id' => $item->id,
            'user_id' => $siti->id,
            'type' => 'out',
            'destination' => 'Penjualan Toko',
        ]);

        $this->actingAs($budi)->get('/')->assertSee('Kertas HVS A4');
    }

    public function test_stock_out_exceeding_available_balance_is_rejected_with_clear_message(): void
    {
        $staff = User::factory()->create();
        $item = Item::query()->create([
            'code' => 'ATK-T02',
            'name' => 'Pulpen Hitam',
            'unit' => 'box',
            'min_stock' => 5,
        ]);

        $this->actingAs($staff)->post('/stock-in', [
            'item_id' => $item->id,
            'transaction_date' => now()->toDateString(),
            'quantity' => 5,
            'supplier_name' => 'CV Alat Tulis',
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $response = $this->from('/stock-out')->actingAs($staff)->post('/stock-out', [
            'item_id' => $item->id,
            'transaction_date' => now()->toDateString(),
            'quantity' => 6,
            'destination' => 'Pembeli Tunai',
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $response->assertRedirect('/stock-out');
        $response->assertSessionHasErrors('quantity');
        $this->assertSame(5, $item->fresh()->current_stock);
        $this->assertSame(1, StockTransaction::query()->where('item_id', $item->id)->count());
    }

    public function test_transactions_are_immutable_and_correction_creates_new_linked_row(): void
    {
        $budi = User::factory()->create(['name' => 'Budi']);
        $owner = User::factory()->owner()->create(['name' => 'Pak Hendra']);

        $item = Item::query()->create([
            'code' => 'ATK-T03',
            'name' => 'Spidol Papan',
            'unit' => 'pcs',
            'min_stock' => 5,
        ]);

        $this->actingAs($budi)->post('/stock-in', [
            'item_id' => $item->id,
            'transaction_date' => now()->toDateString(),
            'quantity' => 15,
            'supplier_name' => 'PT Stationindo',
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $original = StockTransaction::query()->firstOrFail();

        $this->actingAs($budi)->put("/transactions/{$original->id}", [])->assertNotFound();
        $this->actingAs($budi)->delete("/transactions/{$original->id}")->assertNotFound();

        $updateThrew = false;
        try {
            $original->update(['quantity' => 10]);
        } catch (\LogicException) {
            $updateThrew = true;
        }
        $this->assertTrue($updateThrew, 'Updating a StockTransaction must throw LogicException');

        $deleteThrew = false;
        try {
            $original->delete();
        } catch (\LogicException) {
            $deleteThrew = true;
        }
        $this->assertTrue($deleteThrew, 'Deleting a StockTransaction must throw LogicException');

        $this->actingAs($owner)->post('/transactions/correction', [
            'reference_transaction_id' => $original->id,
            'direction' => 'out',
            'quantity' => 5,
            'transaction_date' => now()->toDateString(),
            'notes' => 'Salah input nota supplier seharusnya 10 bukan 15',
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect("/items/{$item->id}");

        $this->assertSame(10, $item->fresh()->current_stock);
        $this->assertSame(15, $original->fresh()->quantity);
        $this->assertDatabaseHas('stock_transactions', [
            'reference_transaction_id' => $original->id,
            'type' => StockTransaction::TYPE_CORRECTION_OUT,
            'quantity' => 5,
            'user_id' => $owner->id,
        ]);
    }
}
