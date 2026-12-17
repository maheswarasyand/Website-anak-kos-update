<div>
    @if ($showModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" wire:key="modal-bill-form">
            <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm" wire:click="$set('showModal', false)"></div>

            <div class="relative flex min-h-full items-center justify-center p-4">
                <div class="card card-pad animate-slide-up relative w-full max-w-md">
                    <div class="mb-5 flex items-center justify-between">
                        <h3 class="text-base font-semibold text-slate-800">{{ $editingId ? 'Ubah Tagihan' : 'Tagihan Baru' }}</h3>
                        <button type="button" wire:click="$set('showModal', false)" aria-label="Tutup"
                            class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <form wire:submit="save" class="space-y-4">
                        <div>
                            <label for="bill-title" class="label">Nama tagihan</label>
                            <input id="bill-title" type="text" wire:model="title" class="input" placeholder="Sewa kos">
                            @error('title') <p class="error">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="bill-category" class="label">Kategori</label>
                                <select id="bill-category" wire:model="category" class="input">
                                    @foreach ($categories as $item)
                                        <option value="{{ $item }}">{{ $item }}</option>
                                    @endforeach
                                </select>
                                @error('category') <p class="error">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="bill-amount" class="label">Jumlah (Rp)</label>
                                <input id="bill-amount" type="text" inputmode="numeric" wire:model="amount" class="input" placeholder="1.200.000">
                                @error('amount') <p class="error">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div>
                            <label for="bill-due" class="label">Jatuh tempo</label>
                            <input id="bill-due" type="date" wire:model="due_date" class="input">
                            @error('due_date') <p class="error">{{ $message }}</p> @enderror
                        </div>

                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3">
                            <input type="checkbox" wire:model="is_recurring" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600">
                            <span class="text-sm">
                                <span class="block font-medium text-slate-800">Tagihan rutin tiap bulan</span>
                                <span class="block text-xs text-slate-500">Setelah dilunasi, tagihan bulan depan dibuat otomatis.</span>
                            </span>
                        </label>

                        <div>
                            <label for="bill-notes" class="label">Catatan (opsional)</label>
                            <textarea id="bill-notes" wire:model="notes" rows="2" class="input" placeholder="Transfer ke rekening pemilik kos"></textarea>
                            @error('notes') <p class="error">{{ $message }}</p> @enderror
                        </div>

                        <div class="flex justify-end gap-2 border-t border-slate-100 pt-3">
                            <button type="button" wire:click="$set('showModal', false)" class="btn-secondary">Batal</button>
                            <button type="submit" class="btn-primary" wire:loading.attr="disabled" wire:target="save">
                                <span wire:loading.remove wire:target="save">Simpan</span>
                                <span wire:loading wire:target="save">Menyimpan…</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
