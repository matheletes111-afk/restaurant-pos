<!DOCTYPE html>
<html lang="en">
<head>
    @php
        $tableId = $table_details->id ?? ($mainOrder->table_id ?? null);
        $restaurantId = $restaurant_details->id ?? ($mainOrder->restaurant_id ?? null);
        $orderRecordId = $mainOrder->id ?? 0;
        $orderStatusNormalized = strtoupper($mainOrder->order_status ?? 'ACCEPTED');
        $isOrderCancelled = in_array($orderStatusNormalized, ['CANCELLED', 'REJECTED', 'DECLINED']);
        $isOrderDone = ($isCompleted ?? false) || ($mainOrder->order_complete === 'DONE' || $mainOrder->payment_status === 'PAID');
        $cancelReason = $mainOrder->cancel_reason ?? null;
    @endphp

    <title>Order #{{ $orderId }} &bull; {{ $restaurant_details->name ?? 'Order Details' }}</title>
    <link rel="shortcut icon" href="{{ asset('fav_web.png') }}">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,400&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --primary: #ff5e14;
            --primary-gradient: linear-gradient(135deg, #ff5e14 0%, #ff8c42 100%);
            --surface: #ffffff;
            --surface-2: #f8fafc;
            --surface-3: #f1f5f9;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --text-light: #94a3b8;
            --border: #e2e8f0;
            --radius-sm: 12px;
            --radius-md: 18px;
            --radius-lg: 24px;
            --radius-full: 9999px;
            --shadow-sm: 0 4px 16px rgba(15, 23, 42, 0.05);
            --shadow-md: 0 12px 32px rgba(15, 23, 42, 0.08);

            --status-pending-bg: #fffbeb;
            --status-pending-text: #b45309;
            --status-pending-border: rgba(245, 158, 11, 0.3);

            --status-cooking-bg: #fff7ed;
            --status-cooking-text: #c2410c;
            --status-cooking-border: rgba(234, 88, 12, 0.3);

            --status-done-bg: #ecfdf5;
            --status-done-text: #047857;
            --status-done-border: rgba(16, 185, 129, 0.3);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            -webkit-tap-highlight-color: transparent;
        }

        body {
            background-color: #f8fafc;
            background-image:
                radial-gradient(ellipse 70% 45% at 50% -10%, rgba(255, 94, 20, 0.06) 0%, transparent 60%),
                radial-gradient(ellipse 50% 35% at 85% 95%, rgba(16, 185, 129, 0.04) 0%, transparent 50%);
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            color: var(--text-main);
            min-height: 100vh;
            padding-bottom: 120px;
        }

        .details-container {
            width: 100%;
            max-width: 780px;
            margin: 0 auto;
            padding: 20px 16px;
        }

        /* Top Bar */
        .details-top-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 18px;
            background: rgba(255, 255, 255, 0.88);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid rgba(226, 232, 240, 0.8);
            border-radius: var(--radius-lg);
            margin-bottom: 20px;
            box-shadow: var(--shadow-sm);
            position: sticky;
            top: 12px;
            z-index: 100;
        }

        .brand-inline-group {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .brand-logo-small {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            object-fit: cover;
            border: 1px solid #e2e8f0;
            background: #fff;
        }

        .brand-name-header {
            font-family: 'Playfair Display', Georgia, serif;
            font-weight: 700;
            font-size: 1.05rem;
            color: var(--text-main);
            margin: 0;
            line-height: 1.2;
        }

        .table-pill-small {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.78rem;
            font-weight: 700;
            color: var(--primary);
            background: rgba(255, 94, 20, 0.08);
            padding: 2px 8px;
            border-radius: var(--radius-full);
            margin-top: 2px;
        }

        .table-live-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #10b981;
            box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.25);
            animation: pulseDot 2s infinite;
        }

        @keyframes pulseDot {
            0% { transform: scale(0.95); opacity: 0.8; }
            50% { transform: scale(1.2); opacity: 1; }
            100% { transform: scale(0.95); opacity: 0.8; }
        }

        .top-btn-add-more {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            background: var(--primary-gradient);
            color: #ffffff;
            font-weight: 700;
            font-size: 0.84rem;
            padding: 8px 16px;
            border-radius: var(--radius-full);
            text-decoration: none;
            box-shadow: 0 4px 14px rgba(255, 94, 20, 0.25);
            transition: all 0.2s ease;
        }

        .top-btn-add-more:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(255, 94, 20, 0.35);
            color: #ffffff;
        }

        /* Hero Status Banner Card */
        .order-hero-banner {
            background: #ffffff;
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 24px;
            margin-bottom: 22px;
            box-shadow: var(--shadow-sm);
            position: relative;
            overflow: hidden;
        }

        .hero-banner-accent {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: var(--primary-gradient);
        }

        .hero-top-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 16px;
        }

        .order-id-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--surface-2);
            border: 1px dashed #cbd5e1;
            padding: 6px 14px;
            border-radius: var(--radius-full);
            font-size: 0.88rem;
            font-weight: 700;
            color: var(--text-main);
        }

        .order-status-pill-big {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 16px;
            border-radius: var(--radius-full);
            font-size: 0.85rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .order-status-pill-big.status-accepted {
            background: rgba(16, 185, 129, 0.12);
            color: #047857;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }

        .order-status-pill-big.status-completed {
            background: rgba(99, 102, 241, 0.12);
            color: #4338ca;
            border: 1px solid rgba(99, 102, 241, 0.3);
        }

        .hero-title-main {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 1.55rem;
            font-weight: 800;
            color: var(--text-main);
            margin-bottom: 6px;
        }

        .hero-meta-subtitle {
            color: var(--text-muted);
            font-size: 0.92rem;
            display: flex;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
        }

        .hero-meta-subtitle span {
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        /* Order Progress Steps */
        .progress-flow-box {
            margin-top: 20px;
            padding-top: 18px;
            border-top: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: relative;
        }

        .progress-step-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            position: relative;
            z-index: 2;
            flex: 1;
        }

        .progress-step-item::after {
            content: '';
            position: absolute;
            top: 15px;
            left: 50%;
            width: 100%;
            height: 2px;
            background: #e2e8f0;
            z-index: -1;
        }

        .progress-step-item:last-child::after {
            display: none;
        }

        .progress-step-item.is-done::after {
            background: #10b981;
        }

        .step-circle-icon {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #f1f5f9;
            color: var(--text-light);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            border: 2px solid #e2e8f0;
            margin-bottom: 6px;
            transition: all 0.25s ease;
        }

        .progress-step-item.is-done .step-circle-icon {
            background: #10b981;
            color: #ffffff;
            border-color: #10b981;
        }

        .progress-step-item.is-active .step-circle-icon {
            background: #ff5e14;
            color: #ffffff;
            border-color: #ff5e14;
            box-shadow: 0 0 0 4px rgba(255, 94, 20, 0.2);
            animation: pulseActiveStep 1.8s infinite;
        }

        @keyframes pulseActiveStep {
            0% { box-shadow: 0 0 0 0 rgba(255, 94, 20, 0.4); }
            70% { box-shadow: 0 0 0 10px rgba(255, 94, 20, 0); }
            100% { box-shadow: 0 0 0 0 rgba(255, 94, 20, 0); }
        }

        .step-text-label {
            font-size: 0.76rem;
            font-weight: 700;
            color: var(--text-muted);
        }

        .progress-step-item.is-done .step-text-label,
        .progress-step-item.is-active .step-text-label {
            color: var(--text-main);
            font-weight: 800;
        }

        /* Order Details Section Heading */
        .section-header-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 14px;
            margin-top: 10px;
        }

        .section-title {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--text-main);
            display: flex;
            align-items: center;
            gap: 9px;
        }

        .section-title i {
            color: var(--primary);
            font-size: 1.1rem;
        }

        /* KOT Batch Cards */
        .kot-lot-card {
            background: #ffffff;
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            margin-bottom: 18px;
            box-shadow: var(--shadow-sm);
            overflow: hidden;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .kot-lot-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 14px 20px;
            background: var(--surface-2);
            border-bottom: 1px solid var(--border);
            flex-wrap: wrap;
            gap: 10px;
        }

        .kot-lot-title-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .kot-number-badge {
            background: #0f172a;
            color: #ffffff;
            font-weight: 800;
            font-size: 0.82rem;
            padding: 4px 12px;
            border-radius: var(--radius-full);
            display: inline-flex;
            align-items: center;
            gap: 6px;
            letter-spacing: 0.03em;
        }

        .kot-batch-tag {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--text-muted);
        }

        .kot-items-count {
            font-size: 0.8rem;
            color: var(--text-muted);
            font-weight: 600;
        }

        /* Dish List Items */
        .dish-row-item {
            padding: 16px 20px;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            transition: background 0.15s ease;
        }

        .dish-row-item:last-child {
            border-bottom: none;
        }

        .dish-row-item:hover {
            background: #fafafa;
        }

        .dish-info-col {
            flex: 1;
        }

        .dish-title-row {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 4px;
            flex-wrap: wrap;
        }

        .dish-qty-chip {
            background: rgba(255, 94, 20, 0.1);
            color: var(--primary);
            font-weight: 800;
            font-size: 0.8rem;
            padding: 2px 8px;
            border-radius: 6px;
        }

        .dish-name-text {
            font-weight: 700;
            font-size: 0.98rem;
            color: var(--text-main);
        }

        .dish-unit-price-note {
            font-size: 0.82rem;
            color: var(--text-muted);
        }

        .dish-right-col {
            display: flex;
            align-items: center;
            gap: 14px;
            text-align: right;
            flex-shrink: 0;
        }

        .dish-price-total {
            font-weight: 800;
            font-size: 0.98rem;
            color: var(--text-main);
            min-width: 60px;
        }

        /* Dish Status Pills */
        .dish-status-tag {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: var(--radius-full);
            font-size: 0.78rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            white-space: nowrap;
        }

        .dish-status-tag.status-pending {
            background: var(--status-pending-bg);
            color: var(--status-pending-text);
            border: 1px solid var(--status-pending-border);
        }

        .dish-status-tag.status-cooking {
            background: var(--status-cooking-bg);
            color: var(--status-cooking-text);
            border: 1px solid var(--status-cooking-border);
            animation: pulseFlame 2.5s infinite;
        }

        @keyframes pulseFlame {
            0% { box-shadow: 0 0 0 0 rgba(234, 88, 12, 0.3); }
            70% { box-shadow: 0 0 0 8px rgba(234, 88, 12, 0); }
            100% { box-shadow: 0 0 0 0 rgba(234, 88, 12, 0); }
        }

        .dish-status-tag.status-done {
            background: var(--status-done-bg);
            color: var(--status-done-text);
            border: 1px solid var(--status-done-border);
        }

        .dish-status-tag.status-served {
            background: #ecfdf5;
            color: #047857;
            border: 1px solid rgba(16, 185, 129, 0.35);
        }

        .dish-status-tag.status-ready {
            background: #e0f2fe;
            color: #0369a1;
            border: 1px solid rgba(14, 165, 233, 0.35);
        }

        /* Action Buttons */
        .btn-cancel-pending {
            background: #ffffff;
            border: 1px solid #fecaca;
            color: #ef4444;
            font-size: 0.76rem;
            font-weight: 700;
            padding: 5px 12px;
            border-radius: var(--radius-full);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.2s ease;
        }

        .btn-cancel-pending:hover {
            background: #fee2e2;
            color: #b91c1c;
            border-color: #fca5a5;
        }

        .badge-locked-state {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 0.74rem;
            color: var(--text-light);
            font-weight: 700;
            background: #f1f5f9;
            padding: 4px 10px;
            border-radius: var(--radius-full);
        }

        /* Running Bill Summary Card */
        .bill-summary-card {
            background: #ffffff;
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 22px 24px;
            margin-top: 24px;
            margin-bottom: 24px;
            box-shadow: var(--shadow-sm);
        }

        .bill-calc-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 8px 0;
            font-size: 0.94rem;
            color: var(--text-muted);
        }

        .bill-calc-row.discount-row {
            color: #10b981;
            font-weight: 700;
        }

        .bill-calc-row.grand-total-row {
            border-top: 2px dashed var(--border);
            margin-top: 10px;
            padding-top: 14px;
            font-size: 1.18rem;
            font-weight: 800;
            color: var(--text-main);
        }

        .grand-highlight-price {
            font-size: 1.45rem;
            color: var(--primary);
            font-weight: 800;
        }

        .bill-counter-notice {
            background: var(--surface-2);
            border: 1px solid #e2e8f0;
            border-radius: var(--radius-md);
            padding: 12px 16px;
            margin-top: 14px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 0.86rem;
            color: var(--text-muted);
        }

        .bill-counter-notice i {
            color: var(--primary);
            font-size: 1.1rem;
            flex-shrink: 0;
        }

        /* Floating Bottom Action Bar */
        .floating-action-bar {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border-top: 1px solid var(--border);
            padding: 14px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 -8px 24px rgba(15, 23, 42, 0.08);
            z-index: 1000;
        }

        .floating-inner-wrap {
            width: 100%;
            max-width: 780px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .floating-total-left {
            display: flex;
            flex-direction: column;
        }

        .floating-total-label {
            font-size: 0.78rem;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .floating-total-val {
            font-size: 1.35rem;
            font-weight: 800;
            color: var(--text-main);
        }

        .btn-order-more-master {
            background: var(--primary-gradient);
            color: #ffffff;
            font-weight: 800;
            font-size: 0.98rem;
            padding: 14px 28px;
            border-radius: var(--radius-full);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 6px 20px rgba(255, 94, 20, 0.35);
            transition: all 0.25s ease;
        }

        .btn-order-more-master:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 24px rgba(255, 94, 20, 0.45);
            color: #ffffff;
        }

        .btn-call-waiter-bar {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            color: #ffffff !important;
            font-weight: 800;
            font-size: 0.95rem;
            padding: 14px 22px;
            border-radius: var(--radius-full);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: none;
            cursor: pointer;
            box-shadow: 0 4px 14px rgba(99, 102, 241, 0.35);
            transition: all 0.25s ease;
            white-space: nowrap;
        }

        .btn-call-waiter-bar:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(99, 102, 241, 0.5);
            color: #ffffff !important;
        }

        .btn-call-waiter-bar:disabled {
            opacity: 0.65;
            cursor: not-allowed;
            transform: none;
        }

        .btn-refresh-status {
            background: #ffffff;
            color: var(--primary);
            border: 1px solid rgba(255, 94, 20, 0.35);
            border-radius: var(--radius-full);
            padding: 6px 14px;
            font-size: 0.82rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
            white-space: nowrap;
        }

        .btn-refresh-status:hover {
            background: var(--surface-2);
            border-color: var(--primary);
            transform: translateY(-1px);
            box-shadow: 0 3px 8px rgba(255, 94, 20, 0.18);
        }

        .btn-refresh-status:active {
            transform: translateY(0);
        }

        .btn-refresh-status:disabled {
            opacity: 0.65;
            cursor: not-allowed;
            transform: none;
        }

        /* Toast Feedback */
        .toast-popup {
            position: fixed;
            top: 24px;
            left: 50%;
            transform: translateX(-50%) translateY(-100px);
            background: #0f172a;
            color: #ffffff;
            padding: 12px 24px;
            border-radius: var(--radius-full);
            font-size: 0.92rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.25);
            z-index: 9999;
            opacity: 0;
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            pointer-events: none;
        }

        .toast-popup.show {
            transform: translateX(-50%) translateY(0);
            opacity: 1;
        }

        @media (max-width: 600px) {
            .details-container { padding: 14px 12px; }
            .hero-title-main { font-size: 1.35rem; }
            .btn-order-more-master { padding: 12px 20px; font-size: 0.9rem; }
            .dish-row-item { padding: 14px 14px; }
            .kot-lot-header { padding: 12px 14px; }
        }
    </style>
</head>
<body>

<div class="details-container">

    <!-- Top Sticky Brand Navigation -->
    <header class="details-top-bar">
        <div class="brand-inline-group">
            @if(!empty($restaurant_details) && $restaurant_details->hasLogo())
                <img src="{{ $restaurant_details->logo_url }}" alt="{{ $restaurant_details->name }}" class="brand-logo-small" onerror="this.onerror=null; this.src='{{ asset('logo.png') }}';">
            @else
                <img src="{{ asset('logo.png') }}" alt="Logo" class="brand-logo-small">
            @endif
            <div>
                <h2 class="brand-name-header">{{ $restaurant_details->name ?? 'Premium Restaurant' }}</h2>
                @php
                    $isCustDelivery = strtoupper($mainOrder->order_type ?? '') === 'DELIVERY' || !empty($mainOrder->delivery_address);
                @endphp
                @if($isCustDelivery)
                    <div class="table-pill-small" style="background: rgba(249, 115, 22, 0.1); color: #ea580c;">
                        <span class="table-live-dot" style="background: #f97316; box-shadow: 0 0 0 2px rgba(249, 115, 22, 0.25);"></span> <i class="fas fa-motorcycle me-1"></i> Home Delivery
                    </div>
                @elseif(isset($table_details) && !empty($table_details->name))
                    <div class="table-pill-small">
                        <span class="table-live-dot"></span> Table {{ $table_details->name }}
                    </div>
                @endif
            </div>
        </div>

        @if($tableId && $restaurantId && !$isOrderDone)
            <a href="{{ route('temp.order.create', [$tableId, $restaurantId]) }}" class="top-btn-add-more">
                <i class="fas fa-plus"></i>
                <span>Add Dishes</span>
            </a>
        @endif
    </header>

    @if(session('info'))
        <div style="background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 18px; border-radius: 14px; margin-bottom: 16px; font-size: 0.92rem; font-weight: 600; display: flex; align-items: center; gap: 8px;">
            <i class="fas fa-info-circle"></i> {{ session('info') }}
        </div>
    @endif

    <!-- Hero Status Banner Card -->
    <div class="order-hero-banner" id="heroBannerSection">
        <div class="hero-banner-accent"></div>

        <div class="hero-top-row">
            <div class="order-id-badge">
                <i class="fas fa-receipt text-primary"></i>
                <span>Order #{{ $orderId }}</span>
            </div>

            @if($isOrderCancelled)
                <span class="order-status-pill-big" style="background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca;">
                    <i class="fas fa-times-circle"></i> Order Cancelled
                </span>
            @elseif($isOrderDone)
                <span class="order-status-pill-big status-completed">
                    <i class="fas fa-check-circle"></i> Dining Completed
                </span>
            @else
                <span class="order-status-pill-big status-accepted">
                    <i class="fas fa-fire-burner"></i> In Kitchen
                </span>
            @endif
        </div>

        <h1 class="hero-title-main">
            @if($isOrderCancelled)
                Order Cancelled by Restaurant
            @elseif($isOrderDone)
                Order Completed &bull; Thank You!
            @else
                Order Accepted &bull; Kitchen Preparing
            @endif
        </h1>

        @if(!empty($cancelReason))
            <div style="margin: 12px 0 14px; background: #fef2f2; border: 1.5px solid #fecaca; border-left: 4px solid #ef4444; border-radius: 12px; padding: 12px 16px;">
                <div style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.06em; color: #b91c1c; margin-bottom: 4px; display: flex; align-items: center; gap: 6px;">
                    <i class="fas fa-comment-dots"></i> Cancellation Reason
                </div>
                <div style="font-size: 0.9rem; font-weight: 600; color: #7f1d1d; line-height: 1.45; word-break: break-word;">
                    {{ $cancelReason }}
                </div>
            </div>
        @endif

        <div class="hero-meta-subtitle">
            <span><i class="far fa-user text-muted"></i> Guest: <strong>{{ $customerName ?? 'Table Guest' }}</strong></span>
            @if(strtoupper($mainOrder->order_type ?? '') === 'DELIVERY' || !empty($mainOrder->delivery_address))
                <span><i class="fas fa-motorcycle text-primary"></i> <strong>Home Delivery</strong></span>
            @elseif(isset($table_details) && !empty($table_details->name))
                <span><i class="fas fa-chair text-muted"></i> <strong>Table {{ $table_details->name }}</strong></span>
            @endif
            <span><i class="far fa-clock text-muted"></i> Placed at {{ $mainOrder->created_at ? $mainOrder->created_at->format('h:i A') : now()->format('h:i A') }}</span>
        </div>

        @if(!empty($mainOrder->delivery_address) || (!empty($mainOrder->delivery_latitude) && !empty($mainOrder->delivery_longitude)))
            <div style="margin-top: 16px; padding: 14px 18px; background: #fff7ed; border: 1.5px solid #fed7aa; border-radius: 14px;">
                <div style="display: flex; align-items: flex-start; gap: 10px;">
                    <i class="fas fa-map-marker-alt text-danger" style="margin-top: 4px; font-size: 1.1rem;"></i>
                    <div style="flex: 1;">
                        <div style="font-weight: 800; font-size: 0.88rem; color: #9a3412;">Delivery Location:</div>
                        <div style="font-size: 0.84rem; color: #431407; margin-top: 2px;">{{ $mainOrder->delivery_address ?: 'Coordinates Selected' }}</div>
                        @if(!empty($mainOrder->delivery_latitude) && !empty($mainOrder->delivery_longitude))
                            <div style="font-size: 0.76rem; color: #7c2d12; font-family: monospace; margin-top: 2px;">
                                GPS: {{ number_format($mainOrder->delivery_latitude, 6) }}, {{ number_format($mainOrder->delivery_longitude, 6) }}
                            </div>
                            <div style="margin-top: 10px; border-radius: 10px; overflow: hidden; border: 1px solid #fdba74;">
                                <iframe 
                                    width="100%" 
                                    height="180" 
                                    frameborder="0" 
                                    scrolling="no" 
                                    marginheight="0" 
                                    marginwidth="0" 
                                    src="https://www.openstreetmap.org/export/embed.html?bbox={{ $mainOrder->delivery_longitude - 0.005 }}%2C{{ $mainOrder->delivery_latitude - 0.003 }}%2C{{ $mainOrder->delivery_longitude + 0.005 }}%2C{{ $mainOrder->delivery_latitude + 0.003 }}&amp;layer=mapnik&amp;marker={{ $mainOrder->delivery_latitude }}%2C{{ $mainOrder->delivery_longitude }}"
                                    style="display: block;">
                                </iframe>
                            </div>
                            <div style="margin-top: 6px; text-align: right;">
                                <a href="https://maps.google.com/?q={{ $mainOrder->delivery_latitude }},{{ $mainOrder->delivery_longitude }}" target="_blank" style="font-size: 0.78rem; font-weight: 700; color: #c2410c; text-decoration: none;">
                                    <i class="fas fa-external-link-alt me-1"></i> Open Google Maps
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        @if(!$isOrderDone)
            <!-- Progress Tracker -->
            <div class="progress-flow-box">
                <div class="progress-step-item is-done">
                    <div class="step-circle-icon"><i class="fas fa-check"></i></div>
                    <span class="step-label step-text-label">Ordered</span>
                </div>
                <div class="progress-step-item is-done">
                    <div class="step-circle-icon"><i class="fas fa-check"></i></div>
                    <span class="step-label step-text-label">Accepted</span>
                </div>
                <div class="progress-step-item is-active">
                    <div class="step-circle-icon"><i class="fas fa-fire-burner"></i></div>
                    <span class="step-label step-text-label">Cooking</span>
                </div>
                <div class="progress-step-item">
                    <div class="step-circle-icon"><i class="fas fa-bell-concierge"></i></div>
                    <span class="step-label step-text-label">Served</span>
                </div>
            </div>
        @endif
    </div>

    <!-- Section: KOT Lots Breakdown -->
    <div class="section-header-row">
        <h3 class="section-title">
            <i class="fas fa-list-check"></i>
            <span>Ordered Items &amp; Kitchen Status</span>
        </h3>
        <button type="button" class="btn-refresh-status" onclick="manualRefreshOrderDetails(this)" title="Refresh kitchen status">
            <i class="fas fa-sync-alt"></i> <span>Refresh Status</span>
        </button>
    </div>

    @php $lotIndex = 1; @endphp
    @foreach($itemsByKot as $kotNo => $kotItems)
        <div class="kot-lot-card" id="kotLot_{{ md5($kotNo) }}">
            <div class="kot-lot-header">
                <div class="kot-lot-title-group">
                    <span class="kot-number-badge">
                        <i class="fas fa-receipt"></i> {{ $kotNo }}
                    </span>
                    <span class="kot-batch-tag">
                        @if($lotIndex === 1)
                            Initial Order Batch
                        @else
                            Added Batch #{{ $lotIndex - 1 }}
                        @endif
                    </span>
                </div>
                <span class="kot-items-count">{{ $kotItems->count() }} {{ Str::plural('dish', $kotItems->count()) }}</span>
            </div>

            <div class="kot-dishes-list">
                @foreach($kotItems as $itm)
                    @php
                        $isStandaloneAddon = empty($itm->subcategory_id);
                        $itmName = $itm->subcategory->name ?? ($itm->addons_list[0]['name'] ?? 'Dish');
                        $itmStatus = strtoupper($itm->order_status ?? 'PENDING');
                        $itmTotal = floatval($itm->total_amount);
                        $itmPrice = floatval($itm->discounted_price ?? $itm->price);
                    @endphp
                    <div class="dish-row-item" id="dishRow_{{ $itm->id }}" data-item-id="{{ $itm->id }}">
                        <div class="dish-info-col">
                            <div class="dish-title-row">
                                <span class="dish-qty-chip">{{ $itm->quantity }}x</span>
                                <span class="dish-name-text">
                                    {{ $itmName }}
                                    @if($itm->is_raw_dish || !empty($itm->formatted_weight))
                                        <span class="badge bg-light text-primary border border-primary-subtle" style="font-size: 0.72rem; padding: 2px 7px; border-radius: 6px; font-weight: 700; margin-left: 5px;">
                                            <i class="fa-solid fa-weight-scale me-1"></i>{{ $itm->formatted_weight }}
                                        </span>
                                    @endif
                                    @if(!empty($itm->bar_variation_name) || !empty($itm->bar_variation_ml))
                                        <span class="badge" style="background: linear-gradient(135deg, #1e293b, #334155); color: #f8fafc; font-size: 0.72rem; padding: 3px 8px; border-radius: 6px; font-weight: 600; margin-left: 6px; letter-spacing: 0.3px; border: 1px solid rgba(255,255,255,0.15); display: inline-flex; align-items: center; gap: 4px;">
                                            <i class="fas fa-wine-glass-alt text-warning"></i> {{ $itm->bar_variation_name ?: ($itm->bar_variation_ml . ' ml') }}
                                        </span>
                                    @endif
                                </span>
                            </div>
                            @if(!empty($itm->addons_list) && count($itm->addons_list) > 0 && !$isStandaloneAddon)
                                <div style="display: flex; flex-wrap: wrap; gap: 4px; margin-top: 4px;">
                                    @foreach($itm->addons_list as $addon)
                                        @php
                                            $aQty = $addon['qty'] ?? $addon['quantity'] ?? 1;
                                            $aPrice = floatval($addon['price'] ?? 0);
                                        @endphp
                                        <span style="background: #fff3ed; color: #ff5e14; border: 1px solid #ffd8c7; border-radius: 6px; padding: 2px 6px; font-size: 0.72rem; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;">
                                            <span>+ {{ $addon['name'] }}</span>
                                            <span style="color: #9a3412;">({{ restaurant_currency_symbol($restaurant_details ?? null) }}{{ number_format($aPrice, 2) }})</span>
                                            <span style="background: #ffedd5; color: #c2410c; font-weight: 800; font-size: 0.68rem; padding: 0 4px; border-radius: 3px; border: 1px solid #fed7aa;">x{{ $aQty }}</span>
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                            <div class="dish-unit-price-note">
                                {{ restaurant_currency_symbol($restaurant_details ?? null) }}{{ number_format($itmPrice, 2) }} each &bull; Line Total: {{ restaurant_currency_symbol($restaurant_details ?? null) }}{{ number_format($itmTotal, 2) }}
                            </div>
                        </div>

                        <div class="dish-right-col">
                            <!-- Kitchen Status Badge -->
                            <div id="dishStatusWrap_{{ $itm->id }}">
                                @php
                                    $isBarItem = !empty($itm->bar_variation_id) || floatval($itm->vat_rate ?? 0) > 0 || (isset($itm->subcategory) && strtoupper($itm->subcategory->food_type ?? '') === 'BAR');
                                @endphp
                                @if($itmStatus === 'SERVED')
                                    <span class="dish-status-tag status-served" id="statusBadge_{{ $itm->id }}">
                                        <i class="fas {{ $isBarItem ? 'fa-wine-glass-alt' : 'fa-check-double' }}"></i> Served
                                    </span>
                                @elseif($itmStatus === 'DONE' || $itmStatus === 'COOKED' || $itmStatus === 'COMPLETED')
                                    <span class="dish-status-tag status-done" id="statusBadge_{{ $itm->id }}">
                                        <i class="fas fa-check-circle"></i> {{ $isBarItem ? 'Served' : 'Cooked' }}
                                    </span>
                                @elseif($itmStatus === 'READY')
                                    <span class="dish-status-tag status-ready" id="statusBadge_{{ $itm->id }}">
                                        <i class="fas fa-bell"></i> Ready
                                    </span>
                                @elseif($itmStatus === 'COOKING' || $itmStatus === 'PREPARING' || $itmStatus === 'POURING')
                                    <span class="dish-status-tag status-cooking" id="statusBadge_{{ $itm->id }}">
                                        <i class="fas {{ $isBarItem ? 'fa-cocktail' : 'fa-fire-burner' }}"></i> {{ $isBarItem ? 'Preparing' : 'Cooking' }}
                                    </span>
                                @else
                                    <span class="dish-status-tag status-pending" id="statusBadge_{{ $itm->id }}">
                                        <i class="fas fa-hourglass-half"></i> Pending
                                    </span>
                                @endif
                            </div>

                            <!-- Action: Cancel Pending or Locked Indicator -->
                            <div id="dishActionWrap_{{ $itm->id }}">
                                @if($itmStatus === 'PENDING')
                                    <button type="button" class="btn-cancel-pending" onclick="cancelPendingDish({{ $itm->id }})" title="Cancel this dish before cooking starts">
                                        <i class="fas fa-trash-alt"></i> Cancel
                                    </button>
                                @else
                                    <span class="badge-locked-state" title="Kitchen is actively preparing this dish and it cannot be cancelled.">
                                        <i class="fas fa-lock"></i> Locked
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        @php $lotIndex++; @endphp
    @endforeach

    <!-- Running Bill Summary Card -->
    <div class="bill-summary-card">
        <h4 style="font-family: 'Playfair Display', serif; font-size: 1.15rem; font-weight: 800; color: var(--text-main); margin-bottom: 12px; display: flex; align-items: center; gap: 8px;">
            <i class="fas fa-file-invoice text-primary"></i> Running Bill Summary
        </h4>

        <div class="bill-calc-row">
            <span>Subtotal ({{ $mainOrder->orderItems->count() }} items)</span>
            <span>{{ restaurant_currency_symbol($restaurant_details ?? null) }}<span id="billSubtotalVal">{{ number_format($subtotal, 2) }}</span></span>
        </div>

        @if(isset($discount) && $discount > 0)
            <div class="bill-calc-row discount-row">
                <span>Special Discount Savings</span>
                <span>− {{ restaurant_currency_symbol($restaurant_details ?? null) }}{{ number_format($discount, 2) }}</span>
            </div>
        @endif

        <div class="bill-calc-row">
            <span>Net Taxable</span>
            <span>{{ restaurant_currency_symbol($restaurant_details ?? null) }}{{ number_format($taxableAmount, 2) }}</span>
        </div>

        @if($isGstBill && $gstAmount > 0)
            <div class="bill-calc-row">
                <span>GST (CGST + SGST)</span>
                <span>{{ restaurant_currency_symbol($restaurant_details ?? null) }}{{ number_format($gstAmount, 2) }}</span>
            </div>
        @endif

        @if(isset($vatAmount) && $vatAmount > 0)
            <div class="bill-calc-row" style="color: #0284c7;">
                <span><i class="fas fa-wine-glass-alt me-1"></i> State VAT (Liquor)</span>
                <span style="font-weight: 700;">{{ restaurant_currency_symbol($restaurant_details ?? null) }}{{ number_format($vatAmount, 2) }}</span>
            </div>
        @endif

        <div class="bill-calc-row grand-total-row">
            <span>Total Running Amount</span>
            <span class="grand-highlight-price">{{ restaurant_currency_symbol($restaurant_details ?? null) }}<span id="billGrandTotalVal">{{ number_format($grandTotal, 2) }}</span></span>
        </div>

        @php
            $custCurrencyCode = strtoupper(restaurant_currency_code($restaurant_details ?? null));
            $custIsInr = ($custCurrencyCode === 'INR');
            $custUpiId = $custIsInr ? trim((string) ($restaurant_details->upi_id ?? '')) : '';
            $custAmountPaid = floatval($mainOrder->amount_paid ?? 0);
            $custAlreadyPaid = strtoupper($mainOrder->payment_status ?? '') === 'PAID';
            $custPayableAmount = $custAlreadyPaid ? 0 : max(0, floatval($grandTotal ?? 0) - $custAmountPaid);
            $custUpiLink = '';
            if ($custIsInr && $custUpiId !== '' && !$isOrderCancelled && !$custAlreadyPaid && $custPayableAmount > 0) {
                $custUpiLink = 'upi://pay?pa=' . str_replace('%40', '@', rawurlencode($custUpiId))
                    . '&pn=' . rawurlencode(trim((string) ($restaurant_details->name ?? config('app.name', 'Restaurant'))))
                    . '&am=' . number_format($custPayableAmount, 2, '.', '')
                    . '&cu=INR'
                    . '&tn=' . rawurlencode('Order ' . ltrim((string) ($orderId ?? $orderRecordId), '#'));
            }
        @endphp

        @if(!$isOrderCancelled && $custIsInr)
            @include('includes.customer_upi_payment_box', [
                'restaurant_details' => $restaurant_details ?? null,
                'upiPayableAmount' => $custPayableAmount,
                'orderRefLabel' => $orderId ?? $orderRecordId,
                'isAlreadyPaid' => $custAlreadyPaid,
            ])
        @endif

        @if($custUpiId === '' || !$custIsInr)
        <div class="bill-counter-notice">
            <i class="fas fa-info-circle"></i>
            <div>
                <strong>Pay at Counter / Table:</strong> No checkout needed here. Restaurant staff will present your final bill when you are ready to conclude dining.
            </div>
        </div>
        @endif
    </div>

</div><!-- /.details-container -->

<!-- Floating Bottom Sticky Bar -->
<div class="floating-action-bar">
    <div class="floating-inner-wrap">
        <div class="floating-total-left">
            <span class="floating-total-label">Running Total</span>
            <span class="floating-total-val">{{ restaurant_currency_symbol($restaurant_details ?? null) }}{{ number_format($grandTotal, 2) }}</span>
        </div>

        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
            @if(!empty($custUpiLink))
                <a href="{{ $custUpiLink }}" id="btnFloatingMakePayment" class="btn-order-more-master" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); box-shadow: 0 4px 14px rgba(16, 185, 129, 0.3);">
                    <i class="fas fa-wallet"></i>
                    <span>Make Payment</span>
                </a>
            @endif
            @if(!$isOrderDone)
                <button type="button" class="btn-call-waiter-bar" id="btnCallWaiterBar" onclick="callWaiterFromDetails({{ $orderRecordId }})" title="Call waiter to assist your table">
                    <i class="fas fa-bell"></i>
                    <span>Call Waiter</span>
                </button>
            @endif
            @if($tableId && $restaurantId && !$isOrderDone)
                <a href="{{ route('temp.order.create', [$tableId, $restaurantId]) }}" class="btn-order-more-master">
                    <i class="fas fa-plus-circle"></i>
                    <span>Order More</span>
                </a>
            @else
                <a href="{{ route('temp.order.fresh', [$tableId, $restaurantId]) }}" class="btn-order-more-master" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                    <i class="fas fa-plus-circle"></i>
                    <span>Start Fresh Order</span>
                </a>
            @endif
        </div>
    </div>
</div>

<div id="toastNotification" class="toast-popup">
    <i class="fas fa-check-circle text-success"></i>
    <span id="toastMessage">Success</span>
</div>

<script>
    const orderId = {{ $orderRecordId }};

    function showToast(msg, isSuccess = true) {
        const toast = document.getElementById('toastNotification');
        const text = document.getElementById('toastMessage');
        if (!toast || !text) return;
        text.textContent = msg;
        toast.querySelector('i').className = isSuccess ? 'fas fa-check-circle text-success' : 'fas fa-exclamation-triangle text-danger';
        toast.classList.add('show');
        setTimeout(() => toast.classList.remove('show'), 3200);
    }

    function callWaiterFromDetails(orderId) {
        const btn = document.getElementById('btnCallWaiterBar');
        if (!btn || btn.disabled) return;

        const origHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>Calling...</span>';
        btn.disabled = true;

        fetch("{{ route('temp.order.call_waiter') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                order_id: orderId,
                _token: '{{ csrf_token() }}'
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.status) {
                showToast(data.message || 'Waiter has been called! Someone will assist you shortly.', true);
                btn.innerHTML = '<i class="fas fa-check-circle"></i> <span>Called</span>';

                let count = 45;
                const timer = setInterval(() => {
                    count--;
                    if (count <= 0) {
                        clearInterval(timer);
                        btn.innerHTML = origHtml;
                        btn.disabled = false;
                    } else {
                        btn.innerHTML = `<i class="fas fa-bell"></i> <span>Wait (${count}s)</span>`;
                    }
                }, 1000);
            } else {
                showToast(data.message || 'Failed to call waiter. Please try again.', false);
                btn.innerHTML = origHtml;
                btn.disabled = false;
            }
        })
        .catch(() => {
            showToast('Network error calling waiter. Please try again.', false);
            btn.innerHTML = origHtml;
            btn.disabled = false;
        });
    }

    // Cancel a pending dish item
    function cancelPendingDish(itemId) {
        if (!confirm('Are you sure you want to cancel this pending dish?')) {
            return;
        }

        const row = document.getElementById('dishRow_' + itemId);
        const btn = row ? row.querySelector('.btn-cancel-pending') : null;
        if (btn) {
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Cancelling...';
            btn.disabled = true;
        }

        fetch("{{ url('/order-customer/item/delete') }}/" + itemId, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                _token: '{{ csrf_token() }}'
            })
        })
        .then(async res => {
            const data = await res.json().catch(() => null);
            if (!res.ok) {
                const errMsg = (data && data.message) ? data.message : ('Error ' + res.status);
                throw new Error(errMsg);
            }
            return data;
        })
        .then(data => {
            if (data && data.status) {
                showToast(data.message || 'Item cancelled successfully.');
                if (data.order_cancelled && data.redirect) {
                    setTimeout(() => {
                        window.location.href = data.redirect;
                    }, 800);
                    return;
                }
                if (row) {
                    row.style.opacity = '0';
                    row.style.transform = 'translateX(20px)';
                    row.style.transition = 'all 0.3s ease';
                    setTimeout(() => {
                        row.remove();
                        setTimeout(() => window.location.reload(), 500);
                    }, 300);
                } else {
                    window.location.reload();
                }
            } else {
                alert((data && data.message) ? data.message : 'Could not cancel item.');
                if (btn) {
                    btn.innerHTML = '<i class="fas fa-trash-alt"></i> Cancel';
                    btn.disabled = false;
                }
            }
        })
        .catch(err => {
            alert(err.message || 'Error while cancelling item.');
            if (btn) {
                btn.innerHTML = '<i class="fas fa-trash-alt"></i> Cancel';
                btn.disabled = false;
            }
        });
    }

    // Manual on-demand status refresh (no continuous background polling)
    function manualRefreshOrderDetails(btn) {
        if (!orderId) return;
        const icon = btn ? btn.querySelector('i') : document.querySelector('.btn-refresh-status i');
        if (icon) icon.classList.add('fa-spin');
        if (btn) btn.disabled = true;

        fetch("{{ route('order.status.check', ':id') }}".replace(':id', orderId) + '?type=main')
            .then(res => res.json())
            .then(data => {
                if (icon) icon.classList.remove('fa-spin');
                if (btn) btn.disabled = false;
                if (!data.status) return;

                // If order completed or closed by restaurant:
                if (data.is_completed) {
                    showToast('Dining completed by restaurant. Reloading...');
                    setTimeout(() => window.location.reload(), 1200);
                    return;
                }

                // Update each dish's kitchen status badge & lock state
                if (data.items && Array.isArray(data.items)) {
                    data.items.forEach(itm => {
                        const badgeWrap = document.getElementById('dishStatusWrap_' + itm.id);
                        const actionWrap = document.getElementById('dishActionWrap_' + itm.id);

                        if (badgeWrap) {
                            const statusUpper = (itm.order_status || '').toUpperCase();
                            const isBar = itm.bar_variation_name || itm.bar_variation_ml || itm.is_bar;

                            if (statusUpper === 'SERVED') {
                                const iconClass = isBar ? 'fa-wine-glass-alt' : 'fa-check-double';
                                badgeWrap.innerHTML = '<span class="dish-status-tag status-served" id="statusBadge_' + itm.id + '"><i class="fas ' + iconClass + '"></i> Served</span>';
                            } else if (statusUpper === 'DONE' || statusUpper === 'COOKED' || statusUpper === 'COMPLETED') {
                                const label = isBar ? 'Served' : 'Cooked';
                                badgeWrap.innerHTML = '<span class="dish-status-tag status-done" id="statusBadge_' + itm.id + '"><i class="fas fa-check-circle"></i> ' + label + '</span>';
                            } else if (statusUpper === 'READY') {
                                badgeWrap.innerHTML = '<span class="dish-status-tag status-ready" id="statusBadge_' + itm.id + '"><i class="fas fa-bell"></i> Ready</span>';
                            } else if (statusUpper === 'COOKING' || statusUpper === 'PREPARING' || statusUpper === 'POURING') {
                                const iconClass = isBar ? 'fa-cocktail' : 'fa-fire-burner';
                                const label = isBar ? 'Preparing' : 'Cooking';
                                badgeWrap.innerHTML = '<span class="dish-status-tag status-cooking" id="statusBadge_' + itm.id + '"><i class="fas ' + iconClass + '"></i> ' + label + '</span>';
                            } else {
                                badgeWrap.innerHTML = '<span class="dish-status-tag status-pending" id="statusBadge_' + itm.id + '"><i class="fas fa-hourglass-half"></i> Pending</span>';
                            }
                        }

                        if (actionWrap) {
                            const statusUpper = (itm.order_status || '').toUpperCase();
                            if (statusUpper === 'PENDING') {
                                actionWrap.innerHTML = '<button type="button" class="btn-cancel-pending" onclick="cancelPendingDish(' + itm.id + ')"><i class="fas fa-trash-alt"></i> Cancel</button>';
                            } else {
                                actionWrap.innerHTML = '<span class="badge-locked-state" title="Kitchen is actively preparing this dish and it cannot be cancelled."><i class="fas fa-lock"></i> Locked</span>';
                            }
                        }
                    });
                    showToast('Kitchen status refreshed successfully!');
                }
            })
            .catch(err => {
                if (icon) icon.classList.remove('fa-spin');
                if (btn) btn.disabled = false;
                showToast('Could not refresh status. Please try again.');
            });
    }
</script>

</body>
</html>
