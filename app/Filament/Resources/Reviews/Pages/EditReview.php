<?php

namespace App\Filament\Resources\Reviews\Pages;

use App\Enums\ReviewStatus;
use App\Filament\Resources\Reviews\ReviewResource;
use App\Models\Review;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditReview extends EditRecord
{
    protected static string $resource = ReviewResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * @var Review
     *
     * status is deliberately not mass-assignable on the model (a customer must never set it
     * through their own review form), so moderation goes through moderate() instead of fill().
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record->moderate(ReviewStatus::from($data['status']));

        return $record;
    }
}
