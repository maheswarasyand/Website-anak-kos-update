<?php

namespace App\Livewire\Expenses;

use App\Models\Budget;
use App\Models\Expense;
use App\Support\IndonesianNumber;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;
use Livewire\Component;

class ExpenseForm extends Component
{
    public bool $showModal = false;

    public ?int $editingId = null;

    public ?int $budget_id = null;

    public string $category = 'Food';

    public string $expense_date = '';

    public string $amount = '';

    public string $description = '';

    public array $categories = ['Food', 'Transport', 'Utilities', 'Household', 'Education', 'Health', 'Other'];

    public function mount(): void
    {
        $this->expense_date = now()->toDateString();
    }

    #[On('expense-form-open')]
    public function open(?int $expenseId = null): void
    {
        abort_unless(auth()->check(), 403);

        $this->resetValidation();
        $this->editingId = $expenseId;
        $this->expense_date = now()->toDateString();
        $this->category = 'Food';
        $this->description = '';
        $this->amount = '';

        if ($expenseId) {
            $expense = $this->ownedExpenses()->findOrFail($expenseId);
            $this->budget_id = $expense->budget_id;
            $this->category = $expense->category ?? 'Other';
            $this->expense_date = $expense->expense_date?->toDateString() ?? now()->toDateString();
            $this->amount = IndonesianNumber::formatMoney($expense->amount);
            $this->description = $expense->description ?? '';
        } else {
            $this->budget_id = $this->budgets()->where('month', now()->month)
                ->where('year', now()->year)
                ->value('id');
        }

        $this->showModal = true;
    }

    public function save(): void
    {
        abort_unless(auth()->check(), 403);

        $this->amount = IndonesianNumber::normalizeMoney($this->amount) ?? '';

        $validated = $this->validate([
            'budget_id' => ['required', 'integer', 'exists:budgets,id'],
            'category' => ['required', 'string', 'max:50'],
            'expense_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $budget = $this->budgets()->findOrFail($validated['budget_id']);
        $expense = $this->editingId
            ? $this->ownedExpenses()->findOrFail($this->editingId)
            : new Expense;

        $expense->fill($validated);
        $expense->user_id = auth()->id();
        $expense->budget_id = $budget->id;
        $expense->save();

        $this->showModal = false;
        $this->dispatch('expense-saved');
    }

    public function render(): View
    {
        return view('livewire.expenses.expense-form', [
            'allBudgets' => auth()->check()
                ? $this->budgets()->orderByDesc('year')->orderByDesc('month')->get()
                : collect(),
        ]);
    }

    private function budgets(): Builder
    {
        abort_unless(auth()->check(), 403);

        return Budget::query()->where('user_id', auth()->id());
    }

    private function ownedExpenses(): Builder
    {
        abort_unless(auth()->check(), 403);

        return Expense::query()->where('user_id', auth()->id());
    }
}
