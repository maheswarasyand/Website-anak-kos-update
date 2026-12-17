<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\Inventory;
use App\Models\ShoppingItem;
use App\Models\ShoppingList;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ShoppingStock
{
    /** Serialize shopping changes with meal generation; always acquire user lock first. */
    public function transaction(int $userId, int $listId, callable $callback): mixed
    {
        return DB::transaction(function () use ($userId, $listId, $callback) {
            User::query()->whereKey($userId)->lockForUpdate()->firstOrFail();
            $list = ShoppingList::query()->where('user_id', $userId)->lockForUpdate()->findOrFail($listId);
            return $callback($list);
        }, 3);
    }

    /** Explicit, idempotent import. Keep separate lots so older expiry dates are untouched. */
    public function add(int $userId, int $listId, int $itemId): bool
    {
        return $this->transaction($userId, $listId, function (ShoppingList $list) use ($userId, $itemId) {
            $item = $list->items()->lockForUpdate()->findOrFail($itemId);
            if ($item->stock_added_at !== null) return false;
            $ingredient = $item->ingredient_id ? Ingredient::query()->find($item->ingredient_id) : null;
            if (!$item->is_purchased || !$ingredient || (float) $item->quantity <= 0 || strcasecmp(trim((string) $item->unit), trim($ingredient->unit)) !== 0) {
                throw ValidationException::withMessages(['stock' => 'Tandai sudah dibeli, pilih bahan, lalu isi jumlah positif dan satuan yang sama dengan stok.']);
            }
            Inventory::query()->create([
                'user_id' => $userId, 'ingredient_id' => $ingredient->id,
                'quantity' => $item->quantity, 'minimum_stock' => 0, 'expiry_date' => null,
            ]);
            $item->forceFill(['stock_added_at' => now()])->save();
            return true;
        });
    }

    public function ensureEditable(ShoppingItem $item): void
    {
        if ($item->stock_added_at !== null) {
            throw ValidationException::withMessages(['stock' => 'Barang sudah masuk stok. Koreksi jumlah dari menu Stok bahan, bukan dari riwayat belanja.']);
        }
    }
}
