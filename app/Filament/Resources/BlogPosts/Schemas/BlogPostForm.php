<?php

namespace App\Filament\Resources\BlogPosts\Schemas;

use App\Models\BlogPost;
use App\Models\User;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BlogPostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->components([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        TextInput::make('slug')
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->helperText('Leave blank to generate from the title.'),
                        TextInput::make('category')
                            ->maxLength(255)
                            ->datalist(['Honey Knowledge', 'Recipes', 'Beekeeping', 'Behind the Hive']),
                        Select::make('author_id')
                            ->label('Author')
                            ->relationship('author', 'name', fn ($query) => $query->role([User::ROLE_ADMIN, User::ROLE_STAFF]))
                            ->searchable()
                            ->preload()
                            ->native(false),
                        Toggle::make('is_published')
                            ->live()
                            ->default(false),
                        DateTimePicker::make('published_at')
                            ->native(false)
                            ->default(now())
                            ->visible(fn ($get) => $get('is_published')),
                        Textarea::make('excerpt')
                            ->rows(2)
                            ->maxLength(500)
                            ->columnSpanFull(),
                        MarkdownEditor::make('body')
                            ->required()
                            ->columnSpanFull(),
                    ]),
                Section::make('Cover photo')
                    ->collapsible()
                    ->components([
                        SpatieMediaLibraryFileUpload::make('cover')
                            ->collection('cover')
                            ->image()
                            ->imageEditor(),
                    ]),
                Section::make('Search engines')
                    ->collapsible()
                    ->collapsed(fn (?BlogPost $record) => $record === null)
                    ->components([
                        TextInput::make('meta_title')->maxLength(255),
                        Textarea::make('meta_description')->rows(2)->maxLength(320),
                    ]),
            ]);
    }
}
