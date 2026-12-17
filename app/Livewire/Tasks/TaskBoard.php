<?php

namespace App\Livewire\Tasks;

use App\Models\Task;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;
use Livewire\Component;

class TaskBoard extends Component
{
    #[On('task-saved')]
    public function refreshTasks(): void {}

    public function openCreate(): void
    {
        $this->dispatch('task-form-open');
    }

    public function openEdit(int $taskId): void
    {
        $this->ownedTasks()->findOrFail($taskId);
        $this->dispatch('task-form-open', taskId: $taskId);
    }

    public function changeStatus(int $taskId, string $status): void
    {
        abort_unless(in_array($status, ['pending', 'in_progress', 'completed'], true), 422);

        app(\App\Services\TaskRecurrence::class)->save($this->ownedTasks()->findOrFail($taskId), ['status' => $status]);
    }

    public function delete(int $taskId): void
    {
        $this->ownedTasks()->findOrFail($taskId)->delete();
    }

    public function render(): View
    {
        return view('livewire.tasks.task-board', [
            'tasks' => auth()->check()
                ? $this->ownedTasks()->orderByRaw("CASE status WHEN 'pending' THEN 1 WHEN 'in_progress' THEN 2 ELSE 3 END")
                    ->orderBy('due_date')
                    ->get()
                : collect(),
        ]);
    }

    private function ownedTasks(): Builder
    {
        abort_unless(auth()->check(), 403);

        return Task::query()->where('user_id', auth()->id());
    }
}
