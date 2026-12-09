<?php

use App\Models\ActivityLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('records administrative changes without exposing passwords in the activity feed', function () {
    $head = User::factory()->create(['role' => User::ROLE_HEAD_QUAMES]);
    $faculty = User::factory()->create([
        'role' => User::ROLE_FACULTY,
        'program' => 'BSIT',
    ]);

    $this->actingAs($head)
        ->put(route('faculty.update', $faculty), [
            'name' => 'Updated Activity Faculty',
            'email' => $faculty->email,
            'password' => 'NewSensitivePassword2026!',
            'password_confirmation' => 'NewSensitivePassword2026!',
            'role' => User::ROLE_FACULTY,
            'program' => 'BSIS',
            'employment_type' => 'Regular',
            'subject_assignments' => 'IS 301',
        ])
        ->assertRedirect(route('faculty.index'));

    $activityLog = ActivityLog::query()
        ->where('subject_type', 'User')
        ->where('subject_id', $faculty->id)
        ->where('event', 'updated')
        ->latest('id')
        ->firstOrFail();

    expect($activityLog->actor_id)->toBe($head->id)
        ->and($activityLog->description)->toContain('Updated Activity Faculty')
        ->and(json_encode($activityLog->properties))->not->toContain('password')
        ->and(json_encode($activityLog->properties))->not->toContain('NewSensitivePassword2026!');

    $this->get(route('activity-logs.index'))
        ->assertOk()
        ->assertSee('Updated Activity Faculty')
        ->assertSee('Recorded change details')
        ->assertDontSee('NewSensitivePassword2026!');
});

it('restricts the system activity feed to Head QUAMES', function () {
    $assistant = User::factory()->create([
        'role' => User::ROLE_ASSISTANT_QUAMES,
        'program' => 'BSIT',
    ]);

    $this->actingAs($assistant)
        ->get(route('activity-logs.index'))
        ->assertForbidden();
});

it('displays activity timestamps in the configured local timezone', function () {
    config(['app.display_timezone' => 'Asia/Manila']);
    $head = User::factory()->create(['role' => User::ROLE_HEAD_QUAMES]);
    $timestamp = CarbonImmutable::parse('2026-12-10 00:30:00', 'UTC');

    $activityLog = ActivityLog::create([
        'actor_id' => $head->id,
        'event' => 'updated',
        'subject_type' => 'User',
        'subject_id' => $head->id,
        'description' => 'A user account was updated.',
    ]);
    $activityLog->created_at = $timestamp;
    $activityLog->saveQuietly();

    $this->actingAs($head)
        ->get(route('activity-logs.index'))
        ->assertOk()
        ->assertSee('Dec 10, 2026 8:30 AM +08:00');
});
