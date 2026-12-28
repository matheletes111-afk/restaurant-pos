<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>KOT #{{ $item->kot_no ?? $item->id }}</title>
    <link rel="shortcut icon" href="{{ asset('fav_web.png') }}">
    @php
        $thermalPrintSize = $thermal_print_size ?? $restaurant_details->thermal_print_size ?? '80mm';
        $is58mm = ($thermalPrintSize === '58mm');
    @endphp
    <style>
        @page {
            margin: {{ $is58mm ? '2mm 3mm' : '3mm 4mm' }};
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            color: #000000 !important;
        }
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            font-size: {{ $is58mm ? '8px' : '9.5px' }};
            font-weight: bold;
            line-height: 1.3;
            width: 100%;
            margin: 0;
            padding: 0;
            background: #fff;
            color: #000000;
        }
        .kot-receipt {
            width: 100%;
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
            font-weight: bold;
        }
        .line {
            border-bottom: 1px dashed #000;
            margin: 4px 0;
        }
        .line-double {
            border-bottom: 2px solid #000;
            margin: 4px 0;
        }
        
        /* Header Section */
        .restaurant-name {
            font-size: {{ $is58mm ? '10px' : '12px' }};
            font-weight: bold;
            margin-bottom: 3px;
            text-transform: uppercase;
            text-align: center;
        }
        .kot-title {
            font-size: {{ $is58mm ? '9px' : '10.5px' }};
            font-weight: bold;
            margin: 4px 0 6px;
            padding: 3px 4px;
            border: 1px solid #000;
            background: transparent;
            text-transform: uppercase;
            text-align: center;
            letter-spacing: 0.2px;
        }
        
        /* Info Table (DomPDF-safe replacement for flex) */
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4px;
        }
        .info-table td {
            padding: 1.5px 0;
            font-size: {{ $is58mm ? '7.8px' : '9px' }};
            vertical-align: top;
        }
        .info-table td.info-label {
            font-weight: bold;
            text-align: left;
            width: 34%;
            white-space: nowrap;
        }
        .info-table td.info-val {
            font-weight: bold;
            text-align: right;
            width: 66%;
            word-break: break-word;
        }
        
        /* Items Table */
        .items-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            margin: 5px 0;
        }
        .items-table th {
            text-align: left;
            font-size: {{ $is58mm ? '7.8px' : '9px' }};
            font-weight: bold;
            padding: 3px 2px;
            border-bottom: 1px solid #000;
            border-top: 1px solid #000;
        }
        .items-table th.right,
        .items-table td.right {
            text-align: right;
        }
        .items-table td {
            padding: 4px 2px;
            vertical-align: top;
            font-size: {{ $is58mm ? '8px' : '9.5px' }};
            font-weight: bold;
            word-break: break-word;
        }
        .item-name {
            font-size: {{ $is58mm ? '8.5px' : '10px' }};
            font-weight: bold;
        }
        .item-qty {
            font-size: {{ $is58mm ? '9.5px' : '11px' }};
            font-weight: bold;
        }
        
        /* Note Section */
        .note-section {
            margin: 5px 0;
            padding: 4px 5px;
            border: 1px dashed #000;
            background: transparent;
        }
        .note-title {
            font-weight: bold;
            font-size: {{ $is58mm ? '7.5px' : '8.5px' }};
            margin-bottom: 2px;
            text-transform: uppercase;
        }
        .note-text {
            font-size: {{ $is58mm ? '8px' : '9px' }};
            font-weight: normal;
        }
        
        /* Status text */
        .status-text {
            font-weight: bold;
            font-size: {{ $is58mm ? '7.8px' : '9px' }};
            text-transform: uppercase;
        }
    </style>
</head>
<body>
    <div class="kot-receipt">
        <!-- Restaurant Header -->
        <div class="center">
            <div class="restaurant-name">{{ $restaurant_details->name ?? 'RESTAURANT' }}</div>
            <div class="kot-title">KITCHEN ORDER TICKET</div>
        </div>
        
        <!-- KOT and Order Details -->
        <table class="info-table">
            <tr>
                <td class="info-label">KOT NO:</td>
                <td class="info-val">{{ $item->kot_no ?? 'N/A' }}</td>
            </tr>
            <tr>
                <td class="info-label">ORDER NO:</td>
                <td class="info-val">#{{ $item->order->order_id }}</td>
            </tr>
            <tr>
                <td class="info-label">DATE:</td>
                <td class="info-val">{{ $item->created_at->format('d/m/Y h:i A') }}</td>
            </tr>
            <tr>
                <td class="info-label">TABLE:</td>
                <td class="info-val">
                    @if($item->order->table)
                        {{ $item->order->table->name }}
                    @else
                        TAKE AWAY
                    @endif
                </td>
            </tr>
            <tr>
                <td class="info-label">STATUS:</td>
                <td class="info-val status-text">
                    @if($item->order_status == 'PENDING')
                        PENDING
                    @elseif($item->order_status == 'COOKING')
                        COOKING
                    @else
                        DONE
                    @endif
                </td>
            </tr>
        </table>
        
        <div class="line"></div>
        
        <!-- Dishes Table -->
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 80%;">ITEM DESCRIPTION</th>
                    <th class="right" style="width: 20%;">QTY</th>
                </tr>
            </thead>
            <tbody>
                @if(isset($items) && count($items) > 0)
                    @foreach($items as $kotItem)
                        @php
                            $addons = $kotItem->addons_list;
                        @endphp
                        <tr>
                            <td>
                                <span class="item-name">{{ $kotItem->subcategory->name ?? 'Unknown' }}</span>
                                @if($kotItem->is_raw_dish || !empty($kotItem->formatted_weight))
                                    <span style="font-size: 9px; font-weight: bold; color: #000; background: #eee; padding: 1px 4px; border: 1px solid #999; margin-left: 4px;">[{{ $kotItem->formatted_weight }}]</span>
                                @endif
                                <br>
                                <small style="font-size: 8px;">Category: {{ $kotItem->subcategory->category->name ?? 'N/A' }} ({{ $kotItem->subcategory->food_type ?? '' }})</small>
                                @if(!empty($addons) && !empty($kotItem->subcategory_id))
                                    @foreach($addons as $a)
                                        @php
                                            $aQty = $a['qty'] ?? $a['quantity'] ?? 1;
                                        @endphp
                                        <div style="font-size: 9px; font-weight: bold; color: #000; padding-left: 6px; margin-top: 2px;">
                                            • [ADD-ON] {{ $a['name'] ?? 'Addon' }} x{{ $aQty }}
                                        </div>
                                    @endforeach
                                @endif
                            </td>
                            <td class="right bold item-qty">{{ $kotItem->quantity }}</td>
                        </tr>
                    @endforeach
                @else
                    @php
                        $addons = $item->addons_list;
                    @endphp
                    <tr>
                        <td>
                            <span class="item-name">{{ $item->subcategory->name }}</span>
                            @if($item->is_raw_dish || !empty($item->formatted_weight))
                                <span style="font-size: 9px; font-weight: bold; color: #000; background: #eee; padding: 1px 4px; border: 1px solid #999; margin-left: 4px;">[{{ $item->formatted_weight }}]</span>
                            @endif
                            <br>
                            <small style="font-size: 8px;">Category: {{ $item->subcategory->category->name ?? 'N/A' }} ({{ $item->subcategory->food_type }})</small>
                            @if(!empty($addons) && !empty($item->subcategory_id))
                                @foreach($addons as $a)
                                    @php
                                        $aQty = $a['qty'] ?? $a['quantity'] ?? 1;
                                    @endphp
                                    <div style="font-size: 9px; font-weight: bold; color: #000; padding-left: 6px; margin-top: 2px;">
                                        • [ADD-ON] {{ $a['name'] ?? 'Addon' }} x{{ $aQty }}
                                    </div>
                                @endforeach
                            @endif
                        </td>
                        <td class="right bold item-qty">{{ $item->quantity }}</td>
                    </tr>
                @endif
            </tbody>
        </table>
        
        <div class="line"></div>
        
        <!-- Note/Instructions -->
        @if($item->note)
        <div class="note-section">
            <div class="note-title">Instructions / Note:</div>
            <div class="note-text">{{ $item->note }}</div>
        </div>
        <div class="line"></div>
        @endif
        
        <!-- KOT Footer -->
        <div class="center" style="margin-top: 10px; font-size: 8px; text-transform: uppercase;">
            KOT printed successfully
        </div>
    </div>
</body>
</html>
