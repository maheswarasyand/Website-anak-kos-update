<?php

namespace Database\Seeders\GayaHidup;

use App\Models\MealPlan;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\Seeder;
use RuntimeException;

class MealPlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $recipes = Recipe::query()->inRandomOrder()->limit(10)->get(['id']);

        if ($recipes->isEmpty()) {
            throw new RuntimeException('Meal plans cannot be seeded without recipes.');
        }

        $slots = array_keys(MealPlan::SLOTS);
        $slotCount = count($slots);
        $startDate = now()->startOfDay();

        User::query()->each(function (User $user) use ($recipes, $slots, $slotCount, $startDate): void {
            $plans = MealPlan::factory()
                ->recycle($recipes)
                ->count(100)
                ->sequence(fn (Sequence $sequence): array => [
                    'plan_date' => $startDate->copy()
                        ->addDays(intdiv($sequence->index, $slotCount))
                        ->toDateString(),
                    'slot' => $slots[$sequence->index % $slotCount],
                ])
                ->make([
                    'user_id' => $user->id,
                ]);

            foreach ($plans as $plan) {
                MealPlan::query()->firstOrCreate(
                    [
                        'user_id' => $user->id,
                        'plan_date' => $plan->plan_date->toDateString(),
                        'slot' => $plan->slot,
                    ],
                    ['recipe_id' => $plan->recipe_id],
                );
            }
        });
    }
}
