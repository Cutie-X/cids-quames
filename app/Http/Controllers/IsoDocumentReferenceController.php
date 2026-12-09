<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreIsoDocumentReferenceRequest;
use App\Http\Requests\UpdateIsoDocumentReferenceRequest;
use App\Models\IsoDocumentReference;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class IsoDocumentReferenceController extends Controller
{
    public function index(Request $request): View
    {
        $isTrash = $request->user()->role === User::ROLE_HEAD_QUAMES && $request->boolean('trash');
        $references = IsoDocumentReference::query()
            ->withCount('revisions')
            ->orderBy('document_code');

        if ($isTrash) {
            $references->onlyTrashed();
        }

        return view('iso-references.index', [
            'references' => $references->get(),
            'isTrash' => $isTrash,
        ]);
    }

    public function create(): View
    {
        return view('iso-references.form', [
            'reference' => new IsoDocumentReference(['is_active' => true]),
        ]);
    }

    public function store(StoreIsoDocumentReferenceRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $reference = IsoDocumentReference::create($request->validated());
            $this->recordRevision($reference, $request->user());
        });

        return redirect()
            ->route('iso-references.index')
            ->with('status', 'ISO document reference created.');
    }

    public function edit(IsoDocumentReference $isoDocumentReference): View
    {
        return view('iso-references.form', [
            'reference' => $isoDocumentReference->load(['revisions.recorder']),
        ]);
    }

    public function update(
        UpdateIsoDocumentReferenceRequest $request,
        IsoDocumentReference $isoDocumentReference,
    ): RedirectResponse {
        $attributes = $request->validated();

        DB::transaction(function () use ($request, $isoDocumentReference, $attributes): void {
            $reference = IsoDocumentReference::query()
                ->lockForUpdate()
                ->findOrFail($isoDocumentReference->id);
            $revisionChanged = $reference->document_code !== $attributes['document_code']
                || $reference->title !== $attributes['title']
                || $reference->latest_revision !== $attributes['latest_revision']
                || $reference->effective_date->toDateString() !== $attributes['effective_date'];

            $reference->update($attributes);

            if ($revisionChanged) {
                $this->recordRevision($reference, $request->user());
            }
        });

        return redirect()
            ->route('iso-references.index')
            ->with('status', 'ISO document reference updated.');
    }

    public function destroy(IsoDocumentReference $isoDocumentReference): RedirectResponse
    {
        Gate::authorize('delete', $isoDocumentReference);
        $isoDocumentReference->delete();

        return redirect()
            ->route('iso-references.index')
            ->with('status', 'ISO reference moved to trash.');
    }

    public function restore(string $referenceId): RedirectResponse
    {
        $reference = IsoDocumentReference::onlyTrashed()->findOrFail((int) $referenceId);
        Gate::authorize('restore', $reference);
        $reference->restore();

        return redirect()
            ->route('iso-references.index', ['trash' => 1])
            ->with('status', 'ISO reference restored.');
    }

    private function recordRevision(IsoDocumentReference $reference, User $user): void
    {
        $reference->revisions()->create([
            'document_code' => $reference->document_code,
            'title' => $reference->title,
            'revision' => $reference->latest_revision,
            'effective_date' => $reference->effective_date->toDateString(),
            'recorded_by' => $user->id,
        ]);
    }
}
