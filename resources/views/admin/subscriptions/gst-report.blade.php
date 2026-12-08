<!DOCTYPE html>
<html lang="en">
<head>
    <title>Subscription GST Report | Admin</title>
    @include('includes.style')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    <style>
        .stats-card {
            background: #ffffff;
            border-radius: 12px;
            padding: 18px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border-bottom: 3px solid;
            margin-bottom: 18px;
        }
        .stats-number { font-size: 1.65rem; font-weight: 700; }
        .stats-label {
            color: #64748b;
            font-size: 0.74rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-top: 4px;
        }
        .filter-card {
            background: #ffffff;
            border-radius: 12px;
            padding: 18px 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        .gst-table th {
            white-space: nowrap;
            font-size: 0.76rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #475569;
            background: #f8fafc;
        }
        .gst-table td {
            font-size: 0.84rem;
            vertical-align: top;
        }
    </style>
</head>
<body data-pc-theme="light">
    <div class="loader-bg">
        <div class="loader-track"><div class="loader-fill"></div></div>
    </div>

    @include('includes.sidebar')

    <div class="pc-container">
        <div class="pc-content">
            <!-- Header -->
            <div class="page-header">
                <div class="page-block">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <div class="page-header-title">
                                <h5 class="m-b-10">Subscription GST Report</h5>
                            </div>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                                <li class="breadcrumb-item"><a href="{{ route('admin.payment.history') }}">Payment History</a></li>
                                <li class="breadcrumb-item" aria-current="page">GST Report</li>
                            </ul>
                        </div>
                        <div class="col-md-4 text-md-end mt-2 mt-md-0">
                            <a href="{{ route('admin.gst.report.export', request()->query()) }}"
                               class="btn btn-success fw-bold px-3" id="btnExportGstExcel">
                                <i class="fas fa-file-excel me-1"></i> Export Excel (.xlsx)
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Summary Cards -->
            <div class="row">
                <div class="col-md-3 col-6">
                    <div class="stats-card" style="border-color: #0f172a;">
                        <div class="stats-number text-dark">{{ $statistics['total_subscriptions'] }}</div>
                        <div class="stats-label">Total Subscriptions</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stats-card" style="border-color: #0284c7;">
                        <div class="stats-number text-primary">{{ $statistics['with_billing_gst'] }}</div>
                        <div class="stats-label">With Billing GST</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stats-card" style="border-color: #10b981;">
                        <div class="stats-number text-success">₹{{ number_format($statistics['total_amount'], 2) }}</div>
                        <div class="stats-label">Subscription Amount</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stats-card" style="border-color: #ff6a00;">
                        <div class="stats-number" style="color: #ff6a00;">₹{{ number_format($statistics['total_gst'], 2) }}</div>
                        <div class="stats-label">Total Subscription GST</div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="filter-card">
                <form method="GET" action="{{ route('admin.gst.report') }}" class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label small fw-bold mb-1">Search (Restaurant / Billing GSTIN)</label>
                        <input type="text" name="search" class="form-control form-control-sm"
                               value="{{ request('search') }}" placeholder="Name, GSTIN, Company...">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-bold mb-1">Restaurant</label>
                        <select name="restaurant_id" class="form-select form-select-sm">
                            <option value="">All Restaurants</option>
                            @foreach($restaurants as $rest)
                                <option value="{{ $rest->id }}" {{ (string) request('restaurant_id') === (string) $rest->id ? 'selected' : '' }}>
                                    {{ $rest->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-bold mb-1">Plan</label>
                        <select name="plan_id" class="form-select form-select-sm">
                            <option value="">All Plans</option>
                            @foreach($plans as $pl)
                                <option value="{{ $pl->id }}" {{ (string) request('plan_id') === (string) $pl->id ? 'selected' : '' }}>
                                    {{ $pl->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-1">
                        <label class="form-label small fw-bold mb-1">Billing GST</label>
                        <select name="has_gst" class="form-select form-select-sm">
                            <option value="all" {{ request('has_gst', 'all') === 'all' ? 'selected' : '' }}>All</option>
                            <option value="yes" {{ request('has_gst') === 'yes' ? 'selected' : '' }}>Yes</option>
                            <option value="no" {{ request('has_gst') === 'no' ? 'selected' : '' }}>No</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-bold mb-1">From Date</label>
                        <input type="date" name="from_date" class="form-control form-control-sm" value="{{ request('from_date') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-bold mb-1">To Date</label>
                        <input type="date" name="to_date" class="form-control form-control-sm" value="{{ request('to_date') }}">
                    </div>
                    <div class="col-12 d-flex gap-2 justify-content-end mt-2">
                        <a href="{{ route('admin.gst.report') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                        <button type="submit" class="btn btn-sm btn-primary px-3">
                            <i class="fas fa-filter me-1"></i> Apply Filters
                        </button>
                    </div>
                </form>
            </div>

            <!-- Report Table -->
            <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 gst-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Date</th>
                                    <th>Restaurant Details</th>
                                    <th>Address &amp; Pincode</th>
                                    <th>Restaurant GSTIN</th>
                                    <th>Subscription</th>
                                    <th class="text-end">Amount</th>
                                    <th class="text-end">Subscription GST</th>
                                    <th>Billing GSTIN</th>
                                    <th>Billing Company Name</th>
                                    <th>Billing Company Address</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($subscriptions as $idx => $row)
                                    <tr>
                                        <td>{{ $subscriptions->firstItem() + $idx }}</td>
                                        <td class="text-nowrap">{{ $row['date'] }}</td>
                                        <td>
                                            <div class="fw-bold text-dark">{{ $row['restaurant_name'] }}</div>
                                            <div class="small text-muted"><i class="fas fa-phone me-1"></i>{{ $row['restaurant_phone'] }}</div>
                                            <div class="small text-muted"><i class="fas fa-envelope me-1"></i>{{ $row['restaurant_email'] }}</div>
                                        </td>
                                        <td style="min-width: 180px;">
                                            <div>{{ $row['restaurant_address'] }}</div>
                                            <div class="small text-muted">PIN: {{ $row['restaurant_pincode'] }}</div>
                                        </td>
                                        <td class="font-monospace">{{ $row['restaurant_gstin'] }}</td>
                                        <td>
                                            <div class="fw-semibold">{{ $row['subscription_name'] }}</div>
                                            <span class="badge bg-light text-dark border small">{{ strtoupper($row['status']) }}</span>
                                        </td>
                                        <td class="text-end fw-bold text-nowrap">
                                            {{ $row['currency'] }} {{ number_format($row['subscription_amount'], 2) }}
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <div class="fw-bold text-primary">{{ $row['currency'] }} {{ number_format($row['subscription_gst_amount'], 2) }}</div>
                                            <div class="small text-muted">({{ $row['subscription_gst_percent'] }}%)</div>
                                        </td>
                                        <td class="font-monospace">
                                            @if($row['has_gst'])
                                                <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $row['billing_gst_number'] }}</span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>{{ $row['billing_company_name'] }}</td>
                                        <td style="min-width: 190px;">{{ $row['billing_company_details'] }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="11" class="text-center py-4 text-muted">
                                            No subscription records found for the selected filters.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($subscriptions->hasPages())
                    <div class="card-footer bg-white d-flex justify-content-end">
                        {{ $subscriptions->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    @include('includes.script')
</body>
</html>
