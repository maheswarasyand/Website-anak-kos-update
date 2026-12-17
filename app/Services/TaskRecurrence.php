<?php
namespace App\Services;

use App\Models\Task;
use Illuminate\Support\Facades\DB;

/** Complete an occurrence once, preserving its history and scheduling a single next occurrence. */
class TaskRecurrence
{
    public function save(Task $task, array $attributes): Task
    {
        return DB::transaction(function () use ($task, $attributes) {
            $record = $task->exists ? Task::where('user_id', $task->user_id)->lockForUpdate()->findOrFail($task->id) : $task;
            $wasCompleted = $record->exists && $record->status === 'completed';
            $record->fill($attributes);
            if ($record->isDirty('due_date') || $record->isDirty('recurrence_type')) {
                $record->repeat_anchor_day = $record->due_date?->day;
            }
            $record->save();
            if ($wasCompleted || $record->status !== 'completed' || !$record->is_recurring || !$record->due_date || $record->repeat_generated_at || !in_array($record->recurrence_type, ['daily','weekly','monthly'], true)) {
                return $record;
            }
            $next = $record->due_date->copy();
            $anchor = $record->repeat_anchor_day ?: $next->day;
            // Move forward at least one occurrence, skipping elapsed dates rather than flooding the task board.
            $now = now();
            if ($record->recurrence_type === 'monthly') {
                $next->addMonthNoOverflow();
                if ($next->lt($now)) {
                    $months = max(0, ($now->year - $next->year) * 12 + $now->month - $next->month);
                    $next->addMonthsNoOverflow($months);
                }
                $next->day = min($anchor, $next->daysInMonth);
                if ($next->lte($now)) {
                    $next->addMonthNoOverflow();
                    $next->day = min($anchor, $next->daysInMonth);
                }
            } else {
                $step = $record->recurrence_type === 'daily' ? 1 : 7;
                $next->addDays($step);
                if ($next->lte($now)) {
                    $intervals = max(1, (int) floor($next->diffInDays($now) / $step) + 1);
                    $next->addDays($intervals * $step);
                }
            }
            $successor = new Task($record->only(['user_id','title','description','category','priority','is_recurring','recurrence_type']));
            $successor->status = 'pending';
            $successor->due_date = $next;
            $successor->repeat_anchor_day = $anchor;
            $successor->save();
            $record->repeat_generated_at = $now;
            $record->save();
            return $record;
        }, 3);
    }
}
