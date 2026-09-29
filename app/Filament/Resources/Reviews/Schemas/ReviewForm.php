<?php

namespace App\Filament\Resources\Reviews\Schemas;

use App\Enums\ReviewStatus;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ReviewForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->components([
                        TextInput::make('product.name')
                            ->label('Product')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('user.name')
                            ->label('Customer')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('rating')
                            ->suffix('/ 5')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('is_verified_purchase')
                            ->label('Verified purchase')
                            ->formatStateUsing(fn (bool $state) => $state ? 'Yes' : 'No')
                            ->disabled()
                            ->dehydrated(false),
                        TextInput::make('title')
                            ->disabled()
                            ->dehydrated(false)
                            ->columnSpanFull(),
                        Textarea::make('body')
                            ->label('Review')
                            ->rows(4)
                            ->disabled()
                            ->dehydrated(false)
                            ->columnSpanFull(),
                        Select::make('status')
                            ->options(ReviewStatus::class)
                            ->native(false)
                            ->required()
                            ->helperText('Only approved reviews are shown on the site.'),
                    ]),
            ]);
    }
}
