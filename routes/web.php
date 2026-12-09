<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\ApprovedDocumentRepositoryController;
use App\Http\Controllers\AssistantSubmissionReviewController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentRequirementController;
use App\Http\Controllers\DocumentSubmissionController;
use App\Http\Controllers\FacultyController;
use App\Http\Controllers\HeadSubmissionReviewController;
use App\Http\Controllers\IsoDocumentReferenceController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/announcements', [AnnouncementController::class, 'index'])
        ->middleware('can:viewAny,App\Models\Announcement')
        ->name('announcements.index');
    Route::get('/announcements/create', [AnnouncementController::class, 'create'])
        ->middleware('can:create,App\Models\Announcement')
        ->name('announcements.create');
    Route::post('/announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
    Route::get('/announcements/{announcement}/edit', [AnnouncementController::class, 'edit'])
        ->middleware('can:update,announcement')
        ->name('announcements.edit');
    Route::put('/announcements/{announcement}', [AnnouncementController::class, 'update'])
        ->name('announcements.update');
    Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy'])
        ->middleware('can:delete,announcement')
        ->name('announcements.destroy');
    Route::get('/announcements/{announcement}/download', [AnnouncementController::class, 'download'])
        ->name('announcements.download');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])
        ->name('notifications.read-all');
    Route::post('/notifications/{notificationId}/open', [NotificationController::class, 'open'])
        ->name('notifications.open');
    Route::post('/notifications/{notificationId}/read', [NotificationController::class, 'markAsRead'])
        ->name('notifications.read');
    Route::get('/analytics', AnalyticsController::class)
        ->middleware('can:viewAny,App\Models\User')
        ->name('analytics');
    Route::get('/analytics/export', [AnalyticsController::class, 'export'])
        ->middleware('can:viewAny,App\Models\User')
        ->name('analytics.export');
    Route::get('/activity-logs', ActivityLogController::class)
        ->middleware('can:viewAny,App\Models\ActivityLog')
        ->name('activity-logs.index');
    Route::get('/repository', ApprovedDocumentRepositoryController::class)
        ->middleware('can:viewAny,App\Models\DocumentSubmission')
        ->name('repository.index');
    Route::get('/submissions', [DocumentSubmissionController::class, 'index'])
        ->middleware('can:viewAny,App\Models\DocumentSubmission')
        ->name('submissions.index');
    Route::post('/submissions/{submissionId}/restore', [DocumentSubmissionController::class, 'restore'])
        ->whereNumber('submissionId')
        ->name('submissions.restore');
    Route::get('/submissions/create', [DocumentSubmissionController::class, 'create'])
        ->middleware('can:create,App\Models\DocumentSubmission')
        ->name('submissions.create');
    Route::post('/submissions', [DocumentSubmissionController::class, 'store'])->name('submissions.store');
    Route::get('/submissions/{documentSubmission}', [DocumentSubmissionController::class, 'show'])
        ->middleware('can:view,documentSubmission')
        ->name('submissions.show');
    Route::get('/submissions/{documentSubmission}/edit', [DocumentSubmissionController::class, 'edit'])
        ->middleware('can:update,documentSubmission')
        ->name('submissions.edit');
    Route::put('/submissions/{documentSubmission}', [DocumentSubmissionController::class, 'update'])
        ->name('submissions.update');
    Route::delete('/submissions/{documentSubmission}', [DocumentSubmissionController::class, 'destroy'])
        ->middleware('can:delete,documentSubmission')
        ->name('submissions.destroy');
    Route::get('/submissions/{documentSubmission}/download', [DocumentSubmissionController::class, 'download'])
        ->middleware('can:view,documentSubmission')
        ->name('submissions.download');
    Route::get('/submissions/{documentSubmission}/preview', [DocumentSubmissionController::class, 'preview'])
        ->middleware('can:view,documentSubmission')
        ->name('submissions.preview');
    Route::get('/submissions/{documentSubmission}/history/{historyId}/download', [DocumentSubmissionController::class, 'downloadHistory'])
        ->middleware('can:view,documentSubmission')
        ->name('submissions.history.download');
    Route::post('/submissions/{documentSubmission}/assistant-review', [AssistantSubmissionReviewController::class, 'update'])
        ->middleware('can:assistantReview,documentSubmission')
        ->name('submissions.assistant-review');
    Route::post('/submissions/{documentSubmission}/head-review', [HeadSubmissionReviewController::class, 'update'])
        ->middleware('can:headReview,documentSubmission')
        ->name('submissions.head-review');

    Route::get('/requirements', [DocumentRequirementController::class, 'index'])
        ->middleware('can:viewAny,App\Models\DocumentRequirement')
        ->name('requirements.index');
    Route::post('/requirements/{requirementId}/restore', [DocumentRequirementController::class, 'restore'])
        ->whereNumber('requirementId')
        ->name('requirements.restore');
    Route::delete('/requirements/{document_requirement}', [DocumentRequirementController::class, 'destroy'])
        ->middleware('can:delete,document_requirement')
        ->name('requirements.destroy');
    Route::get('/requirements/create', [DocumentRequirementController::class, 'create'])
        ->middleware('can:create,App\Models\DocumentRequirement')
        ->name('requirements.create');
    Route::post('/requirements', [DocumentRequirementController::class, 'store'])
        ->name('requirements.store');
    Route::get('/requirements/{document_requirement}/edit', [DocumentRequirementController::class, 'edit'])
        ->middleware('can:update,document_requirement')
        ->name('requirements.edit');
    Route::put('/requirements/{document_requirement}', [DocumentRequirementController::class, 'update'])
        ->name('requirements.update');

    Route::prefix('iso-references')
        ->name('iso-references.')
        ->middleware('can:viewAny,App\Models\IsoDocumentReference')
        ->group(function () {
            Route::get('/', [IsoDocumentReferenceController::class, 'index'])->name('index');
            Route::post('/{referenceId}/restore', [IsoDocumentReferenceController::class, 'restore'])
                ->whereNumber('referenceId')
                ->name('restore');
            Route::delete('/{isoDocumentReference}', [IsoDocumentReferenceController::class, 'destroy'])
                ->middleware('can:delete,isoDocumentReference')
                ->name('destroy');
            Route::get('/create', [IsoDocumentReferenceController::class, 'create'])
                ->middleware('can:create,App\Models\IsoDocumentReference')
                ->name('create');
            Route::post('/', [IsoDocumentReferenceController::class, 'store'])->name('store');
            Route::get('/{isoDocumentReference}/edit', [IsoDocumentReferenceController::class, 'edit'])
                ->middleware('can:update,isoDocumentReference')
                ->name('edit');
            Route::put('/{isoDocumentReference}', [IsoDocumentReferenceController::class, 'update'])
                ->name('update');
        });

    Route::prefix('faculty')
        ->name('faculty.')
        ->middleware('can:viewAny,App\Models\User')
        ->group(function () {
            Route::get('/', [FacultyController::class, 'index'])->name('index');
            Route::post('/{facultyId}/restore', [FacultyController::class, 'restore'])
                ->whereNumber('facultyId')
                ->name('restore');
            Route::delete('/{faculty}', [FacultyController::class, 'destroy'])
                ->middleware('can:delete,faculty')
                ->name('destroy');
            Route::get('/create', [FacultyController::class, 'create'])
                ->middleware('can:create,App\Models\User')
                ->name('create');
            Route::post('/', [FacultyController::class, 'store'])->name('store');
            Route::get('/{faculty}/edit', [FacultyController::class, 'edit'])
                ->middleware('can:update,faculty')
                ->name('edit');
            Route::put('/{faculty}', [FacultyController::class, 'update'])->name('update');
        });

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
});
