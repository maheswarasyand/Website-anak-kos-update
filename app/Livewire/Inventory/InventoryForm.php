<?php

namespace App\Livewire\Inventory;

use App\Models\Ingredient;
use App\Models\Inventory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;

class InventoryForm extends Component
{
    public bool $showModal = false;

    public ?int $editingId = null;

    public ?int $ingredient_id = null;

    public bool $addingIngredient = false;

    public string $new_ingredient_name = '';

    public string $new_ingredient_unit = '';

    public int|float|string $quantity = '';

    public int|float|string $minimum_stock = 0;

    public string $expiry_date = '';

    #[On('inventory-form-open')]
    public function open(?int $inventoryId = null): void
    {
        abort_unless(auth()->check(), 403);

        $this->resetValidation();
        $this->reset([
            'ingredient_id',
            'addingIngredient',
            'new_ingredient_name',
            'new_ingredient_unit',
            'quantity',
            'expiry_date',
        ]);
        $this->minimum_stock = 0;
        $this->editingId = $inventoryId;

        if ($inventoryId) {
            $item = $this->ownedInventory()->findOrFail($inventoryId);
            $this->ingredient_id = $item->ingredient_id;
            $this->quantity = $item->quantity;
            $this->minimum_stock = $item->minimum_stock;
            $this->expiry_date = $item->expiry_date?->toDateString() ?? '';
        }

        $this->showModal = true;
    }

    public function save(): void
    {
        abort_unless(auth()->check(), 403);

        $this->new_ingredient_name = trim($this->new_ingredient_name);
        $this->new_ingredient_unit = trim($this->new_ingredient_unit);

        $validated = $this->validate([
            'addingIngredient' => ['boolean'],
            'ingredient_id' => ['nullable', 'required_unless:addingIngredient,true', 'integer', 'exists:ingredients,id'],
            'new_ingredient_name' => [
                'nullable',
                'required_if:addingIngredient,true',
                'string',
                'max:100',
                Rule::when($this->addingIngredient, [Rule::unique('ingredients', 'name')]),
            ],
            'new_ingredient_unit' => ['nullable', 'required_if:addingIngredient,true', 'string', 'max:30'],
            'quantity' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'minimum_stock' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'expiry_date' => ['nullable', 'date'],
        ]);
        $validated['expiry_date'] = ($validated['expiry_date'] ?? null) ?: null;

        DB::transaction(function () use ($validated): void {
            $ingredientId = $this->addingIngredient
                ? Ingredient::query()->create([
                    'name' => $validated['new_ingredient_name'],
                    'unit' => $validated['new_ingredient_unit'],
                ])->id
                : $validated['ingredient_id'];

            $item = $this->editingId
                ? $this->ownedInventory()->findOrFail($this->editingId)
                : new Inventory;
            $item->fill([
                'ingredient_id' => $ingredientId,
                'quantity' => $validated['quantity'],
                'minimum_stock' => $validated['minimum_stock'],
                'expiry_date' => $validated['expiry_date'],
            ]);
            $item->user_id = auth()->id();
            $item->save();
        });

        $this->showModal = false;
        $this->dispatch('inventory-saved');
    }

    public function render(): View
    {
        return view('livewire.inventory.inventory-form', [
            'ingredients' => $this->showModal ? Ingredient::query()->orderBy('name')->get(['id', 'name', 'unit']) : collect(),
        ]);
    }

    private function ownedInventory(): Builder
    {
        abort_unless(auth()->check(), 403);

        return Inventory::query()->where('user_id', auth()->id());
    }
}
