<?php

namespace Tests\Feature;

use App\Livewire\Chat\ChatWidget;
use App\Models\ChatSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ChatWidgetTest extends TestCase
{
    use RefreshDatabase;

    public function test_widget_is_shown_on_app_pages_but_not_on_the_chat_page(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('tasks.index'))->assertOk()->assertSee('Buka chat KostBot');
        $this->get(route('chat.index'))->assertOk()->assertDontSee('Buka chat KostBot');
    }

    public function test_widget_saves_the_question_and_a_reply_for_the_signed_in_user(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(ChatWidget::class)
            ->set('message', 'Halo KostBot')
            ->call('send')
            ->assertHasNoErrors()
            ->assertSet('message', '');

        $session = ChatSession::query()->where('user_id', $user->id)->firstOrFail();

        $this->assertDatabaseHas('chat_messages', [
            'session_id' => $session->id,
            'sender' => 'user',
            'message' => 'Halo KostBot',
        ]);
        $this->assertDatabaseHas('chat_messages', [
            'session_id' => $session->id,
            'sender' => 'ai',
        ]);
    }

    public function test_widget_rejects_empty_messages(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ChatWidget::class)
            ->set('message', '')
            ->call('send')
            ->assertHasErrors(['message' => 'required']);
    }
}
