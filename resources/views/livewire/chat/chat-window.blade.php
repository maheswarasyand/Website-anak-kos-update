<section class="sk-chat-thread cp-chat-thread card flex min-h-[65vh] flex-col overflow-hidden">
    <header class="flex items-center justify-between gap-3 border-b border-slate-200 bg-slate-50/80 p-4">
        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-indigo-600">Percakapan tersimpan</p>
            <h2 class="mt-1 truncate font-semibold text-slate-900">{{ $session?->title ?? 'Pilih percakapan' }}</h2>
        </div>
        @if ($session)
            <span class="badge-neutral">Tersimpan</span>
        @endif
    </header>

    @if ($session)
        <div class="flex-1 space-y-3 overflow-y-auto p-4" aria-live="polite">
            @if($hasOlder)<button type="button" class="btn-secondary" wire:click="loadOlder" wire:loading.attr="disabled" wire:target="loadOlder">Muat pesan sebelumnya</button>@endif
            @forelse ($messages as $chatMessage)
                <article wire:key="chat-message-{{ $chatMessage->id }}"
                    class="max-w-[90%] rounded-2xl px-4 py-3 text-sm leading-6 sm:max-w-[80%] {{ $chatMessage->sender === 'user' ? 'ml-auto rounded-br-sm bg-indigo-600 text-white' : 'rounded-bl-sm bg-slate-100 text-slate-700' }}">
                    <p class="mb-1 text-[10px] font-semibold uppercase tracking-wide {{ $chatMessage->sender === 'user' ? 'text-indigo-100' : 'text-slate-400' }}">
                        {{ $chatMessage->sender === 'user' ? 'Kamu' : 'KostBot' }}
                    </p>
                    <p class="whitespace-pre-wrap break-words">{{ $chatMessage->message }}</p>
                </article>
            @empty
                <div class="grid min-h-64 place-items-center text-center">
                    <div>
                        <p class="font-medium text-slate-700">Mulai percakapan ini</p>
                        <p class="mt-1 text-sm text-slate-500">Pesan yang kamu kirim akan tersimpan di sini.</p>
                    </div>
                </div>
            @endforelse
        </div>

        <form wire:submit="sendMessage" class="border-t border-slate-200 bg-white p-4">
            <label for="chat-message" class="sr-only">Tulis pesan</label>
            <div class="flex items-end gap-3">
                <div class="flex-1">
                    <textarea id="chat-message" wire:model="message" rows="2" maxlength="4000"
                        class="input max-h-40 min-h-12 resize-y" placeholder="Tulis pesan..."
                        aria-describedby="chat-message-help"></textarea>
                    @error('message')
                        <p class="error">{{ $message }}</p>
                    @enderror
                    <p id="chat-message-help" class="mt-1 text-xs text-slate-400">Maksimal 4.000 karakter. Perintah pencatatan mengubah data akun; KostBot tidak mengirim pembayaran.</p>
                </div>
                <button type="submit" class="btn-primary" wire:loading.attr="disabled" wire:target="sendMessage"
                    aria-label="Kirim pesan">
                    <span wire:loading.remove wire:target="sendMessage">Kirim</span>
                    <span wire:loading wire:target="sendMessage">Memproses…</span>
                </button>
            </div>
        </form>
    @else
        <div class="grid flex-1 place-items-center p-8 text-center">
            <div>
                <p class="font-semibold text-slate-800">Belum ada percakapan yang dipilih</p>
                <p class="mt-1 text-sm text-slate-500">Buat percakapan baru dari panel di sebelah kiri.</p>
            </div>
        </div>
    @endif
</section>
