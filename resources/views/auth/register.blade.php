@extends('layouts.auth')
@section('title', 'Create your account')
@section('subtitle', 'Earn from small tasks, or hire people to do them.')

@section('content')
<form method="POST" action="{{ route('register') }}">
    @csrf
    <input type="hidden" name="ref" value="{{ old('ref', $ref) }}">
    <div class="row g-2 mb-3" role="radiogroup" aria-label="Account type">
        <div class="col-6">
            <input class="btn-check" type="radio" name="account_type" id="worker" value="worker" @checked(old('account_type', 'worker') === 'worker')>
            <label class="btn btn-outline-secondary role-option w-100 h-100" for="worker">I want to work<br><small class="fw-normal">Complete jobs, get paid</small></label>
        </div>
        <div class="col-6">
            <input class="btn-check" type="radio" name="account_type" id="client" value="client" @checked(old('account_type') === 'client')>
            <label class="btn btn-outline-secondary role-option w-100 h-100" for="client">I want to hire<br><small class="fw-normal">Post jobs, review work</small></label>
        </div>
    </div>
    <div class="mb-3">
        <label class="form-label" for="name">Full name</label>
        <input class="form-control" id="name" name="name" value="{{ old('name') }}" autocomplete="name" required>
    </div>
    <div class="mb-3">
        <label class="form-label" for="email">Email</label>
        <input class="form-control" type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="username" required>
    </div>
    <div class="mb-3">
        <label class="form-label" for="country_code">Country</label>
        <select class="form-select" id="country_code" name="country_code" required>
            @foreach ($countries as $country)
                <option value="{{ $country->iso2 }}" @selected(old('country_code', 'BD') === $country->iso2)>{{ $country->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="row g-2 mb-3">
        <div class="col-sm-6">
            <label class="form-label" for="password">Password</label>
            <input class="form-control" type="password" id="password" name="password" autocomplete="new-password" required>
        </div>
        <div class="col-sm-6">
            <label class="form-label" for="password_confirmation">Confirm password</label>
            <input class="form-control" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
        </div>
        <div class="form-text">At least 8 characters, with letters and numbers.</div>
    </div>
    <div class="form-check mb-4">
        <input class="form-check-input" type="checkbox" id="terms" name="terms" value="1" required>
        <label class="form-check-label" for="terms">I accept the terms and privacy policy</label>
    </div>
    <button class="btn btn-primary w-100">Create account</button>
</form>
@endsection

@section('footer')
    Already have an account? <a href="{{ route('login') }}">Log in</a>
@endsection
