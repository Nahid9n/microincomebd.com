<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\MicroJob;
use App\Services\Jobs\PublishingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PublishController extends Controller
{
    public function __invoke(Request $request, MicroJob $job, string $action, PublishingService $publishing): RedirectResponse
    {
        // The service checks ownership again under a row lock.
        abort_unless($job->client_id === $request->user()->id, 403);
        $publishing->{$action}($job->id, $request->user()->id);

        return back()->with('status', [
            'publish' => 'Sent for admin approval. The budget is now held in escrow.',
            'pause' => 'Job paused.',
            'resume' => 'Job resumed.',
            'cancel' => 'Job cancelled. Money for unused places is back in your wallet.',
        ][$action]);
    }
}
