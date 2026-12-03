<?php

namespace App\Filament\Resources\InternManagement;

use App\Filament\Resources\InternManagement\InternTeamResource\Pages;
use App\Filament\Resources\InternManagement\InternTeamResource\RelationManagers;
use App\Models\InternManagement\InternTeam;
use App\Models\InternManagement\Intern;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Forms\Set;
use Filament\Notifications\Notification;

class InternTeamResource extends Resource
{
    protected static ?string $model = InternTeam::class;
    protected static ?string $navigationGroup = 'Intern Management';
    protected static ?string $navigationIcon = 'heroicon-o-squares-plus';
    protected static ?string $navigationLabel = 'Project Teams';
    protected static ?string $modelLabel = 'Project Team';
    protected static ?string $pluralModelLabel = 'Project Teams';
    protected static ?int $navigationSort = 5;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Project Identity & Scope')
                    ->description('Specify project name, domain track, and deliverables.')
                    ->schema([
                        Forms\Components\Grid::make(3)->schema([
                            Forms\Components\TextInput::make('team_name')
                                ->label('Project Title / Squad Name')
                                ->required()
                                ->maxLength(255)
                                ->columnSpan(2),

                            Forms\Components\TextInput::make('track')
                                ->label('Domain Track')
                                ->placeholder('e.g. Full Stack, Engineering, Product & Design')
                                ->default('Web Development')
                                ->required(),
                        ]),

                        Forms\Components\Grid::make(2)->schema([
                            Forms\Components\Select::make('status')
                                ->label('Project Health / Status')
                                ->options([
                                    'on_track' => 'On Track',
                                    'attention' => 'Attention Needed',
                                    'completed' => 'Completed',
                                ])
                                ->default('on_track')
                                ->required(),

                            Forms\Components\TextInput::make('cohort_archive_name')
                                ->label('Cohort / Archive Cycle (Optional)')
                                ->placeholder('e.g. 2025-2026 Batch, Summer 2025')
                                ->maxLength(255),
                        ]),

                        Forms\Components\RichEditor::make('project_description')
                            ->label('Project Deliverables & Summary')
                            ->placeholder('Describe objectives, architectural scope, and key deliverables...')
                            ->columnSpanFull(),

                        Forms\Components\FileUpload::make('attachment_path')
                            ->label('Project Document / Attachment (Optional)')
                            ->acceptedFileTypes([
                                'application/pdf',
                                'application/msword',
                                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                            ])
                            ->disk('public')
                            ->directory('project-teams/documents')
                            ->openable()
                            ->downloadable()
                            ->previewable()
                            ->maxSize(25600)
                            ->helperText('Upload project specifications, SRS, or brief document (.pdf, .doc, .docx). Optional.')
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Section::make('Lead Mentor & Supervision')
                    ->description('Mentor or engineering lead guiding this project team.')
                    ->schema([
                        Forms\Components\Grid::make(2)->schema([
                            Forms\Components\TextInput::make('mentor_name')
                                ->label('Lead Mentor Name')
                                ->placeholder('Mentor Name')
                                ->maxLength(255),

                            Forms\Components\TextInput::make('mentor_title')
                                ->label('Mentor Designation / Role')
                                ->placeholder('e.g. Staff Software Engineer, Principal AI Scientist')
                                ->maxLength(255),
                        ]),
                    ]),

                Forms\Components\Section::make('Assigned Interns (Project Squad)')
                    ->description('Assign individual interns to this project. A project squad can have any single (solo), double (pair), triple (trio), or group of interns (1 to N), independent of batch timing.')
                    ->extraAttributes([
                        'style' => 'overflow: visible !important; position: relative !important; z-index: 25;',
                    ])
                    ->schema([
                        Forms\Components\Select::make('interns')
                            ->label('Squad Members')
                            ->multiple()
                            ->relationship(
                                name: 'interns',
                                titleAttribute: 'name',
                                modifyQueryUsing: function (Builder $query, $record) {
                                    return $query->where('is_active', true)
                                        ->where(function ($q) use ($record) {
                                            $validTeamIds = InternTeam::pluck('id')->toArray();
                                            $q->whereNull('intern_team_id')
                                                ->orWhereNotIn('intern_team_id', $validTeamIds);
                                            if ($record) {
                                                $q->orWhere('intern_team_id', $record->id);
                                            }
                                        });
                                }
                            )
                            ->getOptionLabelFromRecordUsing(function ($record) {
                                $code = $record->intern_code ? " ({$record->intern_code})" : "";
                                $college = $record->college ? " - {$record->college}" : "";
                                return "{$record->name}{$code}{$college}";
                            })
                            ->preload()
                            ->searchable()
                            ->required()
                            ->extraAttributes([
                                'style' => 'position: relative; z-index: 30;',
                            ]),
                    ]),

                Forms\Components\Section::make('Intern Modules (Optional)')
                    ->description('Optionally assign specific modules or deliverables to interns in this team. This is completely optional and can be updated anytime.')
                    ->visible(fn (string $operation): bool => $operation === 'edit')
                    ->collapsible()
                    ->schema([
                        Forms\Components\Repeater::make('modules')
                            ->relationship('modules')
                            ->label('Assigned Modules (Optional)')
                            ->addActionLabel('+ Assign Module to Intern')
                            ->collapsible()
                            ->defaultItems(0)
                            ->itemLabel(function (array $state): ?string {
                                if (empty($state['intern_id'])) return null;
                                $intern = \App\Models\InternManagement\Intern::find($state['intern_id']);
                                $name = $intern?->name ?? 'Intern';
                                $module = !empty($state['module_name']) ? $state['module_name'] : 'Module';
                                return "{$name} — {$module}";
                            })
                            ->schema([
                                Forms\Components\Grid::make(3)->schema([
                                    Forms\Components\Select::make('intern_id')
                                        ->label('Team Member / Intern')
                                        ->options(function (Forms\Get $get, $record, $livewire) {
                                            $team = ($record instanceof InternTeam) ? $record : ($record?->team ?? ($livewire->record ?? null));
                                            $selectedInternIds = $get('../../interns');

                                            $query = Intern::where('is_active', true);
                                            if (!empty($selectedInternIds) && is_array($selectedInternIds)) {
                                                $query->whereIn('id', $selectedInternIds);
                                            } elseif ($team instanceof InternTeam) {
                                                $query->where('intern_team_id', $team->id);
                                            }

                                            return $query->orderBy('name')
                                                ->get()
                                                ->mapWithKeys(function ($i) {
                                                    $code = $i->intern_code ? " ({$i->intern_code})" : "";
                                                    return [$i->id => "{$i->name}{$code}"];
                                                });
                                        })
                                        ->searchable()
                                        ->nullable()
                                        ->columnSpan(1),

                                    Forms\Components\TextInput::make('module_name')
                                        ->label('Module / Feature Area (Optional)')
                                        ->placeholder('e.g. Authentication, Payment Gateway')
                                        ->nullable()
                                        ->maxLength(255)
                                        ->columnSpan(1),

                                    Forms\Components\Select::make('status')
                                        ->label('Module Status (Optional)')
                                        ->options(\App\Models\InternManagement\ProjectModule::STATUS_OPTIONS)
                                        ->default('in_progress')
                                        ->nullable()
                                        ->columnSpan(1),

                                    Forms\Components\Textarea::make('description')
                                        ->label('Module Deliverables / Notes (Optional)')
                                        ->placeholder('Key deliverables, APIs, pages, or tasks for this intern...')
                                        ->rows(2)
                                        ->nullable()
                                        ->columnSpanFull(),

                                    Forms\Components\FileUpload::make('attachment_path')
                                        ->label('Module Attachment (Optional)')
                                        ->acceptedFileTypes([
                                            'application/pdf',
                                            'application/msword',
                                            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                                        ])
                                        ->disk('public')
                                        ->directory('project-modules/documents')
                                        ->openable()
                                        ->downloadable()
                                        ->previewable()
                                        ->maxSize(25600)
                                        ->helperText('Optional module task or specification file (.pdf, .doc, .docx).')
                                        ->columnSpanFull(),
                                ]),
                            ]),
                    ]),

                
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->poll('15s')
            ->contentGrid([
                'sm' => 1,
                'md' => 1,
                'lg' => 2,
                'xl' => 2,
                '2xl' => 3,
            ])
            ->columns([
                Tables\Columns\Layout\View::make('filament.intern-management.project-team-card')
                    ->components([
                        Tables\Columns\TextColumn::make('team_name')->searchable(),
                        Tables\Columns\TextColumn::make('track')->searchable(),
                        Tables\Columns\TextColumn::make('mentor_name')->searchable(),
                        Tables\Columns\TextColumn::make('cohort_archive_name')->searchable(),
                    ]),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('track')
                    ->label('Domain Track')
                    ->options([
                        'Full Stack' => 'Full Stack',
                        'Engineering' => 'Engineering',
                        'Product & Design' => 'Product & Design',
                        'AI Research' => 'AI Research',
                        'Cloud & DevOps' => 'Cloud & DevOps',
                    ]),

                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'on_track' => 'On Track',
                        'attention' => 'Attention Needed',
                        'completed' => 'Completed',
                    ])
                    ->label('Project Status'),

                Tables\Filters\SelectFilter::make('cohort_archive_name')
                    ->label('Archive Cycle')
                    ->options(function () {
                        return InternTeam::whereNotNull('cohort_archive_name')
                            ->where('cohort_archive_name', '!=', '')
                            ->distinct()
                            ->pluck('cohort_archive_name', 'cohort_archive_name')
                            ->toArray();
                    }),

                Tables\Filters\TernaryFilter::make('is_archived')
                    ->label('Archive Status')
                    ->placeholder('Active Projects')
                    ->trueLabel('Archived Projects Only')
                    ->falseLabel('Active Projects Only'),
            ])
            ->recordUrl(fn (InternTeam $record): string => Pages\EditInternTeam::getUrl(['record' => $record]))
            ->actions([])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['interns', 'batch', 'modules.intern']); // Pre-loads batch info to avoid extra queries
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInternTeams::route('/'),
            'create' => Pages\CreateInternTeam::route('/create'),
            'edit' => Pages\EditInternTeam::route('/{record}/edit'),
        ];
    }
}
