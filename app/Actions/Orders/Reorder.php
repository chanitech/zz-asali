<?php

namespace App\Actions\Orders;

use App\Exceptions\CartException;
use App\Models\Order;
use App\Services\Cart\Availability;
use App\Services\Cart\CartService;

/**
 * Puts a past order's items back in the cart, skipping (and reporting) whatever can no longer be bought.
 */
class Reorder
{
    public function __construct(
        private readonly CartService $cart,
        private readonly Availability $availability,
    ) {}

    /**
     * @return array{added: int, skipped: array<int, string>}
     */
    public function handle(Order $order): array
    {
        $user = auth()->user();
        $added = 0;
        $skipped = [];

        $items = $order->items()
            ->with(['variant' => fn ($variants) => $variants->withTrashed()->with('product.category')])
            ->get();

        foreach ($items as $item) {
            $variant = $item->variant;
            $name = "{$item->product_name} ({$item->variant_label})";

            if ($variant === null || $this->availability->issueFor($variant, 1, $user) !== null) {
                $skipped[] = $name;

                continue;
            }

            try {
                $this->cart->add($variant, min($item->quantity, $this->availability->maxQuantity($variant)));
                $added++;
            } catch (CartException) {
                $skipped[] = $name;
            }
        }

        return ['added' => $added, 'skipped' => $skipped];
    }
}
