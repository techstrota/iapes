<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>{{ $report->title }} - Internship Logbook</title>
<style>
    @page {
        margin: 15mm 12mm 15mm 12mm;
    }

    body {
        font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
        font-size: 9px;
        line-height: 1.25;
        color: #000;
        margin: 0;
        padding: 0;
        background: #fff;
    }

    .main-content {
        position: relative;
    }

    /* ── Main Title ── */
    .report-main-title {
        font-size: 18px;
        font-weight: bold;
        text-align: center;
        color: #000;
        margin-top: 0;
        margin-bottom: 12px;
        letter-spacing: 0.02em;
    }

    /* ── Internship Details Box ── */
    .details-heading {
        font-size: 14px;
        font-weight: bold;
        color: #000;
        margin-bottom: 6px;
    }

    .details-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
        margin-bottom: 14px;
    }

    .details-table td {
        padding: 2.5px 0;
        vertical-align: top;
        color: #000;
        line-height: 1.3;
    }

    .details-table td.label {
        font-weight: normal;
        color: #000;
        width: 24%;
        white-space: nowrap;
    }

    .details-table td.colon {
        color: #000;
        width: 3%;
        text-align: center;
    }

    .details-table td.val {
        color: #000;
        width: 73%;
    }

    /* ── Section Title ── */
    .section-title {
        font-size: 14px;
        font-weight: bold;
        color: #000;
        margin-top: 10px;
        margin-bottom: 6px;
        page-break-after: avoid;
    }

    /* ── Daily Logbook Table ── */
    .log-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12.5px;
        margin-bottom: 14px;
        page-break-inside: auto;
    }

    .log-table th {
        background: #fff;
        color: #000;
        font-size: 12px;
        font-weight: bold;
        padding: 5px 3px;
        border: 1px solid #000;
        text-align: center;
    }

    .log-table td {
        padding: 3.5px 4px;
        border: 1px solid #000;
        vertical-align: middle;
        font-size: 12px;
        line-height: 1.15;
        color: #000;
    }

    .log-table td.module-topic-cell {
        white-space: pre-line;
        word-wrap: break-word;
        overflow-wrap: break-word;
    }

    .log-table tr {
        page-break-inside: avoid;
    }

    /* ── Summary & Remarks ── */
    .eval-box {
        margin-top: 10px;
        margin-bottom: 10px;
        page-break-inside: avoid;
    }

    .eval-title {
        font-size: 13.5px;
        font-weight: bold;
        color: #000;
        margin-bottom: 4px;
    }

    .eval-content {
        font-size: 12.5px;
        color: #000;
        min-height: 22px;
        line-height: 1.35;
        padding-bottom: 4px;
    }

    /* ── Sign & Stamp Row ── */
    .signature-container {
        margin-top: 32px;
        page-break-inside: avoid;
    }

    .page-break {
        page-break-after: always;
    }
</style>
</head>
<body>

<main class="main-content">
@foreach ($reportInterns as $repIntern)
    @php
        $intern = $repIntern->intern;
        $dailyLogs = $repIntern->daily_logbooks;

        // Intern metadata
        $internName = $intern?->name ?: ($intern?->offerletter?->name ?? 'Intern');
        $rollNo = $intern?->roll_no ?: '—';
        $internCode = $intern?->intern_code ?: ('INT-' . str_pad($intern?->id ?? 0, 3, '0', STR_PAD_LEFT));
        $collegeName = $intern?->college ?: ($intern?->university ?: ($intern?->offerletter?->college ?? ''));
        $internshipDuration = $intern?->offerletter?->duration_label ?? ($intern?->batch?->duration ?? '6 Months');
        $internshipType = $intern?->offerletter?->internship_role ?? ($intern?->internship_role ?? ($intern?->domain ?? 'Full Stack Development'));
        $departmentCourse = $intern?->degree ?: ($intern?->offerletter?->degree ?: ($intern?->domain ?: 'B.C.A. / B.Sc.(IT)'));

        // Internship Period
        if ($intern?->joining_date && $intern?->completion_date) {
            $internshipPeriod = \Carbon\Carbon::parse($intern->joining_date)->format('d/m/Y') . ' to ' . \Carbon\Carbon::parse($intern->completion_date)->format('d/m/Y');
        } elseif ($intern?->offerletter?->joining_date && $intern?->offerletter?->completion_date) {
            $internshipPeriod = \Carbon\Carbon::parse($intern->offerletter->joining_date)->format('d/m/Y') . ' to ' . \Carbon\Carbon::parse($intern->offerletter->completion_date)->format('d/m/Y');
        } else {
            $internshipPeriod = \Carbon\Carbon::parse($report->week_start_date)->format('d/m/Y') . ' to ' . \Carbon\Carbon::parse($report->week_end_date)->format('d/m/Y');
        }

        // Date iteration
        $weekStart = \Carbon\Carbon::parse($report->week_start_date);
        $weekEnd   = \Carbon\Carbon::parse($report->week_end_date);

        // Fallback for daily logs if not pre-loaded on relation
        if (!$dailyLogs || $dailyLogs->isEmpty()) {
            $dailyLogs = \App\Models\InternManagement\DailyLogbook::where('intern_id', $intern?->id)
                ->whereBetween('date', [$weekStart->toDateString(), $weekEnd->toDateString()])
                ->orderBy('date', 'asc')
                ->get();
        }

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

        $batch = $intern?->batch ?? $report->batch;
        $batchStartTime = '11:00 AM';
        $batchEndTime   = '04:00 PM';

        if ($batch && filled($batch->batch_timing)) {
            $timingParts = preg_split('/\s+(?:to|-)\s+/i', trim($batch->batch_timing));
            if (count($timingParts) >= 2) {
                try {
                    $batchStartTime = \Carbon\Carbon::parse(trim($timingParts[0]))->format('g:i A');
                    $batchEndTime   = \Carbon\Carbon::parse(trim($timingParts[1]))->format('g:i A');
                } catch (\Throwable $e) {
                    $batchStartTime = trim($timingParts[0]);
                    $batchEndTime   = trim($timingParts[1]);
                }
            }
        }
    @endphp

    <div>
        {{-- ── Title ── --}}
        <div class="report-main-title">Internship Logbook</div>

        {{-- ── Internship Details ── --}}
        <div class="details-heading">Internship Details</div>
        <table class="details-table">
            <tr>
                <td class="label">Student Name</td>
                <td class="colon">:</td>
                <td class="val" style="font-weight: bold;">{{ $internName }}</td>
            </tr>
            <tr>
                <td class="label">Roll No</td>
                <td class="colon">:</td>
                <td class="val">{{ $rollNo }}</td>
            </tr>
            <tr>
                <td class="label">Company Name</td>
                <td class="colon">:</td>
                <td class="val">{{ $intern?->company_name ?? 'Techstrota' }}</td>
            </tr>
            <tr>
                <td class="label">Internship Duration</td>
                <td class="colon">:</td>
                <td class="val">{{ $internshipDuration }} (Working Days)</td>
            </tr>
            <tr>
                <td class="label">Internship Type</td>
                <td class="colon">:</td>
                <td class="val">{{ $internshipType }}</td>
            </tr>
            <tr>
                <td class="label">College Name</td>
                <td class="colon">:</td>
                <td class="val">{{ $collegeName }}</td>
            </tr>
            <tr>
                <td class="label">Internship ID</td>
                <td class="colon">:</td>
                <td class="val">{{ $internCode }}</td>
            </tr>
            <tr>
                <td class="label">Department/Course</td>
                <td class="colon">:</td>
                <td class="val">{{ $departmentCourse }}</td>
            </tr>
            <tr>
                <td class="label">Internship Period</td>
                <td class="colon">:</td>
                <td class="val">{{ $internshipPeriod }}</td>
            </tr>
        </table>

        {{-- ── Daily Logbook Entries ── --}}
        <div class="section-title">
            Daily Logbook Entries
        </div>

        <table class="log-table">
            <thead>
                <tr>
                    <th style="width: 6%;">No.</th>
                    <th style="width: 10%;">Date</th>
                    <th style="width: 36%;">Module / Topic</th>
                    <th style="width: 14%;">Nature of Work</th>
                    <th style="width: 9%;">Entry Time</th>
                    <th style="width: 9%;">Exit Time</th>
                    <th style="width: 8%;">Supervisor’s Sign</th>
                    <th style="width: 8%;">Student Sign</th>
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
                            $moduleTopic  = 'Absent';
                            $natureOfWork = 'Absent';
                            $entryTime    = '—';
                            $exitTime     = '—';
                        } elseif ($log) {
                            $tasksText = filled($log->tasks_completed) ? trim(strip_tags((string) $log->tasks_completed)) : '';
                            $titleText = (filled($log->title) && trim($log->title) !== 'Tasks & Development') ? trim($log->title) : '';

                            if ($tasksText !== '' && $titleText !== '') {
                                $moduleTopic = $titleText . "\n" . $tasksText;
                            } elseif ($tasksText !== '') {
                                $moduleTopic = $tasksText;
                            } elseif ($titleText !== '') {
                                $moduleTopic = $titleText;
                            } else {
                                $moduleTopic = 'Tasks completed as per sprint';
                            }

                            if ($status === 'late') {
                                $dur = ($att && $att->late_minutes > 0) ? " (Late by {$att->formatted_late_duration})" : '';
                                $moduleTopic .= "\n• [Late Arrival{$dur}]";
                            }

                            $natureOfWork = filled($log->supervisor_remarks) ? $log->supervisor_remarks : 'Good';
                            $entryTime    = ($att && filled($att->start_time)) ? $att->start_time : $batchStartTime;
                            $exitTime     = ($att && filled($att->end_time)) ? $att->end_time : $batchEndTime;
                        } else {
                            if ($status === 'holiday') {
                                $moduleTopic  = 'Holiday' . ($holidayNote ? " ({$holidayNote})" : '');
                                $natureOfWork = 'Holiday';
                            } elseif ($status === 'week_off') {
                                $moduleTopic  = 'Scheduled Sunday Week-Off';
                                $natureOfWork = 'Week-Off';
                            } elseif ($status === 'leave') {
                                $moduleTopic  = 'Approved Leave';
                                $natureOfWork = 'Leave';
                            } else {
                                $moduleTopic  = 'Development & Project Tasks';
                                $natureOfWork = 'Normal';
                            }

                            $isNonWorking = in_array($status, ['holiday', 'week_off', 'leave']);
                            $entryTime = $isNonWorking ? '—' : (($att && filled($att->start_time)) ? $att->start_time : $batchStartTime);
                            $exitTime  = $isNonWorking ? '—' : (($att && filled($att->end_time)) ? $att->end_time : $batchEndTime);
                        }
                    @endphp
                    <tr>
                        <td style="text-align: center; font-weight: bold;">{{ $dayIdx + 1 }}</td>
                        <td style="text-align: center;">{{ $d->format('d/m/Y') }}</td>
                        <td class="module-topic-cell">{{ trim($moduleTopic) }}</td>
                        <td style="text-align: center;">{{ $natureOfWork }}</td>
                        <td style="text-align: center;">{{ $entryTime }}</td>
                        <td style="text-align: center;">{{ $exitTime }}</td>
                        <td style="text-align: center;"></td>
                        <td style="text-align: center;"></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{-- ── Week Summary ── --}}
        <div class="eval-box">
            <div class="eval-title">Week Summary :</div>
            <div class="eval-content">{{ $repIntern->weekly_summary ?: '' }}</div>
        </div>

        {{-- ── Mentor's Remarks ── --}}
        <div class="eval-box">
            <div class="eval-title">Mentor's Remarks:</div>
            <div class="eval-content">{{ $repIntern->supervisor_remarks ?: '' }}</div>
        </div>

        {{-- ── Signature & Stamp ── --}}
        <div class="signature-container">
            <table style="width: 100%; border-collapse: collapse; border: none; margin: 0; padding: 0;">
                <tr>
                    <td style="width: 50%; text-align: left; vertical-align: bottom; border: none !important; padding: 0; font-size: 13.5px;">
                        Signature: &nbsp; _________________
                    </td>
                    <td style="width: 50%; text-align: right; vertical-align: bottom; border: none !important; padding: 0; font-size: 13.5px;">
                        Stamp: &nbsp; _________________
                    </td>
                </tr>
            </table>
        </div>
    </div>

    @if (! $loop->last && ! ($isSingle ?? false))
        <div class="page-break"></div>
    @endif
@endforeach
</main>

</body>
</html>
