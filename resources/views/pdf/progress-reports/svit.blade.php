<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>{{ $report->title }} - SVIT Internship Logbook</title>
<style>
    @page {
        margin: 14mm 12mm 14mm 12mm;
    }

    body {
        font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif;
        font-size: 10px;
        line-height: 1.3;
        color: #000;
        margin: 0;
        padding: 0;
        background: #fff;
    }

    .main-content {
        position: relative;
    }

    /* ── College Top Header (Matching Word Header) ── */
    .svit-top-header {
        text-align: center;
        color: #555;
        font-family: Georgia, 'Times New Roman', serif;
        margin-bottom: 14px;
        line-height: 1.35;
    }

    .svit-top-header .inst-name {
        font-size: 12.5px;
        font-weight: bold;
    }

    .svit-top-header .univ-name {
        font-size: 11.5px;
        font-weight: normal;
    }

    .svit-top-header .doc-subtitle {
        font-size: 12.5px;
        font-weight: bold;
        margin-top: 2px;
    }

    /* ── Subject Code Header ── */
    .subject-header-box {
        margin-top: 8px;
        margin-bottom: 10px;
    }

    .subject-code-row {
        font-size: 13.5px;
        font-weight: bold;
        color: #000;
        font-family: Georgia, 'Times New Roman', serif;
    }

    /* ── Page 1 Cover Meta Table (Full-Page Proportion) ── */
    .cover-meta-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12.5px;
        background: transparent;
        table-layout: fixed;
    }

    .cover-meta-table td {
        border: 1.2px solid #000;
        padding: 12px 10px;
        vertical-align: middle;
        color: #000;
        line-height: 1.45;
    }

    .cover-meta-table td.label-cell {
        font-weight: bold;
        font-family: Georgia, 'Times New Roman', serif;
        width: 24%;
        font-size: 12.5px;
    }

    .cover-meta-table td.val-cell {
        font-weight: normal;
        font-size: 12.5px;
        word-wrap: break-word;
    }

    .cover-meta-table tr.row-std td {
        height: 44px;
    }

    .cover-meta-table tr.row-project td {
        height: 58px;
    }

    .cover-meta-table tr.row-company td {
        height: 92px;
    }

    .cover-meta-table tr.row-tools td {
        height: 72px;
    }

    .cover-meta-table tr.row-guide td {
        height: 215px;
        vertical-align: top;
    }

    .cover-meta-table tr.row-guide td.label-cell {
        vertical-align: middle;
    }

    .guide-sig-box {
        text-align: center;
        padding-top: 10px;
    }

    .guide-sig-name {
        font-size: 13px;
        font-weight: bold;
        color: #000;
        min-height: 22px;
        margin-bottom: 118px;
    }

    .guide-sig-line {
        border-top: 1.2px solid #000;
        width: 82%;
        margin: 0 auto 6px auto;
    }

    .guide-sig-caption {
        font-size: 12px;
        font-weight: bold;
        font-family: Georgia, 'Times New Roman', serif;
        color: #000;
    }

    /* ── Daily Logbook Table ── */
    .log-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 11.5px;
        margin-bottom: 10px;
        background: transparent;
        page-break-inside: auto;
    }

    .log-table th {
        background: #fff;
        color: #000;
        font-size: 11px;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.02em;
        padding: 6px 4px;
        border: 1px solid #000;
        text-align: center;
    }

    .log-table td {
        padding: 5px 5px;
        border: 1px solid #000;
        vertical-align: middle;
        font-size: 11px;
        line-height: 1.25;
        color: #000;
        background: transparent;
    }

    .log-table td.task-cell {
        white-space: pre-line;
        word-wrap: break-word;
        overflow-wrap: break-word;
    }

    .log-table tr {
        page-break-inside: avoid;
    }

    .signature-area {
        min-height: 28px;
        text-align: center;
    }

    .page-break {
        page-break-after: always;
    }
</style>
</head>
<body>

<main class="main-content">
@php
    $resolvedMode = $svitPageMode ?? ($report->svit_page_mode ?? 'both');
    if (!in_array($resolvedMode, ['both', 'logs_only', 'cover_only'], true)) {
        $resolvedMode = 'both';
    }
    $showCover = in_array($resolvedMode, ['both', 'cover_only'], true);
    $showLogs  = in_array($resolvedMode, ['both', 'logs_only'], true);
@endphp

@foreach ($reportInterns as $repIntern)
    @php
        $intern = $repIntern->intern;
        $dailyLogs = $repIntern->daily_logbooks;

        // Intern metadata
        $internName = $intern?->name ?: ($intern?->offerletter?->name ?? 'Intern');
        $rollNo = $intern?->roll_no ?: ($intern?->application?->year ?: '—');
        $projectTitle = $intern?->assigned_project_name ?: ($intern?->team?->team_name ?: ($intern?->project_name ?: 'Web & Enterprise Software Development'));
        $toolsTech = $intern?->skills ?: ($intern?->application?->skills ?: ($intern?->domain ?: 'PHP, Laravel, MySQL, HTML5, CSS3, JavaScript, Git'));

        $externalGuide = $intern?->external_guide_name
            ?: ($intern?->team?->mentor_name
            ?: ($report->team?->mentor_name
            ?: ($repIntern->evaluator?->name
            ?: ($report->creator?->name ?: 'Badal Jamod'))));

        $internalGuide = $intern?->internal_guide_name ?: '';

        // Dynamic Subject Code & Name Resolution (Student -> Report -> College -> Default Fallback)
        $internCollegeName = trim((string) ($intern?->college ?: ($intern?->university ?: ($report->college_name ?? ''))));
        $matchedCollegeDefault = null;
        if (filled($internCollegeName)) {
            $matchedCollege = \App\Models\ReportManagement\College::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($internCollegeName)])->first();
            $matchedCollegeDefault = $matchedCollege?->default_subject_code;
        }
        $subjectCodeName = $intern?->subject_code_name
            ?: ($report->subject_code_name
            ?: ($report->college?->default_subject_code
            ?: ($matchedCollegeDefault ?: 'US06SEBIT07 - Internship')));

        $programTitle = $intern?->degree ?: ($intern?->offerletter?->degree ?: 'B.Sc. IT Semester – 6');

        $companyAddress = 'Techstrota, 503, Sterling Centre, R C Dutt Road, near Fairfield Hotel, Alkapuri, Vadodara, Gujarat, India - 390007';
        $companyEmail   = 'info@techstrota.com';

        // Date iteration
        $weekStart = \Carbon\Carbon::parse($report->week_start_date);
        $weekEnd   = \Carbon\Carbon::parse($report->week_end_date);

        // Fallback for daily logs if not pre-loaded on relation
        if ($showLogs && (!$dailyLogs || $dailyLogs->isEmpty())) {
            $dailyLogs = \App\Models\InternManagement\DailyLogbook::where('intern_id', $intern?->id)
                ->whereBetween('date', [$weekStart->toDateString(), $weekEnd->toDateString()])
                ->orderBy('date', 'asc')
                ->get();
        }

        if ($showLogs) {
            $internAttendances = \App\Models\Attendance::where('intern_id', $intern?->id)
                ->whereBetween('date', [$weekStart->toDateString(), $weekEnd->toDateString()])
                ->get()
                ->keyBy(fn ($a) => \Carbon\Carbon::parse($a->date)->toDateString());

            $globalHolidays = \App\Models\Attendance::whereBetween('date', [$weekStart->toDateString(), $weekEnd->toDateString()])
                ->where('status', 'holiday')
                ->where(function ($q) use ($intern) {
                    $q->where('intern_id', $intern?->id)->orWhereNull('intern_id');
                })
                ->get()
                ->keyBy(fn ($a) => \Carbon\Carbon::parse($a->date)->toDateString());

            $curr = $weekStart->copy();
            $dates = [];
            while ($curr->lte($weekEnd)) {
                $dates[] = $curr->copy();
                $curr->addDay();
            }
        }
    @endphp

    {{-- ══════════════════════════════════════════════════════════════════ --}}
    {{-- PAGE 1: FULL-PAGE COVER & EXTERNAL/INTERNAL GUIDE SIGNATURE SHEET  --}}
    {{-- ══════════════════════════════════════════════════════════════════ --}}
    @if ($showCover)
        <div>
            {{-- Institutional Header --}}
            <div class="svit-top-header">
                <div class="inst-name">Sardar Vallabhbhai Patel Institute of Computer Application, Vasad</div>
                <div class="univ-name">Affiliated to Sardar Patel University</div>
                <div class="doc-subtitle">{{ $programTitle }} || Internship Logbook</div>
            </div>

            {{-- Subject Code & Name Header --}}
            <div class="subject-header-box">
                <div class="subject-code-row">
                    Subject Code &amp; Name: &nbsp;<strong>{{ $subjectCodeName }}</strong>
                </div>
            </div>

            {{-- Full-Page Cover Details & Guide Signature Table --}}
            <table class="cover-meta-table">
                <tr class="row-std">
                    <td class="label-cell">Student Name</td>
                    <td class="val-cell" colspan="3" style="font-weight: bold; font-size: 13.5px;">
                        {{ strtoupper($internName) }}
                    </td>
                </tr>
                <tr class="row-std">
                    <td class="label-cell">Roll Number</td>
                    <td class="val-cell" colspan="3">
                        {{ $rollNo }}
                    </td>
                </tr>
                <tr class="row-project">
                    <td class="label-cell">Project Title</td>
                    <td class="val-cell" colspan="3">
                        {{ $projectTitle }}
                    </td>
                </tr>
                <tr class="row-company">
                    <td class="label-cell">Company Name &amp; Address</td>
                    <td class="val-cell" style="width: 38%;">
                        {{ $companyAddress }}
                    </td>
                    <td class="label-cell" style="width: 17%;">Company’s Email ID:</td>
                    <td class="val-cell" style="width: 21%;">
                        {{ $companyEmail }}
                    </td>
                </tr>
                <tr class="row-tools">
                    <td class="label-cell">Tools &amp; Technology</td>
                    <td class="val-cell" colspan="3">
                        {{ $toolsTech }}
                    </td>
                </tr>
                <tr class="row-guide">
                    <td class="label-cell">Guide Name</td>
                    <td class="val-cell" colspan="3" style="padding: 0;">
                        <table style="width: 100%; border-collapse: collapse; table-layout: fixed;">
                            <tr>
                                <td style="width: 50%; border: none; border-right: 1.2px solid #000; padding: 14px 12px; height: 205px; vertical-align: top;">
                                    <div class="guide-sig-box">
                                        <div class="guide-sig-name">{{ $externalGuide }}</div>
                                        <div class="guide-sig-line"></div>
                                        <div class="guide-sig-caption">External Guide Name and Sign</div>
                                    </div>
                                </td>
                                <td style="width: 50%; border: none; padding: 14px 12px; height: 205px; vertical-align: top;">
                                    <div class="guide-sig-box">
                                        <div class="guide-sig-name">{{ $internalGuide ?: ' ' }}</div>
                                        <div class="guide-sig-line"></div>
                                        <div class="guide-sig-caption">Internal Guide Name and Sign</div>
                                    </div>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </div>

        @if ($showLogs)
            <div class="page-break"></div>
        @endif
    @endif

    {{-- ══════════════════════════════════════════════════════════════════ --}}
    {{-- PAGE 2+: DAILY LOGBOOK ENTRIES TABLE                               --}}
    {{-- ══════════════════════════════════════════════════════════════════ --}}
    @if ($showLogs)
        <div>
            {{-- Institutional Header on Daily Logs Pages --}}
            <div class="svit-top-header" style="margin-bottom: 12px;">
                <div class="inst-name">Sardar Vallabhbhai Patel Institute of Computer Application, Vasad</div>
                <div class="univ-name">Affiliated to Sardar Patel University</div>
                <div class="doc-subtitle">{{ $programTitle }} || Internship Logbook</div>
            </div>

            {{-- Daily Logbook Table --}}
            <table class="log-table">
                <thead>
                    <tr>
                        <th style="width: 6%;">Sr no.</th>
                        <th style="width: 11%;">Date</th>
                        <th style="width: 39%;">Task Allocation</th>
                        <th style="width: 14%;">Remarks by guide</th>
                        <th style="width: 10%;">Student’s Signature</th>
                        <th style="width: 10%;">Signature<br>(Ext. Guide)</th>
                        <th style="width: 10%;">Signature<br>(Int. Guide)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($dates as $dayIdx => $d)
                        @php
                            $dStr = $d->toDateString();
                            $att = $internAttendances->get($dStr);
                            $hol = $globalHolidays->get($dStr);
                            $log = $dailyLogs->first(fn ($l) => \Carbon\Carbon::parse($l->date)->toDateString() === $dStr);

                            $status = 'unmarked';
                            $holidayNote = null;
                            if ($att) {
                                $status = strtolower($att->status);
                                $holidayNote = $att->note;
                            } elseif ($hol) {
                                $status = 'holiday';
                                $holidayNote = $hol->note;
                            } elseif ($d->isSunday()) {
                                $status = 'week_off';
                            }

                            if ($status === 'absent') {
                                $taskText = 'Absent';
                                $guideRemarks = 'Absent';
                            } elseif ($log) {
                                $tasksDone = filled($log->tasks_completed) ? trim(strip_tags((string) $log->tasks_completed)) : '';
                                $titleText = (filled($log->title) && trim($log->title) !== 'Tasks & Development') ? trim($log->title) : '';

                                if ($tasksDone !== '' && $titleText !== '') {
                                    $taskText = $titleText . "\n" . $tasksDone;
                                } elseif ($tasksDone !== '') {
                                    $taskText = $tasksDone;
                                } elseif ($titleText !== '') {
                                    $taskText = $titleText;
                                } else {
                                    $taskText = 'Project sprint tasks completed.';
                                }

                                if ($status === 'late') {
                                    $dur = ($att && $att->late_minutes > 0) ? " (Late by {$att->formatted_late_duration})" : '';
                                    $taskText .= "\n• [Late Arrival{$dur}]";
                                }

                                if (filled($log->supervisor_remarks)) {
                                    $guideRemarks = $log->supervisor_remarks;
                                } elseif ($status === 'late') {
                                    $dur = ($att && $att->late_minutes > 0) ? " ({$att->formatted_late_duration})" : '';
                                    $guideRemarks = 'Late' . $dur;
                                } else {
                                    $guideRemarks = 'Good';
                                }
                            } else {
                                if ($status === 'holiday') {
                                    $taskText = 'Holiday' . ($holidayNote ? " ({$holidayNote})" : '');
                                    $guideRemarks = 'Holiday';
                                } elseif ($status === 'week_off') {
                                    $taskText = 'Scheduled Sunday Week-Off';
                                    $guideRemarks = 'Week-Off';
                                } elseif ($status === 'leave') {
                                    $taskText = 'Approved Leave';
                                    $guideRemarks = 'Leave';
                                } elseif ($status === 'late') {
                                    $dur = ($att && $att->late_minutes > 0) ? " (Late by {$att->formatted_late_duration})" : '';
                                    $taskText = 'Development & Feature Sprint Tasks' . ($dur ? "\n• [Late Arrival{$dur}]" : '');
                                    $guideRemarks = 'Late' . $dur;
                                } else {
                                    $taskText = 'Development & Feature Sprint Tasks';
                                    $guideRemarks = 'Good';
                                }
                            }
                        @endphp
                        <tr>
                            <td style="text-align: center; font-weight: bold;">{{ $dayIdx + 1 }}</td>
                            <td style="text-align: center;">{{ $d->format('d/m/Y') }}</td>
                            <td class="task-cell">{{ trim($taskText) }}</td>
                            <td style="text-align: center;">{{ $guideRemarks }}</td>
                            <td class="signature-area"></td>
                            <td class="signature-area"></td>
                            <td class="signature-area"></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if (! $loop->last && ! ($isSingle ?? false))
        <div class="page-break"></div>
    @endif
@endforeach
</main>

</body>
</html>
