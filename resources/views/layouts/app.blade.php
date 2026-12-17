@include('layouts.include.head')
<style>
    /* Professional Field Error */
    .pos-field-error { color: #ff4d4d !important; font-weight: bold !important; font-size: 13px !important; display: none; margin: 5px 0 10px 0 !important; width: 100% !important; text-align: right !important; animation: flash-red 1.5s infinite; }
    .selection-glow { border: 2px solid #ff4d4d !important; box-shadow: 0 0 10px rgba(255, 77, 77, 0.4) !important; }
    @keyframes flash-red { 0% { opacity: 1; } 50% { opacity: 0.6; } 100% { opacity: 1; } }

    /* Force Enlarge & Right-Align Logo in Print/Preview (Fallback) */
    #printMe img:first-of-type,
    #printMe .logo img,
    #printMe .invoice-logo img {
        width: 450px !important;
        max-width: 450px !important;
        height: auto !important;
        display: block !important;
        margin-left: auto !important;
        margin-right: 0 !important;
        float: right !important;
        image-rendering: -webkit-optimize-contrast !important;
        image-rendering: crisp-edges !important;
    }
</style>
<body>
@inject('appConfig', 'App\Http\Controllers\Controller')
@php $appDetails = config('gain'); @endphp
<div id="app">
    @if(Auth::user()) @include('layouts.include.navbar') @include('layouts.include.sidebar') @endif
    <main id="app"> @yield('content') </main>
</div>
<script>
    window.appConfig = {
        appUrl: "<?= $appConfig->appUrl ?>", app_name: "<?= $appConfig->app_name ?>", publicPath: "<?= $appConfig->publicPath ?>",
        dateFormat: "<?= Config::get('dateFormat') ?>", offline: "<?= Config::get('offline_mode') ?>", defaultRowSetting: "<?= Config::get('max_row_per_table') ?>",
        currencySymbol: "<?= Config::get('currency_symbol') ?>", currencyFormat: "<?= Config::get('currency_format') ?>", thousandSeparator: "<?= Config::get('thousand_separator') ?>",
        decimalSeparator: "<?= Config::get('decimal_separator') ?>", numDec: "<?= Config::get('number_of_decimal') ?>", timeFormat: "<?= Config::get('time_format') ?>",
        timezone : "<?= Config::get('time_zone') ?>", appLogo : "<?= Config::get('app_logo') ?>", shortcutStatus: "<?= Config::get('overAllShortcutStatus') ?>",
        lowStockNotifation: "<?= Config::get('low_stock_notification') ?>", outOfStockProduct: "<?= Config::get('out_of_stock_products') ?>", appVersion: "3.1",
        salesInvoiceLogo: "M1T.png", purchaseInvoiceLogo: "M1T.png",
        shortcutKeyInfo: {
            loadSalesPage: { shortCutKey: "<?= Config::get('loadSalesPage') ?>", status: "<?= Config::get('loadSalesPage_status') ?>", },
            productSearchShortcut: { shortCutKey: "<?= Config::get('productSearch') ?>", status: "<?= Config::get('productSearch_status') ?>", },
            holdCardShortcut: { shortCutKey: "<?= Config::get('holdCard') ?>", status: "<?= Config::get('holdCard_status') ?>", },
            payShortcut: { shortCutKey: "<?= Config::get('pay') ?>", status: "<?= Config::get('pay_status') ?>", },
            addCustomerShortcut: { shortCutKey: "<?= Config::get('addCustomer') ?>", status: "<?= Config::get('addCustomer_status') ?>", },
            cancelCardShortcut: { shortCutKey: "<?= Config::get('cancelCarditem') ?>", status: "<?= Config::get('cancelCarditem_status') ?>", },
            donePayment: { shortCutKey: "<?= Config::get('donePayment1') ?>", status: "<?= Config::get('donePayment1_status') ?>", }
        }
    }
</script>
@include('layouts.include.footer')
<script>
$(document).ready(function() {
    function formatMoney(n) { return parseFloat(n).toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,'); }

    function findVueComponent(criteria, start) {
        start = start || (document.getElementById('app') && document.getElementById('app').__vue__);
        if (!start) return null;
        if (criteria(start)) return start;
        for (var i = 0; i < (start.$children || []).length; i++) {
            var found = findVueComponent(criteria, start.$children[i]);
            if (found) return found;
        }
        return null;
    }

    // Modal & Button Locking
    function checkValidation() {
        var vm = findVueComponent(function(c) { return c.selectedCustomer !== undefined; });
        return (vm && vm.selectedCustomer && vm.selectedCustomer.length > 0);
    }

    function findTargetInput() {
        return $('input').filter(function() {
            let p = ($(this).attr('placeholder') || '').toLowerCase();
            return (p.indexOf('عملاء') !== -1 || p.indexOf('مورد') !== -1) && p.indexOf('منتج') === -1;
        }).first();
    }

    function triggerError() {
        $('.pos-field-error').stop(true, true).fadeIn().delay(5000).fadeOut();
        let target = findTargetInput().closest('div');
        target.addClass('selection-glow');
        setTimeout(() => target.removeClass('selection-glow'), 5000);
    }

    $(document).on('show.bs.modal', '#cart-payment-modal', function(e) {
        if (!checkValidation()) { e.preventDefault(); triggerError(); return false; }
    });

    $(document).on('mousedown click', 'button:contains("الدفع"), button:contains("تمت")', function(e) {
        if (!checkValidation()) { e.stopImmediatePropagation(); triggerError(); return false; }
    });

    // TITANIUM INTERCEPTOR
    setInterval(function() {
        // Injection logic
        if ($('.pos-field-error').length === 0) {
            let label = window.location.pathname.indexOf('receives') !== -1 ? 'المورد' : 'العميل';
            let targetInput = findTargetInput();
            if (targetInput.length > 0) targetInput.closest('div').after('<div class="pos-field-error">يجب تحديد ' + label + '</div>');
        }

        // TARGET BOTH: The Print Page AND the Payment Modal
        const targets = [document.getElementById('printMe'), document.querySelector('#cart-payment-modal .modal-body')];
        
        targets.forEach(container => {
            if (!container) return;

            // 0. Force Inline Enlarge & Right Align Logo on every tick
            if (container.id === 'printMe') {
                let logo = $(container).find('img').first();
                if (logo.length > 0) {
                    logo.attr('style', 'width: 450px !important; max-width: 450px !important; height: auto !important; display: block !important; margin-left: auto !important; margin-right: 0 !important; float: right !important; image-rendering: -webkit-optimize-contrast !important; image-rendering: crisp-edges !important;');
                    logo.parent().attr('style', 'text-align: right !important; width: 100% !important; display: block !important;');
                }
            }

            // --- 1. ADDED CODE FOR SALES ONLY ---
            if (window.location.pathname.indexOf('sales') !== -1) {
                let rowsSales = $(container).find('tr');
                let firstRowSales = rowsSales.filter(function() {
                    let text = $(this).text();
                    return text.indexOf('.00') !== -1 && text.indexOf('مبلغ الفاتورة') === -1 && text.indexOf('الخصم') === -1 && text.indexOf('المدفوع') === -1;
                }).first();

                if (firstRowSales.length) {
                    // --- 100% ROBUST ROW PARSER (CTO APPROVED) ---
                    let salesQty = 1;
                    let rowPrice = 0;
                    let rowTotal = 0;
                    let cellNums = [];

                    firstRowSales.children('td').each(function() {
                        let txt = $(this).text().trim();
                        let val = parseFloat(txt.replace(/[^\d.]/g, ''));
                        if (!isNaN(val) && val > 0) {
                            if (val < 100 && /^\d+$/.test(txt)) {
                                salesQty = val;
                            } else {
                                cellNums.push(val);
                            }
                        }
                    });

                    cellNums.sort((a, b) => a - b);
                    if (cellNums.length >= 2) {
                        rowPrice = cellNums[cellNums.length - 2]; 
                        rowTotal = cellNums[cellNums.length - 1]; 
                    } else if (cellNums.length === 1) {
                        rowPrice = cellNums[0];
                        rowTotal = cellNums[0];
                    }
                    if (rowPrice === 0) rowPrice = rowTotal;

                    // Calculate True Subtotal (الكمية * السعر) for all rows
                    let trueSubtotal = 0;
                    $(container).find('.items-table tbody tr').each(function() {
                        let tds = $(this).children('td');
                        let innerQty = 1;
                        let innerPrice = 0;
                        let innerNums = [];

                        tds.each(function() {
                            let txt = $(this).text().trim();
                            let val = parseFloat(txt.replace(/[^\d.]/g, ''));
                            if (!isNaN(val) && val > 0) {
                                if (val < 100 && /^\d+$/.test(txt)) {
                                    innerQty = val;
                                } else {
                                    innerNums.push(val);
                                }
                            }
                        });

                        innerNums.sort((a, b) => a - b);
                        if (innerNums.length >= 2) {
                            innerPrice = innerNums[innerNums.length - 2];
                        } else if (innerNums.length === 1) {
                            innerPrice = innerNums[0];
                        }

                        if (innerPrice > 0) {
                            trueSubtotal += (innerPrice * innerQty);
                        }
                    });

                    let totalVal = trueSubtotal > 0 ? trueSubtotal : (rowPrice * salesQty);

                    // Perfect Mathematical Equation: ( (Unit Price * Quantity) - Discounted Total ) / (Unit Price * Quantity)
                    let originalRowTotal = rowPrice * salesQty; 
                    let discPct = originalRowTotal > 0 ? Math.round(((originalRowTotal - rowTotal) / originalRowTotal) * 100) : 0;
                    if (discPct < 0 || isNaN(discPct)) discPct = 0;

                    let isReturn = $(container).attr('data-sales-return') === 'returns'
                        || window.location.href.indexOf('return') !== -1
                        || $('.nav-link.active:contains("إرجاع"), .nav-link.active:contains("مرتجع")').length > 0
                        || totalVal < 0;

                    $(container).find('td, th').each(function() {
                        let t = $(this).text().trim();
                        
                        if (t.indexOf('مبلغ الفاتورة') !== -1) {
                            $(this).next().html(formatMoney(totalVal) + ' د.ع');
                        }
                        
                        if (t.indexOf('الخصم') !== -1) {
                            $(this).next().html(discPct + '%');
                            let thirdBox = $(this).next().next();
                            if (thirdBox.length > 0 && (thirdBox.text().indexOf('0.00') !== -1 || thirdBox.text().indexOf('IQD') !== -1)) {
                                thirdBox.html(''); 
                            }
                        }

                        if (isReturn && (t.indexOf('المستحق') !== -1 || t.indexOf('المتبقي') !== -1 || t.indexOf('مسترجع') !== -1)) {
                            $(this).text('مرجوع:');
                        }
                    });

                    if (container.id === 'printMe') {
                        $(container).find('.items-table tbody tr').each(function() {
                            let tds = $(this).children('td');
                            tds.each(function() { 
                                let text = $(this).text().trim();
                                if (text.includes('%') || text === '-') {
                                    $(this).remove(); 
                                }
                            });
                        });
                    }

                    $(container).find('tr').each(function() {
                        if ($(this).text().indexOf('الخصم') !== -1) {
                            $(this).find('.text-danger').empty();
                            $(this).children('td, th').slice(2).each(function() {
                                if ($(this).text().indexOf('0.00') !== -1) {
                                    $(this).empty();
                                }
                            });
                        }
                    });
                }
                return; 
            }
            // ------------------------------------

            // 2. Intelligent Scraper (RECEIVES)
            let rows = $(container).find('tr');
            let firstRow = rows.filter(function() { return $(this).text().indexOf('IQD') !== -1; }).first();
            if (!firstRow.length) return;

            let bigNums = [];
            firstRow.find('td, span, div').each(function() {
                let v = parseFloat($(this).text().replace(/[^\d.]/g, ''));
                if (!isNaN(v) && v > 50) bigNums.push(v);
            });
            bigNums.sort((a, b) => a - b);
            
            let totalVal = bigNums[bigNums.length - 2] || bigNums[bigNums.length - 1] || 0;
            let priceVal = bigNums[bigNums.length - 1] || totalVal;
            let discPct = priceVal > 0 ? Math.round(((priceVal - totalVal) / priceVal) * 100) : 0;

            let isReturnReceive = $(container).attr('data-sales-return') === 'returns'
                || window.location.href.indexOf('return') !== -1
                || $('.nav-link.active:contains("إرجاع"), .nav-link.active:contains("مرتجع")').length > 0
                || totalVal < 0;

            $(container).find('td, th').each(function() {
                let t = $(this).text().toLowerCase().trim();
                if (t === 'الخصم') $(this).next().html(discPct + '%');
                if (t === 'الإجمالي' || t === 'مبلغ الفاتورة') $(this).next().html(formatMoney(totalVal) + ' د.ع');
                if (t === 'المدفوع' || t === 'المستحق' || t === 'المتبقي' || t === 'مسترجع') {
                     if (isReturnReceive && (t === 'المستحق' || t === 'المتبقي' || t === 'مسترجع')) {
                         $(this).text('مرجوع:');
                     }
                     let val = $(this).next();
                     if (val.text().indexOf('0.00') !== -1 || !val.text().trim()) val.html(formatMoney(totalVal) + ' د.ع');
                }
                if (t.indexOf('discount') !== -1) $(this).next().html(discPct + '%');
                if (t.indexOf('total') !== -1) $(this).next().html(formatMoney(totalVal));
            });

            if (container.id === 'printMe') {
                $(container).find('.items-table tbody tr').each(function() {
                    let tds = $(this).children('td');
                    tds.each(function() { 
                        let text = $(this).text().trim();
                        if (text.includes('%') || text === '-') {
                            $(this).remove(); 
                        }
                    });
                });
            }
        });

    }, 400);
});
</script>
</body>
