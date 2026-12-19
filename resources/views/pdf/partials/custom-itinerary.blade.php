{{-- Day-wise plan of a customise booking, from activity_meta --}}
<table class="details-table">
    <thead>
        <tr>
            <th style="width: 22%;">Day</th>
            <th style="width: 14%;">Type</th>
            <th>Details</th>
            <th class="right" style="width: 20%;">Amount</th>
        </tr>
    </thead>
    <tbody>
        @foreach($meta['custom_data'] ?? [] as $day)
            @foreach($day['items'] ?? [] as $item)
            <tr>
                <td>
                    <strong>Day {{ $day['day'] ?? '' }}</strong>{{ !empty($day['city']) ? ' - '.$day['city'] : '' }}
                    @if(!empty($day['day']))
                    <br><span class="muted">{{ $booking->travel_date->copy()->addDays((int) $day['day'] - 1)->format('d-m-Y') }}</span>
                    @endif
                </td>
                <td>{{ ucfirst($item['type'] ?? '') }}</td>
                <td>
                    <strong>{{ $item['title'] ?? '' }}</strong>
                    @if(!empty($item['vehicle_label']))
                    <br><span class="muted">Vehicle: {{ $item['vehicle_label'] }} x {{ $item['vehicle_qty'] ?? 1 }}</span>
                    @endif
                    @if(!empty($item['activity_service_mode']))
                    <br><span class="muted">Service: {{ $item['activity_service_mode'] === 'pvt' ? 'PVT Private' : 'SIC Shared' }}</span>
                    @endif
                    @if(!empty($item['activity_spots']))
                    <br><span class="muted">Add-ons: {{ implode(', ', $item['activity_spots']) }}</span>
                    @endif
                </td>
                <td class="right">{{ $fmt($item['quote']['subtotal'] ?? 0) }}</td>
            </tr>
            @endforeach
        @endforeach
    </tbody>
</table>
