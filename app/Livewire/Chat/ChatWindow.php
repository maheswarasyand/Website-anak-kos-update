<?php

namespace App\Livewire\Chat;

use App\Models\ChatSession;
use App\Services\KostBot;
use App\Services\ChatExchange;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ChatWindow extends Component
{
    public ?int $activeSessionId = null;

    public string $message = '';

    #[Locked]
    public int $historyLimit = 40;

    public function loadOlder(): void { $this->historyLimit = min(10000, $this->historyLimit + 40); }

    public function mount(): void
    {
        $this->activeSessionId = auth()->check()
            ? $this->ownedSessions()->latest('updated_at')->value('id')
            : null;
    }

    #[On('chat-session-selected')]
    public function selectSession(int $sessionId): void
    {
        $this->activeSessionId = $this->ownedSessions()->findOrFail($sessionId)->id;
        $this->historyLimit = 40;
    }

    public function sendMessage(KostBot $bot): void
    {
        abort_unless(auth()->check(), 403);
        $validated = $this->validate(['message' => ['required', 'string', 'max:4000']]);
        $session = app(ChatExchange::class)->send(auth()->user(), $validated['message'], $this->activeSessionId, $bot);
        $this->activeSessionId = $session->id;

        $this->message = '';
        $this->dispatch('chat-session-updated');
    }

    public function render(): View
    {
        $session = $this->activeSessionId
            ? $this->ownedSessions()->find($this->activeSessionId)
            : null;

        return view('livewire.chat.chat-window', [
            'session' => $session,
            'messages' => $session ? $session->messages()->latest('id')->limit(max(40, min(10000, $this->historyLimit)))->get()->reverse()->values() : collect(),
            'hasOlder' => $session && $session->messages()->count() > $this->historyLimit,
        ]);
    }

    private function ownedSessions(): Builder
    {
        abort_unless(auth()->check(), 403);

        return ChatSession::query()->where('user_id', auth()->id());
    }
}
