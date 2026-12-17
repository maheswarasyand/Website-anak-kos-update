<?php

namespace Tests\Feature;

use App\Livewire\Recipes\RecipeList;
use App\Livewire\Topbar;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\KosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TopbarSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_typing_a_page_name_finds_the_page_shortcut(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(Topbar::class)
            ->call('openSearch')
            ->set('search', 'resep')
            ->assertSee('Halaman')
            ->assertSee('Buka halaman Resep')
            ->assertSee(route('recipes.index'), false);

        Livewire::test(Topbar::class)
            ->call('openSearch')
            ->set('search', 'kamar')
            ->assertDontSee('Cari Kos 3D');
    }

    public function test_pressing_enter_opens_the_first_result(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(Topbar::class)
            ->set('search', 'resep')
            ->call('openFirst')
            ->assertRedirect(route('recipes.index'));
    }

    public function test_search_finds_recipes_by_ingredient_but_not_public_kos(): void
    {
        $this->seed(KosSeeder::class);
        $this->actingAs(User::factory()->create());

        $egg = Ingredient::query()->create(['name' => 'Telur ayam', 'unit' => 'butir']);
        $recipe = Recipe::query()->create(['title' => 'Nasi Goreng Sederhana', 'difficulty' => 'easy', 'cooking_time' => 10, 'estimated_cost' => 9000]);
        $recipe->recipeIngredients()->create(['ingredient_id' => $egg->id, 'quantity' => 2]);

        Livewire::test(Topbar::class)
            ->call('openSearch')
            ->set('search', 'telur')
            ->assertSee('Nasi Goreng Sederhana');

        Livewire::test(Topbar::class)
            ->call('openSearch')
            ->set('search', 'Joglo')
            ->assertDontSee('Kos Putri Mawar Joglo');
    }

    public function test_many_matches_of_one_type_do_not_hide_other_types(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        for ($i = 1; $i <= 12; $i++) {
            Task::query()->create(['user_id' => $user->id, 'title' => "Kerjakan resep nomor {$i}", 'priority' => 'low', 'status' => 'pending']);
        }
        Recipe::query()->create(['title' => 'Resep Ayam Kecap', 'difficulty' => 'easy', 'cooking_time' => 20, 'estimated_cost' => 20000]);

        Livewire::test(Topbar::class)
            ->call('openSearch')
            ->set('search', 'resep')
            ->assertSee('Resep Ayam Kecap');
    }

    public function test_guests_can_search_recipes_and_public_pages_without_errors(): void
    {
        Recipe::query()->create(['title' => 'Mie Rebus Telur', 'difficulty' => 'easy', 'cooking_time' => 8, 'estimated_cost' => 8000]);

        Livewire::test(Topbar::class)
            ->call('openSearch')
            ->set('search', 'mie')
            ->assertSee('Mie Rebus Telur');

        $this->get(route('recipes.index'))->assertOk()->assertSee('Masuk');
    }

    public function test_recipe_list_searches_ingredient_names_and_accepts_a_link_query(): void
    {
        $egg = Ingredient::query()->create(['name' => 'Tahu putih', 'unit' => 'buah']);
        $recipe = Recipe::query()->create(['title' => 'Tumis Sederhana', 'difficulty' => 'easy', 'cooking_time' => 10, 'estimated_cost' => 7000]);
        $recipe->recipeIngredients()->create(['ingredient_id' => $egg->id, 'quantity' => 3]);
        Recipe::query()->create(['title' => 'Sup Bening', 'difficulty' => 'easy', 'cooking_time' => 12, 'estimated_cost' => 6000]);

        Livewire::withQueryParams(['q' => 'Tahu'])
            ->test(RecipeList::class)
            ->assertSee('Tumis Sederhana')
            ->assertDontSee('Sup Bening');
    }
}
