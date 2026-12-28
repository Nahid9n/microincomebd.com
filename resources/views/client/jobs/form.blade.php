@extends('layouts.app')
@section('title', $job->exists ? 'Edit job' : 'New job')

@section('content')
@php
    $requirements = old('requirements', $job->exists ? $job->requirements->map(fn ($r) => ['type' => $r->type->value, 'label' => $r->label])->all() : []);
    $selected = old('countries', $job->exists ? $job->countries->pluck('iso2')->all() : []);
    $reward = old('reward', $job->reward_minor ? number_format($job->reward_minor / 100, 2, '.', '') : '');
@endphp
<h1 class="h3 fw-bold mb-3">{{ $job->exists ? 'Edit job' : 'New job' }}</h1>

<form method="POST" action="{{ $job->exists ? route('client.jobs.update', $job) : route('client.jobs.store') }}" class="card rounded-4">
    @csrf
    @if ($job->exists) @method('PUT') @endif
    <div class="card-body row g-3">
        <div class="col-12"><label class="form-label" for="title">Title</label>
            <input class="form-control" id="title" name="title" maxlength="150" value="{{ old('title', $job->title) }}" required></div>
        <div class="col-md-6"><label class="form-label" for="category_id">Category</label>
            <select class="form-select" id="category_id" name="category_id" required>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('category_id', $job->category_id) == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select></div>
        <div class="col-md-2"><label class="form-label" for="currency_code">Currency</label>
            <select class="form-select" id="currency_code" name="currency_code">
                @foreach ($currencies as $currency)
                    <option @selected(old('currency_code', $job->currency_code) === $currency->code)>{{ $currency->code }}</option>
                @endforeach
            </select></div>
        <div class="col-md-4"><label class="form-label" for="reward">Reward per worker</label>
            <input class="form-control" id="reward" name="reward" inputmode="decimal" value="{{ $reward }}" required></div>
        <div class="col-md-4"><label class="form-label" for="slots_total">Workers needed</label>
            <input class="form-control" type="number" min="1" id="slots_total" name="slots_total" value="{{ old('slots_total', $job->slots_total) }}" required></div>
        <div class="col-md-4"><label class="form-label" for="claim_minutes">Minutes to finish</label>
            <input class="form-control" type="number" min="5" id="claim_minutes" name="claim_minutes" value="{{ old('claim_minutes', $job->claim_minutes) }}" required></div>
        <div class="col-md-4"><label class="form-label" for="expires_at">Expires (optional)</label>
            <input class="form-control" type="date" id="expires_at" name="expires_at" value="{{ old('expires_at', $job->expires_at?->format('Y-m-d')) }}"></div>
        <div class="col-12"><label class="form-label" for="instructions">Instructions</label>
            <textarea class="form-control" id="instructions" name="instructions" rows="5" required>{{ old('instructions', $job->instructions) }}</textarea></div>
        <div class="col-12"><label class="form-label" for="countries">Target countries (none selected means worldwide)</label>
            <select class="form-select" id="countries" name="countries[]" multiple size="6">
                @foreach ($countries as $country)
                    <option value="{{ $country->iso2 }}" @selected(in_array($country->iso2, $selected))>{{ $country->name }}</option>
                @endforeach
            </select></div>
        <div class="col-12">
            <div class="form-label">Proof the worker must send</div>
            @for ($i = 0; $i < 5; $i++)
                <div class="row g-2 mb-2">
                    <div class="col-4 col-md-2">
                        <select class="form-select" name="requirements[{{ $i }}][type]" aria-label="Proof type {{ $i + 1 }}">
                            @foreach (\App\Enums\RequirementType::cases() as $type)
                                <option value="{{ $type->value }}" @selected(($requirements[$i]['type'] ?? '') === $type->value)>{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col"><input class="form-control" name="requirements[{{ $i }}][label]" value="{{ $requirements[$i]['label'] ?? '' }}" placeholder="What to send" aria-label="Proof description {{ $i + 1 }}"></div>
                </div>
            @endfor
        </div>
        <div class="col-12 d-flex gap-2">
            <button class="btn btn-primary">Save draft</button>
            <a class="btn btn-outline-secondary" href="{{ route('client.jobs.index') }}">Cancel</a>
        </div>
    </div>
</form>
@endsection
