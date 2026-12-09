<?php

use App\Models\IsoDocumentReference;
use App\Models\IsoDocumentReferenceRevision;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('retains the original and updated ISO revision snapshots', function () {
    $head = User::factory()->create(['role' => User::ROLE_HEAD_QUAMES]);

    $this->actingAs($head)
        ->post(route('iso-references.store'), [
            'document_code' => 'ISO TEST',
            'title' => 'Quality guidance',
            'latest_revision' => '2015',
            'effective_date' => '2015-09-15',
            'is_active' => '1',
        ])
        ->assertRedirect(route('iso-references.index'));

    $reference = IsoDocumentReference::where('document_code', 'ISO TEST')->firstOrFail();

    $this->put(route('iso-references.update', $reference), [
        'document_code' => 'ISO TEST',
        'title' => 'Updated quality guidance',
        'latest_revision' => '2026',
        'effective_date' => '2026-01-15',
        'is_active' => '1',
    ])->assertRedirect(route('iso-references.index'));

    expect(IsoDocumentReferenceRevision::where('iso_document_reference_id', $reference->id)->count())->toBe(2);
    $initialRevision = IsoDocumentReferenceRevision::where('iso_document_reference_id', $reference->id)
        ->where('revision', '2015')
        ->firstOrFail();
    $currentRevision = IsoDocumentReferenceRevision::where('iso_document_reference_id', $reference->id)
        ->where('revision', '2026')
        ->firstOrFail();

    expect($initialRevision->effective_date->toDateString())->toBe('2015-09-15')
        ->and($currentRevision->effective_date->toDateString())->toBe('2026-01-15')
        ->and($currentRevision->title)->toBe('Updated quality guidance')
        ->and($currentRevision->recorded_by)->toBe($head->id);

    $this->get(route('iso-references.edit', $reference))
        ->assertOk()
        ->assertSee('Revision history')
        ->assertSee('2015')
        ->assertSee('2026');
});

it('does not add an ISO revision snapshot when only availability changes', function () {
    $head = User::factory()->create(['role' => User::ROLE_HEAD_QUAMES]);
    $reference = IsoDocumentReference::create([
        'document_code' => 'ISO ACTIVE',
        'title' => 'Quality guidance',
        'latest_revision' => '2015',
        'effective_date' => '2015-09-15',
        'is_active' => true,
    ]);
    $reference->revisions()->create([
        'document_code' => $reference->document_code,
        'title' => $reference->title,
        'revision' => $reference->latest_revision,
        'effective_date' => $reference->effective_date->toDateString(),
        'recorded_by' => $head->id,
    ]);

    $this->actingAs($head)
        ->put(route('iso-references.update', $reference), [
            'document_code' => 'ISO ACTIVE',
            'title' => 'Quality guidance',
            'latest_revision' => '2015',
            'effective_date' => '2015-09-15',
            'is_active' => '0',
        ])
        ->assertRedirect(route('iso-references.index'));

    expect($reference->revisions()->count())->toBe(1);
});

it('repairs a partially created ISO revision table and can safely retry the migration', function () {
    $reference = IsoDocumentReference::create([
        'document_code' => 'ISO PARTIAL',
        'title' => 'Quality guidance',
        'latest_revision' => '2015',
        'effective_date' => '2015-09-15',
        'is_active' => true,
    ]);

    Schema::drop('iso_document_reference_revisions');
    Schema::create('iso_document_reference_revisions', function (Blueprint $table) {
        $table->id();
        $table->foreignId('iso_document_reference_id');
        $table->string('document_code');
        $table->string('title');
        $table->string('revision', 40);
        $table->date('effective_date');
        $table->foreignId('recorded_by')->nullable();
        $table->timestamps();
    });

    $migration = require database_path('migrations/2026_12_09_152835_create_iso_document_reference_revisions_table.php');
    $migration->up();
    $migration->up();

    expect(Schema::hasIndex('iso_document_reference_revisions', ['iso_document_reference_id', 'created_at']))
        ->toBeTrue()
        ->and(Schema::hasForeignKey('iso_document_reference_revisions', ['iso_document_reference_id']))
        ->toBeTrue()
        ->and(Schema::hasForeignKey('iso_document_reference_revisions', ['recorded_by']))
        ->toBeTrue()
        ->and(IsoDocumentReferenceRevision::where('iso_document_reference_id', $reference->id)->count())
        ->toBe(1);
});
