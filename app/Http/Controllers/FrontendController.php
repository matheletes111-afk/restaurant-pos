<?php

namespace App\Http\Controllers;

use App\Services\GeoIpRegionService;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\RestaurantMaster;
use App\Models\DemoLead;
use App\Mail\CustomerEnquiryMail;
use App\Mail\AdminEnquiryMail;
use Illuminate\Support\Facades\Mail;
use Auth;

class FrontendController extends Controller
{
    public function index(Request $request, GeoIpRegionService $geoIpRegionService)
    {
        if ($redirectPath = $geoIpRegionService->resolveRedirectPath($request)) {
            return redirect($redirectPath);
        }
        $defaultPlans = \App\Models\Plan::where(function($q) {
                $q->where('is_default_plan', 'Y')
                  ->orWhere('is_default_free', 'Y')
                  ->orWhere('is_default_paid', 'Y');
            })
            ->where('showing_plan', 'IND')
            ->where(function($q) {
                $q->whereNull('bar_management_checkbox')
                  ->orWhere('bar_management_checkbox', '!=', 'Y');
            })
            ->where('plan_status', 'A')
            ->where('is_delete', 'N')
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'desc')
            ->get();
            
        if ($defaultPlans->isEmpty()) {
            $defaultPlans = \App\Models\Plan::where(function($q) {
                    $q->whereNull('bar_management_checkbox')
                      ->orWhere('bar_management_checkbox', '!=', 'Y');
                })
                ->where('showing_plan', 'IND')
                ->where('plan_status', 'A')
                ->where('is_delete', 'N')
                ->orderBy('sort_order', 'asc')
                ->orderBy('id', 'desc')
                ->get();
        }
            
        return view('eu_us.index', ['plans' => $defaultPlans, 'routePrefix' => '']);
    }

    public function pricing()
    {
        $plans = \App\Models\Plan::where(function($q) {
                $q->where('is_default_plan', 'Y')
                  ->orWhere('is_default_free', 'Y')
                  ->orWhere('is_default_paid', 'Y');
            })
            ->where('showing_plan', 'IND')
            ->where(function($q) {
                $q->whereNull('bar_management_checkbox')
                  ->orWhere('bar_management_checkbox', '!=', 'Y');
            })
            ->where('plan_status', 'A')
            ->where('is_delete', 'N')
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'desc')
            ->get();

        if ($plans->isEmpty()) {
            $plans = \App\Models\Plan::where(function($q) {
                    $q->whereNull('bar_management_checkbox')
                      ->orWhere('bar_management_checkbox', '!=', 'Y');
                })
                ->where('showing_plan', 'IND')
                ->where('plan_status', 'A')
                ->where('is_delete', 'N')
                ->orderBy('sort_order', 'asc')
                ->orderBy('id', 'desc')
                ->get();
        }

        return view('eu_us.pricing', ['plans' => $plans, 'routePrefix' => '']);
    }

    public function bookDemoPage()
    {
        $plans = $this->getIndDefaultPlans();
        return view('eu_us.book_demo', ['plans' => $plans, 'routePrefix' => '']);
    }

    private function getIndDefaultPlans()
    {
        $plans = \App\Models\Plan::where(function($q) {
                $q->where('is_default_plan', 'Y')
                  ->orWhere('is_default_free', 'Y')
                  ->orWhere('is_default_paid', 'Y');
            })
            ->where('showing_plan', 'IND')
            ->where(function($q) {
                $q->whereNull('bar_management_checkbox')
                  ->orWhere('bar_management_checkbox', '!=', 'Y');
            })
            ->where('plan_status', 'A')
            ->where('is_delete', 'N')
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'desc')
            ->get();

        if ($plans->isEmpty()) {
            $plans = \App\Models\Plan::where(function($q) {
                    $q->whereNull('bar_management_checkbox')
                      ->orWhere('bar_management_checkbox', '!=', 'Y');
                })
                ->where('showing_plan', 'IND')
                ->where('plan_status', 'A')
                ->where('is_delete', 'N')
                ->orderBy('sort_order', 'asc')
                ->orderBy('id', 'desc')
                ->get();
        }

        return $plans;
    }

    public function bar()
    {
        $defaultPlans = \App\Models\Plan::where('bar_management_checkbox', 'Y')
            ->where('showing_plan', 'IND')
            ->where(function($q) {
                $q->where('is_default_plan', 'Y')
                  ->orWhere('is_default_free', 'Y')
                  ->orWhere('is_default_paid', 'Y');
            })
            ->where('plan_status', 'A')
            ->where('is_delete', 'N')
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'desc')
            ->get();

        if ($defaultPlans->isEmpty()) {
            $defaultPlans = \App\Models\Plan::where('bar_management_checkbox', 'Y')
                ->where('showing_plan', 'IND')
                ->where('plan_status', 'A')
                ->where('is_delete', 'N')
                ->orderBy('sort_order', 'asc')
                ->orderBy('id', 'desc')
                ->get();
        }

        return view('bar_welcome', compact('defaultPlans'));
    }

    public function terms()
    {
        return view('terms');
    }

    public function privacy()
    {
        return view('privacy');
    }

    public function about()
    {
        return view('about');
    }

    public function sitemap()
    {
        $staticPages = [
            ['loc' => url('/'), 'changefreq' => 'weekly', 'priority' => '1.0'],
            ['loc' => url('/bar'), 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['loc' => url('/about-us'), 'changefreq' => 'monthly', 'priority' => '0.6'],
            ['loc' => url('/blog'), 'changefreq' => 'weekly', 'priority' => '0.7'],
            ['loc' => url('/terms-and-conditions'), 'changefreq' => 'yearly', 'priority' => '0.3'],
            ['loc' => url('/privacy-policy'), 'changefreq' => 'yearly', 'priority' => '0.3'],
        ];

        $posts = \App\Models\BlogPost::published()->orderByDesc('published_at')->get();

        $xml = response()->view('sitemap', compact('staticPages', 'posts'))->header('Content-Type', 'text/xml');

        return $xml;
    }

    public function create()
    {
        if (Auth::check()) {
            $user = Auth::user();
            if ($user && method_exists($user, 'getDashboardRedirectUrl')) {
                return redirect($user->getDashboardRedirectUrl());
            }
            return redirect()->route('dashboard');
        }

        return view('register_restaurant');
    }

    public function store(Request $request)
{
    $request->validate([
        'restaurant_name' => 'required',
        'name' => 'required',
        'email' => 'required|email|unique:users,email',
        'phone' => 'required',
        'address' => 'required',
        'pincode' => 'required',
        'password' => 'required|min:6',
    ]);

    // 1. Create Owner User
    $user = new User();
    $user->name = $request->name;
    $user->email = $request->email;
    $user->phone = $request->phone;
    $user->password = \Hash::make($request->password);
    $user->role = 'RES';
    $user->role_type = 'ADMIN';
    $user->status = 'A';
    $user->save();

    // 2. Create Restaurant
    $restaurant = new RestaurantMaster();
    $restaurant->name = $request->restaurant_name;
    $restaurant->address = $request->address;
    $restaurant->pincode = $request->pincode;
    $restaurant->owner_id = $user->id;
    $restaurant->status = 'A';
    $restaurant->created_by = $user->id;
    $restaurant->save();

    // 3. Update user with restaurant ID
    User::where('id', $user->id)->update(['restaurant_id' => $restaurant->id]);

    // 4. Auto login the user
    Auth::login($user);

    // 5. Redirect to plan selection page
    return redirect()->route('select.plan.page')->with('success', 'Registration successful! Please choose a plan.');
}

    public function bookDemo(Request $request)
    {
        $request->validate([
            'full_name' => 'required|string|max:255',
            'restaurant_name' => 'nullable|string|max:255',
            'phone_number' => 'nullable|string|max:20',
            'email_address' => 'nullable|email|max:255',
            'city' => 'nullable|string|max:255',
            'outlet_format' => 'nullable|string|max:255',
            'interested_plan' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:2000',
            'source' => 'nullable|string|max:255',
        ]);

        try {
            $noteParts = array_filter([
                $request->city ? 'City: ' . $request->city : null,
                $request->outlet_format ? 'Outlet: ' . $request->outlet_format : null,
                $request->interested_plan ? 'Plan: ' . $request->interested_plan : null,
                $request->notes ?: null,
            ]);

            DemoLead::create([
                'full_name' => $request->full_name,
                'restaurant_name' => $request->restaurant_name,
                'phone_number' => $request->phone_number,
                'email_address' => $request->email_address ?? '',
                'source' => $request->source ?: ($request->city ? 'Website (' . $request->city . ')' : 'India Website'),
                'followup_notes' => !empty($noteParts) ? implode(' | ', $noteParts) : null,
                'status' => 'Contacted',
            ]);

            // Send email to customer thanking them for enquiry
            if (!empty($request->email_address)) {
                try {
                    Mail::to($request->email_address)->send(new CustomerEnquiryMail($request->all()));
                } catch (\Exception $e) {
                    \Log::error('Failed to send customer enquiry email: ' . $e->getMessage());
                }
            }

            // Send email to admin notifying about the enquiry
            $adminEmail = config('mail.admin_email');
            if ($adminEmail) {
                try {
                    Mail::to($adminEmail)->send(new AdminEnquiryMail($request->all()));
                } catch (\Exception $e) {
                    \Log::error('Failed to send admin enquiry email: ' . $e->getMessage());
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Thank you! Your demo request has been submitted successfully. We will reach out to you shortly.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Something went wrong. Please try again later.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
