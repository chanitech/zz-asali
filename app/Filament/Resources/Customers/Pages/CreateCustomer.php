<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Enums\WholesaleStatus;
use App\Filament\Resources\Customers\CustomerResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;

class CreateCustomer extends CreateRecord
{
    protected static string $resource = CustomerResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // The model's `password` cast hashes this on save; passing it through as plain
        // text here is correct, not an oversight.
        $data['email_verified_at'] = now();

        if (($data['wholesale_status'] ?? null) === WholesaleStatus::Approved->value) {
            $data['wholesale_approved_at'] = now();
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        $this->record->assignRole(User::ROLE_CUSTOMER);
    }
}
