<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'subscription_id',
        'user_id',
        'plan_id',
        'payment_gateway',
        'razorpay_payment_id',
        'razorpay_order_id',
        'razorpay_signature',
        'stripe_payment_intent_id',
        'stripe_invoice_id',
        'stripe_checkout_session_id',
        'amount',
        'refund_amount',
        'currency',
        'status',
        'gst_percentage',
        'description',
        'payment_method',
        'razorpay_response',
        'stripe_response'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'refund_amount' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function restaurant()
    {
        return $this->belongsTo(RestaurantMaster::class, 'user_id');
    }

    public function subscription()
    {
        return $this->belongsTo(Subscription::class);
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }
}