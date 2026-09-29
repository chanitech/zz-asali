<?php

namespace App\Filament\Resources\Products\RelationManagers;

use App\Filament\KiswahiliSection;
use App\Support\Money;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * A product's sizes/sizes (250g, 500g, 1kg…). Each variant is what actually carries a SKU,
 * price and stock; the product itself never sells directly.
 */
class VariantsRelationManager extends RelationManager
{
    protected static string $relationship = 'variants';

    protected static ?string $title = 'Sizes';

    public function form(Schema $schema): Schema
    {
        $currency = Money::currency();

        return $schema
            ->components([
                TextInput::make('label')
                    ->label('Size label')
                    ->helperText('Shown to shoppers, e.g. "500g" or "1kg".')
                    ->required()
                    ->maxLength(255),
                TextInput::make('sku')
                    ->label('SKU')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                TextInput::make('weight_grams')
                    ->label('Weight (grams)')
                    ->numeric()
                    ->minValue(0),
                TextInput::make('price')
                    ->label("Price ({$currency})")
                    ->helperText('Whole units, no decimals — e.g. 9500 for TSh 9,500.')
                    ->numeric()
                    ->minValue(0)
                    ->required(),
                TextInput::make('compare_at_price')
                    ->label("Was-price ({$currency})")
                    ->helperText('Optional. Shown struck through when higher than the price, to mark a sale.')
                    ->numeric()
                    ->minValue(0),
                TextInput::make('stock')
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->required(),
                TextInput::make('low_stock_threshold')
                    ->label('Low stock warning at')
                    ->numeric()
                    ->minValue(0)
                    ->default(5)
                    ->required(),
                TextInput::make('sort_order')
                    ->numeric()
                    ->default(0),
                Toggle::make('is_active')
                    ->label('Available for sale')
                    ->default(true),
                KiswahiliSection::make([
                    TextInput::make('translations.sw.label')->label('Size label')->maxLength(255)->helperText('Only needed when the label has words, e.g. "Seti ya 3".'),
                ])->columnSpanFull()->collapsed(),
                Section::make('Wholesale pricing')
                    ->description('From the given quantity, an approved wholesale account pays this price instead — only when it undercuts the price above.')
                    ->collapsible()
                    ->columnSpanFull()
                    ->components([
                        Repeater::make('wholesalePrices')
                            ->relationship('wholesalePrices')
                            ->label('Tiers')
                            ->addActionLabel('Add a tier')
                            ->reorderable(false)
                            ->columns(2)
                            ->components([
                                TextInput::make('min_quantity')
                                    ->label('From quantity')
                                    ->numeric()
                                    ->minValue(2)
                                    ->required(),
                                TextInput::make('price')
                                    ->label("Price each ({$currency})")
                                    ->numeric()
                                    ->minValue(0)
                                    ->required(),
                            ]),
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('label')
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('label')->label('Size'),
                TextColumn::make('sku')->label('SKU')->searchable()->color('gray'),
                TextColumn::make('price')
                    ->label('Price')
                    ->formatStateUsing(fn (int $state) => Money::format($state))
                    ->sortable(),
                TextColumn::make('stock')
                    ->sortable()
                    ->badge()
                    ->color(fn ($record) => match (true) {
                        $record->stock <= 0 => 'danger',
                        $record->stock <= $record->low_stock_threshold => 'warning',
                        default => 'success',
                    }),
                TextColumn::make('wholesale_prices_count')
                    ->label('Tiers')
                    ->counts('wholesalePrices')
                    ->toggleable(),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->reorderable('sort_order');
    }
}
