<?php

namespace Tests\Feature;

use App\Filament\Resources\MealPlans\Pages\CreateMealPlans;
use App\Livewire\Chat\ChatWidget;
use App\Livewire\Meals\WeeklyPlanner;
use App\Models\ChatMessage;
use App\Models\Ingredient;
use App\Models\Inventory;
use App\Models\MealPlan;
use App\Models\Recipe;
use App\Models\ShoppingItem;
use App\Models\User;
use App\Services\InsightService;
use App\Services\KostBotActions;
use App\Services\MealPlanner;
use Carbon\Carbon;
use Database\Seeders\GayaHidup\MealPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class MealPlannerTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * @param  array<int, int>  $costs
     * @return array<int, Recipe>
     */
    private function recipes(array $costs = [6000, 9000, 12000, 15000, 20000, 28000, 40000]): array
    {
        return collect($costs)->map(fn (int $cost, int $i): Recipe => Recipe::query()->create([
            'title' => 'Resep '.($i + 1), 'difficulty' => 'easy', 'cooking_time' => 15, 'estimated_cost' => $cost,
        ]))->all();
    }

    public function test_auto_fill_completes_the_week_close_to_the_budget_with_variety(): void
    {
        Carbon::setTestNow('2026-11-04 10:00:00'); // Rabu
        $user = User::factory()->create();
        $this->recipes();
        $planner = app(MealPlanner::class);
        $start = $planner->weekStart();

        $this->assertSame('2026-11-02', $start->toDateString());

        $result = $planner->autoFill($user, $start, 400000);

        $this->assertSame(21, $result['filled']);
        $this->assertFalse($result['over_budget']);
        $this->assertEqualsWithDelta(400000, $result['total'], 40000);
        $this->assertSame(21, MealPlan::query()->where('user_id', $user->id)->count());

        // Tidak ada resep yang sama dua kali dalam satu hari.
        MealPlan::query()->where('user_id', $user->id)->get()->groupBy(fn ($entry) => $entry->plan_date->toDateString())
            ->each(fn ($day) => $this->assertSame($day->count(), $day->pluck('recipe_id')->unique()->count()));

        // Mengisi lagi tidak mengubah apa pun, tetapi "susun ulang" mengganti semuanya.
        $this->assertSame(0, $planner->autoFill($user, $start, 400000)['filled']);
        $this->assertSame(21, $planner->autoFill($user, $start, 400000, true)['filled']);
        $this->assertSame(21, MealPlan::query()->where('user_id', $user->id)->count());
    }

    public function test_auto_fill_keeps_existing_choices_and_flags_an_impossible_budget(): void
    {
        $user = User::factory()->create();
        $recipes = $this->recipes();
        $planner = app(MealPlanner::class);
        $start = $planner->weekStart();

        $planner->set($user, $start, 'sarapan', $recipes[6]->id);
        $result = $planner->autoFill($user, $start, 20000);

        $this->assertSame(20, $result['filled']);
        $this->assertTrue($result['over_budget']);
        $this->assertSame($recipes[6]->id, MealPlan::query()->where('user_id', $user->id)->whereDate('plan_date', $start->toDateString())->where('slot', 'sarapan')->value('recipe_id'));
    }

    public function test_auto_fill_reports_when_there_are_no_recipes(): void
    {
        $result = app(MealPlanner::class)->autoFill(User::factory()->create(), now(), 300000);

        $this->assertTrue($result['no_recipes']);
        $this->assertSame(0, $result['filled']);
    }

    public function test_week_entries_eager_load_recipe_details_for_totals(): void
    {
        $user = User::factory()->create();
        [$recipe] = $this->recipes([12000]);
        $planner = app(MealPlanner::class);
        $weekStart = $planner->weekStart();

        $planner->set($user, $weekStart, 'sarapan', $recipe->id);
        $entries = $planner->entries($user, $weekStart);
        $entry = $entries->firstOrFail();
        $totals = $planner->totalsFromEntries($entries);

        $this->assertTrue($entry->relationLoaded('recipe'));
        $this->assertSame($recipe->title, $entry->recipe->title);
        $this->assertSame(1, $totals['count']);
        $this->assertSame(12000.0, $totals['total']);
    }

    public function test_meal_plan_seeder_creates_unique_slots_and_can_run_twice(): void
    {
        $user = User::factory()->create();
        $this->recipes([12000]);

        $this->seed(MealPlanSeeder::class);
        $this->assertSame(100, MealPlan::query()->where('user_id', $user->id)->count());

        $this->seed(MealPlanSeeder::class);
        $this->assertSame(100, MealPlan::query()->where('user_id', $user->id)->count());
    }

    public function test_choices_can_be_changed_removed_and_are_validated(): void
    {
        $user = User::factory()->create();
        [$a, $b] = $this->recipes([10000, 20000]);
        $planner = app(MealPlanner::class);
        $day = now()->startOfDay();

        $planner->set($user, $day, 'makan_siang', $a->id);
        $planner->set($user, $day, 'makan_siang', $b->id);
        $this->assertSame(1, MealPlan::query()->where('user_id', $user->id)->count());
        $this->assertSame($b->id, MealPlan::query()->first()->recipe_id);

        $planner->set($user, $day, 'makan_siang', null);
        $this->assertSame(0, MealPlan::query()->count());

        $this->expectException(InvalidArgumentException::class);
        $planner->set($user, $day, 'camilan', $a->id);
    }

    public function test_shopping_list_sums_ingredients_and_subtracts_stock(): void
    {
        $user = User::factory()->create();
        $rice = Ingredient::query()->create(['name' => 'Beras', 'unit' => 'gram']);
        $egg = Ingredient::query()->create(['name' => 'Telur', 'unit' => 'butir']);
        [$friedRice, $omelette] = $this->recipes([12000, 8000]);
        $friedRice->recipeIngredients()->createMany([['ingredient_id' => $rice->id, 'quantity' => 200], ['ingredient_id' => $egg->id, 'quantity' => 2]]);
        $omelette->recipeIngredients()->create(['ingredient_id' => $egg->id, 'quantity' => 3]);

        $stock = new Inventory;
        $stock->forceFill(['user_id' => $user->id, 'ingredient_id' => $rice->id, 'quantity' => 500, 'minimum_stock' => 0])->save();
        $eggStock = new Inventory;
        $eggStock->forceFill(['user_id' => $user->id, 'ingredient_id' => $egg->id, 'quantity' => 1, 'minimum_stock' => 0])->save();

        $planner = app(MealPlanner::class);
        $start = $planner->weekStart();
        $planner->set($user, $start, 'sarapan', $friedRice->id);
        $planner->set($user, $start->copy()->addDay(), 'sarapan', $omelette->id);

        $result = $planner->shoppingList($user, $start);

        $this->assertSame(1, $result['added']);   // nasi cukup di stok, hanya telur yang kurang
        $item = ShoppingItem::query()->where('shopping_list_id', $result['list']->id)->firstOrFail();
        $this->assertSame('Telur', $item->item_name);
        $this->assertEquals(4.0, (float) $item->quantity); // butuh 2 + 3, stok 1

        $again = $planner->shoppingList($user, $start);
        $this->assertSame(0, $again['added']);
        $this->assertSame(1, $again['updated']);
        $this->assertSame(1, ShoppingItem::query()->where('shopping_list_id', $result['list']->id)->count());

        $item->update(['is_purchased' => true]);
        $review = $planner->shoppingList($user, $start);
        $this->assertSame(1, $review['review']);
        $this->assertSame(0, $review['added']);
        $this->assertTrue($item->fresh()->is_purchased);
        $this->assertEquals(4.0, (float) $item->fresh()->quantity);

        $planner->clearWeek($user, $start);
        $this->assertNull($planner->shoppingList($user, $start)['list']);
    }

    public function test_the_planner_page_lets_users_pick_fill_and_clear_menus(): void
    {
        Carbon::setTestNow('2026-11-04 10:00:00');
        $user = User::factory()->create();
        $this->actingAs($user);
        [$first] = $this->recipes();

        $this->get(route('meals.index'))->assertOk()->assertSee('Menu mingguan');

        Livewire::test(WeeklyPlanner::class)
            ->assertSee('02 Nov - 08 Nov 2026')
            ->assertSee('0 dari 21 menu terisi')
            ->call('setRecipe', '2026-11-04', 'sarapan', (string) $first->id)
            ->assertSee('1 dari 21 menu terisi')
            ->call('setRecipe', '2026-11-20', 'sarapan', (string) $first->id)   // di luar minggu ini: diabaikan
            ->assertSee('1 dari 21 menu terisi')
            ->set('budget', '350000')
            ->call('autoFill', false)
            ->assertSee('menu diisi otomatis')
            ->assertSee('21 dari 21 menu terisi')
            ->call('nextWeek')
            ->assertSee('09 Nov - 15 Nov 2026')
            ->assertSee('0 dari 21 menu terisi')
            ->call('thisWeek')
            ->call('makeShoppingList')
            ->assertSee('Tidak ada bahan yang perlu dibeli')
            ->call('clearWeek')
            ->assertSee('21 menu dihapus');

        $this->assertSame(0, MealPlan::query()->count());
    }

    public function test_weekly_budget_starts_empty_until_the_user_enters_an_amount(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(WeeklyPlanner::class)
            ->assertSet('budget', '')
            ->assertSeeHtml('placeholder="Masukkan anggaran"')
            ->assertSee('Rp 0')
            ->assertDontSee('Rp 300.000')
            ->set('budget', '250000')
            ->assertSee('Rp 250.000');
    }

    public function test_a_blank_budget_is_raised_to_the_minimum_instead_of_breaking(): void
    {
        $this->actingAs(User::factory()->create());
        $this->recipes([5000]);

        Livewire::test(WeeklyPlanner::class)->set('budget', '')->call('autoFill', false)->assertSee('Rp 10.000');
    }

    public function test_kostbot_builds_the_week_and_answers_about_todays_menu(): void
    {
        Carbon::setTestNow('2026-11-04 10:00:00');
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->recipes();

        $reply = (new KostBotActions)->handle($user, 'buat menu mingguan 300rb');
        $this->assertStringContainsString('Menu minggu ini terisi 21 slot', $reply);
        $this->assertStringContainsString('Rp 300.000', $reply);

        Livewire::test(ChatWidget::class)->set('message', 'menu hari ini apa?')->call('send');
        $answer = ChatMessage::query()->where('sender', 'ai')->latest('id')->value('message');
        $this->assertStringContainsString('Menu hari ini:', $answer);
        $this->assertStringContainsString('Sarapan:', $answer);

        $plan = app(InsightService::class)->today($user);
        $this->assertSame(3, collect($plan['items'])->where('type', 'Menu')->count());
    }

    public function test_kostbot_explains_when_there_are_no_recipes(): void
    {
        $reply = (new KostBotActions)->handle(User::factory()->create(), 'buat menu mingguan');

        $this->assertStringContainsString('Belum ada resep', $reply);
    }

    public function test_admin_can_create_a_meal_plan_but_not_a_duplicate_slot(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);
        $owner = User::factory()->create();
        [$recipe] = $this->recipes();

        $data = ['user_id' => $owner->id, 'plan_date' => '2026-11-05', 'slot' => 'makan_malam', 'recipe_id' => $recipe->id];

        Livewire::test(CreateMealPlans::class)->fillForm($data)->call('create')->assertHasNoFormErrors();
        $this->assertDatabaseHas('meal_plans', ['user_id' => $owner->id, 'slot' => 'makan_malam']);

        Livewire::test(CreateMealPlans::class)->fillForm($data)->call('create')->assertHasFormErrors(['slot']);
    }
}
