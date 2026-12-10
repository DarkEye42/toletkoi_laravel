<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    /**
     * Show the authenticated user's account activity history.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $types = ActivityLog::where('user_id', $user->id)
            ->select('type')
            ->distinct()
            ->orderBy('type')
            ->pluck('type');

        $query = ActivityLog::where('user_id', $user->id)->latest();

        if ($request->filled('type') && $types->contains($request->string('type')->toString())) {
            $query->where('type', $request->string('type')->toString());
        }

        $activities = $query->paginate(25)->withQueryString();

        return view('dashboard.activity.index', compact('activities', 'types'));
    }
}
