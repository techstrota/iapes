<?php

namespace App\Models\ReportManagement;

use App\Models\InternManagement\Intern;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class College extends Model
{
    use HasFactory;

    protected $table = 'colleges';

    protected $fillable = [
        'name',
        'university_name',
        'address',
        'progress_report_template',
        'default_subject_code',
    ];

    /**
     * Common acronyms that should remain uppercase in college names.
     */
    protected static array $commonAcronyms = [
        'GTU', 'SVIT', 'MBIT', 'SPU', 'IIT', 'NIT', 'BVM', 'CHARUSAT', 'MSU',
        'DAIICT', 'VGEC', 'LDCE', 'ADIT', 'GCET', 'PDPU', 'PDEU', 'Nirma', 'LJ',
        'SAL', 'ITM', 'PIET', 'PARUL', 'SCET', 'CKPCET', 'GEC', 'Government',
    ];

    /**
     * Minor words that should stay lowercase unless at the beginning.
     */
    protected static array $minorWords = [
        'of', 'and', 'in', 'for', 'the', '&', 'at', 'on', 'to', 'de',
    ];

    /**
     * Formats a raw college name string into clean Title Case while preserving acronyms.
     */
    public static function formatTitleCase(?string $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        $clean = trim(preg_replace('/\s+/', ' ', (string) $value));
        if ($clean === '') {
            return null;
        }

        $words = explode(' ', $clean);
        $acronymsUpper = array_map('strtoupper', static::$commonAcronyms);
        $acronymsMap   = array_combine(array_map('strtolower', static::$commonAcronyms), static::$commonAcronyms);

        $formatted = [];
        foreach ($words as $idx => $word) {
            $lowerWord = mb_strtolower($word);

            // Handle punctuated acronyms like P.M. or P.M.Patel or S.V.I.T.
            if (preg_match('/^[a-z]\.([a-z]\.)+/i', $word)) {
                $formatted[] = mb_strtoupper($word);
                continue;
            }

            if (isset($acronymsMap[$lowerWord])) {
                $formatted[] = $acronymsMap[$lowerWord];
            } elseif ($idx > 0 && in_array($lowerWord, static::$minorWords, true)) {
                $formatted[] = $lowerWord;
            } else {
                $formatted[] = mb_convert_case($word, MB_CASE_TITLE, 'UTF-8');
            }
        }

        return implode(' ', $formatted);
    }

    /**
     * Resolves a raw college name against existing database records (case-insensitively).
     * If an existing college matches (e.g. "Shree P.M.Patel..."), returns that canonical name.
     * Otherwise, formats it to clean Title Case.
     */
    public static function normalizeName(?string $name): ?string
    {
        if (blank($name)) {
            return null;
        }

        $clean = trim(preg_replace('/\s+/', ' ', (string) $name));
        if ($clean === '') {
            return null;
        }

        $lower = mb_strtolower($clean);

        // 1. Exact case-insensitive match from colleges table
        $existing = static::whereRaw('LOWER(TRIM(name)) = ?', [$lower])->first();
        if ($existing) {
            return $existing->name;
        }

        // 2. Also check if stripped of dots/spaces matches (e.g. "P.M. Patel" vs "P M Patel")
        $normalizedInputKey = str_replace(['.', ' '], '', $lower);
        $candidate = static::all(['id', 'name'])->first(function ($c) use ($normalizedInputKey) {
            return str_replace(['.', ' '], '', mb_strtolower(trim($c->name))) === $normalizedInputKey;
        });

        if ($candidate) {
            return $candidate->name;
        }

        // 3. Fallback: Title Case format
        return static::formatTitleCase($clean);
    }

    /**
     * Finds an existing college case-insensitively or creates a new canonical entry.
     */
    public static function findOrCreateCanonical(string $name, ?string $university = null): ?static
    {
        $clean = trim(preg_replace('/\s+/', ' ', $name));
        if ($clean === '') {
            return null;
        }

        $lower = mb_strtolower($clean);
        $existing = static::whereRaw('LOWER(TRIM(name)) = ?', [$lower])->first();

        if (! $existing) {
            // Check without dots/spaces
            $normalizedInputKey = str_replace(['.', ' '], '', $lower);
            $existing = static::all()->first(function ($c) use ($normalizedInputKey) {
                return str_replace(['.', ' '], '', mb_strtolower(trim($c->name))) === $normalizedInputKey;
            });
        }

        $univ = filled($university) ? trim((string) $university) : null;

        if ($existing) {
            if (blank($existing->university_name) && filled($univ)) {
                $existing->update(['university_name' => $univ]);
            }
            return $existing;
        }

        $canonicalName = static::formatTitleCase($clean);

        return static::create([
            'name'            => $canonicalName,
            'university_name' => $univ,
        ]);
    }

    public function setNameAttribute($value): void
    {
        $this->attributes['name'] = static::formatTitleCase($value);
    }

    public function setUniversityNameAttribute($value): void
    {
        $this->attributes['university_name'] = filled($value) ? trim(preg_replace('/\s+/', ' ', (string) $value)) : null;
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(CollegeEvaluation::class, 'college_id')->orderBy('created_at', 'desc');
    }

    public function activeEvaluations(): HasMany
    {
        return $this->hasMany(CollegeEvaluation::class, 'college_id')->where('is_archived', false)->orderBy('created_at', 'desc');
    }

    public function archivedEvaluations(): HasMany
    {
        return $this->hasMany(CollegeEvaluation::class, 'college_id')->where('is_archived', true)->orderBy('created_at', 'desc');
    }

    /**
     * Resolves all interns registered under this college name.
     */
    public function getInternsAttribute()
    {
        $name = trim((string) $this->name);
        if ($name === '') {
            return collect();
        }
        return Intern::where(function ($q) use ($name) {
            $q->whereRaw('LOWER(TRIM(college)) = ?', [strtolower($name)])
              ->orWhere('college', 'LIKE', '%' . $name . '%');
        })->get();
    }

    public function getInternsCountAttribute(): int
    {
        $name = trim((string) $this->name);
        if ($name === '') {
            return 0;
        }
        return Intern::where(function ($q) use ($name) {
            $q->whereRaw('LOWER(TRIM(college)) = ?', [strtolower($name)])
              ->orWhere('college', 'LIKE', '%' . $name . '%');
        })->count();
    }

    public function getActiveInternsCountAttribute(): int
    {
        $name = trim((string) $this->name);
        if ($name === '') {
            return 0;
        }
        return Intern::active()
            ->where(function ($q) use ($name) {
                $q->whereRaw('LOWER(TRIM(college)) = ?', [strtolower($name)])
                  ->orWhere('college', 'LIKE', '%' . $name . '%');
            })->count();
    }
}
