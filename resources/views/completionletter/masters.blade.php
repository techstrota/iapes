@extends('completionletter.wrapper')

@section('content')
    @php
        $letter = $intern->completionLetter;
        $internName = $letter?->intern_name ?: ($intern->name ?: ($intern->offer_letters->name ?? $intern->application->name ?? 'Intern'));
        $internUniversity = $letter?->university ?: ($intern->university ?: ($intern->offer_letters->university ?? ''));
        $internCollege = $letter?->college ?: ($intern->college ?: ($intern->offer_letters->college ?? $intern->application->college ?? ''));
        $internDegree = $letter?->degree ?: ($intern->degree ?: ($intern->offerLetter->degree ?? $intern->application->degree ?? ''));
        $uni = $internCollege ?: $internUniversity;
        $startDate = \Carbon\Carbon::parse($letter?->joining_date ?: ($intern->joining_date ?: ($intern->offer_letters?->joining_date ?? now())));
        $endDate = \Carbon\Carbon::parse($letter?->completion_date ?: ($intern->completion_date ?: ($intern->offer_letters?->completion_date ?? now())));
        $internRole = $letter?->internship_role ?: ($intern->internship_role ?: ($intern->offer_letters?->internship_role ?? 'Software Development'));
        $issuingDate = $letter?->issuing_date ?: ($intern->issuing_date ?: now());
        $letterRefId = preg_replace('/^LET-/i', '', (string) ($letter?->letter_ref_id ?: ($intern->letter_ref_id ?: ($intern->intern_code ?: 'INT-' . str_pad($intern->id, 3, '0', STR_PAD_LEFT)))));
        $letterGrade = $letter !== null ? $letter->grade : ($intern->grade ?: $intern->getLatestEvaluationGrade());
        $projectDescription = $letter !== null ? $letter->project_description : $intern->project_description;

        // Count working days (excluding Sundays)
        $workingDays = 0;
        $tempDate = $startDate->copy();
        while ($tempDate <= $endDate) {
            if ($tempDate->dayOfWeek !== \Carbon\Carbon::SUNDAY) {
                $workingDays++;
            }
            $tempDate->addDay();
        }

        // One month or less check (calendar days <= 31)
        $calendarDays = $startDate->diffInDays($endDate) + 1;
        $isShortTerm = ($calendarDays <= 31);

        $workingHoursPerDay = 5;
        $totalHours = $workingDays * $workingHoursPerDay;
    @endphp

    <div class="title">INTERNSHIP COMPLETION LETTER</div>

    <div class="meta-row">
        <div class="meta-left">
            <strong>From: Techstrota</strong><br>
            <strong>Issued on: {{ \Carbon\Carbon::parse($issuingDate)->format('d/m/Y') }}</strong>
        </div>
        <div class="meta-right">
            <strong>Internship ID: {{ $letterRefId }}</strong>
        </div>
    </div>

    <div class="content-p">
        This is to certify that <strong>{{ $internName }}</strong>@if($internCollege || $internUniversity), a student of
        <strong>{{ $internDegree }}</strong>,@endif has successfully completed 
        @if($isShortTerm)
            the <strong>{{ $workingDays }} Days ({{ $totalHours }} Hours)</strong> internship{!! filled($letterGrade) ? ' with Grade <strong>' . e($letterGrade) . '</strong>' : '' !!}.
        @else
        the internship{!! filled($letterGrade) ? ' with Grade <strong>' . e($letterGrade) . '</strong>' : '' !!}.
        @endif
        The internship was carried out for the course titled
        <strong>“{{ $internRole }}”</strong>, conducted by
        <strong>Techstrota</strong>@if($internCollege || $internUniversity) and facilitated by
            <strong>{{ $uni }}</strong>@endif.
        The internship duration was from <strong>{{ $startDate->format('d/m/Y') }}</strong> to
        <strong>{{ $endDate->format('d/m/Y') }}</strong> at: <strong>Techstrota</strong><br>
        503, Sterling Centre, R C Dutt Road, Near Fairfield
        Hotel, Alkapuri, Vadodara, Gujarat - 390007.
    </div>

    @if(filled($projectDescription))
        <div class="skills-list">
            {!! \App\Services\CompletionDocumentService::formatProjectDescriptionHtml($projectDescription) !!}
        </div>
    @endif
@endsection