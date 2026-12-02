@extends('layouts.frontend')

@section('title', 'Create Account - ' . \App\Models\Setting::get('site_name', 'HolidayKart'))
@section('body_class', 'user-auth-page')

@section('content')
    <div class="breadcrumb-section four user-auth-banner">
        <div class="container">
            <div class="banner-content">
                <ul class="breadcrumb-list">
                    <li><a href="{{ route('home') }}">Home</a></li>
                    <li>Register</li>
                </ul>
                <h1>Create Account</h1>
                <p class="banner-subtitle">Register with the email you use when booking to track all your trips.</p>
            </div>
        </div>
    </div>

    <div class="user-auth-section mb-100 mt-60">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-7 col-md-9">
                    <div class="user-auth-card p-4 p-md-5 border rounded shadow-sm">
                        <h2 class="mb-2">Register</h2>
                        <p class="text-muted mb-4">Use the same email you used when booking to see your past bookings.</p>

                        @if($errors->any())
                            <div class="alert alert-danger py-2 small border-0 mb-3">
                                @foreach($errors->all() as $error)
                                    <div>{{ $error }}</div>
                                @endforeach
                            </div>
                        @endif

                        <form action="{{ route('user.register.submit') }}" method="POST">
                            @csrf
                            @if(!empty($redirect))
                                <input type="hidden" name="redirect" value="{{ $redirect }}">
                            @endif
                            <div class="mb-3">
                                <label for="name" class="form-label small fw-semibold">Full Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="name" name="name" value="{{ old('name') }}" required>
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label small fw-semibold">Email Address <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" id="email" name="email" value="{{ old('email') }}" required>
                            </div>
                            <div class="mb-3">
                                <label for="phone" class="form-label small fw-semibold">Phone <span class="text-danger">*</span></label>
                                <input type="tel" class="form-control" id="phone" name="phone" value="{{ old('phone') }}" placeholder="+91 ..." required>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label small fw-semibold">Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="password" name="password" required>
                                    <button class="btn btn-outline-secondary js-toggle-password" type="button" data-target="password" aria-label="Show password">
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="mb-4">
                                <label for="password_confirmation" class="form-label small fw-semibold">Confirm Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required>
                                    <button class="btn btn-outline-secondary js-toggle-password" type="button" data-target="password_confirmation" aria-label="Show password">
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>

                            <button type="submit" class="primary-btn1 black-bg w-100 justify-content-center">
                                <span>Create Account</span>
                                <span>Create Account</span>
                            </button>
                        </form>

                        <p class="text-center text-muted small mt-4 mb-0">
                            Already have an account?
                            <a href="{{ route('user.login', request()->only('redirect')) }}" class="fw-semibold">Sign in</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.js-toggle-password').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.getAttribute('data-target'));
            var icon = btn.querySelector('i');
            if (!input || !icon) return;

            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            icon.classList.toggle('bi-eye', !show);
            icon.classList.toggle('bi-eye-slash', show);
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
    });
});
</script>
@endpush
