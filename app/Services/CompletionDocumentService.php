<?php

namespace App\Services;

use App\Models\InternManagement\CompletionCertificate;
use App\Models\InternManagement\CompletionLetter;
use App\Models\InternManagement\Intern;
use Illuminate\Support\Str;

class CompletionDocumentService
{
    /**
     * Generate or update a Completion Certificate for an intern.
     * Snapshots all intern identity + date fields at generation time.
     * Syncs cert_ref_id, cert_token, project_name, grade, issuing_date back to intern.
     */
    public function generateCertificate(Intern $intern, array $data, string $generatedBy = ''): CompletionCertificate
    {
        $code = $intern->intern_code ?: ('INT-' . str_pad((string) $intern->id, 3, '0', STR_PAD_LEFT));
        $certRefId = filled($data['cert_ref_id'] ?? null)
            ? trim((string) $data['cert_ref_id'])
            : ($intern->cert_ref_id ?: ('CERT-' . $code));
        $token = $intern->cert_token ?: Str::random(64);

        $internName = filled($data['intern_name'] ?? null)
            ? trim((string) $data['intern_name'])
            : ($intern->name ?: ($intern->offerletter?->name ?? $intern->application?->name));

        $grade = array_key_exists('grade', $data)
            ? trim((string) ($data['grade'] ?? ''))
            : ($intern->getLatestEvaluationGrade() ?: ($intern->grade ?: 'A'));

        $cert = CompletionCertificate::updateOrCreate(
            ['intern_id' => $intern->id],
            [
                'cert_ref_id'     => $certRefId,
                'cert_token'      => $token,

                // Intern identity snapshot
                'intern_name'     => $internName,
                'intern_code'     => $code,
                'internship_role' => $data['internship_role'] ?? ($intern->internship_role ?: ($intern->offerletter?->internship_role ?? 'Software Development')),

                // Dates (from form or fallback)
                'joining_date'    => !empty($data['joining_date']) ? $data['joining_date'] : ($intern->joining_date ?: $intern->offerletter?->joining_date),
                'completion_date' => !empty($data['completion_date']) ? $data['completion_date'] : ($intern->completion_date ?: $intern->offerletter?->completion_date),
                'issuing_date'    => !empty($data['issuing_date']) ? $data['issuing_date'] : now()->toDateString(),

                // Evaluation (from form)
                'project_name'    => $data['project_name'] ?? ($intern->team?->team_name ?: ($intern->project_name ?: 'Project')),
                'grade'           => $grade !== '' ? $grade : null,

                // Audit
                'generated_by'    => $generatedBy ?: (auth()->user()?->email ?? 'System Admin'),
                'generated_at'    => now(),
            ]
        );

        // Sync key fields back to intern record
        $internUpdates = [
            'cert_ref_id'  => $cert->cert_ref_id,
            'cert_token'   => $cert->cert_token,
            'project_name' => $cert->project_name,
            'grade'        => $cert->grade,
            'issuing_date' => $cert->issuing_date,
        ];

        if (!empty($data['completion_letter_template'])) {
            $internUpdates['completion_letter_template'] = $data['completion_letter_template'];
        }
        if (!empty($cert->joining_date) && empty($intern->joining_date)) {
            $internUpdates['joining_date'] = $cert->joining_date;
        }
        if (!empty($cert->completion_date) && empty($intern->completion_date)) {
            $internUpdates['completion_date'] = $cert->completion_date;
        }
        if (!empty($cert->internship_role) && empty($intern->internship_role)) {
            $internUpdates['internship_role'] = $cert->internship_role;
        }

        $intern->update($internUpdates);

        return $cert;
    }

    /**
     * Generate or update a Completion Letter for an intern.
     * Snapshots all intern identity, academic, and date fields at generation time.
     * Syncs letter_ref_id, template, and editable fields back to intern.
     */
    public function generateLetter(Intern $intern, array $data, string $generatedBy = ''): CompletionLetter
    {
        $code = $intern->intern_code ?: ('INT-' . str_pad((string) $intern->id, 3, '0', STR_PAD_LEFT));
        $letterRefId = filled($data['letter_ref_id'] ?? null)
            ? preg_replace('/^LET-/i', '', trim((string) $data['letter_ref_id']))
            : preg_replace('/^LET-/i', '', (string) ($intern->letter_ref_id ?: $code));

        $internName = filled($data['intern_name'] ?? null)
            ? trim((string) $data['intern_name'])
            : ($intern->name ?: ($intern->offerletter?->name ?? $intern->application?->name));

        $grade = array_key_exists('grade', $data)
            ? trim((string) ($data['grade'] ?? ''))
            : ($intern->getLatestEvaluationGrade() ?: ($intern->grade ?: 'A'));

        $projectDescription = array_key_exists('project_description', $data)
            ? ($data['project_description'] !== null && trim((string) $data['project_description']) !== '' ? $data['project_description'] : null)
            : ($intern->team?->project_description ?: ($intern->project_description ?: null));

        $letter = CompletionLetter::updateOrCreate(
            ['intern_id' => $intern->id],
            [
                'letter_ref_id'      => $letterRefId,
                'template'           => $data['template'] ?? ($intern->completion_letter_template ?: 'bachelors'),

                // Intern identity snapshot
                'intern_name'        => $internName,
                'intern_code'        => $code,
                'internship_role'    => $data['internship_role'] ?? ($intern->internship_role ?: ($intern->offerletter?->internship_role ?? 'Software Development')),
                'degree'             => array_key_exists('degree', $data) ? $data['degree'] : ($intern->degree ?: ($intern->offerletter?->degree ?? $intern->application?->degree)),
                'college'            => array_key_exists('college', $data) ? $data['college'] : ($intern->college ?: ($intern->offerletter?->college ?? $intern->application?->college)),
                'university'         => array_key_exists('university', $data) ? $data['university'] : ($intern->university ?: ($intern->offerletter?->university ?? $intern->college)),

                // Dates
                'joining_date'       => !empty($data['joining_date']) ? $data['joining_date'] : ($intern->joining_date ?: $intern->offerletter?->joining_date),
                'completion_date'    => !empty($data['completion_date']) ? $data['completion_date'] : ($intern->completion_date ?: $intern->offerletter?->completion_date),
                'issuing_date'       => !empty($data['issuing_date']) ? $data['issuing_date'] : now()->toDateString(),

                // Evaluation & content
                'project_name'       => $data['project_name'] ?? ($intern->team?->team_name ?: ($intern->project_name ?: 'Project')),
                'grade'              => $grade !== '' ? $grade : null,
                'project_description'=> $projectDescription,
                'working_hours'      => $data['working_hours'] ?? ($intern->working_hours ?: '42 hours per week'),

                // Audit
                'generated_by'       => $generatedBy ?: (auth()->user()?->email ?? 'System Admin'),
                'generated_at'       => now(),
            ]
        );

        // Sync key fields back to intern record
        $internUpdates = [
            'letter_ref_id'              => $letter->letter_ref_id,
            'completion_letter_template' => $letter->template,
            'project_name'               => $letter->project_name,
            'grade'                      => $letter->grade,
            'issuing_date'               => $letter->issuing_date,
            'project_description'        => $letter->project_description,
        ];
        if (!empty($letter->working_hours)) {
            $internUpdates['working_hours'] = $letter->working_hours;
        }
        if (!empty($letter->joining_date) && empty($intern->joining_date)) {
            $internUpdates['joining_date'] = $letter->joining_date;
        }
        if (!empty($letter->completion_date) && empty($intern->completion_date)) {
            $internUpdates['completion_date'] = $letter->completion_date;
        }
        if (!empty($letter->internship_role) && empty($intern->internship_role)) {
            $internUpdates['internship_role'] = $letter->internship_role;
        }
        if (!empty($letter->degree) && empty($intern->degree)) {
            $internUpdates['degree'] = $letter->degree;
        }
        if (!empty($letter->college) && empty($intern->college)) {
            $internUpdates['college'] = $letter->college;
        }
        if (!empty($letter->university) && empty($intern->university)) {
            $internUpdates['university'] = $letter->university;
        }

        $intern->update($internUpdates);

        return $letter;
    }

    /**
     * Build the default editable Project Work, Modules, Mentor, and Technologies description
     * for an intern's Completion Letter from their Project Team, assigned Modules, and Skills.
     */
    public static function buildDefaultLetterDescription(Intern $intern): string
    {
        $intern->loadMissing(['team', 'projectModules', 'offerletter', 'application']);

        $projectName = trim((string) ($intern->team?->team_name ?: ($intern->project_name ?: 'Internship')));
        $modulesText = self::formatInternModulesText($intern);
        $teamDef = trim((string) preg_replace('/\s+/', ' ', strip_tags((string) ($intern->team?->project_description ?? ''))));
        if ($teamDef !== '' && !preg_match('/[.!?]$/', $teamDef)) {
            $teamDef .= '.';
        }

        $projectSentence = "Project Work: As part of the internship, the student worked on a {$projectName} project";
        if ($modulesText !== '') {
            $projectSentence .= ", which involved developing the {$modulesText}";
        }
        $projectSentence .= '.';
        if ($teamDef !== '') {
            $projectSentence .= " {$teamDef}";
        }
        $projectSentence .= ' This real-world assignment helped the student understand client requirements, gain exposure to industry-level workflows, and apply practical development skills effectively.';

        $mentorName = trim((string) ($intern->team?->mentor_name ?: ($intern->external_guide_name ?: '')));
        $mentorLine = $mentorName !== ''
            ? "During the internship, the student worked under the guidance of {$mentorName} and was trained in the following technologies:"
            : 'During the internship, the student was trained in the following technologies:';

        $classified = self::classifyInternSkills((string) ($intern->skills ?? ''));

        $lines = [
            $projectSentence,
            $mentorLine,
            'Language: ' . implode(', ', $classified['languages']),
            'Framework: ' . implode(', ', $classified['frameworks']),
            'Library: ' . implode(', ', $classified['libraries']),
            'Tools & Technology: ' . implode(', ', $classified['tools']),
            'Extra Activity: ' . implode(', ', $classified['extra']),
        ];

        return implode("\n", array_map(fn ($line) => rtrim($line), $lines));
    }

    /**
     * Render either rich HTML or structured plain text cleanly for Completion Letter views.
     */
    public static function formatProjectDescriptionHtml(?string $description): string
    {
        $raw = trim((string) $description);
        if ($raw === '') {
            return '';
        }

        // Preserve backwards compatibility with existing HTML descriptions
        if (preg_match('/<(p|br|ul|ol|li|div|h[1-6]|table)\b/i', $raw)) {
            return $raw;
        }

        $techLabels = ['language', 'framework', 'library', 'tools & technology', 'extra activity'];
        $htmlParts = [];
        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '') {
                continue;
            }

            if (preg_match('/^([^:]{2,32}):(.*)$/', $trimmed, $matches)) {
                $label = trim($matches[1]);
                $value = trim($matches[2]);
                $lowerLabel = strtolower($label);
                $formattedValue = $value !== '' ? ' ' . self::highlightDescriptionInline(e($value)) : '';

                if (in_array($lowerLabel, $techLabels, true)) {
                    $htmlParts[] = '<div class="desc-tech-line"><strong>' . e($label) . ':</strong>'
                        . $formattedValue . '</div>';
                    continue;
                }

                $htmlParts[] = '<p class="desc-para"><strong>' . e($label) . ':</strong>'
                    . $formattedValue . '</p>';
                continue;
            }

            $htmlParts[] = '<p class="desc-para">' . self::highlightDescriptionInline(e($trimmed)) . '</p>';
        }

        return implode("\n", $htmlParts);
    }

    /**
     * Automatically bold project title, assigned modules, and mentor name (plus **bold** syntax)
     * inside escaped plain-text letter descriptions.
     */
    protected static function highlightDescriptionInline(string $escaped): string
    {
        $patterns = [
            '/\*\*(.+?)\*\*/' => '<strong>$1</strong>',
            '/(\bworked on (?:a|an|the)\s+)(.+?)(\s+project\b)/i' => '$1<strong>$2</strong>$3',
            '/(\bdeveloping\s+(?:the\s+)?)(.+?)(\s+modules?\b)/i' => '$1<strong>$2</strong>$3',
            '/(\bunder the guidance of\s+)(.+?)(\s+(?:and was trained|and trained|and)\b|[,.]|$)/i' => '$1<strong>$2</strong>$3',
        ];

        foreach ($patterns as $regex => $replacement) {
            $escaped = preg_replace($regex, $replacement, $escaped) ?? $escaped;
        }

        return $escaped;
    }

    protected static function formatInternModulesText(Intern $intern): string
    {
        $modules = $intern->projectModules;
        if ($intern->intern_team_id) {
            $modules = $modules->where('intern_team_id', $intern->intern_team_id);
        }

        $items = [];
        $seen = [];
        foreach ($modules as $module) {
            $parts = preg_split('/\s*(?:,|\n|\.(?=\s))\s*/', (string) $module->module_name) ?: [];
            foreach ($parts as $part) {
                $clean = trim($part, " \t\n\r\0\x0B.");
                if ($clean === '') {
                    continue;
                }
                $key = strtolower($clean);
                if (!isset($seen[$key])) {
                    $seen[$key] = true;
                    $items[] = $clean;
                }
            }
        }

        $count = count($items);
        if ($count === 0) {
            return '';
        }
        if ($count === 1) {
            return $items[0] . ' module';
        }

        $last = array_pop($items);
        return implode(', ', $items) . ' and ' . $last . ' modules';
    }

    protected static function classifyInternSkills(string $skillsRaw): array
    {
        $buckets = [
            'languages'  => [],
            'frameworks' => [],
            'libraries'  => [],
            'tools'      => [],
            'extra'      => [],
        ];

        $map = [
            // Languages
            'html' => 'languages', 'html5' => 'languages', 'css' => 'languages', 'css3' => 'languages',
            'javascript' => 'languages', 'js' => 'languages', 'typescript' => 'languages', 'ts' => 'languages',
            'php' => 'languages', 'python' => 'languages', 'java' => 'languages', 'c' => 'languages',
            'c++' => 'languages', 'c#' => 'languages', 'vb.net' => 'languages', 'sql' => 'languages',
            'dart' => 'languages', 'kotlin' => 'languages', 'swift' => 'languages', 'ruby' => 'languages',
            'go' => 'languages', 'golang' => 'languages', 'r' => 'languages',

            // Frameworks
            'laravel' => 'frameworks', 'nextjs' => 'frameworks', 'next.js' => 'frameworks', 'next' => 'frameworks',
            'angular' => 'frameworks', 'vue' => 'frameworks', 'vue.js' => 'frameworks', 'nuxt' => 'frameworks',
            'nuxt.js' => 'frameworks', 'django' => 'frameworks', 'flask' => 'frameworks', 'fastapi' => 'frameworks',
            'express' => 'frameworks', 'express.js' => 'frameworks', 'nestjs' => 'frameworks', 'spring' => 'frameworks',
            'spring boot' => 'frameworks', 'flutter' => 'frameworks', 'react native' => 'frameworks',
            'asp.net' => 'frameworks', '.net' => 'frameworks', 'codeigniter' => 'frameworks', 'symfony' => 'frameworks',
            'svelte' => 'frameworks', 'livewire' => 'frameworks', 'filament' => 'frameworks',

            // Libraries
            'react' => 'libraries', 'react.js' => 'libraries', 'reactjs' => 'libraries',
            'react hook form' => 'libraries', 'framer motion' => 'libraries', 'framer-motion' => 'libraries',
            'redux' => 'libraries', 'zustand' => 'libraries', 'jquery' => 'libraries', 'axios' => 'libraries',
            'lodash' => 'libraries', 'material ui' => 'libraries', 'mui' => 'libraries', 'shadcn' => 'libraries',
            'chart.js' => 'libraries', 'pandas' => 'libraries', 'numpy' => 'libraries', 'three.js' => 'libraries',

            // Tools & Technology
            'git' => 'tools', 'github' => 'tools', 'gitlab' => 'tools', 'bitbucket' => 'tools',
            'tailwind' => 'tools', 'tailwindcss' => 'tools', 'tailwind css' => 'tools',
            'bootstrap' => 'tools', 'vs code' => 'tools', 'vscode' => 'tools', 'visual studio code' => 'tools',
            'figma' => 'tools', 'postman' => 'tools', 'mysql' => 'tools', 'postgresql' => 'tools',
            'mongodb' => 'tools', 'sqlite' => 'tools', 'firebase' => 'tools', 'supabase' => 'tools',
            'docker' => 'tools', 'api' => 'tools', 'api key' => 'tools', 'rest api' => 'tools',
            'node.js' => 'tools', 'nodejs' => 'tools', 'npm' => 'tools', 'composer' => 'tools',
            'vite' => 'tools', 'webpack' => 'tools', 'wordpress' => 'tools', 'canva' => 'tools',

            // Extra Activity
            'git collab' => 'extra', 'code review' => 'extra', 'agile' => 'extra', 'scrum' => 'extra',
        ];

        $tokens = preg_split('/\s*[,;\n]+\s*/', $skillsRaw) ?: [];
        foreach ($tokens as $token) {
            $clean = trim($token);
            if ($clean === '') {
                continue;
            }
            $key = strtolower($clean);
            $bucket = $map[$key] ?? 'tools';
            if (!in_array($clean, $buckets[$bucket], true)) {
                $buckets[$bucket][] = $clean;
            }
        }

        return $buckets;
    }
}
