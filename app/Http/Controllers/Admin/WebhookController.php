<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\Subscription;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\RestaurantMaster;
use Razorpay\Api\Api;
use Throwable;

class WebhookController extends Controller
{
    private $razorpay;

    public function __construct()
    {
        $keyId = config('services.razorpay.key_id') ?: env('RAZORPAY_KEY_ID');
        $keySecret = config('services.razorpay.key_secret') ?: env('RAZORPAY_KEY_SECRET');
        if ($keyId && $keySecret) {
            $this->razorpay = new Api($keyId, $keySecret);
        }
    }

    public function handle(Request $request)
    {
        // Health / verification check (GET requests)
        if ($request->isMethod('get')) {
            return response()->json([
                'status' => 'active',
                'message' => 'Razorpay Webhook endpoint is active and listening.'
            ], 200);
        }

        $webhookSecret = config('services.razorpay.webhook_secret') ?: env('RAZORPAY_WEBHOOK_SECRET');
        $signature = $request->header('X-Razorpay-Signature');

        // Verify signature if webhook secret is configured
        if (!empty($webhookSecret) && !empty($signature)) {
            try {
                if ($this->razorpay) {
                    $this->razorpay->utility->verifyWebhookSignature(
                        $request->getContent(),
                        $signature,
                        $webhookSecret
                    );
                } else {
                    // Fallback HMAC SHA256 check
                    $expectedSignature = hash_hmac('sha256', $request->getContent(), $webhookSecret);
                    if (!hash_equals($expectedSignature, $signature)) {
                        Log::warning('Razorpay Webhook signature mismatch.');
                        return response()->json(['error' => 'Invalid webhook signature'], 400);
                    }
                }
            } catch (Throwable $e) {
                Log::warning('Razorpay Webhook signature verification failed: ' . $e->getMessage());
                return response()->json(['error' => 'Invalid signature'], 400);
            }
        }

        try {
            $payload = $request->all();
            $event = $payload['event'] ?? null;

            if (!$event) {
                Log::warning('Razorpay Webhook received without event name.', ['body' => $request->getContent()]);
                return response()->json(['status' => 'ignored', 'message' => 'No event specified'], 200);
            }

            Log::info('Razorpay Webhook Received: ' . $event, ['event' => $event]);

            switch ($event) {
                case 'subscription.charged':
                    $this->handleSubscriptionCharged($payload);
                    break;

                case 'subscription.cancelled':
                    $this->handleSubscriptionCancelled($payload);
                    break;

                case 'subscription.completed':
                    $this->handleSubscriptionCompleted($payload);
                    break;

                case 'subscription.activated':
                    $this->handleSubscriptionActivated($payload);
                    break;

                case 'subscription.resumed':
                    $this->handleSubscriptionResumed($payload);
                    break;

                case 'subscription.updated':
                    $this->handleSubscriptionUpdated($payload);
                    break;

                case 'subscription.authenticated':
                    $this->handleSubscriptionAuthenticated($payload);
                    break;

                case 'subscription.pending':
                    $this->handleSubscriptionPending($payload);
                    break;

                case 'subscription.halted':
                    $this->handleSubscriptionHalted($payload);
                    break;

                case 'subscription.paused':
                    $this->handleSubscriptionPaused($payload);
                    break;

                case 'payment.captured':
                case 'payment.authorized':
                    $this->handlePaymentCaptured($payload);
                    break;

                case 'payment.failed':
                    $this->handlePaymentFailed($payload);
                    break;

                case 'refund.processed':
                case 'refund.created':
                    $this->handleRefundProcessed($payload);
                    break;

                default:
                    Log::info('Razorpay Webhook unhandled event: ' . $event);
                    break;
            }

            // Always return HTTP 200 OK so Razorpay records successful delivery and does not auto-disable
            return response()->json(['status' => 'success', 'event' => $event], 200);

        } catch (Throwable $e) {
            Log::error('Razorpay Webhook Processing Error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

            // Return 200 OK even on handled internal exceptions to prevent Razorpay from auto-disabling the endpoint
            return response()->json(['status' => 'error_handled', 'message' => 'Processed with errors logged'], 200);
        }
    }

    private function handleSubscriptionCharged($payload)
    {
        $subscription = $payload['payload']['subscription']['entity'] ?? null;
        $payment = $payload['payload']['payment']['entity'] ?? null;

        if (!$subscription || !$payment) {
            Log::warning('Subscription or Payment entity missing in subscription.charged payload.');
            return;
        }

        $notes = $subscription['notes'] ?? [];
        $userId = $notes['user_id'] ?? null;

        // Check if existing subscription belongs to a deleted restaurant
        $existingSub = Subscription::where('razorpay_subscription_id', $subscription['id'])->first();
        $targetRestaurantId = $userId ?? ($existingSub ? $existingSub->user_id : null);

        if ($targetRestaurantId) {
            $restaurant = RestaurantMaster::find($targetRestaurantId);
            if ($restaurant && $restaurant->status === 'D') {
                Log::warning("Ignored subscription.charged webhook for deleted restaurant ID: {$targetRestaurantId}");
                return;
            }
        }

        $plan = Plan::where('razorpay_plan_id', $subscription['plan_id'])->first();
        $durationDays = $plan ? $plan->duration_days : 30;

        // Create or update subscription
        $sub = Subscription::updateOrCreate(
            ['razorpay_subscription_id' => $subscription['id']],
            [
                'user_id' => $targetRestaurantId,
                'plan_id' => $plan ? $plan->id : ($existingSub ? $existingSub->plan_id : null),
                'razorpay_plan_id' => $subscription['plan_id'],
                'status' => 'active',
                'start_date' => now()->startOfDay(),
                'end_date' => now()->addDays($durationDays - 1),
                'renewal_date' => now()->addDays($durationDays),
                'auto_renew' => 1
            ]
        );

        // Mark previous active subscriptions as upgraded/expired if different
        if ($targetRestaurantId) {
            Subscription::where('user_id', $targetRestaurantId)
                ->where('id', '!=', $sub->id)
                ->where('status', 'active')
                ->update(['status' => 'expired', 'auto_renew' => 0, 'end_date' => now()]);
        }

        // Create or update payment record
        $orderIdFromPayment = $payment['order_id'] ?? null;
        $existingPayment = Payment::where(function ($q) use ($subscription, $orderIdFromPayment, $payment) {
                $q->where('razorpay_order_id', $subscription['id']);
                if ($orderIdFromPayment) {
                    $q->orWhere('razorpay_order_id', $orderIdFromPayment);
                }
                if (!empty($payment['id'])) {
                    $q->orWhere('razorpay_payment_id', $payment['id']);
                }
            })
            ->orderByDesc('id')
            ->first();

        $paymentData = [
            'subscription_id' => $sub->id,
            'user_id' => $sub->user_id,
            'plan_id' => $plan ? $plan->id : null,
            'razorpay_order_id' => $subscription['id'],
            'razorpay_payment_id' => $payment['id'],
            'amount' => isset($payment['amount']) ? ($payment['amount'] / 100) : 0,
            'currency' => $payment['currency'] ?? 'INR',
            'status' => 'success',
            'description' => 'Payment charged via Webhook',
            'payment_method' => $payment['method'] ?? 'razorpay',
            'razorpay_response' => json_encode($payload)
        ];

        if ($existingPayment) {
            $existingPayment->update($paymentData);
        } else {
            Payment::updateOrCreate(
                ['razorpay_payment_id' => $payment['id']],
                $paymentData
            );
        }
    }

    private function handleSubscriptionCancelled($payload)
    {
        $subscription = $payload['payload']['subscription']['entity'] ?? null;
        if (!$subscription) return;

        Subscription::where('razorpay_subscription_id', $subscription['id'])
            ->update([
                'status' => 'cancelled',
                'renewal_date' => null,
                'auto_renew' => 0
            ]);
    }

    private function handleSubscriptionCompleted($payload)
    {
        $subscription = $payload['payload']['subscription']['entity'] ?? null;
        if (!$subscription) return;

        Subscription::where('razorpay_subscription_id', $subscription['id'])
            ->update([
                'status' => 'completed',
                'auto_renew' => 0
            ]);
    }

    private function handleSubscriptionActivated($payload)
    {
        $subscription = $payload['payload']['subscription']['entity'] ?? null;
        if (!$subscription) return;

        $sub = Subscription::where('razorpay_subscription_id', $subscription['id'])->first();
        if ($sub && $sub->user_id) {
            $restaurant = RestaurantMaster::find($sub->user_id);
            if ($restaurant && $restaurant->status === 'D') {
                Log::warning("Ignored subscription.activated webhook for deleted restaurant ID: {$sub->user_id}");
                return;
            }
        }

        Subscription::where('razorpay_subscription_id', $subscription['id'])
            ->update(['status' => 'active']);
    }

    private function handleSubscriptionResumed($payload)
    {
        $subscription = $payload['payload']['subscription']['entity'] ?? null;
        if (!$subscription) return;

        Log::info('Subscription Resumed via webhook: ' . $subscription['id']);

        $sub = Subscription::where('razorpay_subscription_id', $subscription['id'])->first();
        if ($sub && $sub->user_id) {
            $restaurant = RestaurantMaster::find($sub->user_id);
            if ($restaurant && $restaurant->status === 'D') {
                Log::warning("Ignored subscription.resumed webhook for deleted restaurant ID: {$sub->user_id}");
                return;
            }
        }

        Subscription::where('razorpay_subscription_id', $subscription['id'])
            ->update([
                'status' => 'active',
                'auto_renew' => 1
            ]);
    }

    private function handleSubscriptionUpdated($payload)
    {
        $subscription = $payload['payload']['subscription']['entity'] ?? null;
        if (!$subscription) return;

        Log::info('Subscription Updated via webhook: ' . $subscription['id']);

        $sub = Subscription::where('razorpay_subscription_id', $subscription['id'])->first();
        if (!$sub) return;

        $updateData = [];
        if (isset($subscription['status'])) {
            $status = $subscription['status'];
            if (in_array($status, ['authenticated', 'active'])) {
                $status = 'active';
            }
            $updateData['status'] = $status;
        }

        if (isset($subscription['charge_at']) && $subscription['charge_at'] > 0) {
            $updateData['renewal_date'] = date('Y-m-d H:i:s', $subscription['charge_at']);
        }

        if (!empty($updateData)) {
            $sub->update($updateData);
        }
    }

    private function handleSubscriptionAuthenticated($payload)
    {
        $subscription = $payload['payload']['subscription']['entity'] ?? null;
        if (!$subscription) return;

        Log::info('Subscription Authenticated: ' . $subscription['id']);

        $sub = Subscription::where('razorpay_subscription_id', $subscription['id'])->first();
        if ($sub) {
            $sub->update([
                'status' => 'active',
                'auto_renew' => 1
            ]);
        }
    }

    private function handleSubscriptionPending($payload)
    {
        $subscription = $payload['payload']['subscription']['entity'] ?? null;
        if (!$subscription) return;

        Log::warning('Subscription Payment Pending: ' . $subscription['id']);

        $sub = Subscription::where('razorpay_subscription_id', $subscription['id'])->first();
        if ($sub) {
            $sub->update([
                'status' => 'pending'
            ]);
        }
    }

    private function handleSubscriptionHalted($payload)
    {
        $subscription = $payload['payload']['subscription']['entity'] ?? null;
        if (!$subscription) return;

        Log::error('Subscription Halted: ' . $subscription['id']);

        $sub = Subscription::where('razorpay_subscription_id', $subscription['id'])->first();
        if ($sub) {
            $sub->update([
                'status' => 'halted'
            ]);
        }
    }

    private function handleSubscriptionPaused($payload)
    {
        $subscription = $payload['payload']['subscription']['entity'] ?? null;
        if (!$subscription) return;

        Log::info('Subscription Paused: ' . $subscription['id']);

        $sub = Subscription::where('razorpay_subscription_id', $subscription['id'])->first();
        if ($sub) {
            $sub->update([
                'status' => 'paused'
            ]);
        }
    }

    private function handlePaymentCaptured($payload)
    {
        $payment = $payload['payload']['payment']['entity'] ?? null;
        if (!$payment) return;

        Log::info('Razorpay Payment Captured/Authorized: ' . ($payment['id'] ?? 'unknown'));

        $paymentId = $payment['id'] ?? null;
        $orderId = $payment['order_id'] ?? ($payment['notes']['order_id'] ?? null);
        $subscriptionId = $payment['subscription_id'] ?? ($payment['notes']['razorpay_subscription_id'] ?? null);

        $existing = Payment::where(function ($q) use ($paymentId, $orderId, $subscriptionId) {
                if ($paymentId) {
                    $q->where('razorpay_payment_id', $paymentId);
                }
                if ($orderId) {
                    $q->orWhere('razorpay_order_id', $orderId);
                }
                if ($subscriptionId) {
                    $q->orWhere('razorpay_order_id', $subscriptionId);
                }
            })
            ->orderByDesc('id')
            ->first();

        if (!$existing) {
            return;
        }

        $existing->update([
            'razorpay_payment_id' => $paymentId ?: $existing->razorpay_payment_id,
            'status' => 'success',
            'payment_method' => $payment['method'] ?? $existing->payment_method,
            'razorpay_response' => json_encode($payload),
        ]);

        // Ensure subscription is activated and linked if payment was still pending without subscription_id
        if (empty($existing->subscription_id) && $existing->user_id && $existing->plan_id) {
            $plan = Plan::find($existing->plan_id);
            $durationDays = $plan ? ($plan->duration_days ?: 30) : 30;
            $targetRzpSubId = $subscriptionId ?: (str_starts_with((string) $existing->razorpay_order_id, 'sub_') ? $existing->razorpay_order_id : null);

            $sub = null;
            if ($targetRzpSubId) {
                $sub = Subscription::where('razorpay_subscription_id', $targetRzpSubId)->first();
            }

            if (!$sub) {
                $sub = Subscription::create([
                    'user_id' => $existing->user_id,
                    'plan_id' => $existing->plan_id,
                    'razorpay_subscription_id' => $targetRzpSubId,
                    'razorpay_plan_id' => $plan ? $plan->razorpay_plan_id : null,
                    'status' => 'active',
                    'start_date' => now()->startOfDay(),
                    'end_date' => now()->addDays($durationDays - 1),
                    'renewal_date' => now()->addDays($durationDays),
                    'auto_renew' => $targetRzpSubId ? 1 : 0,
                ]);
            } elseif ($sub->status !== 'active') {
                $sub->update(['status' => 'active']);
            }

            Subscription::where('user_id', $existing->user_id)
                ->where('id', '!=', $sub->id)
                ->where('status', 'active')
                ->update(['status' => 'expired', 'auto_renew' => 0, 'end_date' => now()]);

            $existing->update(['subscription_id' => $sub->id]);
        }
    }

    private function handlePaymentFailed($payload)
    {
        $payment = $payload['payload']['payment']['entity'] ?? null;
        if (!$payment) return;

        Log::warning('Razorpay Payment Failed: ' . ($payment['id'] ?? 'unknown'), [
            'error_code' => $payment['error_code'] ?? null,
            'error_description' => $payment['error_description'] ?? null
        ]);

        if (isset($payment['id'])) {
            $existing = Payment::where('razorpay_payment_id', $payment['id'])->first();
            if ($existing) {
                $existing->update([
                    'status' => 'failed',
                    'description' => $payment['error_description'] ?? 'Payment failed',
                    'razorpay_response' => json_encode($payload)
                ]);
            }
        }
    }

    private function handleRefundProcessed($payload)
    {
        $refund = $payload['payload']['refund']['entity'] ?? null;
        $payment = $payload['payload']['payment']['entity'] ?? null;

        if (!$refund) return;

        Log::info('Razorpay Refund Processed: ' . ($refund['id'] ?? 'unknown'));

        $paymentId = $refund['payment_id'] ?? ($payment['id'] ?? null);
        if ($paymentId) {
            $paymentRecord = Payment::where('razorpay_payment_id', $paymentId)->first();
            if ($paymentRecord) {
                $refundAmount = isset($refund['amount']) ? ($refund['amount'] / 100) : 0;
                $paymentRecord->update([
                    'refund_amount' => $refundAmount,
                    'status' => 'refunded',
                    'description' => 'Refund processed: ' . ($refund['id'] ?? '')
                ]);
            }
        }
    }
}
