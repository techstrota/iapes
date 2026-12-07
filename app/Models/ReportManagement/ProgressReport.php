<?php

namespace App\Models\ReportManagement;

use App\Models\InternManagement\Intern;
use App\Models\InternManagement\InternshipBatch;
use App\Models\InternManagement\InternTeam;
use App\Models\InternManagement\DailyLogbook;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProgressReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'report_type',
        'progress_report_template',
        'subject_code_name',
        'svit_page_mode',
        'week_start_date',
        'week_end_date',
        'selection_mode',
        'batch_id',
        'team_id',
        'college_name',
        'college_id',
        'evaluation_criteria',
        'created_by',
        'status',
        'is_published',
    ];

    public static function getTemplateOptions(): array
    {
        return [
            'default'    => 'Default Standard (Techstrota Official)',
            'pm_patel'   => 'P M Patel College Format',
            'svit'       => 'SVIT College Format',
        ];
    }

    public static function getReportTemplateOptions(): array
    {
        return [
            'default'    => 'Default Standard (Techstrota Official)',
            'pm_patel'   => 'P M Patel College Format',
            'svit'       => 'SVIT College Format',
            'auto'       => 'Auto-Detect by Each Intern\'s College',
        ];
    }

    /**
     * Resolves a college name to its configured template key safely.
     */
    public static function resolveCollegeTemplateKey(?string $collegeName): string
    {
        if (blank($collegeName)) {
            return 'default';
        }

        $clean = trim((string) $collegeName);
        $col = College::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($clean)])->first();

        if ($col && filled($col->progress_report_template) && $col->progress_report_template !== 'default') {
            return $col->progress_report_template;
        }

        if (stripos($clean, 'svit') !== false || stripos($clean, 'vasad') !== false || stripos($clean, 'sardar vallabhbhai') !== false) {
            return 'svit';
        }

        if (preg_match('/p\.?\s*m\.?\s*patel/i', $clean)) {
            return 'pm_patel';
        }

        return 'default';
    }

    public static function getSvitPageModeOptions(): array
    {
        return [
            'both'       => 'Full Logbook (Page 1 Cover + Daily Logs)',
            'logs_only'  => 'Daily Logs Only (Skip Page 1 Cover — Recommended for Week 2+)',
            'cover_only' => 'Cover Page Only (Page 1 Details & Guide Signatures)',
        ];
    }

    public function getTemplateNameAttribute(): string
    {
        return static::getReportTemplateOptions()[$this->progress_report_template ?? 'default'] ?? 'Default Standard';
    }

    protected $casts = [
        'week_start_date'     => 'date',
        'week_end_date'       => 'date',
        'evaluation_criteria' => 'array',
        'is_published'        => 'boolean',
    ];

    public static function getDefaultEvaluationCriteria(): array
    {
        return [
            [
                'id'          => 'attendance',
                'name'        => 'Attendance',
                'description' => 'Punctuality, consistency, and regular presence throughout the internship.',
            ],
            [
                'id'          => 'discipline',
                'name'        => 'Discipline',
                'description' => 'Professional conduct, adherence to rules, and workspace ethics.',
            ],
            [
                'id'          => 'work_quality',
                'name'        => 'Work Quality',
                'description' => 'Accuracy, attention to detail, and meeting deliverable standards.',
            ],
            [
                'id'          => 'technical_skills',
                'name'        => 'Technical Skills',
                'description' => 'Domain competency, code/design quality, and problem-solving capability.',
            ],
            [
                'id'          => 'communication',
                'name'        => 'Communication',
                'description' => 'Responsiveness, clarity in standups, and regular reporting.',
            ],
            [
                'id'          => 'teamwork',
                'name'        => 'Teamwork',
                'description' => 'Collaboration with team members, positive attitude, and squad contribution.',
            ],
        ];
    }

    public function isMonthly(): bool
    {
        return $this->report_type === 'monthly';
    }

    public function isPublished(): bool
    {
        return (bool) $this->is_published;
    }

    public function publishedInternsCount(): int
    {
        return $this->reportInterns()->where('is_visible_to_intern', true)->count();
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(InternshipBatch::class, 'batch_id');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(InternTeam::class, 'team_id');
    }

    public function college(): BelongsTo
    {
        return $this->belongsTo(College::class, 'college_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reportInterns(): HasMany
    {
        return $this->hasMany(ProgressReportIntern::class, 'progress_report_id')
            ->whereHas('intern', function ($q) {
                $q->where('is_active', true)
                  ->whereNull('cohort_archive_name');
            });
    }

    public function allReportInterns(): HasMany
    {
        return $this->hasMany(ProgressReportIntern::class, 'progress_report_id');
    }

    public function interns(): BelongsToMany
    {
        return $this->belongsToMany(Intern::class, 'progress_report_interns')
            ->where('interns.is_active', true)
            ->whereNull('interns.cohort_archive_name')
            ->withPivot(['weekly_summary', 'supervisor_remarks', 'is_evaluated', 'evaluated_at', 'evaluated_by'])
            ->withTimestamps();
    }

    public function getTotalInternsCountAttribute(): int
    {
        return $this->reportInterns()->count();
    }

    public function getEvaluatedCountAttribute(): int
    {
        return $this->reportInterns()->where('is_evaluated', true)->count();
    }

    public function getPendingCountAttribute(): int
    {
        return $this->reportInterns()->where('is_evaluated', false)->count();
    }

    public function getFormattedDateRangeAttribute(): string
    {
        if (!$this->week_start_date || !$this->week_end_date) {
            return '';
        }

        return Carbon::parse($this->week_start_date)->format('d M Y') . ' — ' . Carbon::parse($this->week_end_date)->format('d M Y');
    }

    public function getTotalDailyLogsCountAttribute(): int
    {
        $internIds = $this->reportInterns()->pluck('intern_id')->toArray();
        if (empty($internIds) || !$this->week_start_date || !$this->week_end_date) {
            return 0;
        }

        return DailyLogbook::whereIn('intern_id', $internIds)
            ->whereBetween('date', [$this->week_start_date->toDateString(), $this->week_end_date->toDateString()])
            ->count();
    }
}
