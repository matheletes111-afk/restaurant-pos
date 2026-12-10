<!DOCTYPE html>
<html lang="en">
<head>
    <title>WhatsApp Campaign Management | {{ $restaurant->name ?? 'Restaurant' }}</title>
    @include('includes.style')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    <style>
        .kpi-card {
            background: #ffffff;
            border-radius: 14px;
            padding: 20px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.05);
            height: 100%;
        }
        .kpi-hero {
            background: linear-gradient(135deg, #065f46 0%, #059669 100%);
            color: #ffffff;
            border-radius: 14px;
            padding: 20px;
            box-shadow: 0 8px 20px rgba(5, 150, 105, 0.22);
            height: 100%;
        }
        .check-panel {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px;
        }
    </style>
</head>
<body data-pc-preset="preset-1" data-pc-direction="ltr" data-pc-theme="light">
    @include('includes.sidebar')

    <div class="pc-container">
        <div class="pc-content">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                <div>
                    <h4 class="mb-1 fw-bold"><i class="fas fa-bullhorn text-success me-2"></i>WhatsApp Campaign Management</h4>
                    <p class="text-muted mb-0 small">Create bulk WhatsApp campaigns and automatically deduct message cost from your wallet balance.</p>
                </div>
                <a href="{{ route('restaurant.whatsapp.wallet') }}" class="btn btn-outline-success fw-semibold">
                    <i class="fas fa-wallet me-1"></i> Add Fund via Razorpay
                </a>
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

            <!-- Balance & Send Capacity KPIs -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="kpi-hero d-flex flex-column justify-content-between">
                        <div>
                            <small class="text-white-50 text-uppercase fw-semibold">Remaining Wallet Fund</small>
                            <h2 class="fw-bold text-white mt-1 mb-0">₹{{ number_format((float) $wallet->balance, 2) }}</h2>
                        </div>
                        <div class="mt-3">
                            <a href="{{ route('restaurant.whatsapp.wallet') }}" class="btn btn-sm btn-light text-success fw-semibold">
                                <i class="fas fa-plus-circle me-1"></i> Recharge Wallet
                            </a>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="kpi-card border-start border-4 border-primary">
                        <small class="text-muted text-uppercase fw-semibold">Global Per-SMS Rate</small>
                        <h2 class="fw-bold text-primary mt-1 mb-1">₹{{ number_format($globalRate, 4) }}</h2>
                        <small class="text-muted">Set globally by Super Admin per message</small>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="kpi-card border-start border-4 border-info">
                        <small class="text-muted text-uppercase fw-semibold">Max Messages You Can Send</small>
                        <h2 class="fw-bold text-info mt-1 mb-1" id="kpiMaxSendable">
                            {{ $maxSendableMessages !== null ? number_format($maxSendableMessages) : '∞' }}
                        </h2>
                        <small class="text-muted">Calculated as whole messages from current fund</small>
                    </div>
                </div>
            </div>

            <!-- Create Campaign Form + Live Balance Check -->
            <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px;">
                <div class="card-header bg-light py-3">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-plus-circle text-success me-2"></i>Create WhatsApp Campaign</h6>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('restaurant.whatsapp.campaigns.store') }}" id="campaignCreateForm">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Campaign Name <span class="text-danger">*</span></label>
                                <input type="text" name="campaign_name" class="form-control"
                                       value="{{ old('campaign_name') }}" required maxlength="255"
                                       placeholder="e.g. Weekend Special Offer">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">No. of Messages to Send <span class="text-danger">*</span></label>
                                <input type="number" name="message_count" id="campaignMessageCount" class="form-control fw-semibold"
                                       value="{{ old('message_count', $maxSendableMessages && $maxSendableMessages > 0 ? min(100, $maxSendableMessages) : 100) }}"
                                       min="1" max="1000000" step="1" required oninput="evaluateCampaignFund()">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Message Content (Optional)</label>
                                <textarea name="message_content" rows="2" class="form-control" maxlength="2000"
                                          placeholder="Write the promotional or notification message template...">{{ old('message_content') }}</textarea>
                            </div>
                        </div>

                        <!-- Live Wallet & Send Capacity Check -->
                        <div class="check-panel mt-3">
                            <div class="row g-3 align-items-center">
                                <div class="col-6 col-md-3">
                                    <small class="text-muted d-block">Required Cost</small>
                                    <span class="fw-bold text-dark fs-5" id="campaignCostPreview">₹0.00</span>
                                </div>
                                <div class="col-6 col-md-3">
                                    <small class="text-muted d-block">Remaining Balance</small>
                                    <span class="fw-bold text-success fs-5">₹{{ number_format((float) $wallet->balance, 2) }}</span>
                                </div>
                                <div class="col-6 col-md-3">
                                    <small class="text-muted d-block">Max Sendable Now</small>
                                    <span class="fw-bold text-primary fs-5" id="campaignMaxPreview">
                                        {{ $maxSendableMessages !== null ? number_format($maxSendableMessages) : '∞' }}
                                    </span>
                                </div>
                                <div class="col-6 col-md-3">
                                    <small class="text-muted d-block">Balance After Deduct</small>
                                    <span class="fw-bold fs-5" id="campaignAfterBalance">₹0.00</span>
                                </div>
                            </div>

                            <div class="mt-3 pt-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div id="campaignEligibilityBanner" class="small fw-semibold"></div>
                                <div class="d-flex gap-2">
                                    <a href="{{ route('restaurant.whatsapp.wallet') }}" id="btnCampaignRechargeShortcut"
                                       class="btn btn-outline-warning btn-sm d-none">
                                        <i class="fas fa-wallet me-1"></i> Add Fund Now
                                    </a>
                                    <button type="submit" id="btnSubmitCampaign" class="btn btn-success fw-semibold px-4">
                                        <i class="fas fa-paper-plane me-1"></i> Add Campaign &amp; Deduct Wallet
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Campaign History -->
            <div class="card border-0 shadow-sm" style="border-radius: 14px; overflow: hidden;">
                <div class="card-header bg-light py-3">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-history text-primary me-2"></i>Campaign History</h6>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Campaign Name</th>
                                <th class="text-end">Messages</th>
                                <th class="text-end">Rate / SMS</th>
                                <th class="text-end">Deducted</th>
                                <th>Status</th>
                                <th>Tx Ref</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($campaigns as $camp)
                                <tr>
                                    <td class="small text-muted">{{ $camp->created_at ? $camp->created_at->format('d M Y, h:i A') : '' }}</td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $camp->campaign_name }}</div>
                                        @if($camp->message_content)
                                            <small class="text-muted d-block text-truncate" style="max-width: 280px;">{{ $camp->message_content }}</small>
                                        @endif
                                    </td>
                                    <td class="text-end fw-semibold">{{ number_format($camp->message_count) }}</td>
                                    <td class="text-end small text-muted">₹{{ number_format((float) $camp->rate_applied, 4) }}</td>
                                    <td class="text-end fw-bold text-danger">-₹{{ number_format((float) $camp->total_cost, 2) }}</td>
                                    <td>
                                        <span class="badge bg-success text-uppercase">{{ $camp->status }}</span>
                                    </td>
                                    <td class="small text-muted">
                                        {{ $camp->wallet_transaction_id ? ('TX #' . $camp->wallet_transaction_id) : '—' }}
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group">
                                            <a href="{{ route('restaurant.whatsapp.campaigns.users', $camp->id) }}"
                                               class="btn btn-sm btn-outline-primary fw-semibold">
                                                <i class="fas fa-users me-1"></i> Users ({{ (int) ($camp->users_count ?? 0) }}/{{ $camp->message_count }})
                                            </a>
                                            <button type="button" class="btn btn-sm btn-outline-primary dropdown-toggle dropdown-toggle-split"
                                                    data-bs-toggle="dropdown" aria-expanded="false">
                                                <span class="visually-hidden">Toggle Dropdown</span>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                                <li>
                                                    <a class="dropdown-item" href="{{ route('restaurant.whatsapp.campaigns.users', $camp->id) }}">
                                                        <i class="fas fa-user-plus text-primary me-2"></i> Manual &amp; Bulk Upload
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="{{ route('restaurant.whatsapp.campaigns.import_customers', $camp->id) }}">
                                                        <i class="fas fa-address-book text-success me-2"></i> Import Existing Customers
                                                    </a>
                                                </li>
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">No WhatsApp campaigns created yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($campaigns->hasPages())
                    <div class="card-footer bg-white">
                        {{ $campaigns->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    @include('includes.script')
    <script>
        const WALLET_BALANCE = {{ (float) $wallet->balance }};
        const CAMPAIGN_SMS_RATE = {{ (float) $globalRate }};
        const MAX_SENDABLE_MSGS = CAMPAIGN_SMS_RATE > 0 ? Math.floor(WALLET_BALANCE / CAMPAIGN_SMS_RATE) : Infinity;

        function evaluateCampaignFund() {
            const countInput = document.getElementById('campaignMessageCount');
            const count = Math.max(0, parseInt(countInput.value || '0', 10) || 0);
            const cost = parseFloat((count * CAMPAIGN_SMS_RATE).toFixed(2));
            const afterBal = parseFloat((WALLET_BALANCE - cost).toFixed(2));

            document.getElementById('campaignCostPreview').textContent = '₹' + cost.toFixed(2);
            const afterEl = document.getElementById('campaignAfterBalance');
            afterEl.textContent = '₹' + afterBal.toFixed(2);
            afterEl.className = 'fw-bold fs-5 ' + (afterBal >= 0 ? 'text-dark' : 'text-danger');

            const banner = document.getElementById('campaignEligibilityBanner');
            const submitBtn = document.getElementById('btnSubmitCampaign');
            const rechargeBtn = document.getElementById('btnCampaignRechargeShortcut');

            if (count <= 0) {
                banner.className = 'small fw-semibold text-warning';
                banner.innerHTML = '<i class="fas fa-info-circle me-1"></i> Enter number of messages to send.';
                submitBtn.disabled = true;
                rechargeBtn.classList.add('d-none');
                return;
            }

            if (afterBal >= 0 && count <= MAX_SENDABLE_MSGS) {
                banner.className = 'small fw-semibold text-success';
                banner.innerHTML = `<i class="fas fa-check-circle me-1"></i> Fund matches! ₹${cost.toFixed(2)} will be automatically deducted from your wallet.`;
                submitBtn.disabled = false;
                rechargeBtn.classList.add('d-none');
            } else {
                const shortfall = Math.max(0, cost - WALLET_BALANCE).toFixed(2);
                const maxTxt = Number.isFinite(MAX_SENDABLE_MSGS) ? MAX_SENDABLE_MSGS.toLocaleString() : '∞';
                banner.className = 'small fw-semibold text-danger';
                banner.innerHTML = `<i class="fas fa-exclamation-triangle me-1"></i> Insufficient wallet balance! You can send up to <strong>${maxTxt}</strong> messages. Add at least ₹${shortfall} via Razorpay.`;
                submitBtn.disabled = true;
                rechargeBtn.classList.remove('d-none');
            }
        }

        document.addEventListener('DOMContentLoaded', evaluateCampaignFund);
    </script>
</body>
</html>
