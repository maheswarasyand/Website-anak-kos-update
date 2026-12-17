<?php

namespace Tests\Feature;

use App\Livewire\Shopping\ShoppingItems;
use App\Models\Ingredient;
use App\Models\Inventory;
use App\Models\Recipe;
use App\Services\RecipeSuggester;
use App\Models\ShoppingList;
use App\Models\User;
use App\Services\ShoppingStock;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StudioWavePlusTest extends TestCase
{
    use RefreshDatabase;

    public function test_purchased_item_can_only_be_imported_once(): void
    {
        $user = User::factory()->create();
        $ingredient = Ingredient::create(['name' => 'Beras', 'unit' => 'gram']);
        $list = ShoppingList::create(['user_id' => $user->id, 'name' => 'Dapur', 'status' => 'active']);
        $item = $list->items()->create(['ingredient_id' => $ingredient->id, 'item_name' => 'Beras', 'quantity' => 500, 'unit' => 'gram', 'is_purchased' => true]);
        Inventory::create(['user_id' => $user->id, 'ingredient_id' => $ingredient->id, 'quantity' => 100, 'minimum_stock' => 0, 'expiry_date' => today()->subDay()]);
        $this->actingAs($user);
        Livewire::test(ShoppingItems::class, ['listId' => $list->id])->call('addToStock', $item->id)->assertDispatched('inventory-saved')->assertSee('Masuk stok');
        $this->assertNotNull($item->fresh()->stock_added_at);
        $this->assertFalse(app(ShoppingStock::class)->add($user->id, $list->id, $item->id));
        $this->assertSame(2, Inventory::where('user_id', $user->id)->count());
        $this->assertDatabaseHas('inventory', ['user_id' => $user->id, 'ingredient_id' => $ingredient->id, 'quantity' => 500, 'expiry_date' => null]);
        Livewire::test(ShoppingItems::class, ['listId' => $list->id])->call('togglePurchased', $item->id)->assertHasErrors(['stock']);
        $this->assertTrue($item->fresh()->is_purchased);
    }

    public function test_unpurchased_or_wrong_unit_is_not_imported(): void
    {
        $user = User::factory()->create();
        $ingredient = Ingredient::create(['name' => 'Beras', 'unit' => 'gram']);
        $list = ShoppingList::create(['user_id' => $user->id, 'name' => 'Dapur', 'status' => 'active']);
        $item = $list->items()->create(['ingredient_id' => $ingredient->id, 'item_name' => 'Beras', 'quantity' => 1, 'unit' => 'kg', 'is_purchased' => true]);
        $this->actingAs($user);
        Livewire::test(ShoppingItems::class, ['listId' => $list->id])->call('addToStock', $item->id)->assertHasErrors(['stock']);
        $item->update(['unit' => 'gram', 'is_purchased' => false]);
        Livewire::test(ShoppingItems::class, ['listId' => $list->id])->call('addToStock', $item->id)->assertHasErrors(['stock']);
        $this->assertDatabaseCount('inventory', 0);
        $this->assertNull($item->fresh()->stock_added_at);
    }

    public function test_expired_stock_is_not_used_for_recipe_suggestions(): void
    {
        $user = User::factory()->create();
        $ingredient = Ingredient::create(['name' => 'Beras', 'unit' => 'gram']);
        $recipe = Recipe::create(['title' => 'Nasi', 'difficulty' => 'easy', 'cooking_time' => 20, 'estimated_cost' => 5000]);
        $recipe->ingredients()->attach($ingredient->id, ['quantity' => 100]);
        Inventory::create(['user_id' => $user->id, 'ingredient_id' => $ingredient->id, 'quantity' => 200, 'minimum_stock' => 0, 'expiry_date' => today()->subDay()]);
        $this->assertTrue(app(RecipeSuggester::class)->forUser($user)->isEmpty());
        Inventory::create(['user_id' => $user->id, 'ingredient_id' => $ingredient->id, 'quantity' => 100, 'minimum_stock' => 0, 'expiry_date' => today()->addDay()]);
        $row = app(RecipeSuggester::class)->forUser($user)->sole();
        $this->assertSame(100, $row['percent']);
    }

    public function test_foreign_list_is_not_imported(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $list = ShoppingList::create(['user_id' => $owner->id, 'name' => 'Pribadi', 'status' => 'active']);
        $item = $list->items()->create(['item_name' => 'Beras', 'quantity' => 1, 'is_purchased' => true]);
        $this->expectException(ModelNotFoundException::class);
        app(ShoppingStock::class)->add($other->id, $list->id, $item->id);
    }
}
