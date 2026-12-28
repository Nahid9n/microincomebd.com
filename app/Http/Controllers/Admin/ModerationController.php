<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JobDispute;
use App\Models\MicroJob;
use App\Services\Admin\AdminAudit;
use App\Services\Jobs\PublishingService;
use App\Services\Submissions\SubmissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ModerationController extends Controller
{
    public function __construct(private AdminAudit $audit) {}

    public function jobs(): View
    {
        return view('admin.moderation', ['jobs' => MicroJob::with('client', 'category', 'requirements', 'countries')
            ->where('status', 'pending_review')->oldest('updated_at')->paginate(10)]);
    }

    public function moderate(Request $request, MicroJob $job, PublishingService $publishing): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'reason' => ['required_if:decision,reject', 'nullable', 'string', 'max:255'],
        ]);
        $data['decision'] === 'approve' ? $publishing->approve($job->id) : $publishing->reject($job->id, $data['reason']);
        $this->audit->log("job.{$data['decision']}", $job, $data['reason'] ?? null);

        return back()->with('status', 'Job updated.');
    }

    public function disputes(): View
    {
        return view('admin.disputes', ['disputes' => JobDispute::with('submission.job', 'submission.worker', 'submission.revisions.files', 'submission.revisions.reviews')
            ->orderByRaw("status = 'resolved'")->latest('id')->paginate(10)]);
    }

    public function resolve(Request $request, JobDispute $dispute, SubmissionService $work): RedirectResponse
    {
        $data = $request->validate(['decision' => ['required', Rule::in(['worker', 'client'])], 'note' => ['required', 'string', 'max:500']]);
        $work->resolve($dispute->id, $request->user()->id, $data['decision'] === 'worker', $data['note']);
        $this->audit->log("dispute.{$data['decision']}", $dispute, $data['note']);

        return back()->with('status', 'Dispute resolved.');
    }
}
