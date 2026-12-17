<?php

namespace App\Livewire\Tasks;

use App\Models\Task;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;
use Livewire\Component;

class TaskForm extends Component
{
    public bool $showModal = false;

    public ?int $editingId = null;

    public string $title = '';

    public string $description = '';

    public string $category = '';

    public string $priority = 'medium';

    public string $status = 'pending';

    public string $due_date = '';

    public bool $is_recurring = false;

    public string $recurrence_type = '';

    #[On('task-form-open')]
    public function open(?int $taskId = null): void
    {
        abort_unless(auth()->check(), 403);

        $this->resetValidation();
        $this->reset(['title', 'description', 'category', 'due_date', 'recurrence_type']);
        $this->priority = 'medium';
        $this->status = 'pending';
        $this->is_recurring = false;
        $this->editingId = $taskId;

        if ($taskId) {
            $task = $this->ownedTasks()->findOrFail($taskId);
            $this->title = $task->title;
            $this->description = $task->description ?? '';
            $this->category = $task->category ?? '';
            $this->priority = $task->priority;
            $this->status = $task->status;
            $this->due_date = $task->due_date?->format('Y-m-d\TH:i') ?? '';
            $this->is_recurring = $task->is_recurring;
            $this->recurrence_type = $task->recurrence_type ?? '';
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
            'priority' => ['required', 'in:low,medium,high'],
            'status' => ['required', 'in:pending,in_progress,completed'],
            'due_date' => ['nullable', 'required_if:is_recurring,true', 'date'],
            'is_recurring' => ['boolean'],
            'recurrence_type' => ['nullable', 'required_if:is_recurring,true', 'in:daily,weekly,monthly'],
        ]);

        $validated['due_date'] = $validated['due_date'] ?: null;
        $validated['recurrence_type'] = $validated['is_recurring'] ? $validated['recurrence_type'] : null;
        $task = $this->editingId
            ? $this->ownedTasks()->findOrFail($this->editingId)
            : new Task;
        $task->user_id = auth()->id();
        app(\App\Services\TaskRecurrence::class)->save($task, $validated);

        $this->showModal = false;
        $this->dispatch('task-saved');
    }

    public function render(): View
    {
        return view('livewire.tasks.task-form');
    }

    private function ownedTasks(): Builder
    {
        abort_unless(auth()->check(), 403);

        return Task::query()->where('user_id', auth()->id());
    }
}
