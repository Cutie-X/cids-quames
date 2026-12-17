@extends('layouts.app')

@section('title', $requirement->exists ? 'Edit requirement' : 'Add requirement')

@section('content')
<div class="page-heading requirements-page-heading">
    <div>
        <p class="eyebrow mb-2">Requirements &amp; Deadlines</p>
        <h1>{{ $requirement->exists ? 'Edit requirement' : 'Create requirement' }}</h1>
        <p class="text-secondary mb-0">Set the document scope and due date for the selected academic period.</p>
    </div>
    <a class="btn btn-soft-blue" href="{{ route('requirements.index') }}">Back to requirements</a>
</div>

<section class="content-card profile-card requirement-form-card">
    <form class="requirement-form" method="POST" action="{{ $requirement->exists ? route('requirements.update', $requirement) : route('requirements.store') }}">
        @csrf
        @if ($requirement->exists)
            @method('PUT')
        @endif
        <fieldset class="requirement-form-section">
            <legend class="requirement-form-section-title">Requirement details</legend>
            <div class="row g-3">
                <div class="col-md-8">
                    <label for="title" class="form-label">Requirement title</label>
                    <input id="title" name="title" type="text" value="{{ old('title', $requirement->title) }}" class="form-control @error('title') is-invalid @enderror" required>
                    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label for="document_type" class="form-label">Document type</label>
                    <select id="document_type" name="document_type" class="form-select @error('document_type') is-invalid @enderror" required>
                        <option value="">Select a document type</option>
                        @foreach ($documentTypes as $documentType)
                            <option value="{{ $documentType }}" @selected(mb_strtolower(trim((string) old('document_type', $requirement->document_type))) === mb_strtolower(trim($documentType)))>{{ $documentType }}</option>
                        @endforeach
                    </select>
                    @error('document_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label for="academic_period" class="form-label">Academic period</label>
                    <input id="academic_period" name="academic_period" type="text" placeholder="2026-2027" value="{{ old('academic_period', $requirement->academic_period) }}" class="form-control @error('academic_period') is-invalid @enderror" required>
                    @error('academic_period')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </fieldset>

        <fieldset class="requirement-form-section">
            <legend class="requirement-form-section-title">Audience and assignments</legend>
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="program" class="form-label">Program scope</label>
                    <select id="program" name="program" class="form-select @error('program') is-invalid @enderror">
                        <option value="">All programs</option>
                        @foreach ($programs as $program)
                            <option value="{{ $program }}" @selected(old('program', $requirement->program) === $program)>{{ $program }}</option>
                        @endforeach
                    </select>
                    @error('program')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label for="employment_type" class="form-label">Employment type</label>
                    <select id="employment_type" name="employment_type" class="form-select @error('employment_type') is-invalid @enderror">
                        <option value="">All employment types</option>
                        @foreach ($employmentTypes as $employmentType)
                            <option value="{{ $employmentType }}" @selected(old('employment_type', $requirement->employment_type) === $employmentType)>{{ $employmentType }}</option>
                        @endforeach
                    </select>
                    @error('employment_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label for="semester" class="form-label">Semester</label>
                    <select id="semester" name="semester" class="form-select @error('semester') is-invalid @enderror">
                        <option value="">All semesters</option>
                        @foreach ($semesters as $semester)
                            <option value="{{ $semester }}" @selected(old('semester', $requirement->semester) === $semester)>{{ $semester }}</option>
                        @endforeach
                    </select>
                    @error('semester')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="faculty_ids" class="form-label">Specific faculty <span class="text-secondary">(optional)</span></label>
                    @php
                        $selectedFacultyIds = array_map('intval', old('faculty_ids', $requirement->targetFaculty->modelKeys()));
                    @endphp
                    <select id="faculty_ids" name="faculty_ids[]" class="form-select @error('faculty_ids') is-invalid @enderror @error('faculty_ids.*') is-invalid @enderror" multiple size="5">
                        @foreach ($facultyMembers as $facultyMember)
                            <option value="{{ $facultyMember->id }}" @selected(in_array($facultyMember->id, $selectedFacultyIds, true))>
                                {{ $facultyMember->name }} · {{ $facultyMember->program ?? 'No program' }}
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text">Leave empty to apply to all faculty who match the other filters. Select more than one for a shared requirement.</div>
                    @error('faculty_ids')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @error('faculty_ids.*')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="subjects" class="form-label">Subject assignments <span class="text-secondary">(optional)</span></label>
                    <textarea id="subjects" name="subjects" rows="5" class="form-control @error('subjects') is-invalid @enderror">{{ old('subjects', $requirement->subjects) }}</textarea>
                    <div class="form-text">Separate subject codes with commas or new lines. A faculty member matches if any assigned subject matches.</div>
                    @error('subjects')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </fieldset>

        <fieldset class="requirement-form-section">
            <legend class="requirement-form-section-title">Deadline</legend>
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="due_date" class="form-label">Due date</label>
                    <input id="due_date" name="due_date" type="date" value="{{ old('due_date', $requirement->due_date?->format('Y-m-d')) }}" class="form-control requirement-date-input @error('due_date') is-invalid @enderror" data-deadline-date data-original-date="{{ $requirement->due_date?->format('Y-m-d') }}">
                    @error('due_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                @if ($requirement->exists)
                    <div class="col-12">
                        <label for="reason" class="form-label">Reason for deadline change</label>
                        <textarea id="reason" name="reason" rows="2" class="form-control @error('reason') is-invalid @enderror" data-deadline-reason>{{ old('reason') }}</textarea>
                        <div class="form-text">Required only when the due date changes.</div>
                        @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                @endif
            </div>
        </fieldset>

        <fieldset class="requirement-form-section">
            <legend class="requirement-form-section-title">Description</legend>
            <div class="row g-3">
                <div class="col-12">
                    <label for="description" class="form-label">Description <span class="text-secondary">(optional)</span></label>
                    <textarea id="description" name="description" rows="4" class="form-control @error('description') is-invalid @enderror">{{ old('description', $requirement->description) }}</textarea>
                    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </fieldset>

        <div class="profile-actions requirement-form-actions">
            <button type="submit" class="btn btn-teal">{{ $requirement->exists ? 'Save requirement' : 'Publish requirement' }}</button>
        </div>
    </form>
    @if ($requirement->exists)
        <div class="profile-actions requirement-delete-actions">
            <form method="POST" action="{{ route('requirements.destroy', $requirement) }}" onsubmit="return confirm('Move this requirement to trash?')">
                @csrf
                @method('DELETE')
                <button class="btn btn-outline-danger" type="submit">Move to Trash</button>
            </form>
        </div>
    @endif
</section>
@endsection
