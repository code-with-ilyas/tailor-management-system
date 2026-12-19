<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $logs = ActivityLog::with(['user', 'tenant'])
            ->when($request->filled('module'), fn ($q) => $q->where('module', $request->module))
            ->when($request->filled('action'), fn ($q) => $q->where('action', $request->action))
            ->when($request->filled('search'), fn ($q) => $q->where('description', 'like', '%' . trim($request->search) . '%'))
            ->when($request->filled('from_date'), fn ($q) => $q->whereDate('created_at', '>=', $request->from_date))
            ->when($request->filled('to_date'), fn ($q) => $q->whereDate('created_at', '<=', $request->to_date))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $modules = ActivityLog::query()->distinct()->pluck('module')->filter()->sort()->values();
        $actions = ActivityLog::query()->distinct()->pluck('action')->filter()->sort()->values();

        return view('admin.activity.index', compact('logs', 'modules', 'actions'));
    }
}
