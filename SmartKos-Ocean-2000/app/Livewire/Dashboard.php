<?php

namespace App\Livewire;

use App\Models\Budget;
use App\Models\Expense;
use App\Models\Inventory;
use App\Models\Reminder;
use App\Models\Schedule;
use App\Models\Task;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Livewire\Component;

class Dashboard extends Component
{
    public function render(): View
    {
        $userId = auth()->id();
        $currentBudget = $userId
            ? Budget::query()->where('user_id', $userId)
                ->where('month', now()->month)
                ->where('year', now()->year)
                ->first()
            : null;
        $totalSpent = $currentBudget?->expenses()->sum('amount') ?? 0;
        $todaySchedules = $userId
            ? Schedule::query()->where('user_id', $userId)
                ->whereBetween('start_time', [now()->startOfDay(), now()->endOfDay()])
                ->orderBy('start_time')
                ->get()
            : new EloquentCollection;
        $lowStockItems = $userId
            ? Inventory::query()->where('user_id', $userId)
                ->with('ingredient')
                ->whereColumn('quantity', '<=', 'minimum_stock')
                ->get()
            : new EloquentCollection;
        $upcomingReminders = $userId
            ? Reminder::query()->where('user_id', $userId)
                ->where('is_completed', false)
                ->where('reminder_time', '>=', now())
                ->orderBy('reminder_time')
                ->limit(5)
                ->get()
            : new EloquentCollection;
        $pendingTasks = $userId
            ? Task::query()->where('user_id', $userId)->where('status', '!=', 'completed')->count()
            : 0;
        $recentExpenses = $userId
            ? Expense::query()->where('user_id', $userId)
                ->whereBetween('expense_date', [now()->subMonths(5)->startOfMonth(), now()->endOfMonth()])
                ->get(['expense_date', 'amount'])
            : collect();
        $chartData = collect(range(5, 0))->map(function (int $monthsAgo) use ($recentExpenses): array {
            $month = now()->startOfMonth()->subMonths($monthsAgo);
            $monthTotal = $recentExpenses
                ->filter(fn (Expense $expense): bool => $expense->expense_date?->isSameMonth($month) ?? false)
                ->sum('amount');

            return [
                'label' => $month->translatedFormat('M'),
                'value' => (float) $monthTotal,
            ];
        })->all();

        return view('livewire.dashboard', [
            'currentBudget' => $currentBudget,
            'totalSpent' => (float) $totalSpent,
            'remaining' => max(0, (float) ($currentBudget?->total_budget ?? 0) - (float) $totalSpent),
            'pendingTasks' => $pendingTasks,
            'todaySchedules' => $todaySchedules,
            'lowStockItems' => $lowStockItems,
            'upcomingReminders' => $upcomingReminders,
            'chartData' => $chartData,
        ]);
    }
}
