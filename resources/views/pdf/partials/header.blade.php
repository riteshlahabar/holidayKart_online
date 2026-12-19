<div class="header">
    <table>
        <tr>
            <td class="logo">
                @if($logo && file_exists(public_path($logo)))
                    <img src="{{ public_path($logo) }}" alt="{{ $siteName }}">
                @elseif(file_exists(public_path('assets/img/HolidayKart.png')))
                    <img src="{{ public_path('assets/img/HolidayKart.png') }}" alt="{{ $siteName }}">
                @else
                    {{ $siteName }}
                @endif
            </td>
            <td class="company-info">
                <span class="invoice-label">Invoice</span>
                <strong>{{ $siteName }}</strong><br>
                Email: {{ $email }}<br>
                Phone: {{ $phone }}<br>
                Address: {{ $address }}
            </td>
        </tr>
    </table>
</div>
