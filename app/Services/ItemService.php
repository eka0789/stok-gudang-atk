<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Item;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ItemService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @param  array{search?: string|null, status?: string|null}  $filters
     */
    public function paginate(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $search = isset($filters['search']) ? trim((string) $filters['search']) : '';
        $status = $filters['status'] ?? null;

        return Item::query()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $sub) use ($search): void {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->when($status === 'low', function (Builder $query): void {
                $query->where('is_active', true)->whereColumn('current_stock', '<', 'min_stock');
            })
            ->when($status === 'out', function (Builder $query): void {
                $query->where('is_active', true)->where('current_stock', 0);
            })
            ->when($status === 'inactive', function (Builder $query): void {
                $query->where('is_active', false);
            })
            ->when($status === null || $status === '' || $status === 'active', function (Builder $query) use ($status): void {
                if ($status === 'active') {
                    $query->where('is_active', true);
                }
            })
            ->orderByRaw('CASE WHEN is_active = 1 AND current_stock < min_stock THEN 0 ELSE 1 END')
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array{code: string, name: string, unit: string, min_stock: int|string}  $data
     */
    public function create(array $data, User $user): Item
    {
        $item = new Item([
            'code' => $data['code'],
            'name' => $data['name'],
            'unit' => $data['unit'],
            'min_stock' => (int) $data['min_stock'],
            'is_active' => true,
            'created_by' => $user->id,
        ]);
        $item->current_stock = 0;
        $item->save();

        $this->auditLogService->record(
            $user,
            'item_created',
            sprintf('Menambahkan barang %s (%s), stok minimum %d %s.', $item->name, $item->code, $item->min_stock, $item->unit),
            Item::class,
            $item->id,
        );

        return $item;
    }

    /**
     * @param  array{code: string, name: string, unit: string, min_stock: int|string}  $data
     */
    public function update(Item $item, array $data, User $user): Item
    {
        $item->update([
            'code' => $data['code'],
            'name' => $data['name'],
            'unit' => $data['unit'],
            'min_stock' => (int) $data['min_stock'],
        ]);

        $this->auditLogService->record(
            $user,
            'item_updated',
            sprintf('Memperbarui data barang %s (%s), stok minimum %d %s.', $item->name, $item->code, $item->min_stock, $item->unit),
            Item::class,
            $item->id,
        );

        return $item->refresh();
    }

    public function toggleActive(Item $item, User $user): Item
    {
        $item->is_active = ! $item->is_active;
        $item->save();

        $this->auditLogService->record(
            $user,
            'item_toggled',
            sprintf('%s barang %s (%s).', $item->is_active ? 'Mengaktifkan' : 'Menonaktifkan', $item->name, $item->code),
            Item::class,
            $item->id,
        );

        return $item;
    }
}
