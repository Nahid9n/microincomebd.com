<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\JobSubmission;
use App\Services\Submissions\SubmissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        return view('review.index', [
            'submissions' => JobSubmission::with('job', 'worker')
                ->whereHas('job', fn ($q) => $q->where('client_id', $request->user()->id))
                ->where('status', 'submitted')->orderBy('review_due_at')->paginate(15),
        ]);
    }

    public function show(Request $request, JobSubmission $submission): View
    {
        abort_unless($submission->job->client_id === $request->user()->id, 404);

        return view('review.show', ['submission' => $submission->load('job', 'worker', 'revisions.files', 'revisions.reviews')]);
    }

    public function decide(Request $request, JobSubmission $submission, SubmissionService $work): RedirectResponse
    {
        abort_unless($submission->job->client_id === $request->user()->id, 404);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject', 'revision'])],
            'reason' => ['required_unless:decision,approve', 'nullable', 'string', 'max:500'],
        ]);
        $userId = $request->user()->id;

        match ($data['decision']) {
            'approve' => $work->approve($submission->id, $userId),
            'reject' => $work->reject($submission->id, $userId, $data['reason']),
            'revision' => $work->requestRevision($submission->id, $userId, $data['reason']),
        };

        return redirect()->route('client.review.index')->with('status', 'Your decision was saved.');
    }
}
