<?php

namespace App\Livewire;

use App\Models\Budget;
use App\Models\Bill;
use App\Models\Expense;
use App\Models\Inventory;
use App\Models\Reminder;
use App\Models\Rental;
use App\Models\RentalInvoice;
use App\Models\Schedule;
use App\Models\Task;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Livewire\Attributes\On;
use Livewire\Component;
use App\Services\TaskRecurrence;

class Dashboard extends Component
{
    public function completeTask(int $taskId): void
    {
        abort_unless(auth()->check(), 403);
        app(TaskRecurrence::class)->save(Task::query()->where('user_id', auth()->id())->findOrFail($taskId), ['status' => 'completed']);
        $this->dispatch('task-saved');
        session()->flash('dashboard_task_done', 'Tugas ditandai selesai.');
    }

    public function completeReminder(int $reminderId): void
    {
        abort_unless(auth()->check(), 403);
        Reminder::query()->where('user_id', auth()->id())->findOrFail($reminderId)->update(['is_completed' => true]);
        $this->dispatch('reminder-saved');
        session()->flash('dashboard_reminder_done', 'Pengingat ditandai selesai.');
    }

    #[On('expense-saved')]
    #[On('budget-saved')]
    #[On('task-saved')]
    public function refreshDashboard(): void {}

    public function openMoneyForm(): void
    {
        abort_unless(auth()->check(), 403);

        $now = now();
        $budget = Budget::query()
            ->where('user_id', auth()->id())
            ->where('month', $now->month)
            ->where('year', $now->year)
            ->first();

        if ($budget) {
            $this->dispatch('expense-form-open', budgetId: $budget->id);
        } else {
            $this->dispatch('budget-form-open');
        }
    }

    public function render(): View
    {
        $userId = auth()->id();
        $now = now();
        $today = today();
        $todayStart = $now->copy()->startOfDay();
        $todayEnd = $now->copy()->endOfDay();
        $expenseFrom = $now->copy()->startOfMonth()->subMonthsNoOverflow(5);
        $expenseUntil = $now->copy()->endOfMonth();

        $currentBudget = $userId
            ? Budget::query()->where('user_id', $userId)
                ->where('month', $now->month)
                ->where('year', $now->year)
                ->first()
            : null;

        $totalSpent = $currentBudget?->expenses()->sum('amount') ?? 0;

        $scheduleQuery = $userId
            ? Schedule::query()
                ->where('user_id', $userId)
                ->whereBetween('start_time', [$todayStart, $todayEnd])
            : null;

        $todayScheduleCount = $scheduleQuery ? (clone $scheduleQuery)->count() : 0;
        $todaySchedules = $scheduleQuery ? $scheduleQuery->orderBy('start_time')->limit(4)->get() : new EloquentCollection;

        $stockQuery = $userId
            ? Inventory::query()->where('user_id', $userId)->whereColumn('quantity', '<=', 'minimum_stock')
            : null;
        $lowStockCount = $stockQuery ? (clone $stockQuery)->count() : 0;
        $lowStockItems = $stockQuery ? $stockQuery->with('ingredient:id,name,unit')->orderBy('id')->limit(3)->get() : new EloquentCollection;

        $upcomingReminders = $userId
            ? Reminder::query()->where('user_id', $userId)
                ->where('is_completed', false)
                ->orderBy('reminder_time')
                ->limit(3)
                ->get()
            : new EloquentCollection;

        $pendingTasks = $userId
            ? Task::query()->where('user_id', $userId)->where('status', '!=', 'completed')->count()
            : 0;

        $recentExpenses = $userId
            ? Expense::query()->where('user_id', $userId)
                ->whereBetween('expense_date', [$expenseFrom, $expenseUntil])
                ->selectRaw('expense_date, SUM(amount) as amount')
                ->groupBy('expense_date')->get()
                ->groupBy(fn (Expense $expense): string => $expense->expense_date?->format('Y-m') ?? 'unknown')
            : collect();

        $chartData = collect(range(5, 0))->map(function (int $monthsAgo) use ($now, $recentExpenses): array {
            $month = $now->copy()->startOfMonth()->subMonths($monthsAgo);
            $monthTotal = collect($recentExpenses->get($month->format('Y-m'), []))->sum('amount');

            return [
                'label' => $month->translatedFormat('M'),
                'value' => (float) $monthTotal,
            ];
        })->all();

        $dashboardTasks = $userId
            ? Task::query()->where('user_id', $userId)
                ->where('status', '!=', 'completed')
                ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END')
                ->orderBy('due_date')
                ->limit(4)
                ->get()
            : new EloquentCollection;

        $bills = $userId ? Bill::query()->where('user_id', $userId)->unpaid() : null;
        $billTotals = $bills
            ? (clone $bills)->selectRaw('COUNT(*) as total_count, COALESCE(SUM(amount), 0) as total_amount, SUM(CASE WHEN due_date <= ? THEN 1 ELSE 0 END) as due_count', [$today->toDateString()])->first()
            : null;

        $activeRental = $userId
            ? Rental::query()->where('user_id', $userId)->where('status', 'active')->latest('move_in')->first()
            : null;
        $latestRental = $activeRental ?: ($userId
            ? Rental::query()->where('user_id', $userId)
                ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
                ->latest('created_at')
                ->latest('id')
                ->first()
            : null);
        $nextRentalInvoice = $activeRental
            ? $activeRental->invoices()->whereIn('status', ['unpaid', 'review'])->orderBy('due_date')->first()
            : null;

        return view('livewire.dashboard', [
            'dashboardTasks' => $dashboardTasks,
            'latestExpenses' => $userId ? Expense::query()->where('user_id', $userId)->orderByDesc('expense_date')->orderByDesc('id')->limit(4)->get() : new EloquentCollection,
            'activeRental' => $activeRental,
            'latestRental' => $latestRental,
            'nextRentalInvoice' => $nextRentalInvoice,
            'pendingRentals' => $userId ? Rental::query()->where('user_id', $userId)->where('status', 'pending')->count() : 0,
            'unpaidRentalInvoices' => $userId ? RentalInvoice::query()->whereHas('rental', fn ($query) => $query->where('user_id', $userId))->whereIn('status', ['unpaid', 'review'])->count() : 0,
            'dueBills' => (int) ($billTotals?->due_count ?? 0),
            'unpaidBills' => (int) ($billTotals?->total_count ?? 0),
            'unpaidTotal' => (float) ($billTotals?->total_amount ?? 0),
            'currentBudget' => $currentBudget,
            'totalSpent' => (float) $totalSpent,
            'remaining' => max(0, (float) ($currentBudget?->total_budget ?? 0) - (float) $totalSpent),
            'pendingTasks' => $pendingTasks,
            'todaySchedules' => $todaySchedules,
            'todayScheduleCount' => $todayScheduleCount,
            'lowStockCount' => $lowStockCount,
            'lowStockItems' => $lowStockItems,
            'upcomingReminders' => $upcomingReminders,
            'chartData' => $chartData,
        ]);
    }
}
