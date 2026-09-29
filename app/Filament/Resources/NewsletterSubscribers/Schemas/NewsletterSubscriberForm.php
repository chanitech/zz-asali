<?php

namespace App\Filament\Resources\NewsletterSubscribers\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class NewsletterSubscriberForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->components([
                        TextInput::make('email')->disabled(),
                        TextInput::make('name')->disabled(),
                        DateTimePicker::make('unsubscribed_at')
                            ->native(false)
                            ->helperText('Set this to unsubscribe them; clear it to resubscribe.'),
                    ]),
            ]);
    }
}
