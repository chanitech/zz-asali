<?php

namespace App\Filament\Resources\Products\Tables;

use App\Support\Money;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                SpatieMediaLibraryImageColumn::make('images')
                    ->collection('images')
                    ->conversion('thumb')
                    ->label(''),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->description(fn ($record) => $record->category->name),
                TextColumn::make('variants_min_price')
                    ->label('From')
                    ->state(fn ($record) => $record->variants->min('price'))
                    ->formatStateUsing(fn (?int $state) => $state === null ? '—' : Money::format($state)),
                TextColumn::make('stock_total')
                    ->label('Stock')
                    ->state(fn ($record) => $record->variants->sum('stock'))
                    ->badge()
                    ->color(fn ($state) => $state > 0 ? 'success' : 'danger'),
                TextColumn::make('units_sold')
                    ->label('Sold')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('rating_average')
                    ->label('Rating')
                    ->formatStateUsing(fn ($record) => $record->rating_count > 0 ? number_format($record->rating_average, 1).' ('.$record->rating_count.')' : '—')
                    ->toggleable(),
                IconColumn::make('is_active')->label('Active')->boolean()->sortable(),
                IconColumn::make('is_featured')->label('Featured')->boolean()->toggleable(),
                IconColumn::make('is_wholesale_only')->label('Wholesale only')->boolean()->toggleable(),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with(['category', 'variants']))
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('category_id')
                    ->label('Category')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),
                TernaryFilter::make('is_active')->label('Active'),
                TernaryFilter::make('is_featured')->label('Featured'),
                TernaryFilter::make('is_wholesale_only')->label('Wholesale only'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
