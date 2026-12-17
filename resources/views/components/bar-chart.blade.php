@props(['data' => [], 'height' => 'h-64', 'showValues' => true, 'labelEvery' => 1])

@php
    $items = collect($data)
        ->map(fn ($item) => [
            'label' => (string) ($item['label'] ?? ''),
            'value' => (float) ($item['value'] ?? 0),
        ])
        ->values();

    $peak = (float) $items->max('value');
    $max = max(1.0, $peak);

    $compact = function (float $value): string {
        if ($value >= 1000000) {
            return rtrim(rtrim(number_format($value / 1000000, 1, ',', '.'), '0'), ',') . ' jt';
        }

        if ($value >= 1000) {
            return number_format($value / 1000, 0, ',', '.') . ' rb';
        }

        return number_format($value, 0, ',', '.');
    };

    $summary = $items
        ->map(fn ($item) => $item['label'] . ': Rp ' . number_format($item['value'], 0, ',', '.'))
        ->implode(', ');
@endphp

@if ($peak <= 0)
    <x-empty-state title="Belum ada data grafik" message="Catat pengeluaran untuk melihat grafiknya di sini." />
@else
    <figure {{ $attributes->class(['w-full']) }}>
        <div class="flex {{ $height }} items-stretch gap-2 sm:gap-4" role="img" aria-label="Grafik batang. {{ $summary }}">
            @foreach ($items as $index => $item)
                @php
                    $percent = $item['value'] > 0 ? max(4, (int) round(($item['value'] / $max) * 100)) : 0;
                    $isPeak = $item['value'] === $peak;
                @endphp
                <div class="flex min-w-0 flex-1 flex-col items-center gap-2" title="{{ $item['label'] }}: Rp {{ number_format($item['value'], 0, ',', '.') }}">
                    @if ($showValues)
                        <span class="text-[11px] font-semibold {{ $isPeak ? 'text-indigo-700' : 'text-slate-500' }}">
                            {{ $item['value'] > 0 ? $compact($item['value']) : '-' }}
                        </span>
                    @endif
                    <div class="relative w-full flex-1 rounded-t-xl bg-slate-100/70">
                        @if ($percent > 0)
                            <div class="absolute inset-x-0 bottom-0 rounded-t-xl bg-gradient-to-t {{ $isPeak ? 'from-indigo-600 to-violet-500' : 'from-indigo-300 to-indigo-200' }}"
                                style="height: {{ $percent }}%"></div>
                        @endif
                    </div>
                    <span class="w-full truncate text-center text-xs text-slate-500 {{ ($index % max(1, (int) $labelEvery) === 0 || $loop->last) ? '' : 'invisible' }}">{{ $item['label'] }}</span>
                </div>
            @endforeach
        </div>
    </figure>
@endif
