<?php

namespace App\Livewire\Rooms;

use App\Models\Kos;
use App\Models\Room;
use App\Support\KosQueryParser;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class KosExplorer extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $area = '';

    #[Url(as: 'harga', except: 0)]
    public int $maxPrice = 0;

    #[Url(as: 'tipe', except: '')]
    public string $gender = '';

    #[Url(as: 'tersedia', except: false)]
    public bool $onlyAvailable = false;

    /** @var array<int, string> */
    #[Url(as: 'fasilitas', except: [])]
    public array $facilities = [];

    #[Url(as: 'urut', except: 'jarak')]
    public string $sort = 'jarak';

    #[Url(as: 'kos', except: null)]
    public ?int $selectedId = null;

    public string $smartQuery = '';

    public string $smartSummary = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedArea(): void
    {
        $this->resetPage();
    }

    public function updatedMaxPrice(): void
    {
        $this->resetPage();
    }

    public function updatedGender(): void
    {
        $this->resetPage();
    }

    public function updatedOnlyAvailable(): void
    {
        $this->resetPage();
    }

    public function updatedFacilities(): void
    {
        $this->resetPage();
    }

    public function updatedSort(): void
    {
        $this->resetPage();
    }

    public function applySmartQuery(): void
    {
        $text = mb_substr(trim($this->smartQuery), 0, 200);
        $this->resetPage();

        if ($text === '') {
            $this->smartSummary = '';

            return;
        }

        $areas = Kos::query()->where('is_active', true)->distinct()->pluck('area')->filter()->values()->all();
        $result = KosQueryParser::parse($text, $areas);

        $this->reset(['search', 'area', 'maxPrice', 'gender', 'onlyAvailable', 'facilities']);

        if (! $result['understood']) {
            // Tidak ada kata kunci yang dikenali: pakai sebagai pencarian teks biasa.
            $this->search = $text;
            $this->smartSummary = 'mencari kata "'.$text.'"';

            return;
        }

        $filters = $result['filters'];
        $this->gender = $filters['gender'];
        $this->maxPrice = $filters['maxPrice'];
        $this->facilities = $filters['facilities'];
        $this->onlyAvailable = $filters['onlyAvailable'];
        $this->area = $filters['area'];
        $this->sort = $filters['sort'] ?? 'jarak';
        $this->smartSummary = implode(', ', $result['summary']);
    }

    public function selectKos(int $id): void
    {
        $this->selectedId = $id;
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'area', 'maxPrice', 'gender', 'onlyAvailable', 'facilities', 'sort', 'smartQuery', 'smartSummary']);
        $this->resetPage();
    }

    public function render(): View
    {
        $campus = config('kos.campus');
        $hasRoomFilters = $this->onlyAvailable || $this->maxPrice > 0 || $this->facilities !== [];

        // 1. BUAT QUERY DASAR (Pindahkan filter teks ke DB)
        $baseQuery = Kos::query()
            ->where('is_active', true)
            ->whereHas('rooms')
            ->when($this->search !== '', function ($query) {
                $term = '%'.trim($this->search).'%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)
                    ->orWhere('area', 'like', $term)
                    ->orWhere('city', 'like', $term));
            })
            ->when($this->area !== '', fn ($q) => $q->where('area', $this->area))
            ->when($this->gender !== '', fn ($q) => $q->where('gender_type', $this->gender))
            ->when($hasRoomFilters, function ($query) {
                $query->whereHas('rooms', function ($roomQuery) {
                    if ($this->onlyAvailable) {
                        $roomQuery->where('status', 'tersedia');
                    }
                    if ($this->maxPrice > 0) {
                        $roomQuery->where('price', '<=', $this->maxPrice);
                    }
                    foreach ($this->facilities as $facility) {
                        $roomQuery->whereJsonContains('facilities', $facility);
                    }
                });
            });

        // 2. AMBIL TOTAL DATA & AREA (Gunakan clone agar query asli tidak rusak)
        $totalKos = (clone $baseQuery)->count();
        $areas = (clone $baseQuery)->distinct()->orderBy('area')->pluck('area')->filter()->values();

        // 3. AMBIL DATA (BATASI HANYA 100 ATAU 200 DATA AGAR TIDAK MEMBEBANI MEMORI)
        // Jika kamu punya ribuan data, jangan tarik semua. Batasi maksimal 100 data teratas.
        $allKos = $baseQuery
            ->withCount('rooms')
            ->withCount(['rooms as available_rooms_count' => fn ($query) => $query->where('status', 'tersedia')])
            ->withMin('rooms', 'price')
            ->limit(100) // <--- KUNCI UTAMA: JANGAN TARIK SEMUA DATA
            ->get();

        // 4. PROSES JARAK & SORTING DI PHP
        $results = $allKos
            ->map(function (Kos $kos) use ($campus): array {
                return [
                    'kos' => $kos,
                    'distance' => $kos->distanceTo((float) $campus['latitude'], (float) $campus['longitude']),
                    'min_price' => $kos->rooms_min_price,
                    'available' => $kos->available_rooms_count,
                    'total' => $kos->rooms_count,
                ];
            });

        $results = $this->sortResults($results);

        // 5. PAGINATION MANUAL (Tetap seperti kodemu)
        $resultCount = $results->count();
        $page = $this->getPage();
        $results = new LengthAwarePaginator(
            $results->forPage($page, 6)->values(),
            $resultCount,
            6,
            $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath()],
        );

        // 6. DATA KOS YANG DIPILIH
        $selected = collect($results->items())->first(fn (array $row): bool => $row['kos']->id === $this->selectedId)
            ?? $results->first();

        $this->selectedId = $selected['kos']->id ?? null;

        $viewerRooms = [];
        $stageKey = 'none';

        if ($selected) {
            $selectedRooms = $selected['kos']->rooms()->get();
            $matchingIds = $selectedRooms
                ->filter(fn (Room $room): bool => $this->roomMatches($room))
                ->pluck('id')
                ->all();
            $viewerRooms = $selectedRooms
                ->map(fn (Room $room): array => $room->toViewerArray(in_array($room->id, $matchingIds, true)))
                ->values()
                ->all();
            $stageKey = $selected['kos']->id.'-'.md5(json_encode($viewerRooms));
        }

        return view('livewire.rooms.kos-explorer', [
            'areas' => $areas,
            'results' => $results,
            'selected' => $selected,
            'viewerRooms' => $viewerRooms,
            'stageKey' => $stageKey,
            'campus' => $campus,
            'facilityLabels' => Room::FACILITY_LABELS,
            'priceOptions' => config('kos.price_options'),
            'totalKos' => $totalKos,
        ]);
    }

    private function matchesKosFilters(Kos $kos): bool
    {
        if ($this->area !== '' && $kos->area !== $this->area) {
            return false;
        }

        if ($this->gender !== '' && $kos->gender_type !== $this->gender) {
            return false;
        }

        $term = mb_strtolower(trim($this->search));

        if ($term === '') {
            return true;
        }

        $haystack = mb_strtolower(implode(' ', [$kos->name, $kos->area, $kos->city, $kos->address]));

        return str_contains($haystack, $term);
    }

    private function roomMatches(Room $room): bool
    {
        if ($this->onlyAvailable && $room->status !== 'tersedia') {
            return false;
        }

        if ($this->maxPrice > 0 && $room->price > $this->maxPrice) {
            return false;
        }

        $owned = $room->facilities ?? [];

        foreach ($this->facilities as $facility) {
            if (! in_array($facility, $owned, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $results
     * @return Collection<int, array<string, mixed>>
     */
    private function sortResults(Collection $results): Collection
    {
        return match ($this->sort) {
            'termurah' => $results->sortBy(fn (array $row): int => (int) ($row['min_price'] ?? PHP_INT_MAX))->values(),
            'termahal' => $results->sortByDesc(fn (array $row): int => (int) ($row['min_price'] ?? 0))->values(),
            default => $results->sortBy(fn (array $row): float => $row['distance'] ?? INF)->values(),
        };
    }
}
