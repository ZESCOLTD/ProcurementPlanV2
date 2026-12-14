@extends('layouts.guest')

@section('title', __('Verify email'))
@section('heading', __('Verify your email address'))
@section('subheading', __('Before continuing, please check your email for a verification link.'))

@section('content')
    <form method="POST" action="{{ route('verification.resend') }}" data-auth-form data-busy="{{ __('Sending...') }}">
        @csrf

        <p class="mb-3" style="color: var(--muted); font-size: .95rem;">
            {{ __('If you did not receive the email, we can send you another.') }}
        </p>

        <button type="submit" class="auth-btn">
            <i class="fas fa-paper-plane" aria-hidden="true"></i> {{ __('Send another link') }}
        </button>
    </form>
@endsection
