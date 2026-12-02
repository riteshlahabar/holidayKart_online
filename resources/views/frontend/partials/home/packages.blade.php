<div class="home1-travel-package-section mb-100">
    <div class="container">
        <div class="row justify-content-center mb-50 wow animate fadeInDown" data-wow-delay="200ms" data-wow-duration="1500ms">
            <div class="col-xl-6 col-lg-8">
                <div class="section-title text-center">
                    <h2>{{ \App\Support\PageSettings::get('home_packages_title', 'Popular Travel Package') }}</h2>
                    <p>{{ \App\Support\PageSettings::get('home_packages_subtitle', 'A curated list of the most popular travel packages based on different destinations.') }}</p>
                </div>
            </div>
        </div>
        <div class="row gy-lg-5 gy-4 package-grid">
            @php
                $homePackageColClass = $featuredPackages->count() <= 3
                    ? 'col-lg-4 col-md-6'
                    : 'col-xl-3 col-lg-3 col-md-6';
            @endphp
            @forelse($featuredPackages as $package)
                @include('frontend.partials.package-card', [
                    'package' => $package,
                    'compact' => true,
                    'colClass' => $homePackageColClass,
                ])
            @empty
            <div class="col-12 text-center py-5"><p class="text-muted">No packages available yet.</p></div>
            @endforelse
        </div>
        <div class="text-center mt-5">
            <a href="{{ route('packages') }}" class="primary-btn1">
                <span>View All Packages <i class="bi bi-arrow-right ms-2"></i></span>
                <span>View All Packages <i class="bi bi-arrow-right ms-2"></i></span>
            </a>
        </div>
    </div>
</div>
