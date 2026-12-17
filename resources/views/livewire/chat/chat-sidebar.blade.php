<div class="sk-chat-history cp-chat-history card card-pad flex flex-col h-full">
    <div class="flex items-center justify-between mb-3">
        <h3 class="text-sm font-semibold text-slate-900">Percakapan</h3>
        <button type="button" wire:click="newSession" class="rounded-lg p-2 text-indigo-600 hover:bg-indigo-50"
        title="Percakapan baru" aria-label="Buat percakapan baru">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
        </button>
    </div>

    <div class="flex-1 overflow-y-auto space-y-1 -mx-1">
        @forelse($sessions as $s)
            <button type="button" wire:key="sess-{{ $s->id }}" wire:click="selectSession({{ $s->id }})"
                aria-current="{{ $s->id === $activeSessionId ? 'true' : 'false' }}"
                class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-left text-sm transition
                        {{ $s->id === $activeSessionId ? 'bg-indigo-50 font-semibold text-indigo-700' : 'text-slate-600 hover:bg-slate-50' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                </svg>
                <span class="truncate flex-1">{{ $s->title }}</span>
            </button>
        @empty
            <p class="text-xs text-slate-400 text-center py-6">Belum ada percakapan.</p>
        @endforelse
    </div>
</div>
