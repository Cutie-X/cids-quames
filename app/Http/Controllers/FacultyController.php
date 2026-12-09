<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFacultyRequest;
use App\Http\Requests\UpdateFacultyRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FacultyController extends Controller
{
    public function index(Request $request): View
    {
        $isTrash = $request->boolean('trash');
        $facultyQuery = User::query()
            ->whereIn('role', [User::ROLE_FACULTY, User::ROLE_ASSISTANT_QUAMES])
            ->orderBy('name');

        if ($isTrash) {
            $facultyQuery->onlyTrashed();
        }

        return view('faculty.index', [
            'facultyMembers' => $facultyQuery->get(),
            'isTrash' => $isTrash,
        ]);
    }

    public function create(): View
    {
        return view('faculty.form', [
            'faculty' => new User,
            'programs' => User::PROGRAMS,
            'employmentTypes' => User::EMPLOYMENT_TYPES,
        ]);
    }

    public function store(StoreFacultyRequest $request): RedirectResponse
    {
        $attributes = $request->validated();
        $role = $attributes['role'] ?? User::ROLE_FACULTY;
        unset($attributes['role']);

        User::create($this->accountAttributes($attributes, $role));

        return redirect()
            ->route('faculty.index')
            ->with('status', $role === User::ROLE_ASSISTANT_QUAMES
                ? 'Assistant QUAMES account created.'
                : 'Faculty account created.');
    }

    public function edit(User $faculty): View
    {
        abort_unless($this->isManageableAccount($faculty), 404);

        return view('faculty.form', [
            'faculty' => $faculty,
            'programs' => User::PROGRAMS,
            'employmentTypes' => User::EMPLOYMENT_TYPES,
        ]);
    }

    public function update(UpdateFacultyRequest $request, User $faculty): RedirectResponse
    {
        abort_unless($this->isManageableAccount($faculty), 404);

        $attributes = $request->validated();
        $role = $attributes['role'] ?? $faculty->role;
        unset($attributes['role']);

        if (blank($attributes['password'] ?? null)) {
            unset($attributes['password']);
        }

        $faculty->update($this->accountAttributes($attributes, $role));

        return redirect()
            ->route('faculty.index')
            ->with('status', $role === User::ROLE_ASSISTANT_QUAMES
                ? 'Assistant QUAMES account updated.'
                : 'Faculty account updated.');
    }

    public function destroy(User $faculty): RedirectResponse
    {
        Gate::authorize('delete', $faculty);
        $faculty->delete();

        return redirect()
            ->route('faculty.index')
            ->with('status', 'Faculty account moved to trash.');
    }

    public function restore(string $facultyId): RedirectResponse
    {
        $faculty = User::onlyTrashed()->findOrFail((int) $facultyId);
        abort_unless($this->isManageableAccount($faculty), 404);
        Gate::authorize('restore', $faculty);
        $faculty->restore();

        return redirect()
            ->route('faculty.index', ['trash' => 1])
            ->with('status', $faculty->role === User::ROLE_ASSISTANT_QUAMES
                ? 'Assistant QUAMES account restored.'
                : 'Faculty account restored.');
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function accountAttributes(array $attributes, string $role): array
    {
        return [
            ...$attributes,
            'role' => $role,
            'employment_type' => $role === User::ROLE_FACULTY
                ? ($attributes['employment_type'] ?? null)
                : null,
            'subject_assignments' => $role === User::ROLE_FACULTY
                ? ($attributes['subject_assignments'] ?? null)
                : null,
        ];
    }

    private function isManageableAccount(User $user): bool
    {
        return in_array($user->role, [User::ROLE_FACULTY, User::ROLE_ASSISTANT_QUAMES], true);
    }
}
