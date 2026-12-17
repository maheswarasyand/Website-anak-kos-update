<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\Budget;
use App\Models\ChatSession;
use App\Models\Inventory;
use App\Models\MealPlan;
use App\Models\Recipe;
use App\Models\Reminder;
use App\Models\Schedule;
use App\Models\Task;
use App\Models\User;
use App\Support\IndonesianText;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Otak chatbot KostBot.
 *
 * Jika ANTHROPIC_API_KEY terisi, pertanyaan dijawab oleh model AI dengan
 * ringkasan data milik pengguna sebagai konteks. Jika kunci kosong atau
 * panggilan API gagal, KostBot tetap menjawab dari data akun pengguna
 * lewat aturan sederhana, sehingga widget tidak pernah "mati".
 */
class KostBot
{
    public const TITLE_DEFAULT = 'Percakapan baru';

    /**
     * Pertanyaan cepat yang ditampilkan di widget.
     *
     * @return array<int, string>
     */
    public static function quickQuestions(): array
    {
        return [
            'Sisa anggaranku berapa?',
            'Rencana hari ini',
            'Analisis keuanganku',
            'Ide makan murah dong',
            'Tugas apa yang paling dekat?',
        ];
    }

    public function reply(ChatSession $session, User $user): string
    {
        $history = $this->history($session);
        $lastQuestion = $this->lastUserText($history);

        $actionReply = (new KostBotActions)->handle($user, $lastQuestion);

        if ($actionReply !== null) {
            return $actionReply;
        }

        if ($this->hasApiKey()) {
            $answer = $this->askModel($user, $history);

            if ($answer !== null) {
                return $answer;
            }
        }

        return $this->localAnswer($user, $lastQuestion);
    }

    /**
     * Satu pertanyaan sekali jalan ke model AI (tanpa riwayat). Null jika AI tidak aktif atau gagal.
     */
    public function ask(User $user, string $prompt): ?string
    {
        if (! $this->hasApiKey()) {
            return null;
        }

        return $this->askModel($user, [['role' => 'user', 'content' => $prompt]]);
    }

    public function hasApiKey(): bool
    {
        return filled(config('services.kostbot.api_key'));
    }

    /**
     * @return array<int, array{role: string, content: string}>
     */
    private function history(ChatSession $session): array
    {
        $messages = $session->messages()
            ->latest('id')
            ->limit(12)
            ->get(['sender', 'message'])
            ->reverse()
            ->values();

        $history = [];

        foreach ($messages as $message) {
            $role = $message->sender === 'user' ? 'user' : 'assistant';
            $content = trim((string) $message->message);

            if ($content === '') {
                continue;
            }

            // Percakapan untuk API harus diawali pesan pengguna dan selang-seling.
            if ($history === [] && $role !== 'user') {
                continue;
            }

            $lastIndex = count($history) - 1;

            if ($lastIndex >= 0 && $history[$lastIndex]['role'] === $role) {
                $history[$lastIndex]['content'] .= "\n".$content;

                continue;
            }

            $history[] = ['role' => $role, 'content' => $content];
        }

        return $history;
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $history
     */
    private function lastUserText(array $history): string
    {
        for ($i = count($history) - 1; $i >= 0; $i--) {
            if ($history[$i]['role'] === 'user') {
                return $history[$i]['content'];
            }
        }

        return '';
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $history
     */
    private function askModel(User $user, array $history): ?string
    {
        if ($history === [] || $history[count($history) - 1]['role'] !== 'user') {
            return null;
        }

        try {
            $response = Http::withHeaders([
                'x-api-key' => (string) config('services.kostbot.api_key'),
                'anthropic-version' => '2023-06-01',
            ])
                ->acceptJson()
                ->timeout((int) config('services.kostbot.timeout', 20))
                ->post((string) config('services.kostbot.endpoint'), [
                    'model' => (string) config('services.kostbot.model'),
                    'max_tokens' => 600,
                    'system' => $this->systemPrompt($user),
                    'messages' => $history,
                ]);

            if ($response->failed()) {
                Log::warning('KostBot: panggilan API gagal.', ['status' => $response->status()]);

                return null;
            }

            $text = collect($response->json('content', []))
                ->where('type', 'text')
                ->pluck('text')
                ->implode("\n");

            $text = trim($text);

            return $text !== '' ? $text : null;
        } catch (Throwable $exception) {
            Log::warning('KostBot: tidak bisa menghubungi API.', ['error' => $exception->getMessage()]);

            return null;
        }
    }

    private function systemPrompt(User $user): string
    {
        $firstName = trim(explode(' ', trim((string) $user->name))[0] ?? '');

        return implode("\n", [
            'Kamu adalah KostBot, asisten ramah di aplikasi SmartKos untuk mahasiswa dan anak kos.',
            'Selalu jawab dalam Bahasa Indonesia yang santai tapi sopan, singkat, dan praktis (maksimal sekitar 6 kalimat atau daftar pendek).',
            'Topikmu: anggaran dan pengeluaran, tugas, jadwal, pengingat, stok bahan, resep murah, belanja, dan tips hidup di kos.',
            'Gunakan data pengguna di bawah ini bila relevan. Jangan mengarang angka, jadwal, atau tugas yang tidak ada di data.',
            'Jika data belum ada, katakan apa adanya dan arahkan ke menu yang tepat di aplikasi.',
            'Jangan memakai format markdown yang berat; teks biasa atau tanda "-" untuk daftar sudah cukup.',
            'Tolak dengan sopan permintaan yang berbahaya atau di luar urusan kos dan keseharian mahasiswa.',
            '',
            'Nama pengguna: '.($firstName !== '' ? $firstName : 'Teman kos'),
            'Waktu sekarang: '.now()->translatedFormat('l, d F Y H:i').' WIB',
            '',
            'Data pengguna saat ini:',
            ...$this->snapshot($user),
        ]);
    }

    /**
     * Ringkasan data pengguna dalam bentuk baris teks.
     *
     * @return array<int, string>
     */
    private function snapshot(User $user): array
    {
        return [
            '- Anggaran: '.$this->budgetLine($user),
            '- Tugas belum selesai: '.$this->tasksLine($user),
            '- Jadwal hari ini: '.$this->schedulesLine($user),
            '- Pengingat mendatang: '.$this->remindersLine($user),
            '- Stok menipis: '.$this->lowStockLine($user),
        ];
    }

    private function localAnswer(User $user, string $question): string
    {
        $text = mb_strtolower($question);
        $firstName = trim(explode(' ', trim((string) $user->name))[0] ?? '');
        $name = $firstName !== '' ? $firstName : 'Teman kos';

        $insights = app(InsightService::class);

        if ($this->mentions($text, ['rencana', 'fokus', 'prioritas'])) {
            return "Rencana hari ini:\n".$insights->todayText($insights->today($user));
        }

        if ($this->mentions($text, ['analisis', 'insight', 'evaluasi', 'saran', 'laporan'])) {
            return "Analisis keuanganmu bulan ini:\n".$insights->financeText($insights->finance($user));
        }

        if ($this->mentions($text, ['menu mingguan', 'menu minggu', 'rencana makan', 'menu hari ini'])) {
            return $this->mealAnswer($user);
        }

        if ($this->mentions($text, ['tagihan', 'jatuh tempo', 'bayar kos'])) {
            return $this->billAnswer($user);
        }

        if ($this->mentions($text, ['anggaran', 'budget', 'uang', 'sisa', 'saldo', 'duit', 'pengeluaran', 'boros'])) {
            return 'Ringkasan anggaranmu: '.$this->budgetLine($user)."\n\nCatat tiap pengeluaran di menu Pengeluaran supaya angkanya selalu akurat.";
        }

        if ($this->mentions($text, ['tugas', 'todo', 'deadline', 'tenggat'])) {
            return 'Tugas yang belum selesai: '.$this->tasksLine($user);
        }

        if ($this->mentions($text, ['jadwal', 'agenda', 'kuliah', 'hari ini'])) {
            return 'Jadwalmu hari ini: '.$this->schedulesLine($user);
        }

        if ($this->mentions($text, ['ingat', 'reminder'])) {
            return 'Pengingat yang akan datang: '.$this->remindersLine($user);
        }

        if ($this->mentions($text, ['resep', 'masak', 'makan', 'menu', 'lapar'])) {
            return $this->recipeAnswer($user);
        }

        if ($this->mentions($text, ['stok', 'persediaan', 'inventori', 'habis'])) {
            return 'Stok yang menipis: '.$this->lowStockLine($user)."\n\nTambahkan barang yang habis ke Daftar Belanja supaya tidak lupa.";
        }

        if ($this->mentions($text, ['hemat', 'tips', 'irit'])) {
            return implode("\n", [
                'Beberapa tips hemat ala anak kos:',
                '- Masak sendiri 3-4 kali seminggu, bahan dibeli sekaligus untuk beberapa hari.',
                '- Tetapkan batas pengeluaran harian, lalu catat di menu Pengeluaran.',
                '- Cek stok sebelum belanja supaya tidak membeli dua kali.',
                '- Sisihkan tabungan di awal bulan, bukan di akhir.',
            ]);
        }

        if ($this->mentions($text, ['halo', 'hai', 'hi', 'hello', 'pagi', 'siang', 'sore', 'malam', 'bantu', 'help'])) {
            return "Halo, {$name}! Aku KostBot. Aku bisa bantu cek sisa anggaran, tugas, jadwal, pengingat, stok bahan, dan kasih ide makan murah. Mau mulai dari mana?\n\n".KostBotActions::HELP;
        }

        return "Maaf {$name}, aku belum paham maksudmu. Coba tanyakan soal anggaran, tugas, jadwal, pengingat, stok bahan, atau ide makan murah.\n\n".KostBotActions::HELP;
    }

    /**
     * @param  array<int, string>  $keywords
     */
    private function mentions(string $text, array $keywords): bool
    {
        foreach ($keywords as $keyword) {
            if ($text !== '' && str_contains($text, $keyword)) {
                return true;
            }
        }

        return false;
    }

    private function formatRupiah(float|int|string|null $amount): string
    {
        return 'Rp '.number_format((float) $amount, 0, ',', '.');
    }

    private function budgetLine(User $user): string
    {
        $budget = Budget::query()
            ->where('user_id', $user->id)
            ->where('month', now()->month)
            ->where('year', now()->year)
            ->first();

        if (! $budget) {
            return 'belum ada anggaran untuk bulan ini (buat dulu di menu Anggaran).';
        }

        $spent = (float) $budget->expenses()->sum('amount');
        $total = (float) $budget->total_budget;
        $remaining = max(0, $total - $spent);
        $percent = $total > 0 ? (int) round(($spent / $total) * 100) : 0;

        return 'total '.$this->formatRupiah($total).', terpakai '.$this->formatRupiah($spent)." ({$percent}%), sisa ".$this->formatRupiah($remaining).'.';
    }

    private function tasksLine(User $user): string
    {
        $tasks = Task::query()
            ->where('user_id', $user->id)
            ->whereIn('status', ['pending', 'in_progress'])
            ->orderByRaw('due_date IS NULL')
            ->orderBy('due_date')
            ->limit(5)
            ->get(['title', 'due_date', 'priority']);

        if ($tasks->isEmpty()) {
            return 'tidak ada, semua tugas sudah beres.';
        }

        return $tasks->map(function (Task $task): string {
            $due = $task->due_date ? ', tenggat '.$task->due_date->translatedFormat('d M H:i') : '';

            return $task->title.' (prioritas '.mb_strtolower($task->priority_label).$due.')';
        })->implode('; ').'.';
    }

    private function schedulesLine(User $user): string
    {
        $schedules = Schedule::query()
            ->where('user_id', $user->id)
            ->whereBetween('start_time', [now()->startOfDay(), now()->endOfDay()])
            ->orderBy('start_time')
            ->limit(6)
            ->get(['title', 'start_time']);

        if ($schedules->isEmpty()) {
            return 'tidak ada agenda hari ini.';
        }

        return $schedules
            ->map(fn (Schedule $schedule): string => $schedule->start_time->format('H:i').' '.$schedule->title)
            ->implode('; ').'.';
    }

    private function remindersLine(User $user): string
    {
        $reminders = Reminder::query()
            ->where('user_id', $user->id)
            ->where('is_completed', false)
            ->where('reminder_time', '>=', now())
            ->orderBy('reminder_time')
            ->limit(5)
            ->get(['title', 'reminder_time']);

        if ($reminders->isEmpty()) {
            return 'tidak ada pengingat yang akan datang.';
        }

        return $reminders
            ->map(fn (Reminder $reminder): string => $reminder->title.' ('.$reminder->reminder_time->translatedFormat('d M H:i').')')
            ->implode('; ').'.';
    }

    private function lowStockLine(User $user): string
    {
        $items = Inventory::query()
            ->where('user_id', $user->id)
            ->with('ingredient:id,name,unit')
            ->whereColumn('quantity', '<=', 'minimum_stock')
            ->limit(5)
            ->get();

        if ($items->isEmpty()) {
            return 'semua stok masih aman.';
        }

        return $items
            ->map(fn (Inventory $item): string => ($item->ingredient?->name ?? 'Barang').' (sisa '.(float) $item->quantity.' '.($item->ingredient?->unit ?? '').')')
            ->implode('; ').'.';
    }

    private function mealAnswer(User $user): string
    {
        $planner = app(MealPlanner::class);
        $weekEntries = $planner->entries($user, $planner->weekStart());
        $entries = $weekEntries->filter(fn ($entry): bool => $entry->plan_date->isToday());

        if ($entries->isEmpty()) {
            $totals = $planner->totalsFromEntries($weekEntries);

            return $totals['count'] === 0
                ? 'Menu minggu ini belum disusun. Ketik "buat menu mingguan 300rb" atau buka menu Menu Mingguan.'
                : 'Belum ada menu untuk hari ini. Menu minggu ini terisi '.$totals['count'].' slot, buka Menu Mingguan untuk melengkapinya.';
        }

        $lines = $entries->sortBy(fn ($entry): int => array_search($entry->slot, array_keys(MealPlan::SLOTS), true))
            ->map(fn ($entry): string => '- '.$entry->slot_label.': '.$entry->recipe->title.' ('.IndonesianText::formatRupiah($entry->recipe->estimated_cost).')')
            ->implode("\n");

        return "Menu hari ini:\n".$lines;
    }

    private function billAnswer(User $user): string
    {
        $bills = Bill::query()->where('user_id', $user->id)->unpaid()->orderBy('due_date')->limit(6)->get();

        if ($bills->isEmpty()) {
            return 'Tidak ada tagihan yang belum dibayar. Tambahkan lewat menu Tagihan atau ketik "catat tagihan listrik 150rb tgl 20".';
        }

        $total = IndonesianText::formatRupiah($bills->sum('amount'));
        $lines = $bills->map(fn (Bill $bill): string => '- '.$bill->title.' '.IndonesianText::formatRupiah($bill->amount).' ('.mb_strtolower($bill->due_label).')')->implode("\n");

        return "Tagihan yang belum lunas (total {$total}):\n{$lines}";
    }

    private function recipeAnswer(User $user): string
    {
        $suggestions = app(RecipeSuggester::class)->forUser($user, 3);

        if ($suggestions->isNotEmpty()) {
            $lines = $suggestions->map(fn (array $row): string => '- '.$row['recipe']->title.' ('.$row['have'].' dari '.$row['total'].' bahan sudah ada di stokmu)')->implode("\n");

            return "Dari stokmu, kamu bisa masak:\n{$lines}\n\nBuka menu Resep untuk melihat bahan yang kurang dan menambahkannya ke daftar belanja.";
        }

        $recipes = Recipe::query()
            ->orderBy('estimated_cost')
            ->limit(3)
            ->get(['title', 'estimated_cost', 'cooking_time']);

        if ($recipes->isEmpty()) {
            return 'Belum ada resep di aplikasi. Coba menu sederhana seperti nasi goreng telur, tumis kangkung, atau mi rebus dengan sayur dan telur.';
        }

        $lines = $recipes->map(
            fn (Recipe $recipe): string => '- '.$recipe->title.' (sekitar '.$this->formatRupiah($recipe->estimated_cost).', '.$recipe->cooking_time.' menit)'
        )->implode("\n");

        return "Ide makan murah dari koleksi resep:\n{$lines}\n\nBuka menu Resep untuk bahan dan cara memasaknya.";
    }
}
