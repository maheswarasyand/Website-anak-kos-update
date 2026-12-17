<?php

namespace App\Livewire\Chat;

use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Services\KostBot;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;
use Livewire\Component;

class ChatWindow extends Component
{
    public ?int $activeSessionId = null;

    public string $message = '';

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
    }

    public function sendMessage(KostBot $bot): void
    {
        $session = $this->ownedSession();
        $validated = $this->validate([
            'message' => ['required', 'string', 'max:4000'],
        ]);

        ChatMessage::query()->create([
            'session_id' => $session->id,
            'sender' => 'user',
            'message' => trim($validated['message']),
            'created_at' => now(),
        ]);

        if (in_array($session->title, ['New conversation', 'Percakapan baru'], true)) {
            $session->update(['title' => (string) str($validated['message'])->squish()->limit(60)]);
        }

        ChatMessage::query()->create([
            'session_id' => $session->id,
            'sender' => 'ai',
            'message' => $bot->reply($session, auth()->user()),
            'created_at' => now(),
        ]);

        $session->touch();

        $this->message = '';
        $this->dispatch('chat-session-updated');
    }

    public function render(): View
    {
        $session = $this->activeSessionId
            ? $this->ownedSessions()->with('messages')->find($this->activeSessionId)
            : null;

        return view('livewire.chat.chat-window', [
            'session' => $session,
            'messages' => $session?->messages ?? collect(),
        ]);
    }

    private function ownedSession(): ChatSession
    {
        abort_unless(auth()->check(), 403);

        return $this->ownedSessions()->findOrFail($this->activeSessionId);
    }

    private function ownedSessions(): Builder
    {
        abort_unless(auth()->check(), 403);

        return ChatSession::query()->where('user_id', auth()->id());
    }
}
