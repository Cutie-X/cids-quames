<?php

namespace Database\Seeders;

use App\Models\DocumentRequirement;
use App\Models\IsoDocumentReference;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class DemoPresentationSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Demo accounts can only be seeded in local or testing environments.');
        }

        $accounts = [
            [
                'name' => 'Head QUAMES',
                'email' => 'head@example.com',
                'role' => User::ROLE_HEAD_QUAMES,
                'program' => null,
                'employment_type' => 'Regular',
            ],
            [
                'name' => 'Assistant QUAMES',
                'email' => 'assistant@example.com',
                'role' => User::ROLE_ASSISTANT_QUAMES,
                'program' => 'BSIT',
                'employment_type' => null,
            ],
            [
                'name' => 'BSIT Faculty',
                'email' => 'faculty@example.com',
                'role' => User::ROLE_FACULTY,
                'program' => 'BSIT',
                'employment_type' => 'Regular',
            ],
            [
                'name' => 'BSIS Faculty',
                'email' => 'faculty.bsis@example.com',
                'role' => User::ROLE_FACULTY,
                'program' => 'BSIS',
                'employment_type' => 'Regular',
            ],
        ];

        foreach ($accounts as $account) {
            $user = User::withTrashed()->updateOrCreate(
                ['email' => $account['email']],
                [...$account, 'password' => 'CidsDemo2026!'],
            );
            $user->restore();
        }

        $isoReferences = [
            [
                'document_code' => 'ISO 9001:2015',
                'title' => 'Quality management systems — Requirements',
                'latest_revision' => '2015',
                'effective_date' => '2015-09-15',
                'is_active' => true,
            ],
            [
                'document_code' => 'ISO 21001:2018',
                'title' => 'Educational organizations management systems',
                'latest_revision' => '2018',
                'effective_date' => '2018-05-01',
                'is_active' => true,
            ],
            [
                'document_code' => 'ISO 19011:2018',
                'title' => 'Guidelines for auditing management systems',
                'latest_revision' => '2018',
                'effective_date' => '2018-07-03',
                'is_active' => true,
            ],
        ];

        foreach ($isoReferences as $reference) {
            $referenceModel = IsoDocumentReference::withTrashed()->updateOrCreate(
                ['document_code' => $reference['document_code']],
                $reference,
            );
            $referenceModel->restore();
            $referenceModel->revisions()->firstOrCreate(
                ['revision' => $reference['latest_revision']],
                [
                    'document_code' => $reference['document_code'],
                    'title' => $reference['title'],
                    'effective_date' => $reference['effective_date'],
                ],
            );
        }

        $head = User::where('email', 'head@example.com')->firstOrFail();
        $standardRequirements = [
            ['title' => 'Faculty Loading', 'document_type' => 'Faculty loading'],
            ['title' => 'Workload', 'document_type' => 'Workload'],
            ['title' => 'Syllabus', 'document_type' => 'Syllabus'],
            ['title' => 'Table of Specifications (TOS)', 'document_type' => 'Table of specifications'],
            ['title' => 'Test Questionnaire (TQ)', 'document_type' => 'Test questionnaire'],
            ['title' => 'Report of Grades', 'document_type' => 'Report of grades'],
            ['title' => 'SPAR', 'document_type' => 'SPAR'],
            ['title' => 'Class Records', 'document_type' => 'Class records'],
        ];

        foreach ($standardRequirements as $requirement) {
            $standardRequirement = DocumentRequirement::withTrashed()->updateOrCreate(
                [
                    'title' => $requirement['title'],
                    'academic_period' => '2026-2027',
                    'program' => null,
                ],
                [
                    ...$requirement,
                    'academic_period' => '2026-2027',
                    'program' => null,
                    'due_date' => null,
                    'description' => null,
                    'created_by' => $head->id,
                ],
            );
            $standardRequirement->restore();
        }
    }
}
