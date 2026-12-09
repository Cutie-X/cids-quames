<?php

namespace App\Http\Controllers;

use App\Models\DocumentRequirement;
use App\Models\DocumentSubmission;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnalyticsController extends Controller
{
    public function __invoke(): View
    {
        $submissions = DocumentSubmission::query();
        $statusCounts = (clone $submissions)
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $recommendedCount = (int) $statusCounts->get(DocumentSubmission::STATUS_RECOMMENDED_FOR_APPROVAL, 0)
            + (int) $statusCounts->get(DocumentSubmission::STATUS_RECOMMENDED, 0);
        $today = today()->toDateString();
        $deadlineCounts = [
            'overdue' => DocumentRequirement::query()->whereDate('due_date', '<', $today)->count(),
            'today' => DocumentRequirement::query()->whereDate('due_date', $today)->count(),
            'upcoming' => DocumentRequirement::query()->whereDate('due_date', '>', $today)->count(),
        ];
        $documentTypeExpression = "COALESCE(NULLIF(document_requirements.document_type, ''), 'Uncategorized')";
        $programExpression = "COALESCE(NULLIF(users.program, ''), 'Unassigned')";
        $documentTypeBreakdown = (clone $submissions)
            ->leftJoin(
                'document_requirements',
                'document_submissions.document_requirement_id',
                '=',
                'document_requirements.id',
            )
            ->selectRaw("$documentTypeExpression as label, count(document_submissions.id) as total")
            ->groupByRaw($documentTypeExpression)
            ->orderByDesc('total')
            ->orderBy('label')
            ->get();
        $programBreakdown = (clone $submissions)
            ->leftJoin('users', 'document_submissions.user_id', '=', 'users.id')
            ->selectRaw("$programExpression as label, count(document_submissions.id) as total")
            ->groupByRaw($programExpression)
            ->orderByDesc('total')
            ->orderBy('label')
            ->get();
        $statusBreakdown = collect([
            ['label' => 'Submitted', 'total' => (int) $statusCounts->get(DocumentSubmission::STATUS_SUBMITTED, 0)],
            ['label' => 'Under review', 'total' => (int) $statusCounts->get(DocumentSubmission::STATUS_UNDER_REVIEW, 0)],
            ['label' => 'Needs correction', 'total' => (int) $statusCounts->get(DocumentSubmission::STATUS_NEEDS_CORRECTION, 0)],
            ['label' => 'Recommended', 'total' => $recommendedCount],
            ['label' => 'Approved', 'total' => (int) $statusCounts->get(DocumentSubmission::STATUS_APPROVED, 0)],
            ['label' => 'Rejected', 'total' => (int) $statusCounts->get(DocumentSubmission::STATUS_REJECTED, 0)],
        ]);
        $maximumCount = max(
            1,
            (int) $documentTypeBreakdown->max('total'),
            (int) $statusBreakdown->max('total'),
            (int) $programBreakdown->max('total'),
        );

        return view('analytics.index', [
            'metrics' => [
                'total_submissions' => (clone $submissions)->count(),
                'pending_review' => (clone $submissions)
                    ->whereIn('status', [
                        DocumentSubmission::STATUS_SUBMITTED,
                        DocumentSubmission::STATUS_UNDER_REVIEW,
                    ])->count(),
                'recommended' => $recommendedCount,
                'approved' => (int) $statusCounts->get(DocumentSubmission::STATUS_APPROVED, 0),
                'needs_correction' => (int) $statusCounts->get(DocumentSubmission::STATUS_NEEDS_CORRECTION, 0),
                'deadlines' => $deadlineCounts,
            ],
            'documentTypeBreakdown' => $this->withBarWidths($documentTypeBreakdown, $maximumCount),
            'statusBreakdown' => $this->withBarWidths($statusBreakdown, $maximumCount),
            'programBreakdown' => $programBreakdown,
        ]);
    }

    public function export(): StreamedResponse
    {
        $filename = 'cids-quames-compliance-'.today()->format('Y-m-d').'.csv';

        return response()->streamDownload(function (): void {
            $output = fopen('php://output', 'w');

            if ($output === false) {
                throw new \RuntimeException('The compliance report could not be opened for streaming.');
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                'Faculty',
                'Email',
                'Program',
                'Requirement',
                'Document type',
                'Academic period',
                'ISO reference',
                'Selected ISO revision',
                'Due date',
                'Initial submission',
                'Approved at',
                'Timeliness',
                'Corrections',
                'File name',
            ], ',', '"', '');

            DocumentSubmission::query()
                ->where('status', DocumentSubmission::STATUS_APPROVED)
                ->with(['faculty', 'requirement', 'isoDocumentReference'])
                ->orderBy('id')
                ->lazyById(200)
                ->each(function (DocumentSubmission $submission) use ($output): void {
                    fputcsv($output, [
                        $this->safeCsvValue($submission->faculty->name),
                        $this->safeCsvValue($submission->faculty->email),
                        $this->safeCsvValue($submission->faculty->program),
                        $this->safeCsvValue($submission->requirement->title),
                        $this->safeCsvValue($submission->requirement->document_type),
                        $this->safeCsvValue($submission->requirement->academic_period),
                        $this->safeCsvValue($submission->isoDocumentReference->document_code),
                        $this->safeCsvValue($submission->selected_iso_revision),
                        $submission->requirement->due_date?->toDateString(),
                        $submission->initial_submitted_at?->toDateTimeString(),
                        $submission->approved_at?->toDateTimeString(),
                        $this->safeCsvValue($submission->timeliness_classification),
                        $submission->correction_count,
                        $this->safeCsvValue($submission->original_filename),
                    ], ',', '"', '');
                });

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @param  Collection<int, object|array{label: string, total: int}>  $breakdown
     * @return Collection<int, array{label: string, total: int, percentage: int}>
     */
    private function withBarWidths(Collection $breakdown, int $maximumCount): Collection
    {
        return $breakdown
            ->map(fn (object|array $row): array => [
                'label' => is_array($row) ? $row['label'] : $row->label,
                'total' => (int) (is_array($row) ? $row['total'] : $row->total),
                'percentage' => (int) round(((int) (is_array($row) ? $row['total'] : $row->total) / $maximumCount) * 100),
            ])
            ->values();
    }

    private function safeCsvValue(?string $value): ?string
    {
        if ($value !== null && preg_match('/^[\s]*[=+\-@]/u', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }
}
