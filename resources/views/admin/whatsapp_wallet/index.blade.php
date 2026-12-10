<!DOCTYPE html>
<html lang="en">
<head>
    <title>WhatsApp Wallet &amp; Per-SMS Rate | Admin</title>
    @include('includes.style')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    <style>
        .stats-card {
            background: #ffffff;
            border-radius: 14px;
            padding: 20px;
            box-shadow: 0 2px 12px rgba(15, 23, 42, 0.06);
            border: 1px solid #e2e8f0;
            height: 100%;
        }
        .stats-value {
            font-size: 1.65rem;
            font-weight: 700;
            color: #0f172a;
        }
        .stats-label {
            color: #64748b;
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-top: 4px;
        }
        .rate-hero-card {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: #ffffff;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.16);
        }
        .section-card {
            background: #ffffff;
            border-radius: 14px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
            overflow: hidden;
        }
        .section-card-header {
            padding: 16px 20px;
            border-bottom: 1px solid #e2e8f0;
            background: #f8fafc;
        }
    </style>
</head>
<body data-pc-preset="preset-1" data-pc-direction="ltr" data-pc-theme="light">
    @include('includes.sidebar')

    <div class="pc-container">
        <div class="pc-content">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                <div>
                    <h4 class="mb-1 fw-bold"><i class="fab fa-whatsapp text-success me-2"></i>WhatsApp Wallet &amp; Global Per-SMS Rate</h4>
                    <p class="text-muted mb-0 small">Configure the global per-SMS / WhatsApp message rate and manage restaurant wallet balances.</p>
                </div>
            </div>

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <ul class="mb-0 ps-3">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <!-- Global Per-SMS Rate + KPI Summary -->
            <div class="row g-3 mb-4">
                <div class="col-lg-5">
                    <div class="rate-hero-card h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="badge bg-success bg-opacity-25 text-success px-3 py-2 rounded-pill">
                                    <i class="fas fa-globe me-1"></i> Global Rate Setting
                                </span>
                                @if($setting && $setting->updated_at)
                                    <small class="text-white-50">Updated {{ $setting->updated_at->diffForHumans() }}</small>
                                @endif
                            </div>
                            <h2 class="fw-bold text-white mb-1">₹{{ number_format($globalRate, 4) }} <small class="fs-6 fw-normal text-white-50">/ SMS</small></h2>
                            <p class="text-white-50 small mb-3">
                                Applied globally whenever any restaurant sends a WhatsApp / SMS message from their wallet.
                            </p>
                        </div>

                        <form action="{{ route('admin.whatsapp.wallet.rate.update') }}" method="POST" class="row g-2 align-items-end">
                            @csrf
                            <div class="col-sm-7">
                                <label class="form-label text-white-50 small mb-1">New Global Per-SMS Price (₹)</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-dark border-secondary text-white">₹</span>
                                    <input type="number" step="0.0001" min="0" max="999.9999" name="per_sms_rate"
                                           class="form-control bg-dark border-secondary text-white fw-semibold"
                                           value="{{ old('per_sms_rate', number_format($globalRate, 4, '.', '')) }}" required>
                                </div>
                            </div>
                            <div class="col-sm-5">
                                <button type="submit" class="btn btn-success w-100 fw-semibold">
                                    <i class="fas fa-save me-1"></i> Save Rate
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="row g-3 h-100">
                        <div class="col-sm-6">
                            <div class="stats-card border-start border-4 border-primary">
                                <div class="stats-value text-primary">₹{{ number_format($totals['total_balance'], 2) }}</div>
                                <div class="stats-label">Total Active Wallet Balance</div>
                                <small class="text-muted d-block mt-1">{{ $totals['active_wallets'] }} funded restaurant wallets</small>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="stats-card border-start border-4 border-success">
                                <div class="stats-value text-success">₹{{ number_format($totals['total_credited'], 2) }}</div>
                                <div class="stats-label">Total Wallet Credits</div>
                                <small class="text-muted d-block mt-1">Recharges &amp; admin credits</small>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="stats-card border-start border-4 border-warning">
                                <div class="stats-value text-warning">₹{{ number_format($totals['total_debited'], 2) }}</div>
                                <div class="stats-label">Total Wallet Usage</div>
                                <small class="text-muted d-block mt-1">Messages &amp; manual debits</small>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="stats-card border-start border-4 border-info">
                                @php
                                    $estMsgs = $globalRate > 0 ? floor($totals['total_balance'] / $globalRate) : 0;
                                @endphp
                                <div class="stats-value text-info">{{ number_format($estMsgs) }}</div>
                                <div class="stats-label">Est. Messages Capacity</div>
                                <small class="text-muted d-block mt-1">At current ₹{{ number_format($globalRate, 2) }}/SMS rate</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Restaurant Wallets Table -->
            <div class="section-card mb-4">
                <div class="section-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-wallet text-primary me-2"></i>Restaurant WhatsApp Wallets</h6>
                    <form method="GET" action="{{ route('admin.whatsapp.wallet.index') }}" class="d-flex gap-2">
                        <input type="text" name="search" class="form-control form-control-sm" style="min-width: 220px;"
                               placeholder="Search restaurant, ID, phone..." value="{{ $search }}">
                        <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-search"></i></button>
                        @if($search !== '')
                            <a href="{{ route('admin.whatsapp.wallet.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                        @endif
                    </form>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Restaurant</th>
                                <th>Owner Contact</th>
                                <th class="text-end">Balance</th>
                                <th class="text-end">Est. SMS Left</th>
                                <th class="text-end">Total Credited</th>
                                <th class="text-end">Total Debited</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($restaurants as $rest)
                                @php
                                    $bal = (float) ($rest->wallet_balance ?? 0);
                                    $smsLeft = $globalRate > 0 ? floor($bal / $globalRate) : '∞';
                                @endphp
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $rest->name }}</div>
                                        <small class="text-muted">{{ $rest->restaurant_id_unique ?? ('#' . $rest->id) }}</small>
                                    </td>
                                    <td>
                                        <div class="small">{{ $rest->owner_phone ?: '—' }}</div>
                                        <small class="text-muted">{{ $rest->owner_email ?: '' }}</small>
                                    </td>
                                    <td class="text-end fw-bold {{ $bal > 0 ? 'text-success' : 'text-muted' }}">
                                        ₹{{ number_format($bal, 2) }}
                                    </td>
                                    <td class="text-end">
                                        <span class="badge bg-light text-dark border">{{ is_numeric($smsLeft) ? number_format($smsLeft) : $smsLeft }}</span>
                                    </td>
                                    <td class="text-end text-success small">₹{{ number_format((float) ($rest->wallet_credited ?? 0), 2) }}</td>
                                    <td class="text-end text-danger small">₹{{ number_format((float) ($rest->wallet_debited ?? 0), 2) }}</td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-outline-primary"
                                                onclick="openAdjustModal({{ $rest->id }}, @js($rest->name), 'credit')">
                                            <i class="fas fa-plus-circle me-1"></i> Credit
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger"
                                                onclick="openAdjustModal({{ $rest->id }}, @js($rest->name), 'debit')">
                                            <i class="fas fa-minus-circle me-1"></i> Debit
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">No restaurants found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($restaurants->hasPages())
                    <div class="p-3 border-top">
                        {{ $restaurants->links() }}
                    </div>
                @endif
            </div>

            <!-- Recent Wallet Transactions -->
            <div class="section-card">
                <div class="section-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-history text-secondary me-2"></i>Wallet Transaction Ledger</h6>
                    <form method="GET" action="{{ route('admin.whatsapp.wallet.index') }}" class="d-flex flex-wrap gap-2">
                        <select name="tx_restaurant_id" class="form-select form-select-sm" style="width: auto;">
                            <option value="">All Restaurants</option>
                            @foreach($allRestaurants as $r)
                                <option value="{{ $r->id }}" {{ (string) $txRestaurantId === (string) $r->id ? 'selected' : '' }}>
                                    {{ $r->name }}
                                </option>
                            @endforeach
                        </select>
                        <select name="tx_type" class="form-select form-select-sm" style="width: auto;">
                            <option value="">All Types</option>
                            <option value="credit" {{ $txType === 'credit' ? 'selected' : '' }}>Credit</option>
                            <option value="debit" {{ $txType === 'debit' ? 'selected' : '' }}>Debit</option>
                        </select>
                        <button type="submit" class="btn btn-sm btn-secondary">Filter</button>
                    </form>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Restaurant</th>
                                <th>Type</th>
                                <th class="text-end">Amount</th>
                                <th class="text-end">Rate Applied</th>
                                <th class="text-end">Balance After</th>
                                <th>Description / Ref</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($transactions as $tx)
                                <tr>
                                    <td class="small text-muted">{{ $tx->created_at ? $tx->created_at->format('d M Y, h:i A') : '' }}</td>
                                    <td class="fw-semibold">{{ optional($tx->restaurant)->name ?? ('Restaurant #' . $tx->restaurant_id) }}</td>
                                    <td>
                                        @if($tx->type === 'credit')
                                            <span class="badge bg-success">CREDIT</span>
                                        @else
                                            <span class="badge bg-danger">DEBIT</span>
                                        @endif
                                    </td>
                                    <td class="text-end fw-bold {{ $tx->type === 'credit' ? 'text-success' : 'text-danger' }}">
                                        {{ $tx->type === 'credit' ? '+' : '-' }}₹{{ number_format((float) $tx->amount, 2) }}
                                    </td>
                                    <td class="text-end small text-muted">
                                        {{ $tx->rate_applied !== null ? ('₹' . number_format((float) $tx->rate_applied, 4)) : '—' }}
                                    </td>
                                    <td class="text-end fw-semibold">₹{{ number_format((float) $tx->balance_after, 2) }}</td>
                                    <td class="small">
                                        <div>{{ $tx->description ?: ucfirst(str_replace('_', ' ', (string) $tx->reference_type)) }}</div>
                                        @if($tx->reference_id)
                                            <small class="text-muted">Ref: {{ $tx->reference_id }}</small>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">No wallet transactions yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($transactions->hasPages())
                    <div class="p-3 border-top">
                        {{ $transactions->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Adjust Wallet Modal -->
    <div class="modal fade" id="adjustWalletModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ route('admin.whatsapp.wallet.adjust') }}" class="modal-content">
                @csrf
                <input type="hidden" name="restaurant_id" id="adjustRestaurantId">
                <input type="hidden" name="action_type" id="adjustActionType">
                <div class="modal-header">
                    <h5 class="modal-title" id="adjustModalTitle">Adjust Wallet</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Restaurant</label>
                        <input type="text" class="form-control" id="adjustRestaurantName" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Amount (₹)</label>
                        <input type="number" step="0.01" min="0.01" max="1000000" name="amount" class="form-control" required placeholder="e.g. 500.00">
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-semibold">Reason / Notes</label>
                        <input type="text" name="description" class="form-control" maxlength="255" placeholder="e.g. Bank transfer top-up or promotional credits">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="adjustSubmitBtn">Confirm</button>
                </div>
            </form>
        </div>
    </div>

    @include('includes.script')
    <script>
        function openAdjustModal(restaurantId, restaurantName, actionType) {
            document.getElementById('adjustRestaurantId').value = restaurantId;
            document.getElementById('adjustRestaurantName').value = restaurantName;
            document.getElementById('adjustActionType').value = actionType;
            const title = actionType === 'credit' ? 'Credit WhatsApp Wallet' : 'Debit WhatsApp Wallet';
            document.getElementById('adjustModalTitle').textContent = title;
            const btn = document.getElementById('adjustSubmitBtn');
            btn.textContent = actionType === 'credit' ? 'Credit Wallet' : 'Debit Wallet';
            btn.className = 'btn ' + (actionType === 'credit' ? 'btn-success' : 'btn-danger');
            new bootstrap.Modal(document.getElementById('adjustWalletModal')).show();
        }
    </script>
</body>
</html>
