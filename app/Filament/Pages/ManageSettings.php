<?php

namespace App\Filament\Pages;

use App\Filament\NavigationGroup;
use App\Models\Setting;
use App\Support\Locale;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class ManageSettings extends Page
{
    protected string $view = 'filament.pages.manage-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Settings;

    protected static ?string $title = 'Settings';

    protected static ?string $slug = 'settings';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * Underscored form field name => [dotted Setting key, group]. Underscores are used
     * because Livewire treats a dot in a property name as a nested array path, which
     * would not match how Setting::put() stores flat dotted keys.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private const FIELDS = [
        'shop_name' => ['shop.name', 'shop'],
        'shop_tagline' => ['shop.tagline', 'shop'],
        'shop_currency' => ['shop.currency', 'shop'],
        'shop_tax_rate' => ['shop.tax_rate', 'shop'],
        'shop_announcement' => ['shop.announcement', 'shop'],
        'seo_default_description' => ['seo.default_description', 'seo'],
        'contact_email' => ['contact.email', 'contact'],
        'contact_phone' => ['contact.phone', 'contact'],
        'contact_whatsapp' => ['contact.whatsapp', 'contact'],
        'contact_address' => ['contact.address', 'contact'],
        'contact_hours' => ['contact.hours', 'contact'],
        'social_facebook' => ['social.facebook', 'social'],
        'social_instagram' => ['social.instagram', 'social'],
        'social_tiktok' => ['social.tiktok', 'social'],
        'social_youtube' => ['social.youtube', 'social'],
        'payments_manual_instructions' => ['payments.manual_instructions', 'payments'],
        'shop_default_locale' => ['shop.default_locale', 'shop'],
        'shop_tagline_sw' => ['shop.tagline_sw', 'shop'],
        'shop_announcement_sw' => ['shop.announcement_sw', 'shop'],
        'seo_default_description_sw' => ['seo.default_description_sw', 'seo'],
        'contact_hours_sw' => ['contact.hours_sw', 'contact'],
        'payments_manual_instructions_sw' => ['payments.manual_instructions_sw', 'payments'],
    ];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('settings.manage');
    }

    public function mount(): void
    {
        $values = Setting::values();

        $data = [];

        foreach (self::FIELDS as $field => [$key]) {
            $data[$field] = $values[$key] ?? null;
        }

        $data['shop_default_locale'] ??= Locale::default();

        $this->form->fill($data);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([
                    Section::make('Shop identity')
                        ->components([
                            TextInput::make('shop_name')->label('Shop name')->required()->maxLength(255),
                            TextInput::make('shop_tagline')->label('Tagline')->maxLength(255),
                            Grid::make(2)
                                ->components([
                                    Select::make('shop_currency')
                                        ->label('Currency')
                                        ->options(collect(config('shop.currencies'))
                                            ->mapWithKeys(fn (array $currency, string $code) => [$code => "{$code} ({$currency['symbol']})"])
                                            ->all())
                                        ->required(),
                                    TextInput::make('shop_tax_rate')
                                        ->label('Tax rate')
                                        ->numeric()
                                        ->minValue(0)
                                        ->maxValue(100)
                                        ->suffix('%'),
                                ]),
                            Textarea::make('shop_announcement')
                                ->label('Announcement bar')
                                ->helperText('Shown in the banner across the top of the storefront.')
                                ->rows(2),
                            Textarea::make('seo_default_description')
                                ->label('Default SEO description')
                                ->rows(2),
                        ]),
                    Section::make('Contact')
                        ->components([
                            Grid::make(2)
                                ->components([
                                    TextInput::make('contact_email')->label('Email')->email(),
                                    TextInput::make('contact_phone')->label('Phone')->tel(),
                                    TextInput::make('contact_whatsapp')->label('WhatsApp number')->tel(),
                                    TextInput::make('contact_hours')->label('Opening hours'),
                                ]),
                            Textarea::make('contact_address')->label('Address')->rows(2),
                        ]),
                    Section::make('Social links')
                        ->components([
                            Grid::make(2)
                                ->components([
                                    TextInput::make('social_facebook')->label('Facebook')->url(),
                                    TextInput::make('social_instagram')->label('Instagram')->url(),
                                    TextInput::make('social_tiktok')->label('TikTok')->url(),
                                    TextInput::make('social_youtube')->label('YouTube')->url(),
                                ]),
                        ]),
                    Section::make('Payments')
                        ->components([
                            Textarea::make('payments_manual_instructions')
                                ->label('Manual mobile money instructions')
                                ->helperText('Shown to shoppers after checkout. Use {amount} and {reference} as placeholders.')
                                ->rows(3),
                        ]),
                    Section::make('Languages')
                        ->description('The storefront is in Kiswahili and English; shoppers switch with the SW / EN buttons. The admin stays in English.')
                        ->components([
                            Select::make('shop_default_locale')
                                ->label('Language for first-time visitors')
                                ->options(collect(config('app.locales'))->map(fn (array $locale) => $locale['name'])->all())
                                ->required(),
                            TextInput::make('shop_tagline_sw')->label('Tagline in Kiswahili')->maxLength(255),
                            Textarea::make('shop_announcement_sw')->label('Announcement bar in Kiswahili')->rows(2),
                            Textarea::make('seo_default_description_sw')->label('Default SEO description in Kiswahili')->rows(2),
                            TextInput::make('contact_hours_sw')->label('Opening hours in Kiswahili'),
                            Textarea::make('payments_manual_instructions_sw')
                                ->label('Manual mobile money instructions in Kiswahili')
                                ->helperText('Use {amount} and {reference} as placeholders, as in English.')
                                ->rows(3),
                        ]),
                    Section::make('Logo')
                        ->components([
                            SpatieMediaLibraryFileUpload::make('logo')
                                ->collection('logo')
                                ->conversion('header')
                                ->image()
                                ->imageEditor()
                                ->helperText('Shown in the header and footer. Falls back to the default mark when empty.'),
                        ]),
                ])
                    ->id('form')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')
                                ->label('Save changes')
                                ->submit('save')
                                ->keyBindings(['mod+s']),
                        ]),
                    ]),
            ])
            ->record(Setting::logoRow())
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        foreach (self::FIELDS as $field => [$key, $group]) {
            Setting::put($key, $data[$field] ?? null, $group);
        }

        Notification::make()
            ->success()
            ->title('Settings saved')
            ->send();
    }
}
