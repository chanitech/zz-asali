<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\Money;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StoreOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 0;

    protected function getStats(): array
    {
        $since = now()->subDays(30);

        $revenue = Order::query()
            ->whereIn('status', OrderStatus::revenue())
            ->where('placed_at', '>=', $since)
            ->sum('total');

        $orders = Order::query()->where('placed_at', '>=', $since)->count();

        $pending = Order::query()->where('status', OrderStatus::Pending)->count();

        $lowStock = ProductVariant::query()
            ->active()
            ->whereColumn('stock', '<=', 'low_stock_threshold')
            ->count();

        $newCustomers = User::query()
            ->role(User::ROLE_CUSTOMER)
            ->where('created_at', '>=', $since)
            ->count();

        return [
            Stat::make('Revenue (30 days)', Money::format((int) $revenue))
                ->color('success'),
            Stat::make('Orders (30 days)', $orders),
            Stat::make('Pending orders', $pending)
                ->color($pending > 0 ? 'warning' : 'success'),
            Stat::make('Low stock', $lowStock)
                ->color($lowStock > 0 ? 'danger' : 'success'),
            Stat::make('New customers (30 days)', $newCustomers),
        ];
    }
}
