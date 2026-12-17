<?php

namespace App\Livewire\Reminders;

use App\Models\Reminder;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;
use Livewire\Component;

class ReminderList extends Component
{
    #[On('reminder-saved')]
    public function refreshReminders(): void {}

    public function openCreate(): void
    {
        $this->dispatch('reminder-form-open');
    }

    public function openEdit(int $reminderId): void
    {
        $this->ownedReminders()->findOrFail($reminderId);
        $this->dispatch('reminder-form-open', reminderId: $reminderId);
    }

    public function toggleCompleted(int $reminderId): void
    {
        $reminder = $this->ownedReminders()->findOrFail($reminderId);
        $reminder->update(['is_completed' => ! $reminder->is_completed]);
    }

    public function delete(int $reminderId): void
    {
        $this->ownedReminders()->findOrFail($reminderId)->delete();
    }

    public function render(): View
    {
        $reminders = auth()->check()
            ? $this->ownedReminders()->orderBy('is_completed')->orderBy('reminder_time')->get()
            : collect();

        return view('livewire.reminders.reminder-list', [
            'reminders' => $reminders,
            'pendingCount' => $reminders->where('is_completed', false)->count(),
            'completedCount' => $reminders->where('is_completed', true)->count(),
        ]);
    }

    private function ownedReminders(): Builder
    {
        abort_unless(auth()->check(), 403);

        return Reminder::query()->where('user_id', auth()->id());
    }
}
