<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Filament\KiswahiliSection;
use App\Models\Page;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->components([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('slug')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->helperText('Used in the page\'s URL: /pages/your-slug. Changing it breaks any links already out there.'),
                        MarkdownEditor::make('body')
                            ->required(),
                        Toggle::make('is_published')
                            ->default(true),
                    ]),
                KiswahiliSection::make([
                    TextInput::make('translations.sw.title')->label('Title')->maxLength(255),
                    MarkdownEditor::make('translations.sw.body')->label('Body'),
                    TextInput::make('translations.sw.meta_title')->label('Meta title')->maxLength(255),
                    Textarea::make('translations.sw.meta_description')->label('Meta description')->rows(2)->maxLength(320),
                ]),
                Section::make('Search engines')
                    ->collapsible()
                    ->collapsed(fn (?Page $record) => $record === null)
                    ->components([
                        TextInput::make('meta_title')->maxLength(255),
                        Textarea::make('meta_description')->rows(2)->maxLength(320),
                    ]),
            ]);
    }
}
