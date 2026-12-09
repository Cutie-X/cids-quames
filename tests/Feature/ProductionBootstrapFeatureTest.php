<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoPresentationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

uses(RefreshDatabase::class);

it('creates production Head and Assistant accounts from deployment secrets without demo accounts', function () {
    app()->detectEnvironment(fn (): string => 'production');
    config([
        'seeders.initial_accounts.head_quames' => [
            'name' => 'Production Head',
            'email' => 'head@cids.example',
            'password' => 'UniqueHeadPassword2026!',
        ],
        'seeders.initial_accounts.assistant_quames' => [
            'name' => 'Production Assistant',
            'email' => 'assistant@cids.example',
            'password' => 'UniqueAssistantPassword2026!',
            'program' => 'BSIT',
        ],
    ]);

    $this->artisan('db:seed', [
        '--class' => DatabaseSeeder::class,
        '--force' => true,
    ])->assertExitCode(0);

    $head = User::where('email', 'head@cids.example')->firstOrFail();
    $assistant = User::where('email', 'assistant@cids.example')->firstOrFail();

    expect($head->role)->toBe(User::ROLE_HEAD_QUAMES)
        ->and(Hash::check('UniqueHeadPassword2026!', $head->password))->toBeTrue()
        ->and($assistant->role)->toBe(User::ROLE_ASSISTANT_QUAMES)
        ->and(Hash::check('UniqueAssistantPassword2026!', $assistant->password))->toBeTrue();
    expect($assistant->program)->toBe('BSIT');

    $this->assertDatabaseMissing('users', ['email' => 'head@example.com']);
    $this->assertDatabaseCount('users', 2);
});

it('prevents demo credentials from being seeded outside local and testing', function () {
    app()->detectEnvironment(fn (): string => 'production');

    expect(fn () => app(DemoPresentationSeeder::class)->run())
        ->toThrow(RuntimeException::class, 'Demo accounts can only be seeded');

    $this->assertDatabaseCount('users', 0);
});
