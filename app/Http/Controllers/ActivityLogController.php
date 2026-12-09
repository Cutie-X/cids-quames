<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function __invoke(): View
    {
        return view('activity-logs.index', [
            'activityLogs' => ActivityLog::query()
                ->with('actor')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(50),
        ]);
    }
}
