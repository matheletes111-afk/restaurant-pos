<!DOCTYPE html>
<html lang="en">
<head>
    <title>WhatsApp Wallet | {{ $restaurant->name ?? 'Restaurant' }}</title>
    @include('includes.style')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    <style>
        .wallet-hero {
            background: linear-gradient(135deg, #065f46 0%, #047857 55%, #059669 100%);
            color: #ffffff;
            border-radius: 16px;
            padding: 26px;
            box-shadow: 0 10px 25px rgba(5, 150, 105, 0.22);
        }
        .wallet-stat-box {
            background: #ffffff;
            border-radius: 14px;
            padding: 20px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.05);
            height: 100%;
        }
        .preset-chip {
            border: 1px solid #cbd5e1;
            border-radius: 999px;
            padding: 6px 14px;
            background: #f8fafc;
            font-weight: 600;
            font-size: 0.85rem;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .preset-chip:hover, .preset-chip.active {
            background: #ecfdf5;
            border-color: #059669;
            color: #047857;
        }
    </style>
</head>
<body data-pc-preset="preset-1" data-pc-direction="ltr" data-pc-theme="light">
    @include('includes.sidebar')

    <div class="pc-container">
        <div class="pc-content">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                <div>
                    <h4 class="mb-1 fw-bold"><i class="fab fa-whatsapp text-success me-2"></i>WhatsApp Wallet</h4>
                    <p class="text-muted mb-0 small">Manage your WhatsApp &amp; SMS messaging balance and view usage history.</p>
                </div>
            </div>

            <div id="walletAlertPlaceholder"></div>

            <div class="row g-3 mb-4">
                <div class="col-lg-5">
                    <div class="wallet-hero h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-white bg-opacity-25 text-white px-3 py-2 rounded-pill">
                                    <i class="fas fa-wallet me-1"></i> Available Balance
                                </span>
                                <span class="small text-white-50">{{ $restaurant->name }}</span>
                            </div>
                            <h1 class="fw-bold text-white mb-1" id="walletBalanceDisplay">₹{{ number_format((float) $wallet->balance, 2) }}</h1>
                            <p class="text-white-50 small mb-0">
                                Global Rate: <strong class="text-white">₹{{ number_format($globalRate, 4) }}</strong> / SMS
                                @if($estimatedMessages !== null)
                                    &bull; Est. <strong class="text-white" id="estMessagesDisplay">{{ number_format($estimatedMessages) }}</strong> messages left
                                @endif
                            </p>
                        </div>

                        <div class="row g-2 mt-4 pt-3 border-top border-white border-opacity-25">
                            <div class="col-6">
                                <small class="text-white-50 d-block">Total Credited</small>
                                <span class="fw-bold text-white">₹{{ number_format((float) $wallet->total_credited, 2) }}</span>
                            </div>
                            <div class="col-6">
                                <small class="text-white-50 d-block">Total Used</small>
                                <span class="fw-bold text-white">₹{{ number_format((float) $wallet->total_debited, 2) }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="wallet-stat-box d-flex flex-column justify-content-between">
                        <div>
                            <h6 class="fw-bold mb-1"><i class="fas fa-bolt text-success me-2"></i>Recharge WhatsApp Wallet</h6>
                            <p class="text-muted small mb-3">Add funds instantly via Razorpay or request a manual top-up from Admin.</p>

                            <div class="d-flex flex-wrap gap-2 mb-3">
                                @foreach([100, 250, 500, 1000, 2500] as $preset)
                                    <button type="button" class="preset-chip {{ $preset === 500 ? 'active' : '' }}"
                                            onclick="selectPresetAmount({{ $preset }}, this)">₹{{ number_format($preset) }}</button>
                                @endforeach
                            </div>

                            <div class="row g-2 align-items-end">
                                <div class="col-sm-7">
                                    <label class="form-label small fw-semibold mb-1">Recharge Amount (₹)</label>
                                    <div class="input-group">
                                        <span class="input-group-text">₹</span>
                                        <input type="number" id="rechargeAmountInput" class="form-control fw-semibold"
                                               min="10" max="100000" step="0.01" value="500" oninput="updateRechargePreview()">
                                    </div>
                                </div>
                                <div class="col-sm-5">
                                    <button type="button" id="btnRechargeWallet" class="btn btn-success w-100 fw-semibold"
                                            {{ !$razorpayConfigured ? 'disabled' : '' }}>
                                        <i class="fas fa-plus-circle me-1"></i> Add Money
                                    </button>
                                </div>
                            </div>

                            <!-- Live Estimated Messages & Round-Off Preview -->
                            <div class="mt-3 p-3 rounded-3" style="background: #f8fafc; border: 1px dashed #cbd5e1;">
                                <div class="row g-2 text-sm">
                                    <div class="col-6 col-md-3">
                                        <small class="text-muted d-block">Per-SMS Rate</small>
                                        <span class="fw-bold text-dark">₹{{ number_format($globalRate, 4) }}</span>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <small class="text-muted d-block">Round Off</small>
                                        <span class="fw-bold text-secondary" id="previewRoundOff">₹0.00</span>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <small class="text-muted d-block">Payable (Rounded)</small>
                                        <span class="fw-bold text-success" id="previewRoundedAmount">₹500.00</span>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <small class="text-muted d-block">Est. Messages</small>
                                        <span class="fw-bold text-primary" id="previewEstimatedSms">
                                            {{ $globalRate > 0 ? number_format((int) floor(500 / $globalRate)) : '∞' }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                            @if(!$razorpayConfigured)
                                <small class="text-warning d-block mt-2">
                                    <i class="fas fa-info-circle me-1"></i> Online Razorpay recharge is currently unavailable. Please contact Super Admin to credit your wallet.
                                </small>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Transaction History -->
            <div class="card border-0 shadow-sm" style="border-radius: 14px; overflow: hidden;">
                <div class="card-header bg-light d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-list-alt text-primary me-2"></i>Transaction History</h6>
                    <form method="GET" action="{{ route('restaurant.whatsapp.wallet') }}" class="d-flex gap-2">
                        <select name="type" class="form-select form-select-sm" style="width: auto;">
                            <option value="">All Transactions</option>
                            <option value="credit" {{ $txType === 'credit' ? 'selected' : '' }}>Credits Only</option>
                            <option value="debit" {{ $txType === 'debit' ? 'selected' : '' }}>Debits Only</option>
                        </select>
                        <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                    </form>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th class="text-end">Amount</th>
                                <th class="text-end">Per-SMS Rate</th>
                                <th class="text-end">Balance After</th>
                                <th>Description</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($transactions as $tx)
                                <tr>
                                    <td class="small text-muted">{{ $tx->created_at ? $tx->created_at->format('d M Y, h:i A') : '' }}</td>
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
                                    <td colspan="6" class="text-center py-4 text-muted">No WhatsApp wallet transactions yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($transactions->hasPages())
                    <div class="card-footer bg-white">
                        {{ $transactions->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    @include('includes.script')
    @if($razorpayConfigured)
        <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    @endif
    <script>
        const GLOBAL_SMS_RATE = {{ (float) $globalRate }};

        function updateRechargePreview() {
            const inputEl = document.getElementById('rechargeAmountInput');
            const entered = Math.max(0, parseFloat(inputEl.value || '0') || 0);
            const rounded = Math.round(entered);
            const roundOff = rounded - entered;
            const roundOffEl = document.getElementById('previewRoundOff');
            const roundedEl = document.getElementById('previewRoundedAmount');
            const estSmsEl = document.getElementById('previewEstimatedSms');

            if (roundOffEl) {
                roundOffEl.textContent = (roundOff > 0.0001 ? '+' : '') + '₹' + roundOff.toFixed(2);
            }
            if (roundedEl) {
                roundedEl.textContent = '₹' + rounded.toFixed(2);
            }
            if (estSmsEl) {
                // Always round down (previous whole number) when division has decimals
                const estMsgs = GLOBAL_SMS_RATE > 0 ? Math.floor(rounded / GLOBAL_SMS_RATE) : 0;
                estSmsEl.textContent = GLOBAL_SMS_RATE > 0 ? estMsgs.toLocaleString() : '∞';
            }
        }

        function selectPresetAmount(amount, el) {
            document.getElementById('rechargeAmountInput').value = amount;
            document.querySelectorAll('.preset-chip').forEach(c => c.classList.remove('active'));
            el.classList.add('active');
            updateRechargePreview();
        }

        document.addEventListener('DOMContentLoaded', updateRechargePreview);

        function showWalletAlert(message, type) {
            const holder = document.getElementById('walletAlertPlaceholder');
            holder.innerHTML = `<div class="alert alert-${type} alert-dismissible fade show" role="alert">
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>`;
        }

        const rechargeBtn = document.getElementById('btnRechargeWallet');
        if (rechargeBtn) {
            rechargeBtn.addEventListener('click', async function () {
                const amount = parseFloat(document.getElementById('rechargeAmountInput').value || '0');
                if (isNaN(amount) || amount < 10) {
                    showWalletAlert('Minimum recharge amount is ₹10.', 'warning');
                    return;
                }

                rechargeBtn.disabled = true;
                try {
                    const createRes = await fetch(@json(route('restaurant.whatsapp.wallet.create_order')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': @json(csrf_token()),
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ amount }),
                    });
                    const orderData = await createRes.json();
                    if (!orderData.success) {
                        showWalletAlert(orderData.message || 'Unable to initiate recharge.', 'danger');
                        rechargeBtn.disabled = false;
                        return;
                    }

                    const rzp = new Razorpay({
                        key: orderData.key_id,
                        amount: orderData.amount_paise,
                        currency: orderData.currency,
                        name: orderData.restaurant_name,
                        description: 'WhatsApp Wallet Recharge',
                        order_id: orderData.order_id,
                        prefill: {
                            name: orderData.user_name,
                            email: orderData.user_email,
                            contact: orderData.user_phone,
                        },
                        handler: async function (response) {
                            const verifyRes = await fetch(@json(route('restaurant.whatsapp.wallet.verify')), {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': @json(csrf_token()),
                                    'Accept': 'application/json',
                                },
                                body: JSON.stringify({
                                    razorpay_order_id: response.razorpay_order_id,
                                    razorpay_payment_id: response.razorpay_payment_id,
                                    razorpay_signature: response.razorpay_signature,
                                    amount: orderData.amount,
                                    entered_amount: orderData.entered_amount,
                                    round_off: orderData.round_off,
                                }),
                            });
                            const verifyData = await verifyRes.json();
                            if (verifyData.success) {
                                window.location.reload();
                            } else {
                                showWalletAlert(verifyData.message || 'Verification failed.', 'danger');
                            }
                        },
                        modal: {
                            ondismiss: function () {
                                rechargeBtn.disabled = false;
                            }
                        }
                    });
                    rzp.open();
                } catch (err) {
                    showWalletAlert('Error initiating payment. Please try again.', 'danger');
                    rechargeBtn.disabled = false;
                }
            });
        }
    </script>
</body>
</html>
