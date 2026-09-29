<?php

namespace App\Filament\Resources\Coupons\Schemas;

use App\Enums\CouponType;
use App\Support\Money;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CouponForm
{
    public static function configure(Schema $schema): Schema
    {
        $currency = Money::currency();

        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->components([
                        TextInput::make('code')
                            ->required()
                            ->maxLength(50)
                            ->unique(ignoreRecord: true)
                            ->helperText('Shoppers type this at checkout. Always stored in capitals.')
                            ->formatStateUsing(fn (?string $state) => $state ? strtoupper($state) : $state),
                        TextInput::make('description')
                            ->maxLength(255),
                        Select::make('type')
                            ->options(CouponType::class)
                            ->native(false)
                            ->required()
                            ->live()
                            ->default(CouponType::Percent),
                        TextInput::make('value')
                            ->label(fn ($get) => $get('type') === CouponType::Fixed->value ? "Amount off ({$currency})" : 'Percent off')
                            ->numeric()
                            ->minValue(1)
                            ->required(),
                        TextInput::make('min_subtotal')
                            ->label("Minimum spend ({$currency})")
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->required(),
                        TextInput::make('max_discount')
                            ->label("Maximum discount ({$currency})")
                            ->helperText('Optional cap — mainly useful for a percentage code.')
                            ->numeric()
                            ->minValue(0),
                        TextInput::make('usage_limit')
                            ->label('Total uses allowed')
                            ->helperText('Leave blank for unlimited.')
                            ->numeric()
                            ->minValue(1),
                        TextInput::make('per_user_limit')
                            ->label('Uses per customer')
                            ->helperText('Leave blank for unlimited.')
                            ->numeric()
                            ->minValue(1),
                        TextInput::make('used_count')
                            ->label('Times used so far')
                            ->numeric()
                            ->disabled()
                            ->dehydrated()
                            ->visibleOn('edit'),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true)
                            ->inline(false),
                        DateTimePicker::make('starts_at')
                            ->label('Starts')
                            ->helperText('Leave blank to start immediately.')
                            ->native(false),
                        DateTimePicker::make('expires_at')
                            ->label('Expires')
                            ->helperText('Leave blank to never expire.')
                            ->native(false)
                            ->after('starts_at'),
                    ]),
            ]);
    }
}
