(function () {
    'use strict';

    var SYMBOL_MAP = { THB: '฿', INR: '₹', USD: '$', EUR: '€', GBP: '£', AUD: 'A$', SGD: 'S$', JPY: '¥', CNY: '¥', MYR: 'RM' };

    function formatMoney(amount, sym) {
        var value = Math.round((parseFloat(amount) || 0) * 100) / 100;
        return (sym || '') + ' ' + value.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function isNoConvert(el) {
        return !!(el && el.getAttribute('data-hk-no-convert') === '1');
    }

    function getDisplayCurrency() {
        if (window.hkCurrency && window.hkCurrency.getActive) {
            return window.hkCurrency.getActive() || 'INR';
        }
        return 'INR';
    }

    function convertForDisplay(amount, fromCode, toCode) {
        if (!fromCode || !toCode || fromCode === toCode) {
            return amount;
        }
        if (window.hkCurrency && window.hkCurrency.convert) {
            return window.hkCurrency.convert(amount, fromCode, toCode);
        }
        return amount;
    }

    function getSymbol(code) {
        return SYMBOL_MAP[code] || code;
    }

    function applyPriceEl(el, amount, sym, code, noConvert) {
        if (!el) return;
        if (!isFinite(amount) || isNaN(amount)) amount = 0;
        var rounded = Math.round((parseFloat(amount) || 0) * 100) / 100;
        el.setAttribute('data-hk-price', String(rounded));
        el.setAttribute('data-hk-currency', code || 'INR');
        el.setAttribute('data-hk-decimals', '2');
        el.setAttribute('data-hk-original-display', formatMoney(rounded, sym));

        if (noConvert) {
            el.setAttribute('data-hk-no-convert', '1');
            el.textContent = formatMoney(amount, sym);
            return;
        }

        el.removeAttribute('data-hk-no-convert');
        if (window.hkCurrency && window.hkCurrency.refresh) {
            window.hkCurrency.refresh();
        } else {
            el.textContent = formatMoney(amount, sym);
        }
    }

    function syncLineFromSource(target, source) {
        if (!target || !source) return;
        target.setAttribute('data-hk-price', source.getAttribute('data-hk-price') || '0');
        target.setAttribute('data-hk-currency', source.getAttribute('data-hk-currency') || 'INR');
        var origDisplay = source.getAttribute('data-hk-original-display');
        if (origDisplay) {
            target.setAttribute('data-hk-original-display', origDisplay);
        }
        if (isNoConvert(source)) {
            target.setAttribute('data-hk-no-convert', '1');
            target.textContent = origDisplay || target.textContent;
        } else {
            target.removeAttribute('data-hk-no-convert');
        }
        target.classList.add('hk-price');
    }

    function cartUsesNativePrices() {
        var items = document.querySelectorAll('[id^="cart-item-total-"]');
        if (!items.length) return false;
        for (var i = 0; i < items.length; i++) {
            if (!isNoConvert(items[i])) return false;
        }
        return true;
    }

    function readAmount(el, displayCode, nativeOnly) {
        var amount = parseFloat(el.getAttribute('data-hk-price')) || 0;
        var fromCode = (el.getAttribute('data-hk-currency') || 'INR').toUpperCase();
        if (nativeOnly || isNoConvert(el)) {
            return roundNative(amount);
        }
        return toDisplayAmount(amount, fromCode, displayCode);
    }

    function parseTaxJson(raw) {
        if (!raw) return [];
        try {
            var parsed = JSON.parse(raw);
            return Array.isArray(parsed) ? parsed : [];
        } catch (e) {
            return [];
        }
    }

    function roundNative(amount) {
        if (window.HkGstTax && window.HkGstTax.roundNative) {
            return window.HkGstTax.roundNative(amount);
        }
        return Math.round((parseFloat(amount) || 0) * 100) / 100;
    }

    function toDisplayAmount(amount, fromCode, toCode) {
        if (window.HkGstTax && window.HkGstTax.toDisplayAmount) {
            return window.HkGstTax.toDisplayAmount(amount, fromCode, toCode);
        }
        var nativeRounded = roundNative(amount);
        if (!fromCode || !toCode || fromCode === toCode) {
            return nativeRounded;
        }
        return roundNative(convertForDisplay(nativeRounded, fromCode, toCode));
    }

    function parseTaxesConfig(raw) {
        if (!raw) return [];
        try {
            var parsed = JSON.parse(raw);
            return Array.isArray(parsed) ? parsed : [];
        } catch (e) {
            return [];
        }
    }

    function aggregateTaxes() {
        var taxMap = {};
        var preTaxSubtotal = 0;
        var taxedGrandTotal = 0;
        var hasTax = false;
        var firstItem = document.querySelector('[id^="cart-item-total-"]');
        var nativeOnly = cartUsesNativePrices();
        var displayCode = nativeOnly
            ? ((firstItem && firstItem.getAttribute('data-hk-currency')) || 'THB').toUpperCase()
            : getDisplayCurrency();

        document.querySelectorAll('[data-cart-item-id]').forEach(function (card) {
            var itemId = card.getAttribute('data-cart-item-id');
            var totalEl = document.getElementById('cart-item-total-' + itemId);
            var preTax = parseFloat(card.getAttribute('data-cart-pre-tax')) || 0;
            var itemCode = (totalEl && totalEl.getAttribute('data-hk-currency')) || 'INR';
            itemCode = itemCode.toUpperCase();
            var itemSym = card.getAttribute('data-cart-item-symbol') || '₹';
            var billingState = window.HkGstTax ? window.HkGstTax.getBillingState(card) : '';
            var sellerState = window.HkGstTax ? window.HkGstTax.getSellerState(card) : '';
            var useNativeItem = nativeOnly || (totalEl && isNoConvert(totalEl));

            var displayPreTax = useNativeItem
                ? roundNative(preTax)
                : toDisplayAmount(preTax, itemCode, displayCode);
            preTaxSubtotal += displayPreTax;

            var taxesConfig = parseTaxesConfig(card.getAttribute('data-cart-taxes-config'));
            var breakdown = [];
            var itemTaxNative = 0;

            if (billingState && window.HkGstTax && taxesConfig.length) {
                var taxResult = window.HkGstTax.calculateTaxes(
                    taxesConfig,
                    preTax,
                    billingState,
                    sellerState
                );
                breakdown = taxResult.breakdown || [];
                itemTaxNative = roundNative(taxResult.tax_amount || 0);
                card.setAttribute('data-cart-tax-json', JSON.stringify(breakdown));

                var itemTotalNative = roundNative(preTax + itemTaxNative);
                if (totalEl) {
                    applyPriceEl(totalEl, itemTotalNative, itemSym, itemCode, useNativeItem);
                }
                var activityTotal = card.querySelector('.cart-activity-item-total');
                if (activityTotal) {
                    applyPriceEl(activityTotal, itemTotalNative, itemSym, itemCode, useNativeItem);
                }
            } else {
                breakdown = parseTaxJson(card.getAttribute('data-cart-tax-json'));
                breakdown.forEach(function (line) {
                    itemTaxNative += roundNative(line.amount);
                });
            }

            var displayItemTax = 0;
            breakdown.forEach(function (line) {
                var pct = line.percentage;
                var pctLabel = (pct % 1 === 0) ? String(pct) : String(pct);
                var key = (line.name || 'Tax') + ' (' + pctLabel + '%)';
                var amt = parseFloat(line.amount) || 0;
                if (amt > 0) {
                    hasTax = true;
                    var displayAmt = useNativeItem
                        ? roundNative(amt)
                        : toDisplayAmount(amt, itemCode, displayCode);
                    taxMap[key] = (taxMap[key] || 0) + displayAmt;
                    displayItemTax += displayAmt;
                }
            });

            if (breakdown.length || (billingState && taxesConfig.length)) {
                taxedGrandTotal += displayPreTax + displayItemTax;
            } else if (totalEl) {
                taxedGrandTotal += readAmount(totalEl, useNativeItem ? itemCode : displayCode, useNativeItem);
            } else if (preTax > 0) {
                taxedGrandTotal += displayPreTax;
            }

            if (!breakdown.length && totalEl && preTax <= 0) {
                var fallback = readAmount(totalEl, displayCode, nativeOnly);
                preTaxSubtotal += fallback;
                taxedGrandTotal += fallback;
            }
        });

        return {
            taxMap: taxMap,
            preTaxSubtotal: preTaxSubtotal,
            taxedGrandTotal: taxedGrandTotal,
            hasTax: hasTax,
            displayCode: displayCode
        };
    }

    function renderTaxBlock(containerId, taxMap, sym, code, nativeOnly) {
        var container = document.getElementById(containerId);
        if (!container) return;

        var keys = Object.keys(taxMap);
        if (!keys.length) {
            container.classList.add('d-none');
            container.innerHTML = '';
            return;
        }

        container.classList.remove('d-none');
        container.innerHTML = '';

        // Compact (MakeMyTrip-style): collapse all taxes into a single line.
        // Hovering the line reveals each tax name and percentage.
        var taxTotal = keys.reduce(function (sum, key) {
            return sum + roundNative(taxMap[key]);
        }, 0);

        var tooltipText = keys.map(function (key) {
            return key + ': ' + formatMoney(taxMap[key], sym);
        }).join('\n');

        var row = document.createElement('div');
        row.className = 'cart-summary-line cart-summary-line--tax';
        row.setAttribute('title', tooltipText);

        var labelEl = document.createElement('span');
        labelEl.className = 'cart-summary-line__label';
        labelEl.textContent = 'Taxes & fees ';
        var infoIcon = document.createElement('i');
        infoIcon.className = 'bi bi-info-circle ms-1 cart-tax-info';
        labelEl.appendChild(infoIcon);

        var valueWrap = document.createElement('span');
        valueWrap.className = 'cart-summary-line__value';
        var priceEl = document.createElement('span');
        priceEl.className = 'hk-price d-inline';
        valueWrap.appendChild(priceEl);
        row.appendChild(labelEl);
        row.appendChild(valueWrap);
        container.appendChild(row);
        applyPriceEl(priceEl, taxTotal, sym, code, nativeOnly);
    }

    function getCartGrandTotal(nativeOnly) {
        var total = 0;
        document.querySelectorAll('[id^="cart-item-total-"]').forEach(function (el) {
            var displayCode = nativeOnly
                ? (el.getAttribute('data-hk-currency') || 'INR').toUpperCase()
                : getDisplayCurrency();
            total += readAmount(el, displayCode, nativeOnly);
        });
        return total;
    }

    function addBreakdownRow(parent, lineClass, label, amount, sym, code, nativeOnly, sourceEl) {
        var row = document.createElement('div');
        row.className = 'cart-summary-line cart-summary-line--' + lineClass;
        var labelEl = document.createElement('span');
        labelEl.className = 'cart-summary-line__label';
        labelEl.textContent = label;
        var valueWrap = document.createElement('span');
        valueWrap.className = 'cart-summary-line__value';
        row.appendChild(labelEl);
        row.appendChild(valueWrap);
        parent.appendChild(row);

        if (sourceEl) {
            var priceEl = document.createElement('span');
            priceEl.className = 'hk-price d-inline';
            valueWrap.appendChild(priceEl);
            var src = document.getElementById(sourceEl);
            if (src) {
                syncLineFromSource(priceEl, src);
            }
            return;
        }

        if (amount !== null && amount !== undefined) {
            var priceEl = document.createElement('span');
            priceEl.className = 'hk-price d-inline';
            valueWrap.appendChild(priceEl);
            applyPriceEl(priceEl, amount, sym, code, nativeOnly);
        }
    }

    function getCardAdminDiscount(card, useNative, displayCode) {
        var amt = parseFloat(card.getAttribute('data-cart-admin-discount')) || 0;
        if (amt <= 0) return 0;
        var itemCode = (card.getAttribute('data-cart-item-currency') || 'INR').toUpperCase();
        var itemId = card.getAttribute('data-cart-item-id');
        var totalEl = itemId ? document.getElementById('cart-item-total-' + itemId) : null;
        if (useNative || (totalEl && isNoConvert(totalEl))) {
            return amt;
        }
        return convertForDisplay(amt, itemCode, displayCode);
    }

    function getTotalAdminDiscount(nativeOnly, displayCode) {
        var total = 0;
        document.querySelectorAll('[data-cart-admin-discount]').forEach(function (card) {
            total += getCardAdminDiscount(card, nativeOnly, displayCode);
        });
        return total;
    }

    function getActivityServiceMode(picker) {
        var itemId = picker.getAttribute('data-item-id');
        var hidden = picker.querySelector('input[name="items[' + itemId + '][activity_service_mode]"]');
        if (hidden && hidden.type === 'hidden') {
            return hidden.value || 'sic';
        }
        var card = picker.closest('.card');
        var checked = card ? card.querySelector('input[name="items[' + itemId + '][activity_service_mode]"]:checked') : null;
        return checked ? checked.value : (hidden ? hidden.value : 'sic');
    }

    function readDomPrice(el, itemCurrency, displayCode, useNative) {
        if (!el) return 0;
        var amount = parseFloat(el.getAttribute('data-hk-price')) || 0;
        var fromCode = (el.getAttribute('data-hk-currency') || itemCurrency || 'INR').toUpperCase();
        if (useNative || isNoConvert(el)) {
            return amount;
        }
        return convertForDisplay(amount, fromCode, displayCode);
    }

    function getActivityVehicleLabel(picker) {
        var selInput = picker.querySelector('.cart-activity-vehicle-selection-input');
        if (selInput && selInput.value) {
            try {
                var sel = JSON.parse(selInput.value);
                var parts = [];
                Object.keys(sel).forEach(function (id) {
                    var cb = picker.querySelector('.cart-activity-vehicle-checkbox[value="' + id + '"]');
                    var name = cb ? (cb.closest('.cart-activity-vehicle-option')?.querySelector('strong')?.textContent.trim() || 'Car') : 'Car';
                    parts.push(sel[id] + ' × ' + name);
                });
                if (parts.length) return parts.join(', ');
            } catch (e) { /* ignore */ }
        }
        return 'Car';
    }

    function getActivityQuoteAmounts(picker, itemCurrency, displayCode, useNative) {
        var persons = parseInt(picker.getAttribute('data-persons'), 10) || 1;
        var infants = parseInt(picker.getAttribute('data-infants'), 10) || 0;
        persons = Math.max(1, persons - infants);
        var mode = getActivityServiceMode(picker);
        var panel = picker.querySelector('.cart-activity-routes-panel[data-mode="' + mode + '"]');
        var routeRadio = panel ? (panel.querySelector('.cart-activity-route-radio:checked') || panel.querySelector('.cart-activity-route-radio')) : null;
        var unitPrice = 0;

        if (routeRadio) {
            var priceLabel = routeRadio.closest('.cart-activity-route-option')?.querySelector('.cart-activity-route-price-label');
            unitPrice = readDomPrice(priceLabel, itemCurrency, displayCode, useNative);
            if (!unitPrice) {
                unitPrice = parseFloat(routeRadio.getAttribute('data-price')) || 0;
                if (!useNative) {
                    unitPrice = convertForDisplay(unitPrice, itemCurrency, displayCode);
                }
            }
        }

        var vehicleSurcharge = 0;
        picker.querySelectorAll('.cart-activity-vehicle-checkbox:checked').forEach(function (cb) {
            var col = cb.closest('.cart-activity-vehicle-col');
            if (col && col.style.display === 'none') return;
            var priceEl = cb.closest('.cart-activity-vehicle-option')?.querySelector('.cart-activity-vehicle-price');
            if (priceEl && !priceEl.classList.contains('d-none')) {
                vehicleSurcharge += readDomPrice(priceEl, itemCurrency, displayCode, useNative);
            }
        });

        return { routeBase: unitPrice * persons, vehicleSurcharge: vehicleSurcharge };
    }

    function renderActivityBreakdown(group, card, picker, itemCurrency, displaySym, displayCode, useNative) {
        var persons = parseInt(picker.getAttribute('data-persons'), 10) || 1;
        var infants = parseInt(picker.getAttribute('data-infants'), 10) || 0;
        persons = Math.max(1, persons - infants);
        var mode = getActivityServiceMode(picker);
        var panel = picker.querySelector('.cart-activity-routes-panel[data-mode="' + mode + '"]');
        var routeRadio = panel ? (panel.querySelector('.cart-activity-route-radio:checked') || panel.querySelector('.cart-activity-route-radio')) : null;

        // Per-person quoted unit price (this already bakes in any selected add-on spots).
        var unitPrice = 0;
        var routeName = 'Route';
        if (routeRadio) {
            var routeOption = routeRadio.closest('.cart-activity-route-option');
            routeName = (routeOption && routeOption.querySelector('strong')) ? routeOption.querySelector('strong').textContent.trim() : 'Route';
            var priceLabel = routeOption ? routeOption.querySelector('.cart-activity-route-price-label') : null;
            unitPrice = readDomPrice(priceLabel, itemCurrency, displayCode, useNative);
            if (!unitPrice) {
                unitPrice = parseFloat(routeRadio.getAttribute('data-price')) || 0;
                if (!useNative) unitPrice = convertForDisplay(unitPrice, itemCurrency, displayCode);
            }
        }

        // Split the unit price into route + add-on portions using their raw ratios,
        // so the displayed rows always sum back to the route subtotal.
        var rawRoute = routeRadio ? (parseFloat(routeRadio.getAttribute('data-base-price')) || 0) : 0;
        var selectedSpots = [];
        picker.querySelectorAll('.cart-activity-spot-cb:checked').forEach(function (cb) {
            var option = cb.closest('.cart-activity-spot-option');
            var name = (option && option.querySelector('strong')) ? option.querySelector('strong').textContent.trim() : (cb.value || 'Add-on');
            selectedSpots.push({ name: name, raw: parseFloat(cb.getAttribute('data-price')) || 0 });
        });
        var rawAddons = selectedSpots.reduce(function (s, sp) { return s + sp.raw; }, 0);
        var rawBase = rawRoute + rawAddons;

        var routePortion = unitPrice;
        if (rawBase > 0 && rawAddons > 0) {
            routePortion = unitPrice * (rawRoute / rawBase);
        }

        // Route + selected cars as one combined line
        var vehicleNames = [];
        var vehicleTotal = 0;
        picker.querySelectorAll('.cart-activity-vehicle-checkbox:checked').forEach(function (cb) {
            var col = cb.closest('.cart-activity-vehicle-col');
            if (col && col.style.display === 'none') return;
            var option = cb.closest('.cart-activity-vehicle-option');
            var name = (option && option.querySelector('strong')) ? option.querySelector('strong').textContent.trim() : 'Car';
            var priceEl = option ? option.querySelector('.cart-activity-vehicle-price') : null;
            var price = (priceEl && !priceEl.classList.contains('d-none')) ? readDomPrice(priceEl, itemCurrency, displayCode, useNative) : 0;
            vehicleNames.push(name);
            vehicleTotal += price > 0 ? price : 0;
        });

        var routeAmount = routePortion * persons;
        // Sale prices already include route HKD; show pre-discount amount here so
        // "item − HKD = subtotal" reads correctly in the order summary.
        var hkd = getCardAdminDiscount(card, useNative, displayCode);
        var combinedLabel = 'Route: ' + routeName;
        if (persons > 1) combinedLabel += ' (× ' + persons + ')';
        if (vehicleNames.length) combinedLabel += ' + ' + vehicleNames.join(', ');
        addBreakdownRow(group, 'detail', combinedLabel, routeAmount + vehicleTotal + hkd, displaySym, displayCode, useNative);

        // Add-on spots
        selectedSpots.forEach(function (sp) {
            var portion = (rawBase > 0) ? unitPrice * (sp.raw / rawBase) * persons : 0;
            addBreakdownRow(group, 'detail', 'Add-on: ' + sp.name, portion > 0 ? portion : null, displaySym, displayCode, useNative);
        });
    }

    function renderSidebarBreakdown(nativeOnly, sym, code) {
        var container = document.getElementById('cart-sidebar-items');
        if (!container) return;

        container.innerHTML = '';

        document.querySelectorAll('[data-cart-item-id]').forEach(function (card) {
            var itemId = card.getAttribute('data-cart-item-id');
            var itemCurrency = (card.getAttribute('data-cart-item-currency') || 'INR').toUpperCase();
            var itemSymbol = card.getAttribute('data-cart-item-symbol') || '₹';
            var title = card.querySelector('h5') ? card.querySelector('h5').textContent.trim() : 'Item';
            var group = document.createElement('div');
            group.className = 'cart-summary-item-group';
            group.setAttribute('data-sidebar-item-id', itemId);

            var totalEl = document.getElementById('cart-item-total-' + itemId);
            var useNative = nativeOnly || (totalEl && isNoConvert(totalEl));
            var displaySym = useNative ? itemSymbol : sym;
            var displayCode = useNative ? itemCurrency : code;

            function convertAmt(amount) {
                if (!useNative) {
                    return convertForDisplay(amount, itemCurrency, code);
                }
                return amount;
            }

            // Item title heading
            var heading = document.createElement('div');
            heading.className = 'cart-summary-item-title';
            heading.textContent = title;
            group.appendChild(heading);

            var picker = card.querySelector('.cart-activity-picker');
            var itemType = card.getAttribute('data-cart-item-type') || '';

            var cardHkd = getCardAdminDiscount(card, useNative, displayCode);

            if (picker) {
                renderActivityBreakdown(group, card, picker, itemCurrency, displaySym, displayCode, useNative);
            } else if (itemType === 'transfer') {
                var transferBase = parseFloat(card.getAttribute('data-transfer-base-price')) || 0;
                var transferHkdApplied = false;
                if (transferBase > 0) {
                    addBreakdownRow(group, 'detail', 'Route cost', convertAmt(transferBase) + cardHkd, displaySym, displayCode, useNative);
                    transferHkdApplied = true;
                }
                var transferLines = [];
                try {
                    transferLines = JSON.parse(card.getAttribute('data-transfer-price-lines') || '[]');
                } catch (e) { /* ignore */ }
                transferLines.forEach(function (line, idx) {
                    var amt = parseFloat(line.amount) || 0;
                    var showAmt = amt > 0 ? convertAmt(amt) : null;
                    if (showAmt !== null && !transferHkdApplied && idx === 0) {
                        showAmt += cardHkd;
                        transferHkdApplied = true;
                    }
                    addBreakdownRow(group, 'detail', line.label || 'Vehicle', showAmt, displaySym, displayCode, useNative);
                });
                if (transferBase <= 0 && transferLines.length === 0) {
                    var transferPreTax = parseFloat(card.getAttribute('data-cart-pre-tax')) || 0;
                    if (transferPreTax > 0) {
                        addBreakdownRow(group, 'detail', 'Route cost', convertAmt(transferPreTax) + cardHkd, displaySym, displayCode, useNative);
                    }
                }
            } else {
                var preTax = parseFloat(card.getAttribute('data-cart-pre-tax')) || 0;
                addBreakdownRow(group, 'detail', 'Package cost', preTax > 0 ? convertAmt(preTax) + cardHkd : null, displaySym, displayCode, useNative);
            }

            container.appendChild(group);
        });
    }

    function toggleRow(id, show) {
        var el = document.getElementById(id);
        if (!el) return;
        el.classList.toggle('d-none', !show);
    }

    var couponCode = "";
    var couponDiscountPercent = 0;
    var couponFlatDiscount = 0;
    var couponDiscountAmount = 0;

    function getCsrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function resetCouponState() {
        couponCode = "";
        couponDiscountPercent = 0;
        couponFlatDiscount = 0;
        couponDiscountAmount = 0;
    }

    function applyCouponResult(coupon, msgEl) {
        couponCode = coupon.code || "";
        // Prefer type/value for live recalculation against the displayed grand total.
        // Server discount_amount is in the cart's native currency and must not be
        // treated as the active display currency (e.g. THB amount shown as ₹).
        couponDiscountAmount = 0;
        if (coupon.type === 'percent') {
            couponDiscountPercent = parseFloat(coupon.value) || 0;
            couponFlatDiscount = 0;
            if (msgEl) {
                msgEl.className = "small mt-2 text-success";
                msgEl.textContent = "Coupon '" + couponCode + "' applied! (" + couponDiscountPercent + "% off)";
                msgEl.classList.remove('d-none');
            }
        } else {
            // Flat coupons are configured in INR in admin.
            couponFlatDiscount = parseFloat(coupon.value) || 0;
            couponDiscountPercent = 0;
            if (msgEl) {
                msgEl.className = "small mt-2 text-success";
                msgEl.textContent = "Coupon '" + couponCode + "' applied! (Flat ₹ " + couponFlatDiscount + " off)";
                msgEl.classList.remove('d-none');
            }
        }
    }

    function refreshCartTotals() {
        var cfg = window.CART_POINTS || {};
        var nativeOnly = cartUsesNativePrices();
        var sym = getSymbol(nativeOnly ? ((document.querySelector('[id^="cart-item-total-"]') || {}).getAttribute('data-hk-currency') || 'THB') : getDisplayCurrency());
        var code = nativeOnly
            ? ((document.querySelector('[id^="cart-item-total-"]') || {}).getAttribute('data-hk-currency') || 'THB').toUpperCase()
            : getDisplayCurrency();
        var taxData = aggregateTaxes();
        var taxTotal = Object.keys(taxData.taxMap).reduce(function (sum, key) {
            return sum + roundNative(taxData.taxMap[key]);
        }, 0);
        var hasTax = taxData.hasTax && taxTotal > 0.009;
        var grandTotal = (taxData.taxedGrandTotal > 0)
            ? taxData.taxedGrandTotal
            : getCartGrandTotal(nativeOnly);

        renderSidebarBreakdown(nativeOnly, sym, code);

        if (window.hkCurrency && window.hkCurrency.refresh) {
            window.hkCurrency.refresh();
        }

        var hkdTotal = getTotalAdminDiscount(nativeOnly, code);
        toggleRow('cart-sidebar-hkd-row', hkdTotal > 0);
        if (hkdTotal > 0) {
            applyPriceEl(document.getElementById('cart-sidebar-hkd'), hkdTotal, sym, code, nativeOnly);
        }

        var subtotalEl = document.getElementById('cart-sidebar-subtotal');
        if (subtotalEl) {
            applyPriceEl(subtotalEl, taxData.preTaxSubtotal, sym, code, nativeOnly);
        }

        var taxHeading = document.getElementById('cart-sidebar-tax-heading');
        if (taxHeading) taxHeading.classList.add('d-none');
        renderTaxBlock('cart-sidebar-tax-lines', taxData.taxMap, sym, code, nativeOnly);

        var includedSidebar = document.getElementById('cart-sidebar-tax-included-note');
        var showIncluded = cfg.transfersOnly && !hasTax;
        if (includedSidebar) includedSidebar.classList.toggle('d-none', !showIncluded);

        // Coupon calculation — always derive from type/value against the same
        // grandTotal currency the sidebar is using (native or display).
        var couponDiscount = 0;
        if (couponDiscountPercent > 0) {
            couponDiscount = roundNative(grandTotal * (couponDiscountPercent / 100));
        } else if (couponFlatDiscount > 0) {
            var flatTargetCode = nativeOnly ? code : getDisplayCurrency();
            couponDiscount = roundNative(convertForDisplay(couponFlatDiscount, 'INR', flatTargetCode));
        } else if (couponDiscountAmount > 0) {
            couponDiscount = roundNative(couponDiscountAmount);
        }
        couponDiscount = Math.min(couponDiscount, grandTotal);

        var pointsDiscount = 0;
        var redeemCb = document.getElementById('redeem-points');
        var redeemChecked = redeemCb && redeemCb.checked;

        if (cfg.enabled && redeemChecked && grandTotal > 0) {
            var maxDiscount = cfg.points * cfg.pointsValue;
            var maxAllowedDiscount = Math.max(0, grandTotal - couponDiscount);
            pointsDiscount = Math.min(maxDiscount, maxAllowedDiscount);
        }

        var totalDiscount = couponDiscount + pointsDiscount;
        toggleRow('cart-sidebar-discount-row', totalDiscount > 0);
        if (totalDiscount > 0) {
            applyPriceEl(document.getElementById('cart-sidebar-discount'), totalDiscount, sym, code, nativeOnly);
        }

        var finalTotal = Math.max(0, roundNative(grandTotal - couponDiscount - pointsDiscount));

        applyPriceEl(document.getElementById('cart-order-total'), finalTotal, sym, code, nativeOnly);
        applyPriceEl(document.getElementById('cart-order-total-top'), finalTotal, sym, code, nativeOnly);

        var maxSaveEl = document.getElementById('cart-points-max-save');
        if (maxSaveEl && cfg.enabled) {
            var potentialSave = Math.min(cfg.points * cfg.pointsValue, grandTotal - couponDiscount);
            applyPriceEl(maxSaveEl, potentialSave, sym, code, nativeOnly);
        }
    }

    window.refreshCartTotals = refreshCartTotals;

    document.addEventListener('DOMContentLoaded', function () {
        var redeemCb = document.getElementById('redeem-points');
        if (redeemCb) {
            redeemCb.addEventListener('change', refreshCartTotals);
        }

        var applyCouponBtn = document.getElementById('apply-coupon-btn');
        var couponInput = document.getElementById('coupon-code-input');
        var couponMsg = document.getElementById('coupon-message');

        if (applyCouponBtn && couponInput) {
            applyCouponBtn.addEventListener('click', function () {
                var val = couponInput.value.trim().toUpperCase();
                if (!val) {
                    resetCouponState();
                    if (couponMsg) {
                        couponMsg.className = "small mt-2 text-danger";
                        couponMsg.textContent = "Please enter a coupon code.";
                        couponMsg.classList.remove('d-none');
                    }
                    refreshCartTotals();
                    return;
                }

                var cfg = window.CART_POINTS || {};
                var url = cfg.validateCouponUrl || '/cart/validate-coupon';
                applyCouponBtn.disabled = true;

                fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': getCsrfToken()
                    },
                    body: JSON.stringify({ code: val })
                })
                    .then(function (res) { return res.json().then(function (data) { return { ok: res.ok, data: data }; }); })
                    .then(function (result) {
                        applyCouponBtn.disabled = false;
                        if (result.ok && result.data && result.data.success && result.data.coupon) {
                            couponInput.value = result.data.coupon.code;
                            applyCouponResult(result.data.coupon, couponMsg);
                        } else {
                            resetCouponState();
                            if (couponMsg) {
                                couponMsg.className = "small mt-2 text-danger";
                                couponMsg.textContent = (result.data && result.data.message) ? result.data.message : 'Invalid coupon code.';
                                couponMsg.classList.remove('d-none');
                            }
                        }
                        refreshCartTotals();
                    })
                    .catch(function () {
                        applyCouponBtn.disabled = false;
                        resetCouponState();
                        if (couponMsg) {
                            couponMsg.className = "small mt-2 text-danger";
                            couponMsg.textContent = 'Could not validate coupon. Please try again.';
                            couponMsg.classList.remove('d-none');
                        }
                        refreshCartTotals();
                    });
            });
        }

        document.querySelectorAll('.js-billing-state').forEach(function (select) {
            select.addEventListener('change', function () {
                if (window.refreshAllCartActivityQuotes) {
                    window.refreshAllCartActivityQuotes(refreshCartTotals);
                } else {
                    refreshCartTotals();
                }
            });
        });

        // Always refresh once so any pre-selected billing state is applied.
        if (window.refreshAllCartActivityQuotes) {
            window.refreshAllCartActivityQuotes(refreshCartTotals);
        } else {
            refreshCartTotals();
        }
    });
})();
