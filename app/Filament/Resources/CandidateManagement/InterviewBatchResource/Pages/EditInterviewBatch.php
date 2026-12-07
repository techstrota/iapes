<?php

namespace App\Filament\Resources\CandidateManagement\InterviewBatchResource\Pages;

use App\Filament\Resources\CandidateManagement\InterviewBatchResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditInterviewBatch extends EditRecord
{
    protected static string $resource = InterviewBatchResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $this->record->updateCapacityStatus();
    }
}
