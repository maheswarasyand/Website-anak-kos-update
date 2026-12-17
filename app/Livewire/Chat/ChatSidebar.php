<?php

namespace App\Livewire\Chat;

use App\Models\ChatSession;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;
use Livewire\Component;

class ChatSidebar extends Component
{
    public ?int $activeSessionId = null;

    #[On('chat-session-updated')]
    public function refreshSessions(): void {}

    public function mount(): void
    {
        $this->activeSessionId = auth()->check()
            ? $this->ownedSessions()->latest('updated_at')->value('id')
            : null;
    }

    public function newSession(): void
    {
        abort_unless(auth()->check(), 403);

        $session = ChatSession::query()->create([
            'user_id' => auth()->id(),
            'title' => 'Percakapan baru',
        ]);

        $this->activeSessionId = $session->id;
        $this->dispatch('chat-session-selected', sessionId: $session->id);
    }

    public function selectSession(int $sessionId): void
    {
        $session = $this->ownedSessions()->findOrFail($sessionId);
        $this->activeSessionId = $session->id;
        $this->dispatch('chat-session-selected', sessionId: $session->id);
    }

    public function render(): View
    {
        return view('livewire.chat.chat-sidebar', [
            'sessions' => auth()->check()
                ? $this->ownedSessions()->withMax('messages', 'created_at')->latest('updated_at')->get()
                : collect(),
        ]);
    }

    private function ownedSessions(): Builder
    {
        abort_unless(auth()->check(), 403);

        return ChatSession::query()->where('user_id', auth()->id());
    }
}
