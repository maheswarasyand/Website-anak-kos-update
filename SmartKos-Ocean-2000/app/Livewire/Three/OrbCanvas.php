<?php

namespace App\Livewire\Three;

use Illuminate\Contracts\View\View;
use Livewire\Component;

class OrbCanvas extends Component
{
    public string $type = 'orb';

    public string $height = 'h-80';

    public array $chartData = [];

    public string $canvasId = '';

    public function mount(
        string $type = 'orb',
        string $height = 'h-80',
        array $chartData = [],
        ?string $id = null,
    ): void {
        abort_unless(in_array($type, ['orb', 'hero', 'budget-chart'], true), 422);
        abort_unless(preg_match('/^h-(?:\\d+|\\[.+\\])$/', $height) === 1, 422);

        $this->type = $type;
        $this->height = $height;
        $this->chartData = $chartData;
        $this->canvasId = $id ?: 'canvas-'.$this->getId();
    }

    public function render(): View
    {
        return view('livewire.three.orb-canvas');
    }
}
