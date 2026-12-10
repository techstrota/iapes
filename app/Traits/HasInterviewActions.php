<?php

namespace App\Traits;

use Filament\Tables\Actions\Action;
use Filament\Tables\Actions\BulkAction;
use Filament\Forms;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Models\InterviewManagement\InterviewBatch;
use App\Models\InterviewManagement\InterviewAssignment;
use App\Mail\InterviewScheduledMail;
use Illuminate\Support\Collection;

trait HasInterviewActions
{
    /**
     * For the "Actions" column (Single Row)
     */
    public static function getScheduleInterviewAction(): Action
    {
        return Action::make('scheduleInterview')
            ->label('Schedule')
            ->icon('heroicon-o-calendar')
            ->color('success')
            ->modalHeading('Schedule Interview')
            ->modalDescription('Assign candidate to an open interview batch, or schedule a direct 1-on-1 interview without creating a batch.')
            ->form(static::getInterviewForm())
            ->action(fn ($record, array $data) => static::processScheduling(collect([$record]), $data));
    }

    /**
     * For the "Bulk Actions" menu (Multiple Rows)
     */
    public static function getScheduleInterviewBulkAction(): BulkAction
    {
        return BulkAction::make('scheduleInterviewBulk')
            ->label('Schedule Interview')
            ->icon('heroicon-o-calendar')
            ->modalHeading('Schedule Interviews')
            ->modalDescription('Assign selected candidates to an interview batch, or schedule direct interviews with custom date and time.')
            ->form(static::getInterviewForm())
            ->action(fn (Collection $records, array $data) => static::processScheduling($records, $data))
            ->deselectRecordsAfterCompletion();
    }

    /**
     * Shared Form Schema supporting both Batch & Direct Single Interview
     */
    public static function getInterviewForm(bool $isReschedule = false): array
    {
        return [
            Forms\Components\Radio::make('schedule_type')
                ->label('Schedule Mode')
                ->options([
                    'batch'      => 'Select Existing Interview Batch',
                    'individual' => 'Direct Single Interview (No Batch Required)',
                ])
                ->default(fn () => empty(InterviewBatch::getOpenBatchOptions()) ? 'individual' : 'batch')
                ->live()
                ->required(),

            Forms\Components\Select::make('interview_batch_id')
                ->label($isReschedule ? 'Select New Interview Batch' : 'Select Interview Batch')
                ->options(fn () => InterviewBatch::getOpenBatchOptions())
                ->searchable()
                ->visible(fn (Forms\Get $get) => $get('schedule_type') === 'batch')
                ->required(fn (Forms\Get $get) => $get('schedule_type') === 'batch'),

            Forms\Components\Grid::make(3)
                ->visible(fn (Forms\Get $get) => $get('schedule_type') === 'individual')
                ->schema([
                    Forms\Components\DatePicker::make('interview_date')
                        ->label('Interview Date')
                        ->native(false)
                        ->displayFormat('d M, Y')
                        ->default(now()->addDay())
                        ->minDate(now()->startOfDay())
                        ->required(fn (Forms\Get $get) => $get('schedule_type') === 'individual'),

                    Forms\Components\TimePicker::make('start_time')
                        ->label('Start Time')
                        ->default('10:30:00')
                        ->required(fn (Forms\Get $get) => $get('schedule_type') === 'individual'),

                    Forms\Components\TimePicker::make('end_time')
                        ->label('End Time')
                        ->default('11:30:00')
                        ->required(fn (Forms\Get $get) => $get('schedule_type') === 'individual'),
                ]),

            Forms\Components\TextInput::make('interview_location')
                ->label('Interview Location / Meeting Link')
                ->default('503, Sterling Centre, R C Dutt Road, Near Fairfield Hotel, Alkapuri, Vadodara, Gujarat, India - 390007')
                ->maxLength(255)
                ->visible(fn (Forms\Get $get) => $get('schedule_type') === 'individual')
                ->required(fn (Forms\Get $get) => $get('schedule_type') === 'individual'),
        ];
    }

    /**
     * Shared Scheduling Logic for Single, Bulk, and ViewCandidate
     */
    public static function processScheduling(Collection $records, array $data): void
    {
        $scheduleType = $data['schedule_type'] ?? 'batch';
        $scheduledCount = 0;

        if ($scheduleType === 'individual') {
            foreach ($records as $record) {
                $assignment = InterviewAssignment::create([
                    'application_id'     => $record->id,
                    'interview_batch_id' => null,
                    'interview_date'     => $data['interview_date'],
                    'start_time'         => $data['start_time'],
                    'end_time'           => $data['end_time'] ?? null,
                    'interview_location' => $data['interview_location'] ?? null,
                ]);

                $record->update(['status' => 'interview_scheduled']);

                try {
                    Mail::to($record->email)->send(new InterviewScheduledMail($assignment, $record));
                } catch (\Throwable $e) {
                    Log::error("Failed sending single interview email to {$record->email}: " . $e->getMessage());
                }

                $scheduledCount++;
            }

            Notification::make()
                ->title("{$scheduledCount} Direct Interview(s) Scheduled Successfully")
                ->success()
                ->send();

            return;
        }

        $batch = InterviewBatch::find($data['interview_batch_id'] ?? null);
        if (!$batch) {
            return;
        }

        $remainingSlots = $batch->batch_size - $batch->assignments()->count();

        if ($remainingSlots <= 0) {
            Notification::make()->title('Batch is already FULL')->danger()->send();
            return;
        }

        foreach ($records as $record) {
            if ($scheduledCount >= $remainingSlots) {
                break;
            }

            $existingAssignment = InterviewAssignment::where('application_id', $record->id)
                ->where('interview_batch_id', $batch->id)
                ->first();

            if ($existingAssignment) {
                $existingAssignment->update([
                    'attendance'      => null,
                    'problem_solving' => null,
                    'communication'   => null,
                    'overall_score'   => null,
                    'result'          => 'pending',
                ]);
            } else {
                InterviewAssignment::create([
                    'application_id'     => $record->id,
                    'interview_batch_id' => $batch->id,
                ]);
            }

            $record->update(['status' => 'interview_scheduled']);

            try {
                Mail::to($record->email)->send(new InterviewScheduledMail($batch, $record));
            } catch (\Throwable $e) {
                Log::error("Failed sending batch interview email to {$record->email}: " . $e->getMessage());
            }

            $scheduledCount++;
        }

        $batch->updateCapacityStatus();

        Notification::make()
            ->title("{$scheduledCount} Applicant's Interview Scheduled Successfully")
            ->success()
            ->send();
    }

    /**
     * Shared Rescheduling Logic supporting both Existing Batch & Direct Single Interview
     */
    public static function processRescheduling($record, array $data): void
    {
        $scheduleType = $data['schedule_type'] ?? 'batch';
        $latestAssignment = $record->interviewAssignments()->latest()->first();
        $oldBatch = $latestAssignment?->batch;

        if ($scheduleType === 'individual') {
            $payload = [
                'interview_batch_id' => null,
                'interview_date'     => $data['interview_date'],
                'start_time'         => $data['start_time'],
                'end_time'           => $data['end_time'] ?? null,
                'interview_location' => $data['interview_location'] ?? null,
                'attendance'         => null,
                'problem_solving'    => null,
                'communication'      => null,
                'overall_score'      => null,
                'remarks'            => !empty($data['reschedule_reason'])
                    ? ($latestAssignment?->remarks ? $latestAssignment->remarks . ' | Rescheduled: ' . $data['reschedule_reason'] : 'Rescheduled: ' . $data['reschedule_reason'])
                    : $latestAssignment?->remarks,
            ];

            if ($latestAssignment) {
                $latestAssignment->update($payload);
                $latestAssignment->refresh();
            } else {
                $latestAssignment = InterviewAssignment::create(array_merge($payload, [
                    'application_id' => $record->id,
                ]));
            }

            if ($oldBatch) {
                $oldBatch->updateCapacityStatus();
            }

            $record->update(['status' => 'interview_scheduled']);

            try {
                Mail::to($record->email)->send(new InterviewScheduledMail($latestAssignment, $record, true));
            } catch (\Throwable $e) {
                Log::error("Failed sending single reschedule email to {$record->email}: " . $e->getMessage());
            }

            Notification::make()
                ->title('Interview Rescheduled Successfully')
                ->body("Rescheduled direct interview on " . \Carbon\Carbon::parse($data['interview_date'])->format('d M, Y'))
                ->success()
                ->send();

            return;
        }

        $batch = InterviewBatch::find($data['interview_batch_id'] ?? null);
        if (!$batch) {
            return;
        }

        $remainingSlots = $batch->batch_size - $batch->assignments()->count();
        if ($remainingSlots <= 0) {
            Notification::make()->title('Selected batch is already full')->danger()->send();
            return;
        }

        if ($latestAssignment) {
            $latestAssignment->update([
                'interview_batch_id' => $batch->id,
                'interview_date'     => null,
                'start_time'         => null,
                'end_time'           => null,
                'interview_location' => null,
                'attendance'         => null,
                'problem_solving'    => null,
                'communication'      => null,
                'overall_score'      => null,
                'remarks'            => !empty($data['reschedule_reason'])
                    ? ($latestAssignment->remarks ? $latestAssignment->remarks . ' | Rescheduled: ' . $data['reschedule_reason'] : 'Rescheduled: ' . $data['reschedule_reason'])
                    : $latestAssignment->remarks,
            ]);
        } else {
            InterviewAssignment::create([
                'application_id'     => $record->id,
                'interview_batch_id' => $batch->id,
            ]);
        }

        if ($oldBatch && $oldBatch->id !== $batch->id) {
            $oldBatch->updateCapacityStatus();
        }
        $batch->updateCapacityStatus();

        $record->update(['status' => 'interview_scheduled']);

        try {
            Mail::to($record->email)->send(new InterviewScheduledMail($batch, $record, true));
        } catch (\Throwable $e) {
            Log::error("Failed sending reschedule interview email: " . $e->getMessage());
        }

        Notification::make()
            ->title('Interview Rescheduled Successfully')
            ->body("Candidate moved to batch: {$batch->interview_batch_name}")
            ->success()
            ->send();
    }

    /**
     * Moves a rejected candidate back to 'applied' status so they can be scheduled again.
     */
    public static function moveCandidateToApplied($record): void
    {
        $record->update(['status' => 'applied']);

        $latestAssignment = $record->interviewAssignments()->latest()->first();
        if ($latestAssignment && $latestAssignment->result === 'rejected') {
            $latestAssignment->update(['result' => 'pending']);
        }
    }
}
