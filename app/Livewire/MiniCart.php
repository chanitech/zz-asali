<?php

namespace App\Livewire;

use App\Services\Cart\CartService;
use App\Services\Cart\CartSummary;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The header cart button with its slide-over drawer. The lines load when the drawer is first
 * opened, so pages that never open it only pay for a single count query.
 */
class MiniCart extends Component
{
    public bool $loaded = false;

    public ?string $notice = null;

    public function load(): void
    {
        $this->loaded = true;
    }

    #[On('cart-updated')]
    public function refresh(): void
    {
        $this->notice = null;
    }

    public function setQuantity(int $itemId, int $quantity): void
    {
        $this->notice = $this->cart()->setQuantity($itemId, $quantity);

        $this->dispatch('cart-updated');
    }

    public function remove(int $itemId): void
    {
        $this->cart()->remove($itemId);
        $this->notice = null;

        $this->dispatch('cart-updated');
    }

    #[Computed]
    public function count(): int
    {
        return $this->cart()->count();
    }

    #[Computed]
    public function summary(): CartSummary
    {
        return $this->cart()->summary();
    }

    private function cart(): CartService
    {
        return app(CartService::class);
    }

    public function render(): View
    {
        return view('livewire.mini-cart');
    }
}
