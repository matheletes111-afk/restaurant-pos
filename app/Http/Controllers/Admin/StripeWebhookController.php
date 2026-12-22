<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SubscriptionController;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\StripePlanService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class StripeWebhookController extends Controller
{
    public function handle(Request $request, StripePlanService $stripeService)
    {
        if ($request->isMethod('get')) {
            return response()->json([
                'status' => 'active',
                'message' => 'Stripe Webhook endpoint is active and listening.',
            ], 200);
        }

        $payload = $request->getContent();
        $webhookSecret = (string) (config('services.stripe.webhook_secret') ?: env('STRIPE_WEBHOOK_SECRET', ''));
        $sigHeader = (string) $request->header('Stripe-Signature', '');

        if ($webhookSecret !== '') {
            if (!$stripeService->verifyWebhookSignature($payload, $sigHeader, $webhookSecret)) {
                Log::warning('Stripe Webhook: Invalid signature.');
                return response()->json(['error' => 'Invalid signature'], 400);
            }
        }

        $event = json_decode($payload, true);
        if (!is_array($event) || empty($event['type'])) {
            return response()->json(['error' => 'Invalid payload'], 400);
        }

        $type = (string) $event['type'];
        $object = $event['data']['object'] ?? [];

        try {
            switch ($type) {
                case 'checkout.session.completed':
                    $this->handleCheckoutSessionCompleted($object, $stripeService);
                    break;

                case 'invoice.paid':
                    $this->handleInvoicePaid($object, $stripeService);
                    break;

                case 'invoice.payment_failed':
                    $this->handleInvoicePaymentFailed($object);
                    break;

                case 'customer.subscription.updated':
                    $this->handleSubscriptionUpdated($object);
                    break;

                case 'customer.subscription.deleted':
                    $this->handleSubscriptionDeleted($object);
                    break;
            }

            return response()->json(['received' => true], 200);
        } catch (Throwable $e) {
            Log::error('Stripe Webhook Error (' . $type . '): ' . $e->getMessage());
            return response()->json(['error' => 'Webhook processing error'], 500);
        }
    }

    private function handleCheckoutSessionCompleted(array $session, StripePlanService $stripeService): void
    {
        if (($session['mode'] ?? '') !== 'subscription') {
            return;
        }

        $sessionId = (string) ($session['id'] ?? '');
        if ($sessionId === '') {
            return;
        }

        // Retrieve expanded session if subscription is just an ID
        if (!is_array($session['subscription'] ?? null)) {
            $session = $stripeService->retrieveCheckoutSession($sessionId);
        }

        app(SubscriptionController::class)->activateStripeSubscriptionFromSession($session, $stripeService);
    }

    private function handleInvoicePaid(array $invoice, StripePlanService $stripeService): void
    {
        $stripeSubId = (string) ($invoice['subscription'] ?? '');
        $invoiceId = (string) ($invoice['id'] ?? '');
        if ($stripeSubId === '' || $invoiceId === '') {
            return;
        }

        // Skip duplicate invoice processing (e.g. initial invoice already recorded by checkout.session.completed)
        if (Payment::where('stripe_invoice_id', $invoiceId)->where('status', 'success')->exists()) {
            return;
        }

        $subscription = Subscription::where('stripe_subscription_id', $stripeSubId)->latest('id')->first();
        if (!$subscription) {
            return;
        }

        $plan = Plan::find($subscription->plan_id);
        $durationDays = (int) ($plan->duration_days ?? 30);

        $line = $invoice['lines']['data'][0]['period'] ?? [];
        $newEnd = !empty($line['end'])
            ? Carbon::createFromTimestamp((int) $line['end'])
            : ($subscription->end_date ? $subscription->end_date->copy()->addDays($durationDays) : now()->addDays($durationDays));

        $subscription->update([
            'status' => 'active',
            'end_date' => $newEnd,
            'renewal_date' => $subscription->auto_renew ? $newEnd : null,
        ]);

        $amountPaid = isset($invoice['amount_paid']) ? ((float) $invoice['amount_paid'] / 100) : (float) ($plan->price ?? 0);
        $currency = strtoupper((string) ($invoice['currency'] ?? ($plan->currency ?? 'EUR')));

        Payment::create([
            'subscription_id' => $subscription->id,
            'user_id' => $subscription->user_id,
            'plan_id' => $subscription->plan_id,
            'payment_gateway' => 'stripe',
            'stripe_payment_intent_id' => $invoice['payment_intent'] ?? null,
            'stripe_invoice_id' => $invoiceId,
            'amount' => $amountPaid,
            'currency' => $currency,
            'status' => 'success',
            'gst_percentage' => 0,
            'payment_method' => 'card',
            'description' => 'Stripe Autopay Renewal - ' . ($plan->name ?? 'Plan'),
            'stripe_response' => json_encode($invoice),
        ]);
    }

    private function handleInvoicePaymentFailed(array $invoice): void
    {
        $stripeSubId = (string) ($invoice['subscription'] ?? '');
        if ($stripeSubId === '') {
            return;
        }

        $subscription = Subscription::where('stripe_subscription_id', $stripeSubId)->latest('id')->first();
        if (!$subscription) {
            return;
        }

        $amountDue = isset($invoice['amount_due']) ? ((float) $invoice['amount_due'] / 100) : 0;
        $currency = strtoupper((string) ($invoice['currency'] ?? 'EUR'));

        Payment::create([
            'subscription_id' => $subscription->id,
            'user_id' => $subscription->user_id,
            'plan_id' => $subscription->plan_id,
            'payment_gateway' => 'stripe',
            'stripe_payment_intent_id' => $invoice['payment_intent'] ?? null,
            'stripe_invoice_id' => $invoice['id'] ?? null,
            'amount' => $amountDue,
            'currency' => $currency,
            'status' => 'failed',
            'gst_percentage' => 0,
            'payment_method' => 'card',
            'description' => 'Stripe Autopay Renewal Failed',
            'stripe_response' => json_encode($invoice),
        ]);

        $subscription->update(['status' => 'pending']);
    }

    private function handleSubscriptionUpdated(array $stripeSub): void
    {
        $stripeSubId = (string) ($stripeSub['id'] ?? '');
        if ($stripeSubId === '') {
            return;
        }

        $subscription = Subscription::where('stripe_subscription_id', $stripeSubId)->latest('id')->first();
        if (!$subscription) {
            return;
        }

        $cancelAtPeriodEnd = (bool) ($stripeSub['cancel_at_period_end'] ?? false);
        $stripeStatus = (string) ($stripeSub['status'] ?? 'active');

        $localStatus = match ($stripeStatus) {
            'active', 'trialing' => 'active',
            'canceled' => 'cancelled',
            'past_due', 'unpaid' => 'pending',
            default => $subscription->status,
        };

        $subscription->update([
            'auto_renew' => $cancelAtPeriodEnd ? 0 : 1,
            'status' => $localStatus,
            'renewal_date' => $cancelAtPeriodEnd ? null : $subscription->end_date,
        ]);
    }

    private function handleSubscriptionDeleted(array $stripeSub): void
    {
        $stripeSubId = (string) ($stripeSub['id'] ?? '');
        if ($stripeSubId === '') {
            return;
        }

        $subscription = Subscription::where('stripe_subscription_id', $stripeSubId)->latest('id')->first();
        if (!$subscription) {
            return;
        }

        $subscription->update([
            'status' => 'cancelled',
            'auto_renew' => 0,
            'renewal_date' => null,
        ]);
    }
}
