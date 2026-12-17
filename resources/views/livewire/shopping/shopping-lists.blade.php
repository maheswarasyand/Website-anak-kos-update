<div class="sk-shopping-layout cp-shopping">
    <section class="sk-shopping-index card card-pad">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Daftar milikmu</h2>
                <p class="mt-1 text-sm text-slate-500">Pilih daftar untuk melihat dan mengelola barang belanja.</p>
            </div>
            <button type="button" wire:click="$toggle('showForm')" class="btn-primary">
                {{ $showForm ? 'Tutup' : 'Buat daftar' }}
            </button>
        </div>

        @if ($showForm)
            <form wire:submit="createList" class="mb-5 flex flex-col gap-3 rounded-xl bg-slate-50 p-4 sm:flex-row">
                <div class="flex-1">
                    <label for="shopping-list-name" class="label">Nama daftar</label>
                    <input id="shopping-list-name" type="text" wire:model="name" class="input"
                        placeholder="Contoh: Belanja mingguan" maxlength="150">
                    @error('name')
                        <p class="error">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit" class="btn-primary self-end" wire:loading.attr="disabled"
                    wire:target="createList">Simpan daftar</button>
            </form>
        @endif

        @if ($lists->isNotEmpty())
            <div class="sk-shopping-list-grid cp-shopping-list grid gap-3">
                @foreach ($lists as $list)
                    @php
                        $remainingItems = $list->remaining_items_count;
                        $isActive = $activeListId === $list->id;
                    @endphp
                    <article wire:key="shopping-list-{{ $list->id }}"
                        class="rounded-2xl border p-4 transition {{ $isActive ? 'border-indigo-300 bg-indigo-50/60 ring-1 ring-indigo-100' : 'border-slate-200 bg-white hover:border-slate-300' }}">
                        <button type="button" wire:click="selectList({{ $list->id }})" class="w-full text-left">
                            <span class="flex items-center justify-between gap-2">
                                <span class="truncate font-semibold text-slate-900">{{ $list->name }}</span>
                                <span class="{{ $list->status === 'completed' ? 'badge-neutral' : 'badge-info' }}">
                                    {{ $list->status === 'completed' ? 'Selesai' : 'Aktif' }}
                                </span>
                            </span>
                            <span class="mt-2 block text-sm text-slate-500">
                                {{ $remainingItems }} barang belum dibeli · {{ $list->items_count }} total
                            </span>
                        </button>
                        <div class="mt-3 flex gap-2 border-t border-slate-200/70 pt-3">
                            <button type="button" wire:click="toggleCompleted({{ $list->id }})"
                                class="btn-secondary btn-sm">
                                {{ $list->status === 'completed' ? 'Aktifkan' : 'Tandai selesai' }}
                            </button>
                            <button type="button" wire:click="delete({{ $list->id }})"
                                wire:confirm="Hapus daftar dan riwayat barangnya? Stok yang sudah disimpan tidak ikut dihapus." class="btn-danger btn-sm">Hapus</button>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="rounded-xl border border-dashed border-slate-200 px-4 py-8 text-center">
                <p class="font-medium text-slate-700">Belum ada daftar belanja</p>
                <p class="mt-1 text-sm text-slate-500">Buat daftar untuk mulai mencatat barang yang kamu perlukan.</p>
            </div>
        @endif
    </section>

    @if ($activeListId)
        <div class="sk-shopping-detail"><livewire:shopping.shopping-items :list-id="$activeListId" :key="'shopping-items-'.$activeListId" /></div>
    @else
        <div class="sk-shopping-detail card card-pad"><x-empty-state title="Pilih daftar belanja" message="Pilih daftar milikmu atau buat daftar baru." /></div>
    @endif
</div>
