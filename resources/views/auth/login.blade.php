@extends('layouts.guest')

@section('title', __('Sign in'))
@section('heading', __('Welcome back'))
@section('subheading', __('Sign in with your computer credentials to continue.'))

@section('content')
    <form method="POST" action="{{ route('login') }}" data-auth-form data-busy="{{ __('Signing you in...') }}" novalidate>
        @csrf

        <div class="auth-field">
            <label for="username">{{ __('Username') }}</label>
            <div class="auth-input">
                <i class="fas fa-user lead-icon" aria-hidden="true"></i>
                <input id="username" type="text" name="username" value="{{ old('username') }}"
                       class="@error('username') is-invalid @enderror"
                       placeholder="{{ __('e.g. jsmith') }}"
                       required autocomplete="username" autocapitalize="none" spellcheck="false" autofocus
                       @error('username') aria-invalid="true" @enderror>
            </div>
        </div>

        <div class="auth-field">
            <label for="password">{{ __('Password') }}</label>
            <div class="auth-input">
                <i class="fas fa-lock lead-icon" aria-hidden="true"></i>
                <input id="password" type="password" name="password"
                       class="@error('password') is-invalid @enderror"
                       placeholder="{{ __('Your computer password') }}"
                       required autocomplete="current-password"
                       @error('password') aria-invalid="true" @enderror>
                <button type="button" class="auth-toggle" data-toggle-password="password" aria-label="{{ __('Show password') }}">
                    <i class="fas fa-eye" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <label class="auth-check" for="remember">
            <input type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
            {{ __('Keep me signed in on this computer') }}
        </label>

        <button type="submit" class="auth-btn">
            <i class="fas fa-sign-in-alt" aria-hidden="true"></i> {{ __('Sign in') }}
        </button>

        @if (Route::has('password.request'))
            <div class="auth-links">
                <a href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a>
            </div>
        @endif
    </form>

    <p class="auth-note">
        <i class="fas fa-info-circle" aria-hidden="true"></i>
        {{ __('Your password is your ZESCO network password. If you have forgotten it, reset it the way you normally do for your computer.') }}
    </p>
@endsection
