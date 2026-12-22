<?php

namespace App\Http\Controllers\EuUs;

use App\Http\Controllers\Controller;
use App\Mail\AdminEnquiryMail;
use App\Mail\CustomerEnquiryMail;
use App\Models\EuUsDemoLead;
use App\Models\Plan;
use App\Services\GeoIpRegionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class EuUsFrontendController extends Controller
{
    /**
     * Resolve the active URL prefix and target showing_plan regions.
     */
    private function resolveContext(Request $request): array
    {
        $segment = strtolower((string) $request->segment(1));

        if ($segment === 'eu') {
            return ['eu', ['EU']];
        }

        if ($segment === 'us') {
            return ['us', ['US']];
        }

        if ($segment === 'en') {
            return ['en', ['EU', 'US']];
        }

        return ['eu-us', ['EU', 'US']];
    }

    /**
     * Load active, non-deleted, non-bar default plans for the given regions.
     */
    private function getDefaultPlansForRegions(array $regions)
    {
        return Plan::whereIn('showing_plan', $regions)
            ->where(function ($q) {
                $q->where('is_default_plan', 'Y')
                  ->orWhere('is_default_free', 'Y')
                  ->orWhere('is_default_paid', 'Y');
            })
            ->where(function ($q) {
                $q->whereNull('bar_management_checkbox')
                  ->orWhere('bar_management_checkbox', '!=', 'Y');
            })
            ->where('plan_status', 'A')
            ->where('is_delete', 'N')
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'desc')
            ->get();
    }

    /**
     * Display the EU / US landing page.
     */
    public function index(Request $request)
    {
        [$routePrefix, $regions] = $this->resolveContext($request);
        $plans = $this->getDefaultPlansForRegions($regions);

        return view('eu_us.index', compact('plans', 'routePrefix'));
    }

    /**
     * Display the EU / US pricing page.
     */
    public function pricing(Request $request)
    {
        [$routePrefix, $regions] = $this->resolveContext($request);
        $plans = $this->getDefaultPlansForRegions($regions);

        return view('eu_us.pricing', compact('plans', 'routePrefix'));
    }

    /**
     * Display the EU / US book a demo / contact page.
     */
    public function bookDemo(Request $request)
    {
        [$routePrefix, $regions] = $this->resolveContext($request);
        $plans = $this->getDefaultPlansForRegions($regions);

        return view('eu_us.book_demo', compact('plans', 'routePrefix'));
    }

    /**
     * Store a US / EU demo enquiry in eu_us_demo_leads with region tracking.
     */
    public function submitDemo(Request $request, GeoIpRegionService $geoIpRegionService)
    {
        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'restaurant_name' => 'nullable|string|max:255',
            'phone_number' => 'nullable|string|max:30',
            'email_address' => 'nullable|email|max:255',
            'city' => 'nullable|string|max:255',
            'outlet_format' => 'nullable|string|max:255',
            'interested_plan' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:2000',
            'source' => 'nullable|string|max:255',
        ]);

        [$routePrefix] = $this->resolveContext($request);

        if ($routePrefix === 'us') {
            $region = 'US';
        } elseif ($routePrefix === 'eu') {
            $region = 'EU';
        } else {
            $resolvedPath = $geoIpRegionService->resolveRedirectPath($request);
            $region = $resolvedPath === '/us' ? 'US' : ($resolvedPath === '/eu' ? 'EU' : 'EU/US');
        }

        try {
            EuUsDemoLead::create([
                'region' => $region,
                'full_name' => $validated['full_name'],
                'restaurant_name' => $validated['restaurant_name'] ?? null,
                'phone_number' => $validated['phone_number'] ?? null,
                'email_address' => $validated['email_address'] ?? null,
                'city' => $validated['city'] ?? null,
                'outlet_format' => $validated['outlet_format'] ?? null,
                'interested_plan' => $validated['interested_plan'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'source' => $validated['source'] ?? strtoupper($routePrefix) . ' Website',
                'status' => 'Contacted',
            ]);

            if (!empty($validated['email_address'])) {
                try {
                    Mail::to($validated['email_address'])->send(new CustomerEnquiryMail($request->all()));
                } catch (\Exception $e) {
                    Log::error('Failed to send EU/US customer enquiry email: ' . $e->getMessage());
                }
            }

            $adminEmail = config('mail.admin_email');
            if ($adminEmail) {
                try {
                    Mail::to($adminEmail)->send(new AdminEnquiryMail(array_merge($request->all(), ['region' => $region])));
                } catch (\Exception $e) {
                    Log::error('Failed to send EU/US admin enquiry email: ' . $e->getMessage());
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
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
