<?php

namespace App\Livewire;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\WholesalePrice;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The buy box on the product page: variant choice, quantity, price and stock.
 */
class ProductPurchase extends Component
{
    public const MAX_QUANTITY = 99;

    #[Locked]
    public int $productId;

    public ?int $variantId = null;

    public int $quantity = 1;

    public function mount(Product $product): void
    {
        $this->productId = $product->id;

        $variants = $this->variants;
        $this->variantId = ($variants->firstWhere(fn (ProductVariant $variant) => $variant->isInStock()) ?? $variants->first())?->id;
    }

    /**
     * @return Collection<int, ProductVariant>
     */
    #[Computed]
    public function variants(): Collection
    {
        return ProductVariant::query()
            ->where('product_id', $this->productId)
            ->where('is_active', true)
            ->with('wholesalePrices')
            ->orderBy('sort_order')
            ->orderBy('price')
            ->get();
    }

    #[Computed]
    public function variant(): ?ProductVariant
    {
        return $this->variants->firstWhere('id', $this->variantId) ?? $this->variants->first();
    }

    #[Computed]
    public function canBuy(): bool
    {
        $product = Product::query()->findOrFail($this->productId);

        return ! $product->is_wholesale_only || (bool) auth()->user()?->isWholesale();
    }

    /** Highest quantity the shopper may pick for the chosen variant. */
    #[Computed]
    public function maxQuantity(): int
    {
        return max(1, min(self::MAX_QUANTITY, $this->variant?->stock ?? 1));
    }

    /**
     * Wholesale tiers apply to approved wholesale accounts only. A tier that is not
     * cheaper than the shelf price is ignored.
     *
     * @return Collection<int, WholesalePrice>
     */
    #[Computed]
    public function tiers(): Collection
    {
        $shelfPrice = $this->variant?->price ?? 0;

        return ($this->variant?->wholesalePrices ?? new Collection)
            ->filter(fn (WholesalePrice $tier) => $tier->price < $shelfPrice)
            ->values();
    }

    #[Computed]
    public function isWholesaleBuyer(): bool
    {
        return (bool) auth()->user()?->isWholesale();
    }

    /** Price per unit at the current quantity, after any wholesale tier. */
    #[Computed]
    public function unitPrice(): int
    {
        $variant = $this->variant;

        if ($variant === null) {
            return 0;
        }

        if ($this->isWholesaleBuyer) {
            $tier = $this->tiers->where('min_quantity', '<=', $this->quantity)->sortByDesc('min_quantity')->first();

            if ($tier !== null) {
                return $tier->price;
            }
        }

        return $variant->price;
    }

    public function selectVariant(int $variantId): void
    {
        if ($this->variants->contains('id', $variantId)) {
            $this->variantId = $variantId;
            $this->quantity = min($this->quantity, $this->maxQuantity);
        }
    }

    public function increment(): void
    {
        $this->quantity = min($this->quantity + 1, $this->maxQuantity);
    }

    public function decrement(): void
    {
        $this->quantity = max($this->quantity - 1, 1);
    }

    public function updatedQuantity(): void
    {
        $this->quantity = max(1, min($this->quantity, $this->maxQuantity));
    }

    public function render(): View
    {
        return view('livewire.product-purchase');
    }
}
