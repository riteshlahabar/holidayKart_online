<div id="activity-pvt-vehicles-panel" class="activity-vehicle-panel" style="display:none;" aria-live="polite">
    <input type="hidden" name="activity_vehicle_id" id="activity_vehicle_id" value="">

    <div class="activity-vehicle-panel__head">
        <div>
            <h5 class="font-poppins fw-bold text-dark mb-1">
                <i class="bi bi-car-front-fill text-primary me-1"></i> Choose your vehicle
            </h5>
            <p class="text-muted small mb-0">For route: <strong id="activity-vehicle-panel-route" class="text-dark">—</strong></p>
        </div>
        <span class="activity-vehicle-panel__hint">Tap a car to select</span>
    </div>

    <div id="activity-vehicle-cards-grid" class="activity-vehicle-grid">
        @foreach($activityVehicles as $vehicle)
            @php
                $typeLabel = $vehicleTypesMap[$vehicle->vehicle_type] ?? ucfirst($vehicle->vehicle_type);
                $actCapacity = $vehicle->effectiveActivityCapacity();
                $isLuxury = (bool) $vehicle->is_luxury;

                $vehicleImg = $vehicle->image;
                if (empty($vehicleImg)) {
                    $vehicleImg = match ($vehicle->vehicle_type) {
                        'sedan' => \App\Models\Setting::get('transfer_fallback_image_sedan', 'assets/img/transfer/car_gallery_1.png'),
                        'muv' => \App\Models\Setting::get('transfer_fallback_image_muv', 'assets/img/transfer/car_gallery_2.png'),
                        'van' => \App\Models\Setting::get('transfer_fallback_image_van', 'assets/img/transfer/car_gallery_3.png'),
                        default => \App\Models\Setting::get('transfer_fallback_image_default', 'assets/img/transfer/car_gallery_1.png'),
                    };
                }
            @endphp
            <button type="button"
                    class="activity-vehicle-tile js-activity-vehicle-card"
                    data-vehicle-id="{{ $vehicle->id }}"
                    data-capacity="{{ $actCapacity }}"
                    data-is-luxury="{{ $isLuxury ? '1' : '0' }}"
                    data-vehicle-price="0"
                    aria-pressed="false">
                <span class="activity-vehicle-tile__check" aria-hidden="true"><i class="bi bi-check-lg"></i></span>
                <span class="activity-vehicle-tile__img-wrap">
                    <img src="{{ asset($vehicleImg) }}" alt="{{ $vehicle->name }}" class="activity-vehicle-tile__img" loading="lazy">
                </span>
                <span class="activity-vehicle-tile__body">
                    <span class="activity-vehicle-tile__type">{{ $typeLabel }}</span>
                    <span class="activity-vehicle-tile__name">{{ $vehicle->name }}</span>
                    @if($isLuxury)
                        <span class="badge bg-warning text-dark activity-vehicle-tile__luxury">Luxury</span>
                    @endif
                    <span class="activity-vehicle-tile__meta">
                        <i class="bi bi-people-fill"></i> Up to {{ $actCapacity }} pax
                        @if($vehicle->luggage_capacity)
                            · <i class="bi bi-briefcase-fill"></i> {{ $vehicle->luggage_capacity }} bags
                        @endif
                    </span>
                    <span class="activity-vehicle-tile__price d-none hk-price small fw-semibold text-primary" data-role="vehicle-tile-price"></span>
                </span>
            </button>
        @endforeach
    </div>
</div>
