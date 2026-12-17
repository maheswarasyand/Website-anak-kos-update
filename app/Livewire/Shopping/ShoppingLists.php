<?php

namespace App\Livewire\Shopping;

use App\Models\ShoppingList;
use App\Services\ShoppingStock;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

class ShoppingLists extends Component
{
    public bool $showForm = false;

    public string $name = '';

    #[\Livewire\Attributes\Url(as: 'daftar', except: null)]
    public ?int $activeListId = null;

    public function mount(): void
    {
        if (! auth()->check()) { $this->activeListId = null; return; }
        if ($this->activeListId && $this->ownedLists()->whereKey($this->activeListId)->exists()) return;
        $this->activeListId = $this->ownedLists()->orderBy('id')->value('id');
    }

    public function selectList(int $listId): void
    {
        $this->ownedLists()->findOrFail($listId);
        $this->activeListId = $listId;
    }

    public function createList(): void
    {
        abort_unless(auth()->check(), 403);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:150'],
        ]);

        $list = ShoppingList::query()->create([
            'user_id' => auth()->id(),
            'name' => trim($validated['name']),
            'status' => 'active',
        ]);

        $this->activeListId = $list->id;
        $this->name = '';
        $this->showForm = false;
    }

    public function toggleCompleted(int $listId): void
    {
        $list = $this->ownedLists()->findOrFail($listId);
        $list->update(['status' => $list->status === 'active' ? 'completed' : 'active']);
    }

    public function delete(int $listId): void
    {
        app(ShoppingStock::class)->transaction((int) auth()->id(), $listId, fn (ShoppingList $list) => $list->delete());

        if ($this->activeListId === $listId) {
            $this->activeListId = $this->ownedLists()->orderBy('id')->value('id');
        }
    }

    #[\Livewire\Attributes\On('shopping-items-changed')]
    public function refreshCounts(): void {}

    public function render(): View
    {
        $lists = auth()->check()
                ? $this->ownedLists()->withCount(['items', 'items as remaining_items_count' => fn ($query) => $query->where('is_purchased', false)])->latest('id')->get()
                : collect();

        if (! $lists->contains('id', $this->activeListId)) {
            $this->activeListId = $lists->first()?->id;
        }

        return view('livewire.shopping.shopping-lists', [
            'lists' => $lists,
        ]);
    }

    private function ownedLists(): Builder
    {
        abort_unless(auth()->check(), 403);

        return ShoppingList::query()->where('user_id', auth()->id());
    }
}
