@php $services = \App\Support\PageSettings::services(); @endphp
<div class="home1-service-section mb-100">
    <div class="container">
        <div class="service-wrapper">
            <div class="row justify-content-center wow animate fadeInDown" data-wow-delay="200ms" data-wow-duration="1500ms">
                <div class="col-lg-9">
                    <div class="section-title">
                        <h2>{{ \App\Support\PageSettings::get('home_services_title', 'We are Providing Best Service Ever!') }}</h2>
                        <svg height="6" viewBox="0 0 872 6" xmlns="http://www.w3.org/2000/svg"><path d="M5 2.5L0 0.113249V5.88675L5 3.5V2.5ZM867 3.5L872 5.88675V0.113249L867 2.5V3.5ZM4.5 3.5H867.5V2.5H4.5V3.5Z"/></svg>
                    </div>
                </div>
            </div>
            <ul class="service-list wow animate fadeInUp" data-wow-delay="200ms" data-wow-duration="1500ms">
                @foreach($services as $service)
                <li class="single-service">
                    <div class="icon">
                        <svg width="30" height="30" viewBox="0 0 30 30" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" clip-rule="evenodd" d="M15 0C21.4662 0 26.7081 5.24194 26.7081 11.7081C26.7081 18.1743 21.4662 23.4163 15 23.4163C8.53375 23.4163 3.29187 18.1743 3.29187 11.7081C3.29187 5.24194 8.53375 0 15 0Z"/></svg>
                    </div>
                    <div class="content">
                        <h4>{{ $service['title'] ?? '' }}</h4>
                        <p>{{ $service['text'] ?? '' }}</p>
                    </div>
                </li>
                @endforeach
            </ul>
            <div class="bottom-area d-flex justify-content-center wow animate fadeInUp" data-wow-delay="200ms" data-wow-duration="1500ms">
                <div class="batch">
                    <span>{{ \App\Support\PageSettings::get('home_services_discount_text', 'Flat 30% Discounts All Packages') }}</span>
                    <a href="{{ \App\Support\PageSettings::get('home_services_discount_link', route('packages')) }}">Check Offer
                        <svg width="10" height="10" viewBox="0 0 10 10" xmlns="http://www.w3.org/2000/svg"><path d="M1 9L9 1M9 1C7.22222 1.33333 3.33333 2 1 1M9 1C8.66667 2.66667 8 6.33333 9 9" stroke-width="1.5" stroke-linecap="round"/></svg>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
