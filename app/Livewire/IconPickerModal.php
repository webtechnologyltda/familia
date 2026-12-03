<?php

namespace App\Livewire;

use App\Support\IconCatalog;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class IconPickerModal extends Component
{
    public const int PAGE_SIZE = 60;

    #[Locked]
    public string $statePath = '';

    public string $search = '';

    public int $limit = self::PAGE_SIZE;

    public function updatedSearch(): void
    {
        $this->limit = self::PAGE_SIZE;
    }

    public function loadMore(): void
    {
        $this->limit += self::PAGE_SIZE;
    }

    public function select(string $icon): void
    {
        abort_unless(isset(IconCatalog::all()[$icon]), 422);

        $this->dispatch('icon-picker-selected-'.self::eventToken($this->statePath), icon: $icon);
    }

    public static function eventToken(string $statePath): string
    {
        return md5($statePath);
    }

    public function render(): View
    {
        $filtered = IconCatalog::search($this->search);
        $total = count($filtered);
        $visible = array_slice($filtered, 0, $this->limit);

        return view('livewire.icon-picker-modal', [
            'icons' => $visible,
            'total' => $total,
            'hasMore' => $total > count($visible),
        ]);
    }
}
