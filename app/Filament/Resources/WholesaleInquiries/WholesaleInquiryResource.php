<?php

namespace App\Filament\Resources\WholesaleInquiries;

use App\Enums\InquiryStatus;
use App\Filament\NavigationGroup;
use App\Filament\Resources\WholesaleInquiries\Pages\EditWholesaleInquiry;
use App\Filament\Resources\WholesaleInquiries\Pages\ListWholesaleInquiries;
use App\Filament\Resources\WholesaleInquiries\Schemas\WholesaleInquiryForm;
use App\Filament\Resources\WholesaleInquiries\Tables\WholesaleInquiriesTable;
use App\Models\WholesaleInquiry;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Enquiries from the public wholesale form (added in a later phase). Approving a customer's
 * wholesale account is done from CustomerResource, not here — this is just the enquiry log.
 */
class WholesaleInquiryResource extends Resource
{
    protected static ?string $model = WholesaleInquiry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Customers;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    /** These only ever arrive through the public enquiry form. */
    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return WholesaleInquiryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return WholesaleInquiriesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWholesaleInquiries::route('/'),
            'edit' => EditWholesaleInquiry::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $new = static::getModel()::where('status', InquiryStatus::New)->count();

        return $new > 0 ? (string) $new : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'info';
    }
}
