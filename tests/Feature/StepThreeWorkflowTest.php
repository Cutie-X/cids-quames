<?php

use App\Models\DocumentRequirement;
use App\Models\DocumentSubmission;
use App\Models\DocumentSubmissionHistory;
use App\Models\IsoDocumentReference;
use App\Models\User;
use App\Notifications\AppNoticeNotification;
use Database\Seeders\DemoPresentationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function createStepThreeFixture(string $program = 'BSIT'): array
{
    $head = User::factory()->create(['role' => User::ROLE_HEAD_QUAMES]);
    $assistant = User::factory()->create([
        'role' => User::ROLE_ASSISTANT_QUAMES,
        'program' => $program,
    ]);
    $faculty = User::factory()->create([
        'role' => User::ROLE_FACULTY,
        'program' => $program,
    ]);
    $requirement = DocumentRequirement::create([
        'title' => 'Faculty Portfolio',
        'document_type' => 'Portfolio',
        'academic_period' => '2026-2027',
        'program' => $program,
        'due_date' => '2026-12-10',
        'created_by' => $head->id,
    ]);
    $reference = IsoDocumentReference::create([
        'document_code' => 'ISO 9001:2015',
        'title' => 'Quality management systems',
        'latest_revision' => '2015',
        'effective_date' => '2015-09-15',
        'is_active' => true,
    ]);

    return compact('head', 'assistant', 'faculty', 'requirement', 'reference');
}

function createStepThreeSubmission(
    User $faculty,
    DocumentRequirement $requirement,
    IsoDocumentReference $reference,
    array $attributes = [],
): DocumentSubmission {
    return DocumentSubmission::create([
        'user_id' => $faculty->id,
        'document_requirement_id' => $requirement->id,
        'iso_document_reference_id' => $reference->id,
        'selected_iso_revision' => $reference->latest_revision,
        'iso_validation_status' => DocumentSubmission::ISO_VALIDATED,
        'file_path' => 'document-submissions/test/sample.pdf',
        'original_filename' => 'sample.pdf',
        'status' => DocumentSubmission::STATUS_SUBMITTED,
        'initial_submitted_at' => Carbon::parse('2026-12-08 09:00:00'),
        'last_submitted_at' => Carbon::parse('2026-12-08 09:00:00'),
        'correction_count' => 0,
        ...$attributes,
    ]);
}

function stepThreeSubmissionPayload(
    DocumentRequirement $requirement,
    IsoDocumentReference $reference,
    UploadedFile $file,
): array {
    return [
        'document_requirement_id' => $requirement->id,
        'iso_document_reference_id' => $reference->id,
        'selected_iso_revision' => $reference->latest_revision,
        'file' => $file,
    ];
}

it('shows faculty only their assigned requirements with visible due dates', function () {
    $context = createStepThreeFixture('BSIT');
    $otherRequirement = DocumentRequirement::create([
        'title' => 'BSIS Course File',
        'document_type' => 'Course file',
        'academic_period' => '2026-2027',
        'program' => 'BSIS',
        'due_date' => '2026-12-20',
        'created_by' => $context['head']->id,
    ]);

    $this->actingAs($context['faculty'])
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Upcoming requirements')
        ->assertSee('Faculty Portfolio')
        ->assertSee('Dec 10, 2026')
        ->assertDontSee('BSIS Course File');
});

it('restricts Assistant QUAMES submission access and review to the assigned program', function () {
    $bsitContext = createStepThreeFixture('BSIT');
    $bsitSubmission = createStepThreeSubmission(
        $bsitContext['faculty'],
        $bsitContext['requirement'],
        $bsitContext['reference'],
    );
    $bsisFaculty = User::factory()->create([
        'role' => User::ROLE_FACULTY,
        'program' => 'BSIS',
    ]);
    $bsisRequirement = DocumentRequirement::create([
        'title' => 'BSIS Faculty Portfolio',
        'document_type' => 'Portfolio',
        'academic_period' => '2026-2027',
        'program' => 'BSIS',
        'due_date' => '2026-12-10',
        'created_by' => $bsitContext['head']->id,
    ]);
    $bsisSubmission = createStepThreeSubmission(
        $bsisFaculty,
        $bsisRequirement,
        $bsitContext['reference'],
    );

    $this->actingAs($bsitContext['assistant'])
        ->get(route('submissions.index'))
        ->assertOk()
        ->assertSee($bsitContext['requirement']->title)
        ->assertDontSee($bsisRequirement->title);

    $this->get(route('submissions.show', $bsisSubmission))
        ->assertForbidden();

    $this->get(route('submissions.preview', $bsisSubmission))
        ->assertForbidden();

    $this->post(route('submissions.assistant-review', $bsisSubmission), [
        'status' => DocumentSubmission::STATUS_NEEDS_CORRECTION,
        'iso_validation_status' => DocumentSubmission::ISO_VALIDATED,
        'assistant_remarks' => 'This cross-program review must be denied.',
    ])->assertForbidden();

    $this->assertDatabaseHas('document_submissions', [
        'id' => $bsisSubmission->id,
        'status' => DocumentSubmission::STATUS_SUBMITTED,
    ]);
});

it('shows standard requirements and ISO revisions in the faculty submission form', function () {
    $this->seed(DemoPresentationSeeder::class);
    $faculty = User::where('email', 'faculty@example.com')->firstOrFail();

    $this->actingAs($faculty)
        ->get(route('submissions.create'))
        ->assertOk()
        ->assertSee('Faculty Loading')
        ->assertSee('Table of Specifications (TOS)')
        ->assertSee('Report of Grades')
        ->assertSee('No deadline set')
        ->assertSee('ISO 9001:2015')
        ->assertSee('data-latest-revision="2015"', false)
        ->assertSee('data-revision-input', false)
        ->assertSee('The revision automatically follows the selected ISO reference.', false);

    $this->assertDatabaseCount('document_submissions', 0);
    $this->assertDatabaseCount('document_submission_histories', 0);
    $this->assertDatabaseCount('deadline_change_logs', 0);
});

it('allows faculty to upload and view a PDF submission with a validated ISO revision', function () {
    Storage::fake('local');
    $context = createStepThreeFixture();

    $response = $this->actingAs($context['faculty'])
        ->post(route('submissions.store'), stepThreeSubmissionPayload(
            $context['requirement'],
            $context['reference'],
            UploadedFile::fake()->create('faculty-portfolio.pdf', 20, 'application/pdf'),
        ))
        ->assertSessionHasNoErrors();

    $submission = DocumentSubmission::firstOrFail();
    $response->assertRedirect(route('submissions.show', $submission));
    $this->assertDatabaseHas('document_submissions', [
        'id' => $submission->id,
        'user_id' => $context['faculty']->id,
        'document_requirement_id' => $context['requirement']->id,
        'iso_document_reference_id' => $context['reference']->id,
        'selected_iso_revision' => $context['reference']->latest_revision,
        'iso_validation_status' => DocumentSubmission::ISO_VALIDATED,
        'status' => DocumentSubmission::STATUS_SUBMITTED,
    ]);
    $this->get(route('submissions.show', $submission))
        ->assertOk()
        ->assertSee('faculty-portfolio.pdf')
        ->assertSee('Download PDF');

    expect($submission->user_id)->toBe($context['faculty']->id)
        ->and($submission->status)->toBe(DocumentSubmission::STATUS_SUBMITTED)
        ->and($submission->iso_validation_status)->toBe(DocumentSubmission::ISO_VALIDATED)
        ->and($submission->correction_count)->toBe(0)
        ->and($submission->initial_submitted_at->equalTo($submission->last_submitted_at))->toBeTrue();

    Storage::disk('local')->assertExists($submission->file_path);
    $this->assertDatabaseHas('notifications', [
        'notifiable_id' => $context['assistant']->id,
        'type' => AppNoticeNotification::class,
    ]);
    $this->assertDatabaseHas('notifications', [
        'notifiable_id' => $context['head']->id,
        'type' => AppNoticeNotification::class,
    ]);
});

it('records revision mismatch when a faculty member selects a non-latest revision', function () {
    Storage::fake('local');
    $context = createStepThreeFixture();
    $payload = stepThreeSubmissionPayload(
        $context['requirement'],
        $context['reference'],
        UploadedFile::fake()->create('old-revision.pdf', 20, 'application/pdf'),
    );
    $payload['selected_iso_revision'] = '2010';

    $this->actingAs($context['faculty'])
        ->post(route('submissions.store'), $payload)
        ->assertRedirect();

    expect(DocumentSubmission::firstOrFail()->iso_validation_status)
        ->toBe(DocumentSubmission::ISO_REVISION_MISMATCH);
});

it('explains a missing server upload temporary directory during submission', function () {
    $context = createStepThreeFixture();
    $invalidUpload = new UploadedFile(
        __FILE__,
        'faculty-portfolio.pdf',
        'application/pdf',
        UPLOAD_ERR_NO_TMP_DIR,
        true,
    );

    $this->followingRedirects()
        ->actingAs($context['faculty'])
        ->from(route('submissions.create'))
        ->post(route('submissions.store'), stepThreeSubmissionPayload(
            $context['requirement'],
            $context['reference'],
            $invalidUpload,
        ))
        ->assertOk()
        ->assertSee('The server is missing a writable temporary upload directory. Contact the administrator.');

    $this->assertDatabaseCount('document_submissions', 0);
});

it('rejects uploads that are not PDFs or exceed 10 MB', function (string $filename, int $size, string $mimeType) {
    $context = createStepThreeFixture();

    $this->actingAs($context['faculty'])
        ->from(route('submissions.create'))
        ->post(route('submissions.store'), stepThreeSubmissionPayload(
            $context['requirement'],
            $context['reference'],
            UploadedFile::fake()->create($filename, $size, $mimeType),
        ))
        ->assertRedirect(route('submissions.create'))
        ->assertSessionHasErrors('file');

    $this->assertDatabaseCount('document_submissions', 0);
})->with([
    'non-PDF file' => ['notes.txt', 10, 'text/plain'],
    'oversized PDF' => ['large.pdf', 10241, 'application/pdf'],
]);

it('accepts a real multipart PDF when resubmitting a correction', function () {
    Storage::fake('local');
    $context = createStepThreeFixture();
    $submission = createStepThreeSubmission(
        $context['faculty'],
        $context['requirement'],
        $context['reference'],
        [
            'status' => DocumentSubmission::STATUS_NEEDS_CORRECTION,
            'correction_count' => 1,
            'assistant_remarks' => 'Please update the attached appendix.',
            'assistant_reviewed_by' => $context['assistant']->id,
        ],
    );

    $response = $this->actingAs($context['faculty'])
        ->put(route('submissions.update', $submission), stepThreeSubmissionPayload(
            $context['requirement'],
            $context['reference'],
            UploadedFile::fake()->createWithContent(
                'corrected-document.pdf',
                "%PDF-1.4\n% corrected CIDS-QUAMES submission\n%%EOF",
            ),
        ))
        ->assertSessionHasNoErrors();

    $updated = $submission->fresh();
    $response->assertRedirect(route('submissions.show', $submission));

    expect($updated->status)->toBe(DocumentSubmission::STATUS_UNDER_REVIEW)
        ->and($updated->correction_count)->toBe(2)
        ->and($updated->original_filename)->toBe('corrected-document.pdf');

    Storage::disk('local')->assertExists($updated->file_path);
    $this->assertDatabaseHas('document_submission_histories', [
        'document_submission_id' => $submission->id,
        'action' => DocumentSubmissionHistory::ACTION_RESUBMITTED,
        'status' => DocumentSubmission::STATUS_UNDER_REVIEW,
        'correction_count' => 2,
    ]);
});

it('increments correction frequency on resubmission without resetting the initial date', function () {
    Storage::fake('local');
    $context = createStepThreeFixture();
    $oldPath = UploadedFile::fake()
        ->create('old.pdf', 15, 'application/pdf')
        ->store('document-submissions', 'local');
    $initialDate = Carbon::parse('2026-12-04 08:15:00');
    $submission = createStepThreeSubmission(
        $context['faculty'],
        $context['requirement'],
        $context['reference'],
        [
            'file_path' => $oldPath,
            'status' => DocumentSubmission::STATUS_NEEDS_CORRECTION,
            'initial_submitted_at' => $initialDate,
            'last_submitted_at' => Carbon::parse('2026-12-08 08:15:00'),
            'correction_count' => 1,
            'assistant_remarks' => 'Attach the missing appendix.',
            'assistant_reviewed_by' => $context['assistant']->id,
        ],
    );

    $this->actingAs($context['faculty'])
        ->put(route('submissions.update', $submission), stepThreeSubmissionPayload(
            $context['requirement'],
            $context['reference'],
            UploadedFile::fake()->create('updated.pdf', 18, 'application/pdf'),
        ))
        ->assertRedirect(route('submissions.show', $submission));

    $updated = $submission->fresh();

    expect($updated->status)->toBe(DocumentSubmission::STATUS_UNDER_REVIEW)
        ->and($updated->correction_count)->toBe(2)
        ->and($updated->initial_submitted_at->equalTo($initialDate))->toBeTrue()
        ->and($updated->last_submitted_at->greaterThan($updated->initial_submitted_at))->toBeTrue()
        ->and($updated->assistant_remarks)->toBeNull();
});

it('preserves return remarks and revision history when faculty resubmit a correction', function () {
    Storage::fake('local');
    $context = createStepThreeFixture();
    $submission = createStepThreeSubmission(
        $context['faculty'],
        $context['requirement'],
        $context['reference'],
    );

    $this->actingAs($context['assistant'])
        ->post(route('submissions.assistant-review', $submission), [
            'status' => DocumentSubmission::STATUS_NEEDS_CORRECTION,
            'iso_validation_status' => DocumentSubmission::ISO_VALIDATED,
            'assistant_remarks' => 'Attach the revised outcome mapping.',
        ])
        ->assertRedirect(route('submissions.show', $submission));
    expect($context['faculty']->notifications()->firstOrFail()->data['title'])
        ->toBe('Corrections requested');

    $this->actingAs($context['faculty'])
        ->put(route('submissions.update', $submission), stepThreeSubmissionPayload(
            $context['requirement'],
            $context['reference'],
            UploadedFile::fake()->create('corrected.pdf', 18, 'application/pdf'),
        ))
        ->assertRedirect(route('submissions.show', $submission));

    $updated = $submission->fresh();

    expect($updated->status)->toBe(DocumentSubmission::STATUS_UNDER_REVIEW)
        ->and($updated->correction_count)->toBe(1)
        ->and($updated->assistant_remarks)->toBeNull();
    expect($context['assistant']->notifications()->firstOrFail()->data['title'])
        ->toBe('Faculty resubmission received');

    $this->assertDatabaseHas('document_submission_histories', [
        'document_submission_id' => $submission->id,
        'action' => DocumentSubmissionHistory::ACTION_RETURNED_FOR_CORRECTION,
        'remarks' => 'Attach the revised outcome mapping.',
        'correction_count' => 0,
    ]);
    $this->assertDatabaseHas('document_submission_histories', [
        'document_submission_id' => $submission->id,
        'action' => DocumentSubmissionHistory::ACTION_RESUBMITTED,
        'status' => DocumentSubmission::STATUS_UNDER_REVIEW,
        'remarks' => 'Attach the revised outcome mapping.',
        'correction_count' => 1,
    ]);

    $this->actingAs($context['faculty'])
        ->get(route('submissions.show', $submission))
        ->assertOk()
        ->assertSee('Faculty return and revision history')
        ->assertSee('Returned for correction')
        ->assertSee('Attach the revised outcome mapping.')
        ->assertSee('Faculty resubmission')
        ->assertSee('Correction remarks addressed')
        ->assertSee('Correction count 1');

});

it('preserves the prior PDF as a downloadable submission version after resubmission', function () {
    Storage::fake('local');
    $context = createStepThreeFixture();
    $oldPath = UploadedFile::fake()
        ->createWithContent('original.pdf', "%PDF-1.4\noriginal")
        ->store('document-submissions', 'local');
    $submission = createStepThreeSubmission(
        $context['faculty'],
        $context['requirement'],
        $context['reference'],
        [
            'file_path' => $oldPath,
            'original_filename' => 'original.pdf',
            'status' => DocumentSubmission::STATUS_NEEDS_CORRECTION,
        ],
    );

    $this->actingAs($context['faculty'])
        ->put(route('submissions.update', $submission), stepThreeSubmissionPayload(
            $context['requirement'],
            $context['reference'],
            UploadedFile::fake()->createWithContent('revised.pdf', "%PDF-1.4\nrevised"),
        ))
        ->assertRedirect(route('submissions.show', $submission));

    $history = $submission->histories()->where('action', DocumentSubmissionHistory::ACTION_RESUBMITTED)->firstOrFail();

    expect($history->original_filename)->toBe('original.pdf')
        ->and($history->file_path)->toBe($oldPath);
    Storage::disk('local')->assertExists($oldPath);

    $this->get(route('submissions.history.download', [$submission, $history->id]))
        ->assertOk()
        ->assertDownload('original.pdf');
});

it('allows faculty to trash and restore only their editable submissions without deleting the PDF', function () {
    Storage::fake('local');
    $context = createStepThreeFixture();
    $filePath = UploadedFile::fake()
        ->create('unreviewed.pdf', 10, 'application/pdf')
        ->store('document-submissions', 'local');
    $submission = createStepThreeSubmission(
        $context['faculty'],
        $context['requirement'],
        $context['reference'],
        ['file_path' => $filePath],
    );

    $this->actingAs($context['faculty'])
        ->delete(route('submissions.destroy', $submission))
        ->assertRedirect(route('submissions.index'));

    $this->assertSoftDeleted('document_submissions', ['id' => $submission->id]);
    Storage::disk('local')->assertExists($filePath);

    $this->actingAs($context['faculty'])
        ->get(route('submissions.index', ['trash' => 1]))
        ->assertOk()
        ->assertSee($context['requirement']->title);

    $this->post(route('submissions.restore', $submission->id))
        ->assertRedirect(route('submissions.index', ['trash' => 1]));

    $this->assertNotSoftDeleted('document_submissions', ['id' => $submission->id]);
    Storage::disk('local')->assertExists($filePath);
});

it('locks submissions from trash after review begins', function (string $status) {
    $context = createStepThreeFixture();
    $submission = createStepThreeSubmission(
        $context['faculty'],
        $context['requirement'],
        $context['reference'],
        ['status' => $status],
    );

    $this->actingAs($context['faculty'])
        ->delete(route('submissions.destroy', $submission))
        ->assertForbidden();

    $this->assertModelExists($submission);
})->with([
    'under review' => DocumentSubmission::STATUS_UNDER_REVIEW,
    'recommended' => DocumentSubmission::STATUS_RECOMMENDED_FOR_APPROVAL,
    'approved' => DocumentSubmission::STATUS_APPROVED,
]);

it('allows faculty to trash a submission returned for correction', function () {
    $context = createStepThreeFixture();
    $submission = createStepThreeSubmission(
        $context['faculty'],
        $context['requirement'],
        $context['reference'],
        ['status' => DocumentSubmission::STATUS_NEEDS_CORRECTION],
    );

    $this->actingAs($context['faculty'])
        ->delete(route('submissions.destroy', $submission))
        ->assertRedirect(route('submissions.index'));

    $this->assertSoftDeleted('document_submissions', ['id' => $submission->id]);
});

it('prevents faculty from trashing another faculty member’s submission', function () {
    $context = createStepThreeFixture();
    $otherFaculty = User::factory()->create(['role' => User::ROLE_FACULTY, 'program' => 'BSIT']);
    $submission = createStepThreeSubmission(
        $context['faculty'],
        $context['requirement'],
        $context['reference'],
    );

    $this->actingAs($otherFaculty)
        ->delete(route('submissions.destroy', $submission))
        ->assertForbidden();

    $this->assertNotSoftDeleted('document_submissions', ['id' => $submission->id]);

    $this->actingAs($context['faculty'])
        ->delete(route('submissions.destroy', $submission))
        ->assertRedirect(route('submissions.index'));
    $this->actingAs($otherFaculty)
        ->post(route('submissions.restore', $submission->id))
        ->assertForbidden();

    $this->assertSoftDeleted('document_submissions', ['id' => $submission->id]);
});

it('keeps submission history and archived reference details visible after related records are trashed', function () {
    $context = createStepThreeFixture();
    $submission = createStepThreeSubmission(
        $context['faculty'],
        $context['requirement'],
        $context['reference'],
    );
    $context['requirement']->delete();
    $context['reference']->delete();

    $this->actingAs($context['assistant'])
        ->get(route('submissions.show', $submission))
        ->assertOk()
        ->assertSee($context['requirement']->title)
        ->assertSee($context['reference']->document_code);
});

it('preserves archived requirement and ISO links when editing a submission but rejects them for new submissions', function () {
    Storage::fake('local');
    $context = createStepThreeFixture();
    $submission = createStepThreeSubmission(
        $context['faculty'],
        $context['requirement'],
        $context['reference'],
    );
    $context['requirement']->delete();
    $context['reference']->delete();

    $this->actingAs($context['faculty'])
        ->get(route('submissions.edit', $submission))
        ->assertOk()
        ->assertSee('value="'.$context['requirement']->id.'" selected', false)
        ->assertSee('value="'.$context['reference']->id.'" data-latest-revision="2015" selected', false);

    $this->put(route('submissions.update', $submission), [
        'document_requirement_id' => $context['requirement']->id,
        'iso_document_reference_id' => $context['reference']->id,
        'selected_iso_revision' => $context['reference']->latest_revision,
    ])->assertRedirect(route('submissions.show', $submission))
        ->assertSessionHasNoErrors();

    $this->post(route('submissions.store'), [
        'document_requirement_id' => $context['requirement']->id,
        'iso_document_reference_id' => $context['reference']->id,
        'selected_iso_revision' => $context['reference']->latest_revision,
        'file' => UploadedFile::fake()->create('new.pdf', 10, 'application/pdf'),
    ])->assertSessionHasErrors([
        'document_requirement_id',
        'iso_document_reference_id',
    ]);
});

it('prevents faculty from editing submissions after review begins', function (string $status) {
    $context = createStepThreeFixture();
    $submission = createStepThreeSubmission(
        $context['faculty'],
        $context['requirement'],
        $context['reference'],
        ['status' => $status],
    );

    $this->actingAs($context['faculty'])
        ->put(route('submissions.update', $submission), [
            'document_requirement_id' => $context['requirement']->id,
            'iso_document_reference_id' => $context['reference']->id,
            'selected_iso_revision' => $context['reference']->latest_revision,
        ])
        ->assertForbidden();

    expect($submission->fresh()->status)->toBe($status);
})->with([
    'under review' => DocumentSubmission::STATUS_UNDER_REVIEW,
    'recommended for approval' => DocumentSubmission::STATUS_RECOMMENDED_FOR_APPROVAL,
    'approved' => DocumentSubmission::STATUS_APPROVED,
]);

it('allows the faculty owner and review roles to download a private PDF', function (string $role) {
    Storage::fake('local');
    $context = createStepThreeFixture();
    $filePath = UploadedFile::fake()
        ->create('private-report.pdf', 10, 'application/pdf')
        ->store('document-submissions', 'local');
    $submission = createStepThreeSubmission(
        $context['faculty'],
        $context['requirement'],
        $context['reference'],
        ['file_path' => $filePath, 'original_filename' => 'private-report.pdf'],
    );
    $viewer = match ($role) {
        User::ROLE_FACULTY => $context['faculty'],
        User::ROLE_ASSISTANT_QUAMES => $context['assistant'],
        default => $context['head'],
    };

    $this->actingAs($viewer)
        ->get(route('submissions.download', $submission))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    $this->get(route('submissions.preview', $submission))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
})->with([
    'faculty owner' => User::ROLE_FACULTY,
    'Assistant QUAMES' => User::ROLE_ASSISTANT_QUAMES,
    'Head QUAMES' => User::ROLE_HEAD_QUAMES,
]);

it('prevents faculty from viewing or downloading another faculty member’s submission', function () {
    Storage::fake('local');
    $context = createStepThreeFixture();
    $otherFaculty = User::factory()->create(['role' => User::ROLE_FACULTY, 'program' => 'BSIT']);
    $filePath = UploadedFile::fake()
        ->create('private-report.pdf', 10, 'application/pdf')
        ->store('document-submissions', 'local');
    $submission = createStepThreeSubmission(
        $context['faculty'],
        $context['requirement'],
        $context['reference'],
        ['file_path' => $filePath],
    );

    $this->actingAs($otherFaculty)
        ->get(route('submissions.show', $submission))
        ->assertForbidden();

    $this->get(route('submissions.download', $submission))
        ->assertForbidden();

    $this->get(route('submissions.preview', $submission))
        ->assertForbidden();
});

it('allows Assistant QUAMES to record each supported review status', function (string $status) {
    $context = createStepThreeFixture();
    $submission = createStepThreeSubmission(
        $context['faculty'],
        $context['requirement'],
        $context['reference'],
    );

    $this->actingAs($context['assistant'])
        ->post(route('submissions.assistant-review', $submission), [
            'status' => $status,
            'iso_validation_status' => DocumentSubmission::ISO_REVISION_MISMATCH,
            'assistant_remarks' => 'Update to the current approved revision.',
        ])
        ->assertRedirect(route('submissions.show', $submission));

    $this->assertDatabaseHas('document_submissions', [
        'id' => $submission->id,
        'status' => $status,
        'iso_validation_status' => DocumentSubmission::ISO_REVISION_MISMATCH,
        'assistant_remarks' => 'Update to the current approved revision.',
        'assistant_reviewed_by' => $context['assistant']->id,
    ]);
})->with([
    'under review' => DocumentSubmission::STATUS_UNDER_REVIEW,
    'needs correction' => DocumentSubmission::STATUS_NEEDS_CORRECTION,
    'recommended for approval' => DocumentSubmission::STATUS_RECOMMENDED_FOR_APPROVAL,
]);

it('saves Assistant PDF marks with correction details and shows them to faculty', function () {
    Storage::fake('local');
    $context = createStepThreeFixture();
    $filePath = UploadedFile::fake()
        ->create('annotated-report.pdf', 10, 'application/pdf')
        ->store('document-submissions', 'local');
    $submission = createStepThreeSubmission(
        $context['faculty'],
        $context['requirement'],
        $context['reference'],
        ['file_path' => $filePath, 'original_filename' => 'annotated-report.pdf'],
    );
    $annotations = [
        [
            'type' => 'circle',
            'page' => 1,
            'color' => '#dc2626',
            'note' => 'Circle the incorrect total.',
            'x' => 0.45,
            'y' => 0.3,
            'radius' => 0.05,
        ],
        [
            'type' => 'pen',
            'page' => 2,
            'color' => '#2563eb',
            'note' => '<script>alert(1)</script>',
            'points' => [
                ['x' => 0.1, 'y' => 0.8],
                ['x' => 0.4, 'y' => 0.75],
            ],
        ],
        [
            'type' => 'note',
            'page' => 3,
            'color' => '#16a34a',
            'note' => 'Add the missing explanation here.',
            'x' => 0.8,
            'y' => 0.4,
        ],
    ];

    $this->actingAs($context['assistant'])
        ->post(route('submissions.assistant-review', $submission), [
            'status' => DocumentSubmission::STATUS_NEEDS_CORRECTION,
            'iso_validation_status' => DocumentSubmission::ISO_VALIDATED,
            'assistant_remarks' => 'Please address each marked area.',
            'annotations' => json_encode($annotations),
        ])
        ->assertRedirect(route('submissions.show', $submission));

    $review = $submission->histories()
        ->where('action', DocumentSubmissionHistory::ACTION_RETURNED_FOR_CORRECTION)
        ->firstOrFail();

    expect($review->annotations)->toBe($annotations)
        ->and($review->file_path)->toBe($filePath);

    $this->actingAs($context['faculty'])
        ->get(route('submissions.show', $submission))
        ->assertOk()
        ->assertSee('Circle the incorrect total.')
        ->assertSee('Add the missing explanation here.')
        ->assertDontSee('<script>alert(1)</script>', false);
});

it('rejects malformed Assistant PDF annotation coordinates without recording a review', function () {
    $context = createStepThreeFixture();
    $submission = createStepThreeSubmission(
        $context['faculty'],
        $context['requirement'],
        $context['reference'],
    );

    $this->actingAs($context['assistant'])
        ->from(route('submissions.show', $submission))
        ->post(route('submissions.assistant-review', $submission), [
            'status' => DocumentSubmission::STATUS_NEEDS_CORRECTION,
            'iso_validation_status' => DocumentSubmission::ISO_VALIDATED,
            'annotations' => json_encode([
                [
                    'type' => 'note',
                    'page' => 1,
                    'color' => '#dc2626',
                    'note' => 'Out-of-page marker.',
                    'x' => 1.5,
                    'y' => 0.5,
                ],
            ]),
        ])
        ->assertRedirect(route('submissions.show', $submission))
        ->assertSessionHasErrors('annotations.0.x');

    expect($submission->fresh()->status)->toBe(DocumentSubmission::STATUS_SUBMITTED);
    $this->assertDatabaseCount('document_submission_histories', 0);
});

it('records rejection without assigning approval timeliness', function () {
    $context = createStepThreeFixture();
    $submission = createStepThreeSubmission(
        $context['faculty'],
        $context['requirement'],
        $context['reference'],
        ['status' => DocumentSubmission::STATUS_RECOMMENDED_FOR_APPROVAL],
    );

    $this->actingAs($context['head'])
        ->post(route('submissions.head-review', $submission), [
            'status' => DocumentSubmission::STATUS_REJECTED,
            'head_remarks' => 'Required evidence is missing.',
        ])
        ->assertRedirect(route('submissions.show', $submission));

    expect($submission->fresh()->status)->toBe(DocumentSubmission::STATUS_REJECTED)
        ->and($submission->fresh()->timeliness_classification)->toBeNull()
        ->and($submission->fresh()->approved_at)->toBeNull();
});

it('allows Head QUAMES to return a recommended submission for correction', function () {
    $context = createStepThreeFixture();
    $submission = createStepThreeSubmission(
        $context['faculty'],
        $context['requirement'],
        $context['reference'],
        ['status' => DocumentSubmission::STATUS_RECOMMENDED_FOR_APPROVAL],
    );

    $this->actingAs($context['head'])
        ->post(route('submissions.head-review', $submission), [
            'status' => DocumentSubmission::STATUS_NEEDS_CORRECTION,
            'head_remarks' => 'Please correct the evidence mapping.',
        ])
        ->assertRedirect(route('submissions.show', $submission));

    expect($submission->fresh()->status)->toBe(DocumentSubmission::STATUS_NEEDS_CORRECTION)
        ->and($submission->fresh()->approved_at)->toBeNull()
        ->and($submission->fresh()->timeliness_classification)->toBeNull()
        ->and($context['faculty']->notifications()->firstOrFail()->data['title'])->toBe('Further corrections requested');

    $this->actingAs($context['faculty'])
        ->put(route('submissions.update', $submission), [
            'document_requirement_id' => $context['requirement']->id,
            'iso_document_reference_id' => $context['reference']->id,
            'selected_iso_revision' => $context['reference']->latest_revision,
        ])
        ->assertRedirect(route('submissions.show', $submission));

    $resubmission = $submission->histories()
        ->where('action', DocumentSubmissionHistory::ACTION_RESUBMITTED)
        ->firstOrFail();

    expect($resubmission->remarks)->toBe('Please correct the evidence mapping.')
        ->and($submission->fresh()->status)->toBe(DocumentSubmission::STATUS_UNDER_REVIEW)
        ->and($context['assistant']->notifications()->firstOrFail()->data['title'])
        ->toBe('Faculty resubmission received');
});

it('allows Head QUAMES to approve after Assistant QUAMES recommends the submission', function () {
    $this->travelTo('2026-12-09 12:00:00');
    $context = createStepThreeFixture();
    $submission = createStepThreeSubmission(
        $context['faculty'],
        $context['requirement'],
        $context['reference'],
        [
            'initial_submitted_at' => Carbon::parse('2026-12-09 09:00:00'),
            'correction_count' => 2,
        ],
    );

    $this->actingAs($context['assistant'])
        ->post(route('submissions.assistant-review', $submission), [
            'status' => DocumentSubmission::STATUS_RECOMMENDED_FOR_APPROVAL,
            'iso_validation_status' => DocumentSubmission::ISO_VALIDATED,
            'assistant_remarks' => 'Ready for final approval.',
        ])
        ->assertRedirect(route('submissions.show', $submission));

    $this->actingAs($context['head'])
        ->get(route('submissions.show', $submission))
        ->assertOk()
        ->assertSee('Head QUAMES final review');

    $this->post(route('submissions.head-review', $submission), [
        'status' => DocumentSubmission::STATUS_APPROVED,
        'head_remarks' => 'Approved after review.',
    ])->assertRedirect(route('submissions.show', $submission));

    $approved = $submission->fresh();
    expect($approved->status)->toBe(DocumentSubmission::STATUS_APPROVED)
        ->and($approved->approved_at)->not->toBeNull()
        ->and($approved->head_reviewed_by)->toBe($context['head']->id)
        ->and($approved->head_remarks)->toBe('Approved after review.')
        ->and($approved->timeliness_classification)->toBe('Early')
        ->and($approved->correction_count)->toBe(2);
});

it('allows Head QUAMES to finalize legacy recommended submissions', function () {
    $context = createStepThreeFixture();
    $submission = createStepThreeSubmission(
        $context['faculty'],
        $context['requirement'],
        $context['reference'],
        ['status' => DocumentSubmission::STATUS_RECOMMENDED],
    );

    $this->actingAs($context['head'])
        ->get(route('submissions.show', $submission))
        ->assertOk()
        ->assertSee('Head QUAMES final review');

    $this->post(route('submissions.head-review', $submission), [
        'status' => DocumentSubmission::STATUS_REJECTED,
        'head_remarks' => 'Returned for additional review.',
    ])->assertRedirect(route('submissions.show', $submission));

    expect($submission->fresh()->status)->toBe(DocumentSubmission::STATUS_REJECTED);
});

it('allows Head QUAMES to make final approval and calculates timeliness from the initial submission', function (
    string $initialSubmittedAt,
    string $classification,
) {
    $context = createStepThreeFixture();
    $submission = createStepThreeSubmission(
        $context['faculty'],
        $context['requirement'],
        $context['reference'],
        [
            'status' => DocumentSubmission::STATUS_RECOMMENDED_FOR_APPROVAL,
            'initial_submitted_at' => Carbon::parse($initialSubmittedAt),
        ],
    );

    $this->actingAs($context['head'])
        ->post(route('submissions.head-review', $submission), [
            'status' => DocumentSubmission::STATUS_APPROVED,
            'head_remarks' => 'Final approval recorded.',
        ])
        ->assertRedirect(route('submissions.show', $submission));

    $approved = $submission->fresh();

    expect($approved->status)->toBe(DocumentSubmission::STATUS_APPROVED)
        ->and($approved->timeliness_classification)->toBe($classification)
        ->and($approved->approved_at)->not->toBeNull()
        ->and($approved->head_reviewed_by)->toBe($context['head']->id);
})->with([
    'early submission' => ['2026-12-09 16:00:00', 'Early'],
    'on-time submission' => ['2026-12-10 08:00:00', 'On-time'],
    'late submission' => ['2026-12-11 08:00:00', 'Late'],
]);

it('recalculates approved submission timeliness after a deadline extension', function () {
    $context = createStepThreeFixture();
    $context['requirement']->update(['due_date' => '2026-12-10']);
    $initialDates = [
        '2026-12-09 08:00:00' => 'Early',
        '2026-12-10 08:00:00' => 'On-time',
        '2026-12-11 08:00:00' => 'Late',
    ];
    $submissions = [];

    foreach ($initialDates as $initialDate => $classification) {
        $submissions[$classification] = createStepThreeSubmission(
            $context['faculty'],
            $context['requirement'],
            $context['reference'],
            [
                'status' => DocumentSubmission::STATUS_APPROVED,
                'initial_submitted_at' => Carbon::parse($initialDate),
                'timeliness_classification' => $classification,
            ],
        );
    }

    $this->actingAs($context['head'])
        ->put(route('requirements.update', $context['requirement']), [
            'title' => $context['requirement']->title,
            'document_type' => $context['requirement']->document_type,
            'academic_period' => $context['requirement']->academic_period,
            'program' => 'BSIT',
            'due_date' => '2026-12-11',
            'description' => '',
            'reason' => 'One additional day was approved.',
        ])
        ->assertRedirect(route('requirements.index'));

    expect($submissions['Early']->fresh()->timeliness_classification)->toBe('Early')
        ->and($submissions['On-time']->fresh()->timeliness_classification)->toBe('Early')
        ->and($submissions['Late']->fresh()->timeliness_classification)->toBe('On-time')
        ->and($submissions['On-time']->fresh()->initial_submitted_at->toDateString())->toBe('2026-12-10');

    $this->assertDatabaseHas('deadline_change_logs', [
        'document_requirement_id' => $context['requirement']->id,
        'reason' => 'One additional day was approved.',
        'changed_by' => $context['head']->id,
    ]);

    $classificationHistory = $submissions['On-time']->histories()
        ->where('action', DocumentSubmissionHistory::ACTION_TIMELINESS_RECALCULATED)
        ->firstOrFail();

    expect($classificationHistory->previous_timeliness_classification)->toBe('On-time')
        ->and($classificationHistory->new_timeliness_classification)->toBe('Early')
        ->and($classificationHistory->previous_due_date->toDateString())->toBe('2026-12-10')
        ->and($classificationHistory->new_due_date->toDateString())->toBe('2026-12-11');

    $this->put(route('requirements.update', $context['requirement']), [
        'title' => $context['requirement']->title,
        'document_type' => $context['requirement']->document_type,
        'academic_period' => $context['requirement']->academic_period,
        'program' => 'BSIT',
        'due_date' => '',
        'description' => '',
        'reason' => 'The deadline was withdrawn by the Head QUAMES.',
    ])->assertRedirect(route('requirements.index'))
        ->assertSessionHasNoErrors();

    expect($submissions['On-time']->fresh()->timeliness_classification)->toBeNull();

    $clearedDeadlineHistory = $submissions['On-time']->histories()
        ->where('action', DocumentSubmissionHistory::ACTION_TIMELINESS_RECALCULATED)
        ->latest('id')
        ->firstOrFail();

    expect($clearedDeadlineHistory->previous_timeliness_classification)->toBe('Early')
        ->and($clearedDeadlineHistory->new_timeliness_classification)->toBeNull()
        ->and($clearedDeadlineHistory->previous_due_date->toDateString())->toBe('2026-12-11')
        ->and($clearedDeadlineHistory->new_due_date)->toBeNull();
});

it('shows a Head QUAMES deadline update as a pending Faculty deliverable', function () {
    $this->travelTo('2026-12-09 12:00:00');
    $context = createStepThreeFixture();

    $this->actingAs($context['head'])
        ->put(route('requirements.update', $context['requirement']), [
            'title' => 'Faculty Portfolio',
            'document_type' => 'Portfolio',
            'academic_period' => '2026-2027',
            'program' => 'BSIT',
            'due_date' => '2026-12-12',
            'description' => '',
            'reason' => 'Deadline adjusted for faculty.',
        ])
        ->assertRedirect(route('requirements.index'));

    $this->actingAs($context['faculty'])
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Requirements to submit')
        ->assertSee('Faculty Portfolio')
        ->assertSee('Dec 12, 2026')
        ->assertSee('Due in 3 days');

    $this->get(route('submissions.index'))
        ->assertOk()
        ->assertSee('Pending requirements')
        ->assertSee('Due in 3 days');

    $this->get(route('submissions.create', ['document_requirement_id' => $context['requirement']->id]))
        ->assertOk()
        ->assertSee('Faculty Portfolio')
        ->assertSee('selected', false);
});

it('forbids users outside their review role from changing submission decisions', function (
    string $role,
    string $routeName,
    array $payload,
    string $status,
) {
    $context = createStepThreeFixture();
    $submission = createStepThreeSubmission(
        $context['faculty'],
        $context['requirement'],
        $context['reference'],
        ['status' => $status],
    );
    $actor = match ($role) {
        User::ROLE_FACULTY => $context['faculty'],
        User::ROLE_ASSISTANT_QUAMES => $context['assistant'],
        default => $context['head'],
    };

    $this->actingAs($actor)
        ->post(route($routeName, $submission), $payload)
        ->assertForbidden();
})->with([
    'faculty cannot assistant-review' => [
        User::ROLE_FACULTY,
        'submissions.assistant-review',
        [
            'status' => DocumentSubmission::STATUS_NEEDS_CORRECTION,
            'iso_validation_status' => DocumentSubmission::ISO_VALIDATED,
        ],
        DocumentSubmission::STATUS_SUBMITTED,
    ],
    'assistant cannot make final decisions' => [
        User::ROLE_ASSISTANT_QUAMES,
        'submissions.head-review',
        ['status' => DocumentSubmission::STATUS_APPROVED],
        DocumentSubmission::STATUS_RECOMMENDED_FOR_APPROVAL,
    ],
    'Head QUAMES cannot perform assistant review' => [
        User::ROLE_HEAD_QUAMES,
        'submissions.assistant-review',
        [
            'status' => DocumentSubmission::STATUS_RECOMMENDED_FOR_APPROVAL,
            'iso_validation_status' => DocumentSubmission::ISO_VALIDATED,
        ],
        DocumentSubmission::STATUS_SUBMITTED,
    ],
    'Head QUAMES cannot final-review before recommendation' => [
        User::ROLE_HEAD_QUAMES,
        'submissions.head-review',
        ['status' => DocumentSubmission::STATUS_APPROVED],
        DocumentSubmission::STATUS_UNDER_REVIEW,
    ],
]);

it('restricts ISO reference management to Head QUAMES', function () {
    $context = createStepThreeFixture();

    $this->actingAs($context['head'])
        ->post(route('iso-references.store'), [
            'document_code' => 'ISO 19011:2018',
            'title' => 'Guidelines for auditing management systems',
            'latest_revision' => '2018',
            'effective_date' => '2018-07-03',
            'is_active' => true,
        ])
        ->assertRedirect(route('iso-references.index'));

    $this->actingAs($context['assistant'])
        ->get(route('iso-references.index'))
        ->assertForbidden();

    $this->assertDatabaseHas('iso_document_references', [
        'document_code' => 'ISO 19011:2018',
        'latest_revision' => '2018',
    ]);

    $reference = IsoDocumentReference::where('document_code', 'ISO 19011:2018')->firstOrFail();

    $this->actingAs($context['head'])
        ->put(route('iso-references.update', $reference), [
            'document_code' => $reference->document_code,
            'title' => 'Auditing management systems',
            'latest_revision' => '2025',
            'effective_date' => '2025-01-01',
            'is_active' => true,
        ])
        ->assertRedirect(route('iso-references.index'));

    $this->assertDatabaseHas('iso_document_references', [
        'id' => $reference->id,
        'latest_revision' => '2025',
    ]);
});

it('restricts submission creation to faculty accounts', function (string $role) {
    $context = createStepThreeFixture();
    $actor = match ($role) {
        User::ROLE_HEAD_QUAMES => $context['head'],
        default => $context['assistant'],
    };

    $this->actingAs($actor)
        ->post(route('submissions.store'), stepThreeSubmissionPayload(
            $context['requirement'],
            $context['reference'],
            UploadedFile::fake()->create('unauthorized.pdf', 10, 'application/pdf'),
        ))
        ->assertForbidden();

    $this->assertDatabaseCount('document_submissions', 0);
})->with([
    'Head QUAMES' => User::ROLE_HEAD_QUAMES,
    'Assistant QUAMES' => User::ROLE_ASSISTANT_QUAMES,
]);

it('limits the Head QUAMES submission status filter to final review statuses', function () {
    $context = createStepThreeFixture();

    $this->actingAs($context['head'])
        ->get(route('submissions.index'))
        ->assertOk()
        ->assertSee('recommended_for_approval')
        ->assertSee('approved')
        ->assertSee('rejected')
        ->assertDontSee('<option value="submitted">', false);

    $this->get(route('submissions.index', ['status' => DocumentSubmission::STATUS_UNDER_REVIEW]))
        ->assertSessionHasErrors('status');
});

it('shows separate deadline, timeliness, and correction metrics on dashboards', function () {
    $this->travelTo('2026-12-09 12:00:00');
    $context = createStepThreeFixture();
    $context['requirement']->update(['due_date' => '2026-12-09']);
    createStepThreeSubmission(
        $context['faculty'],
        $context['requirement'],
        $context['reference'],
        [
            'status' => DocumentSubmission::STATUS_APPROVED,
            'timeliness_classification' => 'Early',
            'correction_count' => 2,
        ],
    );
    $nextRequirement = DocumentRequirement::create([
        'title' => 'Upcoming Faculty Report',
        'document_type' => 'Report',
        'academic_period' => '2026-2027',
        'program' => 'BSIT',
        'due_date' => '2026-12-11',
        'created_by' => $context['head']->id,
    ]);

    $this->actingAs($context['faculty'])
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Timeliness')
        ->assertSee('Correction frequency')
        ->assertSee('Upcoming requirements')
        ->assertSee('dashboard-summary', false)
        ->assertSee('dashboard-table', false)
        ->assertSee('Due today')
        ->assertSee('Due in 2 days')
        ->assertSee($nextRequirement->title)
        ->assertSee('Total submissions')
        ->assertSee('Pending review')
        ->assertSee('Recommended')
        ->assertSee('Needs correction')
        ->assertSee('Overdue / upcoming deadlines')
        ->assertViewHas('submissionSummary', fn (array $summary): bool => $summary['total'] === 1
            && $summary['pending_review'] === 0
            && $summary['approved'] === 1
            && $summary['overdue_deadlines'] === 0
            && $summary['upcoming_deadlines'] === 1
            && $summary['today_deadlines'] === 1);
});

it('renders live analytics metrics and breakdowns from submissions and deadlines', function () {
    $this->travelTo('2026-12-09 12:00:00');
    $context = createStepThreeFixture();
    DocumentRequirement::create([
        'title' => 'Past deadline item',
        'document_type' => 'Legacy assessment',
        'academic_period' => '2026-2027',
        'program' => 'BSIT',
        'due_date' => '2026-12-08',
        'created_by' => $context['head']->id,
    ]);
    DocumentRequirement::create([
        'title' => 'Deadline today item',
        'document_type' => 'Report',
        'academic_period' => '2026-2027',
        'program' => 'BSIT',
        'due_date' => '2026-12-09',
        'created_by' => $context['head']->id,
    ]);
    foreach ([
        DocumentSubmission::STATUS_SUBMITTED,
        DocumentSubmission::STATUS_UNDER_REVIEW,
        DocumentSubmission::STATUS_RECOMMENDED_FOR_APPROVAL,
        DocumentSubmission::STATUS_RECOMMENDED,
        DocumentSubmission::STATUS_APPROVED,
        DocumentSubmission::STATUS_NEEDS_CORRECTION,
    ] as $status) {
        createStepThreeSubmission(
            $context['faculty'],
            $context['requirement'],
            $context['reference'],
            ['status' => $status],
        );
    }

    $response = $this->actingAs($context['head'])->get(route('analytics'));

    $response->assertOk()
        ->assertSee('Analytics & compliance summary')
        ->assertSee('Submissions by document type')
        ->assertSee('Portfolio')
        ->assertSee('Submissions by status')
        ->assertSee('Submissions by program')
        ->assertSee('BSIT')
        ->assertViewHas('metrics', fn (array $metrics): bool => $metrics['total_submissions'] === 6
            && $metrics['pending_review'] === 2
            && $metrics['recommended'] === 2
            && $metrics['approved'] === 1
            && $metrics['needs_correction'] === 1
            && $metrics['deadlines'] === ['overdue' => 1, 'today' => 1, 'upcoming' => 1])
        ->assertViewHas('documentTypeBreakdown', fn ($rows): bool => $rows->contains(
            fn (array $row): bool => $row['label'] === 'Portfolio' && $row['total'] === 6,
        ))
        ->assertViewHas('programBreakdown', fn ($rows): bool => $rows->contains(
            fn ($row): bool => $row->label === 'BSIT' && (int) $row->total === 6,
        ));
});

it('seeds a clean demo state idempotently', function () {
    Storage::fake('local');
    $this->seed(DemoPresentationSeeder::class);
    $this->seed(DemoPresentationSeeder::class);

    $this->assertDatabaseCount('iso_document_references', 3);
    $this->assertDatabaseCount('document_requirements', 8);
    $this->assertDatabaseCount('document_submissions', 0);
    $this->assertDatabaseCount('deadline_change_logs', 0);
    $this->assertDatabaseCount('document_submission_histories', 0);

    $this->assertDatabaseHas('iso_document_references', [
        'document_code' => 'ISO 9001:2015',
        'is_active' => true,
    ]);

    expect(Storage::disk('local')->allFiles())->toBeEmpty();
});
