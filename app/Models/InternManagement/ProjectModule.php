<?php

namespace App\Models\InternManagement;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectModule extends Model
{
    protected $fillable = [
        'intern_team_id',
        'intern_id',
        'module_name',
        'description',
        'attachment_path',
        'role',
        'status',
    ];

    public const STATUS_OPTIONS = [
        'pending'     => 'Pending',
        'in_progress' => 'In Progress',
        'completed'   => 'Completed',
    ];

    public const ROLE_SUGGESTIONS = [
        'Frontend'         => 'Frontend Developer',
        'Backend'          => 'Backend Developer',
        'Full Stack'       => 'Full Stack Developer',
        'API & Database'   => 'API & Database Specialist',
        'UI/UX'            => 'UI/UX Designer',
        'Quality Analyst'  => 'Quality Analyst / Tester',
        'Team Lead'        => 'Team Lead',
    ];

    public function team(): BelongsTo
    {
        return $this->belongsTo(InternTeam::class, 'intern_team_id');
    }

    public function intern(): BelongsTo
    {
        return $this->belongsTo(Intern::class, 'intern_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_OPTIONS[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }
}
