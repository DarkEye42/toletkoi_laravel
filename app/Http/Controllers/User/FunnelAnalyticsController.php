<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\FunnelAnalyticsQuery;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FunnelAnalyticsController extends Controller
{
    public function index(Request $request, FunnelAnalyticsQuery $query): View
    {
        $range = (int) $request->query('range', 30);

        if (! in_array($range, [7, 30, 90], true)) {
            $range = 30;
        }

        $rows = $query->forRange(now()->subDays($range)->startOfDay(), now());

        return view('dashboard.analytics.index', compact('rows', 'range'));
    }
}
