<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\Budget;
use App\Models\MealPlan;
use App\Models\Reminder;
use App\Models\Schedule;
use App\Models\Task;
use App\Models\User;
use App\Support\IndonesianText;

/**
 * Ringkasan cerdas dari data pengguna: analisis keuangan bulan ini dan rencana hari ini.
 * Dihitung lokal supaya selalu tersedia; model AI (jika aktif) hanya merangkai ulang bahasanya.
 */
class InsightService
{
    /**
     * @return array<int, array{tone: string, title: string, text: string}>
     */
    public function finance(User $user): array
    {
        $now = now();
        $budget = Budget::query()
            ->where('user_id', $user->id)
            ->where('month', $now->month)
            ->where('year', $now->year)
            ->first();

        if (! $budget) {
            return [[
                'tone' => 'info',
                'title' => 'Belum ada anggaran bulan ini',
                'text' => 'Buat anggaran bulanan di menu Anggaran supaya KostBot bisa menganalisis pengeluaranmu.',
            ]];
        }

        $totals = $budget->expenses()->selectRaw('category, SUM(amount) as total_amount')->groupBy('category')->pluck('total_amount', 'category')->map(fn ($value) => (float) $value);
        $spent = (float) $totals->sum();
        $total = (float) $budget->total_budget;
        $left = $total - $spent;
        $daysInMonth = $now->daysInMonth;
        $remainingDays = max(1, $daysInMonth - $now->day + 1);
        $percent = $total > 0 ? (int) round($spent / $total * 100) : 0;
        $expectedPercent = (int) round($now->day / $daysInMonth * 100);
        $projected = $now->day > 0 ? $spent / $now->day * $daysInMonth : $spent;

        $insights = [];

        if ($total > 0 && $left < 0) {
            $insights[] = [
                'tone' => 'warn',
                'title' => 'Anggaran terlampaui',
                'text' => 'Pengeluaran sudah '.IndonesianText::formatRupiah($spent).', melebihi anggaran sebesar '.IndonesianText::formatRupiah(abs($left)).'. Tahan pengeluaran non-esensial sampai akhir bulan.',
            ];
        } elseif ($total > 0 && $percent > $expectedPercent + 15) {
            $insights[] = [
                'tone' => 'warn',
                'title' => 'Pengeluaran lebih cepat dari rencana',
                'text' => "Sudah terpakai {$percent}% anggaran padahal bulan baru berjalan {$expectedPercent}%. Coba kurangi jajan dan belanja yang tidak mendesak.",
            ];
        } else {
            $insights[] = [
                'tone' => 'good',
                'title' => 'Pengeluaran masih terkendali',
                'text' => "Terpakai {$percent}% anggaran ({$expectedPercent}% bulan berjalan). Pertahankan ritmenya.",
            ];
        }

        if ($left > 0) {
            $insights[] = [
                'tone' => 'info',
                'title' => 'Batas aman harian',
                'text' => 'Sisa '.IndonesianText::formatRupiah($left).' untuk '.$remainingDays.' hari, jadi kira-kira '.IndonesianText::formatRupiah($left / $remainingDays).' per hari.',
            ];
        }

        if ($total > 0 && $spent <= $total && $projected > $total) {
            $insights[] = [
                'tone' => 'warn',
                'title' => 'Proyeksi akhir bulan',
                'text' => 'Dengan pola sekarang, pengeluaran bisa mencapai '.IndonesianText::formatRupiah($projected).', sekitar '.IndonesianText::formatRupiah($projected - $total).' di atas anggaran.',
            ];
        }

        $top = $totals->sortDesc();

        if ($top->isNotEmpty() && $spent > 0) {
            $category = (string) $top->keys()->first();
            $share = (int) round($top->first() / $spent * 100);
            $insights[] = [
                'tone' => 'info',
                'title' => 'Kategori terbesar: '.$category,
                'text' => "{$share}% pengeluaranmu bulan ini ({$this->rupiah($top->first())}) ada di kategori {$category}.",
            ];
        }

        $dueBills = Bill::query()->where('user_id', $user->id)->unpaid()->dueWithin(7)->orderBy('due_date')->get(['title', 'amount', 'due_date', 'status']);

        if ($dueBills->isNotEmpty()) {
            $insights[] = [
                'tone' => $dueBills->contains(fn (Bill $bill): bool => $bill->isOverdue()) ? 'warn' : 'info',
                'title' => 'Tagihan menunggu: '.$dueBills->count(),
                'text' => 'Total '.IndonesianText::formatRupiah($dueBills->sum('amount')).' dalam 7 hari ke depan, terdekat '.$dueBills->first()->title.' ('.mb_strtolower($dueBills->first()->due_label).').',
            ];
        }

        $target = (float) $budget->saving_target;

        if ($target > 0) {
            $potential = $total - max($projected, $spent);
            $insights[] = $potential >= $target
                ? ['tone' => 'good', 'title' => 'Target tabungan aman', 'text' => 'Dengan pola sekarang, target tabungan '.IndonesianText::formatRupiah($target).' masih bisa tercapai.']
                : ['tone' => 'warn', 'title' => 'Target tabungan terancam', 'text' => 'Target tabungan '.IndonesianText::formatRupiah($target).' sulit tercapai kalau pengeluaran tetap seperti sekarang.'];
        }

        return $insights;
    }

    /**
     * @return array{headline: string, items: array<int, array{type: string, title: string, detail: string, tone: string}>}
     */
    public function today(User $user): array
    {
        $now = now();
        $items = [];

        $tasks = Task::query()
            ->where('user_id', $user->id)
            ->whereIn('status', ['pending', 'in_progress'])
            ->whereNotNull('due_date')
            ->where('due_date', '<=', $now->copy()->endOfDay())
            ->orderBy('due_date')
            ->limit(6)
            ->get(['title', 'due_date', 'priority']);

        foreach ($tasks as $task) {
            $overdue = $task->due_date->lt($now);
            $items[] = [
                'type' => 'Tugas',
                'title' => $task->title,
                'detail' => ($overdue ? 'Terlewat sejak ' : 'Tenggat ').$task->due_date->translatedFormat('d M H:i'),
                'tone' => $overdue || $task->priority === 'high' ? 'warn' : 'info',
            ];
        }

        $schedules = Schedule::query()
            ->where('user_id', $user->id)
            ->whereBetween('start_time', [$now->copy()->startOfDay(), $now->copy()->endOfDay()])
            ->orderBy('start_time')
            ->limit(6)
            ->get(['title', 'start_time']);

        foreach ($schedules as $schedule) {
            $items[] = [
                'type' => 'Jadwal',
                'title' => $schedule->title,
                'detail' => 'Pukul '.$schedule->start_time->format('H:i'),
                'tone' => 'info',
            ];
        }

        $reminders = Reminder::query()
            ->where('user_id', $user->id)
            ->where('is_completed', false)
            ->whereBetween('reminder_time', [$now->copy()->startOfDay(), $now->copy()->endOfDay()])
            ->orderBy('reminder_time')
            ->limit(6)
            ->get(['title', 'reminder_time']);

        foreach ($reminders as $reminder) {
            $items[] = [
                'type' => 'Pengingat',
                'title' => $reminder->title,
                'detail' => 'Pukul '.$reminder->reminder_time->format('H:i'),
                'tone' => 'info',
            ];
        }

        $bills = Bill::query()
            ->where('user_id', $user->id)
            ->unpaid()
            ->where('due_date', '<=', $now->toDateString())
            ->orderBy('due_date')
            ->limit(6)
            ->get(['title', 'amount', 'due_date', 'status']);

        foreach ($bills as $bill) {
            $items[] = [
                'type' => 'Tagihan',
                'title' => $bill->title,
                'detail' => IndonesianText::formatRupiah($bill->amount).' · '.mb_strtolower($bill->due_label),
                'tone' => 'warn',
            ];
        }

        $meals = MealPlan::query()
            ->where('user_id', $user->id)
            ->whereDate('plan_date', $now->toDateString())
            ->with('recipe:id,title')
            ->get()
            ->sortBy(fn (MealPlan $meal): int => (int) array_search($meal->slot, array_keys(MealPlan::SLOTS), true));

        foreach ($meals as $meal) {
            $items[] = [
                'type' => 'Menu',
                'title' => (string) $meal->recipe?->title,
                'detail' => $meal->slot_label,
                'tone' => 'info',
            ];
        }

        $overdue = collect($items)->where('tone', 'warn')->count();
        $headline = $items === []
            ? 'Hari ini kosong. Waktu yang pas untuk mencicil tugas atau beres-beres kos.'
            : count($items).' hal untuk hari ini'.($overdue > 0 ? ", {$overdue} di antaranya butuh perhatian dulu." : '.');

        return ['headline' => $headline, 'items' => $items];
    }

    /**
     * @param  array<int, array{tone: string, title: string, text: string}>  $insights
     */
    public function financeText(array $insights): string
    {
        return collect($insights)->map(fn (array $item): string => '- '.$item['title'].': '.$item['text'])->implode("\n");
    }

    /**
     * @param  array{headline: string, items: array<int, array{type: string, title: string, detail: string, tone: string}>}  $plan
     */
    public function todayText(array $plan): string
    {
        $lines = collect($plan['items'])->map(fn (array $item): string => '- '.$item['type'].': '.$item['title'].' ('.$item['detail'].')');

        return $plan['headline'].($lines->isNotEmpty() ? "\n".$lines->implode("\n") : '');
    }

    private function rupiah(float $amount): string
    {
        return IndonesianText::formatRupiah($amount);
    }
}
