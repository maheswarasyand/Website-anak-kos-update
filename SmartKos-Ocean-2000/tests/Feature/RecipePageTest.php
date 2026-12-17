<?php

namespace Tests\Feature;

use App\Filament\Resources\Recipes\Pages\CreateRecipes;
use App\Filament\Resources\Recipes\Pages\EditRecipes;
use App\Livewire\Recipes\RecipeDetail;
use App\Livewire\Recipes\RecipeList;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class RecipePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_recipe_page_displays_recipes_created_in_admin(): void
    {
        $recipe = Recipe::query()->create([
            'title' => 'Admin pasta',
            'description' => 'A quick dinner recipe',
            'difficulty' => 'easy',
            'cooking_time' => 15,
            'estimated_cost' => 25000,
            'instructions' => 'Boil the pasta.',
        ]);

        $this->get(route('recipes.index'))
            ->assertOk()
            ->assertSee('Admin pasta')
            ->assertSee('A quick dinner recipe');
    }

    public function test_recipe_list_filters_by_difficulty(): void
    {
        Recipe::query()->create([
            'title' => 'Easy soup',
            'difficulty' => 'easy',
            'cooking_time' => 20,
            'estimated_cost' => 10000,
        ]);
        Recipe::query()->create([
            'title' => 'Hard curry',
            'difficulty' => 'hard',
            'cooking_time' => 60,
            'estimated_cost' => 40000,
        ]);

        Livewire::test(RecipeList::class)
            ->set('difficulty', 'hard')
            ->assertSee('Hard curry')
            ->assertDontSee('Easy soup');
    }

    public function test_recipe_detail_displays_its_ingredients_and_instructions(): void
    {
        $ingredient = Ingredient::query()->create([
            'name' => 'Rice',
            'unit' => 'g',
        ]);
        $recipe = Recipe::query()->create([
            'title' => 'Rice bowl',
            'difficulty' => 'easy',
            'cooking_time' => 10,
            'estimated_cost' => 5000,
            'instructions' => 'Cook the rice until tender.',
        ]);
        $recipe->ingredients()->attach($ingredient->id, ['quantity' => 150]);

        Livewire::test(RecipeDetail::class)
            ->call('showRecipe', $recipe->id)
            ->assertSee('Rice bowl')
            ->assertSee('Rice')
            ->assertSee('Cook the rice until tender.');
    }

    public function test_admin_recipe_form_is_available_to_authenticated_admin_users(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['is_admin' => true])->save();

        $this->actingAs($user)
            ->get(route('filament.admin.resources.recipes.create'))
            ->assertOk()
            ->assertSee('Cara memasak');
    }

    public function test_non_admin_users_cannot_access_the_filament_recipe_form(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('filament.admin.resources.recipes.create'))
            ->assertForbidden();
    }

    public function test_filament_recipe_form_persists_data_used_by_the_public_page(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $ingredient = Ingredient::query()->create([
            'name' => 'Spinach',
            'unit' => 'g',
        ]);
        $this->actingAs($admin);

        Livewire::test(CreateRecipes::class)
            ->fillForm([
                'title' => 'Spinach rice bowl',
                'description' => 'A budget-friendly dinner',
                'difficulty' => 'easy',
                'cooking_time' => 20,
                'estimated_cost' => 12000,
                'instructions' => 'Cook rice and steam spinach.',
                'recipeIngredients' => [
                    ['ingredient_id' => $ingredient->id, 'quantity' => 100],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $recipe = Recipe::query()->where('title', 'Spinach rice bowl')->firstOrFail();
        $this->assertDatabaseHas('recipe_ingredients', [
            'recipe_id' => $recipe->id,
            'ingredient_id' => $ingredient->id,
            'quantity' => 100,
        ]);

        $this->get(route('recipes.index'))
            ->assertOk()
            ->assertSee('Spinach rice bowl')
            ->assertSee('A budget-friendly dinner');
    }

    public function test_uploaded_recipe_image_is_shown_on_the_public_list_and_detail(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);

        Livewire::test(CreateRecipes::class)
            ->fillForm([
                'title' => 'Roasted vegetables',
                'difficulty' => 'easy',
                'cooking_time' => 30,
                'estimated_cost' => 18000,
                'image_url' => UploadedFile::fake()->image('vegetables.jpg'),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $recipe = Recipe::query()->where('title', 'Roasted vegetables')->firstOrFail();
        Storage::disk('public')->assertExists($recipe->image_url);
        $imageUrl = Storage::disk('public')->url($recipe->image_url);

        $this->get(route('recipes.index'))
            ->assertOk()
            ->assertSee($imageUrl, false);

        Livewire::test(RecipeDetail::class)
            ->call('showRecipe', $recipe->id)
            ->assertSee($imageUrl, false);
    }

    public function test_existing_external_recipe_image_urls_remain_visible(): void
    {
        $recipe = Recipe::query()->create([
            'title' => 'External image recipe',
            'difficulty' => 'easy',
            'cooking_time' => 15,
            'estimated_cost' => 10000,
            'image_url' => 'https://images.example.test/recipe.jpg',
        ]);

        $this->get(route('recipes.index'))
            ->assertOk()
            ->assertSee('https://images.example.test/recipe.jpg', false);
    }

    public function test_recipe_page_does_not_render_a_web_page_url_as_an_image(): void
    {
        Recipe::query()->create([
            'title' => 'Recipe with a page URL',
            'difficulty' => 'easy',
            'cooking_time' => 15,
            'estimated_cost' => 10000,
            'image_url' => 'https://dcostseafood.id/product/nasi-goreng-spesial/',
        ]);

        $this->get(route('recipes.index'))
            ->assertOk()
            ->assertDontSee('https://dcostseafood.id/product/nasi-goreng-spesial/', false);
    }

    public function test_admin_can_replace_an_existing_recipe_image_url_with_an_uploaded_image(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $recipe = Recipe::query()->create([
            'title' => 'Recipe with old image URL',
            'difficulty' => 'easy',
            'cooking_time' => 15,
            'estimated_cost' => 10000,
            'image_url' => 'https://images.example.test/old-page.html',
        ]);

        Livewire::actingAs($admin)
            ->test(EditRecipes::class, ['record' => $recipe->getRouteKey()])
            ->fillForm([
                'image_url' => UploadedFile::fake()->image('updated-recipe.jpg'),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $recipe->refresh();
        Storage::disk('public')->assertExists($recipe->image_url);

        $this->get(route('recipes.index'))
            ->assertOk()
            ->assertSee(Storage::disk('public')->url($recipe->image_url), false)
            ->assertDontSee('https://images.example.test/old-page.html', false);
    }

    public function test_recipe_image_upload_rejects_svg_files(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);

        Livewire::test(CreateRecipes::class)
            ->fillForm([
                'title' => 'Unsupported image upload',
                'difficulty' => 'easy',
                'cooking_time' => 15,
                'estimated_cost' => 10000,
                'image_url' => UploadedFile::fake()->create('image.svg', 1, 'image/svg+xml'),
            ])
            ->call('create')
            ->assertHasFormErrors(['image_url']);

        $this->assertDatabaseMissing('recipes', [
            'title' => 'Unsupported image upload',
        ]);
    }
}
