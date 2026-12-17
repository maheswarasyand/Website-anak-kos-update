<div x-data="{ open: $persist(false).as('kostbot-open') }"
    x-effect="if (open) { $nextTick(() => { $refs.scroller && ($refs.scroller.scrollTop = $refs.scroller.scrollHeight); }) }"
    @keydown.escape.window="open = false"
    @kostbot-open.window="open = true; $nextTick(() => $refs.input && $refs.input.focus())"
    class="sk-chat-widget fixed bottom-4 right-4 z-40 flex flex-col items-end gap-3 sm:bottom-6 sm:right-6">

    {{-- Panel percakapan --}}
    <section x-show="open" x-cloak x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="translate-y-3 scale-95 opacity-0"
        x-transition:enter-end="translate-y-0 scale-100 opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="translate-y-0 scale-100 opacity-100"
        x-transition:leave-end="translate-y-2 scale-95 opacity-0"
        role="dialog" aria-label="Chat KostBot"
        class="kostbot-panel flex w-[calc(100vw-2rem)] max-w-[24rem] origin-bottom-right flex-col overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-[0_24px_60px_rgba(30,27,75,0.22)]">

        <header class="flex items-center gap-3 bg-gradient-to-br from-indigo-600 to-violet-600 px-4 py-3.5 text-white">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-white/15 ring-1 ring-white/25">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"
                    aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09ZM18.259 8.715 18 9.75l-.259-1.035a3.375 3.375 0 0 0-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 0 0 2.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 0 0 2.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 0 0-2.456 2.456ZM16.894 20.567 16.5 21.75l-.394-1.183a2.25 2.25 0 0 0-1.423-1.423L13.5 18.75l1.183-.394a2.25 2.25 0 0 0 1.423-1.423l.394-1.183.394 1.183a2.25 2.25 0 0 0 1.423 1.423l1.183.394-1.183.394a2.25 2.25 0 0 0-1.423 1.423Z" />
                </svg>
            </span>
            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold leading-tight">KostBot</p>
                <p class="mt-0.5 flex items-center gap-1.5 text-xs text-indigo-100">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span>
                    Siap bantu urusan kosmu
                </p>
            </div>
            <button type="button" wire:click="newSession"
                class="grid h-8 w-8 place-items-center rounded-lg text-indigo-100 transition hover:bg-white/15 hover:text-white"
                title="Percakapan baru" aria-label="Mulai percakapan baru">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                    aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
            </button>
            <button type="button" @click="open = false"
                class="grid h-8 w-8 place-items-center rounded-lg text-indigo-100 transition hover:bg-white/15 hover:text-white"
                title="Tutup" aria-label="Tutup chat">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                    aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </header>

        <div x-ref="scroller"
            x-init="new MutationObserver(() => { $el.scrollTop = $el.scrollHeight; }).observe($el, { childList: true, subtree: true })"
            class="kostbot-scroll flex-1 space-y-3 overflow-y-auto bg-slate-50 px-4 py-4" aria-live="polite">
            @forelse ($messages as $chatMessage)
                <div wire:key="widget-message-{{ $chatMessage->id }}"
                    class="flex {{ $chatMessage->sender === 'user' ? 'justify-end' : 'justify-start' }}">
                    <p
                        class="max-w-[85%] whitespace-pre-wrap break-words rounded-2xl px-3.5 py-2.5 text-sm leading-6 {{ $chatMessage->sender === 'user' ? 'rounded-br-md bg-indigo-600 text-white' : 'rounded-bl-md border border-slate-200 bg-white text-slate-700 shadow-sm' }}">{{ $chatMessage->message }}</p>
                </div>
            @empty
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-sm font-semibold text-slate-800">Halo, aku KostBot 👋</p>
                    <p class="mt-1 text-sm leading-6 text-slate-500">Tanya soal anggaran, tugas, jadwal, stok bahan,
                        atau ide makan murah. Pilih salah satu di bawah atau ketik pertanyaanmu.</p>
                </div>
            @endforelse

            <div wire:loading.flex wire:target="send,askQuick" class="justify-start">
                <span
                    class="inline-flex items-center gap-1.5 rounded-2xl rounded-bl-md border border-slate-200 bg-white px-3.5 py-3 shadow-sm"
                    role="status" aria-label="KostBot sedang mengetik">
                    <span class="kostbot-dot h-1.5 w-1.5 rounded-full bg-indigo-400"></span>
                    <span class="kostbot-dot h-1.5 w-1.5 rounded-full bg-indigo-400" style="animation-delay: 150ms"></span>
                    <span class="kostbot-dot h-1.5 w-1.5 rounded-full bg-indigo-400" style="animation-delay: 300ms"></span>
                </span>
            </div>
        </div>

        @if ($messages->isEmpty())
            <div class="flex flex-wrap gap-2 border-t border-slate-100 bg-white px-4 pt-3">
                @foreach ($quickQuestions as $question)
                    <button type="button" wire:key="quick-{{ $loop->index }}"
                        wire:click="askQuick({{ $loop->index }})" wire:loading.attr="disabled"
                        wire:target="send,askQuick"
                        class="rounded-full border border-indigo-100 bg-indigo-50 px-3 py-1.5 text-xs font-medium text-indigo-700 transition hover:border-indigo-200 hover:bg-indigo-100 disabled:opacity-60">
                        {{ $question }}
                    </button>
                @endforeach
            </div>
        @endif

        <form wire:submit="send" class="border-t border-slate-100 bg-white p-3">
            <label for="kostbot-input" class="sr-only">Tulis pesan untuk KostBot</label>
            <div class="flex items-end gap-2">
                <textarea id="kostbot-input" x-ref="input" wire:model="message" rows="1" maxlength="1000"
                    @keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); $wire.send(); }"
                    class="input max-h-28 min-h-11 flex-1 resize-none py-2.5" placeholder="Tulis pertanyaanmu…"></textarea>
                <button type="submit" wire:loading.attr="disabled" wire:target="send,askQuick"
                    class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-indigo-600 text-white shadow-sm transition hover:bg-indigo-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 disabled:opacity-60"
                    aria-label="Kirim pesan">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" />
                    </svg>
                </button>
            </div>
            @error('message')
                <p class="error">{{ $message }}</p>
            @enderror
            <p class="mt-2 px-1 text-[11px] leading-4 text-slate-400">Jawaban bisa keliru. Cek lagi untuk data penting.
            </p>
        </form>
    </section>

    {{-- Tombol pembuka --}}
    <button type="button" @click="open = ! open; if (open) { $nextTick(() => $refs.input && $refs.input.focus()) }"
        :aria-expanded="open.toString()" aria-label="Buka chat KostBot"
        class="group relative grid h-14 w-14 place-items-center rounded-full bg-gradient-to-br from-indigo-600 to-violet-600 text-white shadow-[0_12px_28px_rgba(79,70,229,0.45)] transition hover:scale-105 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-indigo-600 active:scale-95">
        <svg x-show="! open" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"
            aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round"
                d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" />
        </svg>
        <svg x-show="open" x-cloak class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2"
            viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25 12 15.75 4.5 8.25" />
        </svg>
        <span x-show="! open" class="absolute right-0.5 top-0.5 h-3 w-3 rounded-full border-2 border-white bg-emerald-400"></span>
    </button>
</div>
