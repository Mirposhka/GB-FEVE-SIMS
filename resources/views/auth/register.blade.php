@extends('layouts.auth')

@section('title', 'Create Account — ' . config('app.name'))

@section('content')
<p class="login-box-msg">Create a new account</p>

<form method="POST" action="{{ route('register') }}">
    @csrf

    <div class="form-row">
        <div class="form-group col-6">
            <label for="first_name" class="sr-only">First Name</label>
            <input id="first_name" type="text" class="form-control @error('first_name') is-invalid @enderror"
                name="first_name" placeholder="First name" value="{{ old('first_name') }}" required autocomplete="given-name" autofocus>
            @error('first_name')
            <span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>
            @enderror
        </div>

        <div class="form-group col-6">
            <label for="last_name" class="sr-only">Last Name</label>
            <input id="last_name" type="text" class="form-control @error('last_name') is-invalid @enderror"
                name="last_name" placeholder="Last name" value="{{ old('last_name') }}" required autocomplete="family-name">
            @error('last_name')
            <span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>
            @enderror
        </div>
    </div>

    <div class="form-group">
        <label for="email" class="sr-only">Email</label>
        <div class="input-group">
            <input id="email" type="email" class="form-control @error('email') is-invalid @enderror"
                name="email" placeholder="Email address" value="{{ old('email') }}" required autocomplete="email">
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
            <input id="password" type="password" class="form-control @error('password') is-invalid @enderror"
                name="password" placeholder="Password (min. 8 characters)" required autocomplete="new-password">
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

    <button type="submit" class="btn btn-primary btn-block mb-3">Create Account</button>
</form>

<div class="text-center small pt-2 border-top">
    <a href="{{ route('login') }}">Already have an account? Sign in</a>
</div>
@endsection
