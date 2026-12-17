<?php

namespace App\Livewire\Schedules;

use App\Models\Schedule;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;
use Livewire\Component;

class ScheduleForm extends Component
{
    public bool $showModal = false;

    public ?int $editingId = null;

    public string $title = '';

    public string $description = '';

    public string $category = '';

    public string $start_time = '';

    public string $end_time = '';

    #[On('schedule-form-open')]
    public function open(?int $scheduleId = null): void
    {
        abort_unless(auth()->check(), 403);

        $this->resetValidation();
        $this->reset(['title', 'description', 'category', 'start_time', 'end_time']);
        $this->editingId = $scheduleId;

        if ($scheduleId) {
            $schedule = $this->ownedSchedules()->findOrFail($scheduleId);
            $this->title = $schedule->title;
            $this->description = $schedule->description ?? '';
            $this->category = $schedule->category ?? '';
            $this->start_time = $schedule->start_time?->format('Y-m-d\TH:i') ?? '';
            $this->end_time = $schedule->end_time?->format('Y-m-d\TH:i') ?? '';
        }

        $this->showModal = true;
    }

    public function save(): void
    {
        abort_unless(auth()->check(), 403);

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category' => ['nullable', 'string', 'max:50'],
            'start_time' => ['required', 'date'],
            'end_time' => ['nullable', 'date', 'after_or_equal:start_time'],
        ]);
        $validated['end_time'] = $validated['end_time'] ?: null;

        $schedule = $this->editingId
            ? $this->ownedSchedules()->findOrFail($this->editingId)
            : new Schedule;
        $schedule->fill($validated);
        $schedule->user_id = auth()->id();
        $schedule->save();

        $this->showModal = false;
        $this->dispatch('schedule-saved');
    }

    public function delete(int $scheduleId): void
    {
        $this->ownedSchedules()->findOrFail($scheduleId)->delete();
        $this->showModal = false;
        $this->dispatch('schedule-saved');
    }

    public function render(): View
    {
        return view('livewire.schedules.schedule-form');
    }

    private function ownedSchedules(): Builder
    {
        abort_unless(auth()->check(), 403);

        return Schedule::query()->where('user_id', auth()->id());
    }
}
