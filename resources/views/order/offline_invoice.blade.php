<!DOCTYPE html>
<html lang="en">
<head>
    <title>Offline Invoice (80mm) • {{ $restaurant->name ?? 'Bill&Bite POS' }}</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @include('includes.style')

    @php
        $isAdminPrefix = request()->is('admin/*');
        $rapidBillBackUrl = $isAdminPrefix ? url('admin/rapid-bill') : route('rapid.bill');
        $swScopePath = $isAdminPrefix ? (parse_url(url('admin/rapid-bill'), PHP_URL_PATH) ?: '/admin/rapid-bill') : (parse_url(route('rapid.bill'), PHP_URL_PATH) ?: '/rapid-bill');
    @endphp

    <style>
        @page {
            size: 80mm auto;
            margin: 0;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background-color: #f1f5f9;
            color: #1e293b;
            -webkit-font-smoothing: antialiased;
        }

        .inv-page-wrap {
            max-width: 760px;
            margin: 0 auto;
            padding: 20px 14px 48px;
        }

        .inv-topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 16px;
        }

        .inv-top-title {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }

        .inv-order-badge {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: #ffffff;
            font-size: 0.98rem;
            font-weight: 800;
            padding: 6px 15px;
            border-radius: 30px;
            display: inline-flex;
            align-items: center;
            gap: 7px;
        }

        .inv-sync-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 0.76rem;
            font-weight: 700;
            border: 1.5px solid #fde68a;
            background: #fffbeb;
            color: #b45309;
        }
        .inv-sync-pill.is-synced { border-color: #a7f3d0; background: #ecfdf5; color: #047857; }
        .inv-sync-pill.is-syncing { border-color: #bfdbfe; background: #eff6ff; color: #1d4ed8; }
        .inv-sync-pill.is-failed { border-color: #fecaca; background: #fef2f2; color: #b91c1c; }

        .inv-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn-inv-slate {
            background: #1e293b;
            color: #ffffff !important;
            border: none;
            padding: 9px 18px;
            border-radius: 30px;
            font-weight: 700;
            font-size: 0.84rem;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-inv-slate:hover { background: #0f172a; color: #ffffff !important; }

        .btn-inv-green {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: #ffffff !important;
            border: none;
            padding: 9px 18px;
            border-radius: 30px;
            font-weight: 700;
            font-size: 0.84rem;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-inv-green:hover { opacity: 0.94; color: #ffffff !important; }

        .btn-inv-outline {
            background: #ffffff;
            color: #1e293b !important;
            border: 1.5px solid #cbd5e1;
            padding: 8px 15px;
            border-radius: 30px;
            font-weight: 700;
            font-size: 0.84rem;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-inv-outline:hover { border-color: #ff5e14; color: #ff5e14 !important; }

        .offline-sync-banner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
            padding: 10px 15px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 0.83rem;
            font-weight: 600;
            background: #fffbeb;
            border: 1.5px solid #fde68a;
            color: #92400e;
        }
        .offline-sync-banner.is-synced {
            background: #ecfdf5;
            border-color: #a7f3d0;
            color: #065f46;
        }

        /* ======================================================
           EXACT 80MM THERMAL RECEIPT VIEW (matches receipt.blade.php)
           ====================================================== */
        .receipt-stage {
            display: flex;
            justify-content: center;
            padding: 6px 0 20px;
        }

        .receipt-paper-80mm {
            width: 80mm;
            max-width: 80mm;
            background: #ffffff;
            color: #000000;
            font-family: 'Courier New', Courier, monospace;
            font-size: 11px;
            padding: 8px 7px 12px;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.12);
            box-sizing: border-box;
        }

        .receipt-paper-80mm * {
            box-sizing: border-box;
        }

        .receipt-paper-80mm .r-center { text-align: center; }
        .receipt-paper-80mm .r-right { text-align: right; }
        .receipt-paper-80mm .r-line { border-bottom: 1px dashed #aaa; margin: 5px 0; }
        .receipt-paper-80mm .r-line-dotted { border-bottom: 1px dotted #ccc; margin: 4px 0; }
        .receipt-paper-80mm .restaurant-name { font-size: 14px; font-weight: bold; margin-bottom: 3px; color: #000; }
        .receipt-paper-80mm .restaurant-details { font-size: 9px; color: #555; margin-bottom: 5px; line-height: 1.3; }
        .receipt-paper-80mm .info-row { display: flex; justify-content: space-between; margin: 3px 0; font-size: 10px; gap: 6px; }
        .receipt-paper-80mm .info-label { font-weight: bold; white-space: nowrap; }

        .receipt-paper-80mm .items-table { width: 100%; border-collapse: collapse; margin: 5px 0; }
        .receipt-paper-80mm .items-table th {
            text-align: left;
            font-size: 10px;
            padding: 4px 0;
            border-bottom: 1px solid #000;
            color: #000;
        }
        .receipt-paper-80mm .items-table th.r-right { text-align: right; }
        .receipt-paper-80mm .items-table td { padding: 3px 0; vertical-align: top; font-size: 10px; color: #000; }
        .receipt-paper-80mm .item-name { font-size: 10px; word-break: break-word; max-width: 130px; }
        .receipt-paper-80mm .item-discount { font-size: 8px; color: #27ae60; }

        .receipt-paper-80mm .totals-table { width: 100%; border-collapse: collapse; margin: 6px 0; }
        .receipt-paper-80mm .totals-table td { padding: 3px 0; font-size: 11px; color: #000; }
        .receipt-paper-80mm .totals-table td:last-child { text-align: right; }
        .receipt-paper-80mm .total-row { font-weight: bold; font-size: 12px; border-top: 1px dashed #aaa; }
        .receipt-paper-80mm .total-row td { padding-top: 6px; font-size: 12px; }

        .receipt-paper-80mm .payment-info { margin: 6px 0; padding: 5px; background: #f9f9f9; }
        .receipt-paper-80mm .r-footer { margin-top: 8px; padding-top: 5px; text-align: center; font-size: 9px; color: #666; line-height: 1.35; }

        @media print {
            .pc-sidebar, .pc-header, .inv-topbar, .offline-sync-banner, .no-print {
                display: none !important;
            }
            html, body {
                width: 80mm !important;
                max-width: 80mm !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #ffffff !important;
            }
            .pc-container, .pc-content, .inv-page-wrap, .receipt-stage {
                margin: 0 !important;
                padding: 0 !important;
                top: 0 !important;
                left: 0 !important;
                max-width: 80mm !important;
                width: 80mm !important;
                display: block !important;
            }
            .receipt-paper-80mm {
                width: 80mm !important;
                max-width: 80mm !important;
                border: none !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                margin: 0 !important;
                padding: 5px !important;
            }
        }
    </style>
</head>
<body>
@include('includes.sidebar')

<div class="pc-container">
    <div class="pc-content">
        <div class="inv-page-wrap">

            <!-- Top Action Toolbar -->
            <div class="inv-topbar no-print">
                <div class="inv-top-title">
                    <span class="inv-order-badge" id="invTopOrderNo">
                        <i class="fas fa-receipt text-warning"></i> Loading...
                    </span>
                    <span class="inv-sync-pill" id="invSyncStatusPill">
                        <i class="fas fa-clock"></i> <span id="invSyncStatusText">Offline • Pending Sync</span>
                    </span>
                </div>

                <div class="inv-actions">
                    <button type="button" class="btn-inv-slate" id="btnPrintThermalOffline">
                        <i class="fas fa-print"></i> Print Invoice (80mm)
                    </button>
                    <button type="button" class="btn-inv-outline" id="btnSyncOfflineInvoiceNow" style="display:none;">
                        <i class="fas fa-sync-alt"></i> Sync Now
                    </button>
                    <a href="#" class="btn-inv-outline" id="btnOpenServerInvoice" style="display:none;">
                        <i class="fas fa-external-link-alt text-warning"></i> Server Invoice
                    </a>
                    <a href="{{ $rapidBillBackUrl }}" class="btn-inv-green" id="btnBackToRapidBill">
                        <i class="fas fa-bolt"></i> Back to Rapid Bill
                    </a>
                </div>
            </div>

            <!-- Offline Sync Status Banner -->
            <div class="offline-sync-banner no-print" id="offlineInvoiceBanner">
                <div>
                    <i class="fas fa-wifi me-2" id="offlineBannerIcon"></i>
                    <span id="offlineBannerMsg">Generated offline and saved locally. Will auto-sync in batches when internet returns.</span>
                </div>
                <span class="badge bg-dark text-white px-3 py-1 rounded-pill" id="offlinePendingCounterBadge" style="display:none;"></span>
            </div>

            <!-- Missing Record Fallback -->
            <div class="card border-0 shadow-sm p-4 text-center no-print" id="offlineInvoiceEmpty" style="display:none; border-radius:16px;">
                <div class="mb-2" style="font-size:2rem; color:#f59e0b;"><i class="fas fa-receipt"></i></div>
                <h5 class="fw-bold text-dark">Offline Invoice Not Found</h5>
                <p class="text-muted small mb-3">This offline receipt was cleared or does not exist in this browser's storage.</p>
                <div>
                    <a href="{{ $rapidBillBackUrl }}" class="btn-inv-green">
                        <i class="fas fa-bolt"></i> Return to Rapid Bill POS
                    </a>
                </div>
            </div>

            <!-- Exact 80mm Thermal Receipt Preview & Print Area -->
            <div class="receipt-stage" id="invoiceContent">
                <div class="receipt-paper-80mm" id="receiptPaper80mm">
                    <!-- Restaurant Header -->
                    <div class="r-center">
                        <div class="restaurant-name">{{ strtoupper($restaurant->name ?? 'RESTAURANT') }}</div>
                        <div class="restaurant-details">
                            @if(!empty($restaurant->address))
                                {{ $restaurant->address }}<br>
                            @endif
                            @if(!empty($restaurant->phone_number ?? $restaurant->phone))
                                Tel: {{ $restaurant->phone_number ?? $restaurant->phone }}<br>
                            @endif
                            @php
                                $showOfflineGstin = !empty($restaurantGstin) && (!isset($restaurant) || $restaurant->shouldShowGstinOnBill());
                            @endphp
                            @if($showOfflineGstin)
                                <strong>GSTIN:</strong> {{ $restaurantGstin }}
                            @endif
                            @if(!empty($restaurant->vatin))
                                @if($showOfflineGstin) | @endif
                                <strong>VATIN:</strong> {{ $restaurant->vatin }}
                            @endif
                        </div>
                    </div>

                    <div class="r-line"></div>

                    <!-- Order Information -->
                    <div class="info-row">
                        <span class="info-label">Order #:</span>
                        <span id="rOrderNo">...</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Date:</span>
                        <span id="rOrderDate">...</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Customer:</span>
                        <span id="rCustomerName">Walk-in Guest</span>
                    </div>
                    <div class="info-row" id="rPhoneRow" style="display:none;">
                        <span class="info-label">Phone:</span>
                        <span id="rCustomerPhone"></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Type:</span>
                        <span id="rOrderType">Takeaway</span>
                    </div>
                    <div class="info-row" id="rAddressRow" style="display:none;">
                        <span class="info-label">Address:</span>
                        <span id="rDeliveryAddr" style="text-align:right; max-width:70%; word-break:break-word;"></span>
                    </div>
                    <div class="info-row" id="rTableRow" style="display:none;">
                        <span class="info-label">Table:</span>
                        <span id="rTableName"></span>
                    </div>

                    <div class="r-line-dotted"></div>

                    <!-- Items Table (4-column exact receipt.blade.php layout) -->
                    <table class="items-table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th class="r-right">Qty</th>
                                <th class="r-right">Price</th>
                                <th class="r-right">Total</th>
                            </tr>
                        </thead>
                        <tbody id="rItemsTbody">
                            <tr>
                                <td colspan="4" class="r-center" style="padding:10px 0;">Loading receipt...</td>
                            </tr>
                        </tbody>
                    </table>

                    <div class="r-line-dotted"></div>

                    <!-- Totals Table -->
                    <table class="totals-table" id="rTotalsTable"></table>

                    <div class="r-line"></div>

                    <!-- Payment Info Box -->
                    <div class="payment-info" id="rPaymentInfo"></div>

                    @if(!empty($restaurant->qr_code_image) || !empty($restaurant->upi_id))
                    <div class="r-line-dotted"></div>
                    <div class="r-center" style="margin:8px 0;">
                        @if(!empty($restaurant->qr_code_image))
                        <div style="margin-bottom:4px;">
                            <img src="{{ asset('storage/restaurant/' . $restaurant->qr_code_image) }}" style="width:100px; height:100px; object-fit:contain; display:inline-block;" onerror="this.style.display='none'">
                        </div>
                        @endif
                        @if(!empty($restaurant->upi_id))
                        <div style="font-size:9px; font-weight:bold;">
                            UPI ID: {{ $restaurant->upi_id }}
                        </div>
                        @endif
                    </div>
                    @endif

                    <div class="r-line-dotted"></div>

                    <!-- Footer -->
                    <div class="r-footer">
                        Thank you for dining with us!<br>
                        We hope to serve you again.<br>
                        <span style="font-size:8px;">** Computer generated receipt **</span>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

@include('includes.script')
<script src="{{ asset('js/rapid-bill-offline.js') }}?v=8"></script>
<script>
(function() {
    'use strict';

    var params = new URLSearchParams(window.location.search);
    var targetUuid = params.get('uuid') || '';
    var shouldAutoPrint = params.get('autoprint') === '1';
    var autoPrintedOnce = false;
    var activeRecord = null;
    var latestNetState = { isOnline: navigator.onLine !== false, isSyncing: false };
    var latestCounts = { pending: 0, synced: 0, failed: 0, total: 0 };
    var IS_GST_ENABLED = {{ $isGstEnabled ? 'true' : 'false' }};
    var GST_PERCENTAGE = {{ floatval($gstPercentage ?? 0) }};

    function esc(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function limitStr(str, len) {
        var v = String(str || '');
        return v.length > len ? v.slice(0, len) + '...' : v;
    }

    function formatReceiptDate(isoStr) {
        var d = new Date(isoStr || Date.now());
        var dd = String(d.getDate()).padStart(2, '0');
        var mm = String(d.getMonth() + 1).padStart(2, '0');
        var yyyy = d.getFullYear();
        var hrs = d.getHours();
        var ampm = hrs >= 12 ? 'PM' : 'AM';
        hrs = hrs % 12 || 12;
        var mins = String(d.getMinutes()).padStart(2, '0');
        return dd + '/' + mm + '/' + yyyy + ' ' + String(hrs).padStart(2, '0') + ':' + mins + ' ' + ampm;
    }

    function renderRecord(rec) {
        var stage = document.getElementById('invoiceContent');
        var emptyBox = document.getElementById('offlineInvoiceEmpty');
        if (!rec) {
            if (stage) stage.style.display = 'none';
            if (emptyBox) emptyBox.style.display = 'block';
            return;
        }
        activeRecord = rec;
        if (stage) stage.style.display = 'flex';
        if (emptyBox) emptyBox.style.display = 'none';

        var p = rec.payload || {};
        var s = rec.summary || {};
        var items = Array.isArray(p.items) ? p.items : [];
        var displayNo = rec.server_order_no || rec.offline_order_no || 'OFFLINE';
        var formattedDate = formatReceiptDate(rec.created_at);

        document.title = 'Receipt #' + displayNo + ' (80mm)';
        document.getElementById('invTopOrderNo').innerHTML = '<i class="fas fa-receipt text-warning"></i> #' + esc(displayNo);

        document.getElementById('rOrderNo').textContent = displayNo;
        document.getElementById('rOrderDate').textContent = formattedDate;
        document.getElementById('rCustomerName').textContent = p.customer_name || s.customer_name || 'Walk-in Guest';

        var phoneRow = document.getElementById('rPhoneRow');
        if (p.customer_phone) {
            phoneRow.style.display = 'flex';
            document.getElementById('rCustomerPhone').textContent = p.customer_phone;
        } else {
            phoneRow.style.display = 'none';
        }

        var orderTypeUpper = String(p.order_type || s.order_type || 'TAKEAWAY').toUpperCase();
        var isDelivery = orderTypeUpper === 'DELIVERY' || Boolean(p.delivery_address);
        document.getElementById('rOrderType').textContent = isDelivery
            ? 'Home Delivery'
            : (orderTypeUpper === 'DINE_IN' ? 'Dine In' : 'Takeaway');

        var addrRow = document.getElementById('rAddressRow');
        var tblRow = document.getElementById('rTableRow');
        if (isDelivery && p.delivery_address) {
            addrRow.style.display = 'flex';
            document.getElementById('rDeliveryAddr').textContent = p.delivery_address;
            tblRow.style.display = 'none';
        } else if (!isDelivery && s.table_name) {
            tblRow.style.display = 'flex';
            document.getElementById('rTableName').textContent = s.table_name;
            addrRow.style.display = 'none';
        } else {
            addrRow.style.display = 'none';
            tblRow.style.display = 'none';
        }

        // Items (Food + Bar matching receipt.blade.php)
        var isGstBill = IS_GST_ENABLED || Number(s.gst || 0) > 0;
        var foodList = items.filter(function(it) { return !it.bar_variation_id && Number(it.vat_rate || 0) <= 0 && !it.is_bar; });
        var barList = items.filter(function(it) { return Boolean(it.bar_variation_id) || Number(it.vat_rate || 0) > 0 || Boolean(it.is_bar); });

        var rowsHtml = '';
        if (foodList.length > 0) {
            if (barList.length > 0) {
                rowsHtml += '<tr><td colspan="4" style="font-weight:bold;font-size:9px;padding-top:4px;padding-bottom:2px;color:#333;text-decoration:underline;">-- FOOD &amp; KITCHEN ITEMS --</td></tr>';
            }
            foodList.forEach(function(it) {
                var qty = Number(it.quantity || it.qty || 1);
                var origPrice = Number(it.price || 0);
                var discPct = Number(it.discount_percentage || 0);
                var discPrice = origPrice - (origPrice * discPct / 100);
                var addonsCost = 0;
                var addonsHtml = '';
                if (Array.isArray(it.addons) && it.addons.length > 0) {
                    it.addons.forEach(function(a) {
                        var aQty = Number(a.qty || a.quantity || 1);
                        var aAmt = Number(a.price || 0) * aQty;
                        addonsCost += aAmt;
                        addonsHtml += '<div style="font-size:8px;color:#333;padding-left:4px;font-weight:600;">+ ' + esc(a.name || 'Addon') + ' x' + aQty + ' (' + aAmt.toFixed(2) + ')</div>';
                    });
                }
                var weightHtml = '';
                if (it.is_raw_dish && it.weight_in_kg) {
                    var wKg = Number(it.weight_in_kg);
                    var wTxt = wKg >= 1 ? (wKg.toFixed(2) + ' Kg') : (Math.round(wKg * 1000) + ' g');
                    weightHtml = '<div style="font-size:8px;color:#2563eb;font-weight:700;">[' + esc(wTxt) + ']</div>';
                }
                var taxable = (discPrice * qty) + addonsCost;
                var gstAmt = isGstBill ? (taxable * GST_PERCENTAGE / 100) : 0;
                var itemTotal = taxable + gstAmt;

                rowsHtml += '<tr>'
                    + '<td class="item-name">' + esc(limitStr(it.name || 'Item', 24)) + weightHtml + addonsHtml
                    + (discPct > 0 ? '<div class="item-discount">-' + discPct + '% off</div>' : '')
                    + '</td>'
                    + '<td class="r-right">' + qty + '</td>'
                    + '<td class="r-right">' + (discPct > 0 ? ('<del>' + origPrice.toFixed(2) + '</del><br>' + discPrice.toFixed(2)) : origPrice.toFixed(2)) + '</td>'
                    + '<td class="r-right">' + itemTotal.toFixed(2) + '</td>'
                    + '</tr>';
            });
        }

        if (barList.length > 0) {
            rowsHtml += '<tr><td colspan="4" style="font-weight:bold;font-size:9px;padding-top:6px;padding-bottom:2px;color:#854d0e;text-decoration:underline;">-- BAR &amp; LIQUOR ITEMS --</td></tr>';
            barList.forEach(function(b) {
                var qty = Number(b.quantity || b.qty || 1);
                var origPrice = Number(b.price || 0);
                var discPct = Number(b.discount_percentage || 0);
                var discPrice = origPrice - (origPrice * discPct / 100);
                var taxable = discPrice * qty;
                var vatRate = Number(b.vat_rate || 0);
                var bTotal = taxable + (taxable * vatRate / 100);
                var pegMeta = '[Peg: ' + esc(b.bar_variation_name || 'Standard') + (b.bar_variation_ml ? (' • ' + b.bar_variation_ml + 'ml') : '') + ']';

                rowsHtml += '<tr>'
                    + '<td class="item-name">' + esc(limitStr(b.name || 'Liquor Item', 24))
                    + '<div style="font-size:8px;color:#1e293b;font-weight:bold;padding-left:2px;">' + pegMeta + '</div>'
                    + (discPct > 0 ? '<div class="item-discount">-' + discPct + '% off</div>' : '')
                    + '</td>'
                    + '<td class="r-right">' + qty + '</td>'
                    + '<td class="r-right">' + (discPct > 0 ? ('<del>' + origPrice.toFixed(2) + '</del><br>' + discPrice.toFixed(2)) : origPrice.toFixed(2)) + '</td>'
                    + '<td class="r-right">' + bTotal.toFixed(2) + '</td>'
                    + '</tr>';
            });
        }

        document.getElementById('rItemsTbody').innerHTML = rowsHtml || '<tr><td colspan="4" class="r-center">No items</td></tr>';

        // Totals Table
        var cashAmt = Number(s.cash_amount != null ? s.cash_amount : (p.cash_amount || 0));
        var upiAmt = Number(s.upi_amount != null ? s.upi_amount : (p.upi_amount || 0));
        var totalPaid = cashAmt + upiAmt;
        var subtotal = Number(s.subtotal || 0);
        var discount = Number(s.discount || 0);
        var gstVal = Number(s.gst || 0);
        var vatVal = Number(s.vat || 0);
        var roundOff = Number(s.round_off || 0);
        var grandTotal = Number(s.grand_total != null ? s.grand_total : totalPaid);
        var taxableVal = Math.max(0, grandTotal - gstVal - vatVal - roundOff);

        var totalsHtml = '';
        if (subtotal > 0) totalsHtml += '<tr><td>Subtotal:</td><td>' + subtotal.toFixed(2) + '</td></tr>';
        if (discount > 0.01) totalsHtml += '<tr><td>Discount:</td><td>- ' + discount.toFixed(2) + '</td></tr>';
        totalsHtml += '<tr><td>Taxable Amount:</td><td>' + taxableVal.toFixed(2) + '</td></tr>';
        if (isGstBill && gstVal > 0) totalsHtml += '<tr><td>GST (' + GST_PERCENTAGE + '%):</td><td>' + gstVal.toFixed(2) + '</td></tr>';
        if (vatVal > 0) totalsHtml += '<tr><td>State VAT (Liquor):</td><td>' + vatVal.toFixed(2) + '</td></tr>';
        if (Math.abs(roundOff) > 0.01) totalsHtml += '<tr><td>Round Off:</td><td>' + roundOff.toFixed(2) + '</td></tr>';
        totalsHtml += '<tr class="total-row"><td><strong>TOTAL:</strong></td><td><strong>' + grandTotal.toFixed(2) + '</strong></td></tr>';
        document.getElementById('rTotalsTable').innerHTML = totalsHtml;

        // Payment Info Box
        var balance = Math.max(0, grandTotal - totalPaid);
        var statusLbl = balance <= 0.01 ? 'Paid' : (totalPaid > 0 ? 'Partial' : 'Pending');
        var methodLbl = (cashAmt > 0 && upiAmt > 0)
            ? ('Cash (' + cashAmt.toFixed(2) + ') + UPI (' + upiAmt.toFixed(2) + ')')
            : (cashAmt > 0 ? 'CASH' : (upiAmt > 0 ? 'UPI' : 'N/A'));

        var payHtml = '<div class="info-row"><span class="info-label">Payment:</span><span>' + statusLbl + '</span></div>'
            + '<div class="info-row"><span class="info-label">Method:</span><span>' + esc(methodLbl) + '</span></div>';
        if (totalPaid > 0) {
            payHtml += '<div class="info-row"><span class="info-label">Amount Paid:</span><span>' + totalPaid.toFixed(2) + '</span></div>';
        }
        if (balance > 0.01) {
            payHtml += '<div class="info-row"><span class="info-label">Balance Due:</span><span>' + balance.toFixed(2) + '</span></div>';
        }
        document.getElementById('rPaymentInfo').innerHTML = payHtml;

        updateSyncBadges();

        // Auto-print 80mm receipt once if redirected with autoprint=1
        if (shouldAutoPrint && !autoPrintedOnce && window.rapidOfflineEngine) {
            autoPrintedOnce = true;
            try {
                params.delete('autoprint');
                var cleanQuery = params.toString();
                var cleanUrl = window.location.pathname + (cleanQuery ? ('?' + cleanQuery) : '');
                window.history.replaceState({}, '', cleanUrl);
            } catch (e) {}
            setTimeout(function() {
                if (activeRecord && window.rapidOfflineEngine) {
                    window.rapidOfflineEngine.printOfflineReceipt(activeRecord);
                }
            }, 250);
        }
    }

    function updateSyncBadges() {
        if (!activeRecord) return;
        var pill = document.getElementById('invSyncStatusPill');
        var pillText = document.getElementById('invSyncStatusText');
        var banner = document.getElementById('offlineInvoiceBanner');
        var bannerIcon = document.getElementById('offlineBannerIcon');
        var bannerMsg = document.getElementById('offlineBannerMsg');
        var btnSync = document.getElementById('btnSyncOfflineInvoiceNow');
        var btnServerInv = document.getElementById('btnOpenServerInvoice');
        var pendingBadge = document.getElementById('offlinePendingCounterBadge');

        pill.classList.remove('is-synced', 'is-syncing', 'is-failed');
        banner.classList.remove('is-synced');

        if (activeRecord.status === 'synced') {
            pill.classList.add('is-synced');
            pillText.textContent = 'Synced • #' + (activeRecord.server_order_no || activeRecord.offline_order_no);
            banner.classList.add('is-synced');
            bannerIcon.className = 'fas fa-check-circle me-2';
            bannerMsg.textContent = 'Synced to database! Server Order #' + (activeRecord.server_order_no || '') + ' (Local: ' + activeRecord.offline_order_no + ').';
            btnSync.style.display = 'none';
            if (activeRecord.invoice_url && latestNetState.isOnline) {
                btnServerInv.href = activeRecord.invoice_url;
                btnServerInv.style.display = 'inline-flex';
            } else {
                btnServerInv.style.display = 'none';
            }
        } else if (latestNetState.isSyncing) {
            pill.classList.add('is-syncing');
            pillText.textContent = 'Syncing...';
            bannerIcon.className = 'fas fa-sync-alt fa-spin me-2';
            bannerMsg.textContent = 'Internet restored! Syncing offline bills in batches to the database...';
            btnSync.style.display = 'none';
            btnServerInv.style.display = 'none';
        } else if (activeRecord.status === 'failed') {
            pill.classList.add('is-failed');
            pillText.textContent = 'Sync Failed';
            bannerIcon.className = 'fas fa-exclamation-triangle me-2';
            bannerMsg.textContent = 'Sync failed: ' + (activeRecord.last_error || 'Retry from Offline Queue.');
            btnSync.style.display = latestNetState.isOnline ? 'inline-flex' : 'none';
            btnServerInv.style.display = 'none';
        } else {
            pillText.textContent = latestNetState.isOnline ? 'Online • Queued' : 'Offline • Pending Sync';
            bannerIcon.className = 'fas fa-wifi me-2';
            bannerMsg.textContent = latestNetState.isOnline
                ? 'Connection detected. Click "Sync Now" or wait a moment for automatic batch sync.'
                : 'Generated offline (80mm). Saved safely locally and will auto-sync in batches when internet returns.';
            btnSync.style.display = latestNetState.isOnline ? 'inline-flex' : 'none';
            btnServerInv.style.display = 'none';
        }

        if (latestCounts.pending > 0) {
            pendingBadge.style.display = 'inline-block';
            pendingBadge.textContent = latestCounts.pending + ' Pending Sync';
        } else {
            pendingBadge.style.display = 'none';
        }
    }

    function bootOfflineInvoice() {
        if (typeof window.RapidOfflineEngine !== 'function') return;

        window.rapidOfflineEngine = new window.RapidOfflineEngine({
            restaurantId: {{ (int) ($restaurant->id ?? auth()->user()->restaurant_id ?? 0) }},
            restaurantName: @json($restaurant->name ?? 'Restaurant POS'),
            restaurantAddress: @json($restaurant->address ?? ''),
            restaurantPhone: @json($restaurant->phone_number ?? $restaurant->phone ?? ''),
            restaurantGstin: @json((!empty($restaurantGstin) && (!isset($restaurant) || $restaurant->shouldShowGstinOnBill())) ? $restaurantGstin : ''),
            restaurantVatin: @json($restaurant->vatin ?? ''),
            restaurantUpiId: @json($restaurant->upi_id ?? ''),
            restaurantQrUrl: @json(!empty($restaurant->qr_code_image) ? asset('storage/restaurant/' . $restaurant->qr_code_image) : ''),
            currencySymbol: @json(restaurant_currency_symbol($restaurant ?? null)),
            isGstEnabled: IS_GST_ENABLED,
            gstPercentage: GST_PERCENTAGE,
            thermalPrintSize: '80mm',
            pingUrl: "{{ route('rapid.bill.ping') }}",
            syncBatchUrl: "{{ route('rapid.bill.sync_batch') }}",
            swUrl: "{{ asset('rapid-pos-sw.js') }}",
            swScope: "{{ $swScopePath }}",
            extraWarmUrls: ["{{ $rapidBillBackUrl }}"],
            onStatusChange: function(state) {
                latestNetState = state;
                updateSyncBadges();
            },
            onQueueUpdate: function(counts, records) {
                latestCounts = counts;
                if (activeRecord && Array.isArray(records)) {
                    var updated = records.find(function(r) { return r.client_uuid === activeRecord.client_uuid; });
                    if (updated) {
                        renderRecord(updated);
                        return;
                    }
                }
                updateSyncBadges();
            }
        });

        window.rapidOfflineEngine.init()
            .then(function() {
                return window.rapidOfflineEngine.getRecordByUuid(targetUuid);
            })
            .then(function(rec) {
                renderRecord(rec);
            })
            .catch(function(err) {
                console.warn('[OfflineInvoice] Load error:', err);
                renderRecord(null);
            });

        var btnThermal = document.getElementById('btnPrintThermalOffline');
        if (btnThermal) {
            btnThermal.addEventListener('click', function() {
                if (activeRecord && window.rapidOfflineEngine) {
                    window.rapidOfflineEngine.printOfflineReceipt(activeRecord);
                } else {
                    window.print();
                }
            });
        }

        var btnSync = document.getElementById('btnSyncOfflineInvoiceNow');
        if (btnSync) {
            btnSync.addEventListener('click', function() {
                if (!window.rapidOfflineEngine) return;
                if (activeRecord && activeRecord.status === 'failed') {
                    window.rapidOfflineEngine.retryFailedBills();
                } else {
                    window.rapidOfflineEngine.syncPendingBatches(true);
                }
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootOfflineInvoice);
    } else {
        bootOfflineInvoice();
    }
})();
</script>
</body>
</html>
