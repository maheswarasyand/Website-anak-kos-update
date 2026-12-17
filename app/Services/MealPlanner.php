<?php

namespace App\Services;

use App\Models\Inventory;
use App\Models\MealPlan;
use App\Models\Recipe;
use App\Models\ShoppingItem;
use App\Models\ShoppingList;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Perencana menu mingguan: mengisi menu sesuai anggaran, menghitung biaya,
 * dan membuat daftar belanja dari bahan yang belum ada di stok.
 */
class MealPlanner
{
    public function weekStart(?Carbon $date = null): Carbon
    {
        return ($date ?? now())->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
    }

    /**
     * @return Collection<string, MealPlan> dengan kunci "Y-m-d|slot"
     */
    public function entries(User $user, Carbon $weekStart): Collection
    {
        return MealPlan::query()
            ->where('user_id', $user->id)
            ->whereBetween('plan_date', [$weekStart->toDateString(), $weekStart->copy()->addDays(6)->toDateString()])
            ->with('recipe:id,title,estimated_cost')
            ->get()
            ->keyBy(fn (MealPlan $entry): string => $entry->plan_date->format('Y-m-d').'|'.$entry->slot);
    }

    public function set(User $user, Carbon $date, string $slot, ?int $recipeId): void
    {
        $this->withUserLock($user, fn () => $this->setLocked($user, $date, $slot, $recipeId));
    }

    private function setLocked(User $user, Carbon $date, string $slot, ?int $recipeId): void
    {
        if (! array_key_exists($slot, MealPlan::SLOTS)) {
            throw new InvalidArgumentException('Waktu makan tidak dikenal.');
        }

        $query = MealPlan::query()->where('user_id', $user->id)->whereDate('plan_date', $date->toDateString())->where('slot', $slot);

        if ($recipeId === null) {
            $query->delete();

            return;
        }

        $recipe = Recipe::query()->findOrFail($recipeId);

        $existing = $query->first();

        if ($existing) {
            $existing->forceFill(['recipe_id' => $recipe->id])->save();

            return;
        }

        MealPlan::query()->create([
            'user_id' => $user->id,
            'plan_date' => $date->toDateString(),
            'slot' => $slot,
            'recipe_id' => $recipe->id,
        ]);
    }

    public function clearWeek(User $user, Carbon $weekStart): int
    {
        return $this->withUserLock($user, fn () => $this->clearWeekLocked($user, $weekStart));
    }

    private function clearWeekLocked(User $user, Carbon $weekStart): int
    {
        return MealPlan::query()
            ->where('user_id', $user->id)
            ->whereBetween('plan_date', [$weekStart->toDateString(), $weekStart->copy()->addDays(6)->toDateString()])
            ->delete();
    }

    /**
     * Mengisi slot kosong dalam seminggu dengan resep yang bervariasi dan biaya mendekati anggaran.
     *
     * @return array{filled: int, total: float, budget: int, over_budget: bool, no_recipes: bool}
     */
    public function autoFill(User $user, Carbon $weekStart, int $weeklyBudget, bool $overwrite = false): array
    {
        return $this->withUserLock($user, fn () => $this->autoFillLocked($user, $weekStart, $weeklyBudget, $overwrite));
    }

    private function autoFillLocked(User $user, Carbon $weekStart, int $weeklyBudget, bool $overwrite = false): array
    {
        $recipes = Recipe::query()->get(['id', 'title', 'estimated_cost'])
            ->map(fn (Recipe $recipe): array => ['id' => $recipe->id, 'cost' => (float) $recipe->estimated_cost])
            ->values();

        if ($recipes->isEmpty()) {
            return ['filled' => 0, 'total' => 0.0, 'budget' => $weeklyBudget, 'over_budget' => false, 'no_recipes' => true];
        }

        if ($overwrite) {
            $this->clearWeekLocked($user, $weekStart);
        }

        $entries = $this->entries($user, $weekStart);
        $spent = (float) $entries->sum(fn (MealPlan $entry): float => (float) $entry->recipe?->estimated_cost);
        $usage = $entries->countBy('recipe_id')->all();

        // Resep yang dipakai pada hari yang sama dan sehari sebelumnya, agar menu tidak terasa berulang.
        $byDay = [];
        foreach ($entries as $entry) {
            $byDay[$entry->plan_date->format('Y-m-d')][] = $entry->recipe_id;
        }

        $free = [];
        for ($i = 0; $i < 7; $i++) {
            $date = $weekStart->copy()->addDays($i);

            foreach (array_keys(MealPlan::SLOTS) as $slot) {
                if (! $entries->has($date->format('Y-m-d').'|'.$slot)) {
                    $free[] = [$date, $slot];
                }
            }
        }

        $filled = 0;
        $remainingSlots = count($free);
        // Satu resep boleh muncul beberapa kali, tetapi merata: batasnya mengikuti jumlah slot dibanding jumlah resep.
        $usageCap = max(2, (int) ceil($remainingSlots / max(1, $recipes->count())));

        foreach ($free as [$date, $slot]) {
            $allowance = max(0.0, $weeklyBudget - $spent) / max(1, $remainingSlots);
            $dayKey = $date->format('Y-m-d');
            $previousKey = $date->copy()->subDay()->format('Y-m-d');
            $recent = array_merge($byDay[$dayKey] ?? [], $byDay[$previousKey] ?? []);

            // Hindari resep yang baru dipakai (hari ini dan kemarin) serta yang sudah terlalu sering muncul.
            $candidates = $recipes->reject(fn (array $recipe): bool => in_array($recipe['id'], $recent, true) || ($usage[$recipe['id']] ?? 0) >= $usageCap);
            $candidates = $candidates->isNotEmpty() ? $candidates : $recipes->reject(fn (array $recipe): bool => in_array($recipe['id'], $recent, true));
            $candidates = $candidates->isNotEmpty() ? $candidates : $recipes;

            // Pilih biaya yang paling mendekati jatah per menu; tiap pemakaian ulang menambah penalti agar menu bervariasi.
            $choice = $candidates
                ->sortBy(fn (array $recipe): array => [
                    round(abs($recipe['cost'] - $allowance) / max(1.0, $allowance) + 0.35 * ($usage[$recipe['id']] ?? 0), 4),
                    $recipe['id'],
                ])
                ->first();

            MealPlan::query()->create([
                'user_id' => $user->id,
                'plan_date' => $dayKey,
                'slot' => $slot,
                'recipe_id' => $choice['id'],
            ]);

            $spent += $choice['cost'];
            $usage[$choice['id']] = ($usage[$choice['id']] ?? 0) + 1;
            $byDay[$dayKey][] = $choice['id'];
            $filled++;
            $remainingSlots--;
        }

        return ['filled' => $filled, 'total' => $spent, 'budget' => $weeklyBudget, 'over_budget' => $spent > $weeklyBudget, 'no_recipes' => false];
    }

    /**
     * @return array{count: int, total: float}
     */
    public function totals(User $user, Carbon $weekStart): array
    {
        return $this->totalsFromEntries($this->entries($user, $weekStart));
    }

    /**
     * @param  Collection<string, MealPlan>  $entries
     * @return array{count: int, total: float}
     */
    public function totalsFromEntries(Collection $entries): array
    {
        return [
            'count' => $entries->count(),
            'total' => (float) $entries->sum(fn (MealPlan $entry): float => (float) $entry->recipe?->estimated_cost),
        ];
    }

    /**
     * Membuat daftar belanja dari menu seminggu, dikurangi stok yang sudah ada.
     *
     * @return array{list: ShoppingList|null, added: int, updated: int, review: int}
     */
    public function shoppingList(User $user, Carbon $weekStart): array
    {
        return $this->withUserLock($user, fn () => $this->shoppingListLocked($user, $weekStart));
    }

    private function shoppingListLocked(User $user, Carbon $weekStart): array
    {
        $entries = MealPlan::query()
            ->where('user_id', $user->id)
            ->whereBetween('plan_date', [$weekStart->toDateString(), $weekStart->copy()->addDays(6)->toDateString()])
            ->with('recipe.recipeIngredients.ingredient')
            ->get();

        $needed = [];

        foreach ($entries as $entry) {
            foreach ($entry->recipe?->recipeIngredients ?? [] as $line) {
                $key = $line->ingredient_id;
                $needed[$key] ??= ['name' => (string) ($line->ingredient?->name ?? 'Bahan'), 'unit' => (string) ($line->ingredient?->unit ?? ''), 'quantity' => 0.0];
                $needed[$key]['quantity'] += (float) $line->quantity;
            }
        }

        $stock = Inventory::query()->where('user_id', $user->id)
            ->whereIn('ingredient_id', array_keys($needed))
            ->where(fn ($query) => $query->whereNull('expiry_date')->orWhere('expiry_date', '>=', today()->toDateString()))
            ->selectRaw('ingredient_id, SUM(quantity) as available_quantity')->groupBy('ingredient_id')
            ->pluck('available_quantity', 'ingredient_id');

        $missing = [];

        foreach ($needed as $ingredientId => $row) {
            $short = $row['quantity'] - (float) ($stock[$ingredientId] ?? 0);

            if ($short > 0) {
                $missing[$ingredientId] = $row + ['short' => $short];
            }
        }

        if ($missing === []) {
            return ['list' => null, 'added' => 0, 'updated' => 0, 'review' => 0];
        }

        $list = ShoppingList::query()->firstOrCreate([
            'user_id' => $user->id,
            'name' => 'Belanja menu '.$weekStart->translatedFormat('d M').' - '.$weekStart->copy()->addDays(6)->translatedFormat('d M Y'),
            'status' => 'active',
        ]);

        $added = 0;
        $updated = 0;
        $review = 0;
        $existingItems = $list->items()->whereIn('ingredient_id', array_keys($missing))->get()->groupBy('ingredient_id');

        foreach ($missing as $ingredientId => $row) {
            $existing = $existingItems->get($ingredientId, collect());
            // A checked item may not have been added to inventory yet. Do not infer that it
            // is still missing or add a duplicate purchase; ask the user to reconcile stock.
            if ($existing->contains('is_purchased', true)) {
                $review++;
                continue;
            }
            $item = $existing->first();

            if ($item) {
                $item->forceFill(['quantity' => $row['short']])->save();
                $updated++;

                continue;
            }

            $item = new ShoppingItem;
            $item->forceFill([
                'shopping_list_id' => $list->id,
                'ingredient_id' => $ingredientId,
                'item_name' => $row['name'],
                'quantity' => $row['short'],
                'unit' => $row['unit'],
                'is_purchased' => false,
            ])->save();
            $added++;
        }

        return ['list' => $list, 'added' => $added, 'updated' => $updated, 'review' => $review];
    }
    /** Serialize planner changes per user, including chat and interactive requests. */
    private function withUserLock(User $user, callable $callback): mixed
    {
        return DB::transaction(function () use ($user, $callback) {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            return $callback();
        }, 3);
    }
}
