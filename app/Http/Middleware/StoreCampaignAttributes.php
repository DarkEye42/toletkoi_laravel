<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class StoreCampaignAttributes
{
    public function handle(Request $request, Closure $next)
    {
        $campaign = array_filter([
            'source' => $request->query('utm_source'),
            'medium' => $request->query('utm_medium'),
            'campaign' => $request->query('utm_campaign'),
            'term' => $request->query('utm_term'),
            'content' => $request->query('utm_content'),
        ], fn ($value) => $value !== null && $value !== '');

        if ($campaign !== []) {
            session()->put('campaign', array_merge($campaign, session('campaign', [])));
        }

        if (! session()->has('first_seen_at')) {
            session()->put('first_seen_at', now()->toDateTimeString());
        }

        return $next($request);
    }
}
