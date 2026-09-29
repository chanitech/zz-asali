<?php

namespace App\Filament\Resources\NewsletterSubscribers\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class NewsletterSubscribersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('email')->searchable()->copyable(),
                TextColumn::make('name')->searchable()->toggleable(),
                IconColumn::make('subscribed')
                    ->label('Subscribed')
                    ->boolean()
                    ->state(fn ($record) => $record->unsubscribed_at === null),
                TextColumn::make('created_at')->label('Joined')->dateTime('j M Y')->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                TernaryFilter::make('unsubscribed_at')
                    ->label('Status')
                    ->placeholder('All')
                    ->trueLabel('Unsubscribed')
                    ->falseLabel('Subscribed')
                    ->queries(
                        true: fn ($query) => $query->whereNotNull('unsubscribed_at'),
                        false: fn ($query) => $query->whereNull('unsubscribed_at'),
                    ),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
