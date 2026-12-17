<?php

namespace App\Livewire\Reminders;

use App\Models\Reminder;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;
use Livewire\Component;

class ReminderForm extends Component
{
    public bool $showModal = false;

    public ?int $editingId = null;

    public string $title = '';

    public string $description = '';

    public string $reminder_time = '';

    #[On('reminder-form-open')]
    public function open(?int $reminderId = null): void
    {
        abort_unless(auth()->check(), 403);

        $this->resetValidation();
        $this->reset(['title', 'description']);
        $this->reminder_time = now()->format('Y-m-d\TH:i');
        $this->editingId = $reminderId;

        if ($reminderId) {
            $reminder = $this->ownedReminders()->findOrFail($reminderId);
            $this->title = $reminder->title;
            $this->description = $reminder->description ?? '';
            $this->reminder_time = $reminder->reminder_time->format('Y-m-d\TH:i');
        }

        $this->showModal = true;
    }

    public function save(): void
    {
        abort_unless(auth()->check(), 403);

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'reminder_time' => ['required', 'date'],
        ]);

        $reminder = $this->editingId
            ? $this->ownedReminders()->findOrFail($this->editingId)
            : new Reminder;
        $reminder->fill($validated);
        $reminder->user_id = auth()->id();
        $reminder->save();

        $this->showModal = false;
        $this->dispatch('reminder-saved');
    }

    public function render(): View
    {
        return view('livewire.reminders.reminder-form');
    }

    private function ownedReminders(): Builder
    {
        abort_unless(auth()->check(), 403);

        return Reminder::query()->where('user_id', auth()->id());
    }
}
