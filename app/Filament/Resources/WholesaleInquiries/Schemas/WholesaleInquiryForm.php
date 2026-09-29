<?php

namespace App\Filament\Resources\WholesaleInquiries\Schemas;

use App\Enums\InquiryStatus;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class WholesaleInquiryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Enquiry')
                    ->columns(2)
                    ->components([
                        TextInput::make('name')->disabled(),
                        TextInput::make('company')->disabled(),
                        TextInput::make('email')->disabled(),
                        TextInput::make('phone')->disabled(),
                        TextInput::make('business_type')->label('Business type')->disabled(),
                        TextInput::make('estimated_volume')->label('Estimated volume')->disabled(),
                        Textarea::make('products_interested')->label('Products of interest')->disabled()->columnSpanFull(),
                        Textarea::make('message')->disabled()->columnSpanFull(),
                    ]),
                Section::make('Follow-up')
                    ->columns(2)
                    ->components([
                        Select::make('status')
                            ->options(InquiryStatus::class)
                            ->native(false)
                            ->required(),
                        Textarea::make('admin_notes')
                            ->label('Internal notes')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
