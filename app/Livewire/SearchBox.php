<?php

namespace App\Livewire;

use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Header search with live suggestions. Pressing Enter submits a plain GET form to the shop.
 */
class SearchBox extends Component
{
    public const MIN_LENGTH = 2;

    public string $query = '';

    /**
     * @return Collection<int, Product>
     */
    #[Computed]
    public function suggestions(): Collection
    {
        $term = trim($this->query);

        if (mb_strlen($term) < self::MIN_LENGTH) {
            return new Collection;
        }

        return Product::query()
            ->active()
            ->visibleTo(auth()->user())
            ->forCards()
            ->search($term)
            ->orderByDesc('is_featured')
            ->orderByDesc('units_sold')
            ->limit(6)
            ->get();
    }

    public function render(): View
    {
        return view('livewire.search-box');
    }
}
