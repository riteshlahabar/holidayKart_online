{{-- $summary comes from BookingPriceSummary; $fmt formats an amount for this booking --}}
<table class="summary-table">
    <tr>
        <td>Subtotal:</td>
        <td class="amount">{{ $fmt($summary['subtotal']) }}</td>
    </tr>
    @foreach($summary['taxes'] as $tax)
    <tr>
        <td>{{ $tax['label'] }}:</td>
        <td class="amount">{{ $fmt($tax['amount']) }}</td>
    </tr>
    @endforeach
    @if($summary['points'] > 0)
    <tr>
        <td>Points Discount:</td>
        <td class="amount">-{{ $fmt($summary['points']) }}</td>
    </tr>
    @endif
    @if($summary['discount'] > 0)
    <tr>
        <td>Coupon / Other Discount:</td>
        <td class="amount">-{{ $fmt($summary['discount']) }}</td>
    </tr>
    @endif
    @if($summary['adjustment'] > 0)
    <tr>
        <td>Price Adjustment:</td>
        <td class="amount">{{ $fmt($summary['adjustment']) }}</td>
    </tr>
    @endif
    <tr class="total-row">
        <td>{{ $summary['total_label'] }}:</td>
        <td class="amount">{{ $fmt($summary['total']) }}</td>
    </tr>
</table>
