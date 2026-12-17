<section class="card card-pad">
    @if ($list)
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-sm font-medium text-indigo-600">Belanja</p>
                <h2 class="mt-1 text-lg font-semibold text-slate-900">{{ $list->name }}</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Perkiraan total:
                    <span class="font-semibold text-slate-800">
                        Rp {{ number_format((float) $items->sum('estimated_price'), 0, ',', '.') }}
                    </span>
                </p>
            </div>
            <button type="button" wire:click="openCreate" class="btn-primary">Tambah barang</button>
        </div>

        @if($stockNotice)<p class="wave-stock-notice" role="status">{{ $stockNotice }} <a href="{{ route('inventory.index') }}" wire:navigate>Lihat stok <x-ui-icon name="arrow-right" size="16"/></a></p>@endif
        @error('stock')<p class="error" role="alert">{{ $message }}</p>@enderror
        @if ($items->isNotEmpty())
            <div class="space-y-2">
                @foreach ($items as $item)
                    <article wire:key="shopping-item-{{ $item->id }}"
                        class="wave-shopping-row">
                        <button type="button" wire:click="togglePurchased({{ $item->id }})"
                            wire:loading.attr="disabled" wire:target="togglePurchased,addToStock" @disabled($item->stock_added_at !== null) aria-pressed="{{ $item->is_purchased ? 'true' : 'false' }}"
                            aria-label="{{ $item->is_purchased ? 'Tandai belum dibeli' : 'Tandai sudah dibeli' }}"
                            class="grid h-6 w-6 shrink-0 place-items-center rounded-full border {{ $item->is_purchased ? 'border-emerald-500 bg-emerald-500 text-white' : 'border-slate-300 text-transparent hover:border-indigo-400' }}">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6" />
                            </svg>
                        </button>
                        <button type="button" wire:click="openEdit({{ $item->id }})" @disabled($item->stock_added_at !== null) class="min-w-0 flex-1 text-left">
                            <span class="block font-medium {{ $item->is_purchased ? 'text-slate-400 line-through' : 'text-slate-800' }}">
                                {{ $item->item_name }}
                            </span>
                            <span class="mt-0.5 block text-sm text-slate-500">
                                @if ($item->quantity)
                                    {{ rtrim(rtrim(number_format((float) $item->quantity, 2, ',', '.'), '0'), ',') }}
                                    {{ $item->unit }}
                                @endif
                                @if ($item->estimated_price)
                                    · Rp {{ number_format((float) $item->estimated_price, 0, ',', '.') }}
                                @endif
                            </span>
                        </button>
                        <div class="wave-shopping-actions">
                            @if($item->stock_added_at)
                                <span class="wave-stock-done"><x-ui-icon name="check" size="17"/> Masuk stok</span>
                            @else
                                @if($item->is_purchased && $item->ingredient && (float) $item->quantity > 0 && strcasecmp(trim((string) $item->unit), trim($item->ingredient->unit)) === 0)
                                    <button type="button" wire:click="addToStock({{ $item->id }})" wire:loading.attr="disabled" wire:target="addToStock" wire:confirm="Simpan jumlah barang ini ke stok? Pastikan belum dicatat manual." class="btn-primary btn-sm"><x-ui-icon name="plus" size="17"/> Simpan ke stok</button>
                                @elseif($item->is_purchased)
                                    <small class="wave-stock-help">Pilih bahan dan satuan yang sesuai untuk menyimpan ke stok.</small>
                                @endif
                            <button type="button" wire:click="openEdit({{ $item->id }})"
                                class="btn-secondary btn-sm">Ubah</button>
                            <button type="button" wire:click="delete({{ $item->id }})"
                                wire:confirm="Hapus barang ini?" class="btn-danger btn-sm">Hapus</button>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="rounded-xl border border-dashed border-slate-200 px-4 py-8 text-center">
                <p class="font-medium text-slate-700">Daftar ini belum memiliki barang</p>
                <p class="mt-1 text-sm text-slate-500">Tambahkan barang yang perlu kamu beli.</p>
            </div>
        @endif
    @endif

    @if ($showItemModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" wire:key="modal-item-form">
            <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm" wire:click="$set('showItemModal', false)"></div>
            <div class="relative flex min-h-full items-center justify-center p-4">
                <div class="relative w-full max-w-lg card card-pad animate-slide-up">
                    <div class="mb-5 flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-slate-900">
                                {{ $editingItemId ? 'Ubah barang' : 'Tambah barang' }}
                            </h3>
                            <p class="mt-1 text-sm text-slate-500">Isi barang dan perkiraan belanjanya.</p>
                        </div>
                        <button type="button" wire:click="$set('showItemModal', false)"
                            class="rounded-lg p-2 text-slate-400 hover:bg-slate-100" aria-label="Tutup">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <form wire:submit="saveItem" class="space-y-4">
                        <div>
                            <label class="label" for="shopping-ingredient">Pilih bahan (opsional)</label>
                            <select id="shopping-ingredient" wire:model.live="ingredient_id" class="input">
                                <option value="">Barang lainnya</option>
                                @foreach ($ingredients as $ingredient)
                                    <option value="{{ $ingredient->id }}">{{ $ingredient->name }} ({{ $ingredient->unit }})</option>
                                @endforeach
                            </select>
                            @error('ingredient_id')
                                <p class="error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="label" for="shopping-item-name">Nama barang</label>
                            <input id="shopping-item-name" type="text" wire:model="item_name" class="input"
                                placeholder="Contoh: Beras" maxlength="150">
                            @error('item_name')
                                <p class="error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid gap-3 sm:grid-cols-3">
                            <div>
                                <label class="label" for="shopping-quantity">Jumlah</label>
                                <input id="shopping-quantity" type="number" step="0.01" min="0"
                                    wire:model="quantity" class="input" placeholder="0">
                                @error('quantity')
                                    <p class="error">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="label" for="shopping-unit">Satuan</label>
                                <input id="shopping-unit" type="text" wire:model="unit" class="input"
                                    placeholder="kg" maxlength="30">
                                @error('unit')
                                    <p class="error">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="label" for="shopping-price">Estimasi harga</label>
                                <input id="shopping-price" type="text" inputmode="numeric"
                                    wire:model="estimated_price" class="input" placeholder="25.000">
                                @error('estimated_price')
                                    <p class="error">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                            <button type="button" wire:click="$set('showItemModal', false)" class="btn-secondary">Batal</button>
                            <button type="submit" class="btn-primary" wire:loading.attr="disabled"
                                wire:target="saveItem">
                                <span wire:loading.remove wire:target="saveItem">Simpan barang</span>
                                <span wire:loading wire:target="saveItem">Menyimpan...</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</section>
