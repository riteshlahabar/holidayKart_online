<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    <title>@yield('title', App\Models\Setting::get('seo_title', 'HolidayKart'))</title>
    <meta name="description" content="@yield('meta_description', App\Models\Setting::get('seo_description', 'Curated Trips, Local Experts'))">
    <meta name="keywords" content="@yield('meta_keywords', App\Models\Setting::get('seo_keywords', 'travel, agency, tour, packages'))">

    <!-- Bootstrap CSS -->
    <link href="{{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/jquery-ui.css') }}" rel="stylesheet">
    <!-- Bootstrap Icon CSS -->
    <link href="{{ asset('assets/css/bootstrap-icons.css') }}" rel="stylesheet">
    <!-- CSS -->
    <link href="{{ asset('assets/css/animate.min.css') }}" rel="stylesheet">
    <!-- FancyBox CSS -->
    <link href="{{ asset('assets/css/jquery.fancybox.min.css') }}" rel="stylesheet">
    <!-- Nice Select CSS -->
    <link href="{{ asset('assets/css/nice-select.css') }}" rel="stylesheet">
    <!-- Swiper slider CSS -->
    <link rel="stylesheet" href="{{ asset('assets/css/swiper-bundle.min.css') }}">
    <!-- Slick slider CSS -->
    <link rel="stylesheet" href="{{ asset('assets/css/slick.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/slick-theme.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/daterangepicker.css') }}">
    <!-- BoxIcon CSS -->
    <link href="{{ asset('assets/css/boxicons.min.css') }}" rel="stylesheet">
    <!-- Style CSS -->
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/holidaykart-custom.css') }}?v=21">
    <link rel="stylesheet" href="{{ asset('assets/css/hk-page-loader.css') }}?v=1">
    <style id="hk-loader-critical">body.hk-is-loading{overflow:hidden}</style>
    
    <!-- Favicon -->
    @if(App\Models\Setting::get('site_favicon'))
        <link rel="icon" href="{{ asset(App\Models\Setting::get('site_favicon')) }}" type="image/png">
    @else
        <link rel="icon" href="{{ asset('assets/img/HolidayKart-favicon.png') }}" type="image/gif" sizes="20x20">
    @endif
    
    @yield('styles')
</head>
<body class="hk-is-loading @yield('body_class')">
@include('partials.hk-page-loader')
<script src="{{ asset('assets/js/hk-page-loader.js') }}?v=1"></script>
@php
    $siteName = App\Models\Setting::get('site_name', 'HolidayKart');
    $contactPhone = App\Models\Setting::get('contact_phone', '+916289684135');
    $contactEmail = App\Models\Setting::get('contact_email', 'info@holidaykart.in');
    $contactAddress = App\Models\Setting::get('contact_address', 'Jaipur, Rajasthan, India');
    $whatsappLink = 'https://wa.me/' . preg_replace('/[^0-9]/', '', $contactPhone);
    $headerLogo = App\Models\Setting::get('site_logo') ? asset(App\Models\Setting::get('site_logo')) : asset('assets/img/HolidayKart.png');
    $facebookUrl = App\Models\Setting::get('social_facebook') ?: App\Models\Setting::get('facebook_url');
    $instagramUrl = App\Models\Setting::get('social_instagram') ?: App\Models\Setting::get('instagram_url');
    $twitterUrl = App\Models\Setting::get('social_twitter') ?: App\Models\Setting::get('twitter_url');
    $youtubeUrl = App\Models\Setting::get('social_youtube') ?: App\Models\Setting::get('youtube_url');
@endphp

    <div id="magic-cursor">
        <div id="ball"></div>
    </div>

    <!-- Back To Top -->
    <div class="progress-wrap">
        <svg class="progress-circle svg-content" width="100%" height="100%" viewBox="-1 -1 102 102">
            <path d="M50,1 a49,49 0 0,1 0,98 a49,49 0 0,1 0,-98" />
        </svg>
        <svg class="arrow" width="22" height="25" viewBox="0 0 24 23" xmlns="http://www.w3.org/2000/svg">
            <path d="M0.556131 11.4439L11.8139 0.186067L13.9214 2.29352L13.9422 20.6852L9.70638 20.7061L9.76793 8.22168L3.6064 14.4941L0.556131 11.4439Z" />
            <path d="M23.1276 11.4999L16.0288 4.40105L15.9991 10.4203L20.1031 14.5243L23.1276 11.4999Z" />
        </svg>
    </div>

    <!-- Header Start -->
    <div class="header-topbar-wrap" id="site-header">
    <div class="topbar-area d-lg-block d-none">
        <div class="container">
            <div class="topbar-wrap topbar-wrap--dashboard">
                <div class="topbar-col topbar-col--logo">
                    <a href="{{ route('home') }}" class="header-logo header-logo--large">
                        <img src="{{ $headerLogo }}" alt="{{ $siteName }}">
                    </a>
                </div>
                <div class="topbar-col topbar-col--search">
                    <form class="search-area search-area--center search-area--no-icon" action="{{ route('packages') }}" method="GET">
                        <div class="form-inner">
                            <input type="text" name="keyword" placeholder="Find Your Perfect Tour Package" aria-label="Search packages">
                        </div>
                    </form>
                </div>
                <div class="topbar-col topbar-col--actions topbar-right">
                    <div class="support-and-language-area">
                        @auth('customer')
                            @if(App\Models\Setting::get('points_enabled', true))
                                <span class="me-3 text-success fw-semibold" style="font-size: 0.9rem;"><i class="bi bi-coin text-warning me-1"></i> Points: {{ Auth::guard('customer')->user()->points }}</span>
                            @endif
                        @else
                            @if(App\Models\Setting::get('points_enabled', true))
                                <a href="{{ route('user.register') }}" class="topbar-need-help text-danger fw-semibold me-3" style="text-decoration: none;">
                                    <i class="bi bi-gift-fill me-1"></i> Signup & get special discount!
                                </a>
                            @endif
                        @endauth
                        <div class="language-area">
                            <div class="language-btn">
                                <svg width="14" height="14" viewBox="0 0 14 14" xmlns="http://www.w3.org/2000/svg">
                                    <g>
                                        <path d="M7 14C5.13023 14 3.37239 13.2719 2.05023 11.9498C0.728137 10.6276 0 8.86977 0 7C0 5.13023 0.728137 3.37239 2.05023 2.05023C3.37239 0.728137 5.13023 0 7 0C8.86977 0 10.6276 0.728137 11.9498 2.05023C13.2719 3.37239 14 5.13023 14 7C14 8.86977 13.2719 10.6276 11.9498 11.9498C10.6276 13.2719 8.86977 14 7 14ZM7 0.583324C3.46183 0.583324 0.583324 3.46183 0.583324 7C0.583324 10.5382 3.46183 13.4166 7 13.4166C10.5382 13.4166 13.4166 10.5382 13.4166 7C13.4166 3.46183 10.5382 0.583324 7 0.583324Z" />
                                        <path d="M7 14C5.90297 14 4.8854 13.2486 4.13468 11.8841C3.41431 10.5747 3.01758 8.84018 3.01758 7C3.01758 5.15982 3.41431 3.42527 4.13468 2.11589C4.8854 0.751433 5.90297 0 7 0C8.09704 0 9.11461 0.751433 9.8653 2.11589C10.5857 3.42527 10.9824 5.15982 10.9824 7C10.9824 8.84018 10.5857 10.5747 9.8653 11.8841C9.11461 13.2486 8.09704 14 7 14ZM7 0.583324C6.12536 0.583324 5.2893 1.22746 4.64579 2.39709C3.97198 3.62179 3.6009 5.25645 3.6009 7C3.6009 8.74355 3.97198 10.3782 4.64576 11.6029C5.28927 12.7725 6.12533 13.4166 6.99998 13.4166C7.87462 13.4166 8.71068 12.7725 9.35419 11.6029C10.028 10.3782 10.3991 8.74355 10.3991 7C10.3991 5.25645 10.028 3.62179 9.35419 2.39709C8.71071 1.22746 7.87462 0.583324 7 0.583324Z" />
                                        <path d="M6.99968 13.9573C6.8386 13.9573 6.70801 13.8267 6.70801 13.6657V0.334156C6.70801 0.173074 6.83857 0.0424805 6.99968 0.0424805C7.16077 0.0424805 7.29136 0.173074 7.29136 0.334156V13.6657C7.29136 13.8267 7.16077 13.9573 6.99968 13.9573Z" />
                                        <path d="M13.6661 7.29147H0.334644C0.173562 7.29147 0.0429688 7.16088 0.0429688 6.99979C0.0429688 6.83871 0.173562 6.70812 0.334644 6.70812H13.6661C13.8272 6.70812 13.9578 6.83868 13.9578 6.99979C13.9578 7.16088 13.8272 7.29147 13.6661 7.29147ZM12.7022 3.81187H1.29862C1.13754 3.81187 1.00695 3.6813 1.00695 3.52019C1.00695 3.35908 1.13751 3.22852 1.29862 3.22852H12.7022C12.8633 3.22852 12.9939 3.35908 12.9939 3.52019C12.9939 3.6813 12.8632 3.81187 12.7022 3.81187ZM12.7022 10.771H1.29862C1.13754 10.771 1.00695 10.6404 1.00695 10.4794C1.00695 10.3183 1.13751 10.1877 1.29862 10.1877H12.7022C12.8633 10.1877 12.9939 10.3183 12.9939 10.4794C12.9939 10.6404 12.8632 10.771 12.7022 10.771Z" />
                                    </g>
                                </svg>
                                <span>EN</span>
                                <i class="bi bi-caret-down-fill"></i>
                            </div>
                            <ul class="language-list">
                                <li><a href="#"><img src="{{ asset('assets/img/home1/england-flag.png') }}" alt="">English</a></li>
                            </ul>
                        </div>
                        <div class="hk-currency-area" id="hk-currency-dropdown">
                            <div class="hk-currency-btn" id="hk-currency-btn">
                                <i class="bi bi-currency-exchange"></i>
                                <span id="hk-currency-active-label">INR</span>
                                <i class="bi bi-caret-down-fill"></i>
                            </div>
                            <ul class="hk-currency-menu">
                                <li><a href="#" class="hk-currency-option active" data-currency="INR"><span class="hk-cur-symbol">₹</span> INR — Indian Rupee</a></li>
                                <li><a href="#" class="hk-currency-option" data-currency="ORIGINAL">Original Currency</a></li>
                                <li><a href="#" class="hk-currency-option" data-currency="THB"><span class="hk-cur-symbol">฿</span> THB — Thai Baht</a></li>
                                <li><a href="#" class="hk-currency-option" data-currency="USD"><span class="hk-cur-symbol">$</span> USD — US Dollar</a></li>
                                <li><a href="#" class="hk-currency-option" data-currency="EUR"><span class="hk-cur-symbol">€</span> EUR — Euro</a></li>
                                <li><a href="#" class="hk-currency-option" data-currency="GBP"><span class="hk-cur-symbol">£</span> GBP — British Pound</a></li>
                                <li><a href="#" class="hk-currency-option" data-currency="AUD"><span class="hk-cur-symbol">A$</span> AUD — Australian Dollar</a></li>
                                <li><a href="#" class="hk-currency-option" data-currency="SGD"><span class="hk-cur-symbol">S$</span> SGD — Singapore Dollar</a></li>
                                <li><a href="#" class="hk-currency-option" data-currency="JPY"><span class="hk-cur-symbol">¥</span> JPY — Japanese Yen</a></li>
                                <li><a href="#" class="hk-currency-option" data-currency="CNY"><span class="hk-cur-symbol">¥</span> CNY — Chinese Yuan</a></li>
                                <li><a href="#" class="hk-currency-option" data-currency="MYR"><span class="hk-cur-symbol">RM</span> MYR — Malaysian Ringgit</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="topbar-auth-block d-flex align-items-center gap-3">
                        <a href="{{ route('cart') }}" class="position-relative text-dark me-2" style="font-size: 1.5rem;" title="View Cart">
                            <i class="bi bi-cart3 text-dark"></i>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger cart-count-badge {{ count(session('cart', [])) === 0 ? 'd-none' : '' }}" style="font-size: 0.65rem; padding: 0.25em 0.5em;">
                                {{ count(session('cart', [])) }}
                            </span>
                        </a>
                    @auth('customer')
                        <a href="{{ route('user.bookings') }}" class="primary-btn1 black-bg topbar-user-login">
                            <span>
                                <svg width="15" height="15" viewBox="0 0 15 15" xmlns="http://www.w3.org/2000/svg">
                                    <g>
                                        <path d="M7.50105 7.78913C9.64392 7.78913 11.3956 6.03744 11.3956 3.89456C11.3956 1.75169 9.64392 0 7.50105 0C5.35818 0 3.60652 1.75169 3.60652 3.89456C3.60652 6.03744 5.35821 7.78913 7.50105 7.78913ZM14.1847 10.9014C14.0827 10.6463 13.9467 10.4082 13.7936 10.1871C13.0113 9.0306 11.8038 8.2653 10.4433 8.07822C10.2732 8.06123 10.0861 8.09522 9.95007 8.19727C9.23578 8.72448 8.38546 8.99658 7.50108 8.99658C6.61671 8.99658 5.76638 8.72448 5.05209 8.19727C4.91603 8.09522 4.72895 8.04421 4.5589 8.07822C3.19835 8.2653 1.97387 9.0306 1.20857 10.1871C1.05551 10.4082 0.919443 10.6633 0.817424 10.9014C0.766415 11.0034 0.783407 11.1225 0.834416 11.2245C0.970484 11.4626 1.14054 11.7007 1.2936 11.9048C1.53168 12.2279 1.78679 12.517 2.07592 12.7891C2.31401 13.0272 2.58611 13.2483 2.85824 13.4694C4.20177 14.4728 5.81742 15 7.48409 15C9.15076 15 10.7664 14.4728 12.1099 13.4694C12.382 13.2653 12.6541 13.0272 12.8923 12.7891C13.1644 12.517 13.4365 12.2279 13.6746 11.9048C13.8446 11.6837 13.9977 11.4626 14.1338 11.2245C14.2188 11.1225 14.2358 11.0034 14.1847 10.9014Z" />
                                    </g>
                                </svg>
                                My Bookings
                            </span>
                            <span>
                                <svg width="15" height="15" viewBox="0 0 15 15" xmlns="http://www.w3.org/2000/svg">
                                    <g>
                                        <path d="M7.50105 7.78913C9.64392 7.78913 11.3956 6.03744 11.3956 3.89456C11.3956 1.75169 9.64392 0 7.50105 0C5.35818 0 3.60652 1.75169 3.60652 3.89456C3.60652 6.03744 5.35821 7.78913 7.50105 7.78913ZM14.1847 10.9014C14.0827 10.6463 13.9467 10.4082 13.7936 10.1871C13.0113 9.0306 11.8038 8.2653 10.4433 8.07822C10.2732 8.06123 10.0861 8.09522 9.95007 8.19727C9.23578 8.72448 8.38546 8.99658 7.50108 8.99658C6.61671 8.99658 5.76638 8.72448 5.05209 8.19727C4.91603 8.09522 4.72895 8.04421 4.5589 8.07822C3.19835 8.2653 1.97387 9.0306 1.20857 10.1871C1.05551 10.4082 0.919443 10.6633 0.817424 10.9014C0.766415 11.0034 0.783407 11.1225 0.834416 11.2245C0.970484 11.4626 1.14054 11.7007 1.2936 11.9048C1.53168 12.2279 1.78679 12.517 2.07592 12.7891C2.31401 13.0272 2.58611 13.2483 2.85824 13.4694C4.20177 14.4728 5.81742 15 7.48409 15C9.15076 15 10.7664 14.4728 12.1099 13.4694C12.382 13.2653 12.6541 13.0272 12.8923 12.7891C13.1644 12.517 13.4365 12.2279 13.6746 11.9048C13.8446 11.6837 13.9977 11.4626 14.1338 11.2245C14.2188 11.1225 14.2358 11.0034 14.1847 10.9014Z" />
                                    </g>
                                </svg>
                                My Bookings
                            </span>
                        </a>
                    @else
                        <a href="{{ route('user.login') }}" class="primary-btn1 black-bg topbar-user-login">
                            <span>Login</span>
                            <span>Login</span>
                        </a>
                    @endauth
                    </div>
                </div>
            </div>
        </div>
    </div>
    <header class="style-1">
        <div class="container d-flex flex-nowrap align-items-center justify-content-between">
            <a href="{{ route('home') }}" class="header-logo d-lg-none d-block">
                <img src="{{ $headerLogo }}" alt="{{ $siteName }}">
            </a>
            <div class="main-menu">
                <div class="mobile-logo-area d-lg-none d-flex align-items-center justify-content-between">
                    <a href="{{ route('home') }}" class="mobile-logo-wrap">
                        <img src="{{ $headerLogo }}" alt="{{ $siteName }}">
                    </a>
                    <div class="menu-close-btn">
                        <i class="bi bi-x"></i>
                    </div>
                </div>
                <ul class="menu-list">
                    <li><a href="{{ route('transfer') }}">Transfer</a></li>
                    <li><a href="{{ route('packages') }}?tab=activities">Activities</a></li>
                    <li><a href="{{ route('packages') }}">Packages</a></li>
                    <li><a href="{{ route('packages.custom.build') }}" class="text-primary fw-bold"><i class="bi bi-magic me-1"></i>Custom Builder</a></li>
                </ul>
                <div class="contact-area d-lg-none d-flex">
                    <div class="single-contact">
                        <div class="icon">
                            <img src="{{ asset('assets/img/home1/icon/whatsapp-icon.svg') }}" alt="">
                        </div>
                        <div class="content">
                            <span>WhatsApp</span>
                            <a href="{{ $whatsappLink }}">{{ $contactPhone }}</a>
                        </div>
                    </div>
                    <i class="bi bi-caret-down-fill contact-dropdown-btn"></i>
                    <ul class="contact-list">
                        <li class="single-contact">
                            <div class="icon">
                                <img src="{{ asset('assets/img/home1/icon/mail-icon.svg') }}" alt="">
                            </div>
                            <div class="content">
                                <span>Mail Support</span>
                                <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>
                            </div>
                        </li>
                        <li class="single-contact">
                            <div class="icon">
                                <img src="{{ asset('assets/img/home1/icon/live-chat.svg') }}" alt="">
                            </div>
                            <div class="content">
                                <span>More Inquiry</span>
                                <a href="{{ $whatsappLink }}">{{ $contactPhone }}</a>
                            </div>
                        </li>
                    </ul>
                </div>
                @auth('customer')
                    <a href="{{ route('user.bookings') }}" class="primary-btn1 black-bg d-lg-none d-flex">
                        <span><i class="bi bi-calendar-check"></i> My Bookings</span>
                        <span><i class="bi bi-calendar-check"></i> My Bookings</span>
                    </a>
                @else
                    <a href="{{ route('user.login') }}" class="primary-btn1 black-bg d-lg-none d-flex">
                        <span><i class="bi bi-person-fill"></i> Login</span>
                        <span><i class="bi bi-person-fill"></i> Login</span>
                    </a>
                @endauth
            </div>
            <div class="nav-right d-flex align-items-center gap-3">
                <a href="{{ route('cart') }}" class="position-relative d-lg-none hk-mobile-cart-btn" title="View Cart">
                    <i class="bi bi-cart3"></i>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger cart-count-badge {{ count(session('cart', [])) === 0 ? 'd-none' : '' }}" style="font-size: 0.65rem; padding: 0.25em 0.5em;">
                        {{ count(session('cart', [])) }}
                    </span>
                </a>
                <a href="{{ $whatsappLink }}?text={{ urlencode('Hi, I need help with my booking.') }}" class="header-whatsapp-contact header-whatsapp-contact--nav d-none d-lg-inline-flex" target="_blank" rel="noopener noreferrer" title="Lets Connect on WhatsApp">
                    <span class="header-whatsapp-contact__icon">
                        <img src="{{ asset('assets/img/home1/icon/whatsapp-icon.svg') }}" alt="">
                    </span>
                    <span class="header-whatsapp-contact__label">Lets Connect</span>
                </a>
                <div class="search-bar d-lg-none d-block">
                    <div class="search-btn">
                        <svg width="16" height="16" viewBox="0 0 16 16" xmlns="http://www.w3.org/2000/svg">
                            <g>
                                <path d="M15.7417 14.6098L13.486 12.3621C14.7088 10.8514 15.3054 8.9291 15.1526 6.99153C14.9998 5.05396 14.1093 3.24888 12.6648 1.94851C11.2203 0.648146 9.33193 -0.0483622 7.38901 0.00261294C5.44609 0.0535881 3.59681 0.84816 2.22248 2.22248C0.84816 3.59681 0.0535881 5.44609 0.00261294 7.38901C-0.0483622 9.33193 0.648146 11.2203 1.94851 12.6648C3.24888 14.1093 5.05396 14.9998 6.99153 15.1526C8.9291 15.3054 10.8514 14.7088 12.3621 13.486L14.6098 15.7417C14.6839 15.8164 14.7721 15.8757 14.8692 15.9161C14.9664 15.9566 15.0705 15.9774 15.1758 15.9774C15.281 15.9774 15.3852 15.9566 15.4823 15.9161C15.5794 15.8757 15.6676 15.8164 15.7417 15.7417C15.8164 15.6676 15.8757 15.5794 15.9161 15.4823C15.9566 15.3852 15.9774 15.281 15.9774 15.1758C15.9774 15.0705 15.9566 14.9664 15.9161 14.8692C15.8757 14.7721 15.8164 14.6839 15.7417 14.6098ZM1.62572 7.60368C1.62572 6.42135 1.97632 5.26557 2.63319 4.2825C3.29005 3.29943 4.22368 2.53322 5.31601 2.08076C6.40834 1.62831 7.61031 1.50992 8.76992 1.74058C9.92953 1.97124 10.9947 2.54059 11.8307 3.37662C12.6668 4.21266 13.2361 5.27783 13.4668 6.43744C13.6974 7.59705 13.579 8.79902 13.1266 9.89134C12.6741 10.9837 11.9079 11.9173 10.9249 12.5742C9.94178 13.231 8.78601 13.5816 7.60368 13.5816C6.01822 13.5816 4.49771 12.9518 3.37662 11.8307C2.25554 10.7096 1.62572 9.18913 1.62572 7.60368Z" />
                            </g>
                        </svg>
                    </div>
                    <div class="search-input">
                        <div class="search-close"></div>
                        <form action="{{ route('packages') }}" method="GET">
                            <div class="search-group">
                                <div class="form-inner2">
                                    <input type="text" name="keyword" placeholder="Find Your Perfect Tour Package">
                                    <button type="submit"><i class="bi bi-search"></i></button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="sidebar-button mobile-menu-btn">
                    <svg width="20" height="18" viewBox="0 0 20 18" xmlns="http://www.w3.org/2000/svg">
                        <path d="M1.29445 2.8421H10.5237C11.2389 2.8421 11.8182 2.2062 11.8182 1.42105C11.8182 0.635903 11.2389 0 10.5237 0H1.29445C0.579249 0 0 0.635903 0 1.42105C0 2.2062 0.579249 2.8421 1.29445 2.8421Z"></path>
                        <path d="M1.23002 10.421H18.77C19.4496 10.421 20 9.78506 20 8.99991C20 8.21476 19.4496 7.57886 18.77 7.57886H1.23002C0.550421 7.57886 0 8.21476 0 8.99991C0 9.78506 0.550421 10.421 1.23002 10.421Z"></path>
                        <path d="M18.8052 15.1579H10.2858C9.62563 15.1579 9.09094 15.7938 9.09094 16.5789C9.09094 17.3641 9.62563 18 10.2858 18H18.8052C19.4653 18 20 17.3641 20 16.5789C20 15.7938 19.4653 15.1579 18.8052 15.1579Z"></path>
                    </svg>
                </div>
            </div>
        </div>
    </header>
    </div>
    <!-- Header End -->

    <!-- Points Promo Banner -->
    @if(App\Models\Setting::get('points_enabled', true) && App\Models\Setting::get('points_display_offer', true))
        @php
            $pointsBg = App\Models\Setting::get('points_offer_bg', 'linear-gradient(135deg, #11cdef 0%, #1171ef 100%)');
            $pointsText = App\Models\Setting::get('points_offer_banner_text', '🎁 Special Promo: Sign up today and get 100 points (worth ₹100) instantly! Earn 5% back in points on every booking.');
        @endphp
        <div class="points-promo-banner text-white text-center py-2 px-3 position-relative d-flex align-items-center justify-content-center flex-wrap gap-2" style="background: {{ $pointsBg }}; font-size: 0.9rem; z-index: 100; box-shadow: 0 4px 15px rgba(17, 113, 239, 0.15); font-weight: 500;">
            <span class="d-inline-flex align-items-center">
                {!! $pointsText !!}
            </span>
            @guest('customer')
                <a href="{{ route('user.register') }}" class="btn btn-sm btn-light text-primary fw-bold ms-lg-3 px-3 py-1 rounded-pill" style="font-size: 0.75rem; letter-spacing: 0.5px; transition: transform 0.2s; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">SIGN UP NOW</a>
            @endguest
        </div>
    @endif

    <!-- Currency Conversion Disclaimer -->
    <div id="hk-currency-disclaimer" class="hk-currency-disclaimer" style="display:none;"></div>

    <!-- Dynamic Content -->
    @yield('content')

    <!-- Footer Start -->
    <footer class="footer-section">
        <div class="container">
            <div class="footer-contact-wrap">
                <div class="inquiry-area">
                    <svg width="36" height="36" viewBox="0 0 36 36" xmlns="http://www.w3.org/2000/svg">
                        <g>
                            <path d="M35.8703 28.2548L33.7795 22.1697C34.7873 20.1094 35.3199 17.8181 35.3235 15.5126C35.3297 11.5039 33.7788 7.71355 30.9563 4.83988C28.1332 1.96565 24.3714 0.347686 20.3636 0.284193C16.2077 0.218522 12.3015 1.79929 9.36472 4.73596C6.53295 7.56766 4.96231 11.3008 4.9126 15.29C2.12162 17.3914 0.474267 20.6676 0.479681 24.167C0.482282 25.8045 0.850861 27.4323 1.54927 28.9043L0.109064 33.0955C-0.138507 33.816 0.0423371 34.5983 0.581071 35.1371C0.960196 35.5162 1.46005 35.7181 1.9741 35.7181C2.19038 35.7181 2.4092 35.6824 2.62259 35.6091L6.81385 34.1688C8.28584 34.8673 9.91365 35.2358 11.5512 35.2384H11.5687C15.1201 35.2383 18.4213 33.5485 20.515 30.6891C22.6938 30.6317 24.8495 30.1043 26.7983 29.1509L32.8835 31.2419C33.1314 31.3274 33.3918 31.3712 33.654 31.3715C34.2649 31.3715 34.8589 31.1316 35.3095 30.6809C35.9497 30.0407 36.1645 29.1111 35.8703 28.2548ZM11.5685 33.0956H11.5545C10.1051 33.0934 8.66574 32.7361 7.39231 32.0624C7.2628 31.9939 7.12062 31.9526 6.97456 31.9412C6.82849 31.9299 6.68164 31.9485 6.54308 31.9961L2.24537 33.4729L3.72214 29.1753C3.76974 29.0367 3.78843 28.8898 3.77703 28.7438C3.76564 28.5977 3.72442 28.4555 3.65591 28.326C2.98217 27.0525 2.62484 25.6132 2.62259 24.1637C2.61901 21.8322 3.52597 19.6224 5.11201 17.9676C5.63007 21.1258 7.13525 24.036 9.46836 26.3277C11.7842 28.6023 14.6953 30.0506 17.8363 30.5241C16.1778 32.1588 13.9421 33.0956 11.5685 33.0956ZM33.7942 29.1656C33.7332 29.2266 33.6609 29.2432 33.5796 29.2152L27.0653 26.9767C26.9268 26.9291 26.7799 26.9104 26.6339 26.9218C26.4878 26.9332 26.3456 26.9744 26.2162 27.043C24.3562 28.0269 22.2544 28.5488 20.1379 28.552H20.1176C13.0257 28.552 7.16774 22.791 7.05538 15.7008C6.99877 12.13 8.35707 8.77401 10.88 6.25112C13.4028 3.72824 16.7593 2.37044 20.3297 2.42669C27.4267 2.53926 33.1917 8.40803 33.1807 15.5092C33.1774 17.6258 32.6556 19.7276 31.6717 21.5875C31.6032 21.717 31.562 21.8592 31.5506 22.0052C31.5392 22.1513 31.5579 22.2981 31.6055 22.4367L33.8439 28.951C33.8718 29.0326 33.8551 29.1048 33.7942 29.1656Z" />
                            <path d="M26.5002 9.80957H13.7343C13.1426 9.80957 12.6629 10.2893 12.6629 10.881C12.6629 11.4727 13.1426 11.9524 13.7343 11.9524H26.5002C27.092 11.9524 27.5717 11.4727 27.5717 10.881C27.5717 10.2893 27.092 9.80957 26.5002 9.80957ZM26.5002 14.2161H13.7343C13.1426 14.2161 12.6629 14.6959 12.6629 15.2875C12.6629 15.8792 13.1426 16.359 13.7343 16.359H26.5002C27.092 16.359 27.5717 15.8792 27.5717 15.2875C27.5717 14.6959 27.092 14.2161 26.5002 14.2161ZM21.5862 18.6225H13.7342C13.1425 18.6225 12.6628 19.1023 12.6628 19.694C12.6628 20.2857 13.1426 20.7654 13.7342 20.7654H21.5862C22.1779 20.7654 22.6576 20.2856 22.6576 19.694C22.6576 19.1023 22.178 18.6225 21.5862 18.6225Z" />
                        </g>
                    </svg>
                    <div class="content">
                        <h6>To More Inquiry</h6>
                        <span>Book Your Dream Vacation</span>
                    </div>
                </div>
                <ul class="contact-area">
                    <li class="single-contact">
                        <div class="icon">
                            <img src="{{ asset('assets/img/home1/icon/whatsapp-icon2.svg') }}" alt="">
                        </div>
                        <div class="content">
                            <span>WhatsApp</span>
                            <a href="{{ $whatsappLink }}?text={{ urlencode('Hi, I need help with my booking.') }}" target="_blank" rel="noopener noreferrer">Contact</a>
                        </div>
                    </li>
                    <li class="single-contact">
                        <div class="icon">
                            <img src="{{ asset('assets/img/home1/icon/mail-icon2.svg') }}" alt="">
                        </div>
                        <div class="content">
                            <span>Mail Us</span>
                            <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>
                        </div>
                    </li>
                </ul>
            </div>
            <svg class="divider" width="1320" height="6" viewBox="0 0 1320 6" xmlns="http://www.w3.org/2000/svg">
                <path d="M5 2.5L0 0.113249V5.88675L5 3.5V2.5ZM1315 3.5L1320 5.88675V0.113249L1315 2.5V3.5ZM4.5 3.5H1315.5V2.5H4.5V3.5Z" />
            </svg>
            <div class="footer-menu-wrap">
                <div class="row gy-md-4 gy-5">
                    <div class="col-lg-3 col-md-4 col-sm-6">
                        <div class="footer-logo-and-addition-info">
                            <a href="{{ route('home') }}" class="footer-logo">
                                <img src="{{ $headerLogo }}" alt="{{ $siteName }}">
                            </a>
                            <div class="address-area">
                                <span>{{ $contactAddress }}</span>
                            </div>
                            <ul class="social-list">
                                @if($facebookUrl)
                                    <li><a href="{{ $facebookUrl }}" target="_blank"><i class="bx bxl-facebook"></i></a></li>
                                @endif
                                @if($instagramUrl)
                                    <li><a href="{{ $instagramUrl }}" target="_blank"><i class="bx bxl-instagram-alt"></i></a></li>
                                @endif
                                @if($twitterUrl)
                                    <li><a href="{{ $twitterUrl }}" target="_blank"><i class="bx bxl-twitter"></i></a></li>
                                @endif
                                @if($youtubeUrl)
                                    <li><a href="{{ $youtubeUrl }}" target="_blank"><i class="bx bxl-youtube"></i></a></li>
                                @endif
                            </ul>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-4 col-sm-6 d-flex justify-content-md-end">
                        <div class="footer-widget">
                            <div class="widget-title">
                                <h5>Top Destination</h5>
                            </div>
                            <ul class="widget-list">
                                @forelse(\App\Models\Destination::where('status', 'published')->take(5)->get() as $dest)
                                    <li><a href="{{ route('destinations.details', $dest->slug) }}">{{ $dest->name }}, {{ $dest->country }}</a></li>
                                @empty
                                    <li><a href="{{ route('destinations') }}">View Destinations</a></li>
                                @endforelse
                            </ul>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-4 col-sm-6 d-flex justify-content-md-end">
                        <div class="footer-widget">
                            <div class="widget-title">
                                <h5>Quick Links</h5>
                            </div>
                            <ul class="widget-list">
                                <li><a href="{{ route('packages') }}">Tour Packages</a></li>
                                <li><a href="{{ route('hotels') }}">Hotels List</a></li>
                                <li><a href="{{ route('blog') }}">Our Blog</a></li>
                                <li><a href="{{ route('contact') }}">Plan Your Trip</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-lg-3 col-sm-6 d-flex justify-content-lg-end">
                        <div class="footer-widget">
                            <div class="widget-title">
                                <h5>Resources</h5>
                            </div>
                            <ul class="widget-list">
                                <li><a href="{{ route('contact') }}">About {{ $siteName }}</a></li>
                                <li><a href="{{ route('packages') }}">Holiday Packages</a></li>
                                <li><a href="{{ route('destinations') }}">Destinations</a></li>
                                <li><a href="{{ route('contact') }}">Customize Tour</a></li>
                                <li><a href="{{ route('blog') }}">Travel Inspirations</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <div class="container">
                <div class="copyright-and-payment-method-area">
                    <p>{{ App\Models\Setting::get('footer_text', 'Copyright 2026 HolidayKart | All Rights Reserved.') }}</p>
                    <div class="payment-method-area">
                        <span>Accepted Payment Methods :</span>
                        <ul>
                            <li><img src="{{ asset('assets/img/home1/icon/mastar-card-icon.svg') }}" alt=""></li>
                            <li><img src="{{ asset('assets/img/home1/icon/visa-icon.svg') }}" alt=""></li>
                            <li><img src="{{ asset('assets/img/home1/icon/paypal-icon.svg') }}" alt=""></li>
                            <li><img src="{{ asset('assets/img/home1/icon/gpay-icon.svg') }}" alt=""></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </footer>
    <!-- Footer End -->

    <!-- Main jQuery -->
    <script src="{{ asset('assets/js/jquery-3.7.1.min.js') }}"></script>
    <script src="{{ asset('assets/js/jquery-ui.js') }}"></script>
    <script src="{{ asset('assets/js/moment.min.js') }}"></script>
    <script src="{{ asset('assets/js/daterangepicker.min.js') }}"></script>
    <!-- Popper and Bootstrap JS -->
    <script src="{{ asset('assets/js/bootstrap.min.js') }}"></script>
    <script src="{{ asset('assets/js/popper.min.js') }}"></script>
    <!-- Swiper slider JS -->
    <script src="{{ asset('assets/js/swiper-bundle.min.js') }}"></script>
    <script src="{{ asset('assets/js/slick.js') }}"></script>
    <!-- Waypoints JS -->
    <script src="{{ asset('assets/js/waypoints.min.js') }}"></script>
    <script src="{{ asset('assets/js/jquery.counterup.min.js') }}"></script>
    <!-- Nice Select JS -->
    <script src="{{ asset('assets/js/jquery.nice-select.min.js') }}"></script>
    <!-- Wow JS -->
    <script src="{{ asset('assets/js/wow.min.js') }}"></script>
    <!-- Gsap JS -->
    <script src="{{ asset('assets/js/gsap.min.js') }}"></script>
    <script src="{{ asset('assets/js/ScrollTrigger.min.js') }}"></script>
    <script src="{{ asset('assets/js/jquery.fancybox.min.js') }}"></script>
    <!-- Custom JS -->
    <script src="{{ asset('assets/js/select-dropdown.js') }}"></script>
    <script src="{{ asset('assets/js/custom.js') }}"></script>
    <script src="{{ asset('assets/js/hk-currency-switcher.js') }}?v=4"></script>
    @stack('scripts')
    @yield('scripts')
</body>
</html>
