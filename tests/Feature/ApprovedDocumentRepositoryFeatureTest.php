<?php

use App\Models\DocumentRequirement;
use App\Models\DocumentSubmission;
use App\Models\IsoDocumentReference;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows only the faculty member approved documents and supports searching', function () {
    $head = User::factory()->create(['role' => User::ROLE_HEAD_QUAMES]);
    $faculty = User::factory()->create([
        'name' => 'Riley Santos',
        'role' => User::ROLE_FACULTY,
        'program' => 'BSIT',
    ]);
    $otherFaculty = User::factory()->create([
        'name' => 'Jordan Reyes',
        'role' => User::ROLE_FACULTY,
        'program' => 'BSIS',
    ]);
    $requirement = DocumentRequirement::create([
        'title' => 'Annual Syllabus',
        'document_type' => 'Syllabus',
        'academic_period' => '2026-2027',
        'program' => null,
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
        'file_path' => 'document-submissions/riley.pdf',
        'original_filename' => 'riley-syllabus.pdf',
        'status' => DocumentSubmission::STATUS_APPROVED,
        'initial_submitted_at' => '2026-12-01 09:00:00',
        'last_submitted_at' => '2026-12-01 09:00:00',
        'approved_at' => '2026-12-02 09:00:00',
        'timeliness_classification' => 'Early',
    ]);
    DocumentSubmission::create([
        'user_id' => $otherFaculty->id,
        'document_requirement_id' => $requirement->id,
        'iso_document_reference_id' => $reference->id,
        'selected_iso_revision' => '2015',
        'iso_validation_status' => DocumentSubmission::ISO_VALIDATED,
        'file_path' => 'document-submissions/jordan.pdf',
        'original_filename' => 'jordan-syllabus.pdf',
        'status' => DocumentSubmission::STATUS_APPROVED,
        'initial_submitted_at' => '2026-12-01 09:00:00',
        'last_submitted_at' => '2026-12-01 09:00:00',
        'approved_at' => '2026-12-02 09:00:00',
        'timeliness_classification' => 'On-time',
    ]);

    $this->actingAs($faculty)
        ->get(route('repository.index'))
        ->assertOk()
        ->assertSee('riley-syllabus.pdf')
        ->assertDontSee('jordan-syllabus.pdf');

    $this->get(route('repository.index', ['q' => 'ISO 9001']))
        ->assertOk()
        ->assertSee('Annual Syllabus');
});
