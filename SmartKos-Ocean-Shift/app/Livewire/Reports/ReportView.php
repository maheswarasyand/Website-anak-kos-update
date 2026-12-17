<?php

namespace App\Livewire\Reports;

use App\Services\FinanceReport;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

class ReportView extends Component
{
    public const COLORS = ['#1553B8', '#0A9FDC', '#1FA971', '#F59E0B', '#F43F5E', '#0F766E', '#64748B', '#8B5CF6'];

    #[Url(as: 'bulan', except: 0)]
    public int $month = 0;

    #[Url(as: 'tahun', except: 0)]
    public int $year = 0;

    public function mount(): void
    {
        $this->normalize();
    }

    public function previousMonth(): void
    {
        $date = $this->current()->subMonthNoOverflow();
        $this->month = $date->month;
        $this->year = $date->year;
    }

    public function nextMonth(): void
    {
        $date = $this->current()->addMonthNoOverflow();

        if ($date->gt(now()->endOfMonth())) {
            return;
        }

        $this->month = $date->month;
        $this->year = $date->year;
    }

    public function thisMonth(): void
    {
        $this->month = now()->month;
        $this->year = now()->year;
    }

    public function render(FinanceReport $reports): View
    {
        abort_unless(auth()->check(), 403);
        $this->normalize();

        $report = $reports->build(auth()->user(), $this->month, $this->year);

        $stops = [];
        $cursor = 0.0;
        foreach (array_slice($report['categories'], 0, 8) as $i => $category) {
            $end = min(100.0, $cursor + $category['percent']);
            $stops[] = self::COLORS[$i % count(self::COLORS)].' '.$cursor.'% '.$end.'%';
            $cursor = $end;
        }

        return view('livewire.reports.report-view', [
            'report' => $report,
            'colors' => self::COLORS,
            'donut' => $stops === [] ? '#E2E8F0 0% 100%' : implode(', ', $stops).($cursor < 100 ? ', #E2E8F0 '.$cursor.'% 100%' : ''),
            'isCurrentMonth' => $this->current()->isSameMonth(now()),
        ]);
    }

    private function normalize(): void
    {
        $this->month = $this->month >= 1 && $this->month <= 12 ? $this->month : now()->month;
        $this->year = $this->year >= 2000 && $this->year <= 2100 ? $this->year : now()->year;
    }

    private function current(): Carbon
    {
        return Carbon::create($this->year, $this->month, 1)->startOfDay();
    }
}
