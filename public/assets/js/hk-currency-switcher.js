/**
 * HolidayKart — Client-side Currency Switcher
 *
 * Default display: INR. Visitors can switch via the header dropdown.
 * Bookings still use each package's original trading currency.
 */
(function () {
    'use strict';

    var CURRENCIES = [
        { code: 'INR', symbol: '₹',  name: 'Indian Rupee' },
        { code: 'THB', symbol: '฿',  name: 'Thai Baht' },
        { code: 'USD', symbol: '$',  name: 'US Dollar' },
        { code: 'EUR', symbol: '€',  name: 'Euro' },
        { code: 'GBP', symbol: '£',  name: 'British Pound' },
        { code: 'AUD', symbol: 'A$', name: 'Australian Dollar' },
        { code: 'SGD', symbol: 'S$', name: 'Singapore Dollar' },
        { code: 'JPY', symbol: '¥',  name: 'Japanese Yen' },
        { code: 'CNY', symbol: '¥',  name: 'Chinese Yuan' },
        { code: 'MYR', symbol: 'RM', name: 'Malaysian Ringgit' },
    ];

    var DEFAULT_CURRENCY = 'INR';
    var SYMBOL_MAP = {};
    CURRENCIES.forEach(function (c) { SYMBOL_MAP[c.code] = c.symbol; });

    var STORAGE_KEY_RATES  = 'hk_exchange_rates';
    var STORAGE_KEY_TS     = 'hk_exchange_rates_ts';
    var STORAGE_KEY_CHOICE = 'hk_display_currency';
    var CACHE_TTL_MS       = 24 * 60 * 60 * 1000;
    var API_URL            = 'https://open.er-api.com/v6/latest/USD';

    var rates = null;
    var activeCurrency = null;

    function formatNumber(num, decimals) {
        if (typeof decimals === 'undefined') decimals = 0;
        if (!isFinite(num) || isNaN(num)) return '0';
        return num.toLocaleString(undefined, {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals
        });
    }

    function getSymbol(code) {
        return SYMBOL_MAP[code] || code;
    }

    function getDecimalsForCurrency(code) {
        return code === 'JPY' ? 0 : 2;
    }

    function getCachedRates() {
        try {
            var ts = parseInt(localStorage.getItem(STORAGE_KEY_TS), 10);
            if (ts && (Date.now() - ts) < CACHE_TTL_MS) {
                var cached = JSON.parse(localStorage.getItem(STORAGE_KEY_RATES));
                if (cached && typeof cached === 'object') return cached;
            }
        } catch (e) { /* ignore */ }
        return null;
    }

    function cacheRates(ratesObj) {
        try {
            localStorage.setItem(STORAGE_KEY_RATES, JSON.stringify(ratesObj));
            localStorage.setItem(STORAGE_KEY_TS, String(Date.now()));
        } catch (e) { /* ignore */ }
    }

    function fetchRates(callback) {
        var cached = getCachedRates();
        if (cached) {
            rates = cached;
            callback();
            return;
        }

        var xhr = new XMLHttpRequest();
        xhr.open('GET', API_URL, true);
        xhr.timeout = 8000;
        xhr.onload = function () {
            if (xhr.status === 200) {
                try {
                    var data = JSON.parse(xhr.responseText);
                    if (data && data.rates) {
                        rates = data.rates;
                        cacheRates(rates);
                        callback();
                    }
                } catch (e) { /* silent fail */ }
            }
        };
        xhr.onerror = xhr.ontimeout = function () {
            try {
                var old = JSON.parse(localStorage.getItem(STORAGE_KEY_RATES));
                if (old) { rates = old; callback(); }
            } catch (e) { /* no rates available */ }
        };
        xhr.send();
    }

    function convert(amount, fromCode, toCode) {
        if (!isFinite(amount) || isNaN(amount)) return 0;
        if (!rates || fromCode === toCode) return amount;
        var fromRate = rates[fromCode];
        var toRate   = rates[toCode];
        if (!fromRate || !toRate) return amount;
        var result = (amount / fromRate) * toRate;
        return isFinite(result) ? result : amount;
    }

    var isConverting = false;

    function convertAllPrices(targetCurrency) {
        if (isConverting) return;
        isConverting = true;

        var els = document.querySelectorAll('[data-hk-price]');
        els.forEach(function (el) {
            if (el.getAttribute('data-hk-no-convert') === '1') {
                var fixedDisplay = el.getAttribute('data-hk-original-display');
                if (fixedDisplay) {
                    el.textContent = fixedDisplay;
                }
                el.classList.remove('hk-price-converted');
                return;
            }

            var origAmount   = parseFloat(el.getAttribute('data-hk-price'));
            var origCurrency = (el.getAttribute('data-hk-currency') || '').toUpperCase();

            if (isNaN(origAmount) || !isFinite(origAmount) || !origCurrency) return;

            if (targetCurrency === origCurrency || targetCurrency === 'ORIGINAL') {
                var origDisplay = el.getAttribute('data-hk-original-display');
                if (origDisplay) {
                    el.textContent = origDisplay;
                }
                el.classList.remove('hk-price-converted');
                return;
            }

            if (!el.getAttribute('data-hk-original-display')) {
                el.setAttribute('data-hk-original-display', el.textContent);
            }

            var converted = convert(origAmount, origCurrency, targetCurrency);
            var forcedDecimals = parseInt(el.getAttribute('data-hk-decimals') || '', 10);
            var decimals  = (!isNaN(forcedDecimals) && forcedDecimals >= 0)
                ? forcedDecimals
                : getDecimalsForCurrency(targetCurrency);
            if (decimals > 0) {
                var roundedConv = Math.round(converted * 100) / 100;
                if (isNaN(forcedDecimals)) {
                    decimals = Math.abs(roundedConv - Math.round(roundedConv)) > 0.0005 ? 2 : 0;
                }
                converted = roundedConv;
            }
            var symbol    = getSymbol(targetCurrency);
            // Preserve leading "+" used by add-on / surcharge labels.
            var prefix = '';
            var origDisplay = el.getAttribute('data-hk-original-display') || '';
            if (origDisplay.charAt(0) === '+') {
                prefix = '+';
            }

            el.textContent = prefix + symbol + ' ' + formatNumber(converted, decimals);
            el.classList.add('hk-price-converted');
        });

        isConverting = false;
    }

    function updateDisclaimer(targetCurrency) {
        var banner = document.getElementById('hk-currency-disclaimer');
        if (!banner) return;

        var hasConversion = false;
        if (targetCurrency && targetCurrency !== 'ORIGINAL') {
            var els = document.querySelectorAll('[data-hk-price]');
            for (var i = 0; i < els.length; i++) {
                var orig = (els[i].getAttribute('data-hk-currency') || '').toUpperCase();
                if (orig && orig !== targetCurrency) {
                    hasConversion = true;
                    break;
                }
            }
        }

        if (hasConversion) {
            var sym = getSymbol(targetCurrency);
            banner.innerHTML = '<i class="bi bi-info-circle me-1"></i> Prices shown in <strong>' + targetCurrency + ' (' + sym + ')</strong> are approximate. Actual booking charges will be in the package\'s original currency.';
            banner.style.display = '';
        } else {
            banner.style.display = 'none';
        }
    }

    function updateDropdownLabel(code) {
        var label = document.getElementById('hk-currency-active-label');
        if (label) {
            label.textContent = code === 'ORIGINAL' ? 'Original' : code;
        }
    }

    function setActiveDropdownOption(code) {
        document.querySelectorAll('.hk-currency-option').forEach(function (el) {
            el.classList.toggle('active', el.getAttribute('data-currency') === code);
        });
    }

    function applyCurrencyChoice(code) {
        activeCurrency = code;
        try { localStorage.setItem(STORAGE_KEY_CHOICE, code); } catch (ex) { /* */ }
        convertAllPrices(code);
        updateDisclaimer(code);
        updateDropdownLabel(code);
        setActiveDropdownOption(code);
        if (typeof window.refreshCartTotals === 'function') {
            window.refreshCartTotals();
        }
    }

    function bindDropdown() {
        document.querySelectorAll('.hk-currency-option').forEach(function (item) {
            item.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                var code = this.getAttribute('data-currency');
                if (!code) return;

                applyCurrencyChoice(code);

                var menu = document.querySelector('.hk-currency-menu');
                if (menu) menu.classList.remove('show');
            });
        });
    }

    function bindDropdownToggle() {
        var btn = document.getElementById('hk-currency-btn');
        var menu = document.querySelector('.hk-currency-menu');
        if (!btn || !menu) return;

        btn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            menu.classList.toggle('show');
        });

        document.addEventListener('click', function (e) {
            if (!e.target.closest('#hk-currency-dropdown')) {
                menu.classList.remove('show');
            }
        });
    }

    function getSavedCurrency() {
        var saved = null;
        try { saved = localStorage.getItem(STORAGE_KEY_CHOICE); } catch (e) { /* */ }
        if (!saved || saved === 'ORIGINAL') {
            return DEFAULT_CURRENCY;
        }
        return saved;
    }

    function init() {
        bindDropdownToggle();
        bindDropdown();

        var initialCurrency = getSavedCurrency();

        fetchRates(function () {
            applyCurrencyChoice(initialCurrency);
        });

        window.hkCurrency = {
            getActive: function () { return activeCurrency; },
            convert: convert,
            refresh: function () {
                if (activeCurrency) convertAllPrices(activeCurrency);
            },
            apply: applyCurrencyChoice
        };
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
