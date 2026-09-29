<?php

namespace App\Filament\Exports;

use App\Models\Order;
use App\Support\Money;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Str;

class OrderExporter extends Exporter
{
    protected static ?string $model = Order::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('number'),
            ExportColumn::make('customer_name')->label('Customer'),
            ExportColumn::make('customer_email')->label('Email'),
            ExportColumn::make('customer_phone')->label('Phone'),
            ExportColumn::make('status')->formatStateUsing(fn ($state) => $state?->getLabel()),
            ExportColumn::make('payment_status')->label('Payment status')->formatStateUsing(fn ($state) => $state?->getLabel()),
            ExportColumn::make('payment_method')->label('Payment method')->formatStateUsing(fn ($state) => $state?->getLabel()),
            ExportColumn::make('subtotal')->formatStateUsing(fn (int $state) => Money::format($state)),
            ExportColumn::make('discount_total')->label('Discount')->formatStateUsing(fn (int $state) => Money::format($state)),
            ExportColumn::make('shipping_total')->label('Shipping')->formatStateUsing(fn (int $state) => Money::format($state)),
            ExportColumn::make('tax_total')->label('Tax')->formatStateUsing(fn (int $state) => Money::format($state)),
            ExportColumn::make('total')->formatStateUsing(fn (int $state) => Money::format($state)),
            ExportColumn::make('is_wholesale')->label('Wholesale'),
            ExportColumn::make('placed_at'),
            ExportColumn::make('paid_at'),
            ExportColumn::make('shipped_at'),
            ExportColumn::make('delivered_at'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your order export has completed and '.Str::of('row')->counted($export->successful_rows).' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' '.Str::of('row')->counted($failedRowsCount).' failed to export.';
        }

        return $body;
    }
}
