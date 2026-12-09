<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class InitialAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = config('seeders.initial_accounts');
        $validatedAccounts = [];
        $usedEmails = [];

        foreach ([
            User::ROLE_HEAD_QUAMES => $accounts['head_quames'] ?? [],
            User::ROLE_ASSISTANT_QUAMES => $accounts['assistant_quames'] ?? [],
        ] as $role => $account) {
            $name = trim((string) ($account['name'] ?? ''));
            $email = Str::lower(trim((string) ($account['email'] ?? '')));
            $password = (string) ($account['password'] ?? '');
            $program = $role === User::ROLE_ASSISTANT_QUAMES
                ? trim((string) ($account['program'] ?? ''))
                : null;

            if ($name === '' || $email === '' || $password === '') {
                throw new RuntimeException(
                    'Set CIDS_HEAD_QUAMES_NAME, CIDS_HEAD_QUAMES_EMAIL, CIDS_HEAD_QUAMES_PASSWORD, '
                    .'CIDS_ASSISTANT_QUAMES_NAME, CIDS_ASSISTANT_QUAMES_EMAIL, '
                    .'CIDS_ASSISTANT_QUAMES_PASSWORD, and CIDS_ASSISTANT_QUAMES_PROGRAM '
                    .'before running production seeds.',
                );
            }

            if (! filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($password) < 12) {
                throw new RuntimeException('Initial QUAMES account emails must be valid and passwords at least 12 characters.');
            }

            if ($role === User::ROLE_ASSISTANT_QUAMES && ! in_array($program, User::PROGRAMS, true)) {
                throw new RuntimeException('Set CIDS_ASSISTANT_QUAMES_PROGRAM to BSIT or BSIS before running production seeds.');
            }

            if (in_array($email, $usedEmails, true)) {
                throw new RuntimeException('The initial Head QUAMES and Assistant QUAMES emails must be different.');
            }

            $usedEmails[] = $email;
            $validatedAccounts[$role] = compact('name', 'email', 'password', 'program');
        }

        DB::transaction(function () use ($validatedAccounts): void {
            foreach ($validatedAccounts as $role => $account) {
                $user = User::withTrashed()->updateOrCreate(
                    ['email' => $account['email']],
                    [
                        'name' => $account['name'],
                        'password' => $account['password'],
                        'role' => $role,
                        'program' => $account['program'],
                        'employment_type' => $role === User::ROLE_ASSISTANT_QUAMES ? null : 'Regular',
                        'subject_assignments' => null,
                    ],
                );
                $user->restore();
            }
        });
    }
}
