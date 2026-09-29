<?php

namespace App\Filament\Resources\Apiaries;

use App\Filament\NavigationGroup;
use App\Filament\Resources\Apiaries\Pages\CreateApiary;
use App\Filament\Resources\Apiaries\Pages\EditApiary;
use App\Filament\Resources\Apiaries\Pages\ListApiaries;
use App\Filament\Resources\Apiaries\Schemas\ApiaryForm;
use App\Filament\Resources\Apiaries\Tables\ApiariesTable;
use App\Models\Apiary;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ApiaryResource extends Resource
{
    protected static ?string $model = Apiary::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Content;

    protected static ?int $navigationSort = 6;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return ApiaryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ApiariesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListApiaries::route('/'),
            'create' => CreateApiary::route('/create'),
            'edit' => EditApiary::route('/{record}/edit'),
        ];
    }
}
