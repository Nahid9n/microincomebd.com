@extends('layouts.app')
@section('title', 'My jobs')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 fw-bold mb-0">My jobs</h1>
    <a class="btn btn-primary" href="{{ route('client.jobs.create') }}">New job</a>
</div>
<p class="text-secondary">Jobs are saved as drafts. Publishing opens when wallet deposits are added.</p>

<div class="card rounded-4">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Job</th><th>Reward</th><th>Workers</th><th>Total with fee</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($jobs as $job)
                    <tr>
                        <td><div class="fw-semibold">{{ $job->title }}</div><small class="text-secondary">{{ $job->category->name }}</small></td>
                        <td>{{ \App\Support\Money::format($job->reward_minor, $job->currency_code) }}</td>
                        <td>{{ $job->slots_total }}</td>
                        <td>{{ \App\Support\Money::format(($job->reward_minor + \App\Support\Money::feeFor($job->reward_minor, $bps)) * $job->slots_total, $job->currency_code) }}</td>
                        <td><span class="badge text-bg-secondary">{{ $job->status->value }}</span></td>
                        <td class="text-end text-nowrap">
                            @can('update', $job)
                                <a class="btn btn-sm btn-outline-secondary" href="{{ route('client.jobs.edit', $job) }}">Edit</a>
                                <form class="d-inline" method="POST" action="{{ route('client.jobs.destroy', $job) }}" data-confirm="Delete this draft?">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-secondary py-4">No jobs yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $jobs->links() }}</div>
@endsection
