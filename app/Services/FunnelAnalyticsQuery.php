<?php

namespace App\Services;

use App\Models\FunnelEvent;
use DateTimeInterface;
use Illuminate\Support\Collection;

class FunnelAnalyticsQuery
{
    public function forRange(DateTimeInterface $from, DateTimeInterface $to): Collection
    {
        $aggregates = FunnelEvent::query()
            ->selectRaw('stage, COUNT(*) as hits, COUNT(DISTINCT session_hash) as distinct_sessions, COUNT(DISTINCT user_id) as distinct_users')
            ->whereBetween('created_at', [$from, $to])
            ->groupBy('stage')
            ->get()
            ->keyBy('stage');

        $rows = collect();
        $previousHits = null;

        foreach (FunnelEvent::STAGES as $stage) {
            $aggregate = $aggregates->get($stage);
            $hits = (int) ($aggregate?->hits ?? 0);

            $rows->push([
                'stage' => $stage,
                'hits' => $hits,
                'distinct_sessions' => (int) ($aggregate?->distinct_sessions ?? 0),
                'distinct_users' => (int) ($aggregate?->distinct_users ?? 0),
                'conversion_rate' => $previousHits === null
                    ? null
                    : ($previousHits === 0 ? 0 : $hits / $previousHits),
            ]);

            $previousHits = $hits;
        }

        return $rows;
    }
}
