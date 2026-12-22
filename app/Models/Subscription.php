<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'plan_id',
        'payment_gateway',
        'razorpay_subscription_id',
        'razorpay_plan_id',
        'stripe_subscription_id',
        'stripe_customer_id',
        'stripe_price_id',
        'stripe_checkout_session_id',
        'status',
        'start_date',
        'end_date',
        'renewal_date',
        'auto_renew',
        'has_gst',
        'billing_company_name',
        'billing_company_details',
        'billing_gst_number',
        'refund_amount'
    ];

    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'renewal_date' => 'datetime',
        'auto_renew' => 'boolean',
        'has_gst' => 'boolean',
        'refund_amount' => 'decimal:2',
    ];

    
    public function restaurant_details()
    {
        return $this->hasOne('App\Models\RestaurantMaster','id','user_id');
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', ['active', 'completed'])->orderBy('id', 'desc');
    }
}