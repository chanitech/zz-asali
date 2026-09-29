<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Products\ProductResource;
use App\Models\ProductVariant;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class LowStockVariants extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Low stock')
            ->query(fn (): Builder => ProductVariant::query()
                ->with('product')
                ->active()
                ->whereColumn('stock', '<=', 'low_stock_threshold')
                ->orderBy('stock'))
            ->paginated(false)
            ->columns([
                TextColumn::make('product.name')->label('Product'),
                TextColumn::make('label')->label('Size'),
                TextColumn::make('sku'),
                TextColumn::make('stock')
                    ->badge()
                    ->color(fn (ProductVariant $record) => $record->stock === 0 ? 'danger' : 'warning'),
                TextColumn::make('low_stock_threshold')->label('Threshold'),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('View product')
                    ->url(fn (ProductVariant $record) => ProductResource::getUrl('edit', ['record' => $record->product_id])),
            ]);
    }
}
