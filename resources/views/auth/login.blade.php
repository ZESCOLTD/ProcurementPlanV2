@extends('layouts.app')

@section('content')
    <div class="container h-100">
        <div class="d-flex align-items-center justify-content-center vh-80 mt-5">

            <div class="col-md-4">
                <div class="card card-outline card-success">
                    <div class="card-header text-center">
                        <h3>{{ __('Login') }}</h3>
                    </div>

                    <div class="card-body p-5">
                        <div>
                            <div class="d-flex align-items-center justify-content-center mb-2">
                                <img src="{{asset('assets-dashboard/dist/img/logo/zesco-logo.jpg')}}" alt="Logo"
                                     style="height: 100px;">
                            </div>
                            <div class="d-flex align-items-center justify-content-center mb-4">
                                <label class="text-uppercase text-bold">Use your computer credentials</label>
                            </div>
                        </div>

                        @if (session('message'))
                            <div class="alert alert-danger">{{ session('message') }}</div>
                        @endif

                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <strong>Whoops!</strong> There were some problems.<br><br>
                                <ul>
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('login') }}">
                            @csrf

                            <div class="form-group">
                                <div class="col-md-12 ">
                                    <label for="username">{{ __('Username') }}</label>
                                    <input id="username" type="text"
                                           class="form-control @error('username') is-invalid @enderror" name="username"
                                           value="{{ old('username') }}" required autocomplete="username" autofocus>

                                    @error('username')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                    @enderror
                                </div>
                            </div>

                            <br/>
                            <div class="form-group">
                                <div class="col-md-12">
                                    <label for="password">{{ __('Password') }}</label>
                                    <input id="password" type="password"
                                           class="form-control @error('password') is-invalid @enderror" name="password"
                                           required autocomplete="current-password">

                                    @error('password')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                    @enderror
                                </div>
                            </div>
                            <br/>

                            <div class="form-group">
                                <div class="col-md-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="remember"
                                               id="remember" {{ old('remember') ? 'checked' : '' }}>

                                        <label class="form-check-label" for="remember">
                                            {{ __('Remember Me') }}
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <br/>
                            <div class="form-group mb-0">
                                <p id="message" style="display: none">Just moment, attempting to log you in...</p>

                                <div class="row mb-4">
                                    <div class="col-md-12 text-center">
                                        <button type="submit" class="btn btn-success">
                                            {{ __('Login') }}
                                        </button>

                                        @if (Route::has('password.request'))
                                            <a class="btn btn-outline-secondary" href="{{ route('password.request') }}">
                                                {{ __('Forgot Your Password?') }}
                                            </a>
                                        @endif
                                    </div>
                                </div>


                            </div>
                        </form>
                    </div>
                </div>
            </div>

        </div>
    </div>
@endsection

@push('custom-scripts')
    <script type="text/javascript">
        var CSRF_TOKEN = $('meta[name="csrf-token"]').attr('content');
        $(document).ready(function () {

            $('form').submit(function (event) {

                if ($("#file")[0].files.length !== 0) {

                    if ($(this).hasClass('submitted')) {
                        event.preventDefault();
                    } else {
                        $(this).find(':submit').html('<i class="fa fa-spinner fa-spin"></i>');
                        $(this).addClass('submitted');

                        $('#message').show();
                    }
                }

            });


        });

    </script>
@endpush
