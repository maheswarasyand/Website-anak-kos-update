<?php

namespace App\Services;

use App\Models\ChatSession;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

/** One in-flight exchange per account across the widget and full chat. */
final class ChatExchange
{
    public function send(User $user, string $text, ?int $sessionId, KostBot $bot): ChatSession
    {
        $text = trim($text);
        if ($text === '') throw ValidationException::withMessages(['message' => 'Tulis pesan terlebih dahulu.']);
        $key = 'kostbot:'.$user->id;
        $lock = Cache::lock($key.':exchange', 90);
        if (!$lock->get()) throw ValidationException::withMessages(['message' => 'KostBot masih memproses pesan sebelumnya.']);
        try {
            if (RateLimiter::tooManyAttempts($key, 20)) throw ValidationException::withMessages(['message' => 'Terlalu banyak pesan. Coba lagi dalam satu menit.']);
            $session = $sessionId !== null
                ? ChatSession::query()->where('user_id', $user->id)->findOrFail($sessionId)
                : ChatSession::query()->create(['user_id'=>$user->id, 'title'=>KostBot::TITLE_DEFAULT]);
            RateLimiter::hit($key, 60);
            if (in_array($session->title, ['New conversation', KostBot::TITLE_DEFAULT], true)) {
                $session->update(['title' => (string) str($text)->squish()->limit(60)]);
            }
            $session->messages()->create(['sender'=>'user', 'message'=>$text, 'created_at'=>now()]);
            try {
                $answer = $bot->reply($session, $user);
            } catch (Throwable $e) {
                Log::warning('KostBot: pemrosesan pesan gagal.', ['exception'=>$e::class]);
                $answer = 'Pesan belum dapat diproses sepenuhnya. Jika kamu meminta pencatatan, cek data di menu terkait sebelum mengirim ulang.';
            }
            $session->messages()->create(['sender'=>'ai', 'message'=>$answer, 'created_at'=>now()]);
            $session->touch();
            return $session;
        } finally {
            $lock->release();
        }
    }
}
