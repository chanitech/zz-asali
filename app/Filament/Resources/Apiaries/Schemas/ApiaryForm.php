<?php

namespace App\Filament\Resources\Apiaries\Schemas;

use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ApiaryForm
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
                        TextInput::make('slug')
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->helperText('Leave blank to generate from the name.'),
                        TextInput::make('region')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('established_year')
                            ->numeric()
                            ->minValue(1900)
                            ->maxValue((int) date('Y')),
                        TextInput::make('hives_count')
                            ->label('Number of hives')
                            ->numeric()
                            ->minValue(0),
                        TextInput::make('beekeepers_count')
                            ->label('Number of beekeepers')
                            ->numeric()
                            ->minValue(0),
                        TextInput::make('latitude')
                            ->numeric(),
                        TextInput::make('longitude')
                            ->numeric(),
                        Textarea::make('description')
                            ->rows(3)
                            ->columnSpanFull(),
                        TextInput::make('sort_order')
                            ->numeric()
                            ->default(0),
                        Toggle::make('is_active')
                            ->default(true),
                    ]),
                Section::make('Photos')
                    ->collapsible()
                    ->components([
                        SpatieMediaLibraryFileUpload::make('photos')
                            ->collection('photos')
                            ->multiple()
                            ->reorderable()
                            ->image()
                            ->imageEditor(),
                    ]),
            ]);
    }
}
