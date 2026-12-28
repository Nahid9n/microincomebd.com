<?php

namespace App\Http\Controllers;

use App\Models\Deposit;
use App\Models\SubmissionFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Private uploads are only ever served through these checks. */
class FileController extends Controller
{
    public function proof(Request $request, SubmissionFile $file): StreamedResponse
    {
        $submission = $file->revision->submission;
        $user = $request->user();
        abort_unless($submission->worker_id === $user->id || $submission->job->client_id === $user->id || $user->can('disputes.resolve'), 404);

        return Storage::disk('local')->download($file->path);
    }

    public function slip(Request $request, Deposit $deposit): StreamedResponse
    {
        abort_unless($deposit->proof_path && ($deposit->user_id === $request->user()->id || $request->user()->can('deposits.approve')), 404);

        return Storage::disk('local')->download($deposit->proof_path);
    }
}
