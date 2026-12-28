<?php

namespace App\Http\Controllers\Worker;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Country;
use App\Models\MicroJob;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BrowseController extends Controller
{
    public function index(Request $request): View
    {
        $filters = array_filter($request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', Rule::exists('categories', 'slug')],
            'country' => ['nullable', Rule::exists('countries', 'iso2')],
            'min' => ['nullable', 'regex:/^\d{1,9}(\.\d{1,2})?$/'],
            'sort' => ['nullable', Rule::in(['latest', 'reward', 'ending'])],
        ]), 'filled');

        $jobs = MicroJob::openFor($request->user())
            ->with('category', 'client', 'countries')
            ->when($filters['search'] ?? null, fn ($q, $s) => $q->where('title', 'like', "%$s%"))
            ->when($filters['category'] ?? null, fn ($q, $slug) => $q->whereHas('category', fn ($c) => $c->where('slug', $slug)))
            // A chosen country shows jobs open to it, including worldwide ones.
            ->when($filters['country'] ?? null, fn ($q, $iso) => $q->where(fn ($q) => $q->whereDoesntHave('countries')
                ->orWhereHas('countries', fn ($c) => $c->where('iso2', $iso))))
            ->when($filters['min'] ?? null, fn ($q, $min) => $q->where('reward_minor', '>=', Money::toMinor($min)));

        match ($filters['sort'] ?? 'latest') {
            'reward' => $jobs->orderByDesc('reward_minor'),
            'ending' => $jobs->orderByRaw('expires_at IS NULL, expires_at'),
            default => $jobs->latest('id'),
        };

        return view('jobs.browse', [
            'jobs' => $jobs->paginate(12)->withQueryString(),
            'filters' => $filters,
            'activeFilters' => count(array_diff_key($filters, ['sort' => 1])),
            'categories' => Category::where('is_active', true)->orderBy('sort')->get(),
            'countries' => Country::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function show(Request $request, MicroJob $job): View
    {
        // Anything not open to this worker does not exist for them.
        abort_unless(MicroJob::openFor($request->user())->whereKey($job->id)->exists(), 404);

        $job->load('category', 'client', 'countries', 'requirements');

        return view($request->boolean('drawer') ? 'jobs.details' : 'jobs.show', [
            'job' => $job,
            'clientJobs' => $job->client->postedJobs()->whereIn('status', ['active', 'completed'])->count(),
        ]);
    }
}
