<?php

namespace App\Filament\Resources\Team\Pages;

use App\Filament\Resources\Team\TeamResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTeamMember extends CreateRecord
{
    protected static string $resource = TeamResource::class;

    private string $role;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // "role" isn't a users column — spatie/laravel-permission keeps it in its own
        // pivot table, applied in afterCreate() once the record exists.
        $this->role = $data['role'];
        unset($data['role']);

        $data['email_verified_at'] = now();

        return $data;
    }

    protected function afterCreate(): void
    {
        $this->record->assignRole($this->role);
    }
}
