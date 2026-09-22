<?php

namespace App\Console\Commands;

use App\Actions\Orders\TransitionOrder;
use App\Enums\OrderStatus;
use App\Enums\StockReason;
use App\Models\Order;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('orders:expire-unpaid')]
#[Description('Cancel unpaid online orders whose payment window has passed and put their stock back')]
class ExpireUnpaidOrders extends Command
{
    public function handle(TransitionOrder $transition): int
    {
        $expired = 0;

        Order::query()
            ->where('status', OrderStatus::Pending)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->chunkById(100, function ($orders) use ($transition, &$expired) {
                foreach ($orders as $order) {
                    $expired += DB::transaction(function () use ($order, $transition) {
                        // Re-checked under a lock: a payment may have landed since the query ran.
                        $fresh = Order::query()->lockForUpdate()->find($order->id);

                        if ($fresh === null || $fresh->status !== OrderStatus::Pending || $fresh->isPaid() || $fresh->expires_at?->isFuture()) {
                            return 0;
                        }

                        $transition->handle($fresh, OrderStatus::Cancelled, null, 'The payment window expired, so we released your items.', StockReason::OrderExpired);

                        return 1;
                    });
                }
            });

        $this->info("Expired {$expired} unpaid ".($expired === 1 ? 'order' : 'orders').'.');

        return self::SUCCESS;
    }
}
