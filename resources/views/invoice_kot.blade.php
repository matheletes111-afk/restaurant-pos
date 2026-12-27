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
            font-size: {{ $is58mm ? '8.5px' : '10px' }};
            font-weight: 600;
            line-height: 1.3;
            width: 100%;
            margin: 0;
            padding: {{ $is58mm ? '2mm 2.5mm' : '2.5mm 3.5mm' }};
            background: #fff;
            color: #000000;
        }
        .kot-receipt {
            width: 100%;
            max-width: {{ $is58mm ? '50mm' : '72mm' }};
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
        .line-double {
            border-bottom: 3px double #000;
            margin: 4px 0;
        }
        
        /* Header Section */
        .restaurant-name {
            font-size: 12px;
            font-weight: 800;
            margin-bottom: 2px;
            text-transform: uppercase;
        }
        .kot-title {
            font-size: 11.5px;
            font-weight: 800;
            margin: 4px 0;
            padding: 3px 4px;
            border: 1px solid #000;
            background: transparent;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        
        /* Info Rows */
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
            margin: 6px 0;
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
            padding: 4px 2px;
            vertical-align: top;
            font-size: 9.5px;
            font-weight: 600;
            word-break: break-word;
        }
        .item-name {
            font-size: 10px;
            font-weight: 700;
        }
        .item-qty {
            font-size: 11px;
            font-weight: 800;
        }
        
        /* Note Section */
        .note-section {
            margin: 6px 0;
            padding: 4px 6px;
            border: 1px dashed #000;
            background: transparent;
        }
        .note-title {
            font-weight: 700;
            font-size: 8.5px;
            margin-bottom: 2px;
            text-transform: uppercase;
        }
        .note-text {
            font-size: 9.5px;
            font-weight: 600;
        }
        
        /* Status badge styling for print compatibility */
        .status-text {
            font-weight: 800;
            font-size: 9.5px;
            text-transform: uppercase;
        }

        /* Print Optimization */
        @media print {
            body {
                margin: 0;
                padding: {{ $is58mm ? '1.5mm 2.5mm' : '2mm 3.5mm' }} !important;
            }
            .kot-receipt {
                margin: 0 auto !important;
                padding: 0 !important;
                width: 100% !important;
                max-width: {{ $is58mm ? '50mm' : '72mm' }} !important;
            }
        }

        @if($is58mm)
        /* 58mm Compact Overrides */
        .restaurant-name { font-size: 10px !important; }
        .kot-title { font-size: 9.5px !important; padding: 2px !important; letter-spacing: 0px !important; margin: 3px 0 !important; }
        .info-row { font-size: 8px !important; margin: 1.5px 0 !important; }
        .items-table th { font-size: 7.5px !important; padding: 2px 1px !important; }
        .items-table td { font-size: 8px !important; padding: 2.5px 1px !important; }
        .item-name { font-size: 8.5px !important; }
        .item-qty { font-size: 9.5px !important; }
        .note-section { margin: 4px 0 !important; padding: 4px !important; }
        .note-title { font-size: 7.5px !important; }
        .note-text { font-size: 8px !important; }
        .status-text { font-size: 8px !important; }
        .line { margin: 3px 0 !important; }
        .line-double { margin: 3px 0 !important; }
        @endif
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
        <div class="info-row">
            <span class="info-label">KOT NO:</span>
            <span class="bold">{{ $item->kot_no ?? 'N/A' }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">ORDER NO:</span>
            <span>#{{ $item->order->order_id }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">DATE:</span>
            <span>{{ $item->created_at->format('d/m/Y h:i A') }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">TABLE:</span>
            <span class="bold">
                @if($item->order->table)
                    {{ $item->order->table->name }}
                @else
                    TAKE AWAY
                @endif
            </span>
        </div>
        <div class="info-row">
            <span class="info-label">STATUS:</span>
            <span class="status-text bold">
                @if($item->order_status == 'PENDING')
                    PENDING
                @elseif($item->order_status == 'COOKING')
                    COOKING
                @else
                    DONE
                @endif
            </span>
        </div>
        
        <div class="line"></div>
        
        <!-- Dishes Table -->
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 82%;">ITEM DESCRIPTION</th>
                    <th class="right" style="width: 18%;">QTY</th>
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
