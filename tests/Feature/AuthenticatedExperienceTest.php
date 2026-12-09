<?php

use App\Models\DocumentRequirement;
use App\Models\User;
use Database\Seeders\DemoPresentationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('signs in valid users and sends them to the dashboard', function () {
    $user = User::factory()->create([
        'email' => 'faculty@example.test',
        'password' => 'password',
    ]);

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasNoErrors();

    $this->assertAuthenticatedAs($user);
});

it('rejects invalid login credentials', function () {
    $user = User::factory()->create();

    $this->from(route('login'))
        ->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'incorrect-password',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('logs users out and invalidates their authenticated session', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

it('redirects guests away from authenticated pages', function () {
    $this->get(route('dashboard'))
        ->assertRedirect(route('login'));
});

it('shows a dashboard tailored to each account role', function (string $role, string $heading) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee($heading);
})->with([
    'Head QUAMES' => [User::ROLE_HEAD_QUAMES, 'Leadership Overview'],
    'Assistant QUAMES' => [User::ROLE_ASSISTANT_QUAMES, 'Coordination Overview'],
    'Faculty' => [User::ROLE_FACULTY, 'Faculty Workspace'],
]);

it('shows newly created program requirements and deadlines only to matching faculty', function () {
    $this->travelTo('2026-12-09 12:00:00');
    $head = User::factory()->create(['role' => User::ROLE_HEAD_QUAMES]);
    $bsitFaculty = User::factory()->create([
        'role' => User::ROLE_FACULTY,
        'program' => 'BSIT',
    ]);
    $bsisFaculty = User::factory()->create([
        'role' => User::ROLE_FACULTY,
        'program' => 'BSIS',
    ]);

    $this->actingAs($head)
        ->post(route('requirements.store'), [
            'title' => 'New BSIT Assessment',
            'document_type' => 'Assessment report',
            'academic_period' => '2026-2027',
            'program' => 'BSIT',
            'due_date' => '2026-12-12',
            'description' => 'Submit the assessment evidence.',
        ])
        ->assertRedirect(route('requirements.index'));
    $this->post(route('requirements.store'), [
        'title' => 'New BSIS Assessment',
        'document_type' => 'Assessment report',
        'academic_period' => '2026-2027',
        'program' => 'BSIS',
        'due_date' => '2026-12-13',
        'description' => 'Submit the BSIS assessment evidence.',
    ])->assertRedirect(route('requirements.index'));

    $requirement = DocumentRequirement::where('title', 'New BSIT Assessment')->firstOrFail();

    $this->actingAs($bsitFaculty)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Requirements to submit')
        ->assertSee('New BSIT Assessment')
        ->assertSee('Dec 12, 2026')
        ->assertSee('Due in 3 days');

    $this->get(route('requirements.index'))
        ->assertOk()
        ->assertSee('New BSIT Assessment')
        ->assertSee('Pending submission')
        ->assertDontSee('New BSIS Assessment');

    $this->get(route('submissions.create', ['document_requirement_id' => $requirement->id]))
        ->assertOk()
        ->assertSee('New BSIT Assessment')
        ->assertSee('value="'.$requirement->id.'" selected', false);

    $this->actingAs($bsisFaculty)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('New BSIT Assessment');
});

it('shows Head QUAMES navigation only to Head QUAMES', function (string $role, bool $canSeeHeadNavigation) {
    $user = User::factory()->create(['role' => $role]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    if ($canSeeHeadNavigation) {
        $response->assertSee('href="'.route('faculty.index').'"', false)
            ->assertSee('href="'.route('analytics').'"', false)
            ->assertSee('Analytics');
    } else {
        $response->assertDontSee('href="'.route('faculty.index').'"', false)
            ->assertDontSee('href="'.route('analytics').'"', false);
    }
})->with([
    'Head QUAMES sees the Faculty link' => [User::ROLE_HEAD_QUAMES, true],
    'Assistant QUAMES does not see the Faculty link' => [User::ROLE_ASSISTANT_QUAMES, false],
    'Faculty does not see the Faculty link' => [User::ROLE_FACULTY, false],
]);

it('forbids analytics access to non-Head roles', function (string $role) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)
        ->get(route('analytics'))
        ->assertForbidden();
})->with([
    'assistant' => User::ROLE_ASSISTANT_QUAMES,
    'faculty' => User::ROLE_FACULTY,
]);

it('renders the same Bootstrap sidebar and toggle on authenticated pages', function (string $routeName) {
    $this->actingAs(User::factory()->create())
        ->get(route($routeName))
        ->assertOk()
        ->assertSee('data-sidebar-toggle', false)
        ->assertSee('id="sidebar"', false)
        ->assertSee('aria-label="Main navigation"', false)
        ->assertSee('css/app.css', false)
        ->assertSee('bootstrap@5.3.3/dist/css/bootstrap.min.css', false);
})->with([
    'dashboard' => 'dashboard',
    'submissions' => 'submissions.index',
    'profile' => 'profile.show',
]);

it('lets every authenticated role view their profile details', function (string $role, string $roleLabel) {
    $user = User::factory()->create([
        'name' => 'Taylor Faculty',
        'email' => 'taylor@example.test',
        'role' => $role,
        'program' => 'BSIS',
        'employment_type' => 'Part-Time',
    ]);

    $this->actingAs($user)
        ->get(route('profile.show'))
        ->assertOk()
        ->assertSee('Taylor Faculty')
        ->assertSee('taylor@example.test')
        ->assertSee('BSIS')
        ->assertSee('Part-Time')
        ->assertSee('profile-badges', false)
        ->assertSee('profile-summary-card', false)
        ->assertSee('profile-form-card', false)
        ->assertSee($roleLabel);
})->with([
    'Head QUAMES' => [User::ROLE_HEAD_QUAMES, 'Head QUAMES'],
    'Assistant QUAMES' => [User::ROLE_ASSISTANT_QUAMES, 'Assistant QUAMES'],
    'Faculty' => [User::ROLE_FACULTY, 'Faculty'],
]);

it('allows profile updates that keep the current email address', function () {
    $user = User::factory()->create(['email' => 'taylor@example.test']);

    $this->actingAs($user)
        ->put(route('profile.update'), [
            'name' => 'Taylor Updated',
            'email' => 'taylor@example.test',
            'program' => 'BSIT',
            'employment_type' => 'Regular',
        ])
        ->assertRedirect(route('profile.show'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'name' => 'Taylor Updated',
        'email' => 'taylor@example.test',
    ]);
});

it('updates profile details without allowing a user to change their role', function () {
    $user = User::factory()->create([
        'role' => User::ROLE_FACULTY,
        'program' => 'BSIT',
    ]);

    $this->actingAs($user)
        ->put(route('profile.update'), [
            'name' => 'Updated Faculty',
            'email' => 'updated@example.test',
            'program' => 'BSIS',
            'employment_type' => 'Part-Time',
            'role' => User::ROLE_HEAD_QUAMES,
        ])
        ->assertRedirect(route('profile.show'))
        ->assertSessionHas('status', 'Your profile has been updated.');

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'name' => 'Updated Faculty',
        'email' => 'updated@example.test',
        'program' => 'BSIS',
        'employment_type' => 'Part-Time',
        'role' => User::ROLE_FACULTY,
    ]);
});

it('rejects profile program values outside the supported list', function () {
    $user = User::factory()->create(['program' => 'BSIT']);

    $this->actingAs($user)
        ->put(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'program' => 'BSCS',
            'employment_type' => 'Regular',
        ])
        ->assertSessionHasErrors('program');

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'program' => 'BSIT',
    ]);
});

it('seeds the expected role and program demo accounts with the shared password', function () {
    app(DemoPresentationSeeder::class)->run();

    $this->assertDatabaseCount('users', 4);
    $this->assertDatabaseCount('iso_document_references', 3);
    $this->assertDatabaseCount('document_requirements', 8);
    $this->assertDatabaseCount('document_submissions', 0);
    $this->assertDatabaseHas('users', [
        'email' => 'head@example.com',
        'role' => User::ROLE_HEAD_QUAMES,
    ]);
    $this->assertDatabaseHas('users', [
        'email' => 'assistant@example.com',
        'role' => User::ROLE_ASSISTANT_QUAMES,
    ]);
    $this->assertDatabaseHas('users', [
        'email' => 'faculty@example.com',
        'role' => User::ROLE_FACULTY,
        'program' => 'BSIT',
    ]);
    $this->assertDatabaseHas('users', [
        'email' => 'faculty.bsis@example.com',
        'role' => User::ROLE_FACULTY,
        'program' => 'BSIS',
    ]);

    expect(Hash::check('CidsDemo2026!', User::where('email', 'head@example.com')->firstOrFail()->password))->toBeTrue();
});
