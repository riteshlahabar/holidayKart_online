@extends('layouts.frontend')

@section('title', 'Custom Packages - ' . App\Models\Setting::get('site_name', 'HolidayKart'))

@section('styles')
<style>
    .custom-contact-page {
        position: relative;
        padding-top: 140px;
        padding-bottom: 100px;
        min-height: 70vh;
        overflow: hidden;
        background:
            radial-gradient(ellipse 80% 60% at 15% 20%, rgba(1, 47, 99, 0.08) 0%, transparent 55%),
            radial-gradient(ellipse 70% 50% at 90% 80%, rgba(37, 211, 102, 0.1) 0%, transparent 50%),
            linear-gradient(165deg, #f0f5ff 0%, #f7f9fc 45%, #eef8f2 100%);
    }

    .custom-contact-page__orb {
        position: absolute;
        border-radius: 50%;
        filter: blur(40px);
        pointer-events: none;
        z-index: 0;
        animation: cc-orb-drift 10s ease-in-out infinite alternate;
    }
    .custom-contact-page__orb--1 {
        width: 220px;
        height: 220px;
        top: 18%;
        left: 8%;
        background: rgba(1, 47, 99, 0.12);
    }
    .custom-contact-page__orb--2 {
        width: 180px;
        height: 180px;
        bottom: 15%;
        right: 10%;
        background: rgba(37, 211, 102, 0.15);
        animation-delay: -4s;
        animation-duration: 12s;
    }

    .custom-contact-card {
        position: relative;
        z-index: 1;
        max-width: 560px;
        margin: 0 auto;
        border: 1px solid rgba(226, 232, 240, 0.9);
        border-radius: 24px;
        box-shadow:
            0 24px 48px -18px rgba(1, 47, 99, 0.12),
            0 0 0 1px rgba(255, 255, 255, 0.6) inset;
        background: rgba(255, 255, 255, 0.92);
        backdrop-filter: blur(8px);
        padding: 3.25rem 2.25rem 2.75rem;
        text-align: center;
        animation: cc-card-in 0.7s cubic-bezier(0.22, 1, 0.36, 1) both;
    }

    .custom-contact-card__badge {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: #012f63;
        background: rgba(1, 47, 99, 0.06);
        padding: 0.4rem 0.85rem;
        border-radius: 999px;
        margin-bottom: 1.1rem;
        animation: cc-fade-up 0.6s 0.15s both;
    }
    .custom-contact-card__badge i {
        color: #25D366;
        animation: cc-icon-pulse 2s ease-in-out infinite;
    }

    .custom-contact-card h1 {
        font-size: clamp(1.35rem, 3vw, 1.65rem);
        font-weight: 800;
        color: #012f63;
        margin-bottom: 1.75rem;
        line-height: 1.35;
        animation: cc-fade-up 0.6s 0.25s both;
    }

    /* CTA button */
    .custom-contact-cta-wrap {
        position: relative;
        display: inline-block;
        margin-bottom: 0.5rem;
        animation: cc-fade-up 0.65s 0.4s both;
    }

    .custom-contact-cta-wrap::before,
    .custom-contact-cta-wrap::after {
        content: '';
        position: absolute;
        inset: -8px;
        border-radius: 999px;
        border: 2px solid rgba(37, 211, 102, 0.45);
        animation: cc-ring-pulse 2.2s cubic-bezier(0.22, 1, 0.36, 1) infinite;
        pointer-events: none;
    }
    .custom-contact-cta-wrap::after {
        animation-delay: 0.75s;
        border-color: rgba(37, 211, 102, 0.28);
    }

    .custom-contact-phone {
        position: relative;
        z-index: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.65rem;
        font-size: 1.2rem;
        font-weight: 800;
        letter-spacing: 0.02em;
        color: #fff !important;
        text-decoration: none !important;
        background: linear-gradient(135deg, #1ebe57 0%, #25D366 45%, #128C7E 100%);
        background-size: 200% 200%;
        padding: 1rem 1.85rem;
        border-radius: 999px;
        box-shadow:
            0 10px 28px -6px rgba(37, 211, 102, 0.55),
            0 2px 0 rgba(255, 255, 255, 0.25) inset;
        overflow: hidden;
        transition: transform 0.25s ease, box-shadow 0.25s ease;
        animation: cc-btn-gradient 4s ease infinite, cc-btn-float 3.2s ease-in-out infinite;
    }

    .custom-contact-phone::before {
        content: '';
        position: absolute;
        top: 0;
        left: -120%;
        width: 60%;
        height: 100%;
        background: linear-gradient(
            100deg,
            transparent 0%,
            rgba(255, 255, 255, 0.35) 50%,
            transparent 100%
        );
        transform: skewX(-18deg);
        animation: cc-shimmer 3.5s ease-in-out infinite;
    }

    .custom-contact-phone i {
        font-size: 1.55rem;
        position: relative;
        z-index: 1;
        animation: cc-wa-wiggle 2.8s ease-in-out infinite;
    }

    .custom-contact-phone span {
        position: relative;
        z-index: 1;
    }

    .custom-contact-phone:hover {
        transform: translateY(-3px) scale(1.03);
        box-shadow:
            0 16px 36px -8px rgba(37, 211, 102, 0.65),
            0 2px 0 rgba(255, 255, 255, 0.3) inset;
        color: #fff !important;
        animation: none;
        background-position: 100% 50%;
    }

    .custom-contact-phone:active {
        transform: translateY(0) scale(0.98);
    }

    .custom-contact-hint {
        color: #64748b;
        font-size: 0.875rem;
        margin-top: 1.35rem;
        margin-bottom: 0;
        animation: cc-fade-up 0.6s 0.55s both;
    }
    .custom-contact-hint strong {
        color: #012f63;
    }

    .custom-inquiry-form {
        text-align: left;
        margin-top: 1.25rem;
        margin-bottom: 1.25rem;
        animation: cc-fade-up 0.65s 0.35s both;
    }
    .custom-inquiry-form .form-label {
        font-size: 0.78rem;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 0.35rem;
    }
    .custom-inquiry-form .form-control,
    .custom-inquiry-form .form-select {
        border-radius: 12px;
        border-color: #e2e8f0;
        height: 46px;
        font-size: 0.95rem;
    }
    .custom-inquiry-form textarea.form-control {
        height: auto;
        min-height: 92px;
    }
    .custom-inquiry-form .form-text {
        color: #64748b;
        font-size: 0.78rem;
    }

    /* Arrow */
    .cc-cta-arrow {
        position: absolute;
        top: -55px;
        right: -75px;
        width: 60px;
        height: 60px;
        color: #012f63;
        animation: cc-arrow-float 2s ease-in-out infinite;
        opacity: 0;
        animation-fill-mode: forwards;
        animation-delay: 1.2s;
    }

    .cc-cta-arrow span {
        position: absolute;
        top: -15px;
        right: -10px;
        font-size: 0.9rem;
        font-weight: 700;
        white-space: nowrap;
        color: #012f63;
        transform: rotate(5deg);
        font-family: 'Brush Script MT', 'Comic Sans MS', cursive;
        animation: cc-text-bounce 2s ease-in-out infinite;
    }

    @keyframes cc-text-bounce {
        0%, 100% { transform: rotate(5deg) scale(1); }
        50% { transform: rotate(8deg) scale(1.1); }
    }

    .cc-cta-arrow--left {
        right: auto;
        left: -75px;
        top: 20px;
        transform: rotate(-160deg);
        animation: cc-arrow-float-left 2s ease-in-out infinite;
        animation-delay: 1.4s;
    }

    @keyframes cc-arrow-float {
        0%, 100% {
            transform: translate(0, 0) rotate(-5deg);
            opacity: 1;
        }
        50% {
            transform: translate(-12px, 12px) rotate(-12deg);
            opacity: 1;
        }
    }

    @keyframes cc-arrow-float-left {
        0%, 100% {
            transform: translate(0, 0) rotate(-160deg);
            opacity: 1;
        }
        50% {
            transform: translate(12px, -12px) rotate(-155deg);
            opacity: 1;
        }
    }

    @keyframes cc-orb-drift {
        from { transform: translate(0, 0) scale(1); }
        to { transform: translate(24px, -18px) scale(1.08); }
    }
    @keyframes cc-card-in {
        from {
            opacity: 0;
            transform: translateY(28px) scale(0.96);
        }
        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }
    @keyframes cc-fade-up {
        from {
            opacity: 0;
            transform: translateY(14px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    @keyframes cc-ring-pulse {
        0% {
            transform: scale(1);
            opacity: 0.7;
        }
        100% {
            transform: scale(1.28);
            opacity: 0;
        }
    }
    @keyframes cc-btn-float {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-6px); }
    }
    @keyframes cc-btn-gradient {
        0%, 100% { background-position: 0% 50%; }
        50% { background-position: 100% 50%; }
    }
    @keyframes cc-shimmer {
        0%, 40% { left: -120%; }
        70%, 100% { left: 140%; }
    }
    @keyframes cc-wa-wiggle {
        0%, 70%, 100% { transform: rotate(0deg) scale(1); }
        78% { transform: rotate(-12deg) scale(1.12); }
        86% { transform: rotate(10deg) scale(1.12); }
        94% { transform: rotate(-6deg) scale(1.05); }
    }
    @keyframes cc-icon-pulse {
        0%, 100% { transform: scale(1); opacity: 1; }
        50% { transform: scale(1.2); opacity: 0.75; }
    }

    @media (prefers-reduced-motion: reduce) {
        .custom-contact-page__orb,
        .custom-contact-card,
        .custom-contact-card__badge,
        .custom-contact-card__badge i,
        .custom-contact-card h1,
        .custom-contact-cta-wrap,
        .custom-contact-cta-wrap::before,
        .custom-contact-cta-wrap::after,
        .custom-contact-phone,
        .custom-contact-phone::before,
        .custom-contact-phone i,
        .custom-contact-hint {
            animation: none !important;
        }
        .custom-contact-phone:hover {
            transform: none;
        }
    }
</style>
@endsection

@section('content')
@php
    $waPhoneRaw = (string) \App\Models\Setting::get('contact_phone', '+916289684135');
    $waPhoneDigits = preg_replace('/[^0-9]/', '', $waPhoneRaw);
    $waPhoneDisplay = trim($waPhoneRaw) ?: '+916289684135';
    $waUrl = 'https://wa.me/' . $waPhoneDigits . '?text=' . urlencode('Hi, I am interested in a custom holiday package.');
@endphp
<div class="custom-contact-page">
    <span class="custom-contact-page__orb custom-contact-page__orb--1" aria-hidden="true"></span>
    <span class="custom-contact-page__orb custom-contact-page__orb--2" aria-hidden="true"></span>
    <div class="container">
        <div class="custom-contact-card">
            <div class="custom-contact-card__badge">
                <i class="bi bi-whatsapp"></i>
                Custom Packages
            </div>
            <h1>Build your custom trip — get a WhatsApp quote</h1>

            <form class="custom-inquiry-form" id="customWaForm" autocomplete="on">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="cb_name">Your Name</label>
                        <input type="text" class="form-control" id="cb_name" placeholder="e.g. Rahul">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="cb_phone">Phone / WhatsApp</label>
                        <input type="tel" class="form-control" id="cb_phone" placeholder="+91 98765 43210">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="cb_destination">Destination</label>
                        @if(isset($destinations) && $destinations->count())
                            <select class="form-select" id="cb_destination">
                                <option value="">Select destination</option>
                                @foreach($destinations as $dest)
                                    <option value="{{ $dest->name }}">{{ $dest->name }}</option>
                                @endforeach
                            </select>
                        @else
                            <input type="text" class="form-control" id="cb_destination" placeholder="e.g. Thailand / Bali">
                        @endif
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="cb_travel_date">Travel Date</label>
                        <input type="date" class="form-control" id="cb_travel_date" min="{{ date('Y-m-d') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="cb_days">Days</label>
                        <input type="number" class="form-control" id="cb_days" min="1" max="30" placeholder="5">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="cb_adults">Adults</label>
                        <input type="number" class="form-control" id="cb_adults" min="1" max="20" value="2">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="cb_children">Children</label>
                        <input type="number" class="form-control" id="cb_children" min="0" max="15" value="0">
                    </div>
                    <div class="col-md-12">
                        <label class="form-label" for="cb_budget">Budget (optional)</label>
                        <input type="text" class="form-control" id="cb_budget" placeholder="e.g. ₹60,000 per person / ₹2,00,000 total">
                        <div class="form-text">Share any budget range — we’ll tailor options accordingly.</div>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label" for="cb_notes">Notes (optional)</label>
                        <textarea class="form-control" id="cb_notes" rows="3" placeholder="Hotels preference, sightseeing, vegetarian meals, honeymoon/family, etc."></textarea>
                    </div>
                </div>
            </form>
            <div class="custom-contact-cta-wrap">
                <div class="cc-cta-arrow d-none d-md-block">
                    <span>Quick Quote</span>
                    <svg viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M80 20C80 20 70 60 20 80M20 80L35 70M20 80L30 85" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>
                <div class="cc-cta-arrow cc-cta-arrow--left d-none d-md-block">
                    <svg viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M80 20C80 20 70 60 20 80M20 80L35 70M20 80L30 85" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>
                <a href="{{ $waUrl }}"
                   class="custom-contact-phone"
                   id="custom-wa-cta"
                   target="_blank"
                   rel="noopener noreferrer"
                   data-wa-phone="{{ $waPhoneDigits }}">
                    <i class="bi bi-whatsapp" aria-hidden="true"></i>
                    <span>{{ $waPhoneDisplay }}</span>
                </a>
            </div>
            <p class="custom-contact-hint">Tap to send this request on <strong>WhatsApp</strong> — we’ll reply with a custom quote.</p>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
(function () {
    var cta = document.getElementById('custom-wa-cta');
    if (!cta) return;

    function byId(id) { return document.getElementById(id); }
    function val(id) {
        var el = byId(id);
        if (!el) return '';
        return (el.value || '').trim();
    }

    function formatDate(iso) {
        if (!iso) return '';
        try {
            var d = new Date(iso);
            if (isNaN(d.getTime())) return iso;
            return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
        } catch (e) {
            return iso;
        }
    }

    function buildMessage() {
        var name = val('cb_name');
        var phone = val('cb_phone');
        var destination = val('cb_destination');
        var travelDate = formatDate(val('cb_travel_date'));
        var days = val('cb_days');
        var adults = val('cb_adults');
        var children = val('cb_children');
        var budget = val('cb_budget');
        var notes = val('cb_notes');

        var paxParts = [];
        if (adults) paxParts.push(adults + ' Adult' + (String(adults) === '1' ? '' : 's'));
        if (children && String(children) !== '0') paxParts.push(children + ' Child' + (String(children) === '1' ? '' : 'ren'));
        var pax = paxParts.join(', ');

        var lines = [];
        lines.push('Hi HolidayKart, I want a custom holiday package quote.');
        if (destination) lines.push('Destination: ' + destination);
        if (travelDate) lines.push('Travel date: ' + travelDate);
        if (days) lines.push('Days: ' + days);
        if (pax) lines.push('Travellers: ' + pax);
        if (name) lines.push('Name: ' + name);
        if (phone) lines.push('Phone: ' + phone);
        if (budget) lines.push('Budget: ' + budget);
        if (notes) lines.push('Notes: ' + notes);
        lines.push('Page: ' + window.location.href);

        return lines.join('\n');
    }

    function updateHref() {
        var phoneDigits = (cta.getAttribute('data-wa-phone') || '').trim();
        if (!phoneDigits) return;
        cta.href = 'https://wa.me/' + phoneDigits + '?text=' + encodeURIComponent(buildMessage());
    }

    var form = document.getElementById('customWaForm');
    if (form) {
        form.addEventListener('input', updateHref);
        form.addEventListener('change', updateHref);
    }

    updateHref();
})();
</script>
@endsection
