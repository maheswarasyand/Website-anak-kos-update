<?php

namespace App\Livewire\Schedules;

use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;
use Livewire\Component;

class ScheduleCalendar extends Component
{
    public int $weekOffset = 0;

    public function previousWeek(): void { $this->weekOffset = max(-104, $this->weekOffset - 1); }
    public function nextWeek(): void { $this->weekOffset = min(104, $this->weekOffset + 1); }
    public function thisWeek(): void { $this->weekOffset = 0; }
    public function updatedWeekOffset(): void { $this->weekOffset = max(-104, min(104, $this->weekOffset)); }

    #[On('schedule-saved')]
    public function refreshSchedules(): void {}

    public function openCreate(): void
    {
        $this->dispatch('schedule-form-open');
    }

    public function openEdit(int $scheduleId): void
    {
        $this->ownedSchedules()->findOrFail($scheduleId);
        $this->dispatch('schedule-form-open', scheduleId: $scheduleId);
    }

    public function delete(int $scheduleId): void
    {
        $this->ownedSchedules()->findOrFail($scheduleId)->delete();
    }

    public function render(): View
    {
        $weekStart = now()->startOfWeek(Carbon::MONDAY)->addWeeks(max(-104, min(104, $this->weekOffset)));
        $weekEnd = $weekStart->copy()->endOfWeek(Carbon::SUNDAY);
        $schedules = auth()->check()
            ? $this->ownedSchedules()
                ->whereBetween('start_time', [$weekStart, $weekEnd])
                ->orderBy('start_time')
                ->get()
            : collect();
        $days = collect(range(0, 6))->map(function (int $offset) use ($weekStart, $schedules): array {
            $date = $weekStart->copy()->addDays($offset);

            return [
                'date' => $date,
                'schedules' => $schedules->filter(
                    fn (Schedule $schedule): bool => $schedule->start_time?->isSameDay($date) ?? false,
                ),
            ];
        });

        return view('livewire.schedules.schedule-calendar', [
            'days' => $days,
            'weekLabel' => $weekStart->translatedFormat('d M').' - '.$weekEnd->translatedFormat('d M Y'),
            'todaySchedules' => $this->weekOffset !== 0 && auth()->check()
                ? $this->ownedSchedules()->whereBetween('start_time', [now()->startOfDay(), now()->endOfDay()])->orderBy('start_time')->get()
                : $schedules->filter(fn (Schedule $schedule): bool => $schedule->start_time?->isToday() ?? false),
        ]);
    }

    private function ownedSchedules(): Builder
    {
        abort_unless(auth()->check(), 403);

        return Schedule::query()->where('user_id', auth()->id());
    }
}
