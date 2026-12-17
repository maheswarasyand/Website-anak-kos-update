<?php

namespace App\Livewire\Expenses;

use App\Models\Budget;
use App\Models\Expense;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;
use Livewire\Component;

class ExpenseList extends Component
{
    public int $month;

    public int $year;

    public function mount(): void
    {
        $this->month = now()->month;
        $this->year = now()->year;
    }

    public function updatedMonth(): void
    {
        $this->month = max(1, min(12, $this->month));
    }

    public function updatedYear(): void
    {
        $this->year = max(2020, min(2100, $this->year));
    }

    #[On('expense-saved')]
    public function refreshExpenses(): void {}

    public function openCreate(): void
    {
        $budget = $this->budget();
        abort_unless($budget, 403);
        $this->dispatch('expense-form-open', budgetId: $budget->id);
    }

    public function openEdit(int $expenseId): void
    {
        $this->ownedExpenses()->findOrFail($expenseId);
        $this->dispatch('expense-form-open', expenseId: $expenseId);
    }

    public function delete(int $expenseId): void
    {
        $this->ownedExpenses()->findOrFail($expenseId)->delete();
    }

    public function render(): View
    {
        $budget = $this->budget();
        $expenses = $budget
            ? $this->ownedExpenses()->where('budget_id', $budget->id)->latest('expense_date')->get()
            : collect();
        $total = $expenses->sum('amount');

        return view('livewire.expenses.expense-list', [
            'budget' => $budget,
            'expenses' => $expenses,
            'total' => $total,
            'byCategory' => $expenses->groupBy(fn (Expense $expense): string => $expense->category ?: 'Other')
                ->map(fn ($items) => $items->sum('amount')),
        ]);
    }

    private function budget(): ?Budget
    {
        if (! auth()->check()) {
            return null;
        }

        return Budget::query()
            ->where('user_id', auth()->id())
            ->where('month', $this->month)
            ->where('year', $this->year)
            ->first();
    }

    private function ownedExpenses(): Builder
    {
        abort_unless(auth()->check(), 403);

        return Expense::query()->where('user_id', auth()->id());
    }
}
