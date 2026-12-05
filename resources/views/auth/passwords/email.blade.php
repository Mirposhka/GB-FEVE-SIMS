@extends('layouts.auth')

@section('title', 'Reset Password — ' . config('app.name'))

@section('content')
<p class="login-box-msg">Reset your password</p>

@if (session('status'))
    <div class="alert alert-success" role="alert">{{ session('status') }}</div>
@endif

<form method="POST" action="{{ route('password.email') }}">
    @csrf

    <div class="form-group">
        <label for="email" class="sr-only">Email</label>
        <div class="input-group">
            <input type="email" id="email" class="form-control @error('email') is-invalid @enderror"
                placeholder="Email address" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus>
            <div class="input-group-append">
                <div class="input-group-text"><span class="fas fa-envelope"></span></div>
            </div>
        </div>
        @error('email')
        <span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>
        @enderror
    </div>

    <button type="submit" class="btn btn-primary btn-block mb-3">Send Reset Link</button>
</form>

<div class="d-flex justify-content-between small pt-2 border-top">
    <a href="{{ route('login') }}">Back to sign in</a>
    @if (Route::has('register'))
        <a href="{{ route('register') }}">Create account</a>
    @endif
</div>
@endsection
