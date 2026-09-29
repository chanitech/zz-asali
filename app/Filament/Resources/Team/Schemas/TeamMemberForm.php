<?php

namespace App\Filament\Resources\Team\Schemas;

use App\Models\User;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TeamMemberForm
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
                        TextInput::make('password')
                            ->password()
                            ->revealable()
                            ->required(fn (string $operation) => $operation === 'create')
                            ->minLength(8)
                            ->visibleOn('create'),
                        Radio::make('role')
                            ->label('Role')
                            ->options([
                                User::ROLE_STAFF => 'Staff — orders and products only',
                                User::ROLE_ADMIN => 'Admin — full access',
                            ])
                            ->default(User::ROLE_STAFF)
                            ->afterStateHydrated(fn ($component, ?User $record) => $record && $component->state($record->roles->first()?->name))
                            ->required(),
                        Toggle::make('is_active')
                            ->label('Account active')
                            ->default(true),
                    ]),
            ]);
    }
}
