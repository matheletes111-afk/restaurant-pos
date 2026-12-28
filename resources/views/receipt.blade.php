<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Receipt #{{ $order->order_id }}</title>
    <link rel="shortcut icon" href="{{ asset('fav_web.png') }}">
    @php
        $thermalPrintSize = $thermal_print_size ?? $restaurant_details->thermal_print_size ?? '80mm';
        $is58mm = ($thermalPrintSize === '58mm');
    @endphp
    <style>
        @page {
            size: {{ $is58mm ? '58mm' : '80mm' }} auto;
            margin: 0;
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            color: #000000 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: {{ $is58mm ? '8px' : '9.5px' }};
            font-weight: 600;
            line-height: 1.3;
            width: 100%;
            margin: 0;
            padding: {{ $is58mm ? '1.5mm 4mm 1.5mm 2mm' : '2mm 5mm 2mm 3mm' }};
            background: #fff;
            color: #000000;
        }
        .receipt {
            width: 100%;
            max-width: {{ $is58mm ? '46mm' : '66mm' }};
            margin: 0 auto;
            background: #fff;
        }
        .center { 
            text-align: center; 
        }
        .left { 
            text-align: left; 
        }
        .right { 
            text-align: right; 
        }
        .bold {
            font-weight: 700;
        }
        .line {
            border-bottom: 1px dashed #000;
            margin: 4px 0;
        }
        .line-dotted {
            border-bottom: 1px dotted #000;
            margin: 3px 0;
        }
        
        /* Header Section */
        .restaurant-name {
            font-size: 12.5px;
            font-weight: 800;
            margin-bottom: 2px;
        }
        .restaurant-details {
            font-size: 8.5px;
            font-weight: 600;
            color: #000;
            margin-bottom: 4px;
            line-height: 1.25;
            word-break: break-word;
        }
        
        /* Order Info */
        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 6px;
            margin: 2px 0;
            font-size: 9.5px;
            font-weight: 600;
        }
        .info-row > span:last-child {
            text-align: right;
            word-break: break-word;
            min-width: 0;
        }
        .info-label {
            font-weight: 700;
            flex-shrink: 0;
        }
        
        /* Items Table */
        .items-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            margin: 4px 0;
            font-variant-numeric: tabular-nums;
        }
        .items-table th {
            text-align: left;
            font-size: 9px;
            font-weight: 700;
            padding: 3px 2px;
            border-bottom: 1px solid #000;
            border-top: 1px solid #000;
        }
        .items-table th.right,
        .items-table td.right {
            text-align: right;
        }
        .items-table td {
            padding: 2.5px 2px;
            vertical-align: top;
            font-size: 9.5px;
            font-weight: 600;
        }
        .item-name {
            font-size: 9.5px;
            font-weight: 700;
            word-break: break-word;
        }
        .item-discount {
            font-size: 8px;
            font-weight: 700;
            color: #000;
        }
        .gst-note {
            font-size: 8px;
            font-weight: 600;
            color: #000;
            padding-top: 0;
        }
        
        /* Totals Section */
        .totals-table {
            width: 100%;
            border-collapse: collapse;
            margin: 4px 0;
            font-variant-numeric: tabular-nums;
        }
        .totals-table td {
            padding: 2px 2px;
            font-size: 9.5px;
            font-weight: 600;
        }
        .totals-table td:last-child {
            text-align: right;
            white-space: nowrap;
        }
        .total-row {
            font-weight: 800;
            font-size: 11px;
            border-top: 1px dashed #000;
        }
        .total-row td {
            padding-top: 4px;
            font-weight: 800;
        }
        
        /* GST Info Box */
        .gst-info,
        .non-gst-info {
            background: transparent;
            padding: 4px;
            margin: 4px 0;
            text-align: center;
            font-size: 8px;
            font-weight: 600;
            border: 1px solid #000;
        }
        
        /* Payment Section */
        .payment-info {
            margin: 4px 0;
            padding: 3px 0;
            background: transparent;
        }
        
        /* Footer */
        .footer {
            margin-top: 6px;
            padding-top: 4px;
            text-align: center;
            font-size: 8.5px;
            font-weight: 600;
            color: #000;
        }
        
        /* Print Optimization */
        @media print {
            body {
                margin: 0;
                padding: {{ $is58mm ? '1.5mm 4.5mm 1.5mm 2mm' : '2mm 5.5mm 2mm 3mm' }} !important;
            }
            .receipt {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                max-width: {{ $is58mm ? '45mm' : '65mm' }} !important;
            }
        }

        @if($is58mm)
        /* 58mm Compact Overrides */
        .restaurant-name { font-size: 10.5px !important; }
        .restaurant-details { font-size: 7.5px !important; line-height: 1.2 !important; }
        .info-row { font-size: 8px !important; margin: 1.5px 0 !important; }
        .items-table th { font-size: 7.5px !important; padding: 2px 1px !important; }
        .items-table td { font-size: 8px !important; padding: 2px 1px !important; }
        .item-name { font-size: 8px !important; }
        .item-discount { font-size: 7px !important; }
        .gst-note { font-size: 7px !important; }
        .totals-table td { padding: 1.5px 1px !important; font-size: 8px !important; }
        .total-row { font-size: 9.5px !important; }
        .total-row td { padding-top: 3px !important; }
        .gst-info, .non-gst-info { font-size: 7px !important; padding: 3px !important; margin: 3px 0 !important; }
        .payment-info { margin: 3px 0 !important; padding: 2px 0 !important; font-size: 7.5px !important; }
        .footer { font-size: 7.5px !important; margin-top: 4px !important; }
        .line { margin: 3px 0 !important; }
        .line-dotted { margin: 2px 0 !important; }
        @endif
    </style>
</head>
<body>
    <div class="receipt">
        <!-- Restaurant Header -->
        <div class="center">
            <div class="restaurant-name">{{ strtoupper($restaurant_details->name ?? 'RESTAURANT') }}</div>
            <div class="restaurant-details">
                {{ $restaurant_details->address ?? '' }}<br>
                @if(!empty($restaurant_details->phone))
                Tel: {{ $restaurant_details->phone }}<br>
                @endif
                @php
                    $showGstin = !empty($restaurant_details->gstin) && (!method_exists($restaurant_details, 'shouldShowGstinOnBill') || $restaurant_details->shouldShowGstinOnBill());
                @endphp
                @if($showGstin)
                <strong>GSTIN:</strong> {{ $restaurant_details->gstin }}
                @endif
                @if(!empty($restaurant_details->vatin))
                @if($showGstin) | @endif
                <strong>VATIN:</strong> {{ $restaurant_details->vatin }}
                @endif
            </div>
        </div>
        
        <div class="line"></div>
        
        <!-- Order Information -->
        <div class="info-row">
            <span class="info-label">Order #:</span>
            <span>{{ $order->order_id ?? $order->id }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Date:</span>
            <span>{{ $order->created_at->format('d/m/Y h:i A') }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Customer:</span>
            <span>{{ $order->customer_name ?: 'Walk-in Guest' }}</span>
        </div>
        @if($order->customer_phone)
        <div class="info-row">
            <span class="info-label">Phone:</span>
            <span>{{ $order->customer_phone }}</span>
        </div>
        @endif
        @php
            $receiptIsDelivery = strtoupper($order->order_type ?? '') === 'DELIVERY' || !empty($order->delivery_address);
        @endphp
        <div class="info-row">
            <span class="info-label">Type:</span>
            <span>{{ $receiptIsDelivery ? 'Home Delivery' : (strtoupper($order->order_type ?? '') === 'DINE_IN' ? 'Dine In' : 'Takeaway') }}</span>
        </div>
        @if($receiptIsDelivery && !empty($order->delivery_address))
        <div class="info-row">
            <span class="info-label">Address:</span>
            <span style="text-align: right; max-width: 70%; word-break: break-word;">{{ $order->delivery_address }}</span>
        </div>
        @elseif($order->table_id && $order->table)
        <div class="info-row">
            <span class="info-label">Table:</span>
            <span>{{ $order->table->name ?? 'Table ' . $order->table_id }}</span>
        </div>
        @endif
        
        <div class="line-dotted"></div>

        @php
            $isGstBill = isset($order->is_gst_bill) && $order->is_gst_bill == 'YES';
            $restaurantGstPercentage = (float)($order->restaurant_gst_percentage ?? 0);

            $foodList = isset($food_order_items) ? $food_order_items : $order->orderItems->filter(function($i) {
                return empty($i->bar_variation_id) && floatval($i->vat_rate ?? 0) <= 0 && (!isset($i->subcategory) || strtoupper($i->subcategory->food_type ?? '') !== 'BAR');
            });

            $barList = isset($bar_order_items) ? $bar_order_items : $order->orderItems->filter(function($i) {
                return !empty($i->bar_variation_id) || floatval($i->vat_rate ?? 0) > 0 || (isset($i->subcategory) && strtoupper($i->subcategory->food_type ?? '') === 'BAR');
            });
        @endphp
        
        <!-- Items Header -->
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 42%;">Item</th>
                    <th class="right" style="width: 12%;">Qty</th>
                    <th class="right" style="width: 23%;">Price</th>
                    <th class="right" style="width: 23%;">Total</th>
                </tr>
            </thead>
            <tbody>
                {{-- 1. Food Items --}}
                @if($foodList && $foodList->count() > 0)
                    @if($barList && $barList->count() > 0)
                    <tr>
                        <td colspan="4" style="font-weight: bold; font-size: 9px; padding-top: 4px; padding-bottom: 2px; color: #333; text-decoration: underline;">
                            -- FOOD &amp; KITCHEN ITEMS --
                        </td>
                    </tr>
                    @endif
                    @foreach($foodList as $item)
                    @php
                        $itemDiscount = (float)($item->item_discount_percentage ?? 0);
                        $originalPrice = (float)$item->price;
                        $discountedPrice = (float)($item->discounted_price ?? ($originalPrice - ($originalPrice * $itemDiscount / 100)));
                        $quantity = (int)$item->quantity;
                        $addons = $item->addons_list;
                        $addonsCost = 0;
                        if (!empty($addons) && is_array($addons)) {
                            foreach ($addons as $a) {
                                $addonsCost += (floatval($a['price'] ?? 0) * intval($a['qty'] ?? $a['quantity'] ?? 1));
                            }
                        }
                        $isAddonItem = empty($item->subcategory_id);
                        $taxableAmount = $item->taxable_amount ?? ($isAddonItem ? ($discountedPrice * $quantity) : (($discountedPrice * $quantity) + $addonsCost));
                        
                        $gstRate = $isGstBill ? (float)($item->gst_rate ?? $restaurantGstPercentage) : 0;
                        $gstAmount = $item->gst_amount ?? (($taxableAmount * $gstRate) / 100);
                        $itemTotal = $taxableAmount + $gstAmount;
                    @endphp
                    <tr>
                        <td class="item-name">
                            {{ \Illuminate\Support\Str::limit($item->subcategory->name ?? 'Item', $is58mm ? 15 : 24) }}
                            @if($item->is_raw_dish || !empty($item->formatted_weight))
                                <div style="font-size: 8px; color: #2563eb; font-weight: 700;">
                                    [{{ $item->formatted_weight }}]
                                </div>
                            @endif
                            @if(!empty($addons) && !$isAddonItem)
                                @foreach($addons as $a)
                                    @php
                                        $aQty = $a['qty'] ?? $a['quantity'] ?? 1;
                                        $aPrice = floatval($a['price'] ?? 0);
                                    @endphp
                                    <div style="font-size: 8px; color: #333; padding-left: 4px; font-weight: 600;">
                                        + {{ $a['name'] ?? 'Addon' }} x{{ $aQty }} ({{ number_format($aPrice * $aQty, 2) }})
                                    </div>
                                @endforeach
                            @endif
                            @if($itemDiscount > 0)
                                <div class="item-discount">-{{ $itemDiscount }}% off</div>
                            @endif
                        </td>
                        <td class="right">{{ $quantity }}</td>
                        <td class="right">
                            @if($itemDiscount > 0)
                                <del>{{ number_format($originalPrice, 2) }}</del><br>
                                {{ number_format($discountedPrice, 2) }}
                            @else
                                {{ number_format($originalPrice, 2) }}
                            @endif
                        </td>
                        <td class="right">{{ number_format($itemTotal, 2) }}</td>
                    </tr>
                    @endforeach
                @endif

                {{-- 2. Bar & Liquor Items (with ML and Peg size separate) --}}
                @if($barList && $barList->count() > 0)
                    <tr>
                        <td colspan="4" style="font-weight: bold; font-size: 9px; padding-top: 6px; padding-bottom: 2px; color: #854d0e; text-decoration: underline;">
                            -- BAR &amp; LIQUOR ITEMS --
                        </td>
                    </tr>
                    @foreach($barList as $bItem)
                    @php
                        $bDiscount = (float)($bItem->item_discount_percentage ?? 0);
                        $bPrice = (float)$bItem->price;
                        $bDiscounted = (float)($bItem->discounted_price ?? ($bPrice - ($bPrice * $bDiscount / 100)));
                        $bQty = (int)$bItem->quantity;
                        $bTaxable = $bItem->taxable_amount ?? ($bDiscounted * $bQty);
                        $bVatRate = floatval($bItem->vat_rate ?? 0);
                        $bVatAmount = $bItem->vat_amount ?? (($bTaxable * $bVatRate) / 100);
                        $bTotal = $bItem->total_amount ?? ($bTaxable + $bVatAmount);

                        $varTitle = $bItem->bar_variation_name;
                        $varMl = !empty($bItem->bar_variation_ml) ? floatval($bItem->bar_variation_ml) : null;
                    @endphp
                    <tr>
                        <td class="item-name">
                            {{ \Illuminate\Support\Str::limit($bItem->subcategory->name ?? 'Liquor Item', $is58mm ? 15 : 24) }}
                            <div style="font-size: 8px; color: #1e293b; font-weight: bold; padding-left: 2px;">
                                [Peg: {{ $varTitle ?: 'Standard' }}@if($varMl) • {{ $varMl }}ml @endif]
                            </div>
                            @if($bDiscount > 0)
                                <div class="item-discount">-{{ $bDiscount }}% off</div>
                            @endif
                        </td>
                        <td class="right">{{ $bQty }}</td>
                        <td class="right">
                            @if($bDiscount > 0)
                                <del>{{ number_format($bPrice, 2) }}</del><br>
                                {{ number_format($bDiscounted, 2) }}
                            @else
                                {{ number_format($bPrice, 2) }}
                            @endif
                        </td>
                        <td class="right">{{ number_format($bTotal, 2) }}</td>
                    </tr>
                    @endforeach
                @endif
            </tbody>
        </table>
        
        <div class="line-dotted"></div>
        
        <!-- Totals Section -->
        @php
            $displaySubtotalVal = (float)($order->total_amount ?? ($original_subtotal ?? 0));
            $orderDiscountAmount = (float)($order->discount ?? 0);
            $orderDiscountPercent = (float)($order->discount_percentage ?? 0);
            $displayTaxableVal = (float)($order->taxable_amount ?? ($total_taxable ?? max(0, $displaySubtotalVal - $orderDiscountAmount)));
            $displayGstVal = (float)($order->gst_amount ?? ($total_gst ?? 0));
            $displayVatVal = (float)($order->vat_amount ?? ($total_vat ?? 0));
            $finalTotal = (float)($order->grand_total ?? ($displayTaxableVal + $displayGstVal + $displayVatVal));
            $roundOff = (float)($order->round_off ?? 0);
            $totalItemDiscount = max(0, $displaySubtotalVal - ($displayTaxableVal + $orderDiscountAmount));
        @endphp
        
        <table class="totals-table">
            @if($displaySubtotalVal > 0)
            <tr>
                <td>Subtotal:</td>
                <td>{{ number_format($displaySubtotalVal, 2) }}</td>
            </tr>
            @endif
            
            @if($totalItemDiscount > 0.01)
            <tr>
                <td>Item Discount:</td>
                <td>- {{ number_format($totalItemDiscount, 2) }}</td>
            </tr>
            @endif
            
            @if($orderDiscountAmount > 0.01)
            <tr>
                <td>Order Disc{{ (($order->discount_type ?? '') === 'PERCENT' && $orderDiscountPercent > 0) ? ' (' . $orderDiscountPercent . '%)' : '' }}:</td>
                <td>- {{ number_format($orderDiscountAmount, 2) }}</td>
            </tr>
            @endif

            <tr>
                <td>Taxable Amount:</td>
                <td>{{ number_format($displayTaxableVal, 2) }}</td>
            </tr>
            
            @if($isGstBill && $displayGstVal > 0)
            <tr>
                <td>GST ({{ $restaurantGstPercentage }}%):</td>
                <td>{{ number_format($displayGstVal, 2) }}</td>
            </tr>
            @endif

            @if($displayVatVal > 0)
            <tr>
                <td>State VAT (Liquor):</td>
                <td>{{ number_format($displayVatVal, 2) }}</td>
            </tr>
            @endif
            
            @if(abs($roundOff) > 0.01)
            <tr>
                <td>Round Off:</td>
                <td>{{ number_format($roundOff, 2) }}</td>
            </tr>
            @endif
            
            <tr class="total-row">
                <td><strong>TOTAL:</strong></td>
                <td><strong>{{ restaurant_currency_symbol($restaurant_details ?? $order->restaurant ?? null) }} {{ number_format($finalTotal, 2) }}</strong></td>
            </tr>
        </table>
        

        
        <div class="line"></div>
        
        <!-- Payment Information -->
        @if($order->payment_status && $order->payment_status != 'PENDING')
        <div class="payment-info">
            <div class="info-row">
                <span class="info-label">Payment:</span>
                <span>{{ ucfirst($order->payment_status) }}</span>
            </div>
            @if($order->payment_method)
            <div class="info-row">
                <span class="info-label">Method:</span>
                <span>{{ $order->payment_method }}</span>
            </div>
            @endif
            @if($order->amount_paid > 0)
            <div class="info-row">
                <span class="info-label">Amount Paid:</span>
                <span>{{ number_format($order->amount_paid, 2) }}</span>
            </div>
            @php
                $balance = $finalTotal - ($order->amount_paid ?? 0);
            @endphp
            @if($balance > 0)
            <div class="info-row">
                <span class="info-label">Balance Due:</span>
                <span>{{ number_format($balance, 2) }}</span>
            </div>
            @endif
            @endif
        </div>
        <div class="line-dotted"></div>
        @endif
        
        <!-- GST Summary for Non-GST Bill -->
        <!-- @if(!$isGstBill)
        <div class="non-gst-info" style="margin-top: 5px;">
            <strong>Note:</strong> This is a Non-GST bill. No tax applicable.
        </div>
        <div class="line-dotted"></div>
        @endif -->
        
        <!-- Remarks -->
        @if($order->remarks && trim($order->remarks) !== '' && $order->remarks !== 'Rapid Bill Checkout')
        <div class="info-row">
            <span class="info-label">Remarks:</span>
            <span>{{ $order->remarks }}</span>
        </div>
        <div class="line-dotted"></div>
        @endif
        
        @if(!empty($restaurant_details->qr_code_image) || !empty($restaurant_details->upi_id))
        <div class="line-dotted"></div>
        <div class="center" style="margin: 8px 0;">
            @if(!empty($restaurant_details->qr_code_image))
            <div style="margin-bottom: 4px;">
                <img src="{{ !empty($isHtmlPrint) ? asset('storage/restaurant/' . $restaurant_details->qr_code_image) : public_path('storage/restaurant/' . $restaurant_details->qr_code_image) }}" style="width: 100px; height: 100px; object-fit: contain; display: inline-block;">
            </div>
            @endif
            @if(!empty($restaurant_details->upi_id))
            <div style="font-size: 9px; font-weight: bold;">
                UPI ID: {{ $restaurant_details->upi_id }}
            </div>
            @endif
        </div>
        @endif
        
        <!-- Footer -->
        <div class="footer">
            Thank you for dining with us!<br>
            We hope to serve you again.<br>
            <span style="font-size: 8px;">** Computer generated receipt **</span>
        </div>
    </div>
</body>
</html>