<?php

namespace App\Services;

use App\Models\Inventory;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Mencocokkan resep dengan stok bahan milik pengguna.
 */
class RecipeSuggester
{
    /**
     * @return Collection<int, array{recipe: Recipe, have: int, total: int, percent: int, missing: array<int, array{ingredient_id: int, name: string, unit: string, quantity: float}>}>
     */
    public function forUser(User $user, int $limit = 4): Collection
    {
        $limit = max(0, $limit);

        if ($limit === 0) {
            return collect();
        }

        $stock = Inventory::query()
            ->where('user_id', $user->id)
            ->where(fn ($query) => $query->whereNull('expiry_date')->orWhere('expiry_date', '>=', today()->toDateString()))
            ->selectRaw('ingredient_id, SUM(quantity) as available_quantity')
            ->groupBy('ingredient_id')
            ->havingRaw('SUM(quantity) > 0')
            ->pluck('available_quantity', 'ingredient_id');

        if ($stock->isEmpty()) {
            return collect();
        }

        $availableIngredients = function (Builder $query) use ($stock): void {
            $query->where(function (Builder $query) use ($stock): void {
                foreach ($stock as $ingredientId => $quantity) {
                    $query->orWhere(function (Builder $query) use ($ingredientId, $quantity): void {
                        $query->where('ingredient_id', $ingredientId)
                            ->where('quantity', '<=', $quantity);
                    });
                }
            });
        };

        return Recipe::query()
            ->select(['recipes.id', 'recipes.title', 'recipes.estimated_cost'])
            ->whereHas('recipeIngredients', $availableIngredients)
            ->withCount('recipeIngredients')
            ->withCount(['recipeIngredients as have_count' => $availableIngredients])
            ->orderByRaw('ROUND(100.0 * have_count / recipe_ingredients_count) DESC')
            ->orderBy('recipes.estimated_cost')
            ->orderBy('recipes.id')
            ->limit($limit)
            ->with([
                'recipeIngredients:id,recipe_id,ingredient_id,quantity',
                'recipeIngredients.ingredient:id,name,unit',
            ])
            ->get()
            ->map(function (Recipe $recipe) use ($stock): ?array {
                $have = (int) $recipe->have_count;
                $total = (int) $recipe->recipe_ingredients_count;
                $missing = [];

                foreach ($recipe->recipeIngredients as $line) {
                    $owned = (float) ($stock[$line->ingredient_id] ?? 0);
                    $needed = (float) $line->quantity;

                    if ($owned >= $needed) {
                        continue;
                    }

                    $missing[] = [
                        'ingredient_id' => (int) $line->ingredient_id,
                        'name' => (string) ($line->ingredient?->name ?? 'Bahan'),
                        'unit' => (string) ($line->ingredient?->unit ?? ''),
                        'quantity' => max(0.0, $needed - $owned),
                    ];
                }

                return [
                    'recipe' => $recipe,
                    'have' => $have,
                    'total' => $total,
                    'percent' => (int) round($have / $total * 100),
                    'missing' => $missing,
                ];
            })
            ->values();
    }
}
