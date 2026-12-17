<?php

namespace App\Livewire\Recipes;

use App\Models\Recipe;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class RecipeDetail extends Component
{
    public ?int $recipeId = null;

    #[On('recipe-selected')]
    public function showRecipe(int $recipeId): void
    {
        $this->recipeId = Recipe::query()->whereKey($recipeId)->value('id');
    }

    public function closeDetail(): void
    {
        $this->recipeId = null;
    }

    public function render(): View
    {
        $recipe = $this->recipeId
            ? Recipe::query()->with('ingredients')->find($this->recipeId)
            : null;

        return view('livewire.recipes.recipe-detail', [
            'recipe' => $recipe,
        ]);
    }
}
