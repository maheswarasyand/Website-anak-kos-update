<?php

namespace App\Livewire\Recipes;

use App\Models\Recipe;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class RecipeList extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public string $difficulty = 'all';

    public string $sort = 'newest';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedDifficulty(): void
    {
        $this->resetPage();
    }

    public function updatedSort(): void
    {
        $this->resetPage();
    }

    public function openDetails(int $recipeId): void
    {
        $this->dispatch('recipe-selected', recipeId: $recipeId);
    }

    public function render(): View
    {
        $recipes = Recipe::query()
            ->when($this->search !== '', function ($query): void {
                $search = trim($this->search);

                $query->where(function ($query) use ($search): void {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhereHas('ingredients', fn ($ingredients) => $ingredients->where('name', 'like', "%{$search}%"));
                });
            })
            ->when(
                in_array($this->difficulty, ['easy', 'medium', 'hard'], true),
                fn ($query) => $query->where('difficulty', $this->difficulty),
            )
            ->when(
                $this->sort === 'cost',
                fn ($query) => $query->orderBy('estimated_cost')->orderBy('id'),
                fn ($query) => $query->orderByDesc('created_at')->orderByDesc('id'),
            )
            ->paginate(9);

        return view('livewire.recipes.recipe-list', [
            'recipes' => $recipes,
        ]);
    }
}
