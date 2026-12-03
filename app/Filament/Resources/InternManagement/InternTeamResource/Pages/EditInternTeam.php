<?php

namespace App\Filament\Resources\InternManagement\InternTeamResource\Pages;

use App\Filament\Resources\InternManagement\InternTeamResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditInternTeam extends EditRecord
{
    protected static string $resource = InternTeamResource::class;

    // To redirect on the page in resource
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
        $team = $this->record;
        $internIds = $this->data['interns'] ?? [];

        // 1. Remove current interns from this team who are no longer selected
        \App\Models\InternManagement\Intern::where('intern_team_id', $team->id)
            ->whereNotIn('id', $internIds)
            ->update(['intern_team_id' => null]);

        // 2. Assign the newly selected interns
        if (!empty($internIds)) {
            \App\Models\InternManagement\Intern::whereIn('id', $internIds)
                ->update(['intern_team_id' => $team->id]);
        }

        // 3. Clean up modules of interns who are no longer in this team,
        // and remove any ghost entries with neither intern_id nor module_name
        $team->modules()
            ->where(function ($q) use ($internIds) {
                $q->whereNotIn('intern_id', $internIds)
                  ->orWhere(function ($sub) {
                      $sub->whereNull('intern_id')->whereNull('module_name');
                  });
            })
            ->delete();
    }
}
