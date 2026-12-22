<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Plan extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'plan_parent_id',
        'name',
        'plan_type',
        'showing_plan',
        'payment_gateway',
        'price',
        'label_name',
        'cross_price',
        'gst_percentage',
        'taxable_amount',
        'gst_amount',
        'country_id',
        'currency',
        'billing_cycle',
        'duration_days',
        'description',
        'category_number',
        'total_number_of_dishes',
        'total_number_of_table',
        'inventory_checkbox',
        'multi_outlet_checkbox',
        'report_management_checkbox',
        'bar_management_checkbox',
        'hrm_management_checkbox',
        'total_number_of_outlets',
        'max_staff_count',
        'is_default_free',
        'is_default_paid',
        'is_default_plan',
        'razorpay_plan_id',
        'stripe_product_id',
        'stripe_price_id',
        'is_delete',
        'end_date',
        'plan_status',
        'sort_order'
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'gst_percentage' => 'decimal:2',
        'taxable_amount' => 'decimal:2',
        'gst_amount' => 'decimal:2',
        'end_date' => 'datetime',
        'total_number_of_outlets' => 'integer',
        'max_staff_count' => 'integer',
    ];

    public function isInternational(): bool
    {
        return ($this->plan_type === 'INTERNATIONAL');
    }

    public function isMultiOutletEnabled(): bool
    {
        return ($this->multi_outlet_checkbox === 'Y');
    }

    public function isReportManagementEnabled(): bool
    {
        return ($this->report_management_checkbox !== 'N');
    }

    public function isBarManagementEnabled(): bool
    {
        return ($this->bar_management_checkbox === 'Y');
    }

    public function isHrmEnabled(): bool
    {
        return ($this->hrm_management_checkbox !== 'N');
    }

    public function getMaxStaffCount(): ?int
    {
        if ($this->max_staff_count === null || (int) $this->max_staff_count <= 0) {
            return null;
        }

        return (int) $this->max_staff_count;
    }

    public function getMaxOutlets(): int
    {
        return (int) ($this->total_number_of_outlets ?? 1);
    }

    public function parent()
    {
        return $this->belongsTo(Plan::class, 'plan_parent_id');
    }

    public function children()
    {
        return $this->hasMany(Plan::class, 'plan_parent_id');
    }

    public function planHistories()
    {
        return $this->hasMany(PlanHistory::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }
}
