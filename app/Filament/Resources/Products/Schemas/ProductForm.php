<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Filament\KiswahiliSection;
use App\Models\Product;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->components([
                        Select::make('category_id')
                            ->label('Category')
                            ->relationship('category', 'name', fn ($query) => $query->orderBy('sort_order'))
                            ->required()
                            ->searchable()
                            ->preload()
                            ->native(false),
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('slug')
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->helperText('Leave blank to generate from the name.'),
                        TextInput::make('origin')
                            ->helperText('e.g. "Tabora" — shown as a product fact.'),
                        Textarea::make('short_description')
                            ->label('Short description')
                            ->helperText('Shown on product cards and search results.')
                            ->rows(2)
                            ->maxLength(500)
                            ->columnSpanFull(),
                        Grid::make(3)
                            ->columnSpanFull()
                            ->components([
                                Toggle::make('is_active')->label('Shown on the site')->default(true),
                                Toggle::make('is_featured')->label('Featured on the homepage'),
                                Toggle::make('is_wholesale_only')->label('Wholesale accounts only'),
                            ]),
                    ]),

                Section::make('Description')
                    ->components([
                        MarkdownEditor::make('description')
                            ->label('Full description')
                            ->helperText('Supports Markdown. Raw HTML is stripped when shown on the site.')
                            ->columnSpanFull(),
                        Textarea::make('tasting_notes')->label('Tasting notes')->rows(2),
                        Textarea::make('nutrition')->rows(3),
                        Textarea::make('usage_instructions')->label('Storage & use')->rows(3),
                        TagsInput::make('badges')
                            ->helperText('Short claims shown as checkmarks on the product page, e.g. "Raw & unfiltered". Press enter after each one. The suggested ones are also shown in Kiswahili.')
                            ->suggestions(self::badgeSuggestions())
                            ->columnSpanFull(),
                    ]),

                KiswahiliSection::make([
                    TextInput::make('translations.sw.name')->label('Name')->maxLength(255),
                    Textarea::make('translations.sw.short_description')->label('Short description')->rows(2)->maxLength(500),
                    MarkdownEditor::make('translations.sw.description')->label('Full description'),
                    Textarea::make('translations.sw.tasting_notes')->label('Tasting notes')->rows(2),
                    Textarea::make('translations.sw.nutrition')->label('Nutrition')->rows(3),
                    Textarea::make('translations.sw.usage_instructions')->label('Storage & use')->rows(3),
                    TextInput::make('translations.sw.meta_title')->label('Meta title')->maxLength(255),
                    Textarea::make('translations.sw.meta_description')->label('Meta description')->rows(2)->maxLength(320),
                ]),

                Section::make('Filters')
                    ->description('Controls which shop filters this product appears under (honey type, floral source…).')
                    ->components([
                        Select::make('attributeValues')
                            ->label('Attribute values')
                            ->relationship('attributeValues', 'value', fn ($query) => $query->with('attribute'))
                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->attribute->name}: {$record->value}")
                            ->multiple()
                            ->searchable()
                            ->preload(),
                    ]),

                Section::make('Photos')
                    ->collapsible()
                    ->components([
                        SpatieMediaLibraryFileUpload::make('images')
                            ->collection('images')
                            ->multiple()
                            ->reorderable()
                            ->image()
                            ->imageEditor()
                            ->maxFiles(8)
                            ->maxSize(5120)
                            ->helperText('The first photo is used as the main image. Leave empty to show a placeholder illustration.'),
                    ]),

                Section::make('Search engines')
                    ->collapsible()
                    ->collapsed(fn (?Product $record) => $record === null)
                    ->components([
                        TextInput::make('meta_title')->label('Meta title')->maxLength(255),
                        Textarea::make('meta_description')->label('Meta description')->rows(2)->maxLength(320),
                    ]),
            ]);
    }

    /**
     * @return array<int, string>
     */
    private static function badgeSuggestions(): array
    {
        return [
            'Raw & unfiltered', 'Traceable source', 'No additives', 'Lab tested',
            'Handmade', 'Small batch', 'Certificate of analysis', 'Food-grade packaging',
        ];
    }
}
