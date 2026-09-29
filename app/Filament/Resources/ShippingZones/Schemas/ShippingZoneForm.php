<?php

namespace App\Filament\Resources\ShippingZones\Schemas;

use App\Filament\KiswahiliSection;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ShippingZoneForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->components([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        TagsInput::make('regions')
                            ->suggestions(config('shop.regions'))
                            ->helperText('Regions this zone delivers to. Leave empty to make this the catch-all zone for every region not listed in another zone — keep at most one zone empty.')
                            ->splitKeys([',', 'Enter']),
                        TextInput::make('sort_order')
                            ->label('Sort order')
                            ->helperText('A region that matches an earlier zone is never offered by a later one.')
                            ->numeric()
                            ->default(0)
                            ->required(),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true),
                    ]),
                KiswahiliSection::make([
                    TextInput::make('translations.sw.name')->label('Name')->maxLength(255),
                ]),
            ]);
    }
}
