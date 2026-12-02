{{-- Classic theme: traditional travel-agency chrome (not the modern topbar+nav split) --}}
<header class="hkc-site-header" id="site-header">
    <div class="hkc-utility">
        <div class="container">
            <div class="hkc-utility__inner">
                <div class="hkc-utility__left">
                    <a href="tel:{{ preg_replace('/\s+/', '', $contactPhone) }}"><i class="bi bi-telephone"></i> {{ $contactPhone }}</a>
                    <a href="mailto:{{ $contactEmail }}"><i class="bi bi-envelope"></i> {{ $contactEmail }}</a>
                    @if($contactAddress)
                        <span class="hkc-utility__addr d-none d-md-inline"><i class="bi bi-geo-alt"></i> {{ $contactAddress }}</span>
                    @endif
                </div>
                <div class="hkc-utility__right">
                    @auth('customer')
                        @if(App\Models\Setting::get('points_enabled', true))
                            <span class="hkc-utility__points"><i class="bi bi-coin"></i> {{ Auth::guard('customer')->user()->points }} pts</span>
                        @endif
                    @endauth
                    <div class="hk-currency-area" id="hk-currency-dropdown">
                        <div class="hk-currency-btn" id="hk-currency-btn">
                            <i class="bi bi-currency-exchange"></i>
                            <span id="hk-currency-active-label">INR</span>
                            <i class="bi bi-caret-down-fill"></i>
                        </div>
                        <ul class="hk-currency-menu">
                            <li><a href="#" class="hk-currency-option active" data-currency="INR"><span class="hk-cur-symbol">₹</span> INR</a></li>
                            <li><a href="#" class="hk-currency-option" data-currency="ORIGINAL">Original</a></li>
                            <li><a href="#" class="hk-currency-option" data-currency="THB"><span class="hk-cur-symbol">฿</span> THB</a></li>
                            <li><a href="#" class="hk-currency-option" data-currency="USD"><span class="hk-cur-symbol">$</span> USD</a></li>
                            <li><a href="#" class="hk-currency-option" data-currency="EUR"><span class="hk-cur-symbol">€</span> EUR</a></li>
                            <li><a href="#" class="hk-currency-option" data-currency="GBP"><span class="hk-cur-symbol">£</span> GBP</a></li>
                            <li><a href="#" class="hk-currency-option" data-currency="AUD"><span class="hk-cur-symbol">A$</span> AUD</a></li>
                            <li><a href="#" class="hk-currency-option" data-currency="SGD"><span class="hk-cur-symbol">S$</span> SGD</a></li>
                        </ul>
                    </div>
                    <a href="{{ route('cart') }}" class="hkc-utility__cart" title="Cart">
                        <i class="bi bi-bag"></i>
                        <span class="cart-count-badge {{ count(session('cart', [])) === 0 ? 'd-none' : '' }}">{{ count(session('cart', [])) }}</span>
                    </a>
                    @auth('customer')
                        <a href="{{ route('user.bookings') }}" class="hkc-utility__auth">My Bookings</a>
                    @else
                        <a href="{{ route('user.login') }}" class="hkc-utility__auth">Login</a>
                        <a href="{{ route('user.register') }}" class="hkc-utility__auth hkc-utility__auth--accent">Register</a>
                    @endauth
                </div>
            </div>
        </div>
    </div>

    <div class="hkc-brandbar">
        <div class="container">
            <div class="hkc-brandbar__inner">
                <div class="hkc-brandbar__ornament hkc-brandbar__ornament--left" aria-hidden="true"></div>
                <a href="{{ route('home') }}" class="hkc-brand">
                    <img src="{{ $headerLogo }}" alt="{{ $siteName }}" class="hkc-brand__logo">
                    <span class="hkc-brand__text">
                        <span class="hkc-brand__name">{{ $siteName }}</span>
                        <span class="hkc-brand__tag">Curated Trips · Local Experts · Since Forever</span>
                    </span>
                </a>
                <div class="hkc-brandbar__ornament hkc-brandbar__ornament--right" aria-hidden="true"></div>
            </div>
        </div>
    </div>

    <nav class="hkc-nav" aria-label="Primary">
        <div class="container">
            <div class="hkc-nav__inner">
                <button type="button" class="hkc-nav__toggle d-lg-none" id="hkc-menu-toggle" aria-expanded="false" aria-controls="hkc-menu">
                    <i class="bi bi-list"></i> Menu
                </button>
                <ul class="hkc-menu" id="hkc-menu">
                    <li><a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'is-active' : '' }}">Home</a></li>
                    <li><a href="{{ route('destinations') }}" class="{{ request()->routeIs('destinations*') ? 'is-active' : '' }}">Destinations</a></li>
                    <li class="hkc-has-dropdown {{ request()->routeIs('packages*') ? 'is-active' : '' }}">
                        <a href="{{ route('packages') }}" class="{{ request()->routeIs('packages*') ? 'is-active' : '' }}">
                            Tour Packages <i class="bi bi-chevron-down"></i>
                        </a>
                        <ul class="hkc-submenu">
                            <li>
                                <a href="{{ route('packages', ['tab' => 'ready']) }}">Prebuild Package</a>
                            </li>
                            <li>
                                <a href="{{ route('packages', ['tab' => 'customize']) }}">Customize Package</a>
                            </li>
                        </ul>
                    </li>
                    <li><a href="{{ route('activities') }}" class="{{ request()->routeIs('activities*') ? 'is-active' : '' }}">Activities</a></li>
                    <li><a href="{{ route('transfer') }}" class="{{ request()->routeIs('transfer*') ? 'is-active' : '' }}">Transfers</a></li>
                    <li><a href="{{ route('hotels') }}" class="{{ request()->routeIs('hotels*') ? 'is-active' : '' }}">Hotels</a></li>
                    <li><a href="{{ route('blog') }}" class="{{ request()->routeIs('blog*') ? 'is-active' : '' }}">Travel Diary</a></li>
                    <li><a href="{{ route('about') }}" class="{{ request()->routeIs('about') ? 'is-active' : '' }}">About</a></li>
                    <li><a href="{{ route('contact') }}" class="{{ request()->routeIs('contact') ? 'is-active' : '' }}">Contact</a></li>
                </ul>
                <form class="hkc-search d-none d-lg-flex" action="{{ route('packages') }}" method="GET" role="search">
                    <input type="search" name="keyword" placeholder="Search tours…" value="{{ request('keyword') }}" aria-label="Search packages">
                    <button type="submit" aria-label="Search"><i class="bi bi-search"></i></button>
                </form>
            </div>
        </div>
    </nav>
</header>

@if(App\Models\Setting::get('points_enabled', true) && App\Models\Setting::get('points_display_offer', true))
    @php
        $pointsText = App\Models\Setting::get('points_offer_banner_text', 'Special offer: Sign up today and earn bonus points on every booking.');
    @endphp
    <div class="hkc-ribbon">
        <div class="container">
            <div class="hkc-ribbon__inner">
                <span>{!! strip_tags($pointsText, '<b><strong><i><em><a>') !!}</span>
                @guest('customer')
                    <a href="{{ route('user.register') }}" class="hkc-ribbon__btn">Join Now</a>
                @endguest
            </div>
        </div>
    </div>
@endif
