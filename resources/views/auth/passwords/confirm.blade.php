@extends('layouts.guest')

@section('title', __('Confirm password'))
@section('heading', __('Confirm your password'))
@section('subheading', __('This is a protected area. Please confirm your password before continuing.'))

@section('content')
    <form method="POST" action="{{ route('password.confirm') }}" data-auth-form data-busy="{{ __('Checking...') }}" novalidate>
        @csrf

        <div class="auth-field">
            <label for="password">{{ __('Password') }}</label>
            <div class="auth-input">
                <i class="fas fa-lock lead-icon" aria-hidden="true"></i>
                <input id="password" type="password" name="password"
                       class="@error('password') is-invalid @enderror" required autocomplete="current-password" autofocus>
                <button type="button" class="auth-toggle" data-toggle-password="password" aria-label="{{ __('Show password') }}">
                    <i class="fas fa-eye" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <button type="submit" class="auth-btn">
            <i class="fas fa-check" aria-hidden="true"></i> {{ __('Confirm password') }}
        </button>

        @if (Route::has('password.request'))
            <div class="auth-links">
                <a href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a>
            </div>
        @endif
    </form>
@endsection
