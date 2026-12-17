<?php

namespace Tests\Feature;

use App\Livewire\Chat\ChatWidget;
use App\Livewire\Chat\ChatWindow;
use App\Models\ChatSession;
use App\Models\Schedule;
use App\Models\User;
use App\Services\KostBotActions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

class ClubStudioTest extends TestCase
{
    use RefreshDatabase;

    public function test_follow_up_schedule_uses_tomorrow_and_own_data(): void
    {
        config(['services.kostbot.api_key' => null]);
        $user = User::factory()->create();
        $other = User::factory()->create();
        foreach ([[$user,'Agenda milikku'],[$other,'Agenda rahasia']] as [$owner,$title]) {
            Schedule::query()->create(['user_id'=>$owner->id,'title'=>$title,'start_time'=>now()->addDay()->setTime(9,0),'end_time'=>now()->addDay()->setTime(10,0),'category'=>'Umum']);
        }
        $this->actingAs($user);
        Livewire::test(ChatWidget::class)->set('message','jadwal hari ini')->call('send')->set('message','kalau besok?')->call('send')->assertSee('Agenda milikku')->assertDontSee('Agenda rahasia');
    }

    public function test_question_and_invalid_date_do_not_write_tasks(): void
    {
        $user=User::factory()->create();
        $actions=app(KostBotActions::class);
        $this->assertNull($actions->handle($user,'tambah tugas cuci baju?'));
        $this->assertStringContainsString('Tanggal tidak valid',$actions->handle($user,'tambah tugas cuci baju tgl 32'));
        $this->assertDatabaseCount('tasks',0);
    }

    public function test_chat_window_cannot_send_to_another_account(): void
    {
        $user=User::factory()->create();
        $session=ChatSession::query()->create(['user_id'=>User::factory()->create()->id,'title'=>'Privat']);
        $this->actingAs($user);
        Livewire::test(ChatWindow::class)->set('activeSessionId',$session->id)->set('message','halo')->call('sendMessage')->assertStatus(404);
        $this->assertDatabaseCount('chat_messages',0);
    }

    public function test_widget_rejects_parallel_exchange(): void
    {
        $user=User::factory()->create();$this->actingAs($user);
        $lock=Cache::lock('kostbot:'.$user->id.':exchange',90);
        $this->assertTrue($lock->get());
        try { Livewire::test(ChatWidget::class)->set('message','halo')->call('send')->assertHasErrors('message'); }
        finally { $lock->release(); }
        $this->assertDatabaseCount('chat_messages',0);
    }
}
