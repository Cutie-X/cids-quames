@extends('layouts.app')

@section('title', $announcement->exists ? 'Edit announcement' : 'Publish announcement')

@section('content')
<div class="page-heading announcement-page-heading">
    <div>
        <p class="eyebrow mb-2">Announcements</p>
        <h1>{{ $announcement->exists ? 'Edit announcement' : 'Publish announcement' }}</h1>
        <p class="text-secondary mb-0">Share an update with faculty and QUAMES Assistants.</p>
    </div>
    <a class="btn btn-soft-blue" href="{{ route('announcements.index') }}">Back to announcements</a>
</div>

<section class="content-card profile-card announcement-form-card">
    <form class="announcement-form" method="POST" enctype="multipart/form-data" action="{{ $announcement->exists ? route('announcements.update', $announcement) : route('announcements.store') }}">
        @csrf
        @if ($announcement->exists)
            @method('PUT')
        @endif
        <fieldset class="announcement-form-section">
            <legend class="announcement-form-section-title">Announcement content</legend>
            <div class="row g-3">
                <div class="col-12">
                    <label for="title" class="form-label">Announcement title</label>
                    <input id="title" name="title" type="text" value="{{ old('title', $announcement->title) }}" class="form-control @error('title') is-invalid @enderror" required maxlength="255">
                    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label for="body" class="form-label">Message</label>
                    <textarea id="body" name="body" rows="7" class="form-control @error('body') is-invalid @enderror" required>{{ old('body', $announcement->body) }}</textarea>
                    @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </fieldset>

        <fieldset class="announcement-form-section">
            <legend class="announcement-form-section-title">Audience and attachment</legend>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="program" class="form-label">Audience</label>
                    <select id="program" name="program" class="form-select @error('program') is-invalid @enderror">
                        <option value="">All programs</option>
                        @foreach (\App\Models\User::PROGRAMS as $program)
                            <option value="{{ $program }}" @selected(old('program', $announcement->program) === $program)>{{ $program }} faculty and QUAMES Assistants</option>
                        @endforeach
                    </select>
                    @error('program')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="attachment" class="form-label">Attachment <span class="text-secondary">(optional, max 10 MB)</span></label>
                    <input id="attachment" name="attachment" type="file" class="form-control announcement-attachment-input @error('attachment') is-invalid @enderror" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx">
                    @error('attachment')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @if ($announcement->attachment_path)
                        <div class="form-check announcement-current-attachment">
                            <input id="remove_attachment" name="remove_attachment" type="checkbox" value="1" class="form-check-input" @checked(old('remove_attachment'))>
                            <label for="remove_attachment" class="form-check-label">Remove current attachment ({{ $announcement->attachment_name }})</label>
                        </div>
                    @endif
                </div>
            </div>
        </fieldset>
        <div class="profile-actions announcement-form-actions">
            <button type="submit" class="btn btn-teal">{{ $announcement->exists ? 'Save changes' : 'Publish announcement' }}</button>
        </div>
    </form>
</section>
@endsection
