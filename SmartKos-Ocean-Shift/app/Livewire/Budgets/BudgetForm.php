<?php

namespace App\Livewire\Budgets;

use App\Models\Budget;
use App\Support\IndonesianNumber;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;
use Livewire\Component;

class BudgetForm extends Component
{
    public bool $showModal = false;

    public ?int $editingId = null;

    public int $month;

    public int $year;

    public string $total_budget = '';

    public string $saving_target = '0';

    public function mount(): void
    {
        $this->month = now()->month;
        $this->year = now()->year;
    }

    #[On('budget-form-open')]
    public function open(?int $budgetId = null): void
    {
        abort_unless(auth()->check(), 403);

        $this->resetValidation();
        $this->editingId = $budgetId;

        if ($budgetId) {
            $budget = $this->ownedBudgets()->findOrFail($budgetId);
            $this->month = $budget->month;
            $this->year = $budget->year;
            $this->total_budget = IndonesianNumber::formatMoney($budget->total_budget);
            $this->saving_target = IndonesianNumber::formatMoney($budget->saving_target);
        } else {
            $this->month = now()->month;
            $this->year = now()->year;
            $this->total_budget = '';
            $this->saving_target = 0;
        }

        $this->showModal = true;
    }

    public function save(): void
    {
        abort_unless(auth()->check(), 403);

        $this->total_budget = IndonesianNumber::normalizeMoney($this->total_budget) ?? '';
        $this->saving_target = IndonesianNumber::normalizeMoney($this->saving_target) ?? 0;

        $validated = $this->validate([
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer', 'between:2020,2100'],
            'total_budget' => ['required', 'numeric', 'min:0'],
            'saving_target' => ['nullable', 'numeric', 'min:0'],
        ]);

        if ($this->editingId) {
            $this->ownedBudgets()->findOrFail($this->editingId)->update($validated);
        } else {
            Budget::query()->updateOrCreate(
                [
                    'user_id' => auth()->id(),
                    'month' => $validated['month'],
                    'year' => $validated['year'],
                ],
                $validated,
            );
        }

        $this->showModal = false;
        $this->dispatch('budget-saved');
    }

    public function render(): View
    {
        return view('livewire.budgets.budget-form');
    }

    private function ownedBudgets(): Builder
    {
        abort_unless(auth()->check(), 403);

        return Budget::query()->where('user_id', auth()->id());
    }
}
