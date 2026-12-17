<?php

namespace App\Livewire\Insights;

use App\Services\InsightService;
use App\Services\KostBot;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

class AiInsights extends Component
{
    public ?string $aiText = null;

    public ?string $notice = null;

    public bool $digest = false;

    public function mount(): void
    {
        $this->digest = (bool) auth()->user()?->daily_digest;
    }

    public function toggleDigest(): void
    {
        abort_unless(auth()->check(), 403);

        $user = auth()->user();
        $user->forceFill(['daily_digest' => ! $user->daily_digest])->save();

        $this->digest = (bool) $user->daily_digest;
        $this->aiText = null;
        $this->notice = $this->digest
            ? 'Ringkasan pagi aktif. Kamu akan menerima email tiap pukul 07.00 jika ada agenda hari itu.'
            : 'Ringkasan pagi dimatikan.';
    }

    public function askAi(InsightService $insights, KostBot $bot): void
    {
        abort_unless(auth()->check(), 403);

        $user = auth()->user();
        $rateKey = 'kostbot-insight:'.$user->id;

        $this->aiText = null;
        $this->notice = null;

        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            $this->notice = 'Tunggu sebentar sebelum meminta saran lagi.';

            return;
        }

        RateLimiter::hit($rateKey, 60);

        if (! $bot->hasApiKey()) {
            $this->notice = 'Saran AI lanjutan aktif setelah ANTHROPIC_API_KEY diisi di file .env. Sementara itu, analisis otomatis di sebelah sudah dihitung dari datamu.';

            return;
        }

        $prompt = "Berikut analisis otomatis keuangan dan agenda seorang anak kos. Rangkai menjadi saran singkat yang ramah (maksimal 5 kalimat) berisi 2 sampai 3 langkah konkret. Jangan menambah angka yang tidak ada.\n\nKeuangan bulan ini:\n"
            .$insights->financeText($insights->finance($user))
            ."\n\nAgenda hari ini:\n"
            .$insights->todayText($insights->today($user));

        $text = $bot->ask($user, $prompt);

        if ($text === null) {
            $this->notice = 'KostBot belum bisa menjawab sekarang. Coba lagi sebentar lagi.';

            return;
        }

        $this->aiText = $text;
    }

    public function render(InsightService $insights): View
    {
        $user = auth()->user();

        return view('livewire.insights.ai-insights', [
            'finance' => $insights->finance($user),
            'today' => $insights->today($user),
        ]);
    }
}
