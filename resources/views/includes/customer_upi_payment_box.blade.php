@php
    $upiCurrencyCode = strtoupper(restaurant_currency_code($restaurant_details ?? null));
    $isInrCurrency = ($upiCurrencyCode === 'INR');
    $upiIdClean = $isInrCurrency ? trim((string) ($restaurant_details->upi_id ?? '')) : '';
    $upiAmountVal = round(max(0, floatval($upiPayableAmount ?? 0)), 2);
    $upiAlreadyPaid = !empty($isAlreadyPaid);
    $upiPayeeName = trim((string) ($restaurant_details->name ?? config('app.name', 'Restaurant')));
    $upiOrderNote = 'Order ' . ltrim((string) ($orderRefLabel ?? ''), '#');
    $upiAmountFormatted = number_format($upiAmountVal, 2, '.', '');

    // Standard NPCI UPI deep link (keeps @ literal in pa for universal GPay/PhonePe/Paytm compatibility)
    $upiDeepLink = '';
    if ($upiIdClean !== '' && $upiAmountVal > 0) {
        $upiDeepLink = 'upi://pay?pa=' . str_replace('%40', '@', rawurlencode($upiIdClean))
            . '&pn=' . rawurlencode($upiPayeeName)
            . '&am=' . $upiAmountFormatted
            . '&cu=INR'
            . '&tn=' . rawurlencode($upiOrderNote);
    }

    $hasRestaurantQr = !empty($restaurant_details->qr_code_image);
    $restaurantQrSrc = $hasRestaurantQr ? asset('storage/restaurant/' . $restaurant_details->qr_code_image) : '';
@endphp

@if($upiIdClean !== '' && $upiAlreadyPaid)
    <div id="upiPaymentSection" style="margin-top: 16px; background: #ecfdf5; border: 1.5px solid #a7f3d0; border-radius: 16px; padding: 16px 18px; display: flex; align-items: center; gap: 12px;">
        <div style="width: 42px; height: 42px; border-radius: 12px; background: #10b981; color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0;">
            <i class="fas fa-check-circle"></i>
        </div>
        <div>
            <div style="font-weight: 800; color: #065f46; font-size: 0.94rem;">Payment Completed</div>
            <div style="font-size: 0.82rem; color: #047857; margin-top: 2px;">This order has been marked as paid by {{ $upiPayeeName }}. Thank you!</div>
        </div>
    </div>
@elseif($upiIdClean !== '' && $upiAmountVal > 0)
    <div id="upiPaymentSection" class="upi-payment-card" style="margin-top: 18px; background: linear-gradient(135deg, #f0fdf4 0%, #ffffff 55%, #eff6ff 100%); border: 1.5px solid #86efac; border-radius: 18px; padding: 18px 20px; box-shadow: 0 8px 24px rgba(16, 185, 129, 0.1);">
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; margin-bottom: 12px;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 40px; height: 40px; border-radius: 12px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 1.15rem; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);">
                    <i class="fas fa-mobile-screen-button"></i>
                </div>
                <div>
                    <div style="font-weight: 800; font-size: 0.98rem; color: #0f172a; line-height: 1.2;">Pay Online via UPI</div>
                    <div style="font-size: 0.78rem; color: #475569; font-weight: 600;">GPay &bull; PhonePe &bull; Paytm &bull; BHIM &bull; Any UPI App</div>
                </div>
            </div>
            <div style="text-align: right;">
                <div style="font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; font-weight: 700;">Payable Amount</div>
                <div style="font-size: 1.25rem; font-weight: 900; color: #059669;">₹{{ number_format($upiAmountVal, 2) }}</div>
            </div>
        </div>

        <!-- Primary UPI Deep Link Button -->
        <a href="{{ $upiDeepLink }}" id="btnMakeUpiPayment" style="display: flex; align-items: center; justify-content: center; gap: 10px; width: 100%; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: #ffffff; text-decoration: none; font-weight: 800; font-size: 0.96rem; padding: 13px 20px; border-radius: 14px; box-shadow: 0 6px 18px rgba(16, 185, 129, 0.32); transition: transform 0.15s ease;">
            <i class="fas fa-wallet"></i>
            <span>Make Payment &bull; ₹{{ number_format($upiAmountVal, 2) }}</span>
            <i class="fas fa-arrow-up-right-from-square" style="font-size: 0.82rem; opacity: 0.9;"></i>
        </a>

        <!-- UPI ID Copy Bar -->
        <div style="margin-top: 12px; background: #ffffff; border: 1px dashed #cbd5e1; border-radius: 12px; padding: 10px 12px; display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap;">
            <div style="min-width: 0;">
                <div style="font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; font-weight: 700;">Restaurant UPI ID</div>
                <div id="upiIdValueText" style="font-family: monospace; font-size: 0.9rem; font-weight: 800; color: #0f172a; word-break: break-all;">{{ $upiIdClean }}</div>
            </div>
            <div style="display: flex; align-items: center; gap: 6px; flex-shrink: 0;">
                <button type="button" onclick="copyCustomerUpiId('{{ addslashes($upiIdClean) }}', this)" style="background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1; border-radius: 8px; padding: 6px 11px; font-size: 0.78rem; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 5px;">
                    <i class="far fa-copy"></i> <span>Copy UPI</span>
                </button>
                @if($hasRestaurantQr)
                <button type="button" onclick="toggleRestaurantUpiQr(this)" style="background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; border-radius: 8px; padding: 6px 11px; font-size: 0.78rem; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 5px;">
                    <i class="fas fa-qrcode"></i> <span>Show QR</span>
                </button>
                @endif
            </div>
        </div>

        @if($hasRestaurantQr)
        <div id="restaurantUpiQrBox" style="display: none; margin-top: 12px; text-align: center; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px;">
            <img src="{{ $restaurantQrSrc }}" alt="Restaurant UPI QR Code" style="width: 180px; height: 180px; object-fit: contain; border-radius: 8px; border: 1px solid #f1f5f9;" onerror="this.parentElement.style.display='none'">
            <div style="font-size: 0.78rem; color: #475569; font-weight: 600; margin-top: 6px;">Scan with any UPI app to pay <strong>₹{{ number_format($upiAmountVal, 2) }}</strong></div>
        </div>
        @endif

        <!-- Manual Confirmation Note -->
        <div style="margin-top: 12px; background: #fffbeb; border: 1px solid #fde68a; border-radius: 10px; padding: 10px 12px; display: flex; align-items: flex-start; gap: 8px; font-size: 0.8rem; color: #92400e; line-height: 1.45;">
            <i class="fas fa-hand-holding-dollar" style="margin-top: 2px; color: #d97706; flex-shrink: 0;"></i>
            <div>
                <strong>Manual Verification:</strong> After paying in your UPI app, please <strong>show the payment confirmation screen</strong> to the restaurant staff / counter so they can mark your bill as paid.
            </div>
        </div>
    </div>

    <script>
        if (typeof window.copyCustomerUpiId !== 'function') {
            window.copyCustomerUpiId = function(upiId, btn) {
                var done = function() {
                    if (typeof showToast === 'function') {
                        showToast('UPI ID copied: ' + upiId, true);
                    }
                    if (btn) {
                        var orig = btn.innerHTML;
                        btn.innerHTML = '<i class="fas fa-check text-success"></i> <span>Copied</span>';
                        setTimeout(function() { btn.innerHTML = orig; }, 2000);
                    }
                };
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(upiId).then(done).catch(function() {
                        var ta = document.createElement('textarea');
                        ta.value = upiId;
                        document.body.appendChild(ta);
                        ta.select();
                        try { document.execCommand('copy'); } catch (e) {}
                        ta.remove();
                        done();
                    });
                } else {
                    var ta = document.createElement('textarea');
                    ta.value = upiId;
                    document.body.appendChild(ta);
                    ta.select();
                    try { document.execCommand('copy'); } catch (e) {}
                    ta.remove();
                    done();
                }
            };
        }
        if (typeof window.toggleRestaurantUpiQr !== 'function') {
            window.toggleRestaurantUpiQr = function(btn) {
                var box = document.getElementById('restaurantUpiQrBox');
                if (!box) return;
                var isHidden = box.style.display === 'none' || box.style.display === '';
                box.style.display = isHidden ? 'block' : 'none';
                if (btn) {
                    btn.innerHTML = isHidden
                        ? '<i class="fas fa-eye-slash"></i> <span>Hide QR</span>'
                        : '<i class="fas fa-qrcode"></i> <span>Show QR</span>';
                }
            };
        }
    </script>
@endif
