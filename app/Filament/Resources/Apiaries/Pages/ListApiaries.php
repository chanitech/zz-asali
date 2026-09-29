<?php

namespace App\Filament\Resources\Apiaries\Pages;

use App\Filament\Resources\Apiaries\ApiaryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListApiaries extends ListRecords
{
    protected static string $resource = ApiaryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
