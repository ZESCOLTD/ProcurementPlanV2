@extends('layouts.guest')

@section('title', __('Register'))
@section('heading', __('Create an account'))
@section('subheading', __('Fill in your details to get started.'))

@section('content')
    <form method="POST" action="{{ route('register') }}" data-auth-form data-busy="{{ __('Creating account...') }}" novalidate>
        @csrf

        <div class="auth-field">
            <label for="name">{{ __('Name') }}</label>
            <div class="auth-input">
                <i class="fas fa-user lead-icon" aria-hidden="true"></i>
                <input id="name" type="text" name="name" value="{{ old('name') }}"
                       class="@error('name') is-invalid @enderror" required autocomplete="name" autofocus>
            </div>
        </div>

        <div class="auth-field">
            <label for="email">{{ __('Email address') }}</label>
            <div class="auth-input">
                <i class="fas fa-envelope lead-icon" aria-hidden="true"></i>
                <input id="email" type="email" name="email" value="{{ old('email') }}"
                       class="@error('email') is-invalid @enderror" required autocomplete="email">
            </div>
        </div>

        <div class="auth-field">
            <label for="password">{{ __('Password') }}</label>
            <div class="auth-input">
                <i class="fas fa-lock lead-icon" aria-hidden="true"></i>
                <input id="password" type="password" name="password"
                       class="@error('password') is-invalid @enderror" required minlength="8" autocomplete="new-password">
                <button type="button" class="auth-toggle" data-toggle-password="password" aria-label="{{ __('Show password') }}">
                    <i class="fas fa-eye" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <div class="auth-field">
            <label for="password-confirm">{{ __('Confirm password') }}</label>
            <div class="auth-input">
                <i class="fas fa-lock lead-icon" aria-hidden="true"></i>
                <input id="password-confirm" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">
                <button type="button" class="auth-toggle" data-toggle-password="password-confirm" aria-label="{{ __('Show password') }}">
                    <i class="fas fa-eye" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <button type="submit" class="auth-btn">
            <i class="fas fa-user-plus" aria-hidden="true"></i> {{ __('Register') }}
        </button>

        <div class="auth-links">
            <a href="{{ route('login') }}">{{ __('Already have an account? Sign in') }}</a>
        </div>
    </form>
@endsection
