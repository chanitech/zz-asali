<?php

namespace App\Filament\Resources\Apiaries\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ApiariesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                SpatieMediaLibraryImageColumn::make('photos')
                    ->collection('photos')
                    ->conversion('card')
                    ->label(''),
                TextColumn::make('name')->searchable(),
                TextColumn::make('region')->searchable(),
                TextColumn::make('hives_count')->label('Hives')->toggleable(),
                TextColumn::make('beekeepers_count')->label('Beekeepers')->toggleable(),
                TextColumn::make('established_year')->label('Since')->toggleable(),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->defaultSort('sort_order')
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->reorderable('sort_order');
    }
}
