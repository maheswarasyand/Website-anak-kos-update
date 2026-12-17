<?php

namespace App\Livewire\Recipes;

use App\Models\ShoppingItem;
use App\Models\ShoppingList;
use App\Services\RecipeSuggester;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class StockSuggestions extends Component
{
    public ?string $notice = null;

    public ?int $shoppingListId = null;

    public function addMissing(int $recipeId, RecipeSuggester $suggester): void
    {
        abort_unless(auth()->check(), 403);

        $user = auth()->user();
        $this->shoppingListId = null;
        DB::transaction(function () use ($user, $recipeId, $suggester): void {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $row = $suggester->forUser($user)->first(fn (array $item): bool => $item['recipe']->id === $recipeId);

            if (! $row || $row['missing'] === []) {
                $this->notice = $row ? 'Semua bahan untuk resep ini sudah ada di stokmu.' : 'Rekomendasi sudah berubah. Pilih resep dari daftar terbaru.';

                return;
            }

            $list = ShoppingList::query()->firstOrCreate([
                'user_id' => $user->id,
                'name' => 'Belanja: '.$row['recipe']->title,
                'status' => 'active',
            ]);

            $this->shoppingListId = $list->id;
            $added = 0;

            foreach ($row['missing'] as $missing) {
                $exists = ShoppingItem::query()
                    ->where('shopping_list_id', $list->id)
                    ->where('ingredient_id', $missing['ingredient_id'])
                    ->exists();

                if ($exists) {
                    continue;
                }

                $item = new ShoppingItem;
                $item->forceFill([
                    'shopping_list_id' => $list->id,
                    'ingredient_id' => $missing['ingredient_id'],
                    'item_name' => $missing['name'],
                    'quantity' => $missing['quantity'],
                    'unit' => $missing['unit'],
                    'is_purchased' => false,
                ])->save();
                $added++;
            }

            $this->notice = $added > 0
                ? $added.' bahan ditambahkan ke daftar belanja "'.$list->name.'".'
                : 'Bahan yang kurang sudah ada di daftar belanja "'.$list->name.'". Periksa jumlahnya sebelum membeli.';
        }, 3);
    }

    public function render(RecipeSuggester $suggester): View
    {
        return view('livewire.recipes.stock-suggestions', [
            'suggestions' => auth()->check() ? $suggester->forUser(auth()->user()) : collect(),
        ]);
    }
}
