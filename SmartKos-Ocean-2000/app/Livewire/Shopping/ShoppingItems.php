<?php

namespace App\Livewire\Shopping;

use App\Models\Ingredient;
use App\Models\ShoppingItem;
use App\Models\ShoppingList;
use App\Support\IndonesianNumber;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

class ShoppingItems extends Component
{
    public ?int $listId = null;

    public bool $showItemModal = false;

    public ?int $editingItemId = null;

    public ?int $ingredient_id = null;

    public string $item_name = '';

    public int|float|string $quantity = '';

    public string $unit = '';

    public string $estimated_price = '';

    public function updatedIngredientId(?int $ingredientId): void
    {
        if (! $ingredientId) {
            return;
        }

        $ingredient = Ingredient::query()->findOrFail($ingredientId);
        $this->item_name = $ingredient->name;
        $this->unit = $ingredient->unit;
    }

    public function openCreate(): void
    {
        $this->ownedList();
        $this->resetValidation();
        $this->editingItemId = null;
        $this->ingredient_id = null;
        $this->item_name = '';
        $this->quantity = '';
        $this->unit = '';
        $this->estimated_price = '';
        $this->showItemModal = true;
    }

    public function openEdit(int $itemId): void
    {
        $item = $this->ownedItems()->findOrFail($itemId);
        $this->resetValidation();
        $this->editingItemId = $item->id;
        $this->ingredient_id = $item->ingredient_id;
        $this->item_name = $item->item_name;
        $this->quantity = $item->quantity ?? '';
        $this->unit = $item->unit ?? '';
        $this->estimated_price = IndonesianNumber::formatMoney($item->estimated_price);
        $this->showItemModal = true;
    }

    public function saveItem(): void
    {
        $list = $this->ownedList();
        $this->estimated_price = (string) (IndonesianNumber::normalizeMoney($this->estimated_price) ?? '');

        $validated = $this->validate([
            'ingredient_id' => ['nullable', 'integer', 'exists:ingredients,id'],
            'item_name' => ['required', 'string', 'max:150'],
            'quantity' => ['nullable', 'numeric', 'min:0'],
            'unit' => ['nullable', 'string', 'max:30'],
            'estimated_price' => ['nullable', 'numeric', 'min:0'],
        ]);
        $validated['quantity'] = $validated['quantity'] === '' ? null : $validated['quantity'];
        $validated['estimated_price'] = $validated['estimated_price'] === '' ? null : $validated['estimated_price'];

        $item = $this->editingItemId
            ? $this->ownedItems()->findOrFail($this->editingItemId)
            : new ShoppingItem;
        $item->fill($validated);
        $item->shopping_list_id = $list->id;
        $item->save();

        $this->showItemModal = false;
    }

    public function togglePurchased(int $itemId): void
    {
        $item = $this->ownedItems()->findOrFail($itemId);
        $item->update(['is_purchased' => ! $item->is_purchased]);
    }

    public function delete(int $itemId): void
    {
        $this->ownedItems()->findOrFail($itemId)->delete();
    }

    public function render(): View
    {
        $list = $this->listId ? $this->ownedList() : null;

        return view('livewire.shopping.shopping-items', [
            'list' => $list,
            'items' => $list
                ? $list->items()->with('ingredient')->orderBy('is_purchased')->orderBy('item_name')->get()
                : collect(),
            'ingredients' => Ingredient::query()->orderBy('name')->get(),
        ]);
    }

    private function ownedList(): ShoppingList
    {
        abort_unless(auth()->check(), 403);

        return ShoppingList::query()
            ->where('user_id', auth()->id())
            ->findOrFail($this->listId);
    }

    private function ownedItems(): Builder
    {
        $list = $this->ownedList();

        return ShoppingItem::query()->where('shopping_list_id', $list->id);
    }
}
