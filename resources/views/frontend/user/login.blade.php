@extends('layouts.frontend')

@section('title', 'User Login - ' . \App\Models\Setting::get('site_name', 'HolidayKart'))
@section('body_class', 'user-auth-page')

@section('content')
    <div class="breadcrumb-section four user-auth-banner">
        <div class="container">
            <div class="banner-content">
                <ul class="breadcrumb-list">
                    <li><a href="{{ route('home') }}">Home</a></li>
                    <li>Login</li>
                </ul>
                <h1>User Login</h1>
                <p class="banner-subtitle">Sign in to view your tour and transfer bookings in one place.</p>
            </div>
        </div>
    </div>

    <div class="user-auth-section mb-100 mt-60">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-5 col-md-7">
                    <div class="user-auth-card p-4 p-md-5 border rounded shadow-sm">
                        <h2 class="mb-2">Sign in</h2>
                        <p class="text-muted mb-4">View your tour and transfer bookings in one place.</p>

                        @if($errors->any())
                            <div class="alert alert-danger py-2 small border-0 mb-3">
                                @foreach($errors->all() as $error)
                                    <div>{{ $error }}</div>
                                @endforeach
                            </div>
                        @endif

                        @if(session('success'))
                            <div class="alert alert-success py-2 small border-0 mb-3">{{ session('success') }}</div>
                        @endif

                        <form action="{{ route('user.login.submit') }}" method="POST">
                            @csrf
                            @if(!empty($redirect))
                                <input type="hidden" name="redirect" value="{{ $redirect }}">
                            @endif
                            <div class="mb-3">
                                <label for="email" class="form-label small fw-semibold">Email Address</label>
                                <input type="email" class="form-control" id="email" name="email" value="{{ old('email') }}" required autofocus>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label small fw-semibold">Password</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            <div class="mb-4 form-check">
                                <input type="checkbox" class="form-check-input" id="remember" name="remember">
                                <label class="form-check-label small" for="remember">Remember me</label>
                            </div>
                            <button type="submit" class="primary-btn1 black-bg w-100 justify-content-center">
                                <span>Sign In</span>
                                <span>Sign In</span>
                            </button>
                        </form>

                        <p class="text-center text-muted small mt-4 mb-0">
                            Don't have an account?
                            <a href="{{ route('user.register', request()->only('redirect')) }}" class="fw-semibold">Create one</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
