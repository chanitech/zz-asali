<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Filament\KiswahiliSection;
use App\Models\Category;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CategoryForm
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
                            ->maxLength(255)
                            ->columnSpan(1),
                        TextInput::make('slug')
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->helperText('Leave blank to generate from the name.')
                            ->columnSpan(1),
                        Select::make('parent_id')
                            ->label('Parent category')
                            ->relationship(
                                'parent',
                                'name',
                                fn ($query, $record) => $record ? $query->whereKeyNot($record->id) : $query,
                            )
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->columnSpanFull(),
                        Textarea::make('description')
                            ->rows(3)
                            ->maxLength(2000)
                            ->columnSpanFull(),
                        TextInput::make('sort_order')
                            ->label('Sort order')
                            ->numeric()
                            ->default(0)
                            ->required(),
                        Toggle::make('is_active')
                            ->label('Shown on the site')
                            ->default(true)
                            ->inline(false),
                    ]),
                KiswahiliSection::make([
                    TextInput::make('translations.sw.name')->label('Name')->maxLength(255),
                    Textarea::make('translations.sw.description')->label('Description')->rows(3)->maxLength(2000),
                    TextInput::make('translations.sw.meta_title')->label('Meta title')->maxLength(255),
                    Textarea::make('translations.sw.meta_description')->label('Meta description')->rows(2)->maxLength(320),
                ]),
                Section::make('Photo')
                    ->components([
                        SpatieMediaLibraryFileUpload::make('image')
                            ->collection('image')
                            ->image()
                            ->imageEditor()
                            ->maxSize(5120)
                            ->helperText('Shown on the category card and shop menu.'),
                    ])
                    ->collapsible(),
                Section::make('Search engines')
                    ->collapsible()
                    ->collapsed(fn (?Category $record) => $record === null)
                    ->components([
                        TextInput::make('meta_title')
                            ->label('Meta title')
                            ->maxLength(255),
                        Textarea::make('meta_description')
                            ->label('Meta description')
                            ->rows(2)
                            ->maxLength(320),
                    ]),
            ]);
    }
}
