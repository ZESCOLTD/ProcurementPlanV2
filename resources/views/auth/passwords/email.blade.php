@extends('layouts.guest')

@section('title', __('Reset password'))
@section('heading', __('Forgot your password?'))
@section('subheading', __('Enter your email address and we will send you a link to choose a new one.'))

@section('content')
    <form method="POST" action="{{ route('password.email') }}" data-auth-form data-busy="{{ __('Sending...') }}" novalidate>
        @csrf

        <div class="auth-field">
            <label for="email">{{ __('Email address') }}</label>
            <div class="auth-input">
                <i class="fas fa-envelope lead-icon" aria-hidden="true"></i>
                <input id="email" type="email" name="email" value="{{ old('email') }}"
                       class="@error('email') is-invalid @enderror"
                       placeholder="name@zesco.co.zm" required autocomplete="email" autofocus>
            </div>
        </div>

        <button type="submit" class="auth-btn">
            <i class="fas fa-paper-plane" aria-hidden="true"></i> {{ __('Send reset link') }}
        </button>

        <div class="auth-links">
            <a href="{{ route('login') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i> {{ __('Back to sign in') }}</a>
        </div>
    </form>
@endsection
