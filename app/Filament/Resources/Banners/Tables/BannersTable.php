<?php

namespace App\Filament\Resources\Banners\Tables;

use App\Enums\BannerPlacement;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class BannersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                SpatieMediaLibraryImageColumn::make('image')
                    ->collection('image')
                    ->conversion('wide')
                    ->label(''),
                TextColumn::make('placement')->badge(),
                TextColumn::make('title')->searchable(),
                TextColumn::make('starts_at')->label('Starts')->dateTime('j M Y')->placeholder('Now')->toggleable(),
                TextColumn::make('ends_at')->label('Ends')->dateTime('j M Y')->placeholder('Never')->toggleable(),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->defaultSort('sort_order')
            ->filters([
                SelectFilter::make('placement')->options(BannerPlacement::class),
            ])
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
