<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Item;
use App\Models\User;
use Illuminate\Database\Seeder;

class ItemSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::query()->where('email', 'hendra@tokoatk.id')->first();

        $items = [
            ['code' => 'ATK-001', 'name' => 'Kertas HVS A4 70gr Sinar Dunia', 'unit' => 'rim', 'min_stock' => 20],
            ['code' => 'ATK-002', 'name' => 'Kertas HVS F4 70gr Sinar Dunia', 'unit' => 'rim', 'min_stock' => 15],
            ['code' => 'ATK-003', 'name' => 'Pulpen Hitam Standard AE7', 'unit' => 'box', 'min_stock' => 12],
            ['code' => 'ATK-004', 'name' => 'Pensil 2B Faber-Castell', 'unit' => 'lusin', 'min_stock' => 10],
            ['code' => 'ATK-005', 'name' => 'Penghapus Karet Steadler Putih', 'unit' => 'box', 'min_stock' => 6],
            ['code' => 'ATK-006', 'name' => 'Spidol Whiteboard Hitam Snowman', 'unit' => 'pcs', 'min_stock' => 24],
            ['code' => 'ATK-007', 'name' => 'Map Plastik Kancing Folio', 'unit' => 'pcs', 'min_stock' => 30],
            ['code' => 'ATK-008', 'name' => 'Amplop Putih Polos 90 PPS', 'unit' => 'box', 'min_stock' => 10],
            ['code' => 'ATK-009', 'name' => 'Buku Tulis Sidu 38 Lembar', 'unit' => 'pack', 'min_stock' => 15],
            ['code' => 'ATK-010', 'name' => 'Lem Kertas Stick Kenko 15gr', 'unit' => 'pcs', 'min_stock' => 20],
            ['code' => 'ATK-011', 'name' => 'Stapler Joyko HD-10', 'unit' => 'pcs', 'min_stock' => 10],
            ['code' => 'ATK-012', 'name' => 'Isi Staples No. 10 Max', 'unit' => 'box', 'min_stock' => 15],
        ];

        foreach ($items as $row) {
            $item = Item::query()->firstOrNew(['code' => $row['code']]);
            $item->name = $row['name'];
            $item->unit = $row['unit'];
            $item->min_stock = $row['min_stock'];
            $item->is_active = true;
            $item->created_by = $item->created_by ?? $owner?->id;
            if (! $item->exists) {
                $item->current_stock = 0;
            }
            $item->save();
        }
    }
}
