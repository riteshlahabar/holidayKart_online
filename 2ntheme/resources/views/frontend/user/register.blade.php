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

                        <form action="{{ route('user.register.submit') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="mb-3">
                                <label for="name" class="form-label small fw-semibold">Full Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="name" name="name" value="{{ old('name') }}" required>
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label small fw-semibold">Email Address <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" id="email" name="email" value="{{ old('email') }}" required>
                            </div>
                            <div class="mb-3">
                                <label for="phone" class="form-label small fw-semibold">Phone (optional)</label>
                                <input type="text" class="form-control" id="phone" name="phone" value="{{ old('phone') }}" placeholder="+91 ...">
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label small fw-semibold">Password <span class="text-danger">*</span></label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            <div class="mb-3">
                                <label for="password_confirmation" class="form-label small fw-semibold">Confirm Password <span class="text-danger">*</span></label>
                                <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required>
                            </div>

                            <div class="border-top pt-4 mt-2 mb-4">
                                <h6 class="fw-semibold mb-1">Identity Documents</h6>
                                <p class="text-muted small mb-3">Upload your documents once — they will be saved to your account and used for transfer bookings.</p>
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label for="passport_front" class="form-label small fw-semibold">Passport Front <span class="text-danger">*</span></label>
                                        <input type="file"
                                            class="form-control form-control-sm @error('passport_front') is-invalid @enderror"
                                            id="passport_front"
                                            name="passport_front"
                                            accept=".pdf,.jpg,.jpeg,.png"
                                            required>
                                        @error('passport_front')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-4">
                                        <label for="passport_back" class="form-label small fw-semibold">Passport Back <span class="text-danger">*</span></label>
                                        <input type="file"
                                            class="form-control form-control-sm @error('passport_back') is-invalid @enderror"
                                            id="passport_back"
                                            name="passport_back"
                                            accept=".pdf,.jpg,.jpeg,.png"
                                            required>
                                        @error('passport_back')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-4">
                                        <label for="pan_card_registration" class="form-label small fw-semibold">PAN Card Registration <span class="text-danger">*</span></label>
                                        <input type="file"
                                            class="form-control form-control-sm @error('pan_card_registration') is-invalid @enderror"
                                            id="pan_card_registration"
                                            name="pan_card_registration"
                                            accept=".pdf,.jpg,.jpeg,.png"
                                            required>
                                        @error('pan_card_registration')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <button type="submit" class="primary-btn1 black-bg w-100 justify-content-center">
                                <span>Create Account</span>
                                <span>Create Account</span>
                            </button>
                        </form>

                        <p class="text-center text-muted small mt-4 mb-0">
                            Already have an account?
                            <a href="{{ route('user.login') }}" class="fw-semibold">Sign in</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
