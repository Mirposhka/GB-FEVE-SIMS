@extends('layouts.auth')

@section('title', 'Log In — ' . config('app.name'))

@section('content')
<p class="login-box-msg">Sign in to your account</p>

<form action="{{ route('login') }}" method="POST">
    @csrf

    <div class="form-group">
        <label for="email" class="sr-only">Email</label>
        <div class="input-group">
            <input type="email" id="email" name="email" class="form-control @error('email') is-invalid @enderror"
                placeholder="Email address" value="{{ old('email') }}" required autocomplete="email" autofocus>
            <div class="input-group-append">
                <div class="input-group-text"><span class="fas fa-envelope"></span></div>
            </div>
        </div>
        @error('email')
        <span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>
        @enderror
    </div>

    <div class="form-group">
        <label for="password" class="sr-only">Password</label>
        <div class="input-group">
            <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror"
                placeholder="Password" required autocomplete="current-password">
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

    <div class="row align-items-center mb-3">
        <div class="col-7">
            <div class="custom-control custom-checkbox">
                <input type="checkbox" class="custom-control-input" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                <label class="custom-control-label" for="remember">Remember me</label>
            </div>
        </div>
        <div class="col-5">
            <button type="submit" class="btn btn-primary btn-block">Sign In</button>
        </div>
    </div>
</form>

<div class="d-flex justify-content-between small pt-2 border-top">
    <a href="{{ route('password.request') }}">Forgot password?</a>
    @if (Route::has('register'))
        <a href="{{ route('register') }}">Create account</a>
    @endif
</div>
@endsection
