<?php

use Illuminate\Support\Facades\Route;
use App\Models\InterviewManagement\OfferLetter;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\InternManagement\Intern;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\InternManagement\CertificateController;

use App\Filament\Resources\InternManagement\ManualCertificateResource;
use App\Models\InternManagement\ManualCertificate;
use App\Filament\Resources\EventManagement\EventRegistrationResource;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Http\Controllers\ReportController;

Route::get('/view-offer-pdf/{id}', function ($id) {
    // Find by ID - this is much more reliable
    $record = OfferLetter::findOrFail($id);

    $template = $record->template ?: 'single_page';
    if (!view()->exists("offerletter.{$template}")) {
        $template = in_array($template, ['4_month_offer_letter', '6_month_offer_letter', 'multi_page']) ? 'multi_page' : 'single_page';
    }

    $pdf = Pdf::loadView("offerletter.{$template}", [
        'offers' => collect([$record])
    ]);

    // We still use the code for the filename, but ID for the URL
    $fileName = str_replace('/', '-', $record->id);

    return $pdf->stream($fileName . '.pdf');
})->name('view-offer-pdf')->middleware(['auth:web,intern']);

Route::post('/admin/offer-letters/preview', [\App\Http\Controllers\OfferLetterPreviewController::class, 'preview'])
    ->name('offer-letter.preview')
    ->middleware(['web', 'auth:web']);

Route::get('/', function () {
    return view('welcome');
});

Route::get('/login', function () {
    return redirect()->route('filament.intern.auth.login');
})->name('login');

//---------------------------------------------------------


Route::get('/view-completion-pdf/{id}', function ($id) {
    $intern = \App\Models\InternManagement\Intern::with(['offerletter.application'])->findOrFail($id);
    $offer  = $intern->offerletter;

    // Map template slugs → actual blade paths
    $templateMap = [
        '3_month_offer_letter' => 'completionletter.bachelors',
        'masters_offer_letter' => 'completionletter.masters',
        // add more as needed
    ];

    $view = $templateMap[$offer->template] 
            ?? 'completionletter.bachelors'; // fallback

    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView($view, ['offers' => [$offer]]);
    return $pdf->stream('completion_letter.pdf');
})->middleware(['web', 'auth:web,intern'])->name('view-completion-pdf');

//---------------------------------------------------------

Route::middleware(['auth:web,intern'])->group(function () {
    // Completion Letter Routes
    Route::get('/intern/completion-letter/view/{id}', [CertificateController::class, 'viewCompletionLetter'])   
        ->name('intern.completion_letter.view');
    Route::get('/intern/completion-letter/download/{id}', [CertificateController::class, 'downloadCompletionLetter'])
        ->name('intern.completion_letter.download');

    // Certificate Routes
    Route::get('/intern/certificate/view/{id}', [CertificateController::class, 'viewCertificate'])
        ->name('intern.certificate.view');
    Route::get('/intern/certificate/download/{id}', [CertificateController::class, 'downloadCertificate'])
        ->name('intern.certificate.download');

    // Progress Report Route (For Intern Portal)
    Route::get('/intern/progress-report/{id}/download', function ($id) {
        $internId = auth()->id();
        $report = \App\Models\ReportManagement\ProgressReport::findOrFail($id);

        // Verify this intern is enrolled in this report and visibility is enabled by admin
        $pivot = \App\Models\ReportManagement\ProgressReportIntern::where('progress_report_id', $report->id)
            ->where('intern_id', $internId)
            ->where('is_visible_to_intern', true)
            ->first();

        if (!$pivot) {
            abort(403, 'This progress report is not accessible or has not been published by the administrator.');
        }

        $svitMode = request()->query('svit_mode');
        return \App\Filament\Resources\ProgressReportResource::processPdfDownload($report, 'current_intern', $internId, $svitMode);
    })->name('intern.progress_report.download');
});

// Admin Route: Download Single Intern Progress Report PDF
Route::get('/admin/progress-report/{reportId}/intern/{internId}/download', function ($reportId, $internId) {
    $report = \App\Models\ReportManagement\ProgressReport::findOrFail($reportId);
    $svitMode = request()->query('svit_mode');
    return \App\Filament\Resources\ProgressReportResource::processPdfDownload($report, 'current_intern', (int) $internId, $svitMode);
})->name('admin.progress_report.download_intern')->middleware(['web', 'auth:web']);

//-------------- I - Card -----------------------------

Route::get('/intern-id-card/{id}', function ($id) {
    $intern = Intern::with('offerletter')->findOrFail($id);

    $idCardPath = public_path('images/I-card-bg.png'); // Double check if it's .png or .jpeg!

if (!file_exists($idCardPath)) {
    return "Error: Image not found at " . $idCardPath;
}

$imageData = base64_encode(file_get_contents($idCardPath));
$base64Image = 'data:image/jpeg;base64,' . $imageData;

$internImageBase64 = null;

if ($intern->intern_image && Storage::disk('public')->exists($intern->intern_image)) {
    $path = storage_path('app/public/' . $intern->intern_image);
    $type = pathinfo($path, PATHINFO_EXTENSION);
    $data = file_get_contents($path);
    $internImageBase64 = 'data:image/' . $type . ';base64,' . base64_encode($data);
} else {
    // Fallback to a placeholder image if needed
    $internImageBase64 = "path_to_default_avatar_base64_or_null";
}

// Return the VIEW directly, not the PDF stream
    return view('i-card.intern-id-card', [
        'intern' => $intern,
        'base64Image' => $base64Image,
        'internImageBase64' => $internImageBase64,
    ]);
})->name('print-id-card')->middleware(['auth:web,intern']);

// The route that the QR code will point to
Route::get('/verify-certificate/{token}', [CertificateController::class, 'verifyQR'])
     ->name('certificate.verify');

//------------------ Manual Certificate -------------------------
Route::get('/certificates/print/{record}', function (ManualCertificate $record) {
    // This calls the helper method we added to your Resource earlier
    return ManualCertificateResource::downloadSinglePdf($record, $isStream = true);
})->name('certificate.print')->middleware(['auth']); // Ensure only logged-in users can print

//--------------------------------------------------------------------------------------------------------------

//------------------ Event Certificate -------------------------
Route::get('/certificates/event/print/{record}', function (EventRegistration $record) {
    return EventRegistrationResource::downloadSinglePdf($record, $isStream = true);
})->name('event.certificate.print')->middleware(['auth']);

//--------------------------------------------------------------------------------------------------------------


// ─── Report Download ─────────────────────────────────────────────────────────
Route::get('/reports/download', [ReportController::class, 'download'])
    ->name('report.download')
    ->middleware(['auth:web']);

// ─── College Evaluation PDF Download & Live Preview ─────────────────────────
Route::get('/college-evaluations/{record}/pdf', function (\App\Models\ReportManagement\CollegeEvaluation $record) {
    $resp = \App\Filament\Resources\CollegeEvaluationResource::downloadPdf($record, request()->all());
    return $resp ?: back();
})->name('college-evaluations.download-pdf')->middleware(['web', 'auth']);

Route::get('/college-evaluations/{record}/preview', function (\App\Models\ReportManagement\CollegeEvaluation $record) {
    return \App\Filament\Resources\CollegeEvaluationResource::streamPdf($record, request()->all());
})->name('college-evaluations.preview-pdf')->middleware(['web', 'auth']);

// ─── Intern Welcome Cards PDF Download ──────────────────────────────────────
Route::get('/interns/{id}/welcome-card', function ($id) {
    return \App\Filament\Resources\InternManagement\InternResource::downloadSingleWelcomeCard((int) $id, request()->all());
})->name('intern.welcome-card.download')->middleware(['web', 'auth']);

Route::get('/interns/welcome-cards/bulk', function () {
    return \App\Filament\Resources\InternManagement\InternResource::downloadBulkWelcomeCards(request()->all());
})->name('intern.welcome-cards.bulk-download')->middleware(['web', 'auth']);

// ─── Task Submission Deliverable File Download ───────────────────────────────
Route::get('/task-submissions/{id}/download', function ($id) {
    $submission = \App\Models\TaskManagement\TaskSubmission::with(['intern', 'task'])->findOrFail($id);

    if (!$submission->submission_file) {
        abort(404, 'No file attached to this submission.');
    }

    $rawPath = ltrim($submission->submission_file, '/\\');
    $disk = Storage::disk('public');

    if ($disk->exists($rawPath)) {
        $fullPath = $disk->path($rawPath);
    } elseif (file_exists(storage_path('app/public/' . $rawPath))) {
        $fullPath = storage_path('app/public/' . $rawPath);
    } elseif (file_exists(public_path('storage/' . $rawPath))) {
        $fullPath = public_path('storage/' . $rawPath);
    } else {
        abort(404, 'Submission deliverable file could not be found on storage.');
    }

    $ext = pathinfo($fullPath, PATHINFO_EXTENSION);
    $internName = \Illuminate\Support\Str::slug($submission->intern?->name ?? 'intern');
    $taskTitle = \Illuminate\Support\Str::slug($submission->task?->title ?? 'task');
    $safeName = "{$taskTitle}_{$internName}_deliverable." . ($ext ?: 'bin');

    return response()->download($fullPath, $safeName, [
        'Content-Disposition' => 'attachment; filename="' . $safeName . '"',
    ]);
})->name('task.submission.download')->middleware(['web', 'auth:web,intern']);

// ─── Public Storage Direct Serving Route ────────────────────────────────────
Route::get('/storage/{path}', function (string $path) {
    $fullPath = storage_path('app/public/' . $path);
    if (!file_exists($fullPath)) {
        abort(404, 'File not found on server.');
    }
    $mime = @mime_content_type($fullPath) ?: 'application/octet-stream';
    return response()->file($fullPath, [
        'Content-Type' => $mime,
        'Cache-Control' => 'public, max-age=86400',
    ]);
})->where('path', '.*')->name('public.storage');
