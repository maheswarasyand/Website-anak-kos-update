<?php

namespace Tests\Feature;

use App\Livewire\Topbar;
use App\Models\Reminder;
use App\Models\Schedule;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TopbarTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_finds_the_signed_in_users_records_only(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        Task::query()->create([
            'user_id' => $user->id,
            'title' => 'Prepare exam notes',
            'status' => 'pending',
        ]);
        Task::query()->create([
            'user_id' => $otherUser->id,
            'title' => 'Prepare exam private notes',
            'status' => 'pending',
        ]);

        $this->actingAs($user);

        Livewire::test(Topbar::class)
            ->call('openSearch')
            ->set('search', 'exam')
            ->assertSee('Prepare exam notes')
            ->assertDontSee('Prepare exam private notes');
    }

    public function test_notifications_show_upcoming_user_items_and_exclude_other_users_and_completed_reminders(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        Reminder::query()->create([
            'user_id' => $user->id,
            'title' => 'Pay rent tomorrow',
            'reminder_time' => now()->addDay(),
        ]);
        Reminder::query()->create([
            'user_id' => $user->id,
            'title' => 'Already completed reminder',
            'reminder_time' => now()->addDay(),
            'is_completed' => true,
        ]);
        Schedule::query()->create([
            'user_id' => $user->id,
            'title' => 'Study group',
            'start_time' => now()->addDays(2),
        ]);
        Task::query()->create([
            'user_id' => $otherUser->id,
            'title' => 'Another user task',
            'status' => 'pending',
            'due_date' => now()->addDay(),
        ]);

        $this->actingAs($user);

        Livewire::test(Topbar::class)
            ->call('toggleNotifications')
            ->assertSee('Pay rent tomorrow')
            ->assertSee('Study group')
            ->assertDontSee('Already completed reminder')
            ->assertDontSee('Another user task');
    }
}
