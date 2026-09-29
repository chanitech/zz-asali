<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Support\Money;
use Filament\Widgets\ChartWidget;

class RevenueChart extends ChartWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Revenue, last 14 days';

    protected function getData(): array
    {
        $days = collect(range(13, 0))->map(fn (int $daysAgo) => now()->subDays($daysAgo)->startOfDay());

        $totals = Order::query()
            ->whereIn('status', OrderStatus::revenue())
            ->where('placed_at', '>=', $days->first())
            ->selectRaw('DATE(placed_at) as day, SUM(total) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        return [
            'datasets' => [
                [
                    'label' => 'Revenue ('.Money::currency().')',
                    'data' => $days->map(fn ($day) => (int) ($totals[$day->toDateString()] ?? 0) / (10 ** Money::decimals()))->all(),
                    'borderColor' => '#e8a317',
                    'backgroundColor' => 'rgba(232, 163, 23, 0.15)',
                    'fill' => true,
                ],
            ],
            'labels' => $days->map(fn ($day) => $day->format('j M'))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
