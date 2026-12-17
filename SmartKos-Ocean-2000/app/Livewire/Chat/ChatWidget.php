<?php

namespace App\Livewire\Chat;

use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Services\KostBot;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\RateLimiter;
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

        $user = auth()->user();
        $rateKey = 'kostbot:'.$user->id;

        if (RateLimiter::tooManyAttempts($rateKey, 20)) {
            $this->addError('message', 'Terlalu banyak pesan dalam waktu singkat. Tunggu sebentar lalu coba lagi.');

            return;
        }

        $validated = $this->validate([
            'message' => ['required', 'string', 'max:1000'],
        ]);

        RateLimiter::hit($rateKey, 60);

        $text = trim($validated['message']);
        $session = $this->activeSession($text);

        ChatMessage::query()->create([
            'session_id' => $session->id,
            'sender' => 'user',
            'message' => $text,
            'created_at' => now(),
        ]);

        ChatMessage::query()->create([
            'session_id' => $session->id,
            'sender' => 'ai',
            'message' => $bot->reply($session, $user),
            'created_at' => now(),
        ]);

        $session->touch();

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

    private function activeSession(string $firstMessage): ChatSession
    {
        if ($this->sessionId) {
            $existing = $this->ownedSessions()->find($this->sessionId);

            if ($existing) {
                if (in_array($existing->title, ['New conversation', KostBot::TITLE_DEFAULT], true)) {
                    $existing->update(['title' => (string) str($firstMessage)->squish()->limit(60)]);
                }

                return $existing;
            }
        }

        $session = ChatSession::query()->create([
            'user_id' => auth()->id(),
            'title' => (string) str($firstMessage)->squish()->limit(60),
        ]);

        $this->sessionId = $session->id;

        return $session;
    }

    private function ownedSessions(): Builder
    {
        abort_unless(auth()->check(), 403);

        return ChatSession::query()->where('user_id', auth()->id());
    }
}
