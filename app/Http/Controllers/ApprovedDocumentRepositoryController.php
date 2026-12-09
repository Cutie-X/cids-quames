<?php

namespace App\Http\Controllers;

use App\Http\Requests\RepositoryIndexRequest;
use App\Models\DocumentSubmission;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class ApprovedDocumentRepositoryController extends Controller
{
    public function __invoke(RepositoryIndexRequest $request): View
    {
        $search = trim((string) $request->validated('q', ''));
        $submissions = DocumentSubmission::query()
            ->where('status', DocumentSubmission::STATUS_APPROVED)
            ->with(['faculty', 'requirement', 'isoDocumentReference'])
            ->when(
                $request->user()->role === User::ROLE_FACULTY,
                fn (Builder $query) => $query->whereBelongsTo($request->user(), 'faculty'),
            )
            ->when(
                $request->user()->role === User::ROLE_ASSISTANT_QUAMES,
                fn (Builder $query) => $query->whereHas(
                    'faculty',
                    fn (Builder $faculty) => $faculty->where('program', $request->user()->program),
                ),
            )
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->whereHas('faculty', fn (Builder $faculty) => $faculty->where('name', 'like', '%'.$search.'%')
                        ->orWhere('program', 'like', '%'.$search.'%'))
                        ->orWhereHas('requirement', fn (Builder $requirement) => $requirement
                            ->where('title', 'like', '%'.$search.'%')
                            ->orWhere('academic_period', 'like', '%'.$search.'%')
                            ->orWhere('document_type', 'like', '%'.$search.'%'))
                        ->orWhereHas('isoDocumentReference', fn (Builder $reference) => $reference
                            ->where('document_code', 'like', '%'.$search.'%'));
                });
            })
            ->orderByDesc('approved_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('repository.index', [
            'submissions' => $submissions,
            'search' => $search,
        ]);
    }
}
