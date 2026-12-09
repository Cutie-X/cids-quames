<?php

use App\Models\DocumentRequirement;
use App\Models\User;
use App\Notifications\AppNoticeNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('keeps notification access scoped to the signed-in user', function () {
    $recipient = User::factory()->create();
    $otherUser = User::factory()->create();
    $recipient->notify(new AppNoticeNotification(
        'Submission approved',
        'Your document was approved.',
        route('dashboard', [], false),
        'submission',
    ));
    $notification = $recipient->notifications()->firstOrFail();

    $this->actingAs($otherUser)
        ->post(route('notifications.read', $notification->id))
        ->assertNotFound();

    expect($notification->fresh()->read_at)->toBeNull();
});

it('marks notifications as read and renders the unread count', function () {
    $user = User::factory()->create();
    $user->notify(new AppNoticeNotification(
        'Deadline reminder',
        'A requirement is due soon.',
        route('requirements.index', [], false),
        'deadline',
    ));

    $this->actingAs($user)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('1 unread notification(s)')
        ->assertSee('A requirement is due soon.')
        ->assertSee('Unread')
        ->assertSee(route('notifications.open', $user->notifications()->firstOrFail()->id), false);

    $this->post(route('notifications.read-all'))
        ->assertRedirect(route('notifications.index'))
        ->assertSessionHas('status', 'All notifications marked as read.');

    expect($user->fresh()->unreadNotifications()->count())->toBe(0);
});

it('marks a notification as read when opened and redirects to its destination', function () {
    $user = User::factory()->create();
    $user->notify(new AppNoticeNotification(
        'Submission ready',
        'Your submission needs attention.',
        route('submissions.index', [], false),
        'submission',
    ));
    $notification = $user->notifications()->firstOrFail();

    $this->actingAs($user)
        ->post(route('notifications.open', $notification->id))
        ->assertRedirect(route('submissions.index', [], false));

    expect($notification->fresh()->read_at)->not->toBeNull()
        ->and($user->fresh()->unreadNotifications()->count())->toBe(0);

    $this->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('Read')
        ->assertDontSee('Unread');
});

it('keeps notification opening scoped to its recipient and rejects external destinations', function () {
    $recipient = User::factory()->create();
    $otherUser = User::factory()->create();
    $recipient->notify(new AppNoticeNotification(
        'External destination',
        'This notification has an invalid destination.',
        'https://example.com',
        'system',
    ));
    $notification = $recipient->notifications()->firstOrFail();

    $this->actingAs($otherUser)
        ->post(route('notifications.open', $notification->id))
        ->assertNotFound();

    $this->actingAs($recipient)
        ->post(route('notifications.open', $notification->id))
        ->assertRedirect(route('notifications.index'));

    expect($notification->fresh()->read_at)->not->toBeNull();
});

it('sends one deadline notification to eligible faculty and avoids duplicate daily alerts', function () {
    $this->travelTo('2026-12-09 07:00:00');
    $head = User::factory()->create(['role' => User::ROLE_HEAD_QUAMES]);
    $bsitFaculty = User::factory()->create([
        'role' => User::ROLE_FACULTY,
        'program' => 'BSIT',
    ]);
    $bsisFaculty = User::factory()->create([
        'role' => User::ROLE_FACULTY,
        'program' => 'BSIS',
    ]);
    DocumentRequirement::create([
        'title' => 'BSIT course file',
        'document_type' => 'Course file',
        'academic_period' => '2026-2027',
        'program' => 'BSIT',
        'due_date' => '2026-12-10',
        'created_by' => $head->id,
    ]);

    $this->artisan('app:send-deadline-notifications')
        ->expectsOutput('Sent 1 deadline notification(s).')
        ->assertSuccessful();
    $this->artisan('app:send-deadline-notifications')
        ->expectsOutput('Sent 0 deadline notification(s).')
        ->assertSuccessful();

    expect($bsitFaculty->notifications()->count())->toBe(1)
        ->and($bsisFaculty->notifications()->count())->toBe(0);
});

it('notifies faculty once when an unsubmitted requirement is overdue', function () {
    $this->travelTo('2026-12-09 07:00:00');
    $head = User::factory()->create(['role' => User::ROLE_HEAD_QUAMES]);
    $faculty = User::factory()->create([
        'role' => User::ROLE_FACULTY,
        'program' => 'BSIT',
    ]);
    DocumentRequirement::create([
        'title' => 'Past-due assessment',
        'document_type' => 'Assessment',
        'academic_period' => '2026-2027',
        'program' => 'BSIT',
        'due_date' => '2026-12-08',
        'created_by' => $head->id,
    ]);

    $this->artisan('app:send-deadline-notifications')->assertSuccessful();

    expect($faculty->notifications()->firstOrFail()->data['message'])->toBe('Past-due assessment is overdue.');
});
