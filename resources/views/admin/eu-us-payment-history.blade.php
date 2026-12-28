<!DOCTYPE html>
<html lang="en">
<head>
    <title>EU / US Payment History | Admin</title>
    @include('includes.style')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    <style>
        .euus-stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 14px;
            margin-bottom: 22px;
        }
        .stats-card {
            background: #ffffff;
            border-radius: 12px;
            padding: 18px 16px;
            text-align: center;
            border: 1px solid #cbd5e1;
            border-bottom: 3px solid #EA580C;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        }
        .stats-number {
            font-size: 1.55rem;
            font-weight: 800;
            color: #0F172A;
        }
        .stats-label {
            color: #64748b;
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-top: 4px;
        }
        .filter-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 20px;
        }
        .payment-status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.72rem;
            font-weight: 700;
            display: inline-block;
        }
        .status-captured, .status-success { background: #d1fae5; color: #065f46; }
        .status-pending { background: #dbeafe; color: #1e40af; }
        .status-failed { background: #fee2e2; color: #991b1b; }
        .status-refunded { background: #fef3c7; color: #92400e; }
        .payment-id {
            font-family: 'Red Hat Mono', monospace;
            font-size: 0.78rem;
            word-break: break-all;
        }
        .payment-detail-row {
            display: flex;
            padding: 10px 0;
            border-bottom: 1px solid #e2e8f0;
        }
        .payment-detail-row:last-child { border-bottom: none; }
        .payment-detail-label { width: 42%; font-weight: 600; color: #475569; }
        .payment-detail-value { width: 58%; color: #0f172a; word-break: break-word; }
    </style>
</head>
<body data-pc-theme="light">
    @include('includes.sidebar')

    <div class="pc-container">
        <div class="pc-content">
            <div class="page-header mb-3">
                <div class="page-block">
                    <div class="row align-items-center">
                        <div class="col-md-12">
                            <div class="page-header-title">
                                <h5 class="m-b-10">EU / US Payment History (Stripe)</h5>
                            </div>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
                                <li class="breadcrumb-item" aria-current="page">EU / US Payment History</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <div class="euus-stats-grid">
                <div class="stats-card" style="border-bottom-color:#16a34a;">
                    <div class="stats-number text-success">${{ number_format($statistics['total_usd'] ?? 0, 2) }}</div>
                    <div class="stats-label">USD Collected</div>
                </div>
                <div class="stats-card" style="border-bottom-color:#2563eb;">
                    <div class="stats-number text-primary">&euro;{{ number_format($statistics['total_eur'] ?? 0, 2) }}</div>
                    <div class="stats-label">EUR Collected</div>
                </div>
                <div class="stats-card" style="border-bottom-color:#10b981;">
                    <div class="stats-number">{{ $statistics['successful_payments'] ?? 0 }}</div>
                    <div class="stats-label">Successful</div>
                </div>
                <div class="stats-card" style="border-bottom-color:#3b82f6;">
                    <div class="stats-number">{{ $statistics['pending_payments'] ?? 0 }}</div>
                    <div class="stats-label">Pending</div>
                </div>
                <div class="stats-card" style="border-bottom-color:#ef4444;">
                    <div class="stats-number text-danger">{{ $statistics['failed_payments'] ?? 0 }}</div>
                    <div class="stats-label">Failed</div>
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h5 class="mb-0"><i class="fab fa-stripe-s me-2 text-primary"></i>EU / US Stripe Transactions</h5>
                    <span class="badge bg-dark">Active Region Filter: {{ $selectedRegion }}</span>
                </div>
                <div class="card-body">
                    <div class="filter-card">
                        <form method="GET" action="{{ route('admin.eu-us.payment.history') }}" class="row g-2 align-items-end">
                            <div class="col-md-2">
                                <label class="form-label small fw-bold">Region</label>
                                <select name="region" class="form-select form-select-sm">
                                    <option value="ALL" {{ $selectedRegion === 'ALL' ? 'selected' : '' }}>All (EU &amp; US)</option>
                                    <option value="US" {{ $selectedRegion === 'US' ? 'selected' : '' }}>US (USD)</option>
                                    <option value="EU" {{ $selectedRegion === 'EU' ? 'selected' : '' }}>EU (EUR)</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-bold">Status</label>
                                <select name="status" class="form-select form-select-sm">
                                    <option value="all">All</option>
                                    <option value="success" {{ request('status') === 'success' ? 'selected' : '' }}>Success</option>
                                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                                    <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Failed</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-bold">From Date</label>
                                <input type="date" name="from_date" class="form-control form-control-sm" value="{{ request('from_date') }}">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-bold">To Date</label>
                                <input type="date" name="to_date" class="form-control form-control-sm" value="{{ request('to_date') }}">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-bold">Restaurant</label>
                                <select name="restaurant_id" class="form-select form-select-sm">
                                    <option value="">All Restaurants</option>
                                    @foreach($restaurants as $rest)
                                        <option value="{{ $rest->id }}" {{ request('restaurant_id') == $rest->id ? 'selected' : '' }}>
                                            {{ $rest->name }} ({{ $rest->region }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary btn-sm w-100">
                                    <i class="fas fa-search me-1"></i> Filter
                                </button>
                            </div>
                        </form>
                    </div>

                    @include('includes.message')

                    <div class="table-responsive">
                        <table class="table table-hover table-striped table-bordered align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Region</th>
                                    <th>Restaurant</th>
                                    <th>Plan</th>
                                    <th>Amount</th>
                                    <th>Stripe Ref</th>
                                    <th>Status</th>
                                    <th>Payment Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($payments as $payment)
                                @php
                                    $restObj = ($payment->subscription && $payment->subscription->restaurant_details)
                                        ? $payment->subscription->restaurant_details
                                        : $payment->restaurant;
                                    $restaurantName = $restObj->name ?? 'N/A';
                                    $restaurantOwner = $restObj->owner->name ?? 'N/A';
                                    $restRegion = $restObj->region ?? ($payment->currency === 'USD' ? 'US' : 'EU');
                                    $currCode = strtoupper($payment->currency ?? ($restRegion === 'US' ? 'USD' : 'EUR'));
                                    $currSym = $currCode === 'USD' ? '$' : ($currCode === 'EUR' ? '€' : '₹');
                                    $stripeRef = $payment->stripe_payment_intent_id
                                        ?: ($payment->stripe_invoice_id ?: ($payment->stripe_checkout_session_id ?: ($payment->razorpay_payment_id ?: 'N/A')));
                                @endphp
                                <tr>
                                    <td><strong>#{{ $payment->id }}</strong></td>
                                    <td><span class="badge bg-dark">{{ $restRegion }}</span></td>
                                    <td>
                                        <strong>{{ $restaurantName }}</strong><br>
                                        <small class="text-muted">Owner: {{ $restaurantOwner }}</small>
                                    </td>
                                    <td>{{ $payment->plan->name ?? 'N/A' }}</td>
                                    <td>
                                        <strong>{{ $currSym }}{{ number_format($payment->amount ?? 0, 2) }}</strong><br>
                                        <small class="text-muted">{{ $currCode }}</small>
                                    </td>
                                    <td><span class="payment-id">{{ \Illuminate\Support\Str::limit($stripeRef, 26) }}</span></td>
                                    <td>
                                        <span class="payment-status status-{{ $payment->status }}">
                                            {{ ucfirst($payment->status) }}
                                        </span>
                                    </td>
                                    <td>{{ $payment->created_at->format('d M Y, h:i A') }}</td>
                                    <td>
                                        <button class="btn btn-sm btn-info view-btn text-white" data-id="{{ $payment->id }}">
                                            <i class="fas fa-eye me-1"></i> View
                                        </button>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="9" class="text-center py-4 text-muted">
                                        No EU / US payment transactions found.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($payments->hasPages())
                        <div class="mt-3 pt-3 border-top">
                            {{ $payments->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- View Details Modal -->
    <div class="modal fade" id="viewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header" style="background:#0F172A;color:#fff;">
                    <h5 class="modal-title text-white"><i class="fab fa-stripe-s me-2"></i>Stripe Payment Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="modalContent"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    @include('includes.script')
    <script>
        $(document).on('click', '.view-btn', function () {
            const id = $(this).data('id');
            $('#modalContent').html('<div class="text-center py-4"><div class="spinner-border text-primary"></div></div>');
            bootstrap.Modal.getOrCreateInstance(document.getElementById('viewModal')).show();

            $.get("{{ url('admin/payment-history') }}/" + id, function (response) {
                if (!response.success) return;
                const d = response.data;
                const r = response.restaurant || d.restaurant || {};
                const curr = (d.currency || 'EUR').toUpperCase();
                const sym = curr === 'USD' ? '$' : (curr === 'EUR' ? '€' : '₹');
                const amt = parseFloat(d.amount || 0).toFixed(2);

                let html = `
                    <div class="payment-detail-row"><div class="payment-detail-label">Payment ID</div><div class="payment-detail-value"><strong>#${d.id}</strong></div></div>
                    <div class="payment-detail-row"><div class="payment-detail-label">Gateway</div><div class="payment-detail-value">${(d.payment_gateway || 'stripe').toUpperCase()}</div></div>
                    <div class="payment-detail-row"><div class="payment-detail-label">Stripe Payment Intent</div><div class="payment-detail-value payment-id">${d.stripe_payment_intent_id || 'N/A'}</div></div>
                    <div class="payment-detail-row"><div class="payment-detail-label">Stripe Invoice ID</div><div class="payment-detail-value payment-id">${d.stripe_invoice_id || 'N/A'}</div></div>
                    <div class="payment-detail-row"><div class="payment-detail-label">Checkout Session ID</div><div class="payment-detail-value payment-id">${d.stripe_checkout_session_id || 'N/A'}</div></div>
                    <div class="payment-detail-row"><div class="payment-detail-label">Restaurant</div><div class="payment-detail-value"><strong>${r.name || 'N/A'}</strong> (${r.region || 'EU/US'})</div></div>
                    <div class="payment-detail-row"><div class="payment-detail-label">Plan</div><div class="payment-detail-value">${d.plan ? d.plan.name : 'N/A'}</div></div>
                    <div class="payment-detail-row"><div class="payment-detail-label">Amount</div><div class="payment-detail-value"><strong>${sym}${amt}</strong> (${curr})</div></div>
                    <div class="payment-detail-row"><div class="payment-detail-label">Status</div><div class="payment-detail-value"><span class="payment-status status-${d.status}">${d.status}</span></div></div>
                `;
                $('#modalContent').html(html);
            });
        });
    </script>
</body>
</html>
