<?php

use App\Models\DocumentRequirement;
use App\Models\DocumentSubmission;
use App\Models\IsoDocumentReference;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('exports approved submissions as a safe downloadable CSV for Head QUAMES', function () {
    $head = User::factory()->create(['role' => User::ROLE_HEAD_QUAMES]);
    $faculty = User::factory()->create([
        'name' => '=HYPERLINK("https://example.test","Click")',
        'role' => User::ROLE_FACULTY,
        'program' => 'BSIT',
    ]);
    $requirement = DocumentRequirement::create([
        'title' => 'Annual Syllabus',
        'document_type' => 'Syllabus',
        'academic_period' => '2026-2027',
        'created_by' => $head->id,
    ]);
    $reference = IsoDocumentReference::create([
        'document_code' => 'ISO 9001:2015',
        'title' => 'Quality management systems',
        'latest_revision' => '2015',
        'effective_date' => '2015-09-15',
        'is_active' => true,
    ]);
    DocumentSubmission::create([
        'user_id' => $faculty->id,
        'document_requirement_id' => $requirement->id,
        'iso_document_reference_id' => $reference->id,
        'selected_iso_revision' => '2015',
        'iso_validation_status' => DocumentSubmission::ISO_VALIDATED,
        'file_path' => 'document-submissions/approved.pdf',
        'original_filename' => 'approved.pdf',
        'status' => DocumentSubmission::STATUS_APPROVED,
        'initial_submitted_at' => '2026-12-01 09:00:00',
        'last_submitted_at' => '2026-12-01 09:00:00',
        'approved_at' => '2026-12-02 09:00:00',
        'timeliness_classification' => 'Early',
    ]);

    $response = $this->actingAs($head)->get(route('analytics.export'));

    $response->assertOk()->assertDownload();
    expect($response->streamedContent())
        ->toContain('Faculty,Email,Program,Requirement')
        ->toContain('Annual Syllabus')
        ->toContain("'=HYPERLINK");
});

it('forbids faculty from exporting compliance reports', function () {
    $faculty = User::factory()->create(['role' => User::ROLE_FACULTY]);

    $this->actingAs($faculty)
        ->get(route('analytics.export'))
        ->assertForbidden();
});
