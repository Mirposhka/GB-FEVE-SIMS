@extends('layouts.auth')

@section('title', 'Confirm Password — ' . config('app.name'))

@section('content')
<p class="login-box-msg">Confirm your password to continue</p>

<form method="POST" action="{{ route('password.confirm') }}">
    @csrf

    <div class="form-group">
        <label for="password" class="sr-only">Password</label>
        <div class="input-group">
            <input id="password" type="password" class="form-control @error('password') is-invalid @enderror"
                name="password" placeholder="Password" required autocomplete="current-password" autofocus>
            <div class="input-group-append">
                <button type="button" class="btn btn-outline-secondary" data-toggle-password="password"
                    aria-label="Show password" aria-pressed="false" title="Show password">
                    <span class="fas fa-eye" aria-hidden="true"></span>
                </button>
            </div>
        </div>
        @error('password')
        <span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>
        @enderror
    </div>

    <button type="submit" class="btn btn-primary btn-block mb-3">Confirm Password</button>
</form>

@if (Route::has('password.request'))
    <div class="text-center small pt-2 border-top">
        <a href="{{ route('password.request') }}">Forgot password?</a>
    </div>
@endif
@endsection
