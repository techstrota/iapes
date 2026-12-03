<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CollegeResource\Pages;
use App\Models\ReportManagement\College;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Components\{TextInput, Section, Grid};
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\{TextColumn};

class CollegeResource extends Resource
{
    protected static ?string $model = College::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-library';
    protected static ?string $navigationLabel = 'Marks Evaluation';
    protected static ?string $navigationGroup = 'Academic Management';
    protected static ?int $navigationSort = 22;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Section::make('College Information')
                ->description('Specify college details.')
                ->schema([
                    TextInput::make('name')
                        ->label('College / Institution Name')
                        ->required()
                        ->maxLength(255)
                        ->placeholder('e.g. Silver Oak College of Engineering & Technology')
                        ->rules([
                            fn (?College $record) => function (string $attribute, $value, \Closure $fail) use ($record) {
                                $clean = trim(preg_replace('/\s+/', ' ', (string) $value));
                                $query = College::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($clean)]);
                                if ($record) {
                                    $query->where('id', '!=', $record->id);
                                }
                                if ($query->exists()) {
                                    $fail('A college with this name already exists (case-insensitive duplicate).');
                                }
                            },
                        ])
                        ->columnSpanFull(),

                    TextInput::make('university_name')
                        ->label('Affiliated University (Optional)')
                        ->nullable()
                        ->maxLength(255)
                        ->placeholder('e.g. Gujarat Technological University (GTU) — Leave blank if Autonomous/Direct')
                        ->columnSpanFull(),

                    Forms\Components\Textarea::make('address')
                        ->label('Address (Optional)')
                        ->nullable()
                        ->rows(3)
                        ->placeholder('e.g. Gota, Ahmedabad, Gujarat 382481')
                        ->columnSpanFull(),

                    Forms\Components\Select::make('progress_report_template')
                        ->label('Default Progress Report Template Design')
                        ->options(\App\Models\ReportManagement\ProgressReport::getTemplateOptions())
                        ->default('default')
                        ->required()
                        ->native(false)
                        ->live()
                        ->helperText('All progress reports generated for interns of this college will use this layout design.')
                        ->columnSpanFull(),

                    TextInput::make('default_subject_code')
                        ->label('Default Subject Code & Name (Optional)')
                        ->nullable()
                        ->maxLength(255)
                        ->placeholder('e.g. US06SEBIT07 - Internship')
                        ->visible(fn (Forms\Get $get) => $get('progress_report_template') === 'svit')
                        ->helperText('Used in SVIT Logbook reports (update once per academic year/semester; can still be overridden per report or student).')
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('College Profile')
                    ->icon('heroicon-o-building-library')
                    ->schema([
                        Infolists\Components\Grid::make(3)->schema([
                            Infolists\Components\TextEntry::make('name')
                                ->label('College / Institution')
                                ->weight('bold')
                                ->size(Infolists\Components\TextEntry\TextEntrySize::Large),

                            Infolists\Components\TextEntry::make('university_name')
                                ->label('Affiliated University')
                                ->placeholder('Autonomous / Direct Campus'),

                            Infolists\Components\TextEntry::make('address')
                                ->label('Address')
                                ->placeholder('—'),

                            Infolists\Components\TextEntry::make('default_subject_code')
                                ->label('Default Subject Code & Name')
                                ->visible(fn (College $record) => $record->progress_report_template === 'svit' || filled($record->default_subject_code))
                                ->placeholder('Not Set'),
                        ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name', 'asc')
            ->columns([
                TextColumn::make('name')
                    ->label('College / Institution Name')
                    ->searchable()
                    ->weight('bold')
                    ->color('primary'),

                TextColumn::make('university_name')
                    ->label('Affiliated University')
                    ->searchable()
                    ->badge()
                    ->color('purple')
                    ->placeholder('Autonomous Campus'),

                TextColumn::make('progress_report_template')
                    ->label('Report Template')
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'pm_patel'   => 'P M Patel',
                        'svit'       => 'SVIT Format',
                        'template_a' => 'Format A (GTU)',
                        'template_b' => 'Format B (Academic)',
                        default      => 'Default Standard',
                    })
                    ->color(fn ($state) => match ($state) {
                        'pm_patel'   => 'success',
                        'svit'       => 'info',
                        'template_a' => 'warning',
                        'template_b' => 'purple',
                        default      => 'gray',
                    }),

                TextColumn::make('address')
                    ->label('Address')
                    ->searchable()
                    ->limit(50)
                    ->placeholder('—'),

                TextColumn::make('evaluations_count')
                    ->counts('evaluations')
                    ->label('Batches')
                    ->badge()
                    ->color('success'),
            ])
            ->actions([
                Tables\Actions\Action::make('create_batch')
                    ->label('New Batch')
                    ->icon('heroicon-m-plus-circle')
                    ->color('primary')
                    ->url(fn (College $record) => CollegeEvaluationResource::getUrl('create', ['college_id' => $record->id])),

                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return parent::getEloquentQuery()->withCount('evaluations');
    }

    public static function getRelations(): array
    {
        return [
            CollegeResource\RelationManagers\EvaluationsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListColleges::route('/'),
            'create' => Pages\CreateCollege::route('/create'),
            'view'   => Pages\ViewCollege::route('/{record}'),
            'edit'   => Pages\EditCollege::route('/{record}/edit'),
        ];
    }
}
