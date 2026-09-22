<?php

namespace App\Services\Orders;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

/**
 * Keeps each product's units_sold, which drives the "best sellers" ranking, in step with paid orders.
 */
class SalesLedger
{
    public function record(Order $order): void
    {
        foreach ($order->items()->get() as $item) {
            if ($item->product_id !== null) {
                Product::query()->whereKey($item->product_id)->increment('units_sold', $item->quantity);
            }
        }
    }

    public function reverse(Order $order): void
    {
        foreach ($order->items()->get() as $item) {
            if ($item->product_id !== null) {
                $quantity = (int) $item->quantity;

                // units_sold is unsigned, so the subtraction must not run when it would go below zero.
                Product::query()->whereKey($item->product_id)
                    ->update(['units_sold' => DB::raw("IF(units_sold > {$quantity}, units_sold - {$quantity}, 0)")]);
            }
        }
    }
}
