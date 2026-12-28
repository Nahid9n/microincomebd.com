<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\Client\JobRequest;
use App\Models\Category;
use App\Models\CommissionSetting;
use App\Models\Country;
use App\Models\Currency;
use App\Models\MicroJob;
use App\Services\Jobs\JobDraftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class JobController extends Controller
{
    public function index(Request $request): View
    {
        return view('client.jobs.index', [
            'jobs' => $request->user()->postedJobs()->with('category')->latest('id')->paginate(10),
            'bps' => (int) CommissionSetting::whereNull('category_id')->whereNull('currency_code')->value('rate_bps'),
        ]);
    }

    public function create(): View
    {
        return $this->form(new MicroJob(['currency_code' => 'BDT', 'claim_minutes' => 60]));
    }

    public function store(JobRequest $request, JobDraftService $drafts): RedirectResponse
    {
        $drafts->save($request->user(), $request->validated());

        return redirect()->route('client.jobs.index')->with('status', 'Draft saved.');
    }

    public function edit(MicroJob $job): View
    {
        Gate::authorize('update', $job);

        return $this->form($job->load('requirements', 'countries'));
    }

    public function update(JobRequest $request, MicroJob $job, JobDraftService $drafts): RedirectResponse
    {
        Gate::authorize('update', $job);
        $drafts->save($request->user(), $request->validated(), $job);

        return redirect()->route('client.jobs.index')->with('status', 'Draft updated.');
    }

    public function destroy(MicroJob $job): RedirectResponse
    {
        Gate::authorize('delete', $job);
        $job->delete();

        return back()->with('status', 'Draft deleted.');
    }

    private function form(MicroJob $job): View
    {
        return view('client.jobs.form', [
            'job' => $job,
            'categories' => Category::where('is_active', true)->orderBy('sort')->get(),
            'currencies' => Currency::where('is_active', true)->get(),
            'countries' => Country::where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}
