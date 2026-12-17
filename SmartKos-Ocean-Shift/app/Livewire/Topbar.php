<?php

namespace App\Livewire;

use App\Models\Bill;
use App\Models\Budget;
use App\Models\Expense;
use App\Models\Inventory;
use App\Models\Kos;
use App\Models\Recipe;
use App\Models\Reminder;
use App\Models\Schedule;
use App\Models\ShoppingList;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Component;

class Topbar extends Component
{
    public bool $searchOpen = false;

    public bool $notificationsOpen = false;

    public string $search = '';

    public function openSearch(): void
    {
        $this->notificationsOpen = false;
        $this->searchOpen = true;
    }

    public function closeSearch(): void
    {
        $this->searchOpen = false;
        $this->search = '';
    }

    public function toggleNotifications(): void
    {
        $this->searchOpen = false;
        $this->notificationsOpen = ! $this->notificationsOpen;
    }

    public function closeNotifications(): void
    {
        $this->notificationsOpen = false;
    }

    public function updatedSearch(): void
    {
        $this->search = mb_substr($this->search, 0, 100);
    }

    public function render(): View
    {
        $user = auth()->user();
        $query = trim($this->search);

        return view('livewire.topbar', [
            'pageTitle' => [
                'dashboard' => 'Dashboard',
                'budgets.index' => 'Anggaran',
                'expenses.index' => 'Pengeluaran',
                'bills.index' => 'Tagihan',
                'reports.index' => 'Laporan',
                'meals.index' => 'Menu Mingguan',
                'tasks.index' => 'Tugas',
                'schedules.index' => 'Jadwal',
                'reminders.index' => 'Pengingat',
                'shopping.index' => 'Daftar Belanja',
                'inventory.index' => 'Persediaan',
                'chat.index' => 'Percakapan',
                'profile.edit' => 'Profil',
                'recipes.index' => 'Resep',
                'rooms.index' => 'Cari Kos 3D',
            ][request()->route()?->getName()] ?? 'Dashboard',
            'searchResults' => mb_strlen($query) >= 2
                ? $this->searchResults($user, $query)
                : collect(),
            'notifications' => $user
                ? $this->notifications($user->id)
                : collect(),
        ]);
    }

    public function openFirst(): void
    {
        $first = $this->searchResults(auth()->user(), trim($this->search))->first();

        if ($first) {
            $this->closeSearch();
            $this->redirect($first['url'], navigate: true);
        }
    }

    /**
     * @return array<int, array{label: string, route: string|null, url: string|null, keywords: string, auth: bool}>
     */
    private function pages(?User $user): array
    {
        $pages = [
            ['label' => 'Dashboard', 'route' => 'dashboard', 'keywords' => 'beranda utama home ringkasan', 'auth' => true],
            ['label' => 'Anggaran', 'route' => 'budgets.index', 'keywords' => 'budget keuangan uang tabungan bulanan', 'auth' => true],
            ['label' => 'Pengeluaran', 'route' => 'expenses.index', 'keywords' => 'catat biaya jajan makan transportasi', 'auth' => true],
            ['label' => 'Laporan Keuangan', 'route' => 'reports.index', 'keywords' => 'laporan pdf excel unduh export analisis ringkasan bulanan grafik kategori', 'auth' => true],
            ['label' => 'Menu Mingguan', 'route' => 'meals.index', 'keywords' => 'menu mingguan meal plan rencana makan sarapan siang malam jadwal masak', 'auth' => true],
            ['label' => 'Tagihan', 'route' => 'bills.index', 'keywords' => 'bayar sewa kos listrik air internet jatuh tempo bill lunas', 'auth' => true],
            ['label' => 'Tugas', 'route' => 'tasks.index', 'keywords' => 'todo deadline tenggat kuliah', 'auth' => true],
            ['label' => 'Jadwal', 'route' => 'schedules.index', 'keywords' => 'kalender agenda kuliah kelas', 'auth' => true],
            ['label' => 'Pengingat', 'route' => 'reminders.index', 'keywords' => 'reminder notifikasi alarm', 'auth' => true],
            ['label' => 'Resep', 'route' => 'recipes.index', 'keywords' => 'masak makanan bahan menu dapur makan', 'auth' => false],
            ['label' => 'Daftar Belanja', 'route' => 'shopping.index', 'keywords' => 'belanja beli shopping', 'auth' => true],
            ['label' => 'Persediaan', 'route' => 'inventory.index', 'keywords' => 'stok bahan dapur inventori', 'auth' => true],
            ['label' => 'Cari Kos 3D', 'route' => 'rooms.index', 'keywords' => 'kos kamar 3d hunian sewa daerah cari', 'auth' => true],
            ['label' => 'Chat KostBot', 'route' => 'chat.index', 'keywords' => 'chat ai asisten kostbot bot percakapan', 'auth' => true],
            ['label' => 'Profil', 'route' => 'profile.edit', 'keywords' => 'akun password sandi avatar foto', 'auth' => true],
        ];

        if ($user?->is_admin) {
            $pages[] = ['label' => 'Panel Admin', 'route' => null, 'url' => url('/admin'), 'keywords' => 'admin kelola data crud', 'auth' => true];
        }

        return array_values(array_filter($pages, fn (array $page): bool => $user !== null || ! $page['auth']));
    }

    /**
     * @return Collection<int, array{type: string, title: string, detail: string, url: string}>
     */
    private function searchResults(?User $user, string $query): Collection
    {
        $like = '%'.$query.'%';
        $needle = mb_strtolower($query);
        $groups = [];

        // 1. Pintasan halaman, supaya mengetik "resep" atau "kos" langsung ke menunya.
        foreach ($this->pages($user) as $page) {
            if (str_contains(mb_strtolower($page['label'].' '.$page['keywords']), $needle)) {
                $groups['Halaman'][] = [
                    'type' => 'Halaman',
                    'title' => $page['label'],
                    'detail' => 'Buka halaman '.$page['label'],
                    'url' => $page['url'] ?? route($page['route']),
                ];
            }
        }

        // 2. Resep: judul, deskripsi, dan nama bahan. Terbuka untuk tamu juga.
        $recipes = Recipe::query()
            ->where(function (Builder $builder) use ($like): void {
                $builder->where('title', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhereHas('ingredients', fn (Builder $ingredients) => $ingredients->where('name', 'like', $like));
            })
            ->latest('id')->limit(4)->get(['id', 'title', 'description', 'cooking_time']);

        foreach ($recipes as $recipe) {
            $groups['Resep'][] = [
                'type' => 'Resep',
                'title' => $recipe->title,
                'detail' => $recipe->description ?: $recipe->cooking_time.' menit memasak',
                'url' => route('recipes.index', ['q' => $recipe->title]),
            ];
        }

        if ($user === null) {
            return $this->interleave($groups);
        }

        $userId = $user->id;
        $matches = fn (Builder $builder): Builder => $builder->where(function (Builder $builder) use ($like): void {
            $builder->where('title', 'like', $like)
                ->orWhere('description', 'like', $like);
        });

        // 3. Kos dan daerah
        foreach (Kos::query()->where('is_active', true)
            ->where(function (Builder $builder) use ($like): void {
                $builder->where('name', 'like', $like)
                    ->orWhere('area', 'like', $like)
                    ->orWhere('city', 'like', $like)
                    ->orWhere('address', 'like', $like);
            })
            ->orderByRaw('CASE WHEN name LIKE ? THEN 0 ELSE 1 END', [$like])
            ->orderBy('name')->limit(4)->get(['id', 'name', 'area', 'city']) as $kos) {
            $groups['Kos'][] = [
                'type' => 'Kos',
                'title' => $kos->name,
                'detail' => $kos->area.', '.$kos->city,
                'url' => route('rooms.index', ['kos' => $kos->id]),
            ];
        }

        foreach ($matches(Task::query()->where('user_id', $userId))
            ->latest('id')->limit(3)->get(['id', 'title', 'description']) as $task) {
            $groups['Tugas'][] = [
                'type' => 'Tugas',
                'title' => $task->title,
                'detail' => $task->description ?: 'Buka daftar tugas',
                'url' => route('tasks.index'),
            ];
        }

        foreach ($matches(Schedule::query()->where('user_id', $userId))
            ->latest('start_time')->limit(3)->get(['id', 'title', 'description', 'start_time']) as $schedule) {
            $groups['Jadwal'][] = [
                'type' => 'Jadwal',
                'title' => $schedule->title,
                'detail' => $schedule->start_time?->translatedFormat('d M Y · H:i') ?? 'Buka kalender jadwal',
                'url' => route('schedules.index'),
            ];
        }

        foreach ($matches(Reminder::query()->where('user_id', $userId))
            ->latest('reminder_time')->limit(3)->get(['id', 'title', 'description', 'reminder_time']) as $reminder) {
            $groups['Pengingat'][] = [
                'type' => 'Pengingat',
                'title' => $reminder->title,
                'detail' => $reminder->reminder_time->translatedFormat('d M Y · H:i'),
                'url' => route('reminders.index'),
            ];
        }

        foreach (ShoppingList::query()->where('user_id', $userId)
            ->where('name', 'like', $like)->latest('id')->limit(3)->get(['id', 'name', 'status']) as $list) {
            $groups['Daftar belanja'][] = [
                'type' => 'Daftar belanja',
                'title' => $list->name,
                'detail' => $list->status === 'completed' ? 'Selesai' : 'Aktif',
                'url' => route('shopping.index'),
            ];
        }

        foreach (Inventory::query()->where('user_id', $userId)
            ->whereHas('ingredient', fn (Builder $ingredients) => $ingredients->where('name', 'like', $like))
            ->with('ingredient:id,name,unit')->limit(3)->get() as $item) {
            $groups['Persediaan'][] = [
                'type' => 'Persediaan',
                'title' => $item->ingredient?->name ?? 'Bahan',
                'detail' => 'Stok '.(float) $item->quantity.' '.($item->ingredient?->unit ?? ''),
                'url' => route('inventory.index'),
            ];
        }

        foreach (Budget::query()->where('user_id', $userId)
            ->where(function (Builder $builder) use ($like): void {
                $builder->where('month', 'like', $like)->orWhere('year', 'like', $like);
            })
            ->latest('year')->latest('month')->limit(3)->get(['id', 'month', 'year']) as $budget) {
            $groups['Anggaran'][] = [
                'type' => 'Anggaran',
                'title' => Carbon::create()->month($budget->month)->translatedFormat('F').' '.$budget->year,
                'detail' => 'Buka anggaran bulanan',
                'url' => route('budgets.index'),
            ];
        }

        foreach (Bill::query()->where('user_id', $userId)
            ->where(function (Builder $builder) use ($like): void {
                $builder->where('title', 'like', $like)->orWhere('category', 'like', $like);
            })
            ->orderBy('due_date')->limit(3)->get(['id', 'title', 'amount', 'status', 'due_date']) as $bill) {
            $groups['Tagihan'][] = [
                'type' => 'Tagihan',
                'title' => $bill->title,
                'detail' => 'Rp '.number_format($bill->amount, 0, ',', '.').' · '.mb_strtolower($bill->due_label),
                'url' => route('bills.index'),
            ];
        }

        foreach (Expense::query()->where('user_id', $userId)
            ->where(function (Builder $builder) use ($like): void {
                $builder->where('category', 'like', $like)->orWhere('description', 'like', $like);
            })
            ->latest('expense_date')->limit(3)->get(['id', 'category', 'description', 'expense_date']) as $expense) {
            $groups['Pengeluaran'][] = [
                'type' => 'Pengeluaran',
                'title' => $expense->description ?: $expense->category,
                'detail' => $expense->expense_date?->translatedFormat('d M Y') ?? 'Buka riwayat pengeluaran',
                'url' => route('expenses.index'),
            ];
        }

        return $this->interleave($groups);
    }

    /**
     * Mengambil hasil bergiliran dari tiap jenis agar satu jenis tidak menutupi yang lain.
     *
     * @param  array<string, array<int, array{type: string, title: string, detail: string, url: string}>>  $groups
     * @return Collection<int, array{type: string, title: string, detail: string, url: string}>
     */
    private function interleave(array $groups): Collection
    {
        $results = collect();
        $round = 0;

        while ($results->count() < 14) {
            $added = false;

            foreach ($groups as $items) {
                if (isset($items[$round]) && $results->count() < 14) {
                    $results->push($items[$round]);
                    $added = true;
                }
            }

            if (! $added) {
                break;
            }

            $round++;
        }

        return $results->values();
    }

    /**
     * @return Collection<int, array{type: string, title: string, detail: string, timestamp: int, url: string}>
     */
    private function notifications(int $userId): Collection
    {
        $from = now()->subDays(3);
        $until = now()->addDays(7);
        $notifications = collect();

        foreach (Reminder::query()
            ->where('user_id', $userId)
            ->where('is_completed', false)
            ->whereBetween('reminder_time', [$from, $until])
            ->orderBy('reminder_time')
            ->limit(5)
            ->get(['id', 'title', 'reminder_time']) as $reminder) {
            $notifications->push([
                'type' => $reminder->reminder_time->isPast() ? 'Pengingat terlewat' : 'Pengingat',
                'title' => $reminder->title,
                'detail' => $reminder->reminder_time->translatedFormat('D, d M · H:i'),
                'timestamp' => $reminder->reminder_time->timestamp,
                'url' => route('reminders.index'),
            ]);
        }

        foreach (Bill::query()
            ->where('user_id', $userId)
            ->unpaid()
            ->where('due_date', '<=', $until->toDateString())
            ->orderBy('due_date')
            ->limit(5)
            ->get() as $bill) {
            $notifications->push([
                'type' => $bill->isOverdue() ? 'Tagihan terlambat' : 'Tagihan jatuh tempo',
                'title' => $bill->title,
                'detail' => 'Rp '.number_format($bill->amount, 0, ',', '.').' · '.$bill->due_date->translatedFormat('D, d M'),
                'timestamp' => $bill->due_date->copy()->startOfDay()->timestamp,
                'url' => route('bills.index'),
            ]);
        }

        foreach (Task::query()
            ->where('user_id', $userId)
            ->whereIn('status', ['pending', 'in_progress'])
            ->whereBetween('due_date', [$from, $until])
            ->orderBy('due_date')
            ->limit(5)
            ->get(['id', 'title', 'due_date']) as $task) {
            $notifications->push([
                'type' => $task->due_date->isPast() ? 'Tugas terlewat' : 'Tugas mendatang',
                'title' => $task->title,
                'detail' => $task->due_date->translatedFormat('D, d M · H:i'),
                'timestamp' => $task->due_date->timestamp,
                'url' => route('tasks.index'),
            ]);
        }

        foreach (Schedule::query()
            ->where('user_id', $userId)
            ->whereBetween('start_time', [now(), $until])
            ->orderBy('start_time')
            ->limit(5)
            ->get(['id', 'title', 'start_time']) as $schedule) {
            $notifications->push([
                'type' => 'Jadwal mendatang',
                'title' => $schedule->title,
                'detail' => $schedule->start_time->translatedFormat('D, d M · H:i'),
                'timestamp' => $schedule->start_time->timestamp,
                'url' => route('schedules.index'),
            ]);
        }

        return $notifications->sortBy('timestamp')->take(8)->values();
    }
}
