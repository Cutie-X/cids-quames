<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAnnouncementRequest;
use App\Http\Requests\UpdateAnnouncementRequest;
use App\Models\Announcement;
use App\Models\User;
use App\Notifications\AppNoticeNotification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AnnouncementController extends Controller
{
    public function index(Request $request): View
    {
        $query = Announcement::query()
            ->with('publisher')
            ->orderByDesc('published_at')
            ->orderByDesc('id');

        if (in_array($request->user()->role, [User::ROLE_FACULTY, User::ROLE_ASSISTANT_QUAMES], true)) {
            $query->where(function ($query) use ($request): void {
                $query->whereNull('program')
                    ->orWhere('program', $request->user()->program);
            });
        }

        return view('announcements.index', [
            'announcements' => $query->paginate(15),
            'canManageAnnouncements' => $request->user()->can('create', Announcement::class),
        ]);
    }

    public function create(): View
    {
        return view('announcements.form', [
            'announcement' => new Announcement,
        ]);
    }

    public function store(StoreAnnouncementRequest $request): RedirectResponse
    {
        $attributes = $request->validated();
        $file = $request->file('attachment');
        $attachmentPath = $file instanceof UploadedFile ? $this->storeAttachment($file) : null;

        try {
            $announcement = DB::transaction(function () use ($request, $attributes, $file, $attachmentPath): Announcement {
                $announcement = Announcement::create([
                    'title' => $attributes['title'],
                    'body' => $attributes['body'],
                    'program' => $attributes['program'] ?? null,
                    'attachment_path' => $attachmentPath,
                    'attachment_name' => $file instanceof UploadedFile ? $this->originalFilename($file) : null,
                    'published_by' => $request->user()->id,
                    'published_at' => now(),
                ]);

                Notification::send(
                    $this->announcementRecipients($announcement),
                    new AppNoticeNotification(
                        'New QUAMES announcement',
                        $announcement->title,
                        route('announcements.index', [], false),
                        'announcement',
                        $announcement->id,
                    ),
                );

                return $announcement;
            });
        } catch (Throwable $exception) {
            if ($attachmentPath !== null) {
                Storage::disk('local')->delete($attachmentPath);
            }

            throw $exception;
        }

        return redirect()
            ->route('announcements.index')
            ->with('status', 'Announcement published.');
    }

    public function edit(Announcement $announcement): View
    {
        Gate::authorize('update', $announcement);

        return view('announcements.form', [
            'announcement' => $announcement,
        ]);
    }

    public function update(
        UpdateAnnouncementRequest $request,
        Announcement $announcement,
    ): RedirectResponse {
        $attributes = $request->validated();
        $file = $request->file('attachment');
        $newAttachmentPath = $file instanceof UploadedFile ? $this->storeAttachment($file) : null;
        $oldAttachmentPath = $announcement->attachment_path;

        try {
            DB::transaction(function () use ($announcement, $attributes, $file, $newAttachmentPath): void {
                $announcement->update([
                    'title' => $attributes['title'],
                    'body' => $attributes['body'],
                    'program' => $attributes['program'] ?? null,
                    'attachment_path' => $newAttachmentPath
                        ?? (! ($attributes['remove_attachment'] ?? false) ? $announcement->attachment_path : null),
                    'attachment_name' => $file instanceof UploadedFile
                        ? $this->originalFilename($file)
                        : (! ($attributes['remove_attachment'] ?? false) ? $announcement->attachment_name : null),
                ]);
            });
        } catch (Throwable $exception) {
            if ($newAttachmentPath !== null) {
                Storage::disk('local')->delete($newAttachmentPath);
            }

            throw $exception;
        }

        $attachmentWasRemoved = $newAttachmentPath !== null || ($attributes['remove_attachment'] ?? false);

        if ($attachmentWasRemoved && $oldAttachmentPath !== null) {
            Storage::disk('local')->delete($oldAttachmentPath);
        }

        return redirect()
            ->route('announcements.index')
            ->with('status', 'Announcement updated.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        Gate::authorize('delete', $announcement);
        $attachmentPath = $announcement->attachment_path;
        $announcement->delete();

        if ($attachmentPath !== null) {
            Storage::disk('local')->delete($attachmentPath);
        }

        return redirect()
            ->route('announcements.index')
            ->with('status', 'Announcement deleted.');
    }

    public function download(Announcement $announcement): StreamedResponse
    {
        Gate::authorize('view', $announcement);
        abort_unless(
            $announcement->attachment_path !== null
                && Storage::disk('local')->exists($announcement->attachment_path),
            404,
        );

        return Storage::disk('local')->download(
            $announcement->attachment_path,
            $announcement->attachment_name,
        );
    }

    private function storeAttachment(UploadedFile $file): string
    {
        $path = $file->store('announcements', 'local');

        if (! is_string($path)) {
            throw new RuntimeException('The announcement attachment could not be stored.');
        }

        return $path;
    }

    private function originalFilename(UploadedFile $file): string
    {
        return Str::of($file->getClientOriginalName())
            ->replace('\\', '/')
            ->afterLast('/')
            ->toString();
    }

    /**
     * @return Collection<int, User>
     */
    private function announcementRecipients(Announcement $announcement): Collection
    {
        return User::query()
            ->whereIn('role', [User::ROLE_ASSISTANT_QUAMES, User::ROLE_FACULTY])
            ->when($announcement->program !== null, fn ($query) => $query->where('program', $announcement->program))
            ->get();
    }
}
