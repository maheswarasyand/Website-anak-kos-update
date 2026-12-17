<?php

namespace Tests\Feature;

use App\Filament\Resources\Budgets\Pages\CreateBudgets;
use App\Filament\Resources\ChatSessions\Pages\CreateChatSessions;
use App\Filament\Resources\ChatSessions\Pages\EditChatSessions;
use App\Filament\Resources\ChatSessions\RelationManagers\MessagesRelationManager;
use App\Filament\Resources\Expenses\Pages\CreateExpenses;
use App\Filament\Resources\Ingredients\Pages\CreateIngredients;
use App\Filament\Resources\Inventories\Pages\CreateInventories;
use App\Filament\Resources\Kos\Pages\CreateKos;
use App\Filament\Resources\Kos\Pages\EditKos;
use App\Filament\Resources\Kos\RelationManagers\RoomsRelationManager;
use App\Filament\Resources\Recipes\Pages\CreateRecipes;
use App\Filament\Resources\Recipes\Pages\EditRecipes;
use App\Filament\Resources\Reminders\Pages\CreateReminders;
use App\Filament\Resources\Rooms\Pages\CreateRooms;
use App\Filament\Resources\Schedules\Pages\CreateSchedules;
use App\Filament\Resources\ShoppingLists\Pages\CreateShoppingLists;
use App\Filament\Resources\ShoppingLists\Pages\EditShoppingLists;
use App\Filament\Resources\ShoppingLists\RelationManagers\ItemsRelationManager;
use App\Filament\Resources\Tasks\Pages\CreateTasks;
use App\Filament\Resources\Users\Pages\CreateUsers;
use App\Models\Budget;
use App\Models\ChatSession;
use App\Models\Ingredient;
use App\Models\Kos;
use App\Models\Recipe;
use App\Models\ShoppingList;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminCrudTest extends TestCase
{
    use RefreshDatabase;

    private function actAsAdmin(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);
    }

    public function test_admin_can_open_the_profile_page_to_change_account_and_password(): void
    {
        $this->actAsAdmin();

        $this->get('/admin/profile')->assertOk();
    }

    public function test_admin_can_create_an_expense_owned_by_the_budget_owner(): void
    {
        $this->actAsAdmin();
        $owner = User::factory()->create();
        $budget = Budget::query()->create([
            'user_id' => $owner->id,
            'month' => 10,
            'year' => 2026,
            'total_budget' => 3000000,
            'saving_target' => 0,
        ]);

        Livewire::test(CreateExpenses::class)
            ->fillForm([
                'budget_id' => $budget->id,
                'category' => 'Makan',
                'amount' => 25000,
                'expense_date' => now()->toDateString(),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('expenses', [
            'budget_id' => $budget->id,
            'user_id' => $owner->id,
            'category' => 'Makan',
        ]);
    }

    public function test_admin_can_create_a_user_and_grant_admin_access(): void
    {
        $this->actAsAdmin();

        Livewire::test(CreateUsers::class)
            ->fillForm([
                'name' => 'Pengguna Baru',
                'email' => 'baru@example.com',
                'password' => 'password123',
                'is_admin' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $created = User::query()->where('email', 'baru@example.com')->firstOrFail();
        $this->assertTrue($created->is_admin);
        $this->assertNotSame('password123', $created->password);
    }

    public function test_admin_can_create_a_task_for_a_user(): void
    {
        $this->actAsAdmin();
        $owner = User::factory()->create();

        Livewire::test(CreateTasks::class)
            ->fillForm([
                'user_id' => $owner->id,
                'title' => 'Kumpulkan laporan',
                'priority' => 'high',
                'status' => 'pending',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('tasks', ['user_id' => $owner->id, 'title' => 'Kumpulkan laporan', 'priority' => 'high']);
    }

    public function test_admin_can_create_a_kos_and_rooms_but_not_two_rooms_in_the_same_spot(): void
    {
        $this->actAsAdmin();

        Livewire::test(CreateKos::class)
            ->fillForm([
                'name' => 'Kos Uji Coba',
                'slug' => 'kos-uji-coba',
                'area' => 'Meruya',
                'city' => 'Jakarta Barat',
                'gender_type' => 'campur',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $kos = Kos::query()->where('slug', 'kos-uji-coba')->firstOrFail();
        $room = [
            'kos_id' => $kos->id,
            'name' => 'Kamar 1',
            'floor' => 1,
            'slot' => 0,
            'price' => 1000000,
            'status' => 'tersedia',
        ];

        Livewire::test(CreateRooms::class)->fillForm($room)->call('create')->assertHasNoFormErrors();
        $this->assertDatabaseHas('rooms', ['kos_id' => $kos->id, 'name' => 'Kamar 1']);

        Livewire::test(CreateRooms::class)
            ->fillForm(array_merge($room, ['name' => 'Kamar 2']))
            ->call('create')
            ->assertHasFormErrors(['slot']);
    }

    public function test_admin_can_create_edit_and_delete_a_recipe_with_ingredients(): void
    {
        $this->actAsAdmin();
        $rice = Ingredient::query()->create(['name' => 'Beras Uji', 'unit' => 'gram']);
        $egg = Ingredient::query()->create(['name' => 'Telur Uji', 'unit' => 'butir']);

        Livewire::test(CreateRecipes::class)
            ->fillForm([
                'title' => 'Nasi Telur Uji',
                'difficulty' => 'easy',
                'cooking_time' => 15,
                'estimated_cost' => 12000,
                'recipeIngredients' => [
                    ['ingredient_id' => $rice->id, 'quantity' => 200],
                    ['ingredient_id' => $egg->id, 'quantity' => 2],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $recipe = Recipe::query()->where('title', 'Nasi Telur Uji')->firstOrFail();
        $this->assertSame(2, $recipe->recipeIngredients()->count());
        $this->assertSame(2, $recipe->ingredients()->count());

        Livewire::test(EditRecipes::class, ['record' => $recipe->getRouteKey()])
            ->fillForm(['title' => 'Nasi Telur Uji Edit', 'cooking_time' => 20])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('recipes', ['id' => $recipe->id, 'title' => 'Nasi Telur Uji Edit', 'cooking_time' => 20]);

        Livewire::test(EditRecipes::class, ['record' => $recipe->getRouteKey()])
            ->callAction(DeleteAction::class);

        $this->assertDatabaseMissing('recipes', ['id' => $recipe->id]);
        $this->assertDatabaseMissing('recipe_ingredients', ['recipe_id' => $recipe->id]);
    }

    public function test_admin_can_create_an_ingredient_but_not_a_duplicate_name(): void
    {
        $this->actAsAdmin();

        Livewire::test(CreateIngredients::class)
            ->fillForm(['name' => 'Garam Uji', 'unit' => 'sdt'])
            ->call('create')
            ->assertHasNoFormErrors();
        $this->assertDatabaseHas('ingredients', ['name' => 'Garam Uji']);

        Livewire::test(CreateIngredients::class)
            ->fillForm(['name' => 'Garam Uji', 'unit' => 'sdt'])
            ->call('create')
            ->assertHasFormErrors(['name']);
    }

    public function test_admin_can_create_budgets_schedules_reminders_shopping_lists_inventory_and_chats(): void
    {
        $this->actAsAdmin();
        $owner = User::factory()->create();
        $ingredient = Ingredient::query()->create(['name' => 'Gula Uji', 'unit' => 'gram']);

        Livewire::test(CreateBudgets::class)
            ->fillForm(['user_id' => $owner->id, 'month' => 11, 'year' => 2026, 'total_budget' => 2500000, 'saving_target' => 300000])
            ->call('create')->assertHasNoFormErrors();
        $this->assertDatabaseHas('budgets', ['user_id' => $owner->id, 'month' => 11, 'total_budget' => 2500000]);

        Livewire::test(CreateSchedules::class)
            ->fillForm(['user_id' => $owner->id, 'title' => 'Kuliah Pagi', 'start_time' => now()->addDay()->setTime(8, 0), 'end_time' => now()->addDay()->setTime(10, 0)])
            ->call('create')->assertHasNoFormErrors();
        $this->assertDatabaseHas('schedules', ['user_id' => $owner->id, 'title' => 'Kuliah Pagi']);

        Livewire::test(CreateReminders::class)
            ->fillForm(['user_id' => $owner->id, 'title' => 'Bayar listrik', 'reminder_time' => now()->addDays(2)->setTime(9, 0)])
            ->call('create')->assertHasNoFormErrors();
        $this->assertDatabaseHas('reminders', ['user_id' => $owner->id, 'title' => 'Bayar listrik']);

        Livewire::test(CreateShoppingLists::class)
            ->fillForm(['user_id' => $owner->id, 'name' => 'Belanja bulanan', 'status' => 'active'])
            ->call('create')->assertHasNoFormErrors();
        $this->assertDatabaseHas('shopping_lists', ['user_id' => $owner->id, 'name' => 'Belanja bulanan']);

        Livewire::test(CreateInventories::class)
            ->fillForm(['user_id' => $owner->id, 'ingredient_id' => $ingredient->id, 'quantity' => 500, 'minimum_stock' => 100])
            ->call('create')->assertHasNoFormErrors();
        $this->assertDatabaseHas('inventory', ['user_id' => $owner->id, 'ingredient_id' => $ingredient->id]);

        Livewire::test(CreateChatSessions::class)
            ->fillForm(['user_id' => $owner->id, 'title' => 'Obrolan admin'])
            ->call('create')->assertHasNoFormErrors();
        $this->assertDatabaseHas('chat_sessions', ['user_id' => $owner->id, 'title' => 'Obrolan admin']);
    }

    public function test_admin_can_manage_rooms_items_and_messages_from_their_parent_pages(): void
    {
        $this->actAsAdmin();
        $owner = User::factory()->create();

        $kos = Kos::query()->create(['name' => 'Kos Induk', 'slug' => 'kos-induk', 'area' => 'Meruya', 'city' => 'Jakarta Barat', 'gender_type' => 'campur', 'is_active' => true]);
        Livewire::test(RoomsRelationManager::class, ['ownerRecord' => $kos, 'pageClass' => EditKos::class])
            ->callTableAction(CreateAction::class, data: ['name' => 'Kamar Baru', 'floor' => 1, 'slot' => 1, 'price' => 900000, 'status' => 'tersedia'])
            ->assertHasNoTableActionErrors();
        $this->assertDatabaseHas('rooms', ['kos_id' => $kos->id, 'name' => 'Kamar Baru', 'slot' => 1]);

        Livewire::test(RoomsRelationManager::class, ['ownerRecord' => $kos, 'pageClass' => EditKos::class])
            ->callTableAction(CreateAction::class, data: ['name' => 'Kamar Kembar', 'floor' => 1, 'slot' => 1, 'price' => 900000, 'status' => 'tersedia'])
            ->assertHasTableActionErrors(['slot']);

        $list = ShoppingList::query()->create(['user_id' => $owner->id, 'name' => 'Daftar uji', 'status' => 'active']);
        Livewire::test(ItemsRelationManager::class, ['ownerRecord' => $list, 'pageClass' => EditShoppingLists::class])
            ->callTableAction(CreateAction::class, data: ['item_name' => 'Sabun', 'quantity' => 2, 'unit' => 'pcs', 'estimated_price' => 8000])
            ->assertHasNoTableActionErrors();
        $this->assertDatabaseHas('shopping_items', ['shopping_list_id' => $list->id, 'item_name' => 'Sabun']);

        $session = ChatSession::query()->create(['user_id' => $owner->id, 'title' => 'Obrolan']);
        Livewire::test(MessagesRelationManager::class, ['ownerRecord' => $session, 'pageClass' => EditChatSessions::class])
            ->callTableAction(CreateAction::class, data: ['sender' => 'user', 'message' => 'Halo dari admin'])
            ->assertHasNoTableActionErrors();
        $this->assertDatabaseHas('chat_messages', ['session_id' => $session->id, 'message' => 'Halo dari admin']);
    }
}
