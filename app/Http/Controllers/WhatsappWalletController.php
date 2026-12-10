<?php

namespace App\Http\Controllers;

use App\Models\RestaurantMaster;
use App\Models\WhatsappWalletTransaction;
use App\Services\WhatsappWalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Razorpay\Api\Api;

class WhatsappWalletController extends Controller
{
    public function __construct(private WhatsappWalletService $walletService)
    {
    }

    private function resolveRestaurantId(): int
    {
        $user = Auth::user();
        if (!$user || empty($user->restaurant_id)) {
            abort(403, 'Restaurant context not found.');
        }

        return (int) $user->restaurant_id;
    }

    public function index(Request $request)
    {
        $restaurantId = $this->resolveRestaurantId();
        $restaurant = RestaurantMaster::findOrFail($restaurantId);
        $wallet = $this->walletService->getOrCreateWallet($restaurantId);
        $globalRate = $this->walletService->getGlobalRate();
        $estimatedMessages = $globalRate > 0 ? (int) floor((float) $wallet->balance / $globalRate) : null;

        $txType = $request->input('type', '');
        $txQuery = WhatsappWalletTransaction::where('restaurant_id', $restaurantId)->orderByDesc('id');
        if (in_array($txType, ['credit', 'debit'], true)) {
            $txQuery->where('type', $txType);
        }
        $transactions = $txQuery->paginate(15)->withQueryString();

        $razorpayKeyId = config('services.razorpay.key_id');
        $razorpayConfigured = !empty($razorpayKeyId) && !empty(config('services.razorpay.key_secret'));

        return view('restaurant.whatsapp_wallet', compact(
            'restaurant',
            'wallet',
            'globalRate',
            'estimatedMessages',
            'transactions',
            'txType',
            'razorpayKeyId',
            'razorpayConfigured'
        ));
    }

    public function createRechargeOrder(Request $request)
    {
        $restaurantId = $this->resolveRestaurantId();
        $validated = $request->validate([
            'amount' => 'required|numeric|min:10|max:100000',
        ]);

        $keyId = config('services.razorpay.key_id');
        $keySecret = config('services.razorpay.key_secret');
        if (empty($keyId) || empty($keySecret)) {
            return response()->json([
                'success' => false,
                'message' => 'Razorpay is not configured. Please contact admin to add wallet balance.',
            ], 422);
        }

        $enteredAmount = round((float) $validated['amount'], 2);
        $amount = round($enteredAmount);
        $roundOff = round($amount - $enteredAmount, 2);
        $amountPaise = (int) round($amount * 100);
        $globalRate = $this->walletService->getGlobalRate();
        $estimatedMessages = $globalRate > 0 ? (int) floor($amount / $globalRate) : null;

        $api = new Api($keyId, $keySecret);
        $razorpayOrder = $api->order->create([
            'receipt' => 'wa_wallet_' . $restaurantId . '_' . time(),
            'amount' => $amountPaise,
            'currency' => 'INR',
            'notes' => [
                'purpose' => 'whatsapp_wallet_recharge',
                'restaurant_id' => (string) $restaurantId,
                'user_id' => (string) Auth::id(),
                'entered_amount' => (string) $enteredAmount,
                'round_off' => (string) $roundOff,
            ],
        ]);

        return response()->json([
            'success' => true,
            'order_id' => $razorpayOrder['id'],
            'amount_paise' => $amountPaise,
            'amount' => $amount,
            'entered_amount' => $enteredAmount,
            'round_off' => $roundOff,
            'estimated_messages' => $estimatedMessages,
            'currency' => 'INR',
            'key_id' => $keyId,
            'restaurant_name' => optional(RestaurantMaster::find($restaurantId))->name ?? 'Bill&Bite',
            'user_name' => Auth::user()->name ?? '',
            'user_email' => Auth::user()->email ?? '',
            'user_phone' => Auth::user()->phone ?? '',
        ]);
    }

    public function verifyRecharge(Request $request)
    {
        $restaurantId = $this->resolveRestaurantId();
        $validated = $request->validate([
            'razorpay_order_id' => 'required|string',
            'razorpay_payment_id' => 'required|string',
            'razorpay_signature' => 'required|string',
            'amount' => 'required|numeric|min:10|max:100000',
            'entered_amount' => 'nullable|numeric|min:0',
            'round_off' => 'nullable|numeric',
        ]);

        $keyId = config('services.razorpay.key_id');
        $keySecret = config('services.razorpay.key_secret');
        if (empty($keyId) || empty(config('services.razorpay.key_secret'))) {
            return response()->json(['success' => false, 'message' => 'Razorpay is not configured.'], 422);
        }

        try {
            $api = new Api($keyId, $keySecret);
            $api->utility->verifyPaymentSignature([
                'razorpay_order_id' => $validated['razorpay_order_id'],
                'razorpay_payment_id' => $validated['razorpay_payment_id'],
                'razorpay_signature' => $validated['razorpay_signature'],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Payment signature verification failed.',
            ], 400);
        }

        $creditedAmount = round((float) $validated['amount']);
        $roundOff = isset($validated['round_off']) ? round((float) $validated['round_off'], 2) : 0.0;
        $desc = 'WhatsApp Wallet Recharge (Razorpay)';
        if (abs($roundOff) >= 0.01) {
            $desc .= ' [Round Off: ' . ($roundOff >= 0 ? '+' : '') . '₹' . number_format($roundOff, 2) . ']';
        }

        $tx = $this->walletService->credit(
            $restaurantId,
            $creditedAmount,
            'razorpay_recharge',
            $validated['razorpay_payment_id'],
            $desc,
            Auth::id(),
            [
                'razorpay_order_id' => $validated['razorpay_order_id'],
                'razorpay_payment_id' => $validated['razorpay_payment_id'],
                'entered_amount' => $validated['entered_amount'] ?? $creditedAmount,
                'round_off' => $roundOff,
            ]
        );

        $wallet = $this->walletService->getOrCreateWallet($restaurantId);

        return response()->json([
            'success' => true,
            'message' => 'Wallet recharged successfully!',
            'new_balance' => (float) $wallet->balance,
            'transaction_id' => $tx->id,
        ]);
    }
}
