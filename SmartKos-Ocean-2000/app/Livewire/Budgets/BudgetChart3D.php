<?php

namespace App\Livewire\Budgets;

use Illuminate\Contracts\View\View;
use Livewire\Component;

class BudgetChart3D extends Component
{
    public array $chartData = [];

    public function mount(array $chartData = []): void
    {
        $this->chartData = $chartData;
    }

    public function render(): View
    {
        return view('livewire.budgets.budget-chart3-d');
    }
}
