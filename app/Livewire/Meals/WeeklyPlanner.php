<?php

namespace App\Livewire\Meals;

use App\Models\MealPlan;
use App\Models\Recipe;
use App\Services\MealPlanner;
use App\Support\IndonesianText;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

class WeeklyPlanner extends Component
{
    #[Url(as: 'minggu', except: 0)]
    public int $weekOffset = 0;

    public string $budget = '';

    public ?string $notice = null;

    #[\Livewire\Attributes\Locked]
    public ?int $generatedListId = null;

    public function previousWeek(): void
    {
        $this->weekOffset = max(-52, $this->weekOffset - 1);
        $this->notice = null;
        $this->generatedListId = null;
    }

    public function nextWeek(): void
    {
        $this->weekOffset = min(52, $this->weekOffset + 1);
        $this->notice = null;
        $this->generatedListId = null;
    }

    public function thisWeek(): void
    {
        $this->weekOffset = 0;
        $this->notice = null;
        $this->generatedListId = null;
    }

    public function setRecipe(string $date, string $slot, string $recipeId = ''): void
    {
        abort_unless(auth()->check(), 403);

        $day = Carbon::parse($date)->startOfDay();
        $start = $this->weekStart();

        if ($day->lt($start) || $day->gt($start->copy()->addDays(6)) || ! array_key_exists($slot, MealPlan::SLOTS)) {
            return;
        }

        app(MealPlanner::class)->set(auth()->user(), $day, $slot, $recipeId === '' ? null : (int) $recipeId);
        $this->notice = null;
        $this->generatedListId = null;
    }

    public function autoFill(bool $overwrite = false): void
    {
        abort_unless(auth()->check(), 403);

        $this->generatedListId = null;
        $result = app(MealPlanner::class)->autoFill(auth()->user(), $this->weekStart(), max(10000, $this->budgetAmount()), $overwrite);

        if ($result['no_recipes']) {
            $this->notice = 'Belum ada resep. Admin perlu menambahkan resep dulu agar menu bisa disusun.';

            return;
        }

        $this->notice = $result['filled'] === 0
            ? 'Semua slot minggu ini sudah terisi. Pilih "Susun ulang" untuk membuat menu baru.'
            : $result['filled'].' menu diisi otomatis, estimasi '.IndonesianText::formatRupiah($result['total']).' dari anggaran '.IndonesianText::formatRupiah($result['budget']).'.'
            .($result['over_budget'] ? ' Sedikit melebihi anggaran karena resep termurah pun sudah di atas batas per menu.' : '');
    }

    public function clearWeek(): void
    {
        abort_unless(auth()->check(), 403);

        $this->generatedListId = null;
        $removed = app(MealPlanner::class)->clearWeek(auth()->user(), $this->weekStart());
        $this->notice = $removed.' menu dihapus dari minggu ini.';
    }

    public function makeShoppingList(): void
    {
        abort_unless(auth()->check(), 403);

        $this->generatedListId = null;
        $result = app(MealPlanner::class)->shoppingList(auth()->user(), $this->weekStart());

        if ($result['list'] === null) {
            $this->notice = 'Tidak ada bahan yang perlu dibeli: menu belum dipilih, atau semua bahan sudah ada di stokmu.';

            return;
        }

        $this->generatedListId = $result['list']->id;
        $this->notice = 'Daftar belanja "'.$result['list']->name.'" siap: '.$result['added'].' bahan ditambahkan, '.$result['updated'].' diperbarui.'
            .($result['review'] ? ' '.$result['review'].' bahan sudah ditandai dibeli dan tidak diubah. Cek stok serta jumlahnya secara manual.' : '')
            .' Catat barang yang dibeli ke stok agar perhitungan berikutnya akurat.';
    }

    public function render(): View
    {
        abort_unless(auth()->check(), 403);

        $planner = app(MealPlanner::class);
        $start = $this->weekStart();
        $entries = $planner->entries(auth()->user(), $start);
        $totals = $planner->totalsFromEntries($entries);
        $budget = $this->budgetAmount();

        $days = [];

        for ($dayOffset = 0; $dayOffset < 7; $dayOffset++) {
            $date = $start->copy()->addDays($dayOffset);
            $dateKey = $date->toDateString();
            $cells = [];
            $dayTotal = 0.0;

            foreach (MealPlan::SLOTS as $slot => $label) {
                $entry = $entries->get($dateKey.'|'.$slot);
                $dayTotal += (float) ($entry?->recipe?->estimated_cost ?? 0);
                $cells[] = [
                    'slot' => $slot,
                    'label' => $label,
                    'entry' => $entry,
                ];
            }

            $days[] = [
                'key' => $dateKey,
                'date' => $date,
                'today' => $date->isToday(),
                'cells' => $cells,
                'total' => $dayTotal,
            ];
        }

        $recipes = Recipe::query()
            ->orderBy('title')
            ->get(['id', 'title', 'estimated_cost']);

        return view('livewire.meals.weekly-planner', [
            'days' => $days,
            'recipes' => $recipes,
            'totals' => $totals,
            'budgetAmount' => $budget,
            'difference' => $budget - $totals['total'],
            'weekLabel' => $start->translatedFormat('d M').' - '.$start->copy()->addDays(6)->translatedFormat('d M Y'),
            'slotCount' => count(MealPlan::SLOTS) * 7,
        ]);
    }

    private function weekStart(): Carbon
    {
        return app(MealPlanner::class)->weekStart(now()->addWeeks(max(-52, min(52, $this->weekOffset))));
    }

    private function budgetAmount(): int
    {
        $amount = (int) preg_replace('/\D/', '', $this->budget);

        return $amount === 0 ? 0 : min(max($amount, 10000), 100000000);
    }
}
