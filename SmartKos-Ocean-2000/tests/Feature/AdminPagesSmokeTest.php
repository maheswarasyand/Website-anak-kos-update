<?php

namespace Tests\Feature;

use App\Filament\Resources\ChatSessions\Pages\EditChatSessions;
use App\Filament\Resources\ChatSessions\RelationManagers\MessagesRelationManager;
use App\Filament\Resources\Kos\Pages\EditKos;
use App\Filament\Resources\Kos\RelationManagers\RoomsRelationManager;
use App\Filament\Resources\ShoppingLists\Pages\EditShoppingLists;
use App\Filament\Resources\ShoppingLists\RelationManagers\ItemsRelationManager;
use App\Filament\Widgets\KosStatsOverview;
use App\Models\Bill;
use App\Models\Budget;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Models\Expense;
use App\Models\Ingredient;
use App\Models\Inventory;
use App\Models\Kos;
use App\Models\MealPlan;
use App\Models\Recipe;
use App\Models\Reminder;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\ShoppingItem;
use App\Models\ShoppingList;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\KosSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Membuka halaman daftar, tambah, dan ubah SEMUA resource admin dengan data nyata,
 * supaya error relasi, kolom, atau format langsung ketahuan.
 */
class AdminPagesSmokeTest extends TestCase
{
    use RefreshDatabase;

    private function seedEverything(): void
    {
        $this->seed(KosSeeder::class);

        $owner = User::factory()->create();
        $budget = Budget::query()->create([
            'user_id' => $owner->id, 'month' => now()->month, 'year' => now()->year,
            'total_budget' => 3000000, 'saving_target' => 500000,
        ]);

        $expense = new Expense;
        $expense->forceFill([
            'user_id' => $owner->id, 'budget_id' => $budget->id, 'category' => 'Makan',
            'description' => 'Makan siang', 'amount' => 25000, 'expense_date' => now()->toDateString(),
        ])->save();

        Bill::query()->create(['user_id' => $owner->id, 'title' => 'Sewa uji', 'category' => 'Sewa kos', 'amount' => 1000000, 'due_date' => now()->addDays(3), 'status' => 'unpaid']);
        Task::query()->create(['user_id' => $owner->id, 'title' => 'Tugas uji', 'priority' => 'high', 'status' => 'pending', 'due_date' => now()->addDay()]);
        Schedule::query()->create(['user_id' => $owner->id, 'title' => 'Kuliah', 'start_time' => now(), 'end_time' => now()->addHour()]);
        Reminder::query()->create(['user_id' => $owner->id, 'title' => 'Bayar kos', 'reminder_time' => now()->addDay()]);

        $list = ShoppingList::query()->create(['user_id' => $owner->id, 'name' => 'Belanja mingguan', 'status' => 'active']);

        $rice = Ingredient::query()->create(['name' => 'Beras Smoke', 'unit' => 'gram']);
        $item = new ShoppingItem;
        $item->forceFill(['shopping_list_id' => $list->id, 'ingredient_id' => $rice->id, 'item_name' => 'Beras', 'quantity' => 1, 'unit' => 'kg', 'estimated_price' => 15000, 'is_purchased' => false])->save();

        $recipe = Recipe::query()->create(['title' => 'Nasi Smoke', 'difficulty' => 'easy', 'cooking_time' => 10, 'estimated_cost' => 9000]);
        $recipe->recipeIngredients()->create(['ingredient_id' => $rice->id, 'quantity' => 100]);

        MealPlan::query()->create(['user_id' => $owner->id, 'plan_date' => now()->toDateString(), 'slot' => 'sarapan', 'recipe_id' => $recipe->id]);

        $inventory = new Inventory;
        $inventory->forceFill(['user_id' => $owner->id, 'ingredient_id' => $rice->id, 'quantity' => 2, 'minimum_stock' => 5])->save();

        $session = ChatSession::query()->create(['user_id' => $owner->id, 'title' => 'Obrolan uji']);
        $message = new ChatMessage;
        $message->forceFill(['session_id' => $session->id, 'sender' => 'user', 'message' => 'Halo', 'created_at' => now()])->save();
    }

    public function test_every_admin_resource_list_create_and_edit_page_renders(): void
    {
        $this->seedEverything();

        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);

        $resources = Filament::getPanel('admin')->getResources();
        $this->assertGreaterThanOrEqual(13, count($resources));

        foreach ($resources as $resource) {
            $this->get($resource::getUrl('index'))->assertOk();
            $this->get($resource::getUrl('create'))->assertOk();

            $recordQuery = $resource::getModel()::query();

            if (in_array($resource::getModel(), [Kos::class, Room::class], true)) {
                $recordQuery->orderByDesc('id');
            }

            $record = $recordQuery->first();
            $this->assertNotNull($record, 'Tidak ada data uji untuk '.$resource);

            $this->get($resource::getUrl('edit', ['record' => $record]))->assertOk();

            // Menjalankan query tabel, kolom relasi, dan format kolom.
            $list = $resource::getPages()['index']->getPage();
            $table = Livewire::test($list)->assertSuccessful();

            if (in_array($resource::getModel(), [Kos::class, Room::class], true)) {
                $table->sortTable('id', 'desc');
            }

            $table->assertCanSeeTableRecords([$record]);
        }
    }

    public function test_relation_managers_render_with_their_records(): void
    {
        $this->seedEverything();

        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);

        $kos = Kos::query()->firstOrFail();
        Livewire::test(RoomsRelationManager::class, ['ownerRecord' => $kos, 'pageClass' => EditKos::class])
            ->assertSuccessful()
            ->assertCanSeeTableRecords($kos->rooms);

        $list = ShoppingList::query()->firstOrFail();
        Livewire::test(ItemsRelationManager::class, ['ownerRecord' => $list, 'pageClass' => EditShoppingLists::class])
            ->assertSuccessful()
            ->assertCanSeeTableRecords($list->items);

        $session = ChatSession::query()->firstOrFail();
        Livewire::test(MessagesRelationManager::class, ['ownerRecord' => $session, 'pageClass' => EditChatSessions::class])
            ->assertSuccessful()
            ->assertCanSeeTableRecords($session->messages);
    }

    public function test_admin_dashboard_widgets_render(): void
    {
        $this->seedEverything();

        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin)->get('/admin')->assertOk();

        Livewire::test(KosStatsOverview::class)
            ->assertSuccessful()
            ->assertSee('Kos aktif')
            ->assertSee('Kamar tersedia');
    }
}
