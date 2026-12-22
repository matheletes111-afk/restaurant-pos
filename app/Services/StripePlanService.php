<?php

namespace App\Services;

use App\Models\RestaurantMaster;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class StripePlanService
{
    private const API_BASE = 'https://api.stripe.com/v1';

    private function secret(): string
    {
        $secret = (string) config('services.stripe.secret');
        if ($secret === '') {
            throw new RuntimeException('Stripe secret key is not configured.');
        }

        return $secret;
    }

    /**
     * Create (or reuse) a Stripe Product and create a recurring Stripe Price matching Razorpay plan semantics.
     */
    public function createProductAndPrice(array $params): array
    {
        $secret = $this->secret();

        $productId = $params['product_id'] ?? null;
        $metadata = $params['metadata'] ?? [];

        if (empty($productId)) {
            $productPayload = [
                'name' => $params['name'],
            ];
            if (!empty($params['description'])) {
                $productPayload['description'] = $params['description'];
            }
            foreach ($metadata as $k => $v) {
                $productPayload["metadata[{$k}]"] = (string) $v;
            }

            $productRes = Http::withBasicAuth($secret, '')
                ->asForm()
                ->timeout(15)
                ->post(self::API_BASE . '/products', $productPayload);

            if (!$productRes->successful()) {
                $msg = $productRes->json('error.message') ?? $productRes->body();
                throw new RuntimeException('Stripe product creation failed: ' . $msg);
            }

            $productId = $productRes->json('id');
        }

        [$interval, $intervalCount] = $this->mapBillingCycle((string) ($params['billing_cycle'] ?? 'monthly'));
        $unitAmount = max((int) round(((float) $params['price']) * 100), 100);
        $currency = strtolower((string) ($params['currency'] ?? 'USD'));

        $pricePayload = [
            'product' => $productId,
            'unit_amount' => $unitAmount,
            'currency' => $currency,
            'recurring[interval]' => $interval,
            'recurring[interval_count]' => $intervalCount,
        ];
        foreach ($metadata as $k => $v) {
            $pricePayload["metadata[{$k}]"] = (string) $v;
        }

        $priceRes = Http::withBasicAuth($secret, '')
            ->asForm()
            ->timeout(15)
            ->post(self::API_BASE . '/prices', $pricePayload);

        if (!$priceRes->successful()) {
            $msg = $priceRes->json('error.message') ?? $priceRes->body();
            throw new RuntimeException('Stripe price creation failed: ' . $msg);
        }

        return [
            'product_id' => $productId,
            'price_id' => $priceRes->json('id'),
        ];
    }

    /**
     * Archive an old Stripe Price when a plan's price or cycle changes.
     */
    public function archivePrice(?string $priceId): void
    {
        $secret = (string) config('services.stripe.secret');
        if ($secret === '' || empty($priceId)) {
            return;
        }

        Http::withBasicAuth($secret, '')
            ->asForm()
            ->timeout(10)
            ->post(self::API_BASE . '/prices/' . $priceId, [
                'active' => 'false',
            ]);
    }

    /**
     * Create or reuse a Stripe Customer for the restaurant owner.
     */
    public function ensureCustomer(RestaurantMaster $restaurant, User $owner): string
    {
        if (!empty($restaurant->stripe_customer_id)) {
            return (string) $restaurant->stripe_customer_id;
        }

        $secret = $this->secret();
        $res = Http::withBasicAuth($secret, '')
            ->asForm()
            ->timeout(15)
            ->post(self::API_BASE . '/customers', [
                'name' => $restaurant->name ?: $owner->name,
                'email' => $owner->email,
                'phone' => $owner->phone ?? '',
                'metadata[restaurant_id]' => (string) $restaurant->id,
                'metadata[region]' => (string) ($restaurant->region ?? 'EU'),
            ]);

        if (!$res->successful()) {
            $msg = $res->json('error.message') ?? $res->body();
            throw new RuntimeException('Stripe customer creation failed: ' . $msg);
        }

        $customerId = (string) $res->json('id');
        $restaurant->stripe_customer_id = $customerId;
        $restaurant->save();

        return $customerId;
    }

    /**
     * Create a Stripe Checkout Session in subscription mode (with autopay card mandate).
     */
    public function createSubscriptionCheckoutSession(array $params): array
    {
        $secret = $this->secret();
        $metadata = $params['metadata'] ?? [];

        $payload = [
            'mode' => 'subscription',
            'customer' => $params['customer_id'],
            'line_items[0][price]' => $params['price_id'],
            'line_items[0][quantity]' => 1,
            'success_url' => $params['success_url'],
            'cancel_url' => $params['cancel_url'],
            'allowed_payment_method_types[0]' => 'card',
        ];

        foreach ($metadata as $k => $v) {
            $payload["metadata[{$k}]"] = (string) $v;
            $payload["subscription_data[metadata][{$k}]"] = (string) $v;
        }

        $res = Http::withBasicAuth($secret, '')
            ->asForm()
            ->timeout(15)
            ->post(self::API_BASE . '/checkout/sessions', $payload);

        if (!$res->successful()) {
            $msg = $res->json('error.message') ?? $res->body();
            throw new RuntimeException('Stripe checkout session failed: ' . $msg);
        }

        return $res->json();
    }

    public function retrieveCheckoutSession(string $sessionId): array
    {
        $secret = $this->secret();
        $res = Http::withBasicAuth($secret, '')
            ->timeout(15)
            ->get(self::API_BASE . '/checkout/sessions/' . urlencode($sessionId), [
                'expand[0]' => 'subscription',
                'expand[1]' => 'subscription.latest_invoice.payment_intent',
            ]);

        if (!$res->successful()) {
            $msg = $res->json('error.message') ?? $res->body();
            throw new RuntimeException('Stripe checkout session retrieval failed: ' . $msg);
        }

        return $res->json();
    }

    public function retrieveSubscription(string $subscriptionId): array
    {
        $secret = $this->secret();
        $res = Http::withBasicAuth($secret, '')
            ->timeout(15)
            ->get(self::API_BASE . '/subscriptions/' . urlencode($subscriptionId), [
                'expand[0]' => 'latest_invoice.payment_intent',
            ]);

        if (!$res->successful()) {
            $msg = $res->json('error.message') ?? $res->body();
            throw new RuntimeException('Stripe subscription retrieval failed: ' . $msg);
        }

        return $res->json();
    }

    public function retrieveInvoice(string $invoiceId): array
    {
        $secret = $this->secret();
        $res = Http::withBasicAuth($secret, '')
            ->timeout(15)
            ->get(self::API_BASE . '/invoices/' . urlencode($invoiceId));

        if (!$res->successful()) {
            $msg = $res->json('error.message') ?? $res->body();
            throw new RuntimeException('Stripe invoice retrieval failed: ' . $msg);
        }

        return $res->json();
    }

    /**
     * Toggle autopay on an active Stripe subscription via cancel_at_period_end.
     */
    public function updateAutoRenew(string $subscriptionId, bool $autoRenew): array
    {
        $secret = $this->secret();
        $res = Http::withBasicAuth($secret, '')
            ->asForm()
            ->timeout(15)
            ->post(self::API_BASE . '/subscriptions/' . urlencode($subscriptionId), [
                'cancel_at_period_end' => $autoRenew ? 'false' : 'true',
            ]);

        if (!$res->successful()) {
            $msg = $res->json('error.message') ?? $res->body();
            throw new RuntimeException('Stripe auto-renew update failed: ' . $msg);
        }

        return $res->json();
    }

    /**
     * Cancel a Stripe subscription immediately (used for explicit cancellation or upgrade replacement).
     */
    public function cancelSubscription(string $subscriptionId): array
    {
        $secret = $this->secret();
        $res = Http::withBasicAuth($secret, '')
            ->timeout(15)
            ->delete(self::API_BASE . '/subscriptions/' . urlencode($subscriptionId));

        if (!$res->successful()) {
            $msg = $res->json('error.message') ?? $res->body();
            throw new RuntimeException('Stripe subscription cancellation failed: ' . $msg);
        }

        return $res->json();
    }

    /**
     * Refund a Stripe PaymentIntent (e.g. prorated credit on upgrade).
     */
    public function refundPaymentIntent(string $paymentIntentId, float $amount): array
    {
        $secret = $this->secret();
        $amountInCents = max((int) round($amount * 100), 1);

        $res = Http::withBasicAuth($secret, '')
            ->asForm()
            ->timeout(15)
            ->post(self::API_BASE . '/refunds', [
                'payment_intent' => $paymentIntentId,
                'amount' => $amountInCents,
            ]);

        if (!$res->successful()) {
            $msg = $res->json('error.message') ?? $res->body();
            throw new RuntimeException('Stripe refund failed: ' . $msg);
        }

        return $res->json();
    }

    /**
     * Create a Stripe Customer Billing Portal session so the restaurant can update its autopay card.
     */
    public function createBillingPortalSession(string $customerId, string $returnUrl): array
    {
        $secret = $this->secret();
        $res = Http::withBasicAuth($secret, '')
            ->asForm()
            ->timeout(15)
            ->post(self::API_BASE . '/billing_portal/sessions', [
                'customer' => $customerId,
                'return_url' => $returnUrl,
            ]);

        if (!$res->successful()) {
            $msg = $res->json('error.message') ?? $res->body();
            throw new RuntimeException('Stripe billing portal session failed: ' . $msg);
        }

        return $res->json();
    }

    /**
     * Verify Stripe-Signature header using HMAC-SHA256.
     */
    public function verifyWebhookSignature(string $payload, string $sigHeader, string $secret, int $tolerance = 300): bool
    {
        if ($sigHeader === '' || $secret === '') {
            return false;
        }

        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $sigHeader) as $part) {
            $kv = explode('=', trim($part), 2);
            if (count($kv) !== 2) {
                continue;
            }
            if ($kv[0] === 't') {
                $timestamp = (int) $kv[1];
            } elseif ($kv[0] === 'v1') {
                $signatures[] = $kv[1];
            }
        }

        if (!$timestamp || empty($signatures)) {
            return false;
        }

        if (abs(time() - $timestamp) > $tolerance) {
            return false;
        }

        $signedPayload = $timestamp . '.' . $payload;
        $expected = hash_hmac('sha256', $signedPayload, $secret);

        foreach ($signatures as $sig) {
            if (hash_equals($expected, $sig)) {
                return true;
            }
        }

        return false;
    }

    private function mapBillingCycle(string $billingCycle): array
    {
        return match (strtolower($billingCycle)) {
            'quarterly' => ['month', 3],
            'half-yearly' => ['month', 6],
            'yearly' => ['year', 1],
            default => ['month', 1],
        };
    }
}
