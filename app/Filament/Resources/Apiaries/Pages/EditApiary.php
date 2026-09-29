<?php

namespace App\Filament\Resources\Apiaries\Pages;

use App\Filament\Resources\Apiaries\ApiaryResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditApiary extends EditRecord
{
    protected static string $resource = ApiaryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
