<?php

namespace App\Livewire\Bills;

use App\Models\Bill;
use App\Support\IndonesianNumber;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;

class BillForm extends Component
{
    public bool $showModal = false;

    public ?int $editingId = null;

    public string $title = '';

    public string $category = 'Sewa kos';

    public string $amount = '';

    public string $due_date = '';

    public bool $is_recurring = false;

    public string $notes = '';

    #[On('bill-form-open')]
    public function open(?int $billId = null): void
    {
        abort_unless(auth()->check(), 403);

        $this->resetValidation();
        $this->reset(['title', 'amount', 'notes', 'is_recurring']);
        $this->category = 'Sewa kos';
        $this->due_date = now()->addDays(7)->format('Y-m-d');
        $this->editingId = $billId;

        if ($billId) {
            $bill = $this->ownedBills()->findOrFail($billId);
            $this->title = $bill->title;
            $this->category = $bill->category;
            $this->amount = IndonesianNumber::formatMoney($bill->amount);
            $this->due_date = $bill->due_date->format('Y-m-d');
            $this->is_recurring = $bill->is_recurring;
            $this->notes = $bill->notes ?? '';
        }

        $this->showModal = true;
    }

    public function save(): void
    {
        abort_unless(auth()->check(), 403);

        $this->amount = IndonesianNumber::normalizeMoney($this->amount) ?? '';

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:150'],
            'category' => ['required', Rule::in(Bill::CATEGORIES)],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'due_date' => ['required', 'date'],
            'is_recurring' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $bill = $this->editingId ? $this->ownedBills()->findOrFail($this->editingId) : new Bill;
        $bill->fill($validated);
        $bill->user_id = auth()->id();
        $bill->due_day = (int) date('j', strtotime($validated['due_date']));

        if (! $bill->exists) {
            $bill->status = 'unpaid';
        }

        $bill->save();

        $this->showModal = false;
        $this->dispatch('bill-saved');
    }

    public function render(): View
    {
        return view('livewire.bills.bill-form', ['categories' => Bill::CATEGORIES]);
    }

    private function ownedBills(): Builder
    {
        abort_unless(auth()->check(), 403);

        return Bill::query()->where('user_id', auth()->id());
    }
}
