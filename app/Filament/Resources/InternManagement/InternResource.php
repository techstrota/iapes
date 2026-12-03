<?php

namespace App\Filament\Resources\InternManagement;

use App\Filament\Resources\InternManagement\InternResource\Pages;
use App\Filament\Resources\InternManagement\InternResource\RelationManagers;
use App\Models\InterviewManagement\OfferLetter;
use App\Models\InternManagement\Intern;
use App\Models\InterviewManagement\Application;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Components\{TextInput, Textarea, FileUpload, Select, DatePicker, TimePicker, Section, Grid, RichEditor};
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\{Action, BulkAction, DeleteBulkAction, EditAction, ActionGroup};
use Filament\Tables\Columns\{TextColumn, ToggleColumn, BadgeColumn, IconColumn, ImageColumn};
use Filament\Tables\Filters\SelectFilter;
use Filament\Support\Enums\FontWeight;
use Illuminate\Support\Facades\View;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Spatie\Browsershot\Browsershot;
use ZipArchive;
use Filament\Forms\Set;
use Filament\Forms\Get;
use App\Services\CompletionDocumentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;

class InternResource extends Resource
{
    protected static ?string $model = Intern::class;

    protected static ?string $navigationIcon = 'heroicon-s-user-group';
    protected static ?string $navigationGroup = 'Intern Management';
    protected static ?int $navigationSort = 1;

    
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Tabs::make('Intern Profile Details')
                    ->tabs([
                        Forms\Components\Tabs\Tab::make('Identity & Profile')
                            ->icon('heroicon-m-identification')
                            ->schema([
                                Grid::make(12)->schema([
                                    FileUpload::make('intern_image')
                                        ->label('Profile Photo')
                                        ->image()
                                        ->avatar()
                                        ->imageEditor()
                                        ->directory('intern-profiles')
                                        ->visibility('public')
                                        ->columnSpan(['sm' => 12, 'md' => 3]),

                                    Grid::make(2)->columnSpan(['sm' => 12, 'md' => 9])->schema([
                                        TextInput::make('name')
                                            ->label('Full Name')
                                            ->required()
                                            ->maxLength(255),

                                        TextInput::make('intern_code')
                                            ->label('Intern Code')
                                            ->placeholder('e.g. INT-001')
                                            ->maxLength(255),

                                        TextInput::make('email')
                                            ->label('Email Address')
                                            ->email()
                                            ->required()
                                            ->maxLength(255),

                                        TextInput::make('phone')
                                            ->label('Phone Number')
                                            ->tel()
                                            ->placeholder('+91 ...')
                                            ->maxLength(255),

                                        Forms\Components\Toggle::make('is_active')
                                            ->label('Account Active Status')
                                            ->helperText('Active interns appear in active rosters.')
                                            ->default(true),

                                        Forms\Components\Toggle::make('is_login_enabled')
                                            ->label('Authorize Dashboard Login')
                                            ->helperText('Turn ON to allow this intern to log in to the Intern Portal dashboard.')
                                            ->default(false),
                                    ]),
                                ]),
                            ]),

                        Forms\Components\Tabs\Tab::make('Academic Background')
                            ->icon('heroicon-m-academic-cap')
                            ->schema([
                                Grid::make(3)->schema([
                                    TextInput::make('college')
                                        ->label('College / Institution')
                                        ->maxLength(255),

                                    TextInput::make('roll_no')
                                        ->label('Roll No')
                                        ->placeholder('e.g. 220010116001')
                                        ->maxLength(100),

                                    TextInput::make('subject_code_name')
                                        ->label('Subject Code & Name (Optional)')
                                        ->placeholder('e.g. US06SEBIT07 - Internship')
                                        ->helperText('Overrides college default in progress reports.')
                                        ->maxLength(255),

                                    TextInput::make('university')
                                        ->label('University')
                                        ->maxLength(255),

                                    TextInput::make('degree')
                                        ->label('Degree / Course')
                                        ->maxLength(255),

                                    TextInput::make('academic_year')
                                        ->label('Academic Year')
                                        ->placeholder('e.g. 3rd Year, 2026')
                                        ->maxLength(255),

                                    TextInput::make('cgpa')
                                        ->label('CGPA / Percentage')
                                        ->numeric()
                                        ->minValue(0)
                                        ->maxValue(100),

                                    TextInput::make('domain')
                                        ->label('Domain Interest')
                                        ->placeholder('e.g. Web Development, AI')
                                        ->maxLength(255),

                                    TextInput::make('internal_guide_name')
                                        ->label('Internal Guide (College Faculty)')
                                        ->placeholder('e.g. Prof. Vishal Patel (Optional)')
                                        ->maxLength(255),

                                    TextInput::make('external_guide_name')
                                        ->label('External Guide (Company Mentor)')
                                        ->placeholder('Optional — auto-falls back to Team Mentor')
                                        ->maxLength(255),

                                    Textarea::make('skills')
                                        ->label('Skills & Technologies')
                                        ->helperText('Used as Tools & Technology in college progress reports.')
                                        ->placeholder('e.g. Laravel, React, Python, HTML, CSS')
                                        ->rows(3)
                                        ->columnSpanFull(),
                                ]),
                            ]),

                        Forms\Components\Tabs\Tab::make('Placement & Terms')
                            ->icon('heroicon-m-briefcase')
                            ->schema([
                                Grid::make(3)->schema([
                                    TextInput::make('internship_role')
                                        ->label('Internship Role')
                                        ->placeholder('e.g. Full Stack Developer')
                                        ->required(),

                                    TextInput::make('internship_position')
                                        ->label('Position')
                                        ->placeholder('e.g. Intern, Associate')
                                        ->maxLength(255),

                                    TextInput::make('working_hours')
                                        ->label('Working Hours')
                                        ->default('42 hours per week')
                                        ->maxLength(255),

                                    Select::make('internship_batch_id')
                                        ->label('Cohort Batch')
                                        ->relationship('batch', 'batch_name')
                                        ->searchable()
                                        ->preload()
                                        ->nullable(),

                                    Select::make('intern_team_id')
                                        ->label('Project Squad / Team')
                                        ->relationship('team', 'team_name')
                                        ->searchable()
                                        ->preload()
                                        ->nullable(),

                                    DatePicker::make('joining_date')
                                        ->label('Joining Date')
                                        ->native(false)
                                        ->displayFormat('d-m-Y'),

                                    DatePicker::make('completion_date')
                                        ->label('Completion Date')
                                        ->native(false)
                                        ->displayFormat('d-m-Y'),
                                ]),
                            ]),

                        Forms\Components\Tabs\Tab::make('Project & Completion')
                            ->icon('heroicon-m-document-check')
                            ->schema([
                                Grid::make(3)->schema([
                                    TextInput::make('project_name')
                                        ->label('Project Name')
                                        ->placeholder('e.g. FinTech Core Checkout')
                                        ->maxLength(255),

                                    TextInput::make('grade')
                                        ->label('Final Grade')
                                        ->placeholder('e.g. A+, O, A')
                                        ->maxLength(10),

                                    DatePicker::make('issuing_date')
                                        ->label('Certificate Issuing Date')
                                        ->native(false)
                                        ->displayFormat('d-m-Y'),
                                ]),

                                Grid::make(3)->schema([
                                    TextInput::make('cohort_archive_name')
                                        ->label('Archived Cohort Cycle')
                                        ->placeholder('e.g. 2025-2026 Annual Cohort')
                                        ->maxLength(255),

                                    Textarea::make('archive_note')
                                        ->label('Archival Action Note')
                                        ->placeholder('Milestones or remarks recorded during completion promotion')
                                        ->rows(2)
                                        ->columnSpan(2),
                                ]),

                                Grid::make(3)->schema([
                                    Select::make('completion_letter_template')
                                        ->label('Completion Letter Template')
                                        ->options([
                                            'bachelors' => 'Bachelor Degree Completion Letter',
                                            'masters' => 'Master Degree Completion Letter',
                                        ])
                                        ->native(false)
                                        ->placeholder('Select a template')
                                        ->columnSpan(1),
                                ]),

                                RichEditor::make('project_description')
                                    ->label('Project Description & Summary')
                                    ->columnSpanFull(),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->poll('10s')
            ->defaultSort('intern_code', 'desc')
            ->contentGrid([
                'sm' => 1,
                'md' => 2,
                'lg' => 3,
                'xl' => 3,
            ])
            ->recordUrl(fn ($record) => Pages\ViewIntern::getUrl(['record' => $record]))
            ->columns([
                Tables\Columns\Layout\View::make('filament.intern-management.intern-card')
                    ->components([
                        TextColumn::make('intern_code')->searchable(),
                        TextColumn::make('name')->searchable(),
                        TextColumn::make('email')->searchable(),
                        TextColumn::make('cert_ref_id')->searchable(),
                        TextColumn::make('letter_ref_id')->searchable(),
                        TextColumn::make('offerletter.name')->searchable(),
                        TextColumn::make('offerletter.internship_role')->searchable(),
                        TextColumn::make('application.name')->searchable(),
                        TextColumn::make('batch.batch_name')->searchable(),
                        TextColumn::make('team.team_name')->searchable(),
                    ]),
            ])
            ->filters([
                SelectFilter::make('internship_batch_id')
                    ->relationship('batch', 'batch_name')
                    ->label('Cohort Batch')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('intern_team_id')
                    ->relationship('team', 'team_name')
                    ->label('Squad Team')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('completion_letter_template')
                    ->options([
                        'bachelors' => 'Bachelor Degree',
                        'masters' => 'Master Degree',
                    ])
                    ->label('Letter Template'),

                SelectFilter::make('is_active')
                    ->options([
                        1 => 'Active Interns',
                        0 => 'Inactive Interns',
                    ])
                    ->label('Account Status'),

                SelectFilter::make('is_login_enabled')
                    ->options([
                        1 => 'Login Enabled',
                        0 => 'Login Disabled',
                    ])
                    ->label('Dashboard Login'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->color('info'),

                Tables\Actions\EditAction::make(),

                Tables\Actions\Action::make('toggle_login_access')
                    ->label(fn (Intern $record): string => $record->is_login_enabled ? 'Disable Login' : 'Enable Login')
                    ->icon(fn (Intern $record): string => $record->is_login_enabled ? 'heroicon-o-lock-closed' : 'heroicon-o-lock-open')
                    ->color(fn (Intern $record): string => $record->is_login_enabled ? 'danger' : 'success')
                    ->tooltip(fn (Intern $record): string => $record->is_login_enabled ? 'Revoke intern dashboard login access' : 'Authorize intern to log in to dashboard')
                    ->requiresConfirmation()
                    ->modalHeading(fn (Intern $record): string => $record->is_login_enabled ? 'Disable Dashboard Login?' : 'Enable Dashboard Login?')
                    ->modalDescription(fn (Intern $record): string => $record->is_login_enabled 
                        ? "Are you sure you want to disable dashboard login for {$record->name} ({$record->intern_code})? They will no longer be able to log in to the intern portal."
                        : "Authorize {$record->name} ({$record->intern_code}) to log in to the intern dashboard?")
                    ->action(function (Intern $record): void {
                        $newStatus = ! (bool) $record->is_login_enabled;
                        $record->update(['is_login_enabled' => $newStatus]);

                        Notification::make()
                            ->title($newStatus ? 'Login Access Enabled' : 'Login Access Disabled')
                            ->body("Dashboard login has been " . ($newStatus ? 'enabled' : 'disabled') . " for {$record->name}.")
                            ->color($newStatus ? 'success' : 'warning')
                            ->send();
                    }),

                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('completion_certificate')
                        ->label('Completion Certificate')
                        ->icon('heroicon-o-academic-cap')
                        ->color('warning')
                        ->modalHeading('Intern Completion Documents (Certificate & Letter)')
                        ->modalDescription('Verify or modify details to generate both the Certificate and Completion Letter at the same time.')
                        ->modalSubmitActionLabel(fn (Intern $record): string => 
                            ($record->completionCertificate()->exists() || filled($record->cert_ref_id) || $record->completionLetter()->exists() || filled($record->letter_ref_id))
                                ? 'Update & Re-generate Both'
                                : 'Generate Both Documents'
                        )
                        ->fillForm(fn (Intern $record): array => [
                            'template' => $record->completionLetter?->template 
                                ?? ($record->completion_letter_template ?? 'bachelors'),
                            'project_name' => $record->completionCertificate?->project_name 
                                ?? ($record->completionLetter?->project_name 
                                ?? ($record->team?->team_name 
                                ?? ($record->project_name ?? ''))),
                            'grade' => $record->completionCertificate?->grade 
                                ?? ($record->completionLetter?->grade 
                                ?? ($record->grade ?? 'A')),
                            'issuing_date' => $record->completionCertificate?->issuing_date 
                                ?? ($record->completionLetter?->issuing_date 
                                ?? ($record->issuing_date ?? now()->toDateString())),
                            'joining_date' => $record->completionCertificate?->joining_date 
                                ?? ($record->completionLetter?->joining_date 
                                ?? ($record->joining_date ?? $record->offerletter?->joining_date)),
                            'completion_date' => $record->completionCertificate?->completion_date 
                                ?? ($record->completionLetter?->completion_date 
                                ?? ($record->completion_date ?? $record->offerletter?->completion_date)),
                            'internship_role' => $record->completionCertificate?->internship_role 
                                ?? ($record->completionLetter?->internship_role 
                                ?? ($record->internship_role ?: ($record->offerletter?->internship_role ?? 'Software Development'))),
                            'working_hours' => $record->completionLetter?->working_hours 
                                ?? ($record->working_hours ?? '42 hours per week'),
                            'degree' => $record->completionLetter?->degree 
                                ?? ($record->degree ?? $record->offerletter?->degree),
                            'college' => $record->completionLetter?->college 
                                ?? ($record->college ?? $record->offerletter?->college),
                            'university' => $record->completionLetter?->university 
                                ?? ($record->university ?? $record->offerletter?->university),
                            'project_description' => $record->completionLetter?->project_description 
                                ?? ($record->team?->project_description ?? $record->project_description),
                        ])
                        ->form([
                            Forms\Components\Grid::make(3)->schema([
                                Forms\Components\Select::make('template')
                                    ->label('Letter Template')
                                    ->options([
                                        'bachelors' => 'Bachelor Degree Completion Letter',
                                        'masters'   => 'Master Degree Completion Letter',
                                    ])
                                    ->required(),

                                Forms\Components\TextInput::make('project_name')
                                    ->label('Assigned Project')
                                    ->required(),

                                Forms\Components\TextInput::make('grade')
                                    ->label('Awarded Grade')
                                    ->placeholder('e.g. A+, O, A')
                                    ->required(),
                            ]),

                            Forms\Components\Grid::make(3)->schema([
                                Forms\Components\DatePicker::make('issuing_date')
                                    ->label('Document Issuing Date')
                                    ->required()
                                    ->default(now()),

                                Forms\Components\DatePicker::make('joining_date')
                                    ->label('Joining Date'),

                                Forms\Components\DatePicker::make('completion_date')
                                    ->label('Completion Date'),
                            ]),

                            Forms\Components\Grid::make(2)->schema([
                                Forms\Components\TextInput::make('internship_role')
                                    ->label('Internship Role'),

                                Forms\Components\TextInput::make('working_hours')
                                    ->label('Working Schedule'),
                            ]),

                            Forms\Components\Grid::make(3)->schema([
                                Forms\Components\TextInput::make('degree')
                                    ->label('Degree / Course'),

                                Forms\Components\TextInput::make('college')
                                    ->label('College / Institution'),

                                Forms\Components\TextInput::make('university')
                                    ->label('University'),
                            ]),

                            Forms\Components\RichEditor::make('project_description')
                                ->label('Project Description')
                                ->columnSpanFull(),
                        ])
                        ->action(function (array $data, Intern $record) {
                            $service = app(CompletionDocumentService::class);
                            $cert = $service->generateCertificate($record, $data, auth()->user()?->email ?? 'Admin');
                            $letter = $service->generateLetter($record, $data, auth()->user()?->email ?? 'Admin');

                            Notification::make()
                                ->title("Certificate & Completion Letter Generated Successfully! 🎓📄")
                                ->body("Certificate: {$cert->cert_ref_id} • Letter: {$letter->letter_ref_id}")
                                ->success()
                                ->actions([
                                    \Filament\Notifications\Actions\Action::make('view_cert')
                                        ->label('View Certificate')
                                        ->url(route('intern.certificate.view', ['id' => $record->id]), shouldOpenInNewTab: true),
                                    \Filament\Notifications\Actions\Action::make('view_letter')
                                        ->label('View Letter')
                                        ->url(route('intern.completion_letter.view', ['id' => $record->id]), shouldOpenInNewTab: true),
                                    \Filament\Notifications\Actions\Action::make('download_cert')
                                        ->label('Download Cert PDF')
                                        ->url(route('intern.certificate.download', ['id' => $record->id]), shouldOpenInNewTab: true),
                                    \Filament\Notifications\Actions\Action::make('download_letter')
                                        ->label('Download Letter PDF')
                                        ->url(route('intern.completion_letter.download', ['id' => $record->id]), shouldOpenInNewTab: true),
                                ])
                                ->persistent()
                                ->send();
                        }),

                    Tables\Actions\Action::make('view_id_card')
                        ->label('I-Card')
                        ->icon('heroicon-o-identification')
                        ->visible(fn ($record) => $record->offerletter?->is_accepted ?? false)
                        ->url(fn ($record) => route('print-id-card', ['id' => $record->id]))
                        ->openUrlInNewTab(),

                    Tables\Actions\Action::make('view_completion_letter')
                        ->label('View Completion Letter')
                        ->icon('heroicon-o-document-text')
                        ->color('success')
                        ->visible(fn (Intern $record) => 
                            filled($record->letter_ref_id) || 
                            (($record->offerletter?->is_accepted ?? false) && filled($record->completion_letter_template) && filled($record->project_name))
                        )
                        ->url(fn (Intern $record) => route('intern.completion_letter.view', ['id' => $record->id]))
                        ->openUrlInNewTab(),

                    Tables\Actions\Action::make('download_completion_letter')
                        ->label('Download Completion Letter')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->color('success')
                        ->visible(fn (Intern $record) => 
                            filled($record->letter_ref_id) || 
                            (($record->offerletter?->is_accepted ?? false) && filled($record->completion_letter_template) && filled($record->project_name))
                        )
                        ->url(fn (Intern $record) => route('intern.completion_letter.download', ['id' => $record->id]))
                        ->openUrlInNewTab(),

                    Tables\Actions\Action::make('view_certificate')
                        ->label('View Certificate')
                        ->icon('heroicon-o-academic-cap')
                        ->color('warning')
                        ->visible(fn (Intern $record) => 
                            filled($record->cert_ref_id) || 
                            (($record->offerletter?->is_accepted ?? false) && filled($record->project_name))
                        )
                        ->url(fn (Intern $record) => route('intern.certificate.view', ['id' => $record->id]))
                        ->openUrlInNewTab(),

                    Tables\Actions\Action::make('print_certificate')
                        ->label('Download Certificate')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->color('warning')
                        ->visible(fn (Intern $record) => 
                            filled($record->cert_ref_id) || 
                            (($record->offerletter?->is_accepted ?? false) && filled($record->project_name))
                        )
                        ->url(fn (Intern $record) => route('intern.certificate.download', ['id' => $record->id]))
                        ->openUrlInNewTab(),

                    Tables\Actions\Action::make('welcome_card')
                        ->label('Welcome Card')
                        ->icon('heroicon-o-identification')
                        ->color('warning')
                        ->url(fn (Intern $record) => route('intern.welcome-card.download', ['id' => $record->id]))
                        ->openUrlInNewTab(),
                ])
                ->icon('heroicon-m-ellipsis-vertical')
                ->color('gray')
                ->button()
                ->label('Actions'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    BulkAction::make('mark_attendance_present')
                        ->label('Mark Attendance (Present)')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(function ($records) {
                            foreach ($records as $intern) {
                                \App\Models\Attendance::updateOrCreate(
                                    [
                                        'intern_id' => $intern->id,
                                        'date' => now()->toDateString(),
                                    ],
                                    [
                                        'status' => 'present',
                                    ]
                                );
                            }
                            Notification::make()
                                ->title('Attendance marked as Present for ' . count($records) . ' interns')
                                ->success()
                                ->send();
                        }),

                    BulkAction::make('mark_attendance_wfh')
                        ->label('Mark Attendance (WFH)')
                        ->icon('heroicon-o-home')
                        ->color('info')
                        ->action(function ($records) {
                            foreach ($records as $intern) {
                                \App\Models\Attendance::updateOrCreate(
                                    [
                                        'intern_id' => $intern->id,
                                        'date' => now()->toDateString(),
                                    ],
                                    [
                                        'status' => 'wfh',
                                    ]
                                );
                            }
                            Notification::make()
                                ->title('Attendance marked as WFH for ' . count($records) . ' interns')
                                ->success()
                                ->send();
                        }),

                    BulkAction::make('undo_attendance')
                        ->label('Undo Attendance (Reset to Unmarked)')
                        ->icon('heroicon-o-arrow-uturn-left')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Reset Attendance to Unmarked')
                        ->modalDescription('Are you sure you want to delete today\'s attendance record for the selected candidate(s)? Their status will be reset back to Unmarked.')
                        ->action(function ($records) {
                            $today = now()->toDateString();
                            $count = 0;
                            foreach ($records as $intern) {
                                $deleted = \App\Models\Attendance::where('intern_id', $intern->id)
                                    ->where('date', $today)
                                    ->delete();
                                if ($deleted) {
                                    $count++;
                                }
                            }
                            Notification::make()
                                ->title("Attendance undone: {$count} candidate(s) reset to Unmarked for today")
                                ->info()
                                ->send();
                        }),

                    // --- COMPLETION LETTERS ---
                    BulkAction::make('bulk_download_completion_letters')
                        ->label('Bulk Download Letters (ZIP)')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->color('success')
                        ->action(function ($records) {
                            // Filter records to only include those with templates and project names
                            $validRecords = $records->filter(fn ($intern) => 
                                filled($intern->completion_letter_template) && filled($intern->project_name)
                            );

                            if ($validRecords->isEmpty()) {
                                Notification::make()
                                    ->title('No valid templates selected')
                                    ->warning()
                                    ->send();
                                return;
                            }

                            $zipFileName = 'completion_letters_' . now()->timestamp . '.zip';
                            $zipPath = storage_path($zipFileName);
                            $zip = new ZipArchive;

                            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE)) {
                                $logoPath = public_path('images/TsLogo.png');
                                $logoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));

                                foreach ($validRecords as $intern) {
                                    $template = $intern->completion_letter_template; // Removed the default 'bachelors'
                                    
                                    $html = View::make("completionletter.{$template}", [
                                        'intern' => $intern,
                                        'isPdf'  => true,
                                        'logo'   => $logoBase64,
                                    ])->render();

                                    $pdfContent = Browsershot::html($html)
                                        ->setNodeBinary(env('NODE_PATH', '/usr/bin/node'))
                                        ->setNpmBinary(env('NPM_PATH', '/usr/bin/npm'))
                                        ->setChromePath(env('CHROME_PATH'))
                                        ->format('A4')
                                        ->showBackground()
                                        ->noSandbox()
                                        ->pdf();

                                    $fileName = str_replace(['/', '\\'], '-', $intern->intern_code) . '.pdf';
                                    $zip->addFromString($fileName, $pdfContent);
                                }
                                $zip->close();
                            }
                            return response()->download($zipPath)->deleteFileAfterSend(true);
                        }),

                    // --- LETTERS ---
                    BulkAction::make('bulk_print_completion_letters')
                        ->label('Bulk Print Letters (Single PDF)')
                        ->icon('heroicon-o-printer')
                        ->color('success')
                        ->action(function ($records) {
                            $logoPath = public_path('images/TsLogo.png');
                            $logoBase64 = file_exists($logoPath)
                                ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
                                : asset('images/TsLogo.png');

                            $html = View::make('completionletter.bulk', [
                                'interns' => $records,
                                'isPdf'   => true,
                                'logo'    => $logoBase64,
                            ])->render();

                            $pdf = \App\Http\Controllers\InternManagement\CertificateController::configureBrowsershot($html)
                                ->format('A4')
                                ->showBackground()
                                ->margins(0, 0, 0, 0)
                                ->hideBrowserHeaderAndFooter()
                                ->pdf();

                            return response()->streamDownload(fn () => print($pdf), 'completion_letters_combined.pdf');
                        }),

                    BulkAction::make('bulk_download_letters_zip')
                        ->label('Bulk Download Letters (Separate PDFs - ZIP)')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->color('success')
                        ->action(function ($records) {
                            $zipFileName = 'completion_letters_' . now()->timestamp . '.zip';
                            $zipPath = storage_path('app/' . $zipFileName);
                            $zip = new ZipArchive;

                            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE)) {
                                $logoPath = public_path('images/TsLogo.png');
                                $logoBase64 = file_exists($logoPath)
                                    ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
                                    : asset('images/TsLogo.png');

                                foreach ($records as $intern) {
                                    $template = $intern->completion_letter_template ?: 'bachelors';
                                    $viewName = view()->exists("completionletter.{$template}") ? "completionletter.{$template}" : 'completionletter.bachelors';

                                    $html = View::make($viewName, [
                                        'intern' => $intern,
                                        'isPdf'  => true,
                                        'logo'   => $logoBase64,
                                    ])->render();

                                    $pdfContent = \App\Http\Controllers\InternManagement\CertificateController::configureBrowsershot($html)
                                        ->format('A4')
                                        ->showBackground()
                                        ->margins(0, 0, 0, 0)
                                        ->hideBrowserHeaderAndFooter()
                                        ->pdf();

                                    $fileName = 'completion_letter_' . str_replace(['/', '\\'], '-', $intern->intern_code ?: 'INT-' . $intern->id) . '.pdf';
                                    $zip->addFromString($fileName, $pdfContent);
                                }
                                $zip->close();
                            }
                            return response()->download($zipPath)->deleteFileAfterSend(true);
                        }),

                    // --- CERTIFICATES ---
                    BulkAction::make('bulk_print_certificates')
                        ->label('Bulk Print Certs (Single PDF)')
                        ->icon('heroicon-o-printer')
                        ->color('info')
                        ->action(function ($records) {
                            $logoPath = public_path('images/TsLogo.png');
                            $logoBase64 = file_exists($logoPath)
                                ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
                                : asset('images/TsLogo.png');

                            $qrCodes = [];
                            foreach ($records as $intern) {
                                $token = $intern->cert_token
                                    ?: ($intern->completionCertificate?->cert_token
                                    ?: ($intern->cert_ref_id ?: str_replace(['/', '\\'], '-', $intern->intern_code ?: 'INT-' . $intern->id)));
                                $url = route('certificate.verify', ['token' => $token]);
                                $qrCodes[$intern->id] = app(\SimpleSoftwareIO\QrCode\Generator::class)->size(150)->format('svg')->generate($url);
                            }

                            $html = View::make('certificate.intern-completion-certificate', [
                                'interns'     => $records,
                                'isPdf'       => true,
                                'logo'        => $logoBase64,
                                'qrCodes'     => $qrCodes,
                                'displayOnly' => false,
                            ])->render();

                            $pdf = \App\Http\Controllers\InternManagement\CertificateController::configureBrowsershot($html)
                                ->format('A4')
                                ->landscape()
                                ->showBackground()
                                ->margins(0, 0, 0, 0)
                                ->hideBrowserHeaderAndFooter()
                                ->pdf();

                            return response()->streamDownload(fn () => print($pdf), 'certificates_combined.pdf');
                        }),

                    BulkAction::make('bulk_download_certificates')
                        ->label('Bulk Download Certs (Separate PDFs - ZIP)')
                        ->icon('heroicon-o-academic-cap')
                        ->color('info')
                        ->action(function ($records) {
                            $zipFileName = 'certificates_' . now()->timestamp . '.zip';
                            $zipPath = storage_path('app/' . $zipFileName);
                            $zip = new ZipArchive;

                            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE)) {
                                $logoPath = public_path('images/TsLogo.png');
                                $logoBase64 = file_exists($logoPath)
                                    ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
                                    : asset('images/TsLogo.png');

                                foreach ($records as $intern) {
                                    $token = $intern->cert_token
                                        ?: ($intern->completionCertificate?->cert_token
                                        ?: ($intern->cert_ref_id ?: str_replace(['/', '\\'], '-', $intern->intern_code ?: 'INT-' . $intern->id)));
                                    $url = route('certificate.verify', ['token' => $token]);
                                    $svg = app(\SimpleSoftwareIO\QrCode\Generator::class)->size(150)->format('svg')->generate($url);

                                    $html = View::make('certificate.intern-completion-certificate', [
                                        'interns'     => collect([$intern]),
                                        'isPdf'       => true,
                                        'logo'        => $logoBase64,
                                        'qrCodes'     => [$intern->id => $svg],
                                        'displayOnly' => false,
                                    ])->render();

                                    $pdfContent = \App\Http\Controllers\InternManagement\CertificateController::configureBrowsershot($html)
                                        ->format('A4')
                                        ->landscape()
                                        ->showBackground()
                                        ->margins(0, 0, 0, 0)
                                        ->hideBrowserHeaderAndFooter()
                                        ->pdf();

                                    $fileName = 'certificate_' . str_replace(['/', '\\'], '-', $intern->intern_code ?: 'INT-' . $intern->id) . '.pdf';
                                    $zip->addFromString($fileName, $pdfContent);
                                }
                                $zip->close();
                            }
                            return response()->download($zipPath)->deleteFileAfterSend(true);
                        }),

                    BulkAction::make('bulk_enable_login')
                        ->label('Enable Dashboard Login')
                        ->icon('heroicon-o-lock-open')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Authorize Dashboard Login')
                        ->modalDescription('Are you sure you want to enable portal login access for all selected interns?')
                        ->action(function ($records): void {
                            $records->each->update(['is_login_enabled' => true]);
                            Notification::make()
                                ->title('Login Access Enabled')
                                ->body('Dashboard login access has been enabled for the selected interns.')
                                ->success()
                                ->send();
                        }),

                    BulkAction::make('bulk_disable_login')
                        ->label('Disable Dashboard Login')
                        ->icon('heroicon-o-lock-closed')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Disable Dashboard Login')
                        ->modalDescription('Are you sure you want to disable portal login access for all selected interns?')
                        ->action(function ($records): void {
                            $records->each->update(['is_login_enabled' => false]);
                            Notification::make()
                                ->title('Login Access Disabled')
                                ->body('Dashboard login access has been disabled for the selected interns.')
                                ->warning()
                                ->send();
                        }),

                    BulkAction::make('bulk_download_welcome_cards')
                        ->label('Download Welcome Cards (4-Up)')
                        ->icon('heroicon-o-identification')
                        ->color('warning')
                        ->action(function ($records) {
                            $ids = $records->pluck('id')->implode(',');
                            return redirect()->route('intern.welcome-cards.bulk-download', ['ids' => $ids]);
                        }),

                    Tables\Actions\DeleteBulkAction::make(),
                ])
                ->label('Bulk Operations')
                ->icon('heroicon-o-cog-6-tooth'),
                ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }
    public static function canCreate(): bool
    {
    return false;
    }
    public static function can(string $action, ?\Illuminate\Database\Eloquent\Model $record = null): bool
    {
        // This overrides the Policy check entirely for this Resource
        return true; 
    }
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInterns::route('/'),
            'create' => Pages\CreateIntern::route('/create'),
            'view' => Pages\ViewIntern::route('/{record}'),
            'edit' => Pages\EditIntern::route('/{record}/edit'),
            'certificate' => Pages\ViewCertificate::route('/{record}/certificate'),
        ];
    }

    /**
     * Download Welcome Card for a single intern (optional 4-up repetition if repeat=4).
     */
    public static function downloadSingleWelcomeCard(int|Intern $intern, array $options = [])
    {
        if (is_numeric($intern)) {
            $intern = Intern::with(['batch', 'offerletter'])->find($intern);
        }

        if (!$intern) {
            abort(404, 'Intern not found.');
        }

        $repeat = !isset($options['repeat']) || (int) $options['repeat'] === 4;
        $interns = $repeat ? collect([$intern, $intern, $intern, $intern]) : collect([$intern]);

        $code = $intern->intern_code ?: ('INT-' . $intern->id);
        $fileName = 'Welcome_Card_' . str_replace(['/', '\\'], '-', $code);

        return self::generateWelcomeCardPdf($interns, $fileName, !empty($options['preview']));
    }

    /**
     * Bulk download Welcome Cards for active interns, ordered by Intern ID ascending.
     */
    public static function downloadBulkWelcomeCards(array $filters = [])
    {
        $query = Intern::query()
            ->with(['batch', 'offerletter'])
            ->where('is_active', true)
            ->whereNull('cohort_archive_name');

        if (!empty($filters['ids'])) {
            $ids = is_array($filters['ids']) ? $filters['ids'] : explode(',', (string) $filters['ids']);
            $ids = array_filter(array_map('intval', $ids));
            if (!empty($ids)) {
                $query->whereIn('id', $ids);
            }
        }

        if (!empty($filters['batch_id']) && is_numeric($filters['batch_id'])) {
            $query->where('internship_batch_id', (int) $filters['batch_id']);
        }

        $interns = $query
            ->orderByRaw('COALESCE(NULLIF(intern_code, ""), CONCAT("ID-", LPAD(id, 6, "0"))) ASC')
            ->orderBy('id', 'asc')
            ->get();

        if ($interns->isEmpty()) {
            Notification::make()
                ->title('No Active Interns Found')
                ->body('There are no active interns matching the criteria to generate Welcome Cards.')
                ->warning()
                ->send();

            return redirect()->back();
        }

        $batchSuffix = !empty($filters['batch_id']) ? ('_Batch_' . (int) $filters['batch_id']) : '_All_Active';
        $fileName = 'Welcome_Cards' . $batchSuffix . '_' . now()->format('Ymd');

        return self::generateWelcomeCardPdf($interns, $fileName, !empty($filters['preview']));
    }

    /**
     * Common PDF generator engine for Welcome Cards (4 per A4 page in 2x2 grid).
     */
    public static function generateWelcomeCardPdf(Collection $interns, string $baseFileName = 'Welcome_Cards', bool $preview = false)
    {
        $fontDir = storage_path('fonts');
        if (!file_exists($fontDir)) {
            @mkdir($fontDir, 0755, true);
        }

        $logoPath = public_path('images/TsLogo.png');
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : null;

        $bgLogoPath = public_path('images/logo.png');
        $bgLogoBase64 = file_exists($bgLogoPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($bgLogoPath))
            : $logoBase64;

        $watermarkPath = public_path('images/TsLogo.png');
        if (!file_exists($watermarkPath)) {
            $watermarkPath = public_path('images/logo.png');
        }
        if (!file_exists($watermarkPath)) {
            $watermarkPath = public_path('images/TsLogo_watermark_blurred.png');
        }
        $watermarkBase64 = file_exists($watermarkPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($watermarkPath))
            : $bgLogoBase64;

        $cardBgPath = public_path('images/welcome_card_final.jpeg');
        if (!file_exists($cardBgPath)) {
            $cardBgPath = public_path('images/welcome card bg.png');
        }
        $cardBgMime = (str_ends_with(strtolower($cardBgPath), '.png')) ? 'image/png' : 'image/jpeg';
        $cardBgBase64 = file_exists($cardBgPath)
            ? 'data:' . $cardBgMime . ';base64,' . base64_encode(file_get_contents($cardBgPath))
            : null;

        $pdf = Pdf::loadView('pdf.intern-welcome-card', [
            'interns'         => $interns,
            'logoBase64'      => $logoBase64,
            'bgLogoBase64'    => $bgLogoBase64,
            'watermarkBase64' => $watermarkBase64,
            'cardBgBase64'    => $cardBgBase64,
        ])
        ->setPaper('a4', 'landscape')
        ->setOption('isHtml5ParserEnabled', true)
        ->setOption('isRemoteEnabled', true);

        $safeFileName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $baseFileName) . '.pdf';

        if ($preview) {
            return $pdf->stream($safeFileName);
        }

        return response()->streamDownload(
            fn () => print($pdf->output()),
            $safeFileName,
            ['Content-Type' => 'application/pdf']
        );
    }
}
