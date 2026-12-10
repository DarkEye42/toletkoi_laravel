<?php

namespace App\Http\Middleware;

use App\Services\FunnelRecorder;
use Closure;
use Illuminate\Http\Request;

class RecordVisitor
{
    public function handle(Request $request, Closure $next)
    {
        if (! session()->has('funnel_visitor_recorded')) {
            app(FunnelRecorder::class)->record('visitor');
            session()->put('funnel_visitor_recorded', true);
            app(FunnelRecorder::class)->record('repeat_engagement');
        }

        return $next($request);
    }
}
