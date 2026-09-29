<?php

namespace App\Livewire;

use App\Exceptions\CartException;
use App\Models\ShippingMethod;
use App\Services\Cart\CartService;
use App\Services\Cart\CartSummary;
use App\Services\Checkout\ShippingCalculator;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

class CartPage extends Component
{
    public string $code = '';

    public ?string $notice = null;

    /** @var array<int, string> */
    public array $changes = [];

    public function mount(CartService $cart): void
    {
        $this->changes = $cart->reconcile();
    }

    #[On('cart-updated')]
    public function refresh(): void
    {
        $this->notice = null;
    }

    public function setQuantity(int $itemId, int $quantity): void
    {
        $this->notice = $this->cart()->setQuantity($itemId, $quantity);
        $this->changes = [];

        $this->dispatch('cart-updated');
    }

    public function remove(int $itemId): void
    {
        $this->cart()->remove($itemId);
        $this->notice = null;
        $this->changes = [];

        $this->dispatch('cart-updated');
    }

    public function applyCoupon(): void
    {
        try {
            $this->cart()->applyCoupon($this->code);
        } catch (CartException $e) {
            $this->addError('code', $e->getMessage());

            return;
        }

        $this->reset('code');
        $this->resetErrorBag('code');
        $this->dispatch('cart-updated');
    }

    public function removeCoupon(): void
    {
        $this->cart()->removeCoupon();

        $this->dispatch('cart-updated');
    }

    #[Computed]
    public function summary(): CartSummary
    {
        return $this->cart()->summary();
    }

    /** The cheapest route to free delivery, for the progress hint. */
    #[Computed]
    public function freeDelivery(): ?ShippingMethod
    {
        return app(ShippingCalculator::class)->lowestFreeThreshold();
    }

    private function cart(): CartService
    {
        return app(CartService::class);
    }

    public function render(): View
    {
        return view('livewire.cart-page')->layout('components.shop-layout', ['title' => __('Your cart'), 'noindex' => true]);
    }
}
