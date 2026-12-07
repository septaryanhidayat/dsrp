<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $logs = ActivityLog::query()
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->string('search') . '%';
                $q->where(fn ($sub) => $sub
                    ->where('username', 'like', $term)
                    ->orWhere('action', 'like', $term)
                    ->orWhere('description', 'like', $term));
            })
            ->latest('logged_at')
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.logs.index', compact('logs'));
    }
}
