<?php

namespace App\Http\Controllers\Worker;

use App\Http\Controllers\Controller;
use App\Models\JobSubmission;
use App\Models\MicroJob;
use App\Services\Submissions\SubmissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class WorkController extends Controller
{
    public function index(Request $request): View
    {
        return view('work.index', ['submissions' => $request->user()->submissions()->with('job')->latest('updated_at')->paginate(15)]);
    }

    public function claim(Request $request, MicroJob $job, SubmissionService $work): RedirectResponse
    {
        $id = $work->claim($job->id, $request->user()->id);

        return redirect()->route('work.show', JobSubmission::findOrFail($id))->with('status', 'The job is yours. Send your proof before the time ends.');
    }

    public function show(Request $request, JobSubmission $submission): View
    {
        abort_unless($submission->worker_id === $request->user()->id, 404);

        return view('work.show', ['submission' => $submission->load('job.requirements', 'dispute', 'revisions.files', 'revisions.reviews')]);
    }

    public function submit(Request $request, JobSubmission $submission, SubmissionService $work): RedirectResponse
    {
        abort_unless($submission->worker_id === $request->user()->id, 404);

        $rules = [];
        foreach ($submission->job->requirements as $r) {
            $required = $r->is_required ? 'required' : 'nullable';
            $rules += match ($r->type->value) {
                'text' => ["text.{$r->id}" => [$required, 'string', 'max:2000']],
                'screenshot' => ["files.{$r->id}" => [$required, 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096']],
                default => ["files.{$r->id}" => [$required, 'file', 'mimes:jpg,jpeg,png,pdf,txt,zip', 'max:8192']],
            };
        }
        $request->validate($rules, ['required' => 'Please send every proof that is asked for.']);

        $text = [];
        $files = [];
        foreach ($submission->job->requirements as $r) {
            if ($r->type->value === 'text') {
                $text[] = "{$r->label}: ".$request->input("text.{$r->id}");
            } elseif ($file = $request->file("files.{$r->id}")) {
                $files[] = [
                    'requirement_id' => $r->id, 'mime' => $file->getMimeType(), 'size' => $file->getSize(),
                    'sha256' => hash_file('sha256', $file->getRealPath()),
                    'path' => $file->store("proofs/{$submission->ulid}", 'local'),
                ];
            }
        }

        try {
            $work->submit($submission->id, $request->user()->id, implode("\n", $text) ?: null, $files);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete(array_column($files, 'path'));
            throw $e;
        }

        return redirect()->route('work.index')->with('status', 'Your work was sent for review.');
    }

    public function dispute(Request $request, JobSubmission $submission, SubmissionService $work): RedirectResponse
    {
        abort_unless($submission->worker_id === $request->user()->id, 404);
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $work->dispute($submission->id, $request->user()->id, $data['reason']);

        return back()->with('status', 'Dispute sent to the admin.');
    }
}
