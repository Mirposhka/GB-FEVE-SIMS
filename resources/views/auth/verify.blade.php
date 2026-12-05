@extends('layouts.auth')

@section('title', 'Verify Email — ' . config('app.name'))

@section('content')
<p class="login-box-msg">Verify your email address</p>

@if (session('resent'))
    <div class="alert alert-success" role="alert">
        A new verification link has been sent to your email.
    </div>
@endif

<p class="small text-muted">
    Check your inbox for a verification link before continuing.
</p>

<form method="POST" action="{{ route('verification.resend') }}">
    @csrf
    <button type="submit" class="btn btn-primary btn-block">Resend Verification Email</button>
</form>
@endsection
