<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Models\Bill;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AquaDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_owned_tasks_and_unpaid_bills_and_can_complete_a_task(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $task = Task::query()->create(['user_id' => $user->id, 'title' => 'Belanja mingguan', 'priority' => 'medium', 'status' => 'pending']);
        Task::query()->create(['user_id' => $other->id, 'title' => 'Tugas rahasia', 'priority' => 'medium', 'status' => 'pending']);
        Bill::query()->create(['user_id' => $user->id, 'title' => 'Internet', 'category' => 'Internet', 'amount' => 150000, 'due_date' => now()->addDay(), 'status' => 'unpaid']);
        $this->actingAs($user);
        Livewire::test(Dashboard::class)
            ->assertSee('Belanja mingguan')->assertDontSee('Tugas rahasia')->assertSee('Rp 150.000')
            ->call('completeTask', $task->id)->assertDontSee('Belanja mingguan');
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'status' => 'completed']);
    }

    public function test_dashboard_cannot_complete_another_users_task(): void
    {
        $task = Task::query()->create(['user_id' => User::factory()->create()->id, 'title' => 'Tugas pengguna lain', 'priority' => 'medium', 'status' => 'pending']);
        $this->actingAs(User::factory()->create());
        Livewire::test(Dashboard::class)->call('completeTask', $task->id)->assertStatus(404);
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'status' => 'pending']);
    }
}
