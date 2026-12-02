@extends('layouts.frontend')

@section('title', 'Contact Us - ' . \App\Models\Setting::get('site_name', 'HolidayKart'))
@section('meta_description', 'Get in touch with HolidayKart for travel inquiries, custom itineraries, and booking assistance.')

@section('content')

    {{-- Page Banner --}}
    <div class="inner-banner-section">
        <div class="container">
            <div class="inner-banner-content">
                <h1>Contact Us</h1>
                <ul class="bread-crumb">
                    <li><a href="{{ route('home') }}">Home</a></li>
                    <li>Contact</li>
                </ul>
            </div>
        </div>
    </div>

    {{-- Contact Section --}}
    <div class="contact-section mb-100 mt-60">
        <div class="container">

            {{-- Contact Info Cards --}}
            <div class="row gy-4 mb-60">
                <div class="col-lg-4 col-md-6">
                    <div class="contact-info-card text-center p-4 border rounded h-100">
                        <div class="icon mb-3">
                            <i class="bi bi-geo-alt-fill fs-2 text-primary"></i>
                        </div>
                        <h5>Our Address</h5>
                        <p class="text-muted mb-0">{{ $contactAddress }}</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="contact-info-card text-center p-4 border rounded h-100">
                        <div class="icon mb-3">
                            <i class="bi bi-telephone-fill fs-2 text-primary"></i>
                        </div>
                        <h5>Phone / WhatsApp</h5>
                        <a href="tel:{{ $contactPhone }}" class="text-decoration-none d-block">{{ $contactPhone }}</a>
                        <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $contactPhone) }}" target="_blank" class="text-success small mt-1 d-block">
                            <i class="bi bi-whatsapp me-1"></i> Chat on WhatsApp
                        </a>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="contact-info-card text-center p-4 border rounded h-100">
                        <div class="icon mb-3">
                            <i class="bi bi-envelope-fill fs-2 text-primary"></i>
                        </div>
                        <h5>Email Us</h5>
                        <a href="mailto:{{ $contactEmail }}" class="text-decoration-none">{{ $contactEmail }}</a>
                        <p class="text-muted small mt-1 mb-0">We respond within 24 hours</p>
                    </div>
                </div>
            </div>

            {{-- Contact Form & Map --}}
            <div class="row gy-4">
                <div class="col-lg-7">
                    <div class="contact-form-wrap p-4 border rounded">
                        <h3 class="mb-4">Send Us a Message</h3>

                        @if(session('success'))
                        <div class="alert alert-success alert-dismissible">
                            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        @endif

                        @if($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                        @endif

                        <form action="{{ route('contact.submit') }}" method="POST">
                            @csrf
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Full Name <span class="text-danger">*</span></label>
                                    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" required placeholder="John Doe" value="{{ old('name') }}">
                                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email Address <span class="text-danger">*</span></label>
                                    <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" required placeholder="john@example.com" value="{{ old('email') }}">
                                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Phone Number</label>
                                    <input type="tel" name="phone" class="form-control @error('phone') is-invalid @enderror" placeholder="+91 99999 99999" value="{{ old('phone') }}">
                                    @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Subject</label>
                                    <input type="text" name="subject" class="form-control @error('subject') is-invalid @enderror" placeholder="e.g. Thailand Tour Inquiry" value="{{ old('subject') }}">
                                    @error('subject')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Your Message <span class="text-danger">*</span></label>
                                    <textarea name="message" class="form-control @error('message') is-invalid @enderror" rows="5" required placeholder="Tell us about your travel requirements, preferred destinations, dates, group size...">{{ old('message') }}</textarea>
                                    @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="primary-btn1">
                                        <span>Send Message <i class="bi bi-send ms-2"></i></span>
                                        <span>Send Message <i class="bi bi-send ms-2"></i></span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="contact-info-extra p-4 border rounded h-100">
                        <h4 class="mb-4">Why Choose Us?</h4>
                        <ul class="list-unstyled">
                            <li class="mb-3 d-flex gap-3">
                                <i class="bi bi-shield-check fs-5 text-primary flex-shrink-0 mt-1"></i>
                                <div>
                                    <strong>Trusted & Verified</strong>
                                    <p class="text-muted small mb-0">All our packages are verified by experienced travel experts.</p>
                                </div>
                            </li>
                            <li class="mb-3 d-flex gap-3">
                                <i class="bi bi-headset fs-5 text-primary flex-shrink-0 mt-1"></i>
                                <div>
                                    <strong>24/7 Support</strong>
                                    <p class="text-muted small mb-0">Our team is available round the clock for assistance.</p>
                                </div>
                            </li>
                            <li class="mb-3 d-flex gap-3">
                                <i class="bi bi-currency-rupee fs-5 text-primary flex-shrink-0 mt-1"></i>
                                <div>
                                    <strong>Best Price Guarantee</strong>
                                    <p class="text-muted small mb-0">We offer the best prices with no hidden charges.</p>
                                </div>
                            </li>
                            <li class="mb-3 d-flex gap-3">
                                <i class="bi bi-person-hearts fs-5 text-primary flex-shrink-0 mt-1"></i>
                                <div>
                                    <strong>Personalized Itineraries</strong>
                                    <p class="text-muted small mb-0">Custom travel plans tailored to your preferences and budget.</p>
                                </div>
                            </li>
                        </ul>

                        <hr class="my-4">

                        <div class="social-links">
                            <h5 class="mb-3">Follow Us</h5>
                            <div class="d-flex gap-2">
                                @if(\App\Models\Setting::get('social_facebook'))
                                <a href="{{ \App\Models\Setting::get('social_facebook') }}" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-facebook"></i></a>
                                @endif
                                @if(\App\Models\Setting::get('social_instagram'))
                                <a href="{{ \App\Models\Setting::get('social_instagram') }}" target="_blank" class="btn btn-sm btn-outline-danger"><i class="bi bi-instagram"></i></a>
                                @endif
                                @if(\App\Models\Setting::get('social_twitter'))
                                <a href="{{ \App\Models\Setting::get('social_twitter') }}" target="_blank" class="btn btn-sm btn-outline-info"><i class="bi bi-twitter"></i></a>
                                @endif
                                @if(\App\Models\Setting::get('social_youtube'))
                                <a href="{{ \App\Models\Setting::get('social_youtube') }}" target="_blank" class="btn btn-sm btn-outline-danger"><i class="bi bi-youtube"></i></a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

@endsection
