<?php

namespace App\Livewire\Inventory;

use App\Models\Inventory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;
use Livewire\Component;

class InventoryList extends Component
{
    #[On('inventory-saved')]
    public function refreshInventory(): void {}

    public function openCreate(): void
    {
        $this->dispatch('inventory-form-open');
    }

    public function openEdit(int $inventoryId): void
    {
        $this->ownedInventory()->findOrFail($inventoryId);
        $this->dispatch('inventory-form-open', inventoryId: $inventoryId);
    }

    public function delete(int $inventoryId): void
    {
        $this->ownedInventory()->findOrFail($inventoryId)->delete();
    }

    public function render(): View
    {
        $items = auth()->check()
            ? $this->ownedInventory()->with('ingredient')->orderBy('ingredient_id')->get()
            : collect();

        return view('livewire.inventory.inventory-list', [
            'items' => $items,
            'totalItems' => $items->count(),
            'lowStockCount' => $items->filter(fn (Inventory $item): bool => $item->is_low_stock)->count(),
            'healthPercentage' => $items->isEmpty()
                ? 100
                : (int) round(($items->count() - $items->filter(
                    fn (Inventory $item): bool => $item->is_low_stock,
                )->count()) / $items->count() * 100),
        ]);
    }

    private function ownedInventory(): Builder
    {
        abort_unless(auth()->check(), 403);

        return Inventory::query()->where('user_id', auth()->id());
    }
}
