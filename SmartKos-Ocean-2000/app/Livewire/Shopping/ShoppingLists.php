<?php

namespace App\Livewire\Shopping;

use App\Models\ShoppingList;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

class ShoppingLists extends Component
{
    public bool $showForm = false;

    public string $name = '';

    public ?int $activeListId = null;

    public function mount(): void
    {
        $this->activeListId = auth()->check()
            ? $this->ownedLists()->orderBy('id')->value('id')
            : null;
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
        $this->ownedLists()->findOrFail($listId)->delete();

        if ($this->activeListId === $listId) {
            $this->activeListId = $this->ownedLists()->orderBy('id')->value('id');
        }
    }

    public function render(): View
    {
        $lists = auth()->check()
                ? $this->ownedLists()->with('items')->latest('id')->get()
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
