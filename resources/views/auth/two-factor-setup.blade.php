@extends('layouts.app')
@section('title', 'Security')

@section('content')
<div class="card rounded-4 mx-auto" style="max-width: 34rem">
    <div class="card-body p-4">
        <h1 class="h4 fw-bold">Two-factor login</h1>

        @if (session('recovery_codes'))
            <div class="alert alert-warning">
                <p class="fw-semibold mb-2">Save these recovery codes now. They are shown only once.</p>
                <div class="row row-cols-2 font-monospace">
                    @foreach (session('recovery_codes') as $code)
                        <div class="col">{{ $code }}</div>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($secret)
            <p class="text-secondary">Scan this code with an authenticator app, then enter the 6-digit number it shows.</p>
            <canvas data-qr="{{ $uri }}" class="d-block mx-auto mb-2"></canvas>
            <p class="text-center small">Or type this key: <code>{{ $secret }}</code></p>
            <form method="POST" action="{{ route('two-factor.enable') }}">
                @csrf
                <label class="form-label" for="code">6-digit code</label>
                <input class="form-control mb-3" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" required>
                <label class="form-label" for="password">Your password</label>
                <input class="form-control mb-3" type="password" id="password" name="password" autocomplete="current-password" required>
                <button class="btn btn-primary">Turn on</button>
            </form>
        @else
            <p><span class="badge text-bg-success">On</span></p>
            @unless (auth()->user()->isStaff())
                <form method="POST" action="{{ route('two-factor.disable') }}">
                    @csrf
                    @method('DELETE')
                    <label class="form-label" for="password">Your password</label>
                    <input class="form-control mb-3" type="password" id="password" name="password" required>
                    <button class="btn btn-outline-danger">Turn off</button>
                </form>
            @endunless
        @endif
    </div>
</div>
@endsection
