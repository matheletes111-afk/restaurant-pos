<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Payment;
use App\Models\RazorpayCustomer;
use App\Models\RestaurantMaster;
use App\Models\User;
use App\Services\StripePlanService;
use Razorpay\Api\Api;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class SubscriptionController extends Controller
{
    private $razorpay;

    public function __construct()
    {
        $this->razorpay = new Api(config('services.razorpay.key_id'), config('services.razorpay.key_secret'));
    }

    // Show subscription page for a plan
    public function create($planId)
    {
        $plan = Plan::where('is_delete', 'N')->findOrFail($planId);
        $user = auth()->user();

        
        $subRestaurantId = $user->getSubscriptionRestaurantId() ?? $user->restaurant_id;

        // Check if user already has this plan active
        $existingSubscription = Subscription::where('user_id', $subRestaurantId)
            ->where('plan_id', $planId)
            ->whereIn('status', ['active', 'completed'])
            ->whereDate('end_date', '>=', now())
            ->latest('id')
            ->first();
        
        if ($existingSubscription) {
            return redirect()->route('plans.index')
                ->with('warning', 'You already have an active subscription for this plan.');
        }
        
        $restaurant = RestaurantMaster::find($subRestaurantId);
        return view('admin.subscriptions.create', compact('plan', 'user', 'restaurant'));
    }

    // Process subscription creation - UPDATED TO HANDLE FREE PLANS
    public function store(Request $request, $planId)
    {
        $plan = Plan::where('is_delete', 'N')->findOrFail($planId);
        $user = auth()->user();
        $subRestaurantId = $user->getSubscriptionRestaurantId() ?? $user->restaurant_id;
        
        // Check if user already has this plan active
        $existingSubscription = Subscription::where('user_id', $subRestaurantId)
            ->where('plan_id', $planId)
            ->whereIn('status', ['active', 'completed'])
            ->whereDate('end_date', '>=', now())
            ->latest('id')
            ->first();
        
        if ($existingSubscription) {
            return redirect()->route('plans.index')
                ->with('warning', 'You already have an active subscription for this plan.');
        }

        // Validate optional/conditional GST billing details before proceeding
        $gstValidator = Validator::make($request->all(), [
            'has_gst' => 'nullable|boolean',
            'billing_company_name' => 'required_if:has_gst,1,true,on|nullable|string|max:255',
            'billing_company_details' => 'required_if:has_gst,1,true,on|nullable|string|max:1000',
            'billing_gst_number' => 'required_if:has_gst,1,true,on|nullable|string|max:50',
        ], [
            'billing_company_name.required_if' => 'Please enter the Billing Company Name.',
            'billing_company_details.required_if' => 'Please enter the Billing Company Details / Address.',
            'billing_gst_number.required_if' => 'Please enter the Billing GST Number.',
        ]);

        if ($gstValidator->fails()) {
            return redirect()->back()
                ->withErrors($gstValidator)
                ->withInput();
        }
        
        // Handle FREE PLAN (price = 0)
        if ($plan->price == 0) {
            return $this->activateFreePlan($user, $plan, $request);
        }
        
        // Handle PAID PLAN (price > 0)
        return $this->processPaidPlan($user, $plan, $request);
    }

    private function extractBillingGstData(?Request $request): array
    {
        if (!$request || !$request->boolean('has_gst')) {
            return [
                'has_gst' => false,
                'billing_company_name' => null,
                'billing_company_details' => null,
                'billing_gst_number' => null,
            ];
        }

        return [
            'has_gst' => true,
            'billing_company_name' => trim((string) $request->input('billing_company_name', '')) ?: null,
            'billing_company_details' => trim((string) $request->input('billing_company_details', '')) ?: null,
            'billing_gst_number' => strtoupper(trim((string) $request->input('billing_gst_number', ''))) ?: null,
        ];
    }

    // Activate free plan with trial check
    private function activateFreePlan($user, $plan, ?Request $request = null)
    {
        $subRestaurantId = $user->getSubscriptionRestaurantId() ?? $user->restaurant_id;

        // Check if user has already used a free trial
        $hasUsedFreeTrial = Subscription::where('user_id', $subRestaurantId)
            ->whereHas('plan', function($query) {
                $query->where('price', 0);
            })
            ->exists();
        
        if ($hasUsedFreeTrial) {
            return redirect()->route('plans.index')
                ->with('error', 'You have already used your free trial. Please choose a paid plan.');
        }
        
        DB::beginTransaction();
        
        try {
            $billingGstData = $this->extractBillingGstData($request);

            // 1. Create subscription record
            $subscription = new Subscription();
            $subscription->user_id = $subRestaurantId;
            $subscription->plan_id = $plan->id;
            $subscription->razorpay_plan_id = $plan->razorpay_plan_id;
            $subscription->razorpay_subscription_id = null; // No Razorpay ID for free plans
            $subscription->status = 'active';
            $subscription->start_date = now()->startOfDay();
            $subscription->end_date = now()->addDays(30);
            $subscription->renewal_date = now()->addDays($plan->duration_days);
            $subscription->auto_renew = 0; // Free plans don't auto-renew
            $subscription->has_gst = $billingGstData['has_gst'];
            $subscription->billing_company_name = $billingGstData['billing_company_name'];
            $subscription->billing_company_details = $billingGstData['billing_company_details'];
            $subscription->billing_gst_number = $billingGstData['billing_gst_number'];
            $subscription->save();

            // 2. Create payment record for free plan
            $payment = new Payment();
            $payment->user_id = $subRestaurantId;
            $payment->plan_id = $plan->id;
            $payment->subscription_id = $subscription->id;
            $payment->razorpay_payment_id = null;
            $payment->razorpay_order_id = null;
            $payment->razorpay_signature = null;
            $payment->amount = 0;
            $payment->currency = $currency ?? strtoupper($plan->currency ?? 'INR');
            $payment->status = 'success';
            $payment->description = "Free Plan Subscription: {$plan->name}";
            $payment->razorpay_response = null;
            $payment->save();

            DB::commit();

            return redirect()->route('admin.subscriptions.index')
                ->with('success', 'Free plan activated successfully!');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Free Plan Activation Error: ' . $e->getMessage());
            
            return redirect()->route('plans.index')
                ->with('error', 'Failed to activate free plan: ' . $e->getMessage());
        }
    }

    // Process paid plan subscription
    private function processPaidPlan($user, $plan, $request)
    {
        $validator = Validator::make($request->all(), [
            'plan_id' => 'required|exists:plans,id',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $subRestaurantId = $user->getSubscriptionRestaurantId() ?? $user->restaurant_id;
            $billingGstData = $this->extractBillingGstData($request);

            // 1. Customer Management (Self-healing & verified with Razorpay API)
            $restaurant = RestaurantMaster::find($subRestaurantId);
            $owner = $restaurant ? User::find($restaurant->owner_id) : $user;
            if (!$owner) {
                $owner = $user;
            }

            if ($this->isStripePlan($plan)) {
                return $this->processStripePaidPlan($user, $plan, $restaurant, $owner, (int) $subRestaurantId);
            }

            $cust_id = $this->ensureRazorpayCustomer($owner);

            // Ensure plan exists and is valid on current Razorpay account
            $razorpayPlanId = $this->ensureRazorpayPlan($plan);

            // 2. Check for existing subscription
            $existingSubscription = Subscription::where('user_id', $subRestaurantId)
                ->whereDate('start_date', '<=', now())
                ->whereDate('end_date', '>=', now())
                ->whereIn('status', ['active', 'completed'])
                ->latest('id')
                ->first();

            // 3. Determine if AutoPay is OFF (for 365 days / yearly / 1-cycle plan)
            $isOneTime = ((int)($plan->duration_days ?? 0) >= 365 || in_array(strtolower(trim($plan->billing_cycle ?? '')), ['yearly', 'annual', '1year']));
            $totalCount = $this->getTotalCount($plan->billing_cycle);

            $payableAmount = 0;
            $refundAmount = 0;

            if ($existingSubscription) {
                // Upgrade logic
                $oldPlan = Plan::find($existingSubscription->plan_id);
                
                if ($plan->price <= $oldPlan->price) {
                    return redirect()->back()
                        ->with('error', 'Only plan upgrades allowed during active subscription');
                }

                // Calculate proration discount for unused days
                $prorationData = $this->calculateProrationForRefund($existingSubscription, $oldPlan);
                $refundAmount = $prorationData['refund_amount']; // Credit from unused days
                
                // Direct discount applied: Customer only pays the net difference (e.g. ₹600 - ₹25 = ₹575)
                $payableAmount = max(0, $plan->price - $refundAmount);
                $currency = strtoupper($plan->currency ?? 'INR');

                // For all upgrades, charge the net discounted difference directly at checkout (No bank refunds!)
                $isOneTime = true;
                $durationDays = $plan->duration_days ?: (in_array(strtolower(trim($plan->billing_cycle ?? '')), ['yearly', 'annual', '1year']) ? 365 : 30);

                $razorpayOrder = $this->razorpay->order->create([
                    'receipt' => 'sub_upg_' . substr(uniqid(), -6) . '_' . $subRestaurantId,
                    'amount' => max((int)round($payableAmount * 100), 100), // in paise (Razorpay min ₹1)
                    'currency' => strtoupper($plan->currency ?? session('currency') ?? 'INR'),
                    'notes' => [
                        'user_id' => (string)$subRestaurantId,
                        'plan_id' => (string)$plan->id,
                        'previous_plan' => (string)$oldPlan->id,
                        'proration_discount' => (string)$refundAmount,
                        'is_upgrade' => '1',
                        'duration_days' => (string)$durationDays,
                        'auto_renew' => '0'
                    ]
                ]);
                $orderId = $razorpayOrder->id;
                $subscription = null;
            } else {
                // New subscription
                $payableAmount = $plan->price;
                $currency = strtoupper($plan->currency ?? 'INR');

                if ($isOneTime) {
                    // One-time payment for 365 days: AutoPay OFF (standard Razorpay Order)
                    $razorpayOrder = $this->razorpay->order->create([
                        'receipt' => 'sub_ord_' . substr(uniqid(), -6) . '_' . $subRestaurantId,
                        'amount' => max((int)round($payableAmount * 100), 100),
                        'currency' => strtoupper($plan->currency ?? session('currency') ?? 'INR'),
                        'notes' => [
                            'user_id' => (string)$subRestaurantId,
                            'plan_id' => (string)$plan->id,
                            'is_one_time' => '1',
                            'duration_days' => (string)($plan->duration_days ?: 365),
                            'auto_renew' => '0'
                        ]
                    ]);
                    $orderId = $razorpayOrder->id;
                    $subscription = null;
                } else {
                    // Create recurring subscription with AutoPay
                    $subPayload = [
                        'plan_id' => $razorpayPlanId,
                        'customer_notify' => 1,
                        'total_count' => $totalCount,
                        'notes' => [
                            'user_id' => (string)$subRestaurantId,
                            'is_initial' => true
                        ]
                    ];

                    if ($cust_id) {
                        $subPayload['customer_id'] = $cust_id;
                    }

                    $subscription = $this->razorpay->subscription->create($subPayload);
                    $orderId = $subscription->id;
                }
            }

            // 4. Create payment record for new plan
            $payment = new Payment();
            $payment->user_id = $subRestaurantId;
            $payment->plan_id = $plan->id;
            $payment->razorpay_order_id = $orderId;
            $payment->amount = $payableAmount;
            $payment->refund_amount = $refundAmount;
            $payment->gst_percentage = ($plan->plan_type === 'INTERNATIONAL') ? '0' : ($plan->gst_percentage !== null ? (string)$plan->gst_percentage : '18');
            $payment->currency = $currency ?? strtoupper($plan->currency ?? 'INR');
            $payment->status = 'pending';
            $payment->description = isset($existingSubscription)
                ? 'Upgrade to ' . $plan->name . ($refundAmount > 0 ? ' (Discount ₹' . number_format($refundAmount, 2) . ' applied)' : '')
                : ($isOneTime ? '365 Days Plan (AutoPay OFF)' : 'New subscription for ' . $plan->name);
            $payment->save();

            // 5. Store data in session for payment page
            session([
                'razorpay_order_id' => $isOneTime ? $orderId : null,
                'razorpay_subscription_id' => $isOneTime ? null : $orderId,
                'is_one_time' => $isOneTime,
                'is_upgrade' => isset($existingSubscription),
                'plan_id' => $plan->id,
                'user_id' => $subRestaurantId,
                'payable_amount' => $payableAmount,
                'currency' => $currency ?? strtoupper($plan->currency ?? 'INR'),
                'existing_subscription_id' => $existingSubscription->id ?? null,
                'refund_amount' => $refundAmount,
                'credit_amount' => $refundAmount,
                'billing_gst_data' => $billingGstData,
            ]);

            // 6. Return to payment page
            return view('admin.subscriptions.payment', [
                'order_id' => $isOneTime ? $orderId : null,
                'subscription_id' => $isOneTime ? null : $orderId,
                'is_one_time' => $isOneTime,
                'customer_id' => $cust_id,
                'plan' => $plan,
                'user' => $owner,
                'payable_amount' => $payableAmount,
                'currency' => $currency ?? strtoupper($plan->currency ?? 'INR'),
                'is_upgrade' => isset($existingSubscription),
                'existing_subscription' => $existingSubscription ?? null,
                'refund_amount' => $refundAmount,
                'billing_gst_data' => $billingGstData,
            ]);

        } catch (\Exception $e) {
            Log::error('Subscription Error: ' . $e->getMessage());
            return redirect()->back()
                ->with('error', 'Failed to create subscription: ' . $e->getMessage());
        }
    }

    // Method for proration credit / discount calculation
    private function calculateProrationForRefund($subscription, $oldPlan)
    {
        $startDate = !empty($subscription->start_date) ? Carbon::parse($subscription->start_date) : now();
        $endDate = !empty($subscription->end_date) 
            ? Carbon::parse($subscription->end_date) 
            : (clone $startDate)->addDays($oldPlan->duration_days ?: 30);

        // Total days in the subscription period (minimum 1 day)
        $totalDays = max(1, $startDate->diffInDays($endDate) + 1);
            
        // Calculate actual used days
        $usedDays = min(
            $startDate->diffInDays(now()) + 1,
            $totalDays
        );
        
        // Ensure at least 1 day is used for calculation
        $usedDays = max(1, $usedDays);
        
        // Calculate per day cost
        $perDayCost = ($oldPlan->price ?? 0) / $totalDays;
        
        // Discount credit for unused days
        $refundAmount = ($oldPlan->price ?? 0) - ($perDayCost * $usedDays);
        
        // Ensure credit is not negative
        $refundAmount = max(0, $refundAmount);

        return [
            'total_days' => $totalDays,
            'used_days' => $usedDays,
            'refund_amount' => round($refundAmount, 2)
        ];
    }

    // Change / Update Bank Account / Payment Method for existing subscription
    public function changePaymentMethod($id)
    {
        $user = auth()->user();
        $subscription = Subscription::with('plan')
            ->where('user_id', $user->restaurant_id)
            ->findOrFail($id);

        $plan = $subscription->plan;

        if (!$plan || $plan->price == 0) {
            return redirect()->route('admin.subscriptions.index')
                ->with('error', 'Bank details cannot be updated for a Free plan.');
        }

        if ($subscription->payment_gateway === 'stripe') {
            try {
                $restaurant = RestaurantMaster::find($user->restaurant_id);
                $owner = $restaurant ? User::find($restaurant->owner_id) : $user;
                $stripeService = app(StripePlanService::class);
                $customerId = $subscription->stripe_customer_id ?: ($restaurant ? $stripeService->ensureCustomer($restaurant, $owner ?: $user) : null);
                if (!$customerId) {
                    throw new \RuntimeException('Stripe customer record not found.');
                }
                $portal = $stripeService->createBillingPortalSession($customerId, route('admin.subscriptions.show', $subscription->id));
                return redirect()->away($portal['url']);
            } catch (\Exception $e) {
                return redirect()->route('admin.subscriptions.show', $subscription->id)
                    ->with('error', 'Unable to open Stripe billing portal: ' . $e->getMessage());
            }
        }

        try {
            // 1. Customer Management (Self-healing & verified with Razorpay API)
            $restaurant = RestaurantMaster::find($user->restaurant_id);
            $owner = $restaurant ? User::find($restaurant->owner_id) : $user;
            if (!$owner) {
                $owner = $user;
            }

            $cust_id = $this->ensureRazorpayCustomer($owner);

            // Ensure plan exists and is valid on current Razorpay account
            $razorpayPlanId = $this->ensureRazorpayPlan($plan);

            // 2. Create new Razorpay subscription for this plan
            $totalCount = $this->getTotalCount($plan->billing_cycle);
            
            $subPayload = [
                'plan_id' => $razorpayPlanId,
                'customer_notify' => 1,
                'total_count' => $totalCount,
                'notes' => [
                    'user_id' => (string)$user->restaurant_id,
                    'is_payment_method_update' => '1',
                    'old_subscription_id' => (string)$subscription->id,
                    'old_razorpay_subscription_id' => (string)$subscription->razorpay_subscription_id
                ]
            ];

            if ($cust_id) {
                $subPayload['customer_id'] = $cust_id;
            }

            $newRzpSub = $this->razorpay->subscription->create($subPayload);

            // 3. Create a pending payment record
            $payment = new Payment();
            $payment->user_id = $user->restaurant_id;
            $payment->plan_id = $plan->id;
            $payment->razorpay_order_id = $newRzpSub->id;
            $payment->amount = $plan->price;
            $payment->gst_percentage = ($plan->plan_type === 'INTERNATIONAL') ? '0' : ($plan->gst_percentage !== null ? (string)$plan->gst_percentage : '18');
            $payment->currency = $currency ?? strtoupper($plan->currency ?? 'INR');
            $payment->status = 'pending';
            $payment->description = "Update Payment Method / Bank for {$plan->name}";
            $payment->save();

            // 4. Save session data
            session([
                'razorpay_subscription_id' => $newRzpSub->id,
                'plan_id' => $plan->id,
                'user_id' => $user->restaurant_id,
                'payable_amount' => $plan->price,
                'is_payment_method_update' => true,
                'old_subscription_id' => $subscription->id,
                'old_razorpay_subscription_id' => $subscription->razorpay_subscription_id
            ]);

            return view('admin.subscriptions.payment', [
                'subscription_id' => $newRzpSub->id,
                'customer_id' => $cust_id,
                'plan' => $plan,
                'user' => $owner,
                'payable_amount' => $plan->price,
                'is_upgrade' => false,
                'is_payment_method_update' => true,
                'existing_subscription' => $subscription,
                'old_subscription_id' => $subscription->id
            ]);

        } catch (\Exception $e) {
            Log::error('Change Payment Method Error: ' . $e->getMessage());
            return redirect()->route('admin.subscriptions.index')
                ->with('error', 'Failed to initiate bank account update: ' . $e->getMessage());
        }
    }

    // Show payment page
    public function payment()
    {
        if (!session()->has('razorpay_subscription_id') && !session()->has('razorpay_order_id')) {
            return redirect()->route('plans.index')
                ->with('error', 'No subscription found. Please create a subscription first.');
        }

        $plan = Plan::find(session('plan_id'));
        $user = auth()->user();
        $restaurant = RestaurantMaster::find($user->restaurant_id);
        $owner = $restaurant ? User::find($restaurant->owner_id) : $user;
        if (!$owner) {
            $owner = $user;
        }

        return view('admin.subscriptions.payment', [
            'order_id' => session('razorpay_order_id'),
            'subscription_id' => session('razorpay_subscription_id'),
            'is_one_time' => session('is_one_time', false),
            'plan' => $plan,
            'user' => $owner,
            'payable_amount' => session('payable_amount'),
            'razorpay_key' => config('services.razorpay.key_id'),
            'existing_subscription_id' => session('existing_subscription_id'),
            'credit_amount' => session('credit_amount'),
            'refund_amount' => session('refund_amount', 0),
            'is_upgrade' => session('existing_subscription_id') ? true : false,
            'existing_subscription' => session('existing_subscription_id') ? Subscription::find(session('existing_subscription_id')) : null,
            'is_payment_method_update' => session('is_payment_method_update', false),
            'old_subscription_id' => session('old_subscription_id'),
            'billing_gst_data' => session('billing_gst_data', [
                'has_gst' => false,
                'billing_company_name' => null,
                'billing_company_details' => null,
                'billing_gst_number' => null,
            ]),
        ]);
    }

    public function paymentSuccess(Request $request)
    {
        DB::beginTransaction();
        
        try {
            Log::info('Payment Success Request:', $request->all());
            
            $orderId = $request->razorpay_order_id ?? session('razorpay_order_id');
            $subscriptionId = $request->razorpay_subscription_id ?? 
                             session('razorpay_subscription_id') ?? 
                             $request->subscription_id;

            $user = auth()->user() ?? User::find($request->user_id);
            if (!$user) {
                throw new \Exception('Authenticated user or User ID not found');
            }
            $subRestaurantId = method_exists($user, 'getSubscriptionRestaurantId') 
                ? ($user->getSubscriptionRestaurantId() ?? $user->restaurant_id) 
                : $user->restaurant_id;

            $plan = Plan::find(session('plan_id') ?? $request->plan_id);
            if (!$plan) {
                // Fallback plan lookup from pending payment
                $fallbackPayment = Payment::where('user_id', $subRestaurantId)
                    ->where(function($q) use ($orderId, $subscriptionId) {
                        if ($subscriptionId) $q->where('razorpay_order_id', $subscriptionId);
                        if ($orderId) $q->orWhere('razorpay_order_id', $orderId);
                    })
                    ->latest('id')
                    ->first();
                if ($fallbackPayment && $fallbackPayment->plan_id) {
                    $plan = Plan::find($fallbackPayment->plan_id);
                }
            }

            if (!$plan) {
                throw new \Exception('Subscription plan not found');
            }

            // Determine if AutoPay is OFF (one-time payment) vs recurring subscription
            // If subscriptionId is present and starts with 'sub_', it is DEFINITELY a recurring subscription
            $hasRzpSub = (!empty($subscriptionId) && str_starts_with((string)$subscriptionId, 'sub_'));
            
            $isOneTime = false;
            if (!$hasRzpSub) {
                $isOneTime = session('is_one_time', false) || 
                             $request->is_one_time == '1' || 
                             session('is_upgrade', false) ||
                             ((int)($plan->duration_days ?? 0) >= 365) ||
                             !empty($orderId);
            }
            
            if (!$isOneTime && !$subscriptionId) {
                throw new \Exception('Subscription ID not found in request or session');
            }
            if ($isOneTime && !$orderId) {
                throw new \Exception('Order ID not found in request or session');
            }

            // Get restaurant details
            $restaurant = RestaurantMaster::find($subRestaurantId);
            
            // Verify payment signature
            if ($request->razorpay_payment_id && $request->razorpay_signature) {
                try {
                    if ($isOneTime) {
                        $attributes = [
                            'razorpay_payment_id' => $request->razorpay_payment_id,
                            'razorpay_order_id' => $orderId,
                            'razorpay_signature' => $request->razorpay_signature
                        ];
                    } else {
                        $attributes = [
                            'razorpay_payment_id' => $request->razorpay_payment_id,
                            'razorpay_subscription_id' => $subscriptionId,
                            'razorpay_signature' => $request->razorpay_signature
                        ];
                    }
                    $this->razorpay->utility->verifyPaymentSignature($attributes);
                    Log::info('Payment signature verified successfully');
                } catch (\Exception $e) {
                    Log::warning('Payment signature verification failed: ' . $e->getMessage());
                    // Fallback check: if subscription check failed, try order signature if orderId is available
                    $fallbackOk = false;
                    if (!$isOneTime && !empty($orderId) && str_starts_with((string)$orderId, 'order_')) {
                        try {
                            $this->razorpay->utility->verifyPaymentSignature([
                                'razorpay_payment_id' => $request->razorpay_payment_id,
                                'razorpay_order_id' => $orderId,
                                'razorpay_signature' => $request->razorpay_signature
                            ]);
                            $fallbackOk = true;
                            Log::info('Payment signature verified successfully via orderId fallback');
                        } catch (\Exception $fallbackEx) {
                            Log::warning('Fallback signature verification also failed: ' . $fallbackEx->getMessage());
                        }
                    }
                    if (!$fallbackOk && env('APP_ENV') === 'production') {
                        throw new \Exception('Payment verification failed');
                    }
                }
            }

            $razorpaySubscription = null;
            if (!$isOneTime && $subscriptionId) {
                // 1. Fetch subscription from Razorpay to check its status
                try {
                    $razorpaySubscription = $this->razorpay->subscription->fetch($subscriptionId);
                    Log::info('Razorpay Subscription Status: ' . ($razorpaySubscription->status ?? 'unknown'));
                    
                    if (isset($razorpaySubscription->status) && $razorpaySubscription->status === 'created') {
                        sleep(2);
                        $razorpaySubscription = $this->razorpay->subscription->fetch($subscriptionId);
                    }
                } catch (\Exception $e) {
                    Log::error('Failed to fetch subscription from Razorpay: ' . $e->getMessage());
                    // Do not abort if it's a transient gateway read error; continue to activate
                }
            }

            // 2. Fetch payment details from Razorpay to get rich method & account info AND exact amount charged
            $paymentMethod = 'Online / Gateway';
            $actualAmountCharged = null;
            if ($request->razorpay_payment_id) {
                try {
                    $razorpayPayment = $this->razorpay->payment->fetch($request->razorpay_payment_id);
                    if ($razorpayPayment && !empty($razorpayPayment->amount)) {
                        $actualAmountCharged = round($razorpayPayment->amount / 100, 2);
                    }
                    $rawMethod = strtolower($razorpayPayment->method ?? '');
                    if ($rawMethod === 'card' && isset($razorpayPayment->card)) {
                        $network = $razorpayPayment->card->network ?? 'Card';
                        $last4 = $razorpayPayment->card->last4 ?? '';
                        $cardType = ucfirst($razorpayPayment->card->type ?? 'Card');
                        $paymentMethod = "{$network} {$cardType} (•••• {$last4})";
                    } elseif ($rawMethod === 'netbanking') {
                        $bank = $razorpayPayment->bank ?? 'Bank';
                        $paymentMethod = "Net Banking ({$bank})";
                    } elseif ($rawMethod === 'upi') {
                        $vpa = $razorpayPayment->vpa ?? 'UPI';
                        $paymentMethod = "UPI ({$vpa})";
                    } elseif ($rawMethod === 'emandate' || $rawMethod === 'nach') {
                        $bank = $razorpayPayment->bank ?? 'Bank';
                        $paymentMethod = "e-Mandate Bank A/C ({$bank})";
                    } else {
                        $paymentMethod = ucfirst($rawMethod ?: 'Online');
                    }
                } catch (\Exception $e) {
                    Log::warning('Failed to fetch payment method from Razorpay: ' . $e->getMessage());
                }
            }

            $isPaymentMethodUpdate = session('is_payment_method_update') || $request->is_payment_method_update;
            $oldSubscriptionId = session('old_subscription_id') ?? $request->old_subscription_id;
            $oldRazorpaySubId = session('old_razorpay_subscription_id') ?? $request->old_razorpay_subscription_id;

            // Find existing pending payment for this order/subscription or create new
            $targetOrderId = $isOneTime ? $orderId : ($subscriptionId ?: $orderId);
            $payment = Payment::where('user_id', $subRestaurantId)
                ->where(function($q) use ($orderId, $subscriptionId, $targetOrderId) {
                    $q->where('razorpay_order_id', $targetOrderId);
                    if ($subscriptionId) {
                        $q->orWhere('razorpay_order_id', $subscriptionId);
                    }
                    if ($orderId) {
                        $q->orWhere('razorpay_order_id', $orderId);
                    }
                })
                ->orderBy('id', 'desc')
                ->first();

            if (!$payment) {
                $payment = new Payment();
                $payment->user_id = $subRestaurantId;
                $payment->razorpay_order_id = $targetOrderId;
            }

            // Determine final payment amount: prefer actual amount charged by Razorpay, then session, then pending payment record, then plan price
            $finalAmount = $actualAmountCharged 
                ?? session('payable_amount') 
                ?? ($payment->amount && $payment->amount > 0 ? (float)$payment->amount : null)
                ?? $plan->price;

            $payment->plan_id = $plan->id;
            $payment->razorpay_payment_id = $request->razorpay_payment_id;
            $payment->razorpay_signature = $request->razorpay_signature;
            $payment->razorpay_response = json_encode($request->all());
            $payment->amount = $finalAmount;
            $payment->currency = strtoupper($plan->currency ?? session('currency') ?? 'INR');
            $payment->status = 'success';
            $isUpgrade = session('is_upgrade') || session('existing_subscription_id') || $request->existing_subscription_id;
            $appliedDiscount = session('refund_amount') ?? $request->credit_amount ?? 0;

            if ($isUpgrade) {
                $payment->description = 'Upgrade to ' . $plan->name . ($appliedDiscount > 0 ? ' (Discount ₹' . number_format($appliedDiscount, 2) . ' applied)' : '');
            } elseif ($isOneTime) {
                $payment->description = $plan->name . ' (' . ($plan->duration_days ?: 365) . ' Days - AutoPay OFF)';
            } elseif ($isPaymentMethodUpdate) {
                $payment->description = 'Updated AutoPay Bank/Card for ' . $plan->name;
            } else {
                $payment->description = 'Subscription payment for ' . $plan->name;
            }
            $payment->payment_method = $paymentMethod;
            $payment->gst_percentage = ($plan->plan_type === 'INTERNATIONAL') ? '0' : ($plan->gst_percentage !== null ? (string)$plan->gst_percentage : '18');
            if (session()->has('refund_amount')) {
                $payment->refund_amount = session('refund_amount');
            }
            $payment->save();

            // 3. Create or update subscription record
            if ($isOneTime) {
                $startDate = now()->toDateTimeString();
                $duration = $plan->duration_days ?: (in_array(strtolower(trim($plan->billing_cycle ?? '')), ['yearly', 'annual', '1year']) ? 365 : 30);
                $endDate = now()->addDays($duration)->endOfDay()->toDateTimeString();
                $renewalDate = now()->addDays($duration)->toDateTimeString();
                $status = 'active';
                $autoRenew = 0; // AUTOPAY OFF for one-time / upgrade difference payment
                $targetRzpSubId = null;
            } else {
                $start_at_ts = $razorpaySubscription ? ($razorpaySubscription->current_start ?? $razorpaySubscription->start_at) : null;
                $end_at_ts = $razorpaySubscription ? ($razorpaySubscription->current_end ?? $razorpaySubscription->end_at) : null;
                $charge_at_ts = $razorpaySubscription ? $razorpaySubscription->charge_at : null;

                $startDate = ($start_at_ts && $start_at_ts > 0) ? date('Y-m-d H:i:s', $start_at_ts) : now()->toDateTimeString();
                
                $endDate = ($end_at_ts && $end_at_ts > $start_at_ts) 
                    ? date('Y-m-d H:i:s', $end_at_ts) 
                    : \Carbon\Carbon::parse($startDate)->addDays($plan->duration_days - 1)->endOfDay()->toDateTimeString();
                    
                $renewalDate = ($charge_at_ts && $charge_at_ts > $start_at_ts) 
                    ? date('Y-m-d H:i:s', $charge_at_ts) 
                    : \Carbon\Carbon::parse($startDate)->addDays($plan->duration_days)->toDateTimeString();

                $status = $razorpaySubscription ? $razorpaySubscription->status : 'active';
                if (in_array($status, ['authenticated', 'created', 'active'])) {
                    $status = 'active';
                }
                $autoRenew = 1;
                $targetRzpSubId = $subscriptionId;
            }

            if ($isPaymentMethodUpdate && $oldSubscriptionId) {
                // Handle Bank Account / Payment Method update on existing subscription
                $existingSub = Subscription::find($oldSubscriptionId);
                if ($existingSub) {
                    // Cancel old subscription in Razorpay safely to prevent double debits
                    $targetOldRzpId = $oldRazorpaySubId ?: $existingSub->razorpay_subscription_id;
                    if ($targetOldRzpId && $targetOldRzpId !== $subscriptionId) {
                        try {
                            $this->razorpay->subscription->fetch($targetOldRzpId)->cancel(['cancel_at_cycle_end' => 0]);
                            Log::info("Old Razorpay subscription {$targetOldRzpId} cancelled after payment method update.");
                        } catch (\Exception $e) {
                            Log::warning("Failed to cancel old Razorpay subscription {$targetOldRzpId}: " . $e->getMessage());
                        }
                    }

                    // Update existing record with new Razorpay Sub ID, synchronized plan ID, renewal date and active status
                    $existingSub->update([
                        'razorpay_subscription_id' => $subscriptionId,
                        'razorpay_plan_id' => $plan->razorpay_plan_id,
                        'status' => 'active',
                        'auto_renew' => 1,
                        'renewal_date' => $renewalDate
                    ]);

                    $subscription = $existingSub;
                } else {
                    $subscription = Subscription::updateOrCreate(
                        [
                            'razorpay_subscription_id' => $subscriptionId,
                            'user_id' => $subRestaurantId
                        ],
                        [
                            'plan_id' => $plan->id,
                            'razorpay_plan_id' => $plan->razorpay_plan_id,
                            'status' => $status,
                            'start_date' => $startDate,
                            'end_date' => $endDate,
                            'renewal_date' => $renewalDate,
                            'auto_renew' => 1,
                            'created_at' => now()
                        ]
                    );
                }
            } else {
                // Upgrade or new subscription
                $existingSubId = session('existing_subscription_id') ?? $request->existing_subscription_id;
                if ($existingSubId) {
                    $existingSub = Subscription::find($existingSubId);
                    if ($existingSub) {
                        if ($existingSub->razorpay_subscription_id && $existingSub->razorpay_subscription_id !== $targetRzpSubId) {
                            $this->cancelOldSubscription($existingSub);
                        }
                        $existingSub->update(['status' => 'expired', 'auto_renew' => 0, 'end_date' => now()]);
                    }
                }

                $subQuery = Subscription::where('user_id', $subRestaurantId);
                if ($targetRzpSubId) {
                    $subscription = $subQuery->where('razorpay_subscription_id', $targetRzpSubId)->first();
                } else {
                    $subscription = null;
                }

                if (!$subscription) {
                    $subscription = new Subscription();
                    $subscription->user_id = $subRestaurantId;
                }

                $billingGstData = session('billing_gst_data');
                if (!is_array($billingGstData)) {
                    $billingGstData = $this->extractBillingGstData($request);
                }

                $subscription->plan_id = $plan->id;
                $subscription->razorpay_subscription_id = $targetRzpSubId;
                $subscription->razorpay_plan_id = $plan->razorpay_plan_id;
                $subscription->status = $status;
                $subscription->start_date = $startDate;
                $subscription->end_date = $endDate;
                $subscription->renewal_date = $renewalDate;
                $subscription->auto_renew = $autoRenew; // 0 for 365 days plan
                $subscription->has_gst = !empty($billingGstData['has_gst']);
                $subscription->billing_company_name = $billingGstData['billing_company_name'] ?? null;
                $subscription->billing_company_details = $billingGstData['billing_company_details'] ?? null;
                $subscription->billing_gst_number = $billingGstData['billing_gst_number'] ?? null;
                $subscription->save();
            }

            // 4. Update payment with subscription ID
            $payment->subscription_id = $subscription->id;
            $payment->save();

            DB::commit();

            // 5. Send email notification (non-blocking after DB::commit)
            try {
                \Mail::to($user->email)->send(new \App\Mail\SubscriptionSuccessMail($user, $plan, $subscription, $payment, $restaurant));
                Log::info('Subscription success email sent to customer: ' . $user->email);

                $adminEmail = config('mail.admin_email') ?? env('ADMIN_EMAIL');
                if ($adminEmail) {
                    \Mail::to($adminEmail)->send(new \App\Mail\SubscriptionSuccessMail($user, $plan, $subscription, $payment, $restaurant));
                    Log::info('Subscription success email sent to admin: ' . $adminEmail);
                }
            } catch (\Exception $e) {
                Log::error('Failed to send subscription success email: ' . $e->getMessage());
            }

            // 6. Set success message
            $existingSubscriptionId = session('existing_subscription_id') ?? $request->existing_subscription_id;
            
            if ($isPaymentMethodUpdate) {
                $successMessage = 'AutoPay Bank / Payment Method updated successfully! Future renewals will be automatically charged from your new payment method.';
            } elseif ($existingSubscriptionId) {
                $successMessage = 'Subscription upgraded successfully to ' . $plan->name . '!';
            } else {
                $successMessage = 'Subscription activated successfully!';
            }

            // 7. Clear session data
            session()->forget([
                'razorpay_subscription_id',
                'plan_id',
                'user_id',
                'payable_amount',
                'existing_subscription_id',
                'billing_gst_data',
                'credit_amount',
                'refund_amount',
                'is_payment_method_update',
                'old_subscription_id',
                'old_razorpay_subscription_id'
            ]);

            // Return JSON response for AJAX or redirect
            $razorpayStatus = $razorpaySubscription ? $razorpaySubscription->status : ($status ?? 'active');

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $successMessage,
                    'subscription' => $subscription,
                    'razorpay_status' => $razorpayStatus,
                    'redirect' => route('admin.subscriptions.index')
                ]);
            }

            return redirect()->route('admin.subscriptions.index')
                ->with('success', $successMessage)
                ->with('subscription', $subscription)
                ->with('razorpay_status', $razorpayStatus);

        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Payment Success Error: ' . $e->getMessage() . ' | Trace: ' . $e->getTraceAsString());
            
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'error' => 'Payment processing failed: ' . $e->getMessage()
                ], 500);
            }

            return redirect()->route('admin.subscriptions.payment.failed')
                ->with('error', 'Payment processing failed: ' . $e->getMessage());
        }
    }




    // Process refund immediately with proper timing
    private function processImmediateRefund($existingSubscriptionId, $creditAmount)
    {
        try {
            $existingSubscription = Subscription::find($existingSubscriptionId);
            
            if (!$existingSubscription) {
                Log::warning('Old subscription not found for ID: ' . $existingSubscriptionId);
                return;
            }

            // Update old subscription status first
            $existingSubscription->update([
                'status' => 'expired',
                'end_date' => now(),
                'refund_amount' => $creditAmount // Store refund amount immediately
            ]);

            // Find the payment for this subscription
            $paymentDetails = Payment::where('subscription_id', $existingSubscriptionId)
                ->where('status', 'success')
                ->first();

            if (!$paymentDetails || !$paymentDetails->razorpay_payment_id) {
                Log::warning('No valid payment found for refund for subscription: ' . $existingSubscriptionId);
                return;
            }

            // Try to process refund with retry logic for payment capture
            $this->processRefundWithRetry($paymentDetails, $existingSubscription, $creditAmount);
            
        } catch (\Exception $e) {
            Log::error('Immediate Refund Error: ' . $e->getMessage());
            
            // Update payment with error
            if (isset($paymentDetails)) {
                $paymentDetails->update([
                    'refund_amount' => $creditAmount,
                    'description' => $paymentDetails->description . ' (Refund error: ' . $e->getMessage() . ')'
                ]);
            }
        }
    }

    // Process refund with retry logic for payment capture
    private function processRefundWithRetry($paymentDetails, $existingSubscription, $creditAmount)
    {
        $maxAttempts = 3;
        $attempt = 1;
        
        while ($attempt <= $maxAttempts) {
            try {
                Log::info("Refund attempt {$attempt} for subscription: " . $existingSubscription->id);
                
                // Fetch payment to check status
                $payment = $this->razorpay->payment->fetch($paymentDetails->razorpay_payment_id);
                
                Log::info("Payment status: " . $payment->status);
                
                if ($payment->status === 'captured') {
                    // Payment is captured, proceed with refund
                    $refund = $this->razorpay->payment
                        ->fetch($payment->id)
                        ->refund([
                            'amount' => (int)($creditAmount * 100), // in paise
                            'speed' => 'optimum',
                            'notes' => [
                                'reason' => 'proration_adjustment',
                                'subscription_id' => $existingSubscription->razorpay_subscription_id,
                                'user_id' => (string)$existingSubscription->user_id
                            ]
                        ]);

                    Log::info('Refund created: ' . $refund->id);
                    
                    // Update refund details in database
                    $existingSubscription->refresh(); // Refresh to get latest data
                    $existingSubscription->update([
                        'refund_amount' => $creditAmount
                    ]);

                    $paymentDetails->update(['refund_amount' => $creditAmount]);
                    
                    Log::info('Refund processed successfully: ' . $refund->id . ' for subscription: ' . $existingSubscription->id);
                    
                    // Cancel old subscription
                    $this->cancelOldSubscription($existingSubscription);
                    
                    return true;
                } else {
                    Log::info("Payment not captured yet. Status: {$payment->status}. Waiting 3 seconds...");
                    
                    // Wait before next attempt
                    sleep(3); // Wait 3 seconds
                    $attempt++;
                }
                
            } catch (\Exception $e) {
                Log::error("Refund attempt {$attempt} failed: " . $e->getMessage());
                
                if (strpos($e->getMessage(), 'captured for action') !== false || 
                    strpos($e->getMessage(), 'payment status should be captured') !== false) {
                    // Payment not captured error - wait and retry
                    Log::info("Payment not captured error. Waiting 3 seconds before retry...");
                    sleep(3);
                    $attempt++;
                } else {
                    // Other error, break and log
                    Log::error("Refund failed with error: " . $e->getMessage());
                    
                    // Update subscription with error info
                    $existingSubscription->update([
                        'refund_amount' => $creditAmount
                    ]);
                    
                    // Update payment with error info
                    $paymentDetails->update([
                        'refund_amount' => $creditAmount,
                        'description' => $paymentDetails->description . ' (Refund failed: ' . $e->getMessage() . ')'
                    ]);
                    
                    break;
                }
            }
        }
        
        // Max attempts reached
        if ($attempt > $maxAttempts) {
            Log::warning("Max refund attempts reached for subscription: " . $existingSubscription->id);
            
            // Still store the refund amount
            $existingSubscription->update([
                'refund_amount' => $creditAmount
            ]);
            
            $paymentDetails->update(['refund_amount' => $creditAmount]);
            
            // Note: Subscription cancellation happens even if refund fails
            $this->cancelOldSubscription($existingSubscription);
        }
        
        return false;
    }

    // Add a new method to check subscription status
    public function checkSubscriptionStatus(Request $request)
    {
        try {
            $subscriptionId = $request->subscription_id ?? session('razorpay_subscription_id');
            
            if (!$subscriptionId) {
                return response()->json(['error' => 'Subscription ID not found'], 404);
            }

            // Check in Razorpay
            $razorpaySubscription = $this->razorpay->subscription->fetch($subscriptionId);
            
            // Check in local database
            $localSubscription = Subscription::where('razorpay_subscription_id', $subscriptionId)->first();
            $payment = Payment::where('razorpay_order_id', $subscriptionId)->first();

            return response()->json([
                'razorpay_status' => $razorpaySubscription->status,
                'local_status' => $localSubscription ? $localSubscription->status : 'not_found',
                'payment_status' => $payment ? $payment->status : 'not_found',
                'subscription_id' => $subscriptionId,
                'payment_id' => $payment ? $payment->razorpay_payment_id : null
            ]);

        } catch (\Exception $e) {
            Log::error('Check Subscription Status Error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // Handle payment failure
    public function paymentFailed(Request $request)
    {
        try {
            $subscriptionId = $request->razorpay_subscription_id ?? session('razorpay_subscription_id');
            $isPaymentMethodUpdate = session('is_payment_method_update', false);
            
            if ($subscriptionId) {
                Payment::where('razorpay_order_id', $subscriptionId)
                    ->where('user_id', auth()->id())
                    ->update([
                        'status' => 'failed',
                        'razorpay_payment_id' => $request->razorpay_payment_id ?? null,
                        'razorpay_signature' => $request->razorpay_signature ?? null,
                        'razorpay_response' => $request->all_response ?? null
                    ]);
            }

            session()->forget([
                'razorpay_subscription_id',
                'plan_id',
                'user_id',
                'payable_amount',
                'existing_subscription_id',
                'billing_gst_data',
                'credit_amount',
                'refund_amount',
                'is_payment_method_update',
                'old_subscription_id',
                'old_razorpay_subscription_id'
            ]);

            if ($isPaymentMethodUpdate) {
                return redirect()->route('admin.subscriptions.index')
                    ->with('warning', 'Payment method update was cancelled or failed. Your current active subscription remains unchanged.');
            }

            return redirect()->route('plans.index')
                ->with('error', 'Payment failed. Please try again.');

        } catch (\Exception $e) {
            Log::error('Payment Failed Error: ' . $e->getMessage());
            return redirect()->route('admin.subscriptions.index')
                ->with('error', 'Error processing payment failure: ' . $e->getMessage());
        }
    }

    // List user subscriptions
    public function index()
    {
        $user = auth()->user();
        $subRestaurantId = $user->getSubscriptionRestaurantId() ?? $user->restaurant_id;

        $this->reconcilePendingPaymentsForUser((int) $subRestaurantId);

        $subscriptions = Subscription::where('user_id', $subRestaurantId)
            ->with(['plan', 'payments'])
            ->orderBy('created_at', 'desc')
            ->get();

        // Check if user has used free trial
        $hasUsedFreeTrial = Subscription::where('user_id', $subRestaurantId)
            ->whereHas('plan', function($query) {
                $query->where('price', 0);
            })
            ->exists();

        return view('admin.subscriptions.index', compact('subscriptions', 'hasUsedFreeTrial'));
    }

    /**
     * Reconcile pending Razorpay payments if browser callback was interrupted.
     */
    private function reconcilePendingPaymentsForUser(int $restaurantId): void
    {
        static::reconcilePendingPayments($restaurantId, 5);
    }

    public static function reconcilePendingPayments(?int $restaurantId = null, int $limit = 5, ?int $onlyPaymentId = null): int
    {
        $keyId = config('services.razorpay.key_id') ?: env('RAZORPAY_KEY_ID');
        $keySecret = config('services.razorpay.key_secret') ?: env('RAZORPAY_KEY_SECRET');
        if (empty($keyId) || empty($keySecret)) {
            return 0;
        }

        $razorpay = new Api($keyId, $keySecret);
        $query = Payment::where('status', 'pending')
            ->whereNotNull('razorpay_order_id')
            ->where('created_at', '>=', now()->subDays(30))
            ->orderByDesc('id');

        if ($onlyPaymentId) {
            $query->where('id', $onlyPaymentId);
        } elseif ($restaurantId) {
            $query->where('user_id', $restaurantId);
        }

        $pendingPayments = $query->take($limit)->get();
        $reconciledCount = 0;

        foreach ($pendingPayments as $pending) {
            try {
                $refId = (string) $pending->razorpay_order_id;
                $capturedPaymentId = null;
                $paymentMethod = $pending->payment_method;
                $isPaid = false;

                if (str_starts_with($refId, 'order_')) {
                    $rzpPayments = $razorpay->order->fetch($refId)->payments();
                    foreach ($rzpPayments->items ?? [] as $item) {
                        if (($item->status ?? '') === 'captured') {
                            $isPaid = true;
                            $capturedPaymentId = $item->id ?? null;
                            $paymentMethod = $item->method ?? $paymentMethod;
                            break;
                        }
                    }
                } elseif (str_starts_with($refId, 'sub_')) {
                    $rzpSub = $razorpay->subscription->fetch($refId);
                    if (in_array($rzpSub->status ?? '', ['active', 'completed'], true)) {
                        $isPaid = true;
                    }
                    try {
                        $invoices = $razorpay->invoice->all(['subscription_id' => $refId]);
                        foreach ($invoices->items ?? [] as $inv) {
                            if (($inv->status ?? '') === 'paid') {
                                $isPaid = true;
                                $capturedPaymentId = $inv->payment_id ?? $capturedPaymentId;
                                break;
                            }
                        }
                    } catch (\Throwable $e) {
                        // Ignore invoice fetch failure
                    }
                }

                if ($isPaid) {
                    DB::transaction(function () use ($pending, $capturedPaymentId, $paymentMethod, $refId, &$reconciledCount) {
                        $pending->update([
                            'razorpay_payment_id' => $capturedPaymentId ?: $pending->razorpay_payment_id,
                            'status' => 'success',
                            'payment_method' => $paymentMethod ?: 'Online / Gateway',
                        ]);

                        if (empty($pending->subscription_id) && $pending->plan_id) {
                            $plan = Plan::find($pending->plan_id);
                            $durationDays = $plan ? ($plan->duration_days ?: 30) : 30;
                            $isSub = str_starts_with($refId, 'sub_');

                            $sub = $isSub
                                ? Subscription::where('razorpay_subscription_id', $refId)->first()
                                : null;

                            if (!$sub) {
                                $sub = Subscription::create([
                                    'user_id' => $pending->user_id,
                                    'plan_id' => $pending->plan_id,
                                    'razorpay_subscription_id' => $isSub ? $refId : null,
                                    'razorpay_plan_id' => $plan ? $plan->razorpay_plan_id : null,
                                    'status' => 'active',
                                    'start_date' => now()->startOfDay(),
                                    'end_date' => now()->addDays($durationDays - 1),
                                    'renewal_date' => now()->addDays($durationDays),
                                    'auto_renew' => $isSub ? 1 : 0,
                                ]);
                            } elseif ($sub->status !== 'active') {
                                $sub->update(['status' => 'active']);
                            }

                            Subscription::where('user_id', $pending->user_id)
                                ->where('id', '!=', $sub->id)
                                ->where('status', 'active')
                                ->update(['status' => 'expired', 'auto_renew' => 0, 'end_date' => now()]);

                            $pending->update(['subscription_id' => $sub->id]);
                        }
                        $reconciledCount++;
                    });
                }
            } catch (\Throwable $e) {
                Log::warning('Pending payment reconciliation skipped for payment #' . $pending->id . ': ' . $e->getMessage());
            }
        }

        return $reconciledCount;
    }

    // Get subscription details for modal view
    public function show($id)
    {
        try {
            $user = auth()->user();
            $subRestaurantId = $user->getSubscriptionRestaurantId() ?? $user->restaurant_id;

            $subscription = Subscription::with([
                'plan',
                'payments' => function($q) {
                    $q->orderBy('created_at', 'desc');
                },
                'restaurant_details.owner'
            ])
            ->where('user_id', $subRestaurantId)
            ->findOrFail($id);

            $plan = $subscription->plan;
            $payment = $subscription->payments->first();
            $methodDetails = $this->getPaymentMethodDetails($payment);
            $planCurrency = strtoupper($plan->currency ?? 'INR');
            $currSymbol = ($planCurrency === 'USD') ? '$' : (($planCurrency === 'EUR') ? '€' : (($planCurrency === 'GBP') ? '£' : '₹'));
            $paymentCurrency = strtoupper($payment->currency ?? $planCurrency);
            $pCurrSym = ($paymentCurrency === 'USD') ? '$' : (($paymentCurrency === 'EUR') ? '€' : (($paymentCurrency === 'GBP') ? '£' : '₹'));

            $formattedData = [
                'id' => $subscription->id,
                'status' => $subscription->status,
                'status_badge' => ucfirst($subscription->status),
                'start_date' => $subscription->start_date ? $subscription->start_date->format('d M Y, h:i A') : 'N/A',
                'end_date' => $subscription->end_date ? $subscription->end_date->format('d M Y, h:i A') : 'N/A',
                'renewal_date' => $subscription->renewal_date ? $subscription->renewal_date->format('d M Y') : 'N/A',
                'auto_renew' => (bool)$subscription->auto_renew,
                'refund_amount' => (float)($subscription->refund_amount ?? 0),
                'payment_gateway' => $subscription->payment_gateway ?? 'razorpay',
                'razorpay_subscription_id' => ($subscription->payment_gateway === 'stripe' ? $subscription->stripe_subscription_id : $subscription->razorpay_subscription_id) ?: 'N/A',
                'stripe_subscription_id' => $subscription->stripe_subscription_id ?: 'N/A',
                'created_at' => $subscription->created_at ? $subscription->created_at->format('d M Y, h:i A') : 'N/A',
                'invoice_url' => route('admin.subscriptions.invoice', $subscription->id),

                'plan' => $plan ? [
                    'id' => $plan->id,
                    'name' => $plan->name,
                    'label_name' => $plan->label_name,
                    'price' => (float)$plan->price,
                    'currency' => strtoupper($plan->currency ?? 'INR'),
                    'formatted_price' => $plan->price == 0 ? 'FREE' : $currSymbol . number_format($plan->price, 2),
                    'cross_price' => $plan->cross_price ? (is_numeric($plan->cross_price) ? $currSymbol . number_format($plan->cross_price, 2) : $plan->cross_price) : null,
                    'billing_cycle' => ucfirst($plan->billing_cycle ?? 'monthly'),
                    'duration_days' => $plan->duration_days ?? 30,
                    'description' => $plan->description ?? 'No description provided for this plan.',
                    'category_number' => (int)$plan->category_number,
                    'category_display' => $plan->category_number == 0 ? 'Unlimited' : number_format($plan->category_number) . ' Categories',
                    'dish_number' => (int)$plan->total_number_of_dishes,
                    'dish_display' => $plan->total_number_of_dishes == 0 ? 'Unlimited' : number_format($plan->total_number_of_dishes) . ' Dishes',
                    'table_number' => (int)$plan->total_number_of_table,
                    'table_display' => $plan->total_number_of_table == 0 ? 'Unlimited' : number_format($plan->total_number_of_table) . ' Tables',
                    'inventory_enabled' => ($plan->inventory_checkbox === 'Y'),
                    'plan_type' => $plan->plan_type ?? 'DOMESTIC',
                    'gst_percentage' => ($plan->plan_type === 'INTERNATIONAL') ? 0 : ($plan->gst_percentage ?? 18),
                ] : null,

                'payment' => [
                    'id' => $payment ? $payment->id : null,
                    'amount' => $payment ? (float)$payment->amount : ($plan ? (float)$plan->price : 0),
                    'currency' => strtoupper($payment->currency ?? $plan->currency ?? 'INR'),
                    'formatted_amount' => $payment ? $pCurrSym . number_format($payment->amount, 2) : ($plan && $plan->price == 0 ? 'FREE' : 'N/A'),
                    'status' => $payment ? ucfirst($payment->status) : ($subscription->status == 'active' ? 'Success' : ucfirst($subscription->status)),
                    'payment_method' => $methodDetails['full_title'],
                    'method_type' => $methodDetails['type'],
                    'account_number' => $methodDetails['account_number'],
                    'bank_name' => $methodDetails['bank_name'],
                    'method_icon' => $methodDetails['icon'],
                    'has_active_autopay' => (in_array($subscription->status, ['active', 'completed', 'pending', 'halted', 'authenticated']) && ($plan->price ?? 0) > 0),
                    'change_bank_url' => route('admin.subscriptions.changePaymentMethod', $subscription->id),
                    'razorpay_payment_id' => ($payment && $payment->payment_gateway === 'stripe')
                        ? ($payment->stripe_payment_intent_id ?: 'N/A')
                        : (($payment && $payment->razorpay_payment_id) ? $payment->razorpay_payment_id : 'N/A'),
                    'razorpay_order_id' => ($payment && $payment->payment_gateway === 'stripe')
                        ? ($payment->stripe_invoice_id ?: ($subscription->stripe_subscription_id ?: 'N/A'))
                        : (($payment && $payment->razorpay_order_id) ? $payment->razorpay_order_id : ($subscription->razorpay_subscription_id ?: 'N/A')),
                    'payment_date' => ($payment && $payment->created_at) ? $payment->created_at->format('d M Y, h:i A') : ($subscription->start_date ? $subscription->start_date->format('d M Y, h:i A') : 'N/A'),
                    'description' => $payment ? $payment->description : 'Subscription: ' . ($plan->name ?? 'Plan'),
                    'gst_percentage' => $payment ? ($payment->gst_percentage ?? (($plan && $plan->plan_type === 'INTERNATIONAL') ? '0' : '18')) : (($plan && $plan->plan_type === 'INTERNATIONAL') ? '0' : '18'),
                    'refund_amount' => $payment ? (float)$payment->refund_amount : (float)($subscription->refund_amount ?? 0),
                    'formatted_refund_amount' => $pCurrSym . number_format($payment ? (float)$payment->refund_amount : (float)($subscription->refund_amount ?? 0), 2),
                ],

                'restaurant' => $subscription->restaurant_details ? [
                    'name' => $subscription->restaurant_details->name,
                    'owner_name' => $subscription->restaurant_details->owner->name ?? 'N/A',
                    'email' => $subscription->restaurant_details->owner->email ?? 'N/A',
                    'phone' => $subscription->restaurant_details->owner->phone ?? 'N/A',
                    'gstin' => $subscription->restaurant_details->gstin ?? 'N/A',
                ] : null,
            ];

            return response()->json([
                'success' => true,
                'data' => $formattedData
            ]);
        } catch (\Exception $e) {
            Log::error('Subscription Details Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to load subscription details: ' . $e->getMessage()
            ], 404);
        }
    }

    // Toggle auto-renew status of subscription
    public function toggleAutoRenew($id)
    {
        try {
            $user = auth()->user();
            $subRestaurantId = $user->getSubscriptionRestaurantId() ?? $user->restaurant_id ?? $user->id;

            $subscription = Subscription::where('id', $id)
                ->where('user_id', $subRestaurantId)
                ->where('status', 'active')
                ->firstOrFail();

            $newStatus = $subscription->auto_renew ? 0 : 1;

            if ($subscription->payment_gateway === 'stripe' && $subscription->stripe_subscription_id) {
                try {
                    app(StripePlanService::class)->updateAutoRenew($subscription->stripe_subscription_id, (bool) $newStatus);
                } catch (\Exception $e) {
                    Log::warning('Stripe auto-renew toggle sync failed: ' . $e->getMessage());
                    return response()->json([
                        'success' => false,
                        'message' => 'Failed to sync auto-renew with Stripe: ' . $e->getMessage(),
                    ], 500);
                }
            } elseif ($subscription->razorpay_subscription_id) {
                // If Razorpay subscription exists, try to update it
                try {
                    $rzSubscription = $this->razorpay->subscription->fetch($subscription->razorpay_subscription_id);
                    if ($newStatus == 0) {
                        // Cancel at end of current cycle (turn off auto-renew)
                        $rzSubscription->cancel(['cancel_at_cycle_end' => 1]);
                    } else {
                        // Razorpay subscriptions cancelled at cycle end cannot be reactivated directly.
                        // But we allow updating the database field to keep state consistent.
                    }
                } catch (\Exception $e) {
                    Log::warning('Razorpay auto-renew toggle sync failed: ' . $e->getMessage());
                }
            }

            $subscription->update([
                'auto_renew' => $newStatus
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Auto-renew has been turned ' . ($newStatus ? 'ON' : 'OFF') . ' successfully!',
                'auto_renew' => $newStatus
            ]);

        } catch (\Exception $e) {
            Log::error('Toggle Auto Renew Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to update auto-renew: ' . $e->getMessage()
            ], 500);
        }
    }

    // Cancel subscription
    public function cancel($id)
    {
        try {
            $user = auth()->user();
            $subRestaurantId = $user->getSubscriptionRestaurantId() ?? $user->restaurant_id ?? $user->id;

            $subscription = Subscription::where('id', $id)
                ->where('user_id', $subRestaurantId)
                ->where('status', 'active')
                ->firstOrFail();

            // Cancel remote gateway subscription (not free plans)
            if ($subscription->payment_gateway === 'stripe' && $subscription->stripe_subscription_id) {
                try {
                    app(StripePlanService::class)->cancelSubscription($subscription->stripe_subscription_id);
                } catch (\Exception $e) {
                    Log::warning('Stripe cancel subscription warning: ' . $e->getMessage());
                }
            } elseif ($subscription->razorpay_subscription_id) {
                try {
                    $this->razorpay->subscription->fetch($subscription->razorpay_subscription_id)
                        ->cancel(['cancel_at_cycle_end' => 0]);
                } catch (\Exception $e) {
                    Log::warning('Razorpay cancel subscription warning: ' . $e->getMessage());
                }
            }

            // Update local record
            $subscription->update([
                'status' => 'cancelled',
                'renewal_date' => null,
                'auto_renew' => 0
            ]);

            return redirect()->route('admin.subscriptions.index')
                ->with('success', 'Subscription cancelled successfully.');

        } catch (\Exception $e) {
            Log::error('Cancel Subscription Error: ' . $e->getMessage());
            return redirect()->route('admin.subscriptions.index')
                ->with('error', 'Failed to cancel subscription: ' . $e->getMessage());
        }
    }

    // Helper Methods
    private function getTotalCount($billingCycle)
    {
        switch ($billingCycle) {
            case 'monthly': return 24;       // 2 years (24 months)
            case 'quarterly': return 8;       // 2 years (8 quarters)
            case 'half-yearly': return 4;     // 2 years (4 half-years)
            case 'yearly': return 5;          // 5 years (5 annual cycles - prevents UPI AutoPay invalid end date error)
            default: return 12;
        }
    }

    private function cancelOldSubscription($subscription)
    {
        try {
            if ($subscription->payment_gateway === 'stripe' && $subscription->stripe_subscription_id) {
                app(StripePlanService::class)->cancelSubscription($subscription->stripe_subscription_id);
                Log::info('Old Stripe subscription cancelled: ' . $subscription->stripe_subscription_id);
            } elseif ($subscription->razorpay_subscription_id) {
                $this->razorpay->subscription->fetch($subscription->razorpay_subscription_id)
                    ->cancel(['cancel_at_cycle_end' => 0]);
                Log::info('Old subscription cancelled: ' . $subscription->razorpay_subscription_id);
            }
        } catch (\Exception $e) {
            Log::error('Cancel Old Subscription Error: ' . $e->getMessage());
        }
    }

    private function isStripePlan(Plan $plan): bool
    {
        return ($plan->payment_gateway ?? '') === 'stripe'
            || in_array(strtoupper((string) ($plan->showing_plan ?? 'IND')), ['EU', 'US'], true);
    }

    private function processStripePaidPlan($user, Plan $plan, ?RestaurantMaster $restaurant, User $owner, int $subRestaurantId)
    {
        if (!$restaurant) {
            return redirect()->back()->with('error', 'Restaurant profile not found for Stripe subscription.');
        }

        $stripeService = app(StripePlanService::class);
        $currency = strtoupper((string) ($plan->currency ?: ($plan->showing_plan === 'US' ? 'USD' : 'EUR')));

        if (empty($plan->stripe_price_id)) {
            $stripeData = $stripeService->createProductAndPrice([
                'name' => $plan->name,
                'description' => $plan->description ?: ($plan->name . ' (' . ($plan->showing_plan ?? 'EU') . ')'),
                'product_id' => $plan->stripe_product_id,
                'price' => (float) $plan->price,
                'currency' => $currency,
                'billing_cycle' => $plan->billing_cycle ?? 'monthly',
                'metadata' => [
                    'plan_id' => (string) $plan->id,
                    'showing_plan' => (string) ($plan->showing_plan ?? 'EU'),
                ],
            ]);
            $plan->stripe_product_id = $stripeData['product_id'];
            $plan->stripe_price_id = $stripeData['price_id'];
            $plan->payment_gateway = 'stripe';
            $plan->save();
        }

        $existingSubscription = Subscription::where('user_id', $subRestaurantId)
            ->whereDate('start_date', '<=', now())
            ->whereDate('end_date', '>=', now())
            ->whereIn('status', ['active', 'completed'])
            ->latest('id')
            ->first();

        $refundAmount = 0.00;
        $existingSubscriptionId = null;

        if ($existingSubscription) {
            $oldPlan = Plan::find($existingSubscription->plan_id);
            if ($oldPlan && (float) $plan->price <= (float) $oldPlan->price) {
                return redirect()->back()
                    ->with('error', 'Only plan upgrades allowed during active subscription');
            }
            $prorationData = $oldPlan ? $this->calculateProrationForRefund($existingSubscription, $oldPlan) : ['refund_amount' => 0];
            $refundAmount = (float) ($prorationData['refund_amount'] ?? 0);
            $existingSubscriptionId = $existingSubscription->id;
        }

        $customerId = $stripeService->ensureCustomer($restaurant, $owner);

        // Clean up any stale pending Stripe checkout payments for this restaurant & plan before creating a fresh session
        Payment::where('user_id', $subRestaurantId)
            ->where('plan_id', $plan->id)
            ->where('payment_gateway', 'stripe')
            ->where('status', 'pending')
            ->update(['status' => 'failed']);

        $payment = Payment::create([
            'user_id' => $subRestaurantId,
            'plan_id' => $plan->id,
            'payment_gateway' => 'stripe',
            'amount' => $plan->price,
            'currency' => $currency,
            'status' => 'pending',
            'gst_percentage' => 0,
            'description' => ($existingSubscriptionId ? 'Upgrade to ' : 'Subscription to ') . $plan->name . ' (Stripe)',
        ]);

        $session = $stripeService->createSubscriptionCheckoutSession([
            'customer_id' => $customerId,
            'price_id' => $plan->stripe_price_id,
            'success_url' => route('admin.subscriptions.stripe.success') . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('admin.subscriptions.stripe.cancel', ['payment_id' => $payment->id]),
            'metadata' => [
                'restaurant_id' => (string) $subRestaurantId,
                'plan_id' => (string) $plan->id,
                'payment_id' => (string) $payment->id,
                'existing_subscription_id' => (string) ($existingSubscriptionId ?? ''),
                'refund_amount' => (string) $refundAmount,
            ],
        ]);

        $payment->stripe_checkout_session_id = $session['id'] ?? null;
        $payment->stripe_response = json_encode($session);
        $payment->save();

        return redirect()->away($session['url']);
    }

    public function stripeSuccess(Request $request, StripePlanService $stripeService)
    {
        $sessionId = (string) $request->query('session_id', '');
        if ($sessionId === '') {
            return redirect()->route('restaurant.plans')->with('error', 'Missing Stripe checkout session ID.');
        }

        try {
            $session = $stripeService->retrieveCheckoutSession($sessionId);
            $subscription = $this->activateStripeSubscriptionFromSession($session, $stripeService);

            return redirect()->route('admin.subscriptions.index')
                ->with('success', 'Stripe subscription activated with autopay!');
        } catch (\Exception $e) {
            Log::error('Stripe Success Error: ' . $e->getMessage());
            return redirect()->route('restaurant.plans')
                ->with('error', 'Stripe verification failed: ' . $e->getMessage());
        }
    }

    public function stripeCancel(Request $request)
    {
        $paymentId = $request->query('payment_id');
        if ($paymentId) {
            Payment::where('id', $paymentId)
                ->where('status', 'pending')
                ->update(['status' => 'failed']);
        }

        return redirect()->route('restaurant.plans')
            ->with('error', 'Stripe checkout was cancelled. No charge was made.');
    }

    public function activateStripeSubscriptionFromSession(array $session, StripePlanService $stripeService): Subscription
    {
        $sessionId = (string) ($session['id'] ?? '');
        $metadata = $session['metadata'] ?? [];

        $existingBySession = Subscription::where('stripe_checkout_session_id', $sessionId)->first();
        if ($existingBySession) {
            return $existingBySession;
        }

        $paymentStatus = (string) ($session['payment_status'] ?? '');
        if (!in_array($paymentStatus, ['paid', 'no_payment_required'], true)) {
            throw new \RuntimeException('Stripe checkout payment is not completed yet.');
        }

        $stripeSub = is_array($session['subscription'] ?? null)
            ? $session['subscription']
            : $stripeService->retrieveSubscription((string) ($session['subscription'] ?? ''));

        $stripeSubId = (string) ($stripeSub['id'] ?? '');
        $customerId = (string) ($session['customer'] ?? ($stripeSub['customer'] ?? ''));
        $subMetadata = array_merge($stripeSub['metadata'] ?? [], $metadata);

        $restaurantId = (int) ($subMetadata['restaurant_id'] ?? 0);
        $planId = (int) ($subMetadata['plan_id'] ?? 0);
        $paymentId = (int) ($subMetadata['payment_id'] ?? 0);
        $existingSubscriptionId = !empty($subMetadata['existing_subscription_id']) ? (int) $subMetadata['existing_subscription_id'] : null;
        $refundAmount = (float) ($subMetadata['refund_amount'] ?? 0);

        $plan = Plan::findOrFail($planId);
        $durationDays = (int) ($plan->duration_days ?: 30);

        $periodStart = !empty($stripeSub['current_period_start'])
            ? Carbon::createFromTimestamp((int) $stripeSub['current_period_start'])
            : now();
        $periodEnd = !empty($stripeSub['current_period_end'])
            ? Carbon::createFromTimestamp((int) $stripeSub['current_period_end'])
            : $periodStart->copy()->addDays($durationDays);

        $latestInvoice = is_array($stripeSub['latest_invoice'] ?? null) ? $stripeSub['latest_invoice'] : [];
        $invoiceId = (string) ($latestInvoice['id'] ?? ($stripeSub['latest_invoice'] ?? ''));
        $paymentIntent = is_array($latestInvoice['payment_intent'] ?? null) ? $latestInvoice['payment_intent'] : [];
        $paymentIntentId = (string) ($paymentIntent['id'] ?? ($latestInvoice['payment_intent'] ?? ''));

        return DB::transaction(function () use (
            $restaurantId,
            $plan,
            $paymentId,
            $existingSubscriptionId,
            $refundAmount,
            $stripeSubId,
            $customerId,
            $sessionId,
            $invoiceId,
            $paymentIntentId,
            $periodStart,
            $periodEnd,
            $session,
            $stripeService
        ) {
            if ($existingSubscriptionId) {
                $oldSubscription = Subscription::find($existingSubscriptionId);
                if ($oldSubscription && $oldSubscription->status === 'active') {
                    $this->cancelOldSubscription($oldSubscription);
                    $oldSubscription->update([
                        'status' => 'expired',
                        'end_date' => now(),
                        'auto_renew' => 0,
                        'refund_amount' => $refundAmount > 0 ? $refundAmount : null,
                    ]);

                    if ($refundAmount > 0) {
                        $oldPayment = Payment::where('subscription_id', $oldSubscription->id)
                            ->where('status', 'success')
                            ->latest('id')
                            ->first();

                        if ($oldPayment && $oldPayment->payment_gateway === 'stripe' && !empty($oldPayment->stripe_payment_intent_id)) {
                            try {
                                $stripeService->refundPaymentIntent($oldPayment->stripe_payment_intent_id, $refundAmount);
                                $oldPayment->update(['refund_amount' => $refundAmount]);
                            } catch (\Exception $e) {
                                Log::warning('Stripe upgrade prorated refund failed: ' . $e->getMessage());
                            }
                        }
                    }
                }
            }

            $subscription = Subscription::create([
                'user_id' => $restaurantId,
                'plan_id' => $plan->id,
                'payment_gateway' => 'stripe',
                'stripe_subscription_id' => $stripeSubId ?: null,
                'stripe_customer_id' => $customerId ?: null,
                'stripe_price_id' => $plan->stripe_price_id,
                'stripe_checkout_session_id' => $sessionId,
                'status' => 'active',
                'start_date' => $periodStart,
                'end_date' => $periodEnd,
                'renewal_date' => $periodEnd,
                'auto_renew' => 1,
                'has_gst' => false,
            ]);

            $payment = $paymentId ? Payment::find($paymentId) : null;
            if (!$payment) {
                $payment = Payment::where('stripe_checkout_session_id', $sessionId)->first();
            }

            $paymentData = [
                'subscription_id' => $subscription->id,
                'user_id' => $restaurantId,
                'plan_id' => $plan->id,
                'payment_gateway' => 'stripe',
                'stripe_payment_intent_id' => $paymentIntentId ?: null,
                'stripe_invoice_id' => $invoiceId ?: null,
                'stripe_checkout_session_id' => $sessionId,
                'amount' => $plan->price,
                'currency' => strtoupper((string) ($plan->currency ?: 'EUR')),
                'status' => 'success',
                'gst_percentage' => 0,
                'payment_method' => 'card',
                'stripe_response' => json_encode($session),
            ];

            if ($payment) {
                $payment->update($paymentData);
            } else {
                Payment::create($paymentData);
            }

            return $subscription;
        });
    }

    /**
     * Ensure the given Plan exists and is valid on Razorpay.
     * If missing or invalid on the current account, auto-creates it and updates the DB.
     */
    private function ensureRazorpayPlan($plan)
    {
        if (!empty($plan->razorpay_plan_id)) {
            try {
                $rzpPlan = $this->razorpay->plan->fetch($plan->razorpay_plan_id);
                if ($rzpPlan && isset($rzpPlan->id)) {
                    return $rzpPlan->id;
                }
            } catch (\Exception $e) {
                Log::warning("Razorpay Plan {$plan->razorpay_plan_id} invalid/not found on account: " . $e->getMessage() . ". Auto-recreating plan on Razorpay...");
            }
        }

        $period = 'monthly';
        $interval = 1;
        if ($plan->billing_cycle == 'quarterly') {
            $interval = 3;
        } elseif ($plan->billing_cycle == 'half-yearly') {
            $interval = 6;
        } elseif ($plan->billing_cycle == 'yearly') {
            $period = 'yearly';
        }

        $razorpayAmountInPaise = max((int)round($plan->price * 100), 100);

        $newPlan = $this->razorpay->plan->create([
            'period' => $period,
            'interval' => $interval,
            'item' => [
                'name' => $plan->name,
                'amount' => $razorpayAmountInPaise,
                'currency' => $plan->currency ?? 'INR',
                'description' => $plan->description ?? 'POS Subscription Plan',
            ]
        ]);

        $plan->razorpay_plan_id = $newPlan->id;
        $plan->save();

        Log::info("Created and synchronized new Razorpay Plan {$newPlan->id} for Plan #{$plan->id} ({$plan->name}).");

        return $newPlan->id;
    }

    /**
     * Ensure the given User/Owner exists and is valid as a Customer on Razorpay.
     * If missing or invalid, creates customer on Razorpay and updates local record.
     */
    private function ensureRazorpayCustomer($owner)
    {
        $razorpayCustomer = RazorpayCustomer::where('user_id', $owner->id)->first();

        if ($razorpayCustomer && !empty($razorpayCustomer->rzpay_customer_id)) {
            try {
                $rzpCust = $this->razorpay->customer->fetch($razorpayCustomer->rzpay_customer_id);
                if ($rzpCust && isset($rzpCust->id)) {
                    try {
                        $this->razorpay->customer->fetch($rzpCust->id)->edit([
                            'name' => $owner->name,
                            'email' => $owner->email ?? 'customer_' . $owner->id . '@example.com',
                            'contact' => $owner->phone ?? '9999999999'
                        ]);
                    } catch (\Exception $e) {
                        Log::warning("Razorpay customer edit warning: " . $e->getMessage());
                    }
                    return $rzpCust->id;
                }
            } catch (\Exception $e) {
                Log::warning("Razorpay Customer {$razorpayCustomer->rzpay_customer_id} invalid/not found on account: " . $e->getMessage() . ". Re-creating customer on Razorpay...");
            }
        }

        $cust_id = null;
        if (!empty($owner->email)) {
            try {
                $customers = $this->razorpay->customer->all([
                    'email' => $owner->email,
                    'count' => 1
                ]);
                if (isset($customers['items']) && count($customers['items']) > 0) {
                    $cust_id = $customers['items'][0]['id'];
                }
            } catch (\Exception $e) {
                Log::warning("Razorpay customer search error: " . $e->getMessage());
            }
        }

        if (!$cust_id) {
            $customer = $this->razorpay->customer->create([
                'name' => $owner->name,
                'email' => $owner->email ?? 'customer_' . $owner->id . '@example.com',
                'contact' => $owner->phone ?? '9999999999'
            ]);
            $cust_id = $customer->id;
        }

        if (!$razorpayCustomer) {
            $razorpayCustomer = new RazorpayCustomer();
            $razorpayCustomer->user_id = $owner->id;
        }
        $razorpayCustomer->rzpay_customer_id = $cust_id;
        $razorpayCustomer->save();

        Log::info("Created/Synchronized Razorpay Customer {$cust_id} for User #{$owner->id} ({$owner->email}).");

        return $cust_id;
    }

    /**
     * Helper to extract rich payment method & bank account details.
     */
    private function getPaymentMethodDetails($payment)
    {
        if (!$payment) {
            return [
                'type' => 'No active method',
                'account_number' => 'Not Available',
                'bank_name' => 'N/A',
                'full_title' => 'N/A',
                'icon' => 'fa-credit-card'
            ];
        }

        $method = $payment->payment_method ?? '';
        $type = 'Card / Online';
        $accountNumber = $method ?: 'Online Payment';
        $bankName = 'Payment Gateway';
        $icon = 'fa-credit-card';

        // Check if payment_method already has rich info (e.g. "Visa Credit Card (•••• 4366)")
        if (str_contains($method, '••••')) {
            $type = explode('(', $method)[0] ?? 'Card';
            $accountNumber = str_replace(['(', ')'], '', strstr($method, '••••') ?: $method);
            return [
                'type' => trim($type),
                'account_number' => trim($accountNumber),
                'bank_name' => trim($type),
                'full_title' => $method,
                'icon' => 'fa-credit-card'
            ];
        }

        // If we have razorpay_payment_id, fetch rich details from Razorpay API
        if (!empty($payment->razorpay_payment_id)) {
            try {
                $rzpPayment = $this->razorpay->payment->fetch($payment->razorpay_payment_id);
                if ($rzpPayment) {
                    $rawMethod = strtolower($rzpPayment->method ?? '');
                    if ($rawMethod === 'card' && isset($rzpPayment->card)) {
                        $network = $rzpPayment->card->network ?? 'Card';
                        $last4 = $rzpPayment->card->last4 ?? '••••';
                        $cardType = ucfirst($rzpPayment->card->type ?? 'Card');
                        $issuer = $rzpPayment->card->issuer ?? '';
                        $type = "{$network} {$cardType}";
                        $accountNumber = "•••• •••• •••• {$last4}";
                        $bankName = $issuer ? $issuer . ' (' . $network . ')' : $network;
                        $icon = 'fa-credit-card';
                    } elseif ($rawMethod === 'netbanking') {
                        $bank = $rzpPayment->bank ?? 'Bank Account';
                        $type = 'Net Banking';
                        $accountNumber = "Bank: {$bank}";
                        $bankName = $bank;
                        $icon = 'fa-university';
                    } elseif ($rawMethod === 'upi') {
                        $vpa = $rzpPayment->vpa ?? 'UPI AutoPay';
                        $type = 'UPI AutoPay';
                        $accountNumber = $vpa;
                        $bankName = 'UPI Mandate';
                        $icon = 'fa-mobile-alt';
                    } elseif ($rawMethod === 'emandate' || $rawMethod === 'nach') {
                        $bank = $rzpPayment->bank ?? 'Bank Account';
                        $type = 'e-Mandate / Bank Account';
                        $accountNumber = "Bank: {$bank}";
                        $bankName = $bank;
                        $icon = 'fa-university';
                    }
                }
            } catch (\Exception $e) {
                // Fallback to local DB record
            }
        }

        return [
            'type' => $type,
            'account_number' => $accountNumber,
            'bank_name' => $bankName,
            'full_title' => "{$type} - {$accountNumber}",
            'icon' => $icon
        ];
    }
}