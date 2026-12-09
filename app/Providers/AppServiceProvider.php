<?php

namespace App\Providers;

use App\Models\Announcement;
use App\Models\DeadlineChangeLog;
use App\Models\DocumentRequirement;
use App\Models\DocumentSubmission;
use App\Models\DocumentSubmissionHistory;
use App\Models\IsoDocumentReference;
use App\Models\IsoDocumentReferenceRevision;
use App\Models\User;
use App\Observers\ActivityLogObserver;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        User::observe(ActivityLogObserver::class);
        DocumentRequirement::observe(ActivityLogObserver::class);
        DocumentSubmission::observe(ActivityLogObserver::class);
        DocumentSubmissionHistory::observe(ActivityLogObserver::class);
        DeadlineChangeLog::observe(ActivityLogObserver::class);
        Announcement::observe(ActivityLogObserver::class);
        IsoDocumentReference::observe(ActivityLogObserver::class);
        IsoDocumentReferenceRevision::observe(ActivityLogObserver::class);

        View::composer('layouts.app', function (ViewInstance $view): void {
            $user = Auth::user();

            $view->with(
                'unreadNotificationCount',
                $user?->unreadNotifications()->count() ?? 0,
            );
        });
    }
}
