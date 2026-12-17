<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\Budget;
use App\Models\Expense;
use App\Models\User;
use Carbon\Carbon;

/**
 * Menyusun data laporan keuangan satu bulan untuk satu pengguna.
 * Dipakai bersama oleh halaman Laporan, PDF, dan Excel agar angkanya selalu sama.
 */
class FinanceReport
{
    /**
     * @return array<string, mixed>
     */
    public function build(User $user, int $month, int $year): array
    {
        $start = Carbon::create($year, $month, 1)->startOfDay();
        $end = $start->copy()->endOfMonth();

        $budget = Budget::query()
            ->where('user_id', $user->id)
            ->where('month', $month)
            ->where('year', $year)
            ->first();

        $expenses = Expense::query()
            ->where('user_id', $user->id)
            ->whereDate('expense_date', '>=', $start->toDateString())
            ->whereDate('expense_date', '<=', $end->toDateString())
            ->orderBy('expense_date')
            ->orderBy('id')
            ->get(['id', 'category', 'description', 'amount', 'expense_date']);

        $total = (float) $expenses->sum('amount');
        $budgetTotal = $budget ? (float) $budget->total_budget : null;

        $categories = $expenses->groupBy('category')
            ->map(fn ($rows, $name): array => [
                'name' => (string) $name,
                'amount' => (float) $rows->sum('amount'),
                'count' => $rows->count(),
            ])
            ->sortByDesc('amount')
            ->values()
            ->map(function (array $row) use ($total): array {
                $row['percent'] = $total > 0 ? round($row['amount'] / $total * 100, 1) : 0.0;

                return $row;
            })
            ->all();

        $perDay = $expenses->groupBy(fn ($expense): string => $expense->expense_date->format('Y-m-d'))
            ->map(fn ($rows): float => (float) $rows->sum('amount'));

        $daily = [];
        for ($day = 1; $day <= $start->daysInMonth; $day++) {
            $key = $start->copy()->day($day)->format('Y-m-d');
            $daily[] = ['label' => (string) $day, 'value' => (float) ($perDay[$key] ?? 0)];
        }

        $busiestKey = $perDay->isEmpty() ? null : (string) $perDay->sortDesc()->keys()->first();
        $isCurrent = $start->isSameMonth(now());
        $elapsedDays = $isCurrent ? max(1, now()->day) : $start->daysInMonth;

        $previousStart = $start->copy()->subMonth();
        $previousTotal = (float) Expense::query()
            ->where('user_id', $user->id)
            ->whereDate('expense_date', '>=', $previousStart->toDateString())
            ->whereDate('expense_date', '<=', $previousStart->copy()->endOfMonth()->toDateString())
            ->sum('amount');

        $bills = Bill::query()
            ->where('user_id', $user->id)
            ->whereDate('due_date', '>=', $start->toDateString())
            ->whereDate('due_date', '<=', $end->toDateString())
            ->orderBy('due_date')
            ->get(['id', 'title', 'category', 'amount', 'due_date', 'status', 'paid_at']);

        return [
            'month' => $month,
            'year' => $year,
            'period_label' => $start->translatedFormat('F Y'),
            'user_name' => (string) $user->name,
            'has_budget' => $budget !== null,
            'budget_total' => $budgetTotal,
            'saving_target' => $budget ? (float) $budget->saving_target : null,
            'total_spent' => $total,
            'transaction_count' => $expenses->count(),
            'remaining' => $budgetTotal !== null ? $budgetTotal - $total : null,
            'percent_used' => $budgetTotal !== null && $budgetTotal > 0 ? (int) round($total / $budgetTotal * 100) : null,
            'daily_average' => $total / $elapsedDays,
            'busiest_day' => $busiestKey ? ['date' => Carbon::parse($busiestKey), 'amount' => (float) $perDay[$busiestKey]] : null,
            'previous_total' => $previousTotal,
            'change_percent' => $previousTotal > 0 ? round(($total - $previousTotal) / $previousTotal * 100, 1) : null,
            'categories' => $categories,
            'daily' => $daily,
            'top_expenses' => $expenses->sortByDesc('amount')->take(5)->values()->map(fn ($expense): array => [
                'date' => $expense->expense_date,
                'category' => (string) $expense->category,
                'description' => (string) ($expense->description ?: $expense->category),
                'amount' => (float) $expense->amount,
            ])->all(),
            'expenses' => $expenses->map(fn ($expense): array => [
                'date' => $expense->expense_date,
                'category' => (string) $expense->category,
                'description' => (string) ($expense->description ?: '-'),
                'amount' => (float) $expense->amount,
            ])->all(),
            'bills' => $bills->map(fn (Bill $bill): array => [
                'title' => $bill->title,
                'category' => $bill->category,
                'amount' => (float) $bill->amount,
                'due_date' => $bill->due_date,
                'status' => $bill->isPaid() ? 'Lunas' : ($bill->isOverdue() ? 'Terlambat' : 'Belum lunas'),
            ])->all(),
            'bills_unpaid_total' => (float) $bills->where('status', 'unpaid')->sum('amount'),
            'generated_at' => now(),
        ];
    }
}
