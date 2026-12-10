<!DOCTYPE html>
<html lang="en">
<head>
    <title>Order Details | #{{ $order->order_id ?? $order->id }}</title>
    @include('includes.style')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <style>
        :root {
            --primary: #2c3e50;
            --secondary: #3498db;
            --success: #27ae60;
            --danger: #e74c3c;
            --warning: #f39c12;
            --info: #17a2b8;
            --purple: #8b5cf6;
            --pink: #ec489a;
            --orange: #f97316;
            --light: #f8f9fa;
            --dark: #1e293b;
            --gray: #64748b;
        }

        body {
            background: linear-gradient(135deg, #f5f7fb 0%, #eef2f8 100%);
            font-family: 'Inter', 'Segoe UI', sans-serif;
        }

        /* Page Header */
        .page-header-custom {
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
            border-radius: 20px;
            padding: 24px 30px;
            margin-bottom: 28px;
            position: relative;
            overflow: hidden;
        }
        
        .page-header-custom::before {
            content: '';
            position: absolute;
            top: -30%;
            right: -10%;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(52,152,219,0.15), transparent);
            border-radius: 50%;
        }

        .page-header-custom h3 {
            color: white;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .page-header-custom .order-badge {
            background: rgba(255,255,255,0.15);
            padding: 6px 15px;
            border-radius: 30px;
            font-size: 0.85rem;
            color: #a5f3fc;
        }

        /* Cards */
        .card-modern {
            background: white;
            border: none;
            border-radius: 20px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
            margin-bottom: 25px;
            transition: all 0.3s ease;
            overflow: hidden;
        }

        .card-modern:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.12);
        }

        .card-header-modern {
            background: white;
            border-bottom: 2px solid #eef2f8;
            padding: 18px 24px;
        }

        .card-header-modern h5 {
            margin: 0;
            font-weight: 700;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-header-modern h5 i {
            color: var(--secondary);
            font-size: 1.2rem;
        }

        /* Info Grid */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            padding: 20px;
        }

        .info-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 12px;
            background: #f8fafc;
            border-radius: 14px;
            transition: all 0.3s;
        }

        .info-item:hover {
            background: #f1f5f9;
            transform: translateX(3px);
        }

        .info-icon {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, var(--secondary), #2980b9);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }

        .info-content {
            flex: 1;
        }

        .info-label {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--gray);
            margin-bottom: 4px;
        }

        .info-value {
            font-weight: 700;
            color: var(--dark);
            font-size: 1rem;
        }

        /* Status Badges */
        .badge-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            border-radius: 30px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .badge-paid { background: linear-gradient(135deg, #10b981, #059669); color: white; }
        .badge-pending { background: linear-gradient(135deg, #f59e0b, #d97706); color: white; }
        .badge-misc { background: linear-gradient(135deg, #8b5cf6, #7c3aed); color: white; }
        .badge-dinein { background: linear-gradient(135deg, #3b82f6, #2563eb); color: white; }
        .badge-delivery { background: linear-gradient(135deg, #f97316, #ea580c); color: white; }
        .badge-takeaway { background: linear-gradient(135deg, #10b981, #059669); color: white; }
        .badge-gst { background: linear-gradient(135deg, #8b5cf6, #7c3aed); color: white; }
        .badge-non-gst { background: #64748b; color: white; }

        /* Items Table */
        .items-table {
            width: 100%;
            border-collapse: collapse;
        }

        .items-table thead th {
            background: #f1f5f9;
            padding: 14px 16px;
            font-weight: 600;
            font-size: 0.8rem;
            color: var(--dark);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .items-table tbody td {
            padding: 14px 16px;
            border-bottom: 1px solid #eef2f8;
            vertical-align: middle;
        }

        .items-table tbody tr:hover {
            background: #f8fafc;
        }

        .item-name {
            font-weight: 600;
            color: var(--dark);
        }

        .item-category {
            font-size: 0.7rem;
            color: var(--gray);
        }

        .item-addons-box {
            margin-top: 6px;
            padding: 6px 10px;
            background: #f8fafc;
            border-left: 3px solid #6366f1;
            border-radius: 6px;
            font-size: 0.78rem;
            max-width: 320px;
        }

        .item-addons-header {
            font-weight: 600;
            color: #475569;
            margin-bottom: 4px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .addon-line {
            display: flex;
            align-items: center;
            gap: 6px;
            color: #334155;
            padding: 2px 0;
        }

        .addon-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            display: inline-block;
            flex-shrink: 0;
        }

        .addon-dot.veg { background: #16a34a; }
        .addon-dot.nonveg { background: #dc2626; }

        .addon-qty {
            font-weight: 700;
            color: #6366f1;
            background: #ede9fe;
            padding: 1px 5px;
            border-radius: 4px;
            font-size: 0.7rem;
        }

        .addon-price {
            color: #64748b;
        }

        .addon-cost {
            font-weight: 600;
            color: #0f172a;
            margin-left: auto;
        }

        .base-price-hint {
            font-size: 0.72rem;
            color: #94a3b8;
            margin-top: 3px;
        }

        /* Payment Table */
        .payment-method-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        
        .method-cash { background: #10b98120; color: #10b981; }
        .method-upi { background: #3b82f620; color: #3b82f6; }
        .method-card { background: #8b5cf620; color: #8b5cf6; }
        .method-bank { background: #f59e0b20; color: #f59e0b; }
        .method-other { background: #64748b20; color: #64748b; }

        /* GST Info Box */
        .gst-info-box {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 12px;
            padding: 12px 15px;
            margin-bottom: 15px;
        }
        .non-gst-info-box {
            background: #fef3c7;
            border: 1px solid #fde68a;
            border-radius: 12px;
            padding: 12px 15px;
            margin-bottom: 15px;
        }

        /* Summary Section */
        .summary-container {
            background: linear-gradient(135deg, #f8fafc, #f1f5f9);
            border-radius: 20px;
            padding: 20px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .summary-row:last-child {
            border-bottom: none;
        }

        .summary-label {
            color: var(--gray);
            font-size: 0.9rem;
        }

        .summary-value {
            font-weight: 600;
            color: var(--dark);
        }

        .summary-total {
            background: linear-gradient(135deg, var(--primary), #34495e);
            border-radius: 16px;
            padding: 18px;
            margin-top: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .summary-total .label {
            color: white;
            font-weight: 600;
        }

        .summary-total .value {
            color: white;
            font-weight: 800;
            font-size: 1.3rem;
        }

        .final-total {
            background: linear-gradient(135deg, var(--success), #059669);
        }

        /* Payment Card */
        .payment-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            margin-top: 20px;
            border-left: 4px solid var(--success);
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .btn-action {
            padding: 10px 24px;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-action:hover {
            transform: translateY(-2px);
        }
        
        .btn-add-payment {
            background: linear-gradient(135deg, #FF6A00, #FF8C42);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 8px;
            font-weight: 600;
        }
        
        .btn-add-payment:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(255,106,0,0.3);
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1050;
            overflow-x: hidden;
            overflow-y: auto;
        }
        
        .modal.show {
            display: block;
        }
        
        .modal-dialog {
            position: relative;
            width: auto;
            margin: 1.75rem auto;
            max-width: 500px;
        }
        
        .modal-content {
            position: relative;
            background-color: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        }
        
        .modal-header {
            padding: 16px 20px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-body {
            padding: 20px;
        }
        
        .modal-footer {
            padding: 16px 20px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        
        .close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            padding: 0;
            margin: 0;
        }
        
        .toast-success {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #10b981;
            color: white;
            padding: 12px 20px;
            border-radius: 8px;
            z-index: 9999;
            animation: slideIn 0.3s ease;
        }
        
        .toast-error {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #ef4444;
            color: white;
            padding: 12px 20px;
            border-radius: 8px;
            z-index: 9999;
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .page-header-custom {
                padding: 20px;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .btn-action {
                justify-content: center;
            }
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .card-modern {
            animation: fadeInUp 0.5s ease-out;
        }

        /* Discount Badge */
        .discount-badge {
            background: linear-gradient(135deg, #f97316, #ea580c);
            color: white;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
        }
    </style>
</head>

<body>
@include('includes.sidebar')

<div class="pc-container">
    <div class="pc-content">
        <!-- Page Header -->
        <div class="page-header-custom">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <h3><i class="fas fa-receipt me-2"></i>Order Details</h3>
                    <div class="order-badge mt-2">
                        <i class="fas fa-hashtag me-1"></i> {{ $order->order_id ?? $order->id }}
                    </div>
                </div>
                <div>
                    <span class="badge-status {{ $order->payment_status == 'PAID' ? 'badge-paid' : ($order->payment_status == 'PENDING' ? 'badge-pending' : 'badge-misc') }}">
                        <i class="fas {{ $order->payment_status == 'PAID' ? 'fa-check-circle' : ($order->payment_status == 'PENDING' ? 'fa-clock' : 'fa-exclamation-triangle') }}"></i>
                        {{ ucfirst($order->payment_status) }}
                    </span>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Left Column -->
            <div class="col-lg-4">
                <!-- Order Info Card -->
                <div class="card-modern">
                    <div class="card-header-modern">
                        <h5><i class="fas fa-info-circle"></i> Order Information</h5>
                    </div>
                    <div class="info-grid">
                        <div class="info-item">
                            <div class="info-icon"><i class="fas fa-calendar-alt"></i></div>
                            <div class="info-content">
                                <div class="info-label">Order Date</div>
                                <div class="info-value">{{ $order->created_at->format('d M Y, h:i A') }}</div>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-icon"><i class="fas fa-utensils"></i></div>
                            <div class="info-content">
                                <div class="info-label">Order Type</div>
                                <div class="info-value">
                                    @php
                                        $normType = strtoupper($order->order_type ?? 'DINE_IN');
                                    @endphp
                                    @if($normType === 'DELIVERY')
                                        <span class="badge-status badge-delivery" style="padding: 3px 10px; font-size: 0.7rem;">
                                            <i class="fas fa-motorcycle"></i> Home Delivery
                                        </span>
                                    @elseif($normType === 'DINE_IN')
                                        <span class="badge-status badge-dinein" style="padding: 3px 10px; font-size: 0.7rem;">
                                            <i class="fas fa-chair"></i> Dine In
                                        </span>
                                    @else
                                        <span class="badge-status badge-takeaway" style="padding: 3px 10px; font-size: 0.7rem;">
                                            <i class="fas fa-box"></i> Takeaway
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        @if($order->table)
                        <div class="info-item">
                            <div class="info-icon"><i class="fas fa-table"></i></div>
                            <div class="info-content">
                                <div class="info-label">Table</div>
                                <div class="info-value">{{ $order->table->name }}</div>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>

                <!-- Customer Info Card -->
                <div class="card-modern">
                    <div class="card-header-modern">
                        <h5><i class="fas fa-user-circle"></i> Customer Details</h5>
                    </div>
                    <div class="info-grid" style="grid-template-columns: 1fr;">
                        <div class="info-item">
                            <div class="info-icon" style="background: linear-gradient(135deg, #8b5cf6, #7c3aed);">
                                <i class="fas fa-user"></i>
                            </div>
                            <div class="info-content">
                                <div class="info-label">Customer Name</div>
                                <div class="info-value">{{ $order->customer_name ?? 'Walk-in Customer' }}</div>
                            </div>
                        </div>
                        @if($order->customer_phone)
                        <div class="info-item">
                            <div class="info-icon" style="background: linear-gradient(135deg, #10b981, #059669);">
                                <i class="fas fa-phone-alt"></i>
                            </div>
                            <div class="info-content">
                                <div class="info-label">Phone Number</div>
                                <div class="info-value">{{ $order->customer_phone }}</div>
                            </div>
                        </div>
                        @endif
                        <div class="info-item">
                            <div class="info-icon" style="background: linear-gradient(135deg, #f59e0b, #d97706);">
                                <i class="fas fa-user-tie"></i>
                            </div>
                            <div class="info-content">
                                <div class="info-label">Order Taken By</div>
                                <div class="info-value">{{ $order->user ? $order->user->name : 'System' }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Delivery Address & Map Pin Card (Zero API Key Cost) -->
                @if(strtoupper($order->order_type ?? '') === 'DELIVERY' || !empty($order->delivery_address) || (!empty($order->delivery_latitude) && !empty($order->delivery_longitude)))
                <div class="card-modern">
                    <div class="card-header-modern d-flex justify-content-between align-items-center">
                        <h5><i class="fas fa-motorcycle text-primary"></i> Delivery Location</h5>
                        <span class="badge badge-delivery" style="padding: 3px 8px; font-size: 0.68rem;">HOME DELIVERY</span>
                    </div>
                    <div class="p-3">
                        <div class="d-flex align-items-start gap-2 mb-2">
                            <i class="fas fa-map-marker-alt text-danger mt-1"></i>
                            <div>
                                <div class="small fw-bold text-dark">{{ $order->delivery_address ?: 'Address not specified' }}</div>
                                @if($order->delivery_latitude && $order->delivery_longitude)
                                    <div class="small text-muted font-monospace mt-1">
                                        GPS: {{ number_format($order->delivery_latitude, 6) }}, {{ number_format($order->delivery_longitude, 6) }}
                                    </div>
                                @endif
                            </div>
                        </div>

                        @if($order->delivery_latitude && $order->delivery_longitude)
                            <!-- Zero API Cost Interactive Map (OpenStreetMap / Leaflet tiles) -->
                            <div class="delivery-map-embed mt-2" style="border-radius: 12px; overflow: hidden; border: 1.5px solid #e2e8f0;">
                                <iframe 
                                    width="100%" 
                                    height="200" 
                                    frameborder="0" 
                                    scrolling="no" 
                                    marginheight="0" 
                                    marginwidth="0" 
                                    src="https://www.openstreetmap.org/export/embed.html?bbox={{ $order->delivery_longitude - 0.005 }}%2C{{ $order->delivery_latitude - 0.003 }}%2C{{ $order->delivery_longitude + 0.005 }}%2C{{ $order->delivery_latitude + 0.003 }}&amp;layer=mapnik&amp;marker={{ $order->delivery_latitude }}%2C{{ $order->delivery_longitude }}"
                                    style="display: block;">
                                </iframe>
                            </div>
                            <div class="mt-2 text-end">
                                <a href="https://maps.google.com/?q={{ $order->delivery_latitude }},{{ $order->delivery_longitude }}" target="_blank" class="btn btn-sm btn-outline-primary" style="border-radius: 8px; font-size: 0.76rem; font-weight: 700;">
                                    <i class="fas fa-external-link-alt me-1"></i> Open Google Maps Direction
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
                @endif

                <!-- Remarks Card -->
                @if($order->remarks)
                <div class="card-modern">
                    <div class="card-header-modern">
                        <h5><i class="fas fa-sticky-note"></i> Remarks</h5>
                    </div>
                    <div class="p-4">
                        <p class="mb-0 text-muted"><i class="fas fa-quote-left me-2"></i> {{ $order->remarks }}</p>
                    </div>
                </div>
                @endif

                <!-- GST Info Box -->
                @php
                    $isGstBill = ($order->is_gst_bill ?? 'NO') == 'YES';
                    $gstPercentage = $order->restaurant_gst_percentage ?? 0;
                @endphp
                @if($isGstBill)
                <div class="gst-info-box">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <i class="fas fa-file-invoice-dollar text-success fa-lg"></i>
                            <strong class="ml-2">GST Bill</strong>
                        </div>
                        <div>
                            @if($order->restaurant_gstin && (!$order->restaurant || $order->restaurant->shouldShowGstinOnBill()))
                            <span class="badge badge-success">GSTIN: {{ $order->restaurant_gstin }}</span>
                            @endif
                            <span class="badge badge-info ml-1">GST: {{ $gstPercentage }}%</span>
                        </div>
                    </div>
                </div>
                @else
                <div class="non-gst-info-box">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <i class="fas fa-receipt text-muted fa-lg"></i>
                            <strong class="ml-2">Non-GST Bill</strong>
                        </div>
                        <div>
                            <span class="badge badge-secondary">No GST Applicable</span>
                        </div>
                    </div>
                </div>
                @endif
            </div>

            <!-- Right Column -->
            <div class="col-lg-8">
                <!-- Order Items Card -->
                <div class="card-modern">
                    <div class="card-header-modern">
                        <h5><i class="fas fa-list-ul"></i> Order Items <span class="badge bg-secondary ms-2">{{ count($order->items) }} Items</span></h5>
                    </div>
                    <div class="table-responsive">
                        <table class="items-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Item</th>
                                    <th>Qty</th>
                                    <th>Price</th>
                                    <th>Discount</th>
                                    @if($isGstBill)
                                    <th>GST</th>
                                    @endif
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php 
                                    $subtotal = 0;
                                    $gstTotal = 0;
                                    $discountTotal = 0;
                                @endphp
                                @foreach ($order->items as $index => $item)
                                @php
                                    $itemDiscount = $item->item_discount_percentage ?? 0;
                                    $originalPrice = $item->price;
                                    $discountedPrice = $item->discounted_price ?? ($originalPrice - ($originalPrice * $itemDiscount / 100));
                                    $quantity = $item->quantity;
                                    $addons = $item->addons_list ?? [];
                                    $isAddonItem = empty($item->subcategory_id);
                                    $hasAddons = !$isAddonItem && !empty($addons) && count($addons) > 0;
                                    $addonsCost = 0;
                                    if ($hasAddons) {
                                        foreach ($addons as $a) {
                                            $addonsCost += (floatval($a['price'] ?? 0) * intval($a['qty'] ?? $a['quantity'] ?? 1));
                                        }
                                    }
                                    $lineOriginal = $isAddonItem ? ($originalPrice * $quantity) : (($originalPrice * $quantity) + $addonsCost);
                                    $taxableAmount = $item->taxable_amount ?? ($isAddonItem ? ($discountedPrice * $quantity) : (($discountedPrice * $quantity) + $addonsCost));
                                    
                                    // Use stored GST amount or calculate
                                    $itemGst = $item->gst_amount ?? 0;
                                    $gstRate = $item->gst_rate ?? 0;
                                    $itemTotal = $item->total_amount ?? ($taxableAmount + $itemGst);
                                    
                                    $subtotal += $lineOriginal;
                                    $gstTotal += $itemGst;
                                    $discountTotal += ($originalPrice * $itemDiscount / 100) * $quantity;
                                    $basePrice = $item->subcategory->price ?? $originalPrice;
                                @endphp
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>
                                        <div class="item-name">
                                            @if(!empty($item->bar_variation_id) || floatval($item->vat_rate ?? 0) > 0 || (isset($item->subcategory) && strtoupper($item->subcategory->food_type ?? '') === 'BAR'))
                                                <span class="badge bg-warning-subtle text-dark border border-warning me-1 px-1.5 py-0.5" style="font-size: 0.65rem;"><i class="fa-solid fa-wine-bottle text-warning"></i> BAR</span>
                                            @endif
                                            {{ $item->subcategory->name ?? 'Custom Item' }}
                                            @if($item->is_raw_dish || !empty($item->formatted_weight))
                                                <span class="badge bg-light text-primary border border-primary-subtle ms-1" style="font-size: 0.72rem; font-weight: 600;">
                                                    <i class="fa-solid fa-weight-scale me-1"></i>{{ $item->formatted_weight }}
                                                </span>
                                            @endif
                                            @if(!empty($item->bar_variation_name))
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-1" style="font-size: 0.72rem;">{{ $item->bar_variation_name }}</span>
                                            @elseif(!empty($item->bar_variation_ml))
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-1" style="font-size: 0.72rem;">{{ $item->bar_variation_ml }}ml</span>
                                            @endif
                                        </div>
                                        @if(!empty($item->subcategory->category->name))
                                            <div class="item-category">{{ $item->subcategory->category->name }}</div>
                                        @endif
                                        @if($hasAddons)
                                            <div class="item-addons-box">
                                                <div class="item-addons-header">
                                                    <i class="fa-solid fa-puzzle-piece text-primary"></i> Add-ons ({{ count($addons) }})
                                                </div>
                                                @foreach($addons as $a)
                                                    @php
                                                        $aQty = $a['qty'] ?? $a['quantity'] ?? 1;
                                                        $aPrice = floatval($a['price'] ?? 0);
                                                        $aTotal = $aPrice * $aQty;
                                                        $isNonVeg = isset($a['food_type']) && in_array(strtoupper($a['food_type']), ['NON-VEG', 'NONVEG']);
                                                    @endphp
                                                    <div class="addon-line">
                                                        <span class="addon-dot {{ $isNonVeg ? 'nonveg' : 'veg' }}"></span>
                                                        <span class="addon-name">{{ $a['name'] ?? 'Add-on' }}</span>
                                                        <span class="addon-price">({{ restaurant_currency_symbol() }}{{ number_format($aPrice, 2) }})</span>
                                                        <span class="addon-qty">x{{ $aQty }}</span>
                                                        <span class="addon-cost">+{{ restaurant_currency_symbol() }}{{ number_format($aTotal, 2) }}</span>
                                                    </div>
                                                @endforeach
                                            </div>
                                            <div class="base-price-hint">
                                                Base: {{ restaurant_currency_symbol() }}{{ number_format($basePrice, 2) }} • Unit: {{ restaurant_currency_symbol() }}{{ number_format($originalPrice, 2) }}
                                            </div>
                                        @endif
                                    </td>
                                    <td>{{ $quantity }}</td>
                                    <td>
                                        @if($itemDiscount > 0)
                                            <del class="text-muted">{{ restaurant_currency_symbol() }}{{ number_format($originalPrice, 2) }}</del><br>
                                            <span class="text-success">{{ restaurant_currency_symbol() }}{{ number_format($discountedPrice, 2) }}</span>
                                        @else
                                            {{ restaurant_currency_symbol() }}{{ number_format($originalPrice, 2) }}
                                        @endif
                                    </td>
                                    <td>
                                        @if($itemDiscount > 0)
                                            <span class="discount-badge">{{ $itemDiscount }}% OFF</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    @if($isGstBill)
                                    <td class="text-center">
                                        {{ $gstRate }}%
                                        <br><small class="text-muted">{{ restaurant_currency_symbol() }}{{ number_format($itemGst, 2) }}</small>
                                    </td>
                                    @endif
                                    <td class="text-end">
                                        <strong class="text-primary">{{ restaurant_currency_symbol() }}{{ number_format($itemTotal, 2) }}</strong>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Payment History Section -->
                <div class="card-modern">
                    <div class="card-header-modern">
                        <h5><i class="fas fa-history"></i> Payment History</h5>
                        
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered" id="paymentTable">
                            <thead class="thead-light">
                                <tr>
                                    <th>#</th>
                                    <th>Date</th>
                                    <th>Amount ({{ restaurant_currency_symbol() }})</th>
                                    <th>Payment Method</th>
                                    <th>Transaction No</th>
                                    <th>Remarks</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="paymentTableBody">
                                @forelse($payments as $index => $payment)
                                <tr>
                                    <td>{{ $index + 1 }}</div>
                                    <td>{{ $payment->payment_date->format('d M Y, h:i A') }}</div>
                                    <td><strong>{{ restaurant_currency_symbol() }}{{ number_format($payment->amount, 2) }}</strong></div>
                                    <td>
                                        <span class="payment-method-badge method-{{ strtolower(str_replace(' ', '_', $payment->payment_method)) }}">
                                            {{ $payment->payment_method }}
                                        </span>
                                    </div>
                                    <td>{{ $payment->transaction_no ?? '-' }}</div>
                                    <td>{{ $payment->remarks ?? '-' }}</div>
                                    <td>
                                        <button class="btn btn-sm btn-danger delete-payment" 
                                                data-id="{{ $payment->id }}"
                                                data-amount="{{ $payment->amount }}">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </tr>
                                @empty
                                <tr id="noPaymentsRow">
                                    <td colspan="7" class="text-center py-4">
                                        <i class="fas fa-credit-card fa-2x text-muted mb-2 d-block"></i>
                                        No payments recorded yet
                                    </div>
                                </tr>
                                @endforelse
                            </tbody>
                            <tfoot class="thead-light">
                                <tr>
                                    <th colspan="2" class="text-end">Total:</th>
                                    <th><strong id="totalPaidFooter">{{ restaurant_currency_symbol() }}{{ number_format($totalPaid, 2) }}</strong></th>
                                    <th colspan="4"></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <!-- Billing Summary -->
                <div class="summary-container">
                    <div class="summary-row">
                        <span class="summary-label">Original Subtotal</span>
                        <span class="summary-value">{{ restaurant_currency_symbol() }}{{ number_format($subtotal, 2) }}</span>
                    </div>
                    
                    @if($discountTotal > 0)
                    <div class="summary-row">
                        <span class="summary-label">Item Discount</span>
                        <span class="summary-value text-success">- {{ restaurant_currency_symbol() }}{{ number_format($discountTotal, 2) }}</span>
                    </div>
                    @endif

                    @if(($order->discount ?? 0) > 0 || ($order->discount_percentage ?? 0) > 0)
                    <div class="summary-row">
                        <span class="summary-label">Order Discount{{ (($order->discount_type ?? '') === 'PERCENT' && ($order->discount_percentage ?? 0) > 0) ? ' (' . ($order->discount_percentage) . '%)' : '' }}</span>
                        <span class="summary-value text-success">- {{ restaurant_currency_symbol() }}{{ number_format($order->discount, 2) }}</span>
                    </div>
                    @endif
                    
                    <div class="summary-row">
                        <span class="summary-label">Taxable Amount</span>
                        <span class="summary-value">{{ restaurant_currency_symbol() }}{{ number_format($order->taxable_amount ?? ($subtotal - $discountTotal - ($order->discount ?? 0)), 2) }}</span>
                    </div>
                    
                    @if($isGstBill)
                    <div class="summary-row">
                        <span class="summary-label">GST Total ({{ $gstPercentage }}%)</span>
                        <span class="summary-value">{{ restaurant_currency_symbol() }}{{ number_format($order->gst_amount ?? $gstTotal, 2) }}</span>
                    </div>
                    @endif

                    @if(($order->vat_amount ?? 0) > 0)
                    <div class="summary-row" style="color: #047857;">
                        <span class="summary-label"><i class="fas fa-wine-glass me-1"></i> State VAT (Liquor)</span>
                        <span class="summary-value fw-bold">+ {{ restaurant_currency_symbol() }}{{ number_format($order->vat_amount, 2) }}</span>
                    </div>
                    @endif
                    
                    @php
                        $grandTotal = $order->grand_total;
                        $finalAmount = round($grandTotal);
                        $roundOff = $finalAmount - $grandTotal;
                    @endphp

                    @if(abs($roundOff) > 0)
                    <div class="summary-row">
                        <span class="summary-label">Round Off</span>
                        <span class="summary-value">{{ restaurant_currency_symbol() }}{{ number_format($roundOff, 2) }}</span>
                    </div>
                    @endif
                    
                    <div class="summary-total">
                        <span class="label"><i class="fas fa-rupee-sign me-1"></i> Grand Total</span>
                        <span class="value">{{ restaurant_currency_symbol() }}{{ number_format($grandTotal, 2) }}</span>
                    </div>
                    
                    <div class="summary-total final-total mt-3">
                        <span class="label"><i class="fas fa-check-circle me-1"></i> Final Bill Amount</span>
                        <span class="value">{{ restaurant_currency_symbol() }}{{ number_format($finalAmount, 2) }}</span>
                    </div>

                    <!-- Payment Summary -->
                    <div class="payment-card">
                        <h6 class="mb-3"><i class="fas fa-credit-card me-2"></i>Payment Summary</h6>
                        
                        <div class="d-flex justify-content-between mb-3">
                            <span class="text-muted">Total Paid:</span>
                            <span class="fw-bold text-success">{{ restaurant_currency_symbol() }}{{ number_format($totalPaid, 2) }}</span>
                        </div>
                        
                        @php
                            $balance = $finalAmount - $totalPaid;
                        @endphp
                        
                        @if($balance > 0)
                        <div class="d-flex justify-content-between mb-3">
                            <span class="text-muted">Balance Due:</span>
                            <span class="fw-bold text-danger">{{ restaurant_currency_symbol() }}{{ number_format($balance, 2) }}</span>
                        </div>
                        @endif
                        
                        <div class="alert {{ $balance <= 0 ? 'alert-success' : ($totalPaid > 0 ? 'alert-warning' : 'alert-info') }} mt-2 mb-0">
                            <i class="fas {{ $balance <= 0 ? 'fa-check-circle' : ($totalPaid > 0 ? 'fa-exclamation-triangle' : 'fa-clock') }} me-2"></i>
                            @if($balance <= 0)
                                <strong>Payment Completed:</strong> This order has been fully paid.
                            @elseif($totalPaid > 0)
                                <strong>Partial Payment:</strong> Partially paid, {{ number_format($balance, 2) }} remaining.
                            @else
                                <strong>Payment Pending:</strong> This order requires payment.
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="action-buttons mt-4">
                    <a href="{{ route('order.report.management') }}" class="btn btn-secondary btn-action">
                        <i class="fas fa-arrow-left"></i> Back to Reports
                    </a>
                    <a href="{{ route('order.invoice', $order->id) }}" class="btn btn-success btn-action" target="_blank">
                        <i class="fas fa-print"></i> Print Invoice
                    </a>
                    
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Payment Modal -->
<div id="addPaymentModal" class="modal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus-circle"></i> Add Payment</h5>
                <button type="button" class="close" id="closeModalBtn">&times;</button>
            </div>
            <form id="addPaymentForm">
                @csrf
                <input type="hidden" name="order_id" value="{{ $order->id }}">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Amount <span class="text-danger">*</span></label>
                        <input type="number" name="amount" id="paymentAmount" class="form-control" step="any" min="0" 
                               max="{{ $balance }}" required placeholder="Enter amount" inputmode="decimal" onkeydown="if(['e','E','+','-'].includes(event.key)) event.preventDefault();">
                        <small class="text-muted">Balance Due: {{ restaurant_currency_symbol() }}{{ number_format($balance, 2) }}</small>
                    </div>
                    <div class="form-group">
                        <label>Payment Method <span class="text-danger">*</span></label>
                        <select name="payment_method" id="paymentMethod" class="form-control" required>
                            <option value="">-- Select --</option>
                            <option value="CASH">Cash</option>
                            <option value="UPI">UPI</option>
                            <option value="CARD">Card</option>
                            <option value="BANK_TRANSFER">Bank Transfer</option>
                            <option value="OTHER">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Transaction No (Optional)</label>
                        <input type="text" name="transaction_no" id="transactionNo" class="form-control" placeholder="e.g., UTR number, TXN ID">
                    </div>
                    <div class="form-group">
                        <label>Remarks</label>
                        <textarea name="remarks" id="remarks" class="form-control" rows="2" placeholder="Any notes about this payment"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" id="cancelModalBtn">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="submitPaymentBtn">Add Payment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
@include('includes.script')

<script>
let dataTable = null;
let balanceDue = {{ $balance }};
let orderId = {{ $order->id }};

function showToast(message, isError = false) {
    let toastClass = isError ? 'toast-error' : 'toast-success';
    let toast = $(`<div class="${toastClass}">${message}</div>`);
    $('body').append(toast);
    setTimeout(() => {
        toast.fadeOut(300, function() { $(this).remove(); });
    }, 3000);
}

function openModal() {
    $('#addPaymentModal').addClass('show');
    $('body').css('overflow', 'hidden');
}

function closeModal() {
    $('#addPaymentModal').removeClass('show');
    $('body').css('overflow', 'auto');
    $('#addPaymentForm')[0].reset();
    $('#paymentMethod').val('');
}

function loadPayments() {
    $.ajax({
        url: "{{ route('order.get.payments', $order->id) }}",
        type: "GET",
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                let tbody = $('#paymentTableBody');
                tbody.empty();
                
                if (response.payments.length === 0) {
                    tbody.append(`
                        <tr id="noPaymentsRow">
                            <td colspan="7" class="text-center py-4">
                                <i class="fas fa-credit-card fa-2x text-muted mb-2 d-block"></i>
                                No payments recorded yet
                             </div>
                         </div>
                    `);
                } else {
                    response.payments.forEach((payment, index) => {
                        let methodClass = payment.payment_method.toLowerCase().replace('_', '');
                        let paymentDate = new Date(payment.payment_date);
                        let dateStr = paymentDate.toLocaleString();
                        
                        tbody.append(`
                            <tr>
                                <td>${index + 1}</div>
                                <td>${dateStr}</div>
                                <td><strong>{{ restaurant_currency_symbol() }}${parseFloat(payment.amount).toFixed(2)}</strong></div>
                                <td>
                                    <span class="payment-method-badge method-${methodClass}">
                                        ${payment.payment_method}
                                    </span>
                                 </div>
                                <td>${payment.transaction_no || '-'}</div>
                                <td>${payment.remarks || '-'}</div>
                                <td>
                                    <button class="btn btn-sm btn-danger delete-payment" 
                                            data-id="${payment.id}"
                                            data-amount="${payment.amount}">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                 </div>
                            </tr>
                        `);
                    });
                }
                
                $('#totalPaidFooter').text(`{{ restaurant_currency_symbol() }}${response.total_paid.toFixed(2)}`);
                balanceDue = response.balance_due;
                $('#paymentAmount').attr('max', balanceDue);
                $('.text-muted').html(`Balance Due: {{ restaurant_currency_symbol() }}${balanceDue.toFixed(2)}`);
                
                if (dataTable) {
                    dataTable.destroy();
                }
                dataTable = $('#paymentTable').DataTable({
                    order: [[0, 'desc']],
                    responsive: true,
                    paging: false,
                    searching: false,
                    info: false,
                    destroy: true
                });
            }
        }
    });
}

$(document).ready(function() {
    dataTable = $('#paymentTable').DataTable({
        order: [[0, 'desc']],
        responsive: true,
        paging: false,
        searching: false,
        info: false,
        destroy: true
    });
    
    $('#showAddPaymentModal').click(function() {
        if (balanceDue <= 0) {
            showToast('Order is already fully paid', true);
            return;
        }
        openModal();
    });
    
    $('#closeModalBtn, #cancelModalBtn').click(function() {
        closeModal();
    });
    
    $('#addPaymentModal').click(function(e) {
        if (e.target === this) {
            closeModal();
        }
    });
    
    $('#addPaymentForm').on('submit', function(e) {
        e.preventDefault();
        
        let amount = $('#paymentAmount').val();
        let paymentMethod = $('#paymentMethod').val();
        
        if (!amount || amount <= 0) {
            showToast('Please enter a valid amount', true);
            return;
        }
        
        if (!paymentMethod) {
            showToast('Please select payment method', true);
            return;
        }
        
        let formData = $(this).serialize();
        let submitBtn = $('#submitPaymentBtn');
        
        submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Processing...');
        
        $.ajax({
            url: "{{ route('order.add.payment', $order->id) }}",
            type: "POST",
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    closeModal();
                    loadPayments();
                    showToast(response.message);
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showToast(response.message, true);
                }
            },
            error: function(xhr) {
                let errorMsg = xhr.responseJSON?.message || 'Error adding payment';
                showToast(errorMsg, true);
            },
            complete: function() {
                submitBtn.prop('disabled', false).html('Add Payment');
            }
        });
    });
    
    $(document).on('click', '.delete-payment', function() {
        let paymentId = $(this).data('id');
        let amount = $(this).data('amount');
        
        if (confirm(`Delete payment of {{ restaurant_currency_symbol() }}${amount}? This action cannot be undone.`)) {
            let deleteBtn = $(this);
            deleteBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
            
            $.ajax({
                url: "{{ route('order.delete.payment', '') }}/" + paymentId,
                type: "DELETE",
                data: {
                    _token: "{{ csrf_token() }}"
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        loadPayments();
                        showToast(response.message);
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showToast(response.message, true);
                    }
                },
                error: function() {
                    showToast('Error deleting payment', true);
                },
                complete: function() {
                    deleteBtn.prop('disabled', false).html('<i class="fas fa-trash"></i>');
                }
            });
        }
    });
    
    // Smooth page load animation
    const cards = document.querySelectorAll('.card-modern');
    cards.forEach((card, index) => {
        card.style.animationDelay = (index * 0.1) + 's';
    });
});
</script>

</body>
</html>