<?php

namespace App\Http\Controllers;

use App\Models\KoifindRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class JobFeedController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(Schema::hasTable('koifind_requests'), 404);

        $filters = [
            'q' => trim((string) $request->input('q', '')),
            'listing_type' => (string) $request->input('listing_type', ''),
            'bedrooms' => (string) $request->input('bedrooms', ''),
            'area' => trim((string) $request->input('area', '')),
            'min_budget' => (string) $request->input('min_budget', ''),
            'max_budget' => (string) $request->input('max_budget', ''),
            'min_bounty' => (string) $request->input('min_bounty', ''),
            'max_bounty' => (string) $request->input('max_bounty', ''),
            'sort' => (string) $request->input('sort', 'latest'),
        ];

        if (! in_array($filters['listing_type'], ['rent', 'sale', 'sublet', 'shared'], true)) {
            $filters['listing_type'] = '';
        }

        if (! in_array($filters['sort'], ['latest', 'bounty_high', 'bounty_low'], true)) {
            $filters['sort'] = 'latest';
        }

        $query = KoifindRequest::query()
            ->where('status', KoifindRequest::STATUS_PENDING)
            ->withCount('applications');

        if ($filters['q'] !== '') {
            $term = '%'.$filters['q'].'%';
            $query->where(function ($builder) use ($term) {
                $builder->where('criteria->title', 'like', $term)
                    ->orWhere('preferred_area', 'like', $term)
                    ->orWhere('notes', 'like', $term);
            });
        }

        if ($filters['listing_type'] !== '') {
            $query->where('criteria->listing_type', $filters['listing_type']);
        }

        if ($filters['bedrooms'] !== '' && is_numeric($filters['bedrooms'])) {
            $query->where('criteria->bedrooms', (int) $filters['bedrooms']);
        }

        if ($filters['area'] !== '') {
            $query->where('preferred_area', 'like', '%'.$filters['area'].'%');
        }

        if ($filters['min_budget'] !== '' && is_numeric($filters['min_budget'])) {
            $minBudget = (float) $filters['min_budget'];
            $query->where(function ($builder) use ($minBudget) {
                $builder->whereNull('budget_max')->orWhere('budget_max', '>=', $minBudget);
            });
        }

        if ($filters['max_budget'] !== '' && is_numeric($filters['max_budget'])) {
            $maxBudget = (float) $filters['max_budget'];
            $query->where(function ($builder) use ($maxBudget) {
                $builder->whereNull('budget_min')->orWhere('budget_min', '<=', $maxBudget);
            });
        }

        if ($filters['min_bounty'] !== '' && is_numeric($filters['min_bounty'])) {
            $query->whereNotNull('bounty')->where('bounty', '>=', (float) $filters['min_bounty']);
        }

        if ($filters['max_bounty'] !== '' && is_numeric($filters['max_bounty'])) {
            $query->whereNotNull('bounty')->where('bounty', '<=', (float) $filters['max_bounty']);
        }

        match ($filters['sort']) {
            'bounty_high' => $query->orderByDesc('bounty')->latest('id'),
            'bounty_low' => $query->orderBy('bounty')->latest('id'),
            default => $query->latest('id'),
        };

        $jobs = $query->paginate(12)->withQueryString();

        $hasFilters = collect($filters)
            ->except('sort')
            ->contains(fn ($value) => $value !== '');

        return view('jobs.index', [
            'jobs' => $jobs,
            'filters' => $filters,
            'hasFilters' => $hasFilters,
        ]);
    }

    public function show(string $slug, int $koifindRequest)
    {
        abort(404);
    }
}
