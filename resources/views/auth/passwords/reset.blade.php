@extends('layouts.auth')

@section('title', 'Set New Password — ' . config('app.name'))

@section('content')
<p class="login-box-msg">Set a new password</p>

<form method="POST" action="{{ route('password.update') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">

    <div class="form-group">
        <label for="email" class="sr-only">Email</label>
        <div class="input-group">
            <input id="email" type="email" class="form-control @error('email') is-invalid @enderror"
                name="email" placeholder="Email address" value="{{ $email ?? old('email') }}" required autocomplete="email" autofocus>
            <div class="input-group-append">
                <div class="input-group-text"><span class="fas fa-envelope"></span></div>
            </div>
        </div>
        @error('email')
        <span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>
        @enderror
    </div>

    <div class="form-group">
        <label for="password" class="sr-only">New Password</label>
        <div class="input-group">
            <input id="password" type="password" class="form-control @error('password') is-invalid @enderror"
                name="password" placeholder="New password" required autocomplete="new-password">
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

    <div class="form-group">
        <label for="password-confirm" class="sr-only">Confirm Password</label>
        <div class="input-group">
            <input id="password-confirm" type="password" class="form-control"
                name="password_confirmation" placeholder="Confirm password" required autocomplete="new-password">
            <div class="input-group-append">
                <button type="button" class="btn btn-outline-secondary" data-toggle-password="password-confirm"
                    aria-label="Show password" aria-pressed="false" title="Show password">
                    <span class="fas fa-eye" aria-hidden="true"></span>
                </button>
            </div>
        </div>
    </div>

    <button type="submit" class="btn btn-primary btn-block">Reset Password</button>
</form>
@endsection
