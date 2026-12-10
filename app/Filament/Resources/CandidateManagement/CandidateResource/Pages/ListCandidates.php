<?php

namespace App\Filament\Resources\CandidateManagement\CandidateResource\Pages;

use App\Filament\Resources\CandidateManagement\CandidateResource;
use App\Filament\Resources\CandidateManagement\CandidateResource\Widgets\CandidateStatsOverview;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Components\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListCandidates extends ListRecords
{
    protected static string $resource = CandidateResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            CandidateStatsOverview::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('archiveCycle')
                ->label('Archive Cycle')
                ->icon('heroicon-o-archive-box')
                ->color('warning')
                ->modalHeading('Archive Current Recruitment Cycle')
                ->modalDescription('Archive candidate applications for this hiring round. Archived applications are preserved and can be viewed or restored at any time by selecting the cycle filter.')
                ->modalWidth('xl')
                ->form([
                    \Filament\Forms\Components\TextInput::make('cohort_archive_name')
                        ->label('Recruitment Cycle Name')
                        ->placeholder('e.g. Cycle - ' . date('M Y') . ' Campus Drive')
                        ->default('Recruitment Cycle - ' . date('M Y'))
                        ->required(),

                    \Filament\Forms\Components\Select::make('target_status')
                        ->label('Which Candidates to Archive?')
                        ->options([
                            'all_active' => 'All Active Candidates (Regardless of stage)',
                            'completed' => 'Completed Candidates (Only Shortlisted & Rejected)',
                            'shortlisted' => 'Only Shortlisted Candidates',
                            'selected' => 'Select Specific Application(s) (Single or Multiple)',
                        ])
                        ->default('all_active')
                        ->live()
                        ->required(),

                    \Filament\Forms\Components\Select::make('selected_applications')
                        ->label('Select Candidate Applications')
                        ->placeholder('Search and choose candidate application(s)...')
                        ->helperText('Select one single application entry or multiple applications to archive into this cycle.')
                        ->multiple()
                        ->searchable()
                        ->preload()
                        ->live()
                        ->visible(fn (\Filament\Forms\Get $get) => $get('target_status') === 'selected')
                        ->required(fn (\Filament\Forms\Get $get) => $get('target_status') === 'selected')
                        ->options(function () {
                            return \App\Models\InterviewManagement\Application::active()
                                ->whereNotIn('status', ['pending', 'verified'])
                                ->orderBy('name')
                                ->get()
                                ->mapWithKeys(function ($app) {
                                    $code = $app->application_code ? "[{$app->application_code}] " : '';
                                    $stage = ucfirst(str_replace('_', ' ', $app->status ?? 'applied'));
                                    $domain = $app->domain ? " • {$app->domain}" : '';
                                    return [$app->id => "{$code}{$app->name} ({$stage}{$domain})"];
                                })
                                ->toArray();
                        }),

                    \Filament\Forms\Components\Textarea::make('archive_note')
                        ->label('Archive Note (Optional)')
                        ->placeholder('e.g. Completed hiring cycle for 2026')
                        ->rows(2),
                ])
                ->action(function (array $data) {
                    $cycleName = trim($data['cohort_archive_name']);
                    $note = $data['archive_note'] ?? null;
                    $target = $data['target_status'];

                    $query = \App\Models\InterviewManagement\Application::active()
                        ->whereNotIn('status', ['pending', 'verified']);

                    if ($target === 'completed') {
                        $query->whereIn('status', ['shortlisted', 'rejected']);
                    } elseif ($target === 'shortlisted') {
                        $query->where('status', 'shortlisted');
                    } elseif ($target === 'selected') {
                        $selectedIds = (array) ($data['selected_applications'] ?? []);
                        if (empty($selectedIds)) {
                            \Filament\Notifications\Notification::make()
                                ->title('Please select at least one candidate application to archive')
                                ->warning()
                                ->send();
                            return;
                        }
                        $query->whereIn('id', $selectedIds);
                    }

                    $count = $query->count();
                    if ($count === 0) {
                        \Filament\Notifications\Notification::make()
                            ->title('No matching candidates found to archive')
                            ->warning()
                            ->send();
                        return;
                    }

                    $query->update([
                        'is_archived' => true,
                        'cohort_archive_name' => $cycleName,
                        'archive_note' => $note,
                        'archived_at' => now(),
                    ]);

                    \Filament\Notifications\Notification::make()
                        ->title("Archived {$count} Candidate(s) into '{$cycleName}'")
                        ->body('Active candidates view has been refreshed.')
                        ->success()
                        ->send();
                }),

            Actions\CreateAction::make()
                ->label('Add Candidate')
                ->icon('heroicon-o-user-plus'),
        ];
    }

    public function getDefaultActiveTab(): string | int | null
    {
        return 'applied';
    }

    public function getTabs(): array
    {
        $batchDateSub = \App\Models\InterviewManagement\InterviewAssignment::selectRaw('COALESCE(interview_batches.interview_date, interview_assignments.interview_date)')
            ->leftJoin('interview_batches', 'interview_assignments.interview_batch_id', '=', 'interview_batches.id')
            ->whereColumn('interview_assignments.application_id', 'applications.id')
            ->latest('interview_assignments.id')
            ->limit(1);

        $batchTimeSub = \App\Models\InterviewManagement\InterviewAssignment::selectRaw('COALESCE(interview_batches.start_time, interview_assignments.start_time)')
            ->leftJoin('interview_batches', 'interview_assignments.interview_batch_id', '=', 'interview_batches.id')
            ->whereColumn('interview_assignments.application_id', 'applications.id')
            ->latest('interview_assignments.id')
            ->limit(1);

        $batchNameSub = \App\Models\InterviewManagement\InterviewAssignment::selectRaw("COALESCE(interview_batches.interview_batch_name, 'Individual Interview')")
            ->leftJoin('interview_batches', 'interview_assignments.interview_batch_id', '=', 'interview_batches.id')
            ->whereColumn('interview_assignments.application_id', 'applications.id')
            ->latest('interview_assignments.id')
            ->limit(1);

        return [
            'applied' => Tab::make('Applied')
                ->icon('heroicon-o-inbox')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'applied')->reorder()->latest('id'))
                ->badge(fn () => \App\Models\InterviewManagement\Application::active()->where('status', 'applied')->count())
                ->badgeColor('gray'),

            'interview_scheduled' => Tab::make('Scheduled')
                ->icon('heroicon-o-calendar')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'interview_scheduled')
                    ->reorder()
                    ->orderByRaw('(' . $batchDateSub->toSql() . ') IS NULL ASC')
                    ->addBinding($batchDateSub->getBindings(), 'order')
                    ->orderBy($batchDateSub, 'asc')
                    ->orderBy($batchTimeSub, 'asc')
                    ->orderBy($batchNameSub, 'asc')
                    ->orderBy('application_code', 'asc')
                )
                ->badge(fn () => \App\Models\InterviewManagement\Application::active()->where('status', 'interview_scheduled')->count())
                ->badgeColor('info'),

            'interviewed' => Tab::make('Interviewed')
                ->icon('heroicon-o-check-badge')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'interviewed')
                    ->reorder()
                    ->orderByRaw('(' . $batchDateSub->toSql() . ') IS NULL ASC')
                    ->addBinding($batchDateSub->getBindings(), 'order')
                    ->orderBy($batchDateSub, 'desc')
                    ->orderBy($batchTimeSub, 'desc')
                    ->orderBy($batchNameSub, 'asc')
                    ->orderBy('application_code', 'asc')
                )
                ->badge(fn () => \App\Models\InterviewManagement\Application::active()->where('status', 'interviewed')->count())
                ->badgeColor('warning'),

            'shortlisted' => Tab::make('Shortlisted')
                ->icon('heroicon-o-star')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'shortlisted')->reorder()->latest('id'))
                ->badge(fn () => \App\Models\InterviewManagement\Application::active()->where('status', 'shortlisted')->count())
                ->badgeColor('success'),

            'rejected' => Tab::make('Rejected')
                ->icon('heroicon-o-x-circle')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'rejected')->reorder()->latest('id'))
                ->badge(fn () => \App\Models\InterviewManagement\Application::active()->where('status', 'rejected')->count())
                ->badgeColor('danger'),

            'all' => Tab::make('All Candidates')
                ->icon('heroicon-o-users')
                ->modifyQueryUsing(fn (Builder $query) => $query->reorder()->latest('id'))
                ->badge(fn () => \App\Models\InterviewManagement\Application::active()->whereNotIn('status', ['pending', 'verified'])->count()),
        ];
    }
}
