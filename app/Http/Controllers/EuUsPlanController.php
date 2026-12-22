<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\PlanHistory;
use App\Services\StripePlanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class EuUsPlanController extends Controller
{
    private function viewMeta(): array
    {
        return [
            'isEuUsPlan' => true,
            'planRoutePrefix' => 'eu-us-plans',
            'planUrlBase' => url('admin/eu-us-plans'),
            'planPageTitle' => 'EU / US Plan Master',
            'planUpdateOrderRoute' => 'admin.eu-us-plans.update-order',
        ];
    }

    private function resolveCurrency(Request $request, string $showingPlan): string
    {
        $currency = strtoupper((string) $request->input('currency', ''));
        if (in_array($currency, ['EUR', 'USD', 'GBP'], true)) {
            return $currency;
        }
        return $showingPlan === 'US' ? 'USD' : 'EUR';
    }

    private function recordHistory(Plan $plan, string $status): void
    {
        $history = new PlanHistory();
        $history->plan_id = $plan->id;
        $history->plan_type = $plan->plan_type;
        $history->showing_plan = $plan->showing_plan;
        $history->payment_gateway = 'stripe';
        $history->name = $plan->name;
        $history->label_name = $plan->label_name;
        $history->cross_price = $plan->cross_price;
        $history->razorpay_plan_id = null;
        $history->stripe_product_id = $plan->stripe_product_id;
        $history->stripe_price_id = $plan->stripe_price_id;
        $history->status = $status;
        $history->price = $plan->price;
        $history->gst_percentage = $plan->gst_percentage;
        $history->taxable_amount = $plan->taxable_amount;
        $history->gst_amount = $plan->gst_amount;
        $history->country_id = $plan->country_id;
        $history->currency = $plan->currency;
        $history->billing_cycle = $plan->billing_cycle;
        $history->duration_days = $plan->duration_days;
        $history->description = $plan->description;
        $history->is_default_free = $plan->is_default_free;
        $history->is_default_paid = $plan->is_default_paid;
        $history->category_number = $plan->category_number;
        $history->total_number_of_dishes = $plan->total_number_of_dishes;
        $history->total_number_of_table = $plan->total_number_of_table;
        $history->inventory_checkbox = $plan->inventory_checkbox;
        $history->multi_outlet_checkbox = $plan->multi_outlet_checkbox;
        $history->report_management_checkbox = $plan->report_management_checkbox;
        $history->bar_management_checkbox = $plan->bar_management_checkbox;
        $history->hrm_management_checkbox = $plan->hrm_management_checkbox;
        $history->total_number_of_outlets = $plan->total_number_of_outlets;
        $history->max_staff_count = $plan->max_staff_count;
        $history->save();
    }

    public function index()
    {
        if (auth()->user()->role !== 'SA') {
            return redirect()->route('restaurant.plans');
        }

        $plans = Plan::where('is_delete', 'N')
            ->whereIn('showing_plan', ['EU', 'US'])
            ->orderByRaw("CASE WHEN is_default_plan = 'Y' AND plan_status = 'A' THEN 0 WHEN plan_status = 'A' THEN 1 ELSE 2 END")
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'desc')
            ->get();

        return view('admin.plans.index', array_merge(['plans' => $plans], $this->viewMeta()));
    }

    public function create()
    {
        return view('admin.plans.create', $this->viewMeta());
    }

    public function store(Request $request, StripePlanService $stripeService)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'showing_plan' => 'required|in:EU,US',
            'price' => 'required|numeric|min:0',
            'currency' => 'nullable|in:EUR,USD,GBP',
            'billing_cycle' => 'required|in:monthly,quarterly,half-yearly,yearly',
            'duration_days' => 'required|integer|min:1',
            'description' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $showingPlan = in_array($request->input('showing_plan'), ['EU', 'US'], true) ? $request->input('showing_plan') : 'EU';
        $currency = $this->resolveCurrency($request, $showingPlan);

        $duplicate = Plan::where('name', $request->name)
            ->where('showing_plan', $showingPlan)
            ->where('price', $request->price)
            ->where('currency', $currency)
            ->where('is_delete', 'N')
            ->where('duration_days', $request->duration_days)
            ->first();

        if ($duplicate) {
            return redirect()->back()
                ->with('error', 'This EU/US Plan Already Exists')
                ->withInput();
        }

        try {
            $stripeProductId = null;
            $stripePriceId = null;

            if ((float) $request->price > 0) {
                $stripeData = $stripeService->createProductAndPrice([
                    'name' => $request->name,
                    'description' => $request->description ?: ($request->name . ' (' . $showingPlan . ')'),
                    'price' => (float) $request->price,
                    'currency' => $currency,
                    'billing_cycle' => $request->billing_cycle,
                    'metadata' => [
                        'showing_plan' => $showingPlan,
                        'duration_days' => (string) $request->duration_days,
                        'billing_cycle' => (string) $request->billing_cycle,
                    ],
                ]);
                $stripeProductId = $stripeData['product_id'];
                $stripePriceId = $stripeData['price_id'];
            }

            $price = round((float) $request->price, 2);

            $plan = new Plan();
            $plan->name = $request->name;
            $plan->plan_type = 'INTERNATIONAL';
            $plan->showing_plan = $showingPlan;
            $plan->payment_gateway = 'stripe';
            $plan->price = $price;
            $plan->label_name = $request->label_name;
            $plan->cross_price = $request->cross_price;
            $plan->gst_percentage = 0.00;
            $plan->taxable_amount = $price;
            $plan->gst_amount = 0.00;
            $plan->country_id = $request->country_id;
            $plan->currency = $currency;
            $plan->billing_cycle = $request->billing_cycle;
            $plan->duration_days = (int) $request->duration_days;
            $plan->description = $request->description;
            $plan->is_default_free = $request->is_default_free ?? 'N';
            $plan->is_default_paid = $request->is_default_paid ?? 'N';
            $plan->razorpay_plan_id = null;
            $plan->stripe_product_id = $stripeProductId;
            $plan->stripe_price_id = $stripePriceId;
            $plan->category_number = $request->category_number ?? 0;
            $plan->total_number_of_dishes = $request->total_number_of_dishes ?? 0;
            $plan->total_number_of_table = $request->total_number_of_table ?? 0;
            $plan->inventory_checkbox = $request->inventory_checkbox ?? 'N';
            $plan->multi_outlet_checkbox = $request->multi_outlet_checkbox ?? 'N';
            $plan->report_management_checkbox = $request->report_management_checkbox ?? 'Y';
            $plan->bar_management_checkbox = $request->bar_management_checkbox ?? 'N';
            $plan->hrm_management_checkbox = ($request->input('hrm_management_checkbox', 'Y') === 'N') ? 'N' : 'Y';
            $plan->total_number_of_outlets = ($request->multi_outlet_checkbox === 'Y') ? (int) ($request->total_number_of_outlets ?? 1) : 1;
            $plan->max_staff_count = ($request->filled('max_staff_count') && (int) $request->max_staff_count > 0) ? (int) $request->max_staff_count : null;
            $plan->is_default_plan = $request->is_default_plan ?? 'N';
            $plan->is_delete = 'N';
            $plan->plan_status = 'A';
            $plan->save();

            $this->recordHistory($plan, 'C');

            return redirect()->route('eu-us-plans.index')
                ->with('success', 'EU/US Stripe Plan created successfully');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error creating EU/US plan: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function edit($id)
    {
        $plan = Plan::where('id', $id)
            ->where('is_delete', 'N')
            ->whereIn('showing_plan', ['EU', 'US'])
            ->firstOrFail();

        return view('admin.plans.edit', array_merge(['plan' => $plan], $this->viewMeta()));
    }

    public function update(Request $request, $id, StripePlanService $stripeService)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'showing_plan' => 'required|in:EU,US',
            'price' => 'required|numeric|min:0',
            'currency' => 'nullable|in:EUR,USD,GBP',
            'billing_cycle' => 'required|in:monthly,quarterly,half-yearly,yearly',
            'duration_days' => 'required|integer|min:1',
            'description' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $plan = Plan::where('id', $id)
            ->where('is_delete', 'N')
            ->whereIn('showing_plan', ['EU', 'US'])
            ->firstOrFail();

        $showingPlan = in_array($request->input('showing_plan'), ['EU', 'US'], true) ? $request->input('showing_plan') : $plan->showing_plan;
        $currency = $this->resolveCurrency($request, $showingPlan);
        $newPrice = round((float) $request->price, 2);

        try {
            $stripeProductId = $plan->stripe_product_id;
            $stripePriceId = $plan->stripe_price_id;

            $needsNewPrice = $newPrice > 0 && (
                empty($stripePriceId)
                || (float) $plan->price !== $newPrice
                || strtoupper((string) $plan->currency) !== $currency
                || $plan->billing_cycle !== $request->billing_cycle
                || $plan->name !== $request->name
            );

            if ($needsNewPrice) {
                $oldPriceId = $stripePriceId;
                $stripeData = $stripeService->createProductAndPrice([
                    'name' => $request->name,
                    'description' => $request->description ?: ($request->name . ' (' . $showingPlan . ')'),
                    'product_id' => $stripeProductId,
                    'price' => $newPrice,
                    'currency' => $currency,
                    'billing_cycle' => $request->billing_cycle,
                    'metadata' => [
                        'showing_plan' => $showingPlan,
                        'duration_days' => (string) $request->duration_days,
                        'billing_cycle' => (string) $request->billing_cycle,
                    ],
                ]);
                $stripeProductId = $stripeData['product_id'];
                $stripePriceId = $stripeData['price_id'];

                if ($oldPriceId && $oldPriceId !== $stripePriceId) {
                    $stripeService->archivePrice($oldPriceId);
                }
            } elseif ($newPrice <= 0) {
                if ($stripePriceId) {
                    $stripeService->archivePrice($stripePriceId);
                }
                $stripePriceId = null;
            }

            $plan->name = $request->name;
            $plan->plan_type = 'INTERNATIONAL';
            $plan->showing_plan = $showingPlan;
            $plan->payment_gateway = 'stripe';
            $plan->price = $newPrice;
            $plan->label_name = $request->label_name;
            $plan->cross_price = $request->cross_price;
            $plan->gst_percentage = 0.00;
            $plan->taxable_amount = $newPrice;
            $plan->gst_amount = 0.00;
            $plan->country_id = $request->country_id;
            $plan->currency = $currency;
            $plan->billing_cycle = $request->billing_cycle;
            $plan->duration_days = (int) $request->duration_days;
            $plan->description = $request->description;
            $plan->is_default_free = $request->is_default_free ?? 'N';
            $plan->is_default_paid = $request->is_default_paid ?? 'N';
            $plan->razorpay_plan_id = null;
            $plan->stripe_product_id = $stripeProductId;
            $plan->stripe_price_id = $stripePriceId;
            $plan->category_number = $request->category_number ?? 0;
            $plan->total_number_of_dishes = $request->total_number_of_dishes ?? 0;
            $plan->total_number_of_table = $request->total_number_of_table ?? 0;
            $plan->inventory_checkbox = $request->inventory_checkbox ?? 'N';
            $plan->multi_outlet_checkbox = $request->multi_outlet_checkbox ?? 'N';
            $plan->report_management_checkbox = $request->report_management_checkbox ?? 'Y';
            $plan->bar_management_checkbox = $request->bar_management_checkbox ?? 'N';
            $plan->hrm_management_checkbox = ($request->input('hrm_management_checkbox', 'Y') === 'N') ? 'N' : 'Y';
            $plan->total_number_of_outlets = ($request->multi_outlet_checkbox === 'Y') ? (int) ($request->total_number_of_outlets ?? 1) : 1;
            $plan->max_staff_count = ($request->filled('max_staff_count') && (int) $request->max_staff_count > 0) ? (int) $request->max_staff_count : null;
            $plan->save();

            $this->recordHistory($plan, 'U');

            return redirect()->route('eu-us-plans.index')
                ->with('success', 'EU/US Stripe Plan updated successfully');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error updating EU/US plan: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function destroy($id)
    {
        $plan = Plan::where('id', $id)
            ->where('is_delete', 'N')
            ->whereIn('showing_plan', ['EU', 'US'])
            ->firstOrFail();

        $plan->is_delete = 'Y';
        $plan->save();

        $this->recordHistory($plan, 'D');

        return redirect()->route('eu-us-plans.index')
            ->with('success', 'EU/US Plan deleted successfully');
    }

    public function history($id)
    {
        $histories = PlanHistory::where('plan_id', $id)
            ->orderBy('created_at', 'desc')
            ->get();

        return view('admin.plans.history', array_merge(['histories' => $histories], $this->viewMeta()));
    }

    public function toggleDefaultPlan($id)
    {
        try {
            $plan = Plan::where('id', $id)
                ->where('is_delete', 'N')
                ->whereIn('showing_plan', ['EU', 'US'])
                ->firstOrFail();

            if ($plan->plan_status !== 'A') {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot mark inactive plan as default. Please activate the plan first.',
                ], 400);
            }

            $plan->is_default_plan = ($plan->is_default_plan === 'Y') ? 'N' : 'Y';
            $plan->save();

            return response()->json([
                'success' => true,
                'message' => 'Default plan status updated successfully',
                'is_default_plan' => $plan->is_default_plan,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error updating default plan status: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function toggleStatus($id)
    {
        try {
            $plan = Plan::where('id', $id)
                ->where('is_delete', 'N')
                ->whereIn('showing_plan', ['EU', 'US'])
                ->firstOrFail();

            $newStatus = ($plan->plan_status === 'A') ? 'I' : 'A';
            if ($newStatus === 'I' && $plan->is_default_plan === 'Y') {
                $plan->is_default_plan = 'N';
            }

            $plan->plan_status = $newStatus;
            $plan->save();

            return response()->json([
                'success' => true,
                'message' => 'Plan status updated successfully',
                'plan_status' => $plan->plan_status,
                'is_default_plan' => $plan->is_default_plan,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error updating plan status: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function updateOrder(Request $request)
    {
        try {
            $order = $request->input('order', []);
            if (is_array($order) && count($order) > 0) {
                DB::beginTransaction();
                foreach ($order as $index => $planId) {
                    Plan::where('id', $planId)->update(['sort_order' => $index + 1]);
                }
                DB::commit();

                return response()->json(['success' => true, 'message' => 'Plan order updated successfully']);
            }

            return response()->json(['success' => false, 'message' => 'Invalid order data'], 400);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error updating order: ' . $e->getMessage(),
            ], 500);
        }
    }
}
