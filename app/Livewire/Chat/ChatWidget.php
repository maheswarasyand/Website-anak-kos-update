<?php

namespace App\Livewire\Chat;

use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Services\KostBot;
use App\Services\ChatExchange;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

class ChatWidget extends Component
{
    public ?int $sessionId = null;

    public string $message = '';

    public function mount(): void
    {
        $this->sessionId = auth()->check()
            ? $this->ownedSessions()->latest('updated_at')->value('id')
            : null;
    }

    public function newSession(): void
    {
        $this->sessionId = null;
        $this->message = '';
        $this->resetErrorBag();
    }

    public function askQuick(int $index, KostBot $bot): void
    {
        $question = KostBot::quickQuestions()[$index] ?? null;

        if ($question === null) {
            return;
        }

        $this->message = $question;
        $this->send($bot);
    }

    public function send(KostBot $bot): void
    {
        abort_unless(auth()->check(), 403);

        $validated = $this->validate(['message' => ['required', 'string', 'max:1000']]);
        $session = app(ChatExchange::class)->send(auth()->user(), $validated['message'], $this->sessionId, $bot);
        $this->sessionId = $session->id;

        $this->message = '';
        $this->dispatch('chat-session-updated');
    }

    public function render(): View
    {
        $messages = $this->sessionId
            ? ChatMessage::query()
                ->where('session_id', $this->ownedSessions()->whereKey($this->sessionId)->value('id'))
                ->latest('id')
                ->limit(30)
                ->get()
                ->reverse()
                ->values()
            : collect();

        return view('livewire.chat.chat-widget', [
            'messages' => $messages,
            'quickQuestions' => KostBot::quickQuestions(),
        ]);
    }

    private function ownedSessions(): Builder
    {
        abort_unless(auth()->check(), 403);

        return ChatSession::query()->where('user_id', auth()->id());
    }
}
