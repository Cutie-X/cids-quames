<?php

use App\Models\DeadlineChangeLog;
use App\Models\DocumentRequirement;
use App\Models\IsoDocumentReference;
use App\Models\User;
use Database\Seeders\DemoPresentationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('renders the shared collapsible sidebar on Step 2 pages', function (string $routeName, string $role) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)
        ->get(route($routeName))
        ->assertOk()
        ->assertSee('data-sidebar-toggle', false)
        ->assertSee('id="sidebar"', false)
        ->assertSee('href="'.route('requirements.index').'"', false)
        ->assertSee('css/app.css', false);
})->with([
    'requirements page' => ['requirements.index', User::ROLE_FACULTY],
    'faculty directory' => ['faculty.index', User::ROLE_HEAD_QUAMES],
]);

it('allows Head QUAMES to create a faculty account', function () {
    $head = User::factory()->create(['role' => User::ROLE_HEAD_QUAMES]);

    $this->actingAs($head)
        ->post(route('faculty.store'), [
            'name' => 'Morgan Rivera',
            'email' => 'morgan.rivera@example.test',
            'password' => 'FacultyAccount2026!',
            'password_confirmation' => 'FacultyAccount2026!',
            'program' => 'BSIT',
            'employment_type' => 'Part-Time',
            'subject_assignments' => 'IT 201, IT 304',
        ])
        ->assertRedirect(route('faculty.index'))
        ->assertSessionHas('status', 'Faculty account created.');

    $faculty = User::where('email', 'morgan.rivera@example.test')->firstOrFail();

    expect($faculty->role)->toBe(User::ROLE_FACULTY)
        ->and($faculty->program)->toBe('BSIT')
        ->and($faculty->employment_type)->toBe('Part-Time')
        ->and($faculty->subject_assignments)->toBe('IT 201, IT 304')
        ->and(Hash::check('FacultyAccount2026!', $faculty->password))->toBeTrue();
});

it('allows Head QUAMES to create and reassign program-scoped Assistant accounts without granting Head access', function () {
    $head = User::factory()->create(['role' => User::ROLE_HEAD_QUAMES]);

    $this->actingAs($head)
        ->from(route('faculty.create'))
        ->post(route('faculty.store'), [
            'name' => 'Invalid Head Account',
            'email' => 'invalid.head@example.test',
            'password' => 'FacultyAccount2026!',
            'password_confirmation' => 'FacultyAccount2026!',
            'role' => User::ROLE_HEAD_QUAMES,
            'program' => 'BSIT',
        ])
        ->assertRedirect(route('faculty.create'))
        ->assertSessionHasErrors(['role']);

    $this->post(route('faculty.store'), [
        'name' => 'BSIS Assistant',
        'email' => 'assistant.bsis@example.test',
        'password' => 'AssistantAccount2026!',
        'password_confirmation' => 'AssistantAccount2026!',
        'role' => User::ROLE_ASSISTANT_QUAMES,
        'program' => 'BSIS',
    ])
        ->assertRedirect(route('faculty.index'))
        ->assertSessionHas('status', 'Assistant QUAMES account created.');

    $assistant = User::where('email', 'assistant.bsis@example.test')->firstOrFail();

    expect($assistant->role)->toBe(User::ROLE_ASSISTANT_QUAMES)
        ->and($assistant->program)->toBe('BSIS')
        ->and($assistant->employment_type)->toBeNull();

    $this->put(route('faculty.update', $assistant), [
        'name' => 'Converted Faculty',
        'email' => $assistant->email,
        'password' => '',
        'password_confirmation' => '',
        'role' => User::ROLE_FACULTY,
        'program' => 'BSIT',
        'employment_type' => 'Regular',
        'subject_assignments' => 'IT 201',
    ])->assertRedirect(route('faculty.index'))
        ->assertSessionHas('status', 'Faculty account updated.');

    $this->assertDatabaseHas('users', [
        'id' => $assistant->id,
        'role' => User::ROLE_FACULTY,
        'program' => 'BSIT',
        'employment_type' => 'Regular',
        'subject_assignments' => 'IT 201',
    ]);
});

it('forbids non-Head roles from the faculty directory', function (string $role) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)
        ->get(route('faculty.index'))
        ->assertForbidden();
})->with([
    'assistant' => User::ROLE_ASSISTANT_QUAMES,
    'faculty' => User::ROLE_FACULTY,
]);

it('forbids non-Head roles from creating faculty accounts', function (string $role) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)
        ->post(route('faculty.store'), [
            'name' => 'Unauthorized Account',
            'email' => 'unauthorized@example.test',
            'password' => 'FacultyAccount2026!',
            'password_confirmation' => 'FacultyAccount2026!',
            'program' => 'BSIS',
            'employment_type' => 'Regular',
        ])
        ->assertForbidden();

    $this->assertDatabaseMissing('users', ['email' => 'unauthorized@example.test']);
})->with([
    'assistant' => User::ROLE_ASSISTANT_QUAMES,
    'faculty' => User::ROLE_FACULTY,
]);

it('allows Head QUAMES to edit faculty account information', function () {
    $head = User::factory()->create(['role' => User::ROLE_HEAD_QUAMES]);
    $faculty = User::factory()->create([
        'role' => User::ROLE_FACULTY,
        'program' => 'BSIT',
        'subject_assignments' => 'IT 201',
    ]);

    $this->actingAs($head)
        ->put(route('faculty.update', $faculty), [
            'name' => 'Updated Faculty',
            'email' => $faculty->email,
            'program' => 'BSIS',
            'employment_type' => 'Regular',
            'subject_assignments' => 'IS 301',
            'password' => '',
            'password_confirmation' => '',
        ])
        ->assertRedirect(route('faculty.index'));

    $this->assertDatabaseHas('users', [
        'id' => $faculty->id,
        'name' => 'Updated Faculty',
        'program' => 'BSIS',
        'subject_assignments' => 'IS 301',
        'role' => User::ROLE_FACULTY,
    ]);
});

it('allows Head QUAMES to trash and restore requirements while preserving their records', function () {
    $head = User::factory()->create(['role' => User::ROLE_HEAD_QUAMES]);
    $requirement = DocumentRequirement::create([
        'title' => 'Archived requirement',
        'document_type' => 'Syllabus',
        'academic_period' => '2026-2027',
        'program' => null,
        'due_date' => null,
        'created_by' => $head->id,
    ]);

    $this->actingAs($head)
        ->delete(route('requirements.destroy', $requirement))
        ->assertRedirect(route('requirements.index'));

    $this->assertSoftDeleted('document_requirements', ['id' => $requirement->id]);
    $this->get(route('requirements.index', ['trash' => 1]))
        ->assertOk()
        ->assertSee('Archived requirement')
        ->assertSee('Restore');

    $this->post(route('requirements.restore', $requirement->id))
        ->assertRedirect(route('requirements.index', ['trash' => 1]));

    $this->assertNotSoftDeleted('document_requirements', ['id' => $requirement->id]);
});

it('allows Head QUAMES to trash and restore ISO references', function () {
    $head = User::factory()->create(['role' => User::ROLE_HEAD_QUAMES]);
    $reference = IsoDocumentReference::create([
        'document_code' => 'ISO TEST',
        'title' => 'Reference for archive test',
        'latest_revision' => '1',
        'effective_date' => '2026-01-01',
        'is_active' => true,
    ]);

    $this->actingAs($head)
        ->delete(route('iso-references.destroy', $reference))
        ->assertRedirect(route('iso-references.index'));

    $this->assertSoftDeleted('iso_document_references', ['id' => $reference->id]);
    $this->get(route('iso-references.index', ['trash' => 1]))
        ->assertOk()
        ->assertSee('ISO TEST')
        ->assertSee('Restore');

    $this->post(route('iso-references.restore', $reference->id))
        ->assertRedirect(route('iso-references.index', ['trash' => 1]));

    $this->assertNotSoftDeleted('iso_document_references', ['id' => $reference->id]);
});

it('allows Head QUAMES to archive and restore faculty accounts without deleting the account', function () {
    $head = User::factory()->create(['role' => User::ROLE_HEAD_QUAMES]);
    $faculty = User::factory()->create([
        'role' => User::ROLE_FACULTY,
        'name' => 'Archived Faculty',
    ]);

    $this->actingAs($head)
        ->delete(route('faculty.destroy', $faculty))
        ->assertRedirect(route('faculty.index'));

    $this->assertSoftDeleted('users', ['id' => $faculty->id]);
    $this->get(route('faculty.index', ['trash' => 1]))
        ->assertOk()
        ->assertSee('Archived Faculty')
        ->assertSee('Restore');

    $this->post(route('faculty.restore', $faculty->id))
        ->assertRedirect(route('faculty.index', ['trash' => 1]));

    $this->assertNotSoftDeleted('users', ['id' => $faculty->id]);
});

it('forbids non-Head roles from trashing editable management resources', function () {
    $head = User::factory()->create(['role' => User::ROLE_HEAD_QUAMES]);
    $assistant = User::factory()->create(['role' => User::ROLE_ASSISTANT_QUAMES]);
    $faculty = User::factory()->create(['role' => User::ROLE_FACULTY]);
    $requirement = DocumentRequirement::create([
        'title' => 'Protected requirement',
        'document_type' => 'Syllabus',
        'academic_period' => '2026-2027',
        'created_by' => $head->id,
    ]);
    $reference = IsoDocumentReference::create([
        'document_code' => 'ISO PROTECTED',
        'title' => 'Protected reference',
        'latest_revision' => '1',
        'effective_date' => '2026-01-01',
        'is_active' => true,
    ]);

    $this->actingAs($assistant)
        ->delete(route('requirements.destroy', $requirement))
        ->assertForbidden();
    $this->delete(route('iso-references.destroy', $reference))
        ->assertForbidden();
    $this->delete(route('faculty.destroy', $faculty))
        ->assertForbidden();

    $this->assertNotSoftDeleted('document_requirements', ['id' => $requirement->id]);
    $this->assertNotSoftDeleted('iso_document_references', ['id' => $reference->id]);
    $this->assertNotSoftDeleted('users', ['id' => $faculty->id]);

    $this->actingAs($head)
        ->delete(route('requirements.destroy', $requirement))
        ->assertRedirect(route('requirements.index'));
    $this->delete(route('iso-references.destroy', $reference))
        ->assertRedirect(route('iso-references.index'));
    $this->delete(route('faculty.destroy', $faculty))
        ->assertRedirect(route('faculty.index'));

    $this->actingAs($assistant)
        ->post(route('requirements.restore', $requirement->id))
        ->assertForbidden();
    $this->post(route('iso-references.restore', $reference->id))
        ->assertForbidden();
    $this->post(route('faculty.restore', $faculty->id))
        ->assertForbidden();

    $this->assertSoftDeleted('document_requirements', ['id' => $requirement->id]);
    $this->assertSoftDeleted('iso_document_references', ['id' => $reference->id]);
    $this->assertSoftDeleted('users', ['id' => $faculty->id]);
});

it('prevents Head QUAMES from archiving their own account', function () {
    $head = User::factory()->create(['role' => User::ROLE_HEAD_QUAMES]);

    $this->actingAs($head)
        ->delete(route('faculty.destroy', $head))
        ->assertForbidden();

    $this->assertNotSoftDeleted('users', ['id' => $head->id]);
});

it('allows Head QUAMES to create a requirement and update its deadline with an audit log', function () {
    $head = User::factory()->create(['role' => User::ROLE_HEAD_QUAMES]);

    $this->actingAs($head)
        ->post(route('requirements.store'), [
            'title' => 'Annual Faculty Portfolio',
            'document_type' => 'Faculty portfolio',
            'academic_period' => '2026-2027',
            'program' => null,
            'due_date' => '2027-01-15',
            'description' => 'Submit the annual faculty portfolio.',
        ])
        ->assertRedirect(route('requirements.index'))
        ->assertSessionHas('status', 'Document requirement created.');

    $requirement = DocumentRequirement::where('title', 'Annual Faculty Portfolio')->firstOrFail();

    $this->actingAs($head)
        ->put(route('requirements.update', $requirement), [
            'title' => $requirement->title,
            'document_type' => $requirement->document_type,
            'academic_period' => $requirement->academic_period,
            'program' => null,
            'due_date' => '2027-01-22',
            'description' => $requirement->description,
            'reason' => 'Additional time is needed to compile supporting evidence.',
        ])
        ->assertRedirect(route('requirements.index'))
        ->assertSessionHas('status', 'Document requirement updated.');

    $this->get(route('requirements.index'))
        ->assertOk()
        ->assertSee('Additional time is needed to compile supporting evidence.');

    $this->assertDatabaseHas('document_requirements', [
        'id' => $requirement->id,
        'created_by' => $head->id,
    ]);
    expect($requirement->fresh()->due_date->toDateString())->toBe('2027-01-22');
    $change = DeadlineChangeLog::where('document_requirement_id', $requirement->id)->firstOrFail();

    expect($change->previous_due_date->toDateString())->toBe('2027-01-15')
        ->and($change->new_due_date->toDateString())->toBe('2027-01-22')
        ->and($change->reason)->toBe('Additional time is needed to compile supporting evidence.')
        ->and($change->changed_by)->toBe($head->id);
});

it('assigns requirements by faculty profile, subject, employment type, and academic semester', function () {
    $head = User::factory()->create(['role' => User::ROLE_HEAD_QUAMES]);
    $matchingFaculty = User::factory()->create([
        'role' => User::ROLE_FACULTY,
        'program' => 'BSIT',
        'employment_type' => 'Regular',
        'subject_assignments' => 'IT 201, IT 304',
    ]);
    $wrongSubjectFaculty = User::factory()->create([
        'role' => User::ROLE_FACULTY,
        'program' => 'BSIT',
        'employment_type' => 'Regular',
        'subject_assignments' => 'IT 2010',
    ]);
    $wrongEmploymentFaculty = User::factory()->create([
        'role' => User::ROLE_FACULTY,
        'program' => 'BSIT',
        'employment_type' => 'Part-Time',
        'subject_assignments' => 'IT 201',
    ]);
    $wrongProgramFaculty = User::factory()->create([
        'role' => User::ROLE_FACULTY,
        'program' => 'BSIS',
        'employment_type' => 'Regular',
        'subject_assignments' => 'IT 201',
    ]);

    $this->actingAs($head)
        ->post(route('requirements.store'), [
            'title' => 'First Semester IT 201 Syllabus',
            'document_type' => 'Syllabus',
            'academic_period' => '2026-2027',
            'semester' => 'First Semester',
            'program' => 'BSIT',
            'employment_type' => 'Regular',
            'subjects' => 'IT 201',
            'due_date' => '2027-01-15',
        ])
        ->assertRedirect(route('requirements.index'))
        ->assertSessionHasNoErrors();

    $requirement = DocumentRequirement::where('title', 'First Semester IT 201 Syllabus')->firstOrFail();

    expect($requirement->isAssignedToFaculty($matchingFaculty))->toBeTrue()
        ->and($requirement->isAssignedToFaculty($wrongSubjectFaculty))->toBeFalse()
        ->and($requirement->isAssignedToFaculty($wrongEmploymentFaculty))->toBeFalse()
        ->and($requirement->isAssignedToFaculty($wrongProgramFaculty))->toBeFalse();

    $this->actingAs($matchingFaculty)
        ->get(route('requirements.index'))
        ->assertOk()
        ->assertSee('First Semester IT 201 Syllabus')
        ->assertSee('First Semester');

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('First Semester IT 201 Syllabus');

    $this->get(route('submissions.create'))
        ->assertOk()
        ->assertSee('First Semester IT 201 Syllabus');

    $reference = IsoDocumentReference::create([
        'document_code' => 'ISO TARGET TEST',
        'title' => 'Requirement target test reference',
        'latest_revision' => '1',
        'effective_date' => '2026-01-01',
        'is_active' => true,
    ]);
    Storage::fake('local');

    $this->actingAs($wrongSubjectFaculty)
        ->get(route('requirements.index'))
        ->assertOk()
        ->assertDontSee('First Semester IT 201 Syllabus');
    $this->post(route('submissions.store'), [
        'document_requirement_id' => $requirement->id,
        'iso_document_reference_id' => $reference->id,
        'selected_iso_revision' => '1',
        'file' => UploadedFile::fake()->create('syllabus.pdf', 12, 'application/pdf'),
    ])->assertSessionHasErrors(['document_requirement_id']);

    $this->assertDatabaseHas('notifications', [
        'notifiable_id' => $matchingFaculty->id,
    ]);
    $this->assertDatabaseMissing('notifications', [
        'notifiable_id' => $wrongSubjectFaculty->id,
    ]);
});

it('restricts a requirement to selected faculty and rejects non-faculty targets', function () {
    $head = User::factory()->create(['role' => User::ROLE_HEAD_QUAMES]);
    $faculty = User::factory()->create(['role' => User::ROLE_FACULTY, 'program' => 'BSIT']);
    $otherFaculty = User::factory()->create(['role' => User::ROLE_FACULTY, 'program' => 'BSIT']);

    $this->actingAs($head)
        ->from(route('requirements.create'))
        ->post(route('requirements.store'), [
            'title' => 'Selected Faculty Requirement',
            'document_type' => 'Workload',
            'academic_period' => '2026-2027',
            'semester' => 'Winter',
            'faculty_ids' => [$head->id],
        ])
        ->assertRedirect(route('requirements.create'))
        ->assertSessionHasErrors(['faculty_ids.0', 'semester']);

    $this->post(route('requirements.store'), [
        'title' => 'Selected Faculty Requirement',
        'document_type' => 'Workload',
        'academic_period' => '2026-2027',
        'semester' => 'Second Semester',
        'faculty_ids' => [$faculty->id],
    ])
        ->assertRedirect(route('requirements.index'))
        ->assertSessionHasNoErrors();

    $requirement = DocumentRequirement::where('title', 'Selected Faculty Requirement')->firstOrFail();

    expect($requirement->isAssignedToFaculty($faculty))->toBeTrue()
        ->and($requirement->isAssignedToFaculty($otherFaculty))->toBeFalse();

    $this->actingAs($otherFaculty)
        ->get(route('requirements.index'))
        ->assertOk()
        ->assertDontSee('Selected Faculty Requirement');

    $this->actingAs($faculty)
        ->get(route('requirements.index'))
        ->assertOk()
        ->assertSee('Selected Faculty Requirement');

    $this->actingAs($head)
        ->put(route('requirements.update', $requirement), [
            'title' => $requirement->title,
            'document_type' => $requirement->document_type,
            'academic_period' => $requirement->academic_period,
            'semester' => $requirement->semester,
            'program' => null,
            'employment_type' => null,
            'subjects' => '',
            'faculty_ids' => [$otherFaculty->id],
            'due_date' => null,
            'description' => '',
        ])
        ->assertRedirect(route('requirements.index'))
        ->assertSessionHasNoErrors();

    expect($requirement->fresh()->isAssignedToFaculty($faculty))->toBeFalse()
        ->and($requirement->fresh()->isAssignedToFaculty($otherFaculty))->toBeTrue();
});

it('allows Head QUAMES to select a standard document type and preserves legacy types when editing', function () {
    $head = User::factory()->create(['role' => User::ROLE_HEAD_QUAMES]);

    $this->actingAs($head)
        ->get(route('requirements.create'))
        ->assertOk()
        ->assertSee('<select id="document_type" name="document_type"', false)
        ->assertSee('value="Faculty Loading"', false)
        ->assertSee('value="Table of Specifications (TOS)"', false)
        ->assertSee('value="Class Records"', false);

    $this->post(route('requirements.store'), [
        'title' => 'Syllabus Standard',
        'document_type' => 'Syllabus',
        'academic_period' => '2026-2027',
        'program' => null,
        'due_date' => null,
    ])->assertRedirect(route('requirements.index'));

    $this->assertDatabaseHas('document_requirements', [
        'title' => 'Syllabus Standard',
        'document_type' => 'Syllabus',
    ]);

    $legacyRequirement = DocumentRequirement::create([
        'title' => 'Legacy Archive',
        'document_type' => 'Legacy archive format',
        'academic_period' => '2025-2026',
        'program' => null,
        'due_date' => null,
        'created_by' => $head->id,
    ]);
    $caseVariantRequirement = DocumentRequirement::create([
        'title' => 'Legacy Class Records',
        'document_type' => 'class records',
        'academic_period' => '2025-2026',
        'program' => null,
        'due_date' => null,
        'created_by' => $head->id,
    ]);

    $this->get(route('requirements.edit', $legacyRequirement))
        ->assertOk()
        ->assertSee('value="Legacy archive format" selected', false);

    $this->get(route('requirements.edit', $caseVariantRequirement))
        ->assertOk()
        ->assertSee('value="Class Records" selected', false)
        ->assertDontSee('value="class records"', false);

    $this->put(route('requirements.update', $caseVariantRequirement), [
        'title' => $caseVariantRequirement->title,
        'document_type' => 'Class Records',
        'academic_period' => $caseVariantRequirement->academic_period,
        'program' => null,
        'due_date' => null,
        'description' => '',
    ])->assertRedirect(route('requirements.index'))
        ->assertSessionHasNoErrors();

    expect($caseVariantRequirement->fresh()->document_type)->toBe('Class Records');

    $this->put(route('requirements.update', $legacyRequirement), [
        'title' => $legacyRequirement->title,
        'document_type' => $legacyRequirement->document_type,
        'academic_period' => $legacyRequirement->academic_period,
        'program' => null,
        'due_date' => null,
        'description' => '',
    ])->assertRedirect(route('requirements.index'));

    expect($legacyRequirement->fresh()->document_type)->toBe('Legacy archive format');
});

it('requires a reason and keeps the deadline unchanged when one is omitted', function () {
    $head = User::factory()->create(['role' => User::ROLE_HEAD_QUAMES]);
    $requirement = DocumentRequirement::create([
        'title' => 'Program Assessment',
        'document_type' => 'Assessment report',
        'academic_period' => '2026-2027',
        'due_date' => '2027-02-01',
        'created_by' => $head->id,
    ]);

    $this->actingAs($head)
        ->from(route('requirements.edit', $requirement))
        ->put(route('requirements.update', $requirement), [
            'title' => $requirement->title,
            'document_type' => $requirement->document_type,
            'academic_period' => $requirement->academic_period,
            'program' => null,
            'due_date' => '2027-02-08',
        ])
        ->assertRedirect(route('requirements.edit', $requirement))
        ->assertSessionHasErrors([
            'reason' => 'A reason is required when changing the deadline.',
        ]);

    expect($requirement->fresh()->due_date->toDateString())->toBe('2027-02-01');
    $this->assertDatabaseCount('deadline_change_logs', 0);
});

it('audits setting and clearing deadlines and requires a reason for either change', function () {
    $head = User::factory()->create(['role' => User::ROLE_HEAD_QUAMES]);
    $requirement = DocumentRequirement::create([
        'title' => 'Deadline Reset Test',
        'document_type' => 'Syllabus',
        'academic_period' => '2026-2027',
        'due_date' => null,
        'created_by' => $head->id,
    ]);

    $payload = [
        'title' => $requirement->title,
        'document_type' => $requirement->document_type,
        'academic_period' => $requirement->academic_period,
        'program' => null,
        'due_date' => '2027-02-01',
    ];

    $this->actingAs($head)
        ->from(route('requirements.edit', $requirement))
        ->put(route('requirements.update', $requirement), $payload)
        ->assertRedirect(route('requirements.edit', $requirement))
        ->assertSessionHasErrors(['reason']);

    $this->put(route('requirements.update', $requirement), [
        ...$payload,
        'reason' => 'An initial deadline was approved.',
    ])->assertRedirect(route('requirements.index'))
        ->assertSessionHasNoErrors();

    $change = DeadlineChangeLog::query()->where('document_requirement_id', $requirement->id)->firstOrFail();
    expect($change->previous_due_date)->toBeNull()
        ->and($change->new_due_date->toDateString())->toBe('2027-02-01');

    $this->from(route('requirements.edit', $requirement))
        ->put(route('requirements.update', $requirement), [
            ...$payload,
            'due_date' => '',
        ])
        ->assertRedirect(route('requirements.edit', $requirement))
        ->assertSessionHasErrors(['reason']);

    $this->put(route('requirements.update', $requirement), [
        ...$payload,
        'due_date' => '',
        'reason' => 'The requirement no longer has a deadline.',
    ])->assertRedirect(route('requirements.index'))
        ->assertSessionHasNoErrors();

    $changes = DeadlineChangeLog::query()
        ->where('document_requirement_id', $requirement->id)
        ->orderBy('id')
        ->get();

    expect($changes)->toHaveCount(2)
        ->and($changes->last()->previous_due_date->toDateString())->toBe('2027-02-01')
        ->and($changes->last()->new_due_date)->toBeNull();
});

it('shows requirements and deadline history in read-only mode to faculty and assistants', function (string $role) {
    $head = User::factory()->create(['role' => User::ROLE_HEAD_QUAMES]);
    $viewer = User::factory()->create([
        'role' => $role,
        'program' => 'BSIT',
    ]);
    User::factory()->create([
        'role' => User::ROLE_FACULTY,
        'program' => 'BSIT',
    ]);
    $requirement = DocumentRequirement::create([
        'title' => 'Course File Documentation',
        'document_type' => 'Course file',
        'academic_period' => '2026-2027',
        'program' => 'BSIT',
        'due_date' => '2027-03-01',
        'created_by' => $head->id,
    ]);
    DeadlineChangeLog::create([
        'document_requirement_id' => $requirement->id,
        'previous_due_date' => '2027-02-20',
        'new_due_date' => '2027-03-01',
        'reason' => 'Additional review time approved.',
        'changed_by' => $head->id,
    ]);

    $this->actingAs($viewer)
        ->get(route('requirements.index'))
        ->assertOk()
        ->assertSee('Course File Documentation')
        ->assertSee('Mar 1, 2027')
        ->assertSee('Additional review time approved.')
        ->assertDontSee('Add requirement')
        ->assertDontSee('Edit requirement');
})->with([
    'faculty' => User::ROLE_FACULTY,
    'assistant' => User::ROLE_ASSISTANT_QUAMES,
]);

it('limits Assistant QUAMES requirements and dashboard indicators to assigned-program faculty', function () {
    $head = User::factory()->create(['role' => User::ROLE_HEAD_QUAMES]);
    $assistant = User::factory()->create([
        'role' => User::ROLE_ASSISTANT_QUAMES,
        'program' => 'BSIT',
    ]);
    $bsitFaculty = User::factory()->create([
        'role' => User::ROLE_FACULTY,
        'program' => 'BSIT',
        'subject_assignments' => 'IT 201',
    ]);
    $bsisFaculty = User::factory()->create([
        'role' => User::ROLE_FACULTY,
        'program' => 'BSIS',
        'subject_assignments' => 'IS 301',
    ]);
    $bsitRequirement = DocumentRequirement::create([
        'title' => 'BSIT Assistant Requirement',
        'document_type' => 'Syllabus',
        'academic_period' => '2026-2027',
        'semester' => 'First Semester',
        'program' => 'BSIT',
        'subjects' => 'IT 201',
        'due_date' => '2027-01-15',
        'created_by' => $head->id,
    ]);
    $bsitRequirement->targetFaculty()->attach($bsitFaculty);
    DocumentRequirement::create([
        'title' => 'BSIS Assistant Requirement',
        'document_type' => 'Syllabus',
        'academic_period' => '2026-2027',
        'semester' => 'First Semester',
        'program' => 'BSIS',
        'subjects' => 'IS 301',
        'due_date' => '2027-01-15',
        'created_by' => $head->id,
    ])->targetFaculty()->attach($bsisFaculty);

    $this->actingAs($assistant)
        ->get(route('requirements.index'))
        ->assertOk()
        ->assertSee('BSIT Assistant Requirement')
        ->assertDontSee('BSIS Assistant Requirement');

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('BSIT Assistant Requirement')
        ->assertDontSee('BSIS Assistant Requirement');

    $this->get(route('repository.index'))
        ->assertOk();
});

it('forbids faculty and assistants from changing requirements', function (string $role) {
    $head = User::factory()->create(['role' => User::ROLE_HEAD_QUAMES]);
    $viewer = User::factory()->create(['role' => $role]);
    $requirement = DocumentRequirement::create([
        'title' => 'Course File Documentation',
        'document_type' => 'Course file',
        'academic_period' => '2026-2027',
        'due_date' => '2027-03-01',
        'created_by' => $head->id,
    ]);

    $this->actingAs($viewer)
        ->post(route('requirements.store'), [
            'title' => 'Unauthorized requirement',
            'document_type' => 'Report',
            'academic_period' => '2026-2027',
            'due_date' => '2027-04-01',
        ])
        ->assertForbidden();

    $this->actingAs($viewer)
        ->put(route('requirements.update', $requirement), [
            'title' => $requirement->title,
            'document_type' => $requirement->document_type,
            'academic_period' => $requirement->academic_period,
            'due_date' => '2027-03-08',
            'reason' => 'Unauthorized change',
        ])
        ->assertForbidden();

    $this->assertDatabaseMissing('document_requirements', ['title' => 'Unauthorized requirement']);
    expect($requirement->fresh()->due_date->toDateString())->toBe('2027-03-01');
})->with([
    'faculty' => User::ROLE_FACULTY,
    'assistant' => User::ROLE_ASSISTANT_QUAMES,
]);

it('seeds standard requirements with no submissions or deadline history', function () {
    $this->seed(DemoPresentationSeeder::class);
    $this->seed(DemoPresentationSeeder::class);

    $this->assertDatabaseCount('document_requirements', 8);
    $this->assertDatabaseCount('document_submissions', 0);
    $this->assertDatabaseCount('document_submission_histories', 0);
    $this->assertDatabaseCount('deadline_change_logs', 0);

    foreach ([
        'Faculty Loading',
        'Workload',
        'Syllabus',
        'Table of Specifications (TOS)',
        'Test Questionnaire (TQ)',
        'Report of Grades',
        'SPAR',
        'Class Records',
    ] as $title) {
        $this->assertDatabaseHas('document_requirements', [
            'title' => $title,
            'academic_period' => '2026-2027',
            'program' => null,
            'due_date' => null,
        ]);
    }
});
