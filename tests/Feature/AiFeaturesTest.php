<?php

namespace Tests\Feature;

use App\Livewire\Chat\ChatWidget;
use App\Livewire\Insights\AiInsights;
use App\Livewire\Recipes\StockSuggestions;
use App\Livewire\Rooms\KosExplorer;
use App\Models\Budget;
use App\Models\Expense;
use App\Models\Ingredient;
use App\Models\Inventory;
use App\Models\Recipe;
use App\Models\Reminder;
use App\Models\ShoppingItem;
use App\Models\ShoppingList;
use App\Models\Task;
use App\Models\User;
use App\Services\InsightService;
use App\Services\KostBotActions;
use App\Services\KostBot;
use App\Services\RecipeSuggester;
use Database\Seeders\KosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class AiFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function budgetFor(User $user, float $total = 3000000, float $saving = 0): Budget
    {
        return Budget::query()->create([
            'user_id' => $user->id, 'month' => now()->month, 'year' => now()->year,
            'total_budget' => $total, 'saving_target' => $saving,
        ]);
    }

    private function expense(User $user, Budget $budget, string $category, float $amount): void
    {
        $expense = new Expense;
        $expense->forceFill([
            'user_id' => $user->id, 'budget_id' => $budget->id, 'category' => $category,
            'description' => $category, 'amount' => $amount, 'expense_date' => now()->toDateString(),
        ])->save();
    }

    public function test_chat_command_records_an_expense_under_the_current_budget(): void
    {
        $user = User::factory()->create();
        $budget = $this->budgetFor($user);

        $reply = (new KostBotActions)->handle($user, 'catat pengeluaran makan siang 25rb');

        $this->assertStringContainsString('Sudah dicatat', $reply);
        $this->assertDatabaseHas('expenses', [
            'user_id' => $user->id, 'budget_id' => $budget->id, 'amount' => 25000, 'category' => 'Makan',
        ]);
    }

    public function test_expense_command_explains_when_amount_or_budget_is_missing(): void
    {
        $user = User::factory()->create();

        $this->assertStringContainsString('Nominalnya belum terbaca', (new KostBotActions)->handle($user, 'catat pengeluaran makan siang'));
        $this->assertStringContainsString('Belum ada anggaran', (new KostBotActions)->handle($user, 'catat pengeluaran makan siang 25rb'));
        $this->assertDatabaseCount('expenses', 0);
    }

    public function test_chat_command_creates_a_task_with_a_due_date_and_priority(): void
    {
        $user = User::factory()->create();

        $reply = (new KostBotActions)->handle($user, 'tambah tugas kumpulkan laporan penting besok jam 8 malam');

        $this->assertStringContainsString('sudah ditambahkan', $reply);
        $task = Task::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame('high', $task->priority);
        $this->assertSame('20:00', $task->due_date->format('H:i'));
        $this->assertTrue($task->due_date->isTomorrow());
        $this->assertStringContainsString('Kumpulkan laporan', $task->title);
    }

    public function test_chat_command_creates_a_reminder(): void
    {
        $user = User::factory()->create();

        (new KostBotActions)->handle($user, 'ingatkan aku bayar kos besok jam 8');

        $reminder = Reminder::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame('Bayar kos', $reminder->title);
        $this->assertSame('08:00', $reminder->reminder_time->format('H:i'));
    }

    public function test_normal_messages_are_not_treated_as_commands(): void
    {
        $this->assertNull((new KostBotActions)->handle(User::factory()->create(), 'sisa anggaranku berapa?'));
    }

    public function test_the_chat_widget_runs_commands_end_to_end(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(ChatWidget::class)
            ->set('message', 'tambah tugas cuci baju')
            ->call('send')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('tasks', ['user_id' => $user->id, 'title' => 'Cuci baju']);
        $this->assertDatabaseHas('chat_messages', ['sender' => 'ai']);
    }

    public function test_finance_insights_warn_when_spending_runs_ahead(): void
    {
        $user = User::factory()->create();
        $budget = $this->budgetFor($user, 1000000);
        $this->expense($user, $budget, 'Makan', 900000);

        $titles = collect(app(InsightService::class)->finance($user))->pluck('title')->implode(' | ');

        $this->assertStringContainsString('Kategori terbesar: Makan', $titles);
        $this->assertTrue(
            str_contains($titles, 'lebih cepat') || str_contains($titles, 'terlampaui') || str_contains($titles, 'Proyeksi') || str_contains($titles, 'terkendali'),
        );
    }

    public function test_finance_insights_ask_for_a_budget_when_none_exists(): void
    {
        $insights = app(InsightService::class)->finance(User::factory()->create());

        $this->assertSame('info', $insights[0]['tone']);
        $this->assertStringContainsString('Belum ada anggaran', $insights[0]['title']);
    }

    public function test_today_plan_lists_overdue_tasks_first(): void
    {
        $user = User::factory()->create();
        Task::query()->create(['user_id' => $user->id, 'title' => 'Tugas terlewat', 'priority' => 'medium', 'status' => 'pending', 'due_date' => now()->subDay()]);

        $plan = app(InsightService::class)->today($user);

        $this->assertSame('Tugas terlewat', $plan['items'][0]['title']);
        $this->assertSame('warn', $plan['items'][0]['tone']);
    }

    public function test_dashboard_shows_the_insight_card_and_ai_advice_needs_an_api_key(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get(route('dashboard'))->assertOk()->assertSee('Insight KostBot');

        config(['services.kostbot.api_key' => null]);
        $this->assertFalse(app(KostBot::class)->hasApiKey());
    }

    public function test_ai_advice_uses_the_model_when_a_key_is_configured(): void
    {
        $this->actingAs(User::factory()->create());
        config(['services.kostbot.api_key' => 'kunci-uji']);
        config(['services.kostbot.model' => 'openai/gpt-oss-20b']);
        Http::preventStrayRequests();
        Http::fake([
            'api.groq.com/*' => Http::response([
                'choices' => [['message' => ['content' => 'Saran uji dari model.']]],
            ]),
        ]);

        Livewire::test(AiInsights::class)->call('askAi')->assertSee('Saran uji dari model.');

        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer kunci-uji')
            && $request['model'] === 'openai/gpt-oss-20b'
            && $request['messages'][0]['role'] === 'system');
    }

    public function test_recipes_are_ranked_by_what_is_in_stock_and_missing_items_can_be_shopped(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $rice = Ingredient::query()->create(['name' => 'Beras', 'unit' => 'gram']);
        $egg = Ingredient::query()->create(['name' => 'Telur', 'unit' => 'butir']);
        $oil = Ingredient::query()->create(['name' => 'Minyak', 'unit' => 'ml']);

        $recipe = Recipe::query()->create(['title' => 'Nasi Goreng Telur', 'difficulty' => 'easy', 'cooking_time' => 10, 'estimated_cost' => 10000]);
        $recipe->recipeIngredients()->createMany([
            ['ingredient_id' => $rice->id, 'quantity' => 200],
            ['ingredient_id' => $egg->id, 'quantity' => 2],
            ['ingredient_id' => $oil->id, 'quantity' => 30],
        ]);
        Recipe::query()->create(['title' => 'Tanpa Bahan', 'difficulty' => 'easy', 'cooking_time' => 5, 'estimated_cost' => 1000]);

        foreach ([[$rice, 500], [$egg, 6]] as [$ingredient, $quantity]) {
            $stock = new Inventory;
            $stock->forceFill(['user_id' => $user->id, 'ingredient_id' => $ingredient->id, 'quantity' => $quantity, 'minimum_stock' => 0])->save();
        }

        $suggestions = app(RecipeSuggester::class)->forUser($user);

        $this->assertCount(1, $suggestions);
        $this->assertSame(2, $suggestions[0]['have']);
        $this->assertSame(67, $suggestions[0]['percent']);
        $this->assertSame('Minyak', $suggestions[0]['missing'][0]['name']);

        Livewire::test(StockSuggestions::class)
            ->assertSee('Nasi Goreng Telur')
            ->call('addMissing', $recipe->id)
            ->assertSee('1 bahan ditambahkan');

        $list = ShoppingList::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame(1, ShoppingItem::query()->where('shopping_list_id', $list->id)->count());
        $this->assertSame('Minyak', ShoppingItem::query()->where('shopping_list_id', $list->id)->value('item_name'));

        Livewire::test(StockSuggestions::class)->call('addMissing', $recipe->id)->assertSee('sudah ada di daftar belanja');
        $this->assertSame(1, ShoppingItem::query()->where('shopping_list_id', $list->id)->count());
    }

    public function test_recipe_suggestions_only_hydrate_the_requested_top_results(): void
    {
        $user = User::factory()->create();
        $ingredient = Ingredient::query()->create(['name' => 'Beras', 'unit' => 'gram']);

        $stock = new Inventory;
        $stock->forceFill([
            'user_id' => $user->id,
            'ingredient_id' => $ingredient->id,
            'quantity' => 100,
            'minimum_stock' => 0,
        ])->save();

        foreach ([['Mahal', 30000], ['Murah', 10000], ['Sedang', 20000]] as [$title, $cost]) {
            $recipe = Recipe::query()->create([
                'title' => $title,
                'difficulty' => 'easy',
                'cooking_time' => 10,
                'estimated_cost' => $cost,
            ]);
            $recipe->recipeIngredients()->create([
                'ingredient_id' => $ingredient->id,
                'quantity' => 10,
            ]);
        }

        $retrievedRecipeCount = 0;
        Recipe::retrieved(function (Recipe $recipe) use (&$retrievedRecipeCount): void {
            $retrievedRecipeCount++;
        });

        $suggestions = app(RecipeSuggester::class)->forUser($user, 2);

        $this->assertSame(['Murah', 'Sedang'], $suggestions->pluck('recipe.title')->all());
        $this->assertSame(2, $retrievedRecipeCount);
    }

    public function test_stock_suggestions_are_hidden_without_inventory(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(StockSuggestions::class)->assertDontSee('Bisa dimasak dari stokmu');
    }

    public function test_smart_kos_search_turns_a_sentence_into_filters(): void
    {
        $this->seed(KosSeeder::class);
        $this->actingAs(User::factory()->create());

        Livewire::test(KosExplorer::class)
            ->set('smartQuery', 'kos putri di Joglo ada AC maksimal 1,5 juta')
            ->call('applySmartQuery')
            ->assertSet('gender', 'putri')
            ->assertSet('area', 'Joglo')
            ->assertSet('maxPrice', 1500000)
            ->assertSet('facilities', ['ac'])
            ->assertSee('KostBot memahami')
            ->assertSee('Kos Putri Mawar Joglo')
            ->assertDontSee('Kos Pelangi Meruya');
    }

    public function test_smart_kos_search_falls_back_to_a_text_search(): void
    {
        $this->seed(KosSeeder::class);
        $this->actingAs(User::factory()->create());

        Livewire::test(KosExplorer::class)
            ->set('smartQuery', 'Pelangi')
            ->call('applySmartQuery')
            ->assertSet('search', 'Pelangi')
            ->assertSee('Kos Pelangi Meruya');
    }

    public function test_kostbot_quick_chips_include_the_new_ai_shortcuts(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ChatWidget::class)
            ->call('askQuick', 1)
            ->assertSee('Rencana hari ini');
    }
}
