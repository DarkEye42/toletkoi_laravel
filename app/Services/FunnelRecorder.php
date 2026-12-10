<?php

namespace App\Services;

use App\Models\FunnelEvent;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

class FunnelRecorder
{
    public function record(string $stage, ?array $context = null): void
    {
        try {
            if (! in_array($stage, FunnelEvent::STAGES, true)) {
                return;
            }

            $context = $context ?? [];
            $sessionHash = $context['session_hash'] ?? hash('sha256', (string) session()->getId());
            $userId = $context['user_id'] ?? Auth::id();

            if ($stage === 'repeat_engagement' && ! $this->hasPriorDayActivity($sessionHash, $userId)) {
                return;
            }

            $this->persist([
                'stage' => $stage,
                'session_hash' => $sessionHash,
                'user_id' => $userId,
                'listing_id' => $context['listing_id'] ?? null,
                'campaign' => session('campaign'),
                'metadata' => $context['metadata'] ?? collect($context)->except(['listing_id', 'user_id', 'session_hash', 'metadata'])->all(),
                'created_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::warning('Funnel event recording failed', [
                'stage' => $stage,
                'error' => $e->getMessage(),
            ]);
        }
    }

    protected function persist(array $attributes): void
    {
        FunnelEvent::create($attributes);
    }

    protected function hasPriorDayActivity(?string $sessionHash, mixed $userId): bool
    {
        return FunnelEvent::query()
            ->where('created_at', '<', now()->startOfDay())
            ->where(function ($query) use ($sessionHash, $userId) {
                if ($userId) {
                    $query->orWhere('user_id', $userId);
                }

                if ($sessionHash) {
                    $query->orWhere('session_hash', $sessionHash);
                }
            })
            ->exists();
    }
}
