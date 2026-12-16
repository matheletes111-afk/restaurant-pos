<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\RestaurantMaster;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PaymentHistoryController extends Controller
{
    /**
     * Display payment history for all restaurants (Admin)
     */
    public function index(Request $request)
    {
        // Reconcile only pending Razorpay payment #116 for now when viewing Payment History
        SubscriptionController::reconcilePendingPayments(null, 1, 116);

        $excludeDeletedRestaurants = function ($q) {
            $q->where(function ($inner) {
                $inner->whereHas('restaurant', function ($rq) {
                    $rq->whereNull('status')->orWhere('status', '!=', 'D');
                })->orWhereHas('subscription.restaurant_details', function ($rq) {
                    $rq->whereNull('status')->orWhere('status', '!=', 'D');
                });
            });
        };

        // Base query with relationships (excluding soft-deleted restaurants)
        $query = Payment::with(['subscription.restaurant_details.owner', 'subscription.plan', 'restaurant.owner', 'plan'])
            ->where($excludeDeletedRestaurants)
            ->orderBy('created_at', 'desc');
        
        // Apply filters
        if ($request->filled('restaurant_id')) {
            $query->whereHas('subscription', function($q) use ($request) {
                $q->where('user_id', $request->restaurant_id);
            });
        }
        
        if ($request->filled('status') && $request->status != 'all') {
            if ($request->status === 'captured' || $request->status === 'success') {
                $query->whereIn('status', ['captured', 'success']);
            } else {
                $query->where('status', $request->status);
            }
        }
        
        if ($request->filled('plan_id')) {
            $query->where('plan_id', $request->plan_id);
        }
        
        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }
        
        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }
        
        $payments = $query->paginate(15);
        
        // Get all restaurants for filter
        $restaurants = RestaurantMaster::where('status', 'A')->orderBy('name', 'asc')->get();
        
        // Get all plans for filter
        $plans = Plan::where('is_delete', 'N')->where('plan_status', 'A')->orderBy('name', 'asc')->get();
        
        // Statistics (excluding soft-deleted restaurants)
        $statsBase = Payment::query()->where($excludeDeletedRestaurants);
        $statistics = [
            'total_amount' => (clone $statsBase)->whereIn('status', ['captured', 'success'])->sum('amount') ?? 0,
            'total_payments' => (clone $statsBase)->count(),
            'successful_payments' => (clone $statsBase)->whereIn('status', ['captured', 'success'])->count(),
            'failed_payments' => (clone $statsBase)->where('status', 'failed')->count(),
            'pending_payments' => (clone $statsBase)->where('status', 'pending')->count(),
            'this_month_amount' => (clone $statsBase)->whereIn('status', ['captured', 'success'])
                ->whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
                ->sum('amount') ?? 0,
        ];
        
        $statuses = [
            'all' => 'All',
            'success' => 'Success',
            'pending' => 'Pending',
            'failed' => 'Failed',
        ];
        
        return view('admin.payment-history', compact('payments', 'restaurants', 'plans', 'statistics', 'statuses'));
    }
    
    /**
     * Show payment details
     */
    public function show($id)
    {
        $payment = Payment::with(['subscription.restaurant_details.owner', 'subscription.plan', 'restaurant.owner', 'plan'])
            ->findOrFail($id);
        
        // Get restaurant details from subscription or direct restaurant link
        $restaurant = null;
        if ($payment->subscription && $payment->subscription->restaurant_details) {
            $restaurant = $payment->subscription->restaurant_details;
        } elseif ($payment->restaurant) {
            $restaurant = $payment->restaurant;
        }
        
        return response()->json([
            'success' => true,
            'data' => $payment,
            'restaurant' => $restaurant
        ]);
    }
}