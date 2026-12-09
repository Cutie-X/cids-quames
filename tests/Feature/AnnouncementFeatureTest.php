<?php

use App\Models\Announcement;
use App\Models\User;
use App\Notifications\AppNoticeNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('publishes program announcements with private attachments and targeted notifications', function () {
    Storage::fake('local');
    $head = User::factory()->create(['role' => User::ROLE_HEAD_QUAMES]);
    $assistant = User::factory()->create([
        'role' => User::ROLE_ASSISTANT_QUAMES,
        'program' => 'BSIT',
    ]);
    $otherAssistant = User::factory()->create([
        'role' => User::ROLE_ASSISTANT_QUAMES,
        'program' => 'BSIS',
    ]);
    $bsitFaculty = User::factory()->create([
        'role' => User::ROLE_FACULTY,
        'program' => 'BSIT',
    ]);
    $bsisFaculty = User::factory()->create([
        'role' => User::ROLE_FACULTY,
        'program' => 'BSIS',
    ]);
    $this->actingAs($head)
        ->post(route('announcements.store'), [
            'title' => 'Updated ISO template',
            'body' => 'Please use the revised form.',
            'program' => 'BSIT',
            'attachment' => UploadedFile::fake()->createWithContent('iso-template.pdf', "%PDF-1.4\nsample"),
        ])
        ->assertRedirect(route('announcements.index'))
        ->assertSessionHas('status', 'Announcement published.');

    $announcement = Announcement::query()->firstOrFail();

    expect($announcement->attachment_name)->toBe('iso-template.pdf');
    Storage::disk('local')->assertExists($announcement->attachment_path);
    $this->assertDatabaseHas('notifications', [
        'notifiable_id' => $assistant->id,
        'type' => AppNoticeNotification::class,
    ]);
    $this->assertDatabaseHas('notifications', [
        'notifiable_id' => $bsitFaculty->id,
        'type' => AppNoticeNotification::class,
    ]);
    $this->assertDatabaseMissing('notifications', [
        'notifiable_id' => $bsisFaculty->id,
        'type' => AppNoticeNotification::class,
    ]);
    $this->assertDatabaseMissing('notifications', [
        'notifiable_id' => $otherAssistant->id,
        'type' => AppNoticeNotification::class,
    ]);

    $this->actingAs($otherAssistant)
        ->get(route('announcements.index'))
        ->assertOk()
        ->assertDontSee('Updated ISO template');
});

it('shows only announcements for the faculty member program and escapes announcement text', function () {
    $head = User::factory()->create(['role' => User::ROLE_HEAD_QUAMES]);
    $bsitFaculty = User::factory()->create([
        'role' => User::ROLE_FACULTY,
        'program' => 'BSIT',
    ]);
    Announcement::create([
        'title' => 'BSIT update',
        'body' => '<script>alert(1)</script>',
        'program' => 'BSIT',
        'published_by' => $head->id,
        'published_at' => now(),
    ]);
    Announcement::create([
        'title' => 'BSIS update',
        'body' => 'Private to BSIS.',
        'program' => 'BSIS',
        'published_by' => $head->id,
        'published_at' => now(),
    ]);

    $this->actingAs($bsitFaculty)
        ->get(route('announcements.index'))
        ->assertOk()
        ->assertSee('BSIT update')
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertDontSee('BSIS update');
});

it('forbids non-head users from publishing announcements', function () {
    $faculty = User::factory()->create(['role' => User::ROLE_FACULTY]);

    $this->actingAs($faculty)
        ->post(route('announcements.store'), [
            'title' => 'Unauthorized',
            'body' => 'This must not be published.',
        ])
        ->assertForbidden();

    $this->assertDatabaseCount('announcements', 0);
});

it('allows only users in an announcement audience to download its attachment', function () {
    Storage::fake('local');
    $head = User::factory()->create(['role' => User::ROLE_HEAD_QUAMES]);
    $bsitFaculty = User::factory()->create([
        'role' => User::ROLE_FACULTY,
        'program' => 'BSIT',
    ]);
    $bsisFaculty = User::factory()->create([
        'role' => User::ROLE_FACULTY,
        'program' => 'BSIS',
    ]);
    $bsisAssistant = User::factory()->create([
        'role' => User::ROLE_ASSISTANT_QUAMES,
        'program' => 'BSIS',
    ]);
    $path = UploadedFile::fake()->createWithContent('template.pdf', "%PDF-1.4\nsample")
        ->store('announcements', 'local');
    $announcement = Announcement::create([
        'title' => 'BSIT template',
        'body' => 'Download the template.',
        'program' => 'BSIT',
        'attachment_path' => $path,
        'attachment_name' => 'template.pdf',
        'published_by' => $head->id,
        'published_at' => now(),
    ]);

    $this->actingAs($bsisFaculty)
        ->get(route('announcements.download', $announcement))
        ->assertForbidden();
    $this->actingAs($bsisAssistant)
        ->get(route('announcements.download', $announcement))
        ->assertForbidden();

    $this->actingAs($bsitFaculty)
        ->get(route('announcements.download', $announcement))
        ->assertOk()
        ->assertDownload('template.pdf');
});
