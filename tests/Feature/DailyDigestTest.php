<?php

namespace Tests\Feature;

use App\Livewire\Insights\AiInsights;
use App\Models\Reminder;
use App\Models\Task;
use App\Models\User;
use App\Notifications\DailyDigestNotification;
use App\Services\InsightService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class DailyDigestTest extends TestCase
{
    use RefreshDatabase;

    private function optedIn(bool $value = true): User
    {
        $user = User::factory()->create();
        $user->forceFill(['daily_digest' => $value])->save();

        return $user;
    }

    public function test_users_can_switch_the_morning_digest_on_and_off_from_the_dashboard_card(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->assertFalse((bool) $user->fresh()->daily_digest);

        Livewire::test(AiInsights::class)
            ->assertSee('Kirim ringkasan pagi ke email')
            ->call('toggleDigest')
            ->assertSet('digest', true)
            ->assertSee('Ringkasan pagi aktif')
            ->call('toggleDigest')
            ->assertSet('digest', false)
            ->assertSee('Ringkasan pagi dimatikan');

        $this->assertFalse((bool) $user->fresh()->daily_digest);
    }

    public function test_the_command_only_emails_opted_in_users_who_have_something_today(): void
    {
        Notification::fake();

        $busy = $this->optedIn();
        Task::query()->create(['user_id' => $busy->id, 'title' => 'Laporan praktikum', 'priority' => 'high', 'status' => 'pending', 'due_date' => now()->addHour()]);

        $quiet = $this->optedIn();           // aktif, tetapi harinya kosong
        $declined = $this->optedIn(false);   // tidak mengaktifkan
        Task::query()->create(['user_id' => $declined->id, 'title' => 'Tugas lain', 'priority' => 'low', 'status' => 'pending', 'due_date' => now()->addHour()]);

        $this->artisan('digest:send')->assertSuccessful();

        Notification::assertSentToTimes($busy, DailyDigestNotification::class, 1);
        Notification::assertNotSentTo($quiet, DailyDigestNotification::class);
        Notification::assertNotSentTo($declined, DailyDigestNotification::class);
    }

    public function test_the_digest_email_lists_todays_agenda_and_the_command_is_scheduled(): void
    {
        $user = $this->optedIn();
        Task::query()->create(['user_id' => $user->id, 'title' => 'Kumpulkan makalah', 'priority' => 'medium', 'status' => 'pending', 'due_date' => now()->addHour()]);
        Reminder::query()->create(['user_id' => $user->id, 'title' => 'Bayar galon', 'reminder_time' => now()->addMinutes(30)]);

        $insights = app(InsightService::class);
        $mail = (new DailyDigestNotification($insights->today($user), $insights->finance($user)))->toMail($user);

        $lines = implode("\n", $mail->introLines);
        $this->assertStringContainsString('Kumpulkan makalah', $lines);
        $this->assertStringContainsString('Bayar galon', $lines);
        $this->assertStringContainsString('Keuanganmu:', $lines);
        $this->assertSame(route('dashboard'), $mail->actionUrl);

        Artisan::call('schedule:list');
        $this->assertStringContainsString('digest:send', Artisan::output());
    }
}
