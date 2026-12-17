<?php

namespace App\Livewire\Budgets;

use App\Models\Budget;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;
use Livewire\Component;

class BudgetList extends Component
{
    #[On('budget-saved')]
    public function refreshBudgets(): void {}

    public function openCreate(): void
    {
        $this->dispatch('budget-form-open');
    }

    public function openEdit(int $budgetId): void
    {
        $this->ownedBudgets()->findOrFail($budgetId);
        $this->dispatch('budget-form-open', budgetId: $budgetId);
    }

    public function delete(int $budgetId): void
    {
        $this->ownedBudgets()->findOrFail($budgetId)->delete();
    }

    public function render(): View
    {
        $budgets = auth()->check()
            ? $this->ownedBudgets()
                ->withSum('expenses', 'amount')
                ->orderByDesc('year')
                ->orderByDesc('month')
                ->get()
            : collect();

        return view('livewire.budgets.budget-list', [
            'budgets' => $budgets,
            'totalAll' => $budgets->sum('total_budget'),
            'spentAll' => $budgets->sum(fn (Budget $budget): float => (float) ($budget->expenses_sum_amount ?? 0)),
        ]);
    }

    private function ownedBudgets(): Builder
    {
        abort_unless(auth()->check(), 403);

        return Budget::query()->where('user_id', auth()->id());
    }
}
