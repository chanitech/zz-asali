<?php

namespace App\Filament\Resources\ShippingZones\RelationManagers;

use App\Filament\KiswahiliSection;
use App\Support\Money;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MethodsRelationManager extends RelationManager
{
    protected static string $relationship = 'methods';

    protected static ?string $title = 'Delivery methods';

    public function form(Schema $schema): Schema
    {
        $currency = Money::currency();

        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('delivery_estimate')
                    ->label('Delivery estimate')
                    ->helperText('e.g. "Same or next day".')
                    ->maxLength(255),
                TextInput::make('rate')
                    ->label("Rate ({$currency})")
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->required(),
                TextInput::make('free_over')
                    ->label("Free from ({$currency})")
                    ->helperText('Leave blank if this method is never free.')
                    ->numeric()
                    ->minValue(0),
                TextInput::make('sort_order')
                    ->numeric()
                    ->default(0),
                Toggle::make('is_active')
                    ->label('Active')
                    ->default(true),
                KiswahiliSection::make([
                    TextInput::make('translations.sw.name')->label('Name')->maxLength(255),
                    TextInput::make('translations.sw.delivery_estimate')->label('Delivery estimate')->maxLength(255),
                ])->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('name'),
                TextColumn::make('delivery_estimate')->label('Estimate')->toggleable(),
                TextColumn::make('rate')->formatStateUsing(fn (int $state) => Money::format($state)),
                TextColumn::make('free_over')
                    ->label('Free from')
                    ->formatStateUsing(fn (?int $state) => $state === null ? '—' : Money::format($state)),
                IconColumn::make('is_active')->label('Active')->boolean(),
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
