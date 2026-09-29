<?php

namespace App\Filament\Resources\WholesaleInquiries\Tables;

use App\Enums\InquiryStatus;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class WholesaleInquiriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('company')->searchable()->toggleable(),
                TextColumn::make('email')->searchable()->copyable(),
                TextColumn::make('phone')->copyable(),
                TextColumn::make('status')->badge()->sortable(),
                TextColumn::make('created_at')->label('Received')->dateTime('j M Y')->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->options(InquiryStatus::class),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
