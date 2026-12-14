@extends('layouts.guest')

@section('title', __('Choose a new password'))
@section('heading', __('Choose a new password'))
@section('subheading', __('Use at least 8 characters. You will be signed in once it is saved.'))

@section('content')
    <form method="POST" action="{{ route('password.update') }}" data-auth-form data-busy="{{ __('Saving...') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="auth-field">
            <label for="email">{{ __('Email address') }}</label>
            <div class="auth-input">
                <i class="fas fa-envelope lead-icon" aria-hidden="true"></i>
                <input id="email" type="email" name="email" value="{{ $email ?? old('email') }}"
                       class="@error('email') is-invalid @enderror" required autocomplete="email" autofocus>
            </div>
        </div>

        <div class="auth-field">
            <label for="password">{{ __('New password') }}</label>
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
            <label for="password-confirm">{{ __('Confirm new password') }}</label>
            <div class="auth-input">
                <i class="fas fa-lock lead-icon" aria-hidden="true"></i>
                <input id="password-confirm" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">
                <button type="button" class="auth-toggle" data-toggle-password="password-confirm" aria-label="{{ __('Show password') }}">
                    <i class="fas fa-eye" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <button type="submit" class="auth-btn">
            <i class="fas fa-check" aria-hidden="true"></i> {{ __('Save new password') }}
        </button>
    </form>
@endsection
