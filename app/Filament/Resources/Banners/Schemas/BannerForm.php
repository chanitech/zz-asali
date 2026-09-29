<?php

namespace App\Filament\Resources\Banners\Schemas;

use App\Enums\BannerPlacement;
use App\Filament\KiswahiliSection;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class BannerForm
{
    /** Site paths, anchors, full web addresses, phone and email links. */
    public const LINK_RULE = 'regex:/^(\/|#|https?:\/\/|tel:|mailto:)\S*$/';

    public static function configure(Schema $schema): Schema
    {
        $isHeroSlide = fn (Get $get): bool => BannerPlacement::tryFrom(
            $get('placement') instanceof BannerPlacement ? $get('placement')->value : (string) $get('placement')
        ) === BannerPlacement::HomeHero;

        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->components([
                        Select::make('placement')
                            ->options(BannerPlacement::class)
                            ->native(false)
                            ->live()
                            ->required(),
                        TextInput::make('eyebrow')
                            ->label('Small label above the headline')
                            ->maxLength(255)
                            ->visible($isHeroSlide),
                        TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->helperText('On home slides, wrap words in *asterisks* to highlight them in gold.')
                            ->columnSpanFull(),
                        TextInput::make('subtitle')
                            ->maxLength(255)
                            ->columnSpanFull(),
                        TextInput::make('cta_label')
                            ->label('Button text'),
                        TextInput::make('cta_url')
                            ->label('Button link')
                            ->rules([self::LINK_RULE])
                            ->helperText('e.g. /shop, #why or a full https:// address.'),
                        TextInput::make('secondary_cta_label')
                            ->label('Second button text')
                            ->visible($isHeroSlide),
                        TextInput::make('secondary_cta_url')
                            ->label('Second button link')
                            ->rules([self::LINK_RULE])
                            ->visible($isHeroSlide),
                        TextInput::make('sort_order')
                            ->numeric()
                            ->default(0)
                            ->helperText('Home slides play in this order, lowest first.'),
                        Toggle::make('is_active')
                            ->default(true),
                        DateTimePicker::make('starts_at')
                            ->native(false)
                            ->helperText('Leave blank to start immediately.'),
                        DateTimePicker::make('ends_at')
                            ->native(false)
                            ->helperText('Leave blank to run indefinitely.')
                            ->after('starts_at'),
                    ]),
                KiswahiliSection::make([
                    TextInput::make('translations.sw.eyebrow')->label('Small label above the headline')->maxLength(255)->visible($isHeroSlide),
                    TextInput::make('translations.sw.title')->label('Title')->maxLength(255)->helperText('Use *asterisks* to highlight words, as in English.'),
                    TextInput::make('translations.sw.subtitle')->label('Subtitle')->maxLength(255),
                    TextInput::make('translations.sw.cta_label')->label('Button text'),
                    TextInput::make('translations.sw.secondary_cta_label')->label('Second button text')->visible($isHeroSlide),
                ]),
                Section::make('Photo')
                    ->description('Optional. On home slides a wide photo replaces the illustrated background.')
                    ->collapsible()
                    ->components([
                        SpatieMediaLibraryFileUpload::make('image')
                            ->collection('image')
                            ->image()
                            ->imageEditor(),
                    ]),
            ]);
    }
}
