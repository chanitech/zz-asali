<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Enums\WholesaleStatus;
use App\Filament\Resources\Customers\CustomerResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCustomer extends EditRecord
{
    protected static string $resource = CustomerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $becameApproved = $data['wholesale_status'] === WholesaleStatus::Approved->value
            && $this->record->wholesale_status !== WholesaleStatus::Approved;

        if ($becameApproved) {
            $data['wholesale_approved_at'] = now();
        } elseif ($data['wholesale_status'] !== WholesaleStatus::Approved->value) {
            $data['wholesale_approved_at'] = null;
        }

        return $data;
    }
}
