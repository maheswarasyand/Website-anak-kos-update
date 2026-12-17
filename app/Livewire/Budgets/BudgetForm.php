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
            'total_budget' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'saving_target' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
        ]);

        if ($this->editingId) {
            $budget = $this->ownedBudgets()->findOrFail($this->editingId);
            if ($this->ownedBudgets()->where('month', $validated['month'])->where('year', $validated['year'])->where('id', '!=', $budget->id)->exists()) {
                $this->addError('month', 'Anggaran untuk periode ini sudah ada. Pilih periode lain.');
                return;
            }
            if (((int) $budget->month !== (int) $validated['month'] || (int) $budget->year !== (int) $validated['year']) && $budget->expenses()->exists()) {
                $this->addError('month', 'Periode anggaran yang sudah memiliki pengeluaran tidak dapat diubah.');
                return;
            }
            $budget->update($validated);
        } else {
            if ($this->ownedBudgets()->where('month', $validated['month'])->where('year', $validated['year'])->exists()) {
                $this->addError('month', 'Anggaran untuk periode ini sudah ada. Buka anggaran tersebut untuk mengeditnya.');
                return;
            }
            $budget = new Budget($validated);
            $budget->user_id = auth()->id();
            $budget->save();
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
