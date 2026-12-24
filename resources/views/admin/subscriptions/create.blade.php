<!DOCTYPE html>
<html lang="en">
<head>
    <title>Subscribe to {{ $plan->name }} - RestoPOS</title>
    @include('includes.style')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    <style>
        :root {
            --primary: #ff6a00;
            --primary-hover: #e65c00;
            --bg-light: #f8fafc;
            --surface: #ffffff;
            --text-primary: #1e293b;
            --text-secondary: #475569;
            --text-muted: #94a3b8;
            --border: #e2e8f0;
            --success: #10b981;
            --warning: #f59e0b;
            --warning-bg: #fffbeb;
            --warning-border: #f59e0b;
            --radius-lg: 16px;
            --radius-md: 12px;
            --radius-sm: 8px;
            --shadow-card: 0 4px 20px rgba(0,0,0,0.03);
            --shadow-hover: 0 10px 30px rgba(0,0,0,0.06);
        }

        body {
            background-color: var(--bg-light) !important;
            color: var(--text-primary);
        }

        .checkout-card {
            background: var(--surface);
            border-radius: var(--radius-lg);
            border: 1px solid var(--border);
            box-shadow: var(--shadow-card);
            overflow: hidden;
            margin-bottom: 30px;
        }

        .checkout-header {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            padding: 30px;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .checkout-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 250px;
            height: 250px;
            background: radial-gradient(circle, rgba(255, 106, 0, 0.15), transparent 75%);
            border-radius: 50%;
        }

        .checkout-header h3 {
            margin: 0;
            font-size: 1.6rem;
            font-weight: 700;
            color: white;
            position: relative;
            z-index: 1;
        }

        .checkout-header p {
            margin: 8px 0 0 0;
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.95rem;
            position: relative;
            z-index: 1;
        }

        .checkout-body {
            padding: 35px;
        }

        /* Modern Details List */
        .info-section-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            padding-bottom: 8px;
            border-bottom: 2px solid #f1f5f9;
        }

        .info-section-title i {
            color: var(--primary);
        }

        .details-grid {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .detail-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            background-color: #f8fafc;
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            transition: all 0.25s ease;
        }

        .detail-item:hover {
            background-color: #ffffff;
            border-color: rgba(255, 106, 0, 0.25);
            box-shadow: 0 4px 12px rgba(0,0,0,0.02);
            transform: translateY(-1px);
        }

        .detail-icon {
            width: 44px;
            height: 44px;
            background-color: #fff0e6;
            color: var(--primary);
            border-radius: var(--radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }

        .detail-text {
            display: flex;
            flex-direction: column;
            gap: 3px;
        }

        .detail-label {
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text-muted);
        }

        .detail-value {
            font-size: 0.95rem;
            font-weight: 700;
            color: var(--text-primary);
        }

        /* Pricing highlight */
        .detail-value.price-tag {
            color: var(--primary);
            font-size: 1.1rem;
        }

        /* User profile cards */
        .user-detail-icon {
            background-color: #e0f2fe;
            color: #0284c7;
        }

        /* Premium Warning Alert */
        .alert-premium {
            background-color: var(--warning-bg);
            border: 1px solid #fde68a;
            border-left: 4px solid var(--warning);
            border-radius: var(--radius-md);
            padding: 20px;
            color: #92400e;
            display: flex;
            gap: 15px;
            align-items: flex-start;
            margin-top: 20px;
        }

        .alert-premium i {
            font-size: 1.3rem;
            color: var(--warning);
            margin-top: 2px;
        }

        .alert-premium-content {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .alert-premium-title {
            font-weight: 700;
            font-size: 0.95rem;
        }

        .alert-premium-desc {
            font-size: 0.85rem;
            line-height: 1.5;
            color: #b45309;
        }

        /* Checkout Actions */
        .checkout-actions-wrapper {
            margin-top: 40px;
            padding-top: 30px;
            border-top: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .btn-submit-checkout {
            background: linear-gradient(to right, var(--primary), #ff8c42);
            color: white !important;
            border: none;
            padding: 15px 35px;
            border-radius: var(--radius-sm);
            font-weight: 700;
            font-size: 1rem;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            box-shadow: 0 4px 15px rgba(255, 106, 0, 0.2);
            cursor: pointer;
        }

        .btn-submit-checkout:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(255, 106, 0, 0.35);
        }

        .btn-submit-checkout:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none !important;
            box-shadow: none !important;
            background: #94a3b8 !important;
        }

        @keyframes checkoutBtnActivePulse {
            0% { transform: scale(0.97); box-shadow: 0 0 0 0 rgba(255, 106, 0, 0.6); }
            70% { transform: scale(1.02); box-shadow: 0 0 0 10px rgba(255, 106, 0, 0); }
            100% { transform: scale(1); box-shadow: 0 4px 15px rgba(255, 106, 0, 0.35); }
        }

        .btn-submit-checkout.is-active-ready {
            animation: checkoutBtnActivePulse 0.45s ease-out;
            box-shadow: 0 4px 15px rgba(255, 106, 0, 0.35) !important;
        }

        .terms-card-wrapper {
            transition: all 0.25s ease;
        }

        .terms-card-wrapper:hover {
            border-color: #cbd5e1 !important;
            background: #ffffff !important;
        }

        .btn-cancel-checkout {
            background-color: var(--surface);
            color: var(--text-secondary) !important;
            border: 1px solid var(--border);
            padding: 15px 30px;
            border-radius: var(--radius-sm);
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
        }

        .btn-cancel-checkout:hover {
            background-color: #f1f5f9;
            color: var(--text-primary) !important;
            transform: translateY(-1px);
        }

        .btn-update-profile {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background-color: var(--primary);
            color: white !important;
            border: none;
            padding: 8px 16px;
            border-radius: var(--radius-sm);
            font-weight: 600;
            font-size: 0.85rem;
            margin-top: 10px;
            align-self: flex-start;
            transition: all 0.25s;
            text-decoration: none;
            box-shadow: 0 2px 8px rgba(255, 106, 0, 0.15);
        }

        .btn-update-profile:hover {
            background-color: var(--primary-hover);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(255, 106, 0, 0.25);
            text-decoration: none;
        }
    </style>
</head>
<body data-pc-theme="light">
    <!-- Loader -->
    <div class="loader-bg">
        <div class="loader-track">
            <div class="loader-fill"></div>
        </div>
    </div>

    <!-- Sidebar -->
    @include('includes.sidebar')

    <!-- Main Container -->
    <div class="pc-container">
        <div class="pc-content">
            
            <!-- Breadcrumb -->
            <div class="page-header">
                <div class="page-block">
                    <div class="row align-items-center">
                        <div class="col-md-12">
                            <div class="page-header-title">
                                <h5 class="m-b-10">Subscription Setup</h5>
                            </div>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="#">Home</a></li>
                                <li class="breadcrumb-item"><a href="{{ route('select.plan.page') }}">Plans</a></li>
                                <li class="breadcrumb-item" aria-current="page">Subscribe</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Breadcrumb end -->

            <div class="row justify-content-center">
                <div class="col-xl-10 col-lg-12">
                    <div class="checkout-card">
                        
                        <!-- Header banner -->
                        <div class="checkout-header">
                            <h3><i class="fas fa-shopping-basket me-2"></i>Review Subscription Checkout</h3>
                            <p>Verify your selected plan details and store information before proceeding to secure payment</p>
                        </div>
                        
                        <!-- Body -->
                        <div class="checkout-body">
                            
                            @include('includes.message')
                            
                            <div class="row">
                                <!-- Left Column: Plan Details -->
                                <div class="col-md-6 mb-4 mb-md-0">
                                    <h5 class="info-section-title"><i class="fas fa-gem"></i> Plan Specifications</h5>
                                    
                                    <div class="details-grid">
                                        <div class="detail-item">
                                            <div class="detail-icon"><i class="fas fa-bookmark"></i></div>
                                            <div class="detail-text">
                                                <span class="detail-label">Selected Plan</span>
                                                <span class="detail-value">{{ $plan->name }}</span>
                                            </div>
                                        </div>

                                        <div class="detail-item">
                                            <div class="detail-icon"><i class="fas fa-globe-asia"></i></div>
                                            <div class="detail-text">
                                                <span class="detail-label">Plan Market Type</span>
                                                <span class="detail-value">
                                                    @if(($plan->plan_type ?? 'DOMESTIC') === 'INTERNATIONAL')
                                                        <span class="badge bg-dark text-white"><i class="fas fa-globe me-1"></i> International (No GST)</span>
                                                    @else
                                                        <span class="badge bg-info text-dark"><i class="fas fa-flag me-1"></i> Domestic (Incl. 18% GST)</span>
                                                    @endif
                                                </span>
                                            </div>
                                        </div>
                                        
                                        <div class="detail-item">
                                            <div class="detail-icon"><i class="fas fa-tag"></i></div>
                                            <div class="detail-text">
                                                <span class="detail-label">Plan Price</span>
                                                <span class="detail-value price-tag">
                                                    @if($plan->price == 0)
                                                        FREE
                                                    @else
                                                        @php
    $cCurr = strtoupper($plan->currency ?? 'INR');
    $cSym = ($cCurr === 'USD') ? '$' : (($cCurr === 'EUR') ? '€' : (($cCurr === 'GBP') ? '£' : '₹'));
@endphp
{{ $cSym }}{{ number_format($plan->price, 2) }} {{ $cCurr }}
                                                    @endif
                                                </span>
                                            </div>
                                        </div>
                                        
                                        <div class="detail-item">
                                            <div class="detail-icon"><i class="fas fa-history"></i></div>
                                            <div class="detail-text">
                                                <span class="detail-label">Billing Frequency</span>
                                                <span class="detail-value">{{ ucfirst($plan->billing_cycle) }}</span>
                                            </div>
                                        </div>
                                        
                                        <div class="detail-item">
                                            <div class="detail-icon"><i class="fas fa-clock"></i></div>
                                            <div class="detail-text">
                                                <span class="detail-label">Validity Period</span>
                                                <span class="detail-value">{{ $plan->duration_days }} Days</span>
                                            </div>
                                        </div>
                                        
                                        <div class="detail-item">
                                            <div class="detail-icon"><i class="fas fa-info-circle"></i></div>
                                            <div class="detail-text">
                                                <span class="detail-label">Description</span>
                                                <span class="detail-value" style="font-weight: 500; font-size: 0.85rem;">
                                                    {{ $plan->description ?? 'All standard package features included.' }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Right Column: Billing Information -->
                                <div class="col-md-6">
                                    <h5 class="info-section-title"><i class="fas fa-user-circle"></i> Subscriber Details</h5>
                                    
                                    <div class="details-grid">
                                        <div class="detail-item">
                                            <div class="detail-icon user-detail-icon" style="background-color: #f0fdf4; color: #15803d;"><i class="fas fa-store"></i></div>
                                            <div class="detail-text">
                                                <span class="detail-label">Restaurant Name</span>
                                                <span class="detail-value">{{ $user->restaurant->name ?? 'Your Restaurant' }}</span>
                                            </div>
                                        </div>
                                         
                                        <div class="detail-item">
                                            <div class="detail-icon user-detail-icon"><i class="fas fa-user"></i></div>
                                            <div class="detail-text">
                                                <span class="detail-label">Authorized Contact</span>
                                                <span class="detail-value">{{ $user->name }}</span>
                                            </div>
                                        </div>
                                        
                                        <div class="detail-item">
                                            <div class="detail-icon user-detail-icon"><i class="fas fa-envelope"></i></div>
                                            <div class="detail-text">
                                                <span class="detail-label">Notification Email</span>
                                                <span class="detail-value">{{ $user->email }}</span>
                                            </div>
                                        </div>
                                        
                                        <div class="detail-item">
                                            <div class="detail-icon user-detail-icon"><i class="fas fa-phone-alt"></i></div>
                                            <div class="detail-text">
                                                <span class="detail-label">Mobile Number</span>
                                                <span class="detail-value">{{ $user->phone ?? 'Not Registered' }}</span>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Phone number registration warning -->
                                    @if(!$user->phone)
                                        <div class="alert-premium">
                                            <i class="fas fa-exclamation-triangle"></i>
                                            <div class="alert-premium-content">
                                                <span class="alert-premium-title">Contact Number Required</span>
                                                <span class="alert-premium-desc">
                                                    A valid mobile number is required by the payment gateway to complete transactions securely. Please register your contact number now.
                                                </span>
                                                <a href="{{ route('restaurant.profile.index') }}" class="btn-update-profile">
                                                    <i class="fas fa-user-edit"></i> Edit Profile
                                                </a>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                            
                            <!-- Form Actions -->
                            @php
                                $isStripePlan = ($plan->payment_gateway ?? '') === 'stripe' || in_array(strtoupper((string) ($plan->showing_plan ?? 'IND')), ['EU', 'US'], true);
                                $billRest = $restaurant ?? ($user->restaurant ?? null);
                                $billRestGstin = trim((string) ($billRest->gstin ?? ''));
                                $billRestName = trim((string) ($billRest->name ?? ''));
                                $billRestAddr = trim((string) ($billRest->address ?? ''));
                                if (!empty($billRest->pincode)) {
                                    $billRestAddr = trim($billRestAddr . ($billRestAddr !== '' ? ', ' : '') . $billRest->pincode);
                                }
                                $defaultHasGst = !$isStripePlan && (old('_token') !== null
                                    ? (bool) old('has_gst')
                                    : ($billRestGstin !== ''));
                            @endphp
                            <div class="checkout-actions-wrapper">
                                <form action="{{ route('admin.subscriptions.store', $plan->id) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="plan_id" value="{{ $plan->id }}">

                                    @if(!$isStripePlan)
                                    {{-- Optional GST Billing Details (Per-Subscription Snapshot) --}}
                                    <div class="mb-3 p-3 rounded" style="background: #f8fafc; border: 1px solid #e2e8f0; text-align: left; max-width: 560px; margin: 0 auto 16px;">
                                        <div class="form-check d-flex align-items-center gap-2 mb-0">
                                            <input class="form-check-input mt-0" type="checkbox" name="has_gst" id="checkout_has_gst_checkbox" value="1" {{ $defaultHasGst ? 'checked' : '' }} style="cursor: pointer; width: 1.2em; height: 1.2em; accent-color: var(--primary);">
                                            <label class="form-check-label fw-bold text-dark mb-0" for="checkout_has_gst_checkbox" style="font-size: 0.92rem; cursor: pointer;">
                                                Do you have a GST? <span class="text-muted fw-normal small">(Optional — for GST tax invoice)</span>
                                            </label>
                                        </div>

                                        <div id="billing_gst_fields_box" class="mt-3 pt-3 border-top" style="display: {{ $defaultHasGst ? 'block' : 'none' }}; border-color: #e2e8f0 !important;">
                                            <div class="mb-2">
                                                <label for="billing_company_name" class="form-label small fw-bold text-dark mb-1">
                                                    Billing Company Name <span class="text-danger">*</span>
                                                </label>
                                                <input type="text" class="form-control form-control-sm @error('billing_company_name') is-invalid @enderror"
                                                       id="billing_company_name" name="billing_company_name"
                                                       value="{{ old('billing_company_name', $billRestName) }}"
                                                       placeholder="Enter legal / billing company name"
                                                       {{ $defaultHasGst ? 'required' : '' }}>
                                                @error('billing_company_name')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>

                                            <div class="mb-2">
                                                <label for="billing_company_details" class="form-label small fw-bold text-dark mb-1">
                                                    Billing Company Details / Address <span class="text-danger">*</span>
                                                </label>
                                                <textarea class="form-control form-control-sm @error('billing_company_details') is-invalid @enderror"
                                                          id="billing_company_details" name="billing_company_details" rows="2"
                                                          placeholder="Enter billing company address & details"
                                                          {{ $defaultHasGst ? 'required' : '' }}>{{ old('billing_company_details', $billRestAddr) }}</textarea>
                                                @error('billing_company_details')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>

                                            <div class="mb-1">
                                                <label for="billing_gst_number" class="form-label small fw-bold text-dark mb-1">
                                                    Billing GST Number (GSTIN) <span class="text-danger">*</span>
                                                </label>
                                                <input type="text" class="form-control form-control-sm text-uppercase @error('billing_gst_number') is-invalid @enderror"
                                                       id="billing_gst_number" name="billing_gst_number"
                                                       value="{{ old('billing_gst_number', $billRestGstin) }}"
                                                       placeholder="e.g. 27ABCDE1234F1Z5" maxlength="50"
                                                       {{ $defaultHasGst ? 'required' : '' }}>
                                                @error('billing_gst_number')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                            <small class="text-muted d-block mt-1" style="font-size: 0.76rem;">
                                                You can edit these pre-filled details for this subscription invoice.
                                            </small>
                                        </div>
                                    </div>
                                    @elseif($plan->price > 0)
                                    <div class="mb-3 p-3 rounded" style="background: #eff6ff; border: 1px solid #bfdbfe; text-align: left; max-width: 560px; margin: 0 auto 16px;">
                                        <div class="d-flex align-items-center gap-2 text-primary fw-bold small">
                                            <i class="fab fa-stripe fa-lg"></i>
                                            <span>Automatic Recurring Billing (Stripe Autopay)</span>
                                        </div>
                                        <div class="text-muted small mt-1">
                                            Your card will be charged automatically every {{ $plan->billing_cycle }} cycle. You can turn off auto-renew anytime from your Subscription Details page.
                                        </div>
                                    </div>
                                    @endif
                                    
                                    {{-- Terms & Conditions Acceptance Checkbox --}}
                                    <div class="terms-card-wrapper mb-3 p-3 rounded" style="background: #f8fafc; border: 1px solid #e2e8f0; text-align: left; max-width: 560px; margin: 0 auto 20px;">
                                        <div class="form-check d-flex align-items-start gap-2 mb-0">
                                            <input class="form-check-input mt-1" type="checkbox" name="terms" id="checkout_terms_checkbox" style="cursor: pointer; width: 1.2em; height: 1.2em; accent-color: var(--primary);">
                                            <label class="form-check-label text-muted mb-0" for="checkout_terms_checkbox" style="font-size: 0.85rem; cursor: pointer; line-height: 1.45;">
                                                I have read and agree to the <a href="{{ route('terms.conditions') }}" target="_blank" class="fw-bold text-decoration-underline text-primary">Terms &amp; Conditions</a> and <a href="{{ route('privacy.policy') }}" target="_blank" class="fw-bold text-decoration-underline text-primary">Privacy Policy</a>
                                            </label>
                                        </div>
                                    </div>

                                    @if(!$user->phone && !$isStripePlan)
                                        <button type="button" class="btn-submit-checkout" disabled title="Please update your profile contact number to proceed.">
                                            <i class="fas fa-lock-open me-2"></i> Register Mobile Number to Pay
                                        </button>
                                    @else
                                        <button type="submit" id="btn_submit_checkout" class="btn-submit-checkout" disabled>
                                            <i class="fas fa-shield-alt"></i> {{ ($isStripePlan && $plan->price > 0) ? 'Proceed to Stripe Autopay Checkout' : 'Proceed to Secure Payment' }}
                                        </button>
                                    @endif
                                    
                                    <a href="{{ route('select.plan.page') }}" class="btn-cancel-checkout">
                                        <i class="fas fa-arrow-left"></i> Return to Plans
                                    </a>
                                </form>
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

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const termsCheckbox = document.getElementById('checkout_terms_checkbox');
        const submitBtn = document.getElementById('btn_submit_checkout');
        const hasPhone = {{ !empty($user->phone) ? 'true' : 'false' }};
        const isStripePlan = {{ ($isStripePlan ?? false) ? 'true' : 'false' }};
        const canSubmitWithTerms = isStripePlan || hasPhone;

        function syncSubmitButton() {
            if (!termsCheckbox || !submitBtn || !canSubmitWithTerms) return;
            if (termsCheckbox.checked) {
                submitBtn.disabled = false;
                submitBtn.classList.remove('is-active-ready');
                void submitBtn.offsetWidth;
                submitBtn.classList.add('is-active-ready');
            } else {
                submitBtn.disabled = true;
                submitBtn.classList.remove('is-active-ready');
            }
        }

        if (termsCheckbox && submitBtn && canSubmitWithTerms) {
            termsCheckbox.addEventListener('change', syncSubmitButton);
            syncSubmitButton();
        }

        // Re-sync button state if user returns via browser Back button (bfcache) from Stripe/Razorpay
        window.addEventListener('pageshow', function(event) {
            if (event.persisted && submitBtn) {
                syncSubmitButton();
            }
        });

        const gstCheckbox = document.getElementById('checkout_has_gst_checkbox');
        const gstBox = document.getElementById('billing_gst_fields_box');
        const gstRequiredInputs = ['billing_company_name', 'billing_company_details', 'billing_gst_number']
            .map(id => document.getElementById(id))
            .filter(Boolean);

        function syncGstFieldsVisibility() {
            if (!gstCheckbox || !gstBox) return;
            const checked = gstCheckbox.checked;
            gstBox.style.display = checked ? 'block' : 'none';
            gstRequiredInputs.forEach(function(el) {
                el.required = checked;
            });
        }

        if (gstCheckbox) {
            gstCheckbox.addEventListener('change', syncGstFieldsVisibility);
            syncGstFieldsVisibility();
        }
    });
    </script>
</body>
</html>