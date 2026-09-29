<?php

namespace App\Filament\Resources\Customers\Schemas;

use App\Enums\WholesaleStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CustomerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->components([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        TextInput::make('phone')
                            ->tel()
                            ->maxLength(32),
                        TextInput::make('company_name')
                            ->label('Company')
                            ->maxLength(255),
                        TextInput::make('password')
                            ->password()
                            ->revealable()
                            ->required(fn (string $operation) => $operation === 'create')
                            ->minLength(8)
                            ->visibleOn('create')
                            ->helperText('The customer can change this later from their account.'),
                        Toggle::make('is_active')
                            ->label('Account active')
                            ->default(true)
                            ->helperText('Switch off to block this customer from signing in.'),
                    ]),
                Section::make('Wholesale')
                    ->columns(2)
                    ->components([
                        Select::make('wholesale_status')
                            ->options(WholesaleStatus::class)
                            ->native(false)
                            ->default(WholesaleStatus::None)
                            ->required()
                            ->helperText('Approved accounts see wholesale-only products and tiered pricing.'),
                        DateTimePicker::make('wholesale_approved_at')
                            ->label('Approved on')
                            ->native(false)
                            ->disabled()
                            ->dehydrated()
                            ->helperText('Set automatically when the status becomes Approved.'),
                    ]),
            ]);
    }
}
