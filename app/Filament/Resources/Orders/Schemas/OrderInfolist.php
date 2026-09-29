<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Support\Money;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(4)
                    ->components([
                        TextEntry::make('number')->label('Order'),
                        TextEntry::make('status')->badge(),
                        TextEntry::make('payment_status')->label('Payment')->badge(),
                        TextEntry::make('placed_at')->label('Placed')->dateTime('j M Y, H:i'),
                    ]),

                Grid::make(2)
                    ->components([
                        Section::make('Customer')
                            ->components([
                                TextEntry::make('customer_name')->label('Name'),
                                TextEntry::make('customer_email')->label('Email')->copyable(),
                                TextEntry::make('customer_phone')->label('Phone')->copyable(),
                                TextEntry::make('is_wholesale')
                                    ->label('Account type')
                                    ->formatStateUsing(fn (bool $state) => $state ? 'Wholesale' : 'Retail')
                                    ->badge()
                                    ->color(fn (bool $state) => $state ? 'success' : 'gray'),
                            ]),
                        Section::make('Delivery')
                            ->components([
                                TextEntry::make('shipping_method_name')->label('Method'),
                                TextEntry::make('shipping_address')
                                    ->label('Address')
                                    ->formatStateUsing(fn (array $state) => implode(', ', array_filter([
                                        $state['recipient_name'] ?? null,
                                        $state['line1'] ?? null,
                                        $state['line2'] ?? null,
                                        $state['city'] ?? null,
                                        $state['region'] ?? null,
                                    ]))),
                                TextEntry::make('shipping_address.phone')->label('Delivery contact'),
                            ]),
                    ]),

                Section::make('Items')
                    ->components([
                        RepeatableEntry::make('items')
                            ->hiddenLabel()
                            ->schema([
                                Grid::make(5)
                                    ->components([
                                        TextEntry::make('product_name')->label('Product')->columnSpan(2),
                                        TextEntry::make('variant_label')->label('Size'),
                                        TextEntry::make('quantity')->label('Qty'),
                                        TextEntry::make('line_total')
                                            ->label('Total')
                                            ->formatStateUsing(fn (int $state) => Money::format($state)),
                                    ]),
                            ]),
                    ]),

                Section::make('Totals')
                    ->columns(2)
                    ->components([
                        TextEntry::make('subtotal')->formatStateUsing(fn (int $state) => Money::format($state)),
                        TextEntry::make('discount_total')
                            ->label('Discount')
                            ->formatStateUsing(fn (int $state, $record) => $state > 0 ? Money::format($state).' ('.$record->coupon_code.')' : '—'),
                        TextEntry::make('shipping_total')->label('Delivery')->formatStateUsing(fn (int $state) => $state === 0 ? 'Free' : Money::format($state)),
                        TextEntry::make('tax_total')->label('Tax')->formatStateUsing(fn (int $state) => Money::format($state)),
                        TextEntry::make('total')->formatStateUsing(fn (int $state) => Money::format($state))->weight('bold')->size('lg'),
                    ]),

                Section::make('Payments')
                    ->components([
                        RepeatableEntry::make('payments')
                            ->hiddenLabel()
                            ->schema([
                                Grid::make(5)
                                    ->components([
                                        TextEntry::make('gateway'),
                                        TextEntry::make('method')->badge(),
                                        TextEntry::make('status')->badge(),
                                        TextEntry::make('amount')->formatStateUsing(fn (int $state) => Money::format($state)),
                                        TextEntry::make('paid_at')->label('Paid')->dateTime('j M Y, H:i')->placeholder('—'),
                                    ]),
                            ]),
                    ])
                    ->collapsible(),

                Section::make('History')
                    ->components([
                        RepeatableEntry::make('statusHistory')
                            ->hiddenLabel()
                            ->schema([
                                Grid::make(4)
                                    ->components([
                                        TextEntry::make('to_status')->label('Status')->badge(),
                                        TextEntry::make('note')->label('Note')->placeholder('—')->columnSpan(2),
                                        TextEntry::make('created_at')->label('When')->dateTime('j M Y, H:i'),
                                    ]),
                            ]),
                    ])
                    ->collapsible(),

                Section::make('Notes')
                    ->visible(fn ($record) => filled($record->notes))
                    ->components([
                        TextEntry::make('notes')->hiddenLabel(),
                    ]),
            ]);
    }
}
