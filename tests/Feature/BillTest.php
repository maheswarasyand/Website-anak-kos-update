<?php

namespace Tests\Feature;

use App\Filament\Resources\Bills\Pages\CreateBills;
use App\Livewire\Bills\BillForm;
use App\Livewire\Bills\BillList;
use App\Livewire\Chat\ChatWidget;
use App\Livewire\Topbar;
use App\Models\Bill;
use App\Models\Budget;
use App\Models\ChatMessage;
use App\Models\Expense;
use App\Models\User;
use App\Notifications\BillsDueNotification;
use App\Services\BillService;
use App\Services\InsightService;
use App\Services\KostBotActions;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class BillTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function bill(User $user, array $attributes = []): Bill
    {
        return Bill::query()->create(array_merge([
            'user_id' => $user->id,
            'title' => 'Sewa kos',
            'category' => 'Sewa kos',
            'amount' => 1200000,
            'due_date' => now()->addDays(5)->toDateString(),
            'status' => 'unpaid',
            'is_recurring' => false,
        ], $attributes));
    }

    private function budget(User $user): Budget
    {
        return Budget::query()->create([
            'user_id' => $user->id, 'month' => now()->month, 'year' => now()->year,
            'total_budget' => 3000000, 'saving_target' => 0,
        ]);
    }

    public function test_paying_a_bill_records_an_expense_once_and_creates_the_next_monthly_bill(): void
    {
        Carbon::setTestNow('2026-01-20 10:00:00');
        $user = User::factory()->create();
        $budget = $this->budget($user);
        $bill = $this->bill($user, ['title' => 'Sewa kos', 'due_date' => '2026-01-31', 'due_day' => 31, 'is_recurring' => true]);

        $result = app(BillService::class)->markPaid($bill);

        $this->assertTrue($result['bill']->isPaid());
        $this->assertNotNull($result['bill']->paid_at);
        $this->assertDatabaseHas('expenses', ['budget_id' => $budget->id, 'user_id' => $user->id, 'category' => 'Kos', 'amount' => 1200000, 'description' => 'Sewa kos']);
        $this->assertSame('2026-02-28', $result['next']->due_date->toDateString());
        $this->assertSame(31, $result['next']->due_day);

        // Dilunasi lagi: tidak ada pengeluaran atau tagihan ganda.
        $service = app(BillService::class);
        $service->markUnpaid($bill->fresh());
        $again = $service->markPaid($bill->fresh());

        $this->assertNull($again['expense']);
        $this->assertNull($again['next']);
        $this->assertSame(1, Expense::query()->where('user_id', $user->id)->count());
        $this->assertSame(2, Bill::query()->where('user_id', $user->id)->count());

        // Tagihan Februari menghasilkan 31 Maret (hari asli dipertahankan).
        $february = Bill::query()->whereDate('due_date', '2026-02-28')->firstOrFail();
        $this->assertSame('2026-03-31', $service->createNextBill($february)->due_date->toDateString());
    }

    public function test_paying_without_a_budget_still_works_and_non_recurring_bills_do_not_repeat(): void
    {
        $user = User::factory()->create();
        $bill = $this->bill($user);

        $result = app(BillService::class)->markPaid($bill);

        $this->assertTrue($result['bill']->isPaid());
        $this->assertNull($result['expense']);
        $this->assertNull($result['next']);
        $this->assertSame(0, Expense::query()->count());
    }

    public function test_user_can_add_edit_pay_filter_and_delete_bills_in_the_app(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->budget($user);

        Livewire::test(BillForm::class)
            ->call('open')
            ->set('title', 'Listrik')
            ->set('category', 'Listrik')
            ->set('amount', '150000')
            ->set('due_date', now()->addDays(2)->format('Y-m-d'))
            ->set('is_recurring', true)
            ->call('save')
            ->assertHasNoErrors();

        $bill = Bill::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame(150000, $bill->amount);
        $this->assertTrue($bill->is_recurring);
        $this->assertSame(now()->addDays(2)->day, $bill->due_day);

        Livewire::test(BillList::class)
            ->assertSee('Listrik')
            ->assertSee('Jatuh tempo 2 hari lagi')
            ->call('togglePaid', $bill->id)
            ->assertSee('ditandai lunas')
            ->assertSee('Dicatat sebagai pengeluaran')
            ->assertSee('Tagihan bulan depan dibuat otomatis')
            ->call('setFilter', 'lunas')
            ->assertSee('Lunas')
            ->call('delete', $bill->id);

        $this->assertDatabaseMissing('bills', ['id' => $bill->id]);
    }

    public function test_bill_form_validates_input(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(BillForm::class)
            ->call('open')
            ->set('title', '')
            ->set('amount', '-5')
            ->set('category', 'Tidak ada')
            ->call('save')
            ->assertHasErrors(['title', 'amount', 'category']);
    }

    public function test_users_cannot_touch_other_peoples_bills(): void
    {
        $owner = User::factory()->create();
        $bill = $this->bill($owner);
        $this->actingAs(User::factory()->create());

        try {
            Livewire::test(BillList::class)->call('togglePaid', $bill->id);
            $this->fail('Tagihan milik orang lain seharusnya tidak bisa diubah.');
        } catch (ModelNotFoundException) {
            // yang diharapkan: 404
        }

        $this->assertSame('unpaid', $bill->fresh()->status);
    }

    public function test_reminder_command_emails_due_and_overdue_bills_once_per_day(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $soon = $this->bill($user, ['title' => 'Segera', 'due_date' => now()->addDays(2)->toDateString()]);
        $late = $this->bill($user, ['title' => 'Terlambat', 'due_date' => now()->subDays(3)->toDateString()]);
        $this->bill($user, ['title' => 'Masih jauh', 'due_date' => now()->addDays(20)->toDateString()]);
        $this->bill($user, ['title' => 'Sudah lunas', 'due_date' => now()->subDay()->toDateString(), 'status' => 'paid']);

        $this->artisan('bills:remind')->assertSuccessful();

        Notification::assertSentToTimes($user, BillsDueNotification::class, 1);
        $this->assertNotNull($soon->fresh()->last_reminded_on);
        $this->assertNotNull($late->fresh()->last_reminded_on);

        $this->artisan('bills:remind')->assertSuccessful();
        Notification::assertSentToTimes($user, BillsDueNotification::class, 1);

        Carbon::setTestNow(now()->addDay());
        $this->artisan('bills:remind')->assertSuccessful();
        Notification::assertSentToTimes($user, BillsDueNotification::class, 2);
    }

    public function test_reminder_email_lists_the_bills_and_the_command_is_scheduled(): void
    {
        $user = User::factory()->create(['name' => 'Dhooo']);
        $bills = collect([$this->bill($user, ['title' => 'Wifi', 'category' => 'Internet', 'amount' => 250000, 'due_date' => now()->subDay()->toDateString()])]);

        $mail = (new BillsDueNotification($bills))->toMail($user);

        $this->assertStringContainsString('terlambat', $mail->subject);
        $this->assertStringContainsString('Wifi Rp 250.000', implode("\n", $mail->introLines));
        $this->assertSame(route('bills.index'), $mail->actionUrl);

        Artisan::call('schedule:list');
        $this->assertStringContainsString('bills:remind', Artisan::output());
    }

    public function test_due_bills_show_up_in_notifications_search_and_today_plan(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->bill($user, ['title' => 'Listrik bulan ini', 'category' => 'Listrik', 'due_date' => now()->subDays(2)->toDateString()]);

        Livewire::test(Topbar::class)->call('toggleNotifications')->assertSee('Tagihan terlambat')->assertSee('Listrik bulan ini');
        Livewire::test(Topbar::class)->call('openSearch')->set('search', 'listrik')->assertSee('Listrik bulan ini');
        Livewire::test(Topbar::class)->call('openSearch')->set('search', 'tagihan')->assertSee('Buka halaman Tagihan');

        $plan = app(InsightService::class)->today($user);
        $this->assertSame('Tagihan', $plan['items'][0]['type']);
        $this->assertSame('warn', $plan['items'][0]['tone']);
    }

    public function test_kostbot_can_add_and_settle_bills_from_chat(): void
    {
        $user = User::factory()->create();
        $this->budget($user);
        $actions = new KostBotActions;

        $this->assertStringContainsString('dicatat', $actions->handle($user, 'catat tagihan listrik 150rb tgl 20 rutin'));
        $bill = Bill::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame('Listrik', $bill->category);
        $this->assertSame(150000, $bill->amount);
        $this->assertTrue($bill->is_recurring);
        $this->assertSame(20, $bill->due_date->day);

        $this->assertStringContainsString('Nominal tagihannya belum terbaca', $actions->handle($user, 'catat tagihan wifi'));
        $this->assertStringContainsString('tidak menemukan', $actions->handle($user, 'lunasi tagihan zzz'));

        $reply = $actions->handle($user, 'tagihan listrik sudah lunas');
        $this->assertStringContainsString('ditandai lunas', $reply);
        $this->assertStringContainsString('bulan depan', $reply);
        $this->assertSame('paid', $bill->fresh()->status);
        $this->assertSame(2, Bill::query()->where('user_id', $user->id)->count());
    }

    public function test_kostbot_answers_questions_about_bills(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->bill($user, ['title' => 'Sewa kos November']);

        Livewire::test(ChatWidget::class)->set('message', 'tagihan apa saja yang belum dibayar?')->call('send');

        $reply = ChatMessage::query()->where('sender', 'ai')->latest('id')->value('message');
        $this->assertStringContainsString('Sewa kos November', $reply);
        $this->assertStringContainsString('Rp 1.200.000', $reply);
    }

    public function test_admin_can_create_a_bill_for_a_user(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);
        $owner = User::factory()->create();

        Livewire::test(CreateBills::class)
            ->fillForm([
                'user_id' => $owner->id, 'title' => 'Sewa kos Desember', 'category' => 'Sewa kos',
                'amount' => 1500000, 'due_date' => now()->addDays(10)->toDateString(), 'status' => 'unpaid',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('bills', ['user_id' => $owner->id, 'title' => 'Sewa kos Desember', 'amount' => 1500000]);
    }
}
