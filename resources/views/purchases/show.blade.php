<!DOCTYPE html>
<html lang="en">
<head>
    <title>View Purchase</title>
    @include('includes.style')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('admin_template/css/inventory-modules.css') }}">
    
    <style>
        body {
            background-color: #f4f6fb;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        .page-header {
            background: white;
            padding: 24px;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.02);
            margin-bottom: 25px;
            border: 1px solid rgba(0, 0, 0, 0.03);
        }
        .page-header h5 {
            color: #0f172a;
            font-family: 'Outfit', sans-serif;
            font-weight: 800;
            font-size: 1.3rem;
            margin-bottom: 5px;
        }
        .breadcrumb-item a {
            color: #ff5e14;
            text-decoration: none;
            font-weight: 600;
        }
        .card {
            border: none;
            border-radius: 16px;
            box-shadow: 0 8px 30px rgba(15, 23, 42, 0.03);
            background: white;
            border: 1px solid rgba(0, 0, 0, 0.03);
            overflow: hidden;
        }
        .card-body {
            padding: 30px !important;
        }
        .table-bordered {
            border-collapse: collapse !important;
            width: 100% !important;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid #e2e8f0;
        }
        .table-bordered th {
            background-color: #f8fafc;
            font-family: 'Outfit', sans-serif;
            font-weight: 700;
            color: #475569;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 12px 16px;
        }
        .table-bordered td {
            padding: 12px 16px;
            font-size: 0.9rem;
            color: #1e293b;
            vertical-align: middle;
        }
        
        /* Items Table */
        .table-responsive table {
            margin-top: 15px;
        }
        .table-responsive thead th {
            background: #0f172a !important;
            color: white !important;
            font-family: 'Outfit', sans-serif;
            font-weight: 700;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 14px 16px;
            border: none;
        }
        .table-responsive tbody td {
            padding: 14px 16px;
            border-bottom: 1px solid #e2e8f0;
        }
        .table-responsive tfoot td {
            padding: 14px 16px;
            border-top: 1px solid #cbd5e1;
        }
        
        /* Action buttons */
        .btn-success {
            background: linear-gradient(135deg, #ff5e14 0%, #ff8c42 100%) !important;
            border: none !important;
            border-radius: 30px !important;
            padding: 10px 24px !important;
            font-weight: 700 !important;
            box-shadow: 0 4px 12px rgba(255, 94, 20, 0.2) !important;
            transition: all 0.3s ease !important;
            color: white !important;
        }
        .btn-success:hover {
            background: linear-gradient(135deg, #ea580c 0%, #ff5e14 100%) !important;
            transform: translateY(-1px) !important;
            box-shadow: 0 6px 18px rgba(255, 94, 20, 0.3) !important;
        }
        .btn-primary {
            background: linear-gradient(135deg, #ff5e14 0%, #ff8c42 100%) !important;
            border: none !important;
            border-radius: 30px !important;
            padding: 12px 30px !important;
            font-weight: 700 !important;
            box-shadow: 0 4px 12px rgba(255, 94, 20, 0.2) !important;
            transition: all 0.3s ease !important;
            color: white !important;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #ea580c 0%, #ff5e14 100%) !important;
            transform: translateY(-1px) !important;
            box-shadow: 0 6px 18px rgba(255, 94, 20, 0.3) !important;
        }
        .btn-secondary {
            background-color: #e2e8f0 !important;
            color: #475569 !important;
            border: none !important;
            border-radius: 30px !important;
            padding: 10px 20px !important;
            font-weight: 600 !important;
            transition: all 0.25s ease !important;
        }
        .btn-secondary:hover {
            background-color: #cbd5e1 !important;
            color: #1e293b !important;
        }
        .btn-danger {
            background-color: #ef4444 !important;
            color: white !important;
            border: none !important;
            border-radius: 30px !important;
            padding: 10px 24px !important;
            font-weight: 600 !important;
            transition: all 0.25s ease !important;
        }
        .btn-danger:hover {
            background-color: #dc2626 !important;
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.2) !important;
        }
        .btn-info {
            background-color: #0f172a !important;
            color: white !important;
            border: none !important;
            border-radius: 30px !important;
            padding: 10px 24px !important;
            font-weight: 600 !important;
            transition: all 0.25s ease !important;
        }
        .btn-info:hover {
            background-color: #1e293b !important;
        }
        .btn-outline-primary {
            border: 1px solid #009d1a !important;
            color: #009d1a !important;
            background: transparent !important;
            border-radius: 30px !important;
            padding: 8px 20px !important;
            font-weight: 600 !important;
            transition: all 0.25s ease !important;
        }
        .btn-outline-primary:hover {
            background-color: #009d1a !important;
            color: white !important;
        }
        
        .card-footer {
            background: #f8fafc;
            border-top: 1px solid rgba(0, 0, 0, 0.05) !important;
            padding: 20px 30px !important;
        }

        .alert-info, .alert-light {
            background: #f1f5f9 !important;
            border: 1px solid #cbd5e1 !important;
            color: #0f172a !important;
            border-radius: 12px !important;
            padding: 16px 20px !important;
        }
        
        /* Summary Card Borders */
        .border-primary {
            border: 1px solid #e2e8f0 !important;
        }
        .bg-primary {
            background: #0f172a !important;
        }
    </style>
</head>

<body data-pc-theme="light">
<div class="loader-bg">
    <div class="loader-track">
        <div class="loader-fill"></div>
    </div>
</div>

@include('includes.sidebar')

<div class="pc-container">
    <div class="pc-content">

        <!-- Breadcrumb -->
        <div class="page-header">
            <div class="page-block">
                <div class="row align-items-center">
                    <div class="col-md-12">
                        <div class="page-header-title">
                            <h5 class="m-b-10">View Purchase</h5>
                        </div>
                        <ul class="breadcrumb">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('purchases.index') }}">Purchases</a></li>
                            <li class="breadcrumb-item" aria-current="page">View Purchase</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <!-- Breadcrumb end -->

        <div class="row">
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-header">
                        <a href="{{ route('purchases.index') }}" class="btn btn-secondary" style="float: right;">
                            <i class="fa fa-arrow-left"></i> Back to List
                        </a>
                    </div>

                    <div class="card-body">
                        <!-- Purchase Information -->
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr>
                                        <th width="40%">Invoice Number:</th>
                                        <td>{{ $purchase->invoice_no }}</td>
                                    </tr>
                                    <tr>
                                        <th>Purchase Date:</th>
                                        <td>{{ date('d-m-Y', strtotime($purchase->purchase_date)) }}</td>
                                    </tr>
                                    <tr>
                                        <th>Supplier:</th>
                                        <td>{{ $purchase->supplier->supplier_name }}</td>
                                    </tr>
                                    <tr>
                                        <th>Supplier Phone:</th>
                                        <td>{{ $purchase->supplier->phone }}</td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-bordered">
                                    <tr>
                                        <th width="40%">Total Items:</th>
                                        <td>{{ $purchase->total_items }}</td>
                                    </tr>
                                    <tr>
                                        <th>Bill Amount:</th>
                                        <td class="text-right font-weight-bold">{{ restaurant_currency_symbol() }}{{ number_format($purchase->bill_amount, 2) }}</td>
                                    </tr>
                                    <tr>
                                        <th>Total Amount:</th>
                                        <td class="text-right font-weight-bold">{{ restaurant_currency_symbol() }}{{ number_format($purchase->total_amount, 2) }}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>

                        <!-- Bill Attachment -->
                        @if($purchase->bill_attachment)
                        <div class="row mb-4">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label>Bill Attachment:</label>
                                    <br>
                                    @php
                                        $fileExtension = pathinfo($purchase->bill_attachment, PATHINFO_EXTENSION);
                                        $isImage = in_array(strtolower($fileExtension), ['jpg', 'jpeg', 'png', 'gif']);
                                    @endphp
                                    
                                    @if($isImage)
                                        <img src="{{ URL::to('storage') }}/{{ $purchase->bill_attachment }}" 
                                             alt="Bill Attachment" 
                                             class="img-thumbnail" 
                                             style="max-width: 300px; max-height: 300px; margin-bottom: 10px;">
                                        <br>
                                    @endif
                                    
                                    <a href="{{ URL::to('storage') }}/{{ $purchase->bill_attachment }}" 
                                       target="_blank" 
                                       class="btn btn-outline-primary">
                                        <i class="fa fa-download"></i> Download Bill
                                    </a>
                                </div>
                            </div>
                        </div>
                        @endif

                        <!-- Remarks -->
                        @if($purchase->remarks)
                        <div class="row mb-4">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label>Remarks:</label>
                                    <div class="alert alert-light" style="background-color: #f8f9fa;">
                                        {{ $purchase->remarks }}
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endif

                        <!-- Purchase Items -->
                        <div class="row">
                            <div class="col-md-12">
                                <h5>Purchase Items ({{ $purchase->total_items }} items)</h5>
                                <div class="table-responsive">
                                    <table class="table table-bordered">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>Product</th>
                                                <th>Unit</th>
                                                <th class="text-right">Quantity</th>
                                                <th class="text-right">Price ({{ restaurant_currency_symbol() }})</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @php
                                                $totalQuantity = 0;
                                                $totalPrice = 0;
                                            @endphp
                                            @foreach($purchase->items as $index => $item)
                                                @php
                                                    $itemTotal = $item->quantity * $item->price;
                                                    $totalQuantity += $item->quantity;
                                                    $totalPrice += $itemTotal;
                                                    $isBar = !empty($item->sub_category_id) || ($item->product && !empty($item->product->sub_category_id));
                                                    $unitLabel = $isBar ? 'ML' : ($item->product && $item->product->unit ? $item->product->unit->name : 'N/A');
                                                    $bottleSize = $isBar && $item->product && $item->product->barItem ? floatval($item->product->barItem->bottle_size_ml ?: 750) : 0;
                                                    $bottlesEq = ($isBar && $bottleSize > 0) ? round($item->quantity / $bottleSize, 2) : null;
                                                @endphp
                                                <tr>
                                                    <td>{{ $index + 1 }}</td>
                                                    <td>
                                                        {{ $item->product->product_name ?? 'N/A' }}
                                                        @if($isBar)
                                                            <span class="badge bg-warning text-dark ms-1">🍾 BAR INVENTORY</span>
                                                        @endif
                                                    </td>
                                                    <td><strong>{{ $unitLabel }}</strong></td>
                                                    <td class="text-right">
                                                        {{ number_format($item->quantity, 2) }} {{ $unitLabel }}
                                                        @if($isBar && $bottlesEq !== null)
                                                            <br><small class="text-muted">({{ $bottlesEq }} Bottles @ {{ number_format($bottleSize, 0) }}ml)</small>
                                                        @endif
                                                    </td>
                                                    <td class="text-right">{{ number_format($item->price, 2) }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Summary Card -->
                        <div class="row mt-4">
                            <div class="col-md-12">
                                <div class="card border-primary">
                                    <div class="card-header bg-primary text-white">
                                        <h6 class="mb-0 text-white"><i class="fa fa-info-circle"></i> Purchase Summary</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-4">
                                                <div class="text-center">
                                                    <h6 class="text-muted">Items Purchased</h6>
                                                    <h3 class="text-primary">{{ $purchase->total_items }}</h3>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="text-center">
                                                    <h6 class="text-muted">Total Quantity</h6>
                                                    <h3 class="text-success">{{ number_format($totalQuantity, 2) }}</h3>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="text-center">
                                                    <h6 class="text-muted">Bill Amount</h6>
                                                    <h3 class="text-danger">{{ restaurant_currency_symbol() }}{{ number_format($purchase->bill_amount, 2) }}</h3>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Created Information -->
                        <div class="row mt-4">
                            <div class="col-md-12">
                                <div class="alert alert-info">
                                    <p class="mb-0">
                                        <strong><i class="fa fa-user"></i> Created By:</strong> {{ $purchase->user->name ?? 'N/A' }} 
                                        | <strong><i class="fa fa-calendar"></i> Created At:</strong> {{ $purchase->created_at->format('d-m-Y H:i:s') }}
                                        @if($purchase->updated_at != $purchase->created_at)
                                            | <strong><i class="fa fa-edit"></i> Last Updated:</strong> {{ $purchase->updated_at->format('d-m-Y H:i:s') }}
                                        @endif
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card-footer">
                        <div class="row">
                            <div class="col-md-12 text-right">
                                <a href="{{ route('purchases.edit', $purchase->id) }}" class="btn btn-success">
                                    <i class="fa fa-edit"></i> Edit
                                </a>
                                <a href="{{ route('purchases.delete', $purchase->id) }}" 
                                   class="btn btn-danger"
                                   onclick="return confirm('Are you sure you want to delete this purchase? This will also reverse inventory quantities.')">
                                    <i class="fa fa-trash"></i> Delete
                                </a>
                                <a href="javascript:window.print()" class="btn btn-info">
                                    <i class="fa fa-print"></i> Print
                                </a>
                                <a href="{{ route('purchases.index') }}" class="btn btn-secondary">
                                    <i class="fa fa-times"></i> Close
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- JS -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
@include('includes.script')

<style>
    @media print {
        .card-footer, .breadcrumb, .page-header, .loader-bg {
            display: none !important;
        }
        
        .card {
            border: none !important;
            box-shadow: none !important;
        }
        
        .card-header {
            background-color: #fff !important;
            color: #000 !important;
            border-bottom: 2px solid #000 !important;
        }
        
        .table-bordered th, .table-bordered td {
            border: 1px solid #000 !important;
        }
        
        .alert-info {
            background-color: #f8f9fa !important;
            border: 1px solid #ddd !important;
        }
        
        .btn {
            display: none !important;
        }
    }
</style>

</body>
</html>
