<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'role_type',
        'restaurant_id',
        'phone',
        'address',
        'status',
        'permissions',
        'fcm_token',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'permissions' => 'array',
    ];

    public function restaurant()
    {
        return $this->hasOne('App\Models\RestaurantMaster','id','restaurant_id');
    }

    public function salary()
    {
        return $this->hasOne(StaffSalary::class, 'user_id');
    }

    public function leavePolicies()
    {
        return $this->hasMany(StaffLeavePolicy::class, 'user_id');
    }

    public function documents()
    {
        return $this->hasMany(StaffDocument::class, 'user_id');
    }

    public function attendances()
    {
        return $this->hasMany(StaffAttendance::class, 'user_id');
    }

    public function leaves()
    {
        return $this->hasMany(StaffLeave::class, 'user_id');
    }

    public function extras()
    {
        return $this->hasMany(StaffExtra::class, 'user_id');
    }

    public function payrolls()
    {
        return $this->hasMany(StaffPayroll::class, 'user_id');
    }

    public function salaryPayments()
    {
        return $this->hasMany(StaffSalaryPayment::class, 'user_id');
    }

    public function hasPermission($menuKey, $action = 'view')
    {
        // Restaurant ADMIN and Super Admin have all access by default
        if ($this->role !== 'RES' || $this->role_type === 'ADMIN') {
            return true;
        }

        $perms = $this->permissions;
        if (!is_array($perms)) {
            return false;
        }

        // Automatic inheritance: Users with order_master permission automatically get rapid_bill access
        if ($menuKey === 'rapid_bill' && (in_array('order_master', $perms) || in_array('order_master.' . $action, $perms) || in_array('order_master.view', $perms))) {
            return true;
        }

        // Automatic inheritance: Users with menu_master permission automatically get bar_management access
        if ($menuKey === 'bar_management' && (in_array('bar_management', $perms) || in_array('menu_master', $perms) || in_array('bar_management.' . $action, $perms) || in_array('menu_master.' . $action, $perms))) {
            return true;
        }

        // Support legacy permission where full module key is stored (meaning full access)
        if (in_array($menuKey, $perms)) {
            return true;
        }

        // Support granular permission check
        return in_array($menuKey . '.' . $action, $perms);
    }

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [];
    }

    public function isOwner(): bool
    {
        return ($this->role === 'RES' && $this->role_type === 'ADMIN');
    }

    public function isStaff(): bool
    {
        return ($this->role === 'RES' && $this->role_type !== 'ADMIN');
    }

    public function hasAnyPermission(): bool
    {
        if ($this->role !== 'RES' || $this->role_type === 'ADMIN') {
            return true;
        }

        $perms = $this->permissions;
        if (!is_array($perms) || empty($perms)) {
            return false;
        }

        return count($perms) > 0;
    }

    public function getSubscriptionRestaurantId(): ?int
    {
        if (empty($this->restaurant_id)) {
            return null;
        }
        $rest = $this->restaurant;
        if (!$rest) {
            $rest = \App\Models\RestaurantMaster::find($this->restaurant_id);
        }
        if ($rest && !empty($rest->parent_id)) {
            return (int) $rest->parent_id;
        }
        return (int) $this->restaurant_id;
    }

    public function getMainRestaurant()
    {
        if (empty($this->restaurant_id)) {
            return null;
        }
        $rest = $this->restaurant ?: \App\Models\RestaurantMaster::find($this->restaurant_id);
        if (!$rest) {
            return null;
        }
        return $rest->getMainRestaurant();
    }

    public function getAvailableOutlets()
    {
        $mainRest = $this->getMainRestaurant();
        if ($mainRest && ($this->isOwner() || $this->hasPermission('master_report'))) {
            // Return main restaurant plus all non-deleted outlets
            $outlets = \App\Models\RestaurantMaster::where('parent_id', $mainRest->id)
                ->where('status', '!=', 'D')
                ->orderBy('id', 'asc')
                ->get();

            return collect([$mainRest])->merge($outlets);
        }

        if (!$this->isOwner()) {
            return collect([$this->restaurant ?: \App\Models\RestaurantMaster::find($this->restaurant_id)])->filter();
        }

        if (!$mainRest) {
            return collect();
        }

        // Return main restaurant plus all non-deleted outlets
        $outlets = \App\Models\RestaurantMaster::where('parent_id', $mainRest->id)
            ->where('status', '!=', 'D')
            ->orderBy('id', 'asc')
            ->get();

        return collect([$mainRest])->merge($outlets);
    }

    public function hasBarAccess(): bool
    {
        if ($this->role === 'SA') {
            return true;
        }

        $subRestId = $this->getSubscriptionRestaurantId();
        if (!$subRestId) {
            return false;
        }

        $activeSub = \App\Models\Subscription::where('user_id', $subRestId)
            ->whereIn('status', ['active', 'completed'])
            ->with('plan')
            ->latest('id')
            ->first();

        if ($activeSub && $activeSub->plan) {
            return ($activeSub->plan->bar_management_checkbox === 'Y');
        }

        return false;
    }

    public function hasMultiOutletAccess(): bool
    {
        $subRestId = $this->getSubscriptionRestaurantId();
        if (!$subRestId) {
            return false;
        }

        $activeSub = \App\Models\Subscription::where('user_id', $subRestId)
            ->whereIn('status', ['active', 'completed'])
            ->with('plan')
            ->latest('id')
            ->first();

        if ($activeSub && $activeSub->plan) {
            return ($activeSub->plan->multi_outlet_checkbox === 'Y');
        }

        return false;
    }

    public function getActivePlan(): ?\App\Models\Plan
    {
        $subRestId = $this->getSubscriptionRestaurantId();
        if (!$subRestId) {
            return null;
        }

        $activeSub = \App\Models\Subscription::where('user_id', $subRestId)
            ->where(function ($query) {
                $query->where('status', 'active')
                      ->orWhere(function ($q) {
                          $q->where('status', 'completed')
                            ->whereDate('end_date', '>=', now());
                      });
            })
            ->with('plan')
            ->latest('id')
            ->first();

        return $activeSub ? $activeSub->plan : null;
    }

    public function hasHrmAccess(): bool
    {
        if ($this->role === 'SA') {
            return true;
        }

        $plan = $this->getActivePlan();
        if (!$plan) {
            return true;
        }

        return ($plan->hrm_management_checkbox ?? 'Y') !== 'N';
    }

    public function getMaxStaffCount(): ?int
    {
        if ($this->role === 'SA') {
            return null;
        }

        $plan = $this->getActivePlan();
        if (!$plan || $plan->max_staff_count === null || (int) $plan->max_staff_count <= 0) {
            return null;
        }

        return (int) $plan->max_staff_count;
    }

    /**
     * Get the appropriate dashboard/destination URL based on user role and subscription status.
     *
     * @return string
     */
    public function getDashboardRedirectUrl()
    {
        if ($this->role === 'SA') {
            return route('admin.dashboard');
        }

        if ($this->role === 'FSO') {
            return route('franchise.dashboard');
        }

        $subRestaurantId = $this->getSubscriptionRestaurantId();
        if (!empty($subRestaurantId)) {
            $active = \Illuminate\Support\Facades\DB::table('subscriptions')
                ->where('user_id', $subRestaurantId)
                ->where(function ($query) {
                    $query->where('status', 'active')
                          ->orWhere(function ($q) {
                              $q->where('status', 'completed')
                                ->whereDate('end_date', '>=', now());
                          });
                })
                ->latest('id')
                ->first();

            if (!$active) {
                return route('select.plan.page');
            }
        }

        return route('dashboard');
    }

    public function franchiseRestaurants()
    {
        return $this->belongsToMany(
            \App\Models\RestaurantMaster::class,
            'franchise_restaurant_mappings',
            'user_id',
            'restaurant_id'
        )->withTimestamps();
    }

    public function franchiseMappings()
    {
        return $this->hasMany(\App\Models\FranchiseRestaurantMapping::class, 'user_id');
    }

    public function fcmTokens()
    {
        return $this->hasMany(\App\Models\UserFcmToken::class);
    }
}
