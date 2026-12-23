<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\TableManage;
use App\Models\Category;
use App\Models\User;
use App\Models\SubCategory;
use App\Models\OrderToPayment;
use App\Models\OrderManage;
use App\Models\OrderItems;
use App\Models\RestaurantMaster;
use App\Models\DishAddon;
use App\Models\TableReservation;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Services\CashDrawerService;

class OrderManagementController extends Controller
{
    /**
     * Display order management dashboard
     */
    public function index()
    {
        $restaurantId = auth()->user()->restaurant_id;

        $data['data'] = TableManage::where('restaurant_id', $restaurantId)
            ->where('status', 'A')
            ->with([
                'category',
                'activeOrders' => function($q) {
                    $q->orderBy('created_at', 'desc');
                }
            ])
            ->get();

        $data['activeDeliveryOrders'] = OrderManage::where('restaurant_id', $restaurantId)
            ->where(function ($q) {
                $q->where('order_type', 'DELIVERY')
                  ->orWhereNotNull('delivery_address');
            })
            ->where(function ($q) {
                $q->whereNull('order_complete')
                  ->orWhere('order_complete', '!=', 'DONE');
            })
            ->whereNotIn('order_status', ['CANCELLED', 'REJECTED', 'COMPLETED'])
            ->orderBy('created_at', 'desc')
            ->get();

        $upcomingReservations = [];
        foreach ($data['data'] as $tbl) {
            $warnRes = TableReservation::getUpcomingWarningForTable((int) $tbl->id, (int) $restaurantId);
            if ($warnRes) {
                $upcomingReservations[$tbl->id] = [
                    'id' => $warnRes->id,
                    'customer_name' => $warnRes->customer_name,
                    'time' => $warnRes->formatted_time,
                ];
            }
        }
        $data['upcomingReservations'] = $upcomingReservations;

        return view('order.index', $data);
    }

    // In OrderManagementController.php - create() method
    public function create($table_id = null, Request $request = null)
    {
        $request = $request ?: request();
        $data = [];
        $data['takeaway'] = false;
        $data['table'] = null;
        $data['prefill_customer_name'] = '';
        $data['prefill_customer_phone'] = '';
        $data['reservation_id'] = null;

        if ($request->filled('reservation_id')) {
            $res = TableReservation::where('id', (int) $request->input('reservation_id'))
                ->where('restaurant_id', auth()->user()->restaurant_id)
                ->first();
            if ($res) {
                $data['prefill_customer_name'] = $res->customer_name;
                $data['prefill_customer_phone'] = $res->customer_phone;
                $data['reservation_id'] = $res->id;
            }
        }

        if ($table_id === 'TAKEAWAY') {
            $data['takeaway'] = true;
        } elseif ($table_id) {
            $data['table'] = TableManage::find($table_id);

            if ($data['table'] && $data['table']->restaurant_id != auth()->user()->restaurant_id) {
                return redirect()->back()->with('error', 'Unauthorized Access');
            }

        }

        // Get restaurant GST info
        $restaurant = RestaurantMaster::find(auth()->user()->restaurant_id);
        $data['restaurant_gstin'] = $restaurant->gstin ?? null;
        $data['restaurant_gst_percentage'] = $restaurant->gst_percentage ?? 0;
        $data['is_gst_registered'] = !empty($restaurant->gstin);
        $data['is_round_off_enabled'] = $restaurant ? $restaurant->isRoundOffEnabled() : true;
        
        // Get all active restaurant addons
        $data['restaurant_addons'] = DishAddon::where('restaurant_id', auth()->user()->restaurant_id)
            ->where('status', '!=', 'D')
            ->orderBy('name', 'asc')
            ->get();

        $restaurantId = auth()->user()->restaurant_id;

        // Food Categories (only food dishes, non-bar)
        $data['categories'] = Category::where('restaurant_id', $restaurantId)
            ->where(function($q) {
                $q->whereNull('category_type')->orWhere('category_type', '!=', 'BAR');
            })
            ->where('status', '!=', 'D')
            ->with(['subcategories' => function($query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId)
                    ->where('status', '!=', 'D')
                    ->where('food_type', '!=', 'BAR')
                    ->with('addons');
            }])
            ->get();

        $isBarEnabled = auth()->check() ? auth()->user()->hasBarAccess() : false;
        $data['isBarEnabled'] = $isBarEnabled;

        if ($isBarEnabled) {
            // Bar Categories (Only Available items)
            $data['bar_categories'] = Category::where('restaurant_id', $restaurantId)
                ->where('category_type', 'BAR')
                ->where('status', '!=', 'D')
                ->with(['subcategories' => function($query) use ($restaurantId) {
                    $query->where('restaurant_id', $restaurantId)
                        ->where('status', 'A')
                        ->with(['brand', 'variations' => function($vq) {
                            $vq->where('status', '!=', 'D')->orderBy('ml', 'asc');
                        }]);
                }])
                ->get();

            // Bar Items (only available liquor products with variations and brand info)
            $data['bar_items'] = SubCategory::where('restaurant_id', $restaurantId)
                ->where('status', 'A')
                ->where(function($q) {
                    $q->where('food_type', 'BAR')
                      ->orWhereHas('category', function($cq) {
                          $cq->where('category_type', 'BAR');
                      });
                })
                ->with(['brand', 'category', 'variations' => function($vq) {
                    $vq->where('status', '!=', 'D')->orderBy('ml', 'asc');
                }])
                ->get();
        } else {
            $data['bar_categories'] = collect();
            $data['bar_items'] = collect();
        }
        
        $data['payment_methods'] = ['Cash', 'UPI', 'Card'];

        return view('order.create', $data);
    }

    /**
     * Show edit order form
     */
    public function edit($order_id)
    {
        $order = OrderManage::with('orderItems.subcategory.addons')->findOrFail($order_id);
        
        if (@$order->restaurant_id != auth()->user()->restaurant_id) {
            return redirect()->back()->with('error', 'Unauthorized Access');
        }
        
        // Get restaurant GST info
        $restaurant = RestaurantMaster::find(auth()->user()->restaurant_id);
        $restaurant_gstin = $restaurant->gstin ?? null;
        $restaurant_gst_percentage = $restaurant->gst_percentage ?? 0;
        $is_gst_registered = !empty($restaurant_gstin);

        // Calculate totals with discount first then GST
        $originalSubtotal = 0;
        $totalTaxable = 0;
        $totalGst = 0;
        $totalCgst = 0;
        $totalSgst = 0;
        $totalIgst = 0;
        
        $totalVat = 0;
        
        $calcItems = [];
        foreach ($order->orderItems as $item) {
            // Get item discount percentage (from database if exists, otherwise 0)
            $itemDiscount = $item->item_discount_percentage ?? 0;
            $discountedPrice = $item->discounted_price ?? ($item->price - ($item->price * $itemDiscount / 100));
            $addonsCost = 0;
            if (!empty($item->addons_list) && is_array($item->addons_list)) {
                foreach ($item->addons_list as $a) {
                    $addonsCost += (floatval($a['price'] ?? 0) * intval($a['qty'] ?? $a['quantity'] ?? 1));
                }
            }
            $isAddonItem = empty($item->subcategory_id);
            $taxableAmount = $item->taxable_amount ?? ($isAddonItem ? ($discountedPrice * $item->quantity) : (($discountedPrice * $item->quantity) + $addonsCost));
            
            $vatRate = floatval($item->vat_rate ?? 0);
            $vatAmount = floatval($item->vat_amount ?? (($taxableAmount * $vatRate) / 100));

            $calcItems[] = [
                'original_price' => floatval($item->price),
                'quantity' => intval($item->quantity),
                'addons_cost' => $addonsCost,
                'taxable_amount' => $taxableAmount,
                'vat_rate' => $vatRate,
                'vat_amount' => $vatAmount,
            ];
        }

        // Apply order level discount on taxable amount before GST/VAT
        $orderDiscountType = strtoupper(trim($order->discount_type ?? 'FIXED'));
        $orderDiscountValue = $orderDiscountType === 'PERCENT'
            ? floatval($order->discount_percentage ?? 0)
            : floatval($order->discount ?? 0);

        $isRoundOffEnabled = $restaurant ? $restaurant->isRoundOffEnabled() : true;
        $data['is_round_off_enabled'] = $isRoundOffEnabled;

        $totals = $this->calculateOrderTotals(
            $calcItems,
            $orderDiscountValue,
            $orderDiscountType,
            $is_gst_registered,
            $restaurant_gst_percentage,
            $isRoundOffEnabled
        );

        $originalSubtotal = $totals['original_subtotal'];
        $totalTaxable = $totals['total_taxable'];
        $totalGst = $totals['total_gst'];
        $totalCgst = $totals['total_cgst'];
        $totalSgst = $totals['total_sgst'];
        $totalIgst = $totals['total_igst'];
        $totalVat = $totals['total_vat'];
        $discountAmount = $totals['order_discount_amount'];
        $discountPercent = $totals['order_discount_percentage'];
        $grandTotal = $totals['grand_total'];
        $finalTotal = $totals['final_total'];
        $roundOff = $totals['round_off'];

        // Get all payments for this order
        $payments = OrderToPayment::where('order_id', $order_id)
            ->orderBy('created_at', 'desc')
            ->get();
        $totalPaid = (float)$payments->sum('amount');
        $balanceDue = max(0, $finalTotal - $totalPaid);

        $data['order'] = $order;
        $data['table'] = $order->table_id ? TableManage::find($order->table_id) : null;
        $data['payments'] = $payments;
        $data['total_paid'] = $totalPaid;
        $data['balance_due'] = $balanceDue;
        
        // Get all active restaurant addons
        $data['restaurant_addons'] = DishAddon::where('restaurant_id', auth()->user()->restaurant_id)
            ->where('status', '!=', 'D')
            ->orderBy('name', 'asc')
            ->get();

        $restaurantId = auth()->user()->restaurant_id;

        // Food Categories (only food dishes, non-bar)
        $data['categories'] = Category::where('restaurant_id', $restaurantId)
            ->where(function($q) {
                $q->whereNull('category_type')->orWhere('category_type', '!=', 'BAR');
            })
            ->where('status', '!=', 'D')
            ->with(['subcategories' => function($query) use ($restaurantId) {
                $query->where('restaurant_id', $restaurantId)
                    ->where('status', '!=', 'D')
                    ->where('food_type', '!=', 'BAR')
                    ->with('addons');
            }])
            ->get();

        $isBarEnabled = auth()->check() ? auth()->user()->hasBarAccess() : false;
        $data['isBarEnabled'] = $isBarEnabled;

        if ($isBarEnabled) {
            // Bar Categories (Only Available items)
            $data['bar_categories'] = Category::where('restaurant_id', $restaurantId)
                ->where('category_type', 'BAR')
                ->where('status', '!=', 'D')
                ->with(['subcategories' => function($query) use ($restaurantId) {
                    $query->where('restaurant_id', $restaurantId)
                        ->where('status', 'A')
                        ->with(['brand', 'variations' => function($vq) {
                            $vq->where('status', '!=', 'D')->orderBy('ml', 'asc');
                        }]);
                }])
                ->get();

            // Bar Items (only available liquor products with variations and brand info)
            $data['bar_items'] = SubCategory::where('restaurant_id', $restaurantId)
                ->where('status', 'A')
                ->where(function($q) {
                    $q->where('food_type', 'BAR')
                      ->orWhereHas('category', function($cq) {
                          $cq->where('category_type', 'BAR');
                      });
                })
                ->with(['brand', 'category', 'variations' => function($vq) {
                    $vq->where('status', '!=', 'D')->orderBy('ml', 'asc');
                }])
                ->get();
        } else {
            $data['bar_categories'] = collect();
            $data['bar_items'] = collect();
        }
        
        $data['payment_methods'] = ['CASH', 'CARD', 'UPI'];
        $data['original_subtotal'] = $originalSubtotal;
        $data['total_taxable'] = $totalTaxable;
        $data['total_gst'] = $totalGst;
        $data['total_cgst'] = $totalCgst;
        $data['total_sgst'] = $totalSgst;
        $data['total_igst'] = $totalIgst;
        $data['total_vat'] = $totalVat;
        $data['discount_type'] = $orderDiscountType;
        $data['discount_percent'] = $discountPercent;
        $data['discount_amount'] = $discountAmount;
        $data['grand_total'] = $grandTotal;
        $data['final_total'] = $finalTotal;
        $data['round_off'] = $roundOff;
        $data['restaurant_gstin'] = $restaurant_gstin;
        $data['restaurant_gst_percentage'] = $restaurant_gst_percentage;
        $data['is_gst_registered'] = $is_gst_registered;
        
        return view('order.edit', $data);
    }

    /**
     * Calculate GST or VAT for a single item
     * Formula: Apply discount first, then calculate GST/VAT on discounted price
     * In India, alcoholic liquor for human consumption is exempt from GST and taxed under State VAT.
     */
    private function calculateItemGST($originalPrice, $quantity, $itemDiscountPercent = 0, $restaurantGstPercentage = 0, $isGstRegistered = false, $addonsCost = 0, $isAddonItem = false, $vatRate = 0)
    {
        // Step 1: Apply item discount to get discounted price per item
        $discountedPrice = $originalPrice - ($originalPrice * $itemDiscountPercent / 100);
        
        // Step 2: Calculate taxable amount (dish discounted price × quantity + addons cost)
        $taxableAmount = $isAddonItem ? ($discountedPrice * $quantity) : (($discountedPrice * $quantity) + $addonsCost);
        
        $vatRate = floatval($vatRate);
        $vatAmount = 0;

        // Step 3: Calculate GST or VAT
        if ($vatRate > 0) {
            $gstRate = 0;
            $gstAmount = 0;
            $cgstAmount = 0;
            $sgstAmount = 0;
            $igstAmount = 0;
            $vatAmount = ($taxableAmount * $vatRate) / 100;
            $totalAmount = $taxableAmount + $vatAmount;
        } else {
            $gstRate = $isGstRegistered ? $restaurantGstPercentage : 0;
            $gstAmount = ($taxableAmount * $gstRate) / 100;
            $halfGstRate = $gstRate / 2;
            $cgstAmount = ($taxableAmount * $halfGstRate) / 100;
            $sgstAmount = ($taxableAmount * $halfGstRate) / 100;
            $igstAmount = 0;
            $totalAmount = $taxableAmount + $gstAmount;
        }
        
        return [
            'original_price' => $originalPrice,
            'quantity' => $quantity,
            'discounted_price' => $discountedPrice,
            'item_discount_percentage' => $itemDiscountPercent,
            'taxable_amount' => $taxableAmount,
            'vat_rate' => $vatRate,
            'vat_amount' => $vatAmount,
            'gst_rate' => $gstRate,
            'gst_amount' => $gstAmount,
            'cgst_amount' => $cgstAmount,
            'sgst_amount' => $sgstAmount,
            'igst_amount' => $igstAmount,
            'total_amount' => $totalAmount,
            'addons_cost' => $addonsCost,
        ];
    }

    /**
     * Calculate order totals with overall order discount applied on taxable amount before GST/VAT
     */
    private function calculateOrderTotals($items, $orderDiscountValue = 0, $orderDiscountType = 'FIXED', $isGstRegistered = false, $restaurantGstPercentage = 0, $isRoundOffEnabled = true)
    {
        $originalSubtotal = 0;
        $foodTaxable = 0;
        $liquorTaxable = 0;
        $rawVatSum = 0;
        
        foreach ($items as $item) {
            $quantity = isset($item['quantity']) ? $item['quantity'] : (isset($item['qty']) ? $item['qty'] : 0);
            $addonsCost = floatval($item['addons_cost'] ?? 0);
            $originalSubtotal += ($item['original_price'] * $quantity) + $addonsCost;
            
            $vatRate = floatval($item['vat_rate'] ?? 0);
            if ($vatRate > 0) {
                $liquorTaxable += $item['taxable_amount'];
                $rawVatSum += floatval($item['vat_amount'] ?? (($item['taxable_amount'] * $vatRate) / 100));
            } else {
                $foodTaxable += $item['taxable_amount'];
            }
        }
        
        $totalTaxableBeforeDiscount = $foodTaxable + $liquorTaxable;
        
        // Compute overall order discount
        $orderDiscountType = strtoupper(trim($orderDiscountType ?: 'FIXED'));
        if (!in_array($orderDiscountType, ['PERCENT', 'FIXED'])) {
            $orderDiscountType = 'FIXED';
        }
        $orderDiscountValue = floatval($orderDiscountValue);

        if ($orderDiscountType === 'PERCENT') {
            $orderDiscountPercent = max(0, min(100, $orderDiscountValue));
            $orderDiscountAmount = ($totalTaxableBeforeDiscount * $orderDiscountPercent) / 100;
        } else {
            $orderDiscountAmount = max(0, min($totalTaxableBeforeDiscount, $orderDiscountValue));
            $orderDiscountPercent = $totalTaxableBeforeDiscount > 0 ? round(($orderDiscountAmount / $totalTaxableBeforeDiscount) * 100, 2) : 0;
        }
        
        // Apply overall discount on taxable amounts before taxes
        $foodRatio = $totalTaxableBeforeDiscount > 0 ? ($foodTaxable / $totalTaxableBeforeDiscount) : 1;
        $foodDiscount = $orderDiscountAmount * $foodRatio;
        $liquorDiscount = $orderDiscountAmount - $foodDiscount;

        $netFoodTaxable = max(0, $foodTaxable - $foodDiscount);
        $netLiquorTaxable = max(0, $liquorTaxable - $liquorDiscount);
        $netTotalTaxable = $netFoodTaxable + $netLiquorTaxable;

        // Apply GST on post-discount food taxable amount
        $totalGst = 0;
        $totalCgst = 0;
        $totalSgst = 0;
        $totalIgst = 0;
        if ($isGstRegistered && $netFoodTaxable > 0 && $restaurantGstPercentage > 0) {
            $totalGst = ($netFoodTaxable * $restaurantGstPercentage) / 100;
            $totalCgst = $totalGst / 2;
            $totalSgst = $totalGst / 2;
        }

        // Apply VAT on post-discount liquor taxable amount
        $totalVat = 0;
        if ($netLiquorTaxable > 0 && $liquorTaxable > 0) {
            $effectiveVatRate = $rawVatSum / $liquorTaxable;
            $totalVat = $netLiquorTaxable * $effectiveVatRate;
        }

        $grandTotal = $netTotalTaxable + $totalGst + $totalVat;
        $finalTotal = $isRoundOffEnabled ? round($grandTotal) : round($grandTotal, 2);
        $roundOff = $isRoundOffEnabled ? ($finalTotal - $grandTotal) : 0;
        
        return [
            'original_subtotal' => $originalSubtotal,
            'total_taxable' => $netTotalTaxable,
            'taxable_before_discount' => $totalTaxableBeforeDiscount,
            'total_vat' => $totalVat,
            'total_gst' => $totalGst,
            'total_cgst' => $totalCgst,
            'total_sgst' => $totalSgst,
            'total_igst' => $totalIgst,
            'order_discount_type' => $orderDiscountType,
            'order_discount_percentage' => $orderDiscountPercent,
            'order_discount_amount' => $orderDiscountAmount,
            'grand_total' => $grandTotal,
            'final_total' => $finalTotal,
            'round_off' => $roundOff,
        ];
    }

    /**
     * Store new order
     */
    public function store(Request $request)
    {
        $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'nullable|string|max:20',
            'order_items' => 'required|array|min:1',
            'discount' => 'nullable|numeric|min:0',
            'discount_type' => 'nullable|string|in:FIXED,PERCENT,fixed,percent',
        ]);

        $requestedOrderType = strtoupper(trim($request->order_type ?? ''));
        if (in_array($requestedOrderType, ['DELIVERY', 'HOME_DELIVERY', 'HOMEDELIVERY'])) {
            $orderType = 'DELIVERY';
            $isTakeaway = true;
        } elseif ($requestedOrderType === 'TAKEAWAY') {
            $orderType = 'TAKEAWAY';
            $isTakeaway = true;
        } elseif ($requestedOrderType === 'DINE_IN' || !empty($request->table_id)) {
            $orderType = 'DINE_IN';
            $isTakeaway = false;
        } else {
            $isTakeaway = empty($request->table_id);
            $orderType = $isTakeaway ? 'TAKEAWAY' : 'DINE_IN';
        }
        
        // Get restaurant GST info
        $restaurant = RestaurantMaster::find(auth()->user()->restaurant_id);
        $restaurantGstin = $restaurant->gstin ?? null;
        $restaurantGstPercentage = $restaurant->gst_percentage ?? 0;
        $isGstRegistered = !empty($restaurantGstin);
        
        // Get discount value and type from request
        $orderDiscountValue = floatval($request->discount ?? $request->order_discount ?? 0);
        $orderDiscountType = strtoupper(trim($request->discount_type ?? $request->order_discount_type ?? 'FIXED'));
        if (!in_array($orderDiscountType, ['PERCENT', 'FIXED'])) {
            $orderDiscountType = 'FIXED';
        }
        
        // Calculate GST for each item using restaurant GST percentage (including addons)
        $calculatedItems = [];
        foreach ($request->order_items as $item) {
            $itemDiscount = isset($item['item_discount']) ? floatval($item['item_discount']) : 0;
            $basePrice = floatval($item['price']);
            $selectedAddons = $item['addons'] ?? [];
            $addonsCost = 0;
            $cleanAddons = [];
            $isAddonItem = !empty($item['is_addon']) || str_starts_with(strval($item['id'] ?? ''), 'addon_') || !is_numeric($item['id'] ?? null);

            if (is_array($selectedAddons) && !empty($selectedAddons)) {
                foreach ($selectedAddons as $addon) {
                    $aPrice = floatval($addon['price'] ?? 0);
                    $aQty = max(1, intval($addon['qty'] ?? $addon['quantity'] ?? 1));
                    $aName = trim($addon['name'] ?? '');
                    $aId = $addon['id'] ?? null;
                    $addonLineTotal = $aPrice * $aQty;
                    $addonsCost += $addonLineTotal;
                    if ($aName) {
                        $cleanAddons[] = [
                            'id' => $aId,
                            'name' => $aName,
                            'price' => $aPrice,
                            'qty' => $aQty,
                            'quantity' => $aQty,
                            'total' => $addonLineTotal,
                            'food_type' => $addon['food_type'] ?? 'VEG',
                        ];
                    }
                }
            }

            if ($isAddonItem && empty($cleanAddons)) {
                $cleanAddons[] = [
                    'id' => is_numeric($item['id'] ?? null) ? $item['id'] : null,
                    'name' => trim($item['name'] ?? 'Add-on'),
                    'price' => $basePrice,
                    'qty' => 1,
                    'quantity' => 1,
                    'total' => $basePrice,
                    'food_type' => $item['food_type'] ?? 'VEG',
                ];
            }

            $vatRate = 0;
            if (isset($item['vat_rate']) && is_numeric($item['vat_rate'])) {
                $vatRate = floatval($item['vat_rate']);
            } elseif (is_numeric($item['id'] ?? null)) {
                $subcat = SubCategory::find($item['id']);
                if ($subcat && ($subcat->food_type === 'BAR' || floatval($subcat->vat_rate ?? 0) > 0)) {
                    $vatRate = floatval($subcat->vat_rate ?? 0);
                }
            }

            $itemCalc = $this->calculateItemGST(
                $basePrice,
                intval($item['qty']),
                $itemDiscount,
                $restaurantGstPercentage,
                $isGstRegistered,
                $addonsCost,
                $isAddonItem,
                $vatRate
            );
            $itemCalc['addons'] = $cleanAddons;
            $itemCalc['base_price'] = $basePrice;
            $itemCalc['is_addon_item'] = $isAddonItem;
            $itemCalc['vat_rate'] = $vatRate;
            $itemCalc['bar_variation_id'] = $item['bar_variation_id'] ?? null;
            $itemCalc['bar_variation_name'] = $item['bar_variation_name'] ?? null;
            $itemCalc['bar_variation_ml'] = $item['bar_variation_ml'] ?? null;

            $isRawDish = !empty($item['is_raw_dish']);
            $weightInKg = isset($item['weight_in_kg']) ? floatval($item['weight_in_kg']) : null;
            $weightGram = isset($item['weight_gram']) ? intval($item['weight_gram']) : null;
            $perKgPrice = isset($item['per_kg_price']) ? floatval($item['per_kg_price']) : null;
            if (!$isRawDish && is_numeric($item['id'] ?? null)) {
                $checkSubc = SubCategory::find($item['id']);
                if ($checkSubc && $checkSubc->is_raw_dish) {
                    $isRawDish = true;
                    if ($perKgPrice === null || $perKgPrice <= 0) {
                        $perKgPrice = floatval($checkSubc->price ?? 0);
                    }
                }
            }
            $itemCalc['is_raw_dish'] = $isRawDish;
            $itemCalc['weight_in_kg'] = $weightInKg;
            $itemCalc['weight_gram'] = $weightGram;
            $itemCalc['per_kg_price'] = $perKgPrice;

            $calculatedItems[] = $itemCalc;
        }
        
        // Calculate order totals
        $storeRestaurant = RestaurantMaster::find(auth()->user()->restaurant_id);
        $isRoundOffEnabled = $storeRestaurant ? $storeRestaurant->isRoundOffEnabled() : true;
        $totals = $this->calculateOrderTotals($calculatedItems, $orderDiscountValue, $orderDiscountType, $isGstRegistered, $restaurantGstPercentage, $isRoundOffEnabled);
        
        // Generate order number
        $restaurantId = auth()->user()->restaurant_id;
        $todayCount = OrderManage::where('restaurant_id', $restaurantId)
            ->whereDate('created_at', Carbon::today())
            ->count() + 1;
        $prefix = $this->getRestaurantPrefix($restaurantId);
        $dateStr = Carbon::now()->format('ymd');
        $orderNo = "{$prefix}-{$dateStr}-" . str_pad($todayCount, 3, '0', STR_PAD_LEFT);

        DB::beginTransaction();
        
        try {
            // Create order
            $order = new OrderManage();
            $order->customer_name = $request->customer_name;
            $order->customer_phone = $request->customer_phone;
            $order->order_id = $orderNo;
            $order->table_id = $orderType === 'DELIVERY' ? null : $request->table_id;
            $order->order_type = $orderType;
            $order->delivery_address = $request->delivery_address ?? null;
            $order->delivery_latitude = !empty($request->delivery_latitude) ? floatval($request->delivery_latitude) : null;
            $order->delivery_longitude = !empty($request->delivery_longitude) ? floatval($request->delivery_longitude) : null;
            
            // Store amounts
            $order->total_amount = $totals['original_subtotal'];
            $order->taxable_amount = $totals['total_taxable'];
            $order->vat_amount = $totals['total_vat'] ?? 0;
            $order->gst_amount = $totals['total_gst'];
            $order->cgst_amount = $totals['total_cgst'];
            $order->sgst_amount = $totals['total_sgst'];
            $order->igst_amount = $totals['total_igst'];
            
            // Store discount
            $order->discount = $totals['order_discount_amount']; // Discount amount in rupees
            $order->discount_percentage = $totals['order_discount_percentage']; // Discount percentage
            $order->discount_type = $totals['order_discount_type']; // Discount type (FIXED or PERCENT)
            
            $order->grand_total = $totals['final_total'];
            $order->round_off = $totals['round_off'];
            
            // GST Bill tracking
            $order->is_gst_bill = $isGstRegistered ? 'YES' : 'NO';
            $order->restaurant_gst_percentage = $restaurantGstPercentage;
            $order->restaurant_gstin = $restaurantGstin;
            
            // Payment and Checkout info
            $cashAmount = floatval($request->cash_amount ?? 0);
            $upiAmount = floatval($request->upi_amount ?? 0);
            $orderComplete = $request->order_complete ?? ($isTakeaway ? 'DONE' : 'PENDING');
            $totalPaying = $cashAmount + $upiAmount;

            // Fallback if marked PAID but explicit amounts weren't supplied in input
            if ($orderComplete === 'DONE' && $totalPaying == 0 && ($request->payment_status === 'PAID')) {
                $cashAmount = $totals['final_total'];
                $totalPaying = $cashAmount;
            }

            $grandTotal = $totals['final_total'];

            if ($totalPaying > ($grandTotal + 0.01)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Total payment amount (₹' . number_format($totalPaying, 2) . ') cannot exceed the Grand Total of ₹' . number_format($grandTotal, 2) . '.'
                ], 422);
            }

            if ($totalPaying >= $grandTotal && $grandTotal > 0) {
                $order->payment_status = 'PAID';
                $order->amount_paid = $grandTotal;
                $order->order_complete = 'DONE';
                $order->order_status = 'COMPLETED';
            } elseif ($totalPaying > 0) {
                $order->payment_status = 'PARTIAL';
                $order->amount_paid = $totalPaying;
                $order->order_complete = $orderComplete;
                $order->order_status = ($orderComplete === 'DONE') ? 'COMPLETED' : 'PENDING';
            } else {
                $order->payment_status = $request->payment_status ?? 'PENDING';
                $order->amount_paid = 0;
                $order->order_complete = $orderComplete;
                $order->order_status = ($orderComplete === 'DONE') ? 'COMPLETED' : 'PENDING';
            }

            if ($cashAmount > 0 && $upiAmount > 0) {
                $order->payment_method = 'SPLIT';
            } elseif ($cashAmount > 0) {
                $order->payment_method = 'CASH';
            } elseif ($upiAmount > 0) {
                $order->payment_method = 'UPI';
            } else {
                $order->payment_method = $request->payment_method ?? null;
            }
            
            $order->remarks = $request->remarks ?? null;
            $order->restaurant_id = auth()->user()->restaurant_id;
            $order->user_id = auth()->user()->id;
            $order->save();

            if ($request->filled('reservation_id')) {
                TableReservation::where('id', (int) $request->input('reservation_id'))
                    ->where('restaurant_id', auth()->user()->restaurant_id)
                    ->update([
                        'order_id' => $order->id,
                        'status' => 'Allotted',
                        'allotted_at' => now(),
                        'updated_by' => auth()->id(),
                    ]);
            }

            // Record split payments in OrderToPayment history
            if ($cashAmount > 0) {
                $cashPayment = OrderToPayment::create([
                    'order_id' => $order->id,
                    'restaurant_id' => $order->restaurant_id,
                    'amount' => $cashAmount,
                    'payment_method' => 'CASH',
                    'transaction_no' => $request->transaction_no ?? null,
                    'remarks' => 'POS Cash Payment at checkout',
                    'payment_date' => now(),
                    'created_by' => auth()->id()
                ]);
                app(CashDrawerService::class)->recordOrderPayment($cashPayment, $order);
            }

            if ($upiAmount > 0) {
                OrderToPayment::create([
                    'order_id' => $order->id,
                    'restaurant_id' => $order->restaurant_id,
                    'amount' => $upiAmount,
                    'payment_method' => 'UPI',
                    'transaction_no' => $request->upi_transaction_no ?? $request->transaction_no ?? null,
                    'remarks' => 'POS UPI Payment at checkout',
                    'payment_date' => now(),
                    'created_by' => auth()->id()
                ]);
            }
       
            // Generate a single KOT number for all items in this initial order batch
            $kotNo = $this->generateKOTNumber($restaurantId);

            $isCompleteOrPaid = ($order->order_complete === 'DONE' || $order->payment_status === 'PAID');

            // Save order items with all GST / VAT details
            foreach ($request->order_items as $index => $item) {
                $calc = $calculatedItems[$index];
                $isNumericSubcat = is_numeric($item['id'] ?? null) && intval($item['id']) > 0 && empty($calc['is_addon_item']);
                
                $orderItem = new OrderItems();
                $orderItem->order_id = $order->id;
                $orderItem->subcategory_id = $isNumericSubcat ? intval($item['id']) : null;
                $orderItem->quantity = $calc['quantity'];
                $orderItem->price = $calc['original_price'];
                $orderItem->discounted_price = $calc['discounted_price'];
                $orderItem->item_discount_percentage = $calc['item_discount_percentage'];
                $orderItem->taxable_amount = $calc['taxable_amount'];
                $orderItem->vat_rate = $calc['vat_rate'] ?? 0;
                $orderItem->vat_amount = $calc['vat_amount'] ?? 0;
                $orderItem->bar_variation_id = $calc['bar_variation_id'] ?? null;
                $orderItem->bar_variation_name = $calc['bar_variation_name'] ?? null;
                $orderItem->bar_variation_ml = $calc['bar_variation_ml'] ?? null;
                $orderItem->gst_rate = $calc['gst_rate'];
                $orderItem->gst_amount = $calc['gst_amount'];
                $orderItem->cgst_amount = $calc['cgst_amount'];
                $orderItem->sgst_amount = $calc['sgst_amount'];
                $orderItem->igst_amount = $calc['igst_amount'];
                $orderItem->total_amount = $calc['total_amount'];
                $orderItem->addons = !empty($calc['addons']) ? $calc['addons'] : null;
                $orderItem->is_raw_dish = !empty($calc['is_raw_dish']);
                $orderItem->weight_in_kg = $calc['weight_in_kg'] ?? null;
                $orderItem->weight_gram = $calc['weight_gram'] ?? null;
                $orderItem->per_kg_price = $calc['per_kg_price'] ?? null;

                $isBarItem = !empty($orderItem->bar_variation_id) || $orderItem->vat_rate > 0;
                if (!$isBarItem && $isNumericSubcat) {
                    $subc = SubCategory::find(intval($item['id']));
                    if ($subc && $subc->food_type === 'BAR') {
                        $isBarItem = true;
                    }
                }

                // If checkout done: Restaurant KOT -> DONE, Bar KOT -> SERVED
                $orderItem->order_status = $isCompleteOrPaid ? ($isBarItem ? 'SERVED' : 'DONE') : 'PENDING';
                $orderItem->is_new = 1;
                $orderItem->restaurant_id = auth()->user()->restaurant_id;
                $orderItem->user_id = auth()->user()->id;
                $orderItem->kot_no = $kotNo;
                $orderItem->save();
                if ($orderItem->order_status === 'SERVED') {
                    $orderItem->deductBarStock();
                }
            }

            // Update table status if dine-in
            if ($request->table_id) {
                if ($order->order_complete === 'DONE') {
                    $this->updateTableStatus($request->table_id);
                } else {
                    TableManage::where('id', $request->table_id)->update([
                        'table_status' => 'OCCUPIED',
                        'order_id' => $order->id,
                    ]);
                }
            }

            DB::commit();

            // Return redirect URLs based on order state (Auto-print trigger on checkout)
            $isCompleteOrPaid = ($order->order_complete === 'DONE' || $order->payment_status === 'PAID');
            $redirectUrl = ($isCompleteOrPaid || $isTakeaway)
                ? route('order.invoice', $order->id) . '?autoprint=1' 
                : route('order.management.dashboard');

            return response()->json([
                'success' => true,
                'final_total' => $totals['final_total'],
                'discount_amount' => $totals['order_discount_amount'],
                'discount_percentage' => $totals['order_discount_percentage'],
                'discount_type' => $totals['order_discount_type'],
                'order_id' => $order->id,
                'order_type' => $isTakeaway ? 'TAKEAWAY' : 'DINE_IN',
                'redirect_url' => $redirectUrl,
                'invoice_url' => route('order.invoice', $order->id) . '?autoprint=1'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error saving order: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update existing order
     */
    public function update(Request $request, $id)
    {
        DB::beginTransaction();
        try {
            $order = OrderManage::findOrFail($id);

            // Update order details
            $order->customer_phone = $request->customer_phone ?? $order->customer_phone;
            $order->remarks = $request->remarks ?? $order->remarks;
            $order->payment_method = $request->payment_method ?? $order->payment_method;
            $order->payment_status = $request->payment_status ?? $order->payment_status;
            if ($request->filled('delivery_address')) {
                $order->delivery_address = $request->delivery_address;
            }
            if ($request->filled('delivery_latitude')) {
                $order->delivery_latitude = floatval($request->delivery_latitude);
            }
            if ($request->filled('delivery_longitude')) {
                $order->delivery_longitude = floatval($request->delivery_longitude);
            }
            if ($request->filled('order_type')) {
                $upOrderType = strtoupper(trim($request->order_type));
                if (in_array($upOrderType, ['DELIVERY', 'HOME_DELIVERY', 'HOMEDELIVERY'])) {
                    $order->order_type = 'DELIVERY';
                } elseif (in_array($upOrderType, ['DINE_IN', 'TAKEAWAY'])) {
                    $order->order_type = $upOrderType;
                }
            }
            
            // Update amount paid if provided
            if ($request->has('amount_paid') && $request->amount_paid !== null) {
                $order->amount_paid = floatval($request->amount_paid);
            }
            
            // Update order complete status
            if ($request->has('order_complete')) {
                $order->order_complete = $request->order_complete;
            }
            
            // Update discount settings
            $orderDiscountType = strtoupper(trim($request->discount_type ?? $request->order_discount_type ?? $order->discount_type ?? 'FIXED'));
            if (!in_array($orderDiscountType, ['PERCENT', 'FIXED'])) {
                $orderDiscountType = 'FIXED';
            }
            $orderDiscountValue = $request->has('discount')
                ? floatval($request->discount)
                : ($request->has('order_discount')
                    ? floatval($request->order_discount)
                    : ($orderDiscountType === 'PERCENT' ? floatval($order->discount_percentage ?? 0) : floatval($order->discount ?? 0)));
            $order->discount_type = $orderDiscountType;
            
            $order->save();

            // Get restaurant GST info for new/updated items
            $restaurant = RestaurantMaster::find(auth()->user()->restaurant_id);
            $restaurantGstPercentage = $restaurant->gst_percentage ?? 0;
            $isGstRegistered = !empty($restaurant->gstin);

            // Update discounts on existing order items if provided
            if ($request->has('existing_items') && is_array($request->existing_items)) {
                foreach ($request->existing_items as $exItem) {
                    $exId = $exItem['id'] ?? null;
                    if (!$exId) continue;
                    $itemModel = OrderItems::where('id', $exId)
                        ->where('order_id', $id)
                        ->first();
                    if ($itemModel) {
                        $newDiscount = max(0, min(100, floatval($exItem['item_discount'] ?? 0)));
                        $basePrice = floatval($itemModel->price);
                        $qty = max(1, intval($itemModel->quantity));
                        $isAddonItem = empty($itemModel->subcategory_id);
                        
                        $addonsCost = 0;
                        if (!empty($itemModel->addons_list) && is_array($itemModel->addons_list)) {
                            foreach ($itemModel->addons_list as $a) {
                                $addonsCost += (floatval($a['price'] ?? 0) * intval($a['qty'] ?? $a['quantity'] ?? 1));
                            }
                        }

                        $vatRate = floatval($itemModel->vat_rate ?? 0);
                        $calc = $this->calculateItemGST(
                            $basePrice,
                            $qty,
                            $newDiscount,
                            $restaurantGstPercentage,
                            $isGstRegistered,
                            $addonsCost,
                            $isAddonItem,
                            $vatRate
                        );

                        $itemModel->item_discount_percentage = $calc['item_discount_percentage'];
                        $itemModel->discounted_price = $calc['discounted_price'];
                        $itemModel->taxable_amount = $calc['taxable_amount'];
                        $itemModel->vat_rate = $vatRate;
                        $itemModel->vat_amount = $calc['vat_amount'] ?? 0;
                        $itemModel->gst_rate = $calc['gst_rate'];
                        $itemModel->gst_amount = $calc['gst_amount'];
                        $itemModel->cgst_amount = $calc['cgst_amount'];
                        $itemModel->sgst_amount = $calc['sgst_amount'];
                        $itemModel->igst_amount = $calc['igst_amount'];
                        $itemModel->total_amount = $calc['total_amount'];
                        $itemModel->save();
                    }
                }
            }

            // Handle new item additions with discount
            if ($request->has('order_items') && is_array($request->order_items) && count($request->order_items) > 0) {
                // Generate a single new KOT number for all items in this edit/addition batch
                $kotNo = $this->generateKOTNumber($restaurant->id);

                foreach ($request->order_items as $item) {
                    $itemDiscount = isset($item['item_discount']) ? floatval($item['item_discount']) : 0;
                    $basePrice = floatval($item['price']);
                    $selectedAddons = $item['addons'] ?? [];
                    $addonsCost = 0;
                    $cleanAddons = [];
                    $isAddonItem = !empty($item['is_addon']) || str_starts_with(strval($item['id'] ?? ''), 'addon_') || !is_numeric($item['id'] ?? null);

                    if (is_array($selectedAddons) && !empty($selectedAddons)) {
                        foreach ($selectedAddons as $addon) {
                            $aPrice = floatval($addon['price'] ?? 0);
                            $aQty = max(1, intval($addon['qty'] ?? $addon['quantity'] ?? 1));
                            $aName = trim($addon['name'] ?? '');
                            $aId = $addon['id'] ?? null;
                            $addonLineTotal = $aPrice * $aQty;
                            $addonsCost += $addonLineTotal;
                            if ($aName) {
                                $cleanAddons[] = [
                                    'id' => $aId,
                                    'name' => $aName,
                                    'price' => $aPrice,
                                    'qty' => $aQty,
                                    'quantity' => $aQty,
                                    'total' => $addonLineTotal,
                                    'food_type' => $addon['food_type'] ?? 'VEG',
                                ];
                            }
                        }
                    }

                    if ($isAddonItem && empty($cleanAddons)) {
                        $cleanAddons[] = [
                            'id' => is_numeric($item['id'] ?? null) ? $item['id'] : null,
                            'name' => trim($item['name'] ?? 'Add-on'),
                            'price' => $basePrice,
                            'qty' => 1,
                            'quantity' => 1,
                            'total' => $basePrice,
                            'food_type' => $item['food_type'] ?? 'VEG',
                        ];
                    }

                    $vatRate = 0;
                    if (isset($item['vat_rate']) && is_numeric($item['vat_rate'])) {
                        $vatRate = floatval($item['vat_rate']);
                    } elseif (is_numeric($item['id'] ?? null)) {
                        $subcat = SubCategory::find($item['id']);
                        if ($subcat && ($subcat->food_type === 'BAR' || floatval($subcat->vat_rate ?? 0) > 0)) {
                            $vatRate = floatval($subcat->vat_rate ?? 0);
                        }
                    }

                    $calc = $this->calculateItemGST(
                        $basePrice,
                        intval($item['qty']),
                        $itemDiscount,
                        $restaurantGstPercentage,
                        $isGstRegistered,
                        $addonsCost,
                        $isAddonItem,
                        $vatRate
                    );

                    $isNumericSubcat = is_numeric($item['id'] ?? null) && intval($item['id']) > 0 && empty($isAddonItem);
                    $barVarId = $item['bar_variation_id'] ?? null;
                    $barVarName = $item['bar_variation_name'] ?? null;
                    $barVarMl = $item['bar_variation_ml'] ?? null;
                    $isBarItem = !empty($barVarId) || $vatRate > 0;
                    if (!$isBarItem && $isNumericSubcat) {
                        $subc = SubCategory::find(intval($item['id']));
                        if ($subc && $subc->food_type === 'BAR') {
                            $isBarItem = true;
                        }
                    }

                    $isRawDish = !empty($item['is_raw_dish']);
                    $weightInKg = isset($item['weight_in_kg']) ? floatval($item['weight_in_kg']) : null;
                    $weightGram = isset($item['weight_gram']) ? intval($item['weight_gram']) : null;
                    $perKgPrice = isset($item['per_kg_price']) ? floatval($item['per_kg_price']) : null;
                    if (!$isRawDish && $isNumericSubcat) {
                        $checkSubc = SubCategory::find(intval($item['id']));
                        if ($checkSubc && $checkSubc->is_raw_dish) {
                            $isRawDish = true;
                            if ($perKgPrice === null || $perKgPrice <= 0) {
                                $perKgPrice = floatval($checkSubc->price ?? 0);
                            }
                        }
                    }

                    $isDoneOrPaid = ($order->order_complete === 'DONE' || $order->payment_status === 'PAID');
                    
                    $newItem = OrderItems::create([
                        'order_id' => $id,
                        'subcategory_id' => $isNumericSubcat ? intval($item['id']) : null,
                        'quantity' => $calc['quantity'],
                        'price' => $calc['original_price'],
                        'discounted_price' => $calc['discounted_price'],
                        'item_discount_percentage' => $calc['item_discount_percentage'],
                        'taxable_amount' => $calc['taxable_amount'],
                        'vat_rate' => $vatRate,
                        'vat_amount' => $calc['vat_amount'] ?? 0,
                        'bar_variation_id' => $barVarId,
                        'bar_variation_name' => $barVarName,
                        'bar_variation_ml' => $barVarMl,
                        'gst_rate' => $calc['gst_rate'],
                        'gst_amount' => $calc['gst_amount'],
                        'cgst_amount' => $calc['cgst_amount'],
                        'sgst_amount' => $calc['sgst_amount'],
                        'igst_amount' => $calc['igst_amount'],
                        'total_amount' => $calc['total_amount'],
                        'is_raw_dish' => $isRawDish,
                        'weight_in_kg' => $weightInKg,
                        'weight_gram' => $weightGram,
                        'per_kg_price' => $perKgPrice,
                        'restaurant_id' => auth()->user()->restaurant_id,
                        'user_id' => auth()->user()->id,
                        'order_status' => $isDoneOrPaid ? ($isBarItem ? 'SERVED' : 'DONE') : 'PENDING',
                        'is_new' => 1,
                        'kot_no' => $kotNo,
                        'addons' => !empty($cleanAddons) ? $cleanAddons : null
                    ]);
                    if ($newItem->order_status === 'SERVED') {
                        $newItem->deductBarStock();
                    }
                }
            }

            // Handle item deletion
            if ($request->has('delete_item_id')) {
                OrderItems::where('id', $request->delete_item_id)->delete();
            }

            // Recalculate all totals from items with overall discount on taxable amount before GST/VAT
            $items = OrderItems::where('order_id', $id)->get();
            $calcItems = [];
            foreach ($items as $item) {
                $addonsCost = 0;
                if (!empty($item->addons_list) && is_array($item->addons_list)) {
                    foreach ($item->addons_list as $a) {
                        $addonsCost += (floatval($a['price'] ?? 0) * intval($a['qty'] ?? $a['quantity'] ?? 1));
                    }
                }
                $vatRate = floatval($item->vat_rate ?? 0);
                $calcItems[] = [
                    'original_price' => floatval($item->price),
                    'quantity' => intval($item->quantity),
                    'addons_cost' => $addonsCost,
                    'taxable_amount' => floatval($item->taxable_amount),
                    'vat_rate' => $vatRate,
                    'vat_amount' => floatval($item->vat_amount ?? (($item->taxable_amount * $vatRate) / 100)),
                ];
            }

            $updateRestaurant = RestaurantMaster::find(auth()->user()->restaurant_id);
            $isRoundOffEnabled = $updateRestaurant ? $updateRestaurant->isRoundOffEnabled() : true;
            $totals = $this->calculateOrderTotals(
                $calcItems,
                $orderDiscountValue,
                $orderDiscountType,
                $isGstRegistered,
                $restaurantGstPercentage,
                $isRoundOffEnabled
            );

            $finalTotal = $totals['final_total'];
            $grandTotal = $totals['grand_total'];
            $roundOff = $totals['round_off'];

            // Update order with recalculated totals
            $order->total_amount = $totals['original_subtotal'];
            $order->taxable_amount = $totals['total_taxable'];
            $order->vat_amount = $totals['total_vat'];
            $order->gst_amount = $totals['total_gst'];
            $order->cgst_amount = $totals['total_cgst'];
            $order->sgst_amount = $totals['total_sgst'];
            $order->igst_amount = $totals['total_igst'];
            $order->grand_total = $finalTotal;
            $order->round_off = $roundOff;
            
            // Store discount
            $order->discount = $totals['order_discount_amount']; // Discount amount in rupees
            $order->discount_percentage = $totals['order_discount_percentage']; // Discount percentage
            $order->discount_type = $totals['order_discount_type']; // Discount type (FIXED or PERCENT)
            
            // Process new Cash & UPI payments if provided
            $cashAmount = floatval($request->cash_amount ?? 0);
            $upiAmount = floatval($request->upi_amount ?? 0);
            $newPayment = $cashAmount + $upiAmount;

            $existingPaid = (float)OrderToPayment::where('order_id', $order->id)->sum('amount');
            $remainingDue = max(0, $finalTotal - $existingPaid);

            if ($newPayment > ($remainingDue + 0.01)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Payment amount (₹' . number_format($newPayment, 2) . ') cannot exceed the remaining balance due of ₹' . number_format($remainingDue, 2) . '.'
                ], 422);
            }

            if ($cashAmount > 0) {
                $cashPayment = OrderToPayment::create([
                    'order_id' => $order->id,
                    'restaurant_id' => $order->restaurant_id,
                    'amount' => $cashAmount,
                    'payment_method' => 'CASH',
                    'transaction_no' => $request->transaction_no ?? null,
                    'remarks' => 'POS Cash Payment on order update',
                    'payment_date' => now(),
                    'created_by' => auth()->id()
                ]);
                app(CashDrawerService::class)->recordOrderPayment($cashPayment, $order);
            }

            if ($upiAmount > 0) {
                OrderToPayment::create([
                    'order_id' => $order->id,
                    'restaurant_id' => $order->restaurant_id,
                    'amount' => $upiAmount,
                    'payment_method' => 'UPI',
                    'transaction_no' => $request->upi_transaction_no ?? $request->transaction_no ?? null,
                    'remarks' => 'POS UPI Payment on order update',
                    'payment_date' => now(),
                    'created_by' => auth()->id()
                ]);
            }

            // Recalculate total payments from OrderToPayment history
            $totalPaid = (float)OrderToPayment::where('order_id', $order->id)->sum('amount');
            $orderComplete = $request->order_complete ?? $order->order_complete;
            $order->order_complete = $orderComplete;
            $order->amount_paid = $totalPaid;

            if ($totalPaid >= $finalTotal && $finalTotal > 0) {
                $order->payment_status = 'PAID';
                $order->amount_paid = $finalTotal;
                if ($orderComplete === 'DONE') {
                    $order->order_status = 'COMPLETED';
                }
            } elseif ($totalPaid > 0) {
                $order->payment_status = 'PARTIAL';
                if ($orderComplete === 'DONE') {
                    $order->order_status = 'COMPLETED';
                }
            } else {
                $order->payment_status = $request->payment_status ?? $order->payment_status ?? 'PENDING';
                if ($orderComplete === 'DONE') {
                    $order->order_status = 'COMPLETED';
                }
            }

            // If order completed or paid: update restaurant items to DONE and bar items to SERVED
            if ($order->order_complete === 'DONE' || $order->payment_status === 'PAID') {
                // 1. Bar items -> SERVED
                $servedBarItems = OrderItems::where('order_id', $order->id)
                    ->where(function($q) {
                        $q->whereNotNull('bar_variation_id')
                          ->orWhere('vat_rate', '>', 0)
                          ->orWhereHas('subcategory', function($sq) {
                              $sq->where('food_type', 'BAR');
                          });
                    })
                    ->get();
                foreach ($servedBarItems as $sItem) {
                    $sItem->order_status = 'SERVED';
                    $sItem->save();
                    $sItem->deductBarStock();
                }

                // 2. Restaurant KOT items -> DONE
                OrderItems::where('order_id', $order->id)
                    ->whereNull('bar_variation_id')
                    ->where(function($q) {
                        $q->whereNull('vat_rate')->orWhere('vat_rate', 0);
                    })
                    ->where(function($q) {
                        $q->whereNull('subcategory_id')
                          ->orWhereHas('subcategory', function($sq) {
                              $sq->where('food_type', '!=', 'BAR');
                          });
                    })
                    ->update(['order_status' => 'DONE']);
            }

            // Update primary payment method name
            $distinctMethods = OrderToPayment::where('order_id', $order->id)
                ->pluck('payment_method')
                ->unique()
                ->filter()
                ->values()
                ->toArray();

            if (count($distinctMethods) > 1) {
                $order->payment_method = 'SPLIT';
            } elseif (count($distinctMethods) === 1) {
                $order->payment_method = $distinctMethods[0];
            }

            $order->save();

            // Release/Update table status based on remaining active orders
            if ($order->table_id) {
                $this->updateTableStatus($order->table_id);
            }

            DB::commit();

            if ($request->expectsJson() || $request->ajax()) {
                $isDoneOrPaid = ($order->order_complete === 'DONE' || $order->payment_status === 'PAID');
                return response()->json([
                    'success' => true,
                    'final_total' => number_format($finalTotal, 2),
                    'amount_paid' => $order->amount_paid ? number_format($order->amount_paid, 2) : '0.00',
                    'round_off' => number_format($totals['round_off'], 2),
                    'subtotal' => $totals['original_subtotal'],
                    'total_taxable' => $totals['total_taxable'],
                    'total_gst' => $totals['total_gst'],
                    'total_cgst' => $totals['total_cgst'],
                    'total_sgst' => $totals['total_sgst'],
                    'total_igst' => $totals['total_igst'],
                    'discount_amount' => $totals['order_discount_amount'],
                    'discount_percentage' => $totals['order_discount_percentage'],
                    'discount_type' => $totals['order_discount_type'],
                    'redirect_url' => $isDoneOrPaid 
                        ? route('order.invoice', $order->id) . '?autoprint=1' 
                        : null
                ]);
            }

            return redirect()->back()->with('success', 'Order updated successfully.');

        } catch (\Exception $e) {
            DB::rollBack();

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage()
                ], 500);
            }

            return redirect()->back()->with('error', $e->getMessage());
        }
    }

/**
 * Show invoice page with payments
 */
public function invoicePage($order_id)
{
    $order = OrderManage::withTrashed()->with(['orderItems.subcategory.addons', 'table', 'restaurant'])->findOrFail($order_id);
    
    // Get all payments for this order
    $payments = OrderToPayment::where('order_id', $order_id)
        ->orderBy('created_at', 'desc')
        ->get();
    
    $totalPaid = $payments->sum('amount');
    $balanceDue = $order->grand_total - $totalPaid;
    
    return view('order.invoice', compact('order', 'payments', 'totalPaid', 'balanceDue'));
}

/**
 * Public Invoice View (Outside Auth - for Customer WhatsApp Sharing & Web View)
 */
public function publicInvoice($order_id)
{
    $order = OrderManage::withTrashed()->with(['orderItems.subcategory.addons', 'table', 'restaurant'])->findOrFail($order_id);
    
    $payments = OrderToPayment::where('order_id', $order_id)
        ->orderBy('created_at', 'desc')
        ->get();
    
    $totalPaid = $payments->sum('amount');
    $balanceDue = $order->grand_total - $totalPaid;
    $isPublic = true;
    
    return view('order.public_invoice', compact('order', 'payments', 'totalPaid', 'balanceDue', 'isPublic'));
}

/**
 * Public Invoice Download / PDF Stream (Outside Auth - One Click Invoice Download)
 */
public function publicDownloadInvoice($order_id)
{
    $order = OrderManage::withTrashed()->with(['orderItems.subcategory.addons', 'table', 'restaurant'])->findOrFail($order_id);
    $data = $this->prepareReceiptData($order);

    if (request()->boolean('print_html')) {
        $restaurant = $data['restaurant_details'] ?? $order->restaurant;
        $data['thermal_print_size'] = $restaurant->thermal_print_size ?? '80mm';
        $data['isHtmlPrint'] = true;
        return view('receipt', $data);
    }

    $pdf = $this->buildReceiptPdf($order, $data);
    $filename = 'invoice_' . ($order->order_id ?? $order->id) . '.pdf';
    
    if (request()->has('download') || request()->get('action') === 'download') {
        return $pdf->download($filename);
    }
    
    return $pdf->stream($filename);
}

/**
 * Helper to prepare full receipt and tax breakdown data (Food GST + Bar State VATIN)
 */
private function prepareReceiptData($order)
{
    $restaurant_details = $order->restaurant ?? RestaurantMaster::where('id', $order->restaurant_id)->first();

    $originalSubtotal = 0;
    $totalFoodTaxable = 0;
    $totalBarTaxable = 0;
    $totalTaxable = 0;
    $totalGst = 0;
    $totalCgst = 0;
    $totalSgst = 0;
    $totalIgst = 0;
    $totalVat = 0;
    $totalItemDiscount = 0;

    $foodOrderItems = collect([]);
    $barOrderItems = collect([]);
    $vatBreakdownByRate = [];
    $gstBreakdownByRate = [];

    $isGstBill = isset($order->is_gst_bill) && $order->is_gst_bill == 'YES';
    $restaurantGstPercentage = (float)($order->restaurant_gst_percentage ?? 0);

    foreach ($order->orderItems as $item) {
        $itemDiscount = (float)($item->item_discount_percentage ?? 0);
        $originalPrice = (float)$item->price;
        $quantity = (int)$item->quantity;

        $addons = $item->addons_list ?? [];
        $addonsCost = 0;
        if (!empty($addons) && is_array($addons)) {
            foreach ($addons as $a) {
                $addonsCost += (floatval($a['price'] ?? 0) * intval($a['qty'] ?? $a['quantity'] ?? 1));
            }
        }
        $isAddonItem = empty($item->subcategory_id);
        $discountedPrice = $originalPrice - ($originalPrice * $itemDiscount / 100);
        $taxableAmount = $item->taxable_amount ?? ($isAddonItem ? ($discountedPrice * $quantity) : (($discountedPrice * $quantity) + $addonsCost));
        $lineOriginal = $isAddonItem ? ($originalPrice * $quantity) : (($originalPrice * $quantity) + $addonsCost);
        $originalSubtotal += $lineOriginal;
        $totalTaxable += $taxableAmount;
        $totalItemDiscount += ($originalPrice * $itemDiscount / 100) * $quantity;

        $isBar = !empty($item->bar_variation_id) 
            || floatval($item->vat_rate ?? 0) > 0 
            || (isset($item->subcategory) && strtoupper($item->subcategory->food_type ?? '') === 'BAR');

        if ($isBar) {
            $vatRate = (float)($item->vat_rate ?? 0);
            $vatAmount = (float)($item->vat_amount ?? (($taxableAmount * $vatRate) / 100));
            $totalBarTaxable += $taxableAmount;
            $totalVat += $vatAmount;

            $rateKey = number_format($vatRate, 2);
            if (!isset($vatBreakdownByRate[$rateKey])) {
                $vatBreakdownByRate[$rateKey] = ['rate' => $vatRate, 'taxable' => 0, 'vat' => 0];
            }
            $vatBreakdownByRate[$rateKey]['taxable'] += $taxableAmount;
            $vatBreakdownByRate[$rateKey]['vat'] += $vatAmount;

            $barOrderItems->push($item);
        } else {
            $totalFoodTaxable += $taxableAmount;
            $gstRate = $isGstBill ? (float)($item->gst_rate ?? $restaurantGstPercentage) : 0;
            $gstAmount = (float)($item->gst_amount ?? (($taxableAmount * $gstRate) / 100));
            $totalGst += $gstAmount;

            $halfGstRate = $gstRate / 2;
            $cgstAmount = ($taxableAmount * $halfGstRate) / 100;
            $sgstAmount = ($taxableAmount * $halfGstRate) / 100;
            $totalCgst += $cgstAmount;
            $totalSgst += $sgstAmount;

            if ($gstRate > 0) {
                $gstKey = number_format($gstRate, 2);
                if (!isset($gstBreakdownByRate[$gstKey])) {
                    $gstBreakdownByRate[$gstKey] = ['rate' => $gstRate, 'taxable' => 0, 'gst' => 0, 'cgst' => 0, 'sgst' => 0];
                }
                $gstBreakdownByRate[$gstKey]['taxable'] += $taxableAmount;
                $gstBreakdownByRate[$gstKey]['gst'] += $gstAmount;
                $gstBreakdownByRate[$gstKey]['cgst'] += $cgstAmount;
                $gstBreakdownByRate[$gstKey]['sgst'] += $sgstAmount;
            }

            $foodOrderItems->push($item);
        }
    }

    // Direct fallback from order if present
    if ($totalVat <= 0 && (float)($order->vat_amount ?? 0) > 0) {
        $totalVat = (float)$order->vat_amount;
    }
    if ($totalGst <= 0 && (float)($order->gst_amount ?? 0) > 0) {
        $totalGst = (float)$order->gst_amount;
        $totalCgst = $totalGst / 2;
        $totalSgst = $totalGst / 2;
    }

    $orderDiscountPercent = (float)($order->discount_percentage ?? 0);
    $totalBeforeOrderDiscount = $totalTaxable + $totalGst + $totalVat;
    $orderDiscountAmount = ($totalBeforeOrderDiscount * $orderDiscountPercent) / 100;
    $grandTotal = (float)($order->grand_total ?? ($totalBeforeOrderDiscount - $orderDiscountAmount));
    $isRoundOffEnabled = $restaurant_details ? $restaurant_details->isRoundOffEnabled() : true;
    $finalTotal = $isRoundOffEnabled ? round($grandTotal) : round($grandTotal, 2);
    $roundOff = $isRoundOffEnabled ? (float)($order->round_off ?? ($finalTotal - $grandTotal)) : 0;

    $payments = OrderToPayment::where('order_id', $order->id)
        ->orderBy('created_at', 'desc')
        ->get();
    $totalPaid = $payments->sum('amount');
    $balanceDue = max(0, $finalTotal - $totalPaid);

    return [
        'order' => $order,
        'restaurant_details' => $restaurant_details,
        'original_subtotal' => $originalSubtotal,
        'total_taxable' => $totalTaxable,
        'total_food_taxable' => $totalFoodTaxable,
        'total_bar_taxable' => $totalBarTaxable,
        'total_gst' => $totalGst,
        'total_cgst' => $totalCgst,
        'total_sgst' => $totalSgst,
        'total_igst' => $totalIgst,
        'total_vat' => $totalVat,
        'vat_breakdown' => $vatBreakdownByRate,
        'gst_breakdown' => $gstBreakdownByRate,
        'food_order_items' => $foodOrderItems,
        'bar_order_items' => $barOrderItems,
        'total_item_discount' => $totalItemDiscount,
        'order_discount_percent' => $orderDiscountPercent,
        'order_discount_amount' => $orderDiscountAmount,
        'grand_total' => $grandTotal,
        'final_total' => $finalTotal,
        'round_off' => $roundOff,
        'payments' => $payments,
        'totalPaid' => $totalPaid,
        'balanceDue' => $balanceDue,
        'is_gst_bill' => $isGstBill,
    ];
}

/**
 * Get payments for order (AJAX)
 */
public function getPayments($order_id)
{
    try {
        $payments = OrderToPayment::where('order_id', $order_id)
            ->orderBy('created_at', 'desc')
            ->get();
        
        $totalPaid = $payments->sum('amount');
        $order = OrderManage::findOrFail($order_id);
        $balanceDue = $order->grand_total - $totalPaid;
        
        return response()->json([
            'success' => true,
            'payments' => $payments,
            'total_paid' => $totalPaid,
            'balance_due' => $balanceDue
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => $e->getMessage()
        ], 500);
    }
}

/**
 * Add payment to order
 */
public function addPayment(Request $request, $order_id)
{
    try {
        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:CASH,UPI,CARD,BANK_TRANSFER,OTHER',
            'transaction_no' => 'nullable|string|max:100',
            'remarks' => 'nullable|string'
        ]);
        
        $order = OrderManage::findOrFail($order_id);
        
        // Calculate current total paid
        $currentPaid = OrderToPayment::where('order_id', $order_id)->sum('amount');
        $newTotal = $currentPaid + $request->amount;
        
        if ($newTotal > $order->grand_total) {
            return response()->json([
                'success' => false,
                'message' => 'Payment amount exceeds remaining balance'
            ], 400);
        }
        
        // Create payment
        $payment = OrderToPayment::create([
            'order_id' => $order_id,
            'restaurant_id' => $order->restaurant_id,
            'amount' => $request->amount,
            'payment_method' => $request->payment_method,
            'transaction_no' => $request->transaction_no,
            'remarks' => $request->remarks,
            'payment_date' => now(),
            'created_by' => auth()->id()
        ]);

        // Sync with Cash Drawer if CASH payment
        if (strtoupper($payment->payment_method) === 'CASH') {
            app(CashDrawerService::class)->recordOrderPayment($payment, $order);
        }
        
        // Update order payment status
        $totalPaid = OrderToPayment::where('order_id', $order_id)->sum('amount');
        
        if ($totalPaid >= $order->grand_total) {
            $order->payment_status = 'PAID';
            $order->amount_paid = $order->grand_total;
            $order->order_complete = 'DONE';
            $order->order_status = 'COMPLETED';

            // Mark Bar KOT items as SERVED and Restaurant Kitchen items as DONE
            $servedBarItems = OrderItems::where('order_id', $order->id)
                ->where(function($q) {
                    $q->whereNotNull('bar_variation_id')
                      ->orWhere('vat_rate', '>', 0)
                      ->orWhereHas('subcategory', function($sq) {
                          $sq->where('food_type', 'BAR');
                      });
                })
                ->get();
            foreach ($servedBarItems as $sItem) {
                $sItem->order_status = 'SERVED';
                $sItem->save();
                $sItem->deductBarStock();
            }

            OrderItems::where('order_id', $order->id)
                ->whereNull('bar_variation_id')
                ->where(function($q) {
                    $q->whereNull('vat_rate')->orWhere('vat_rate', 0);
                })
                ->where(function($q) {
                    $q->whereNull('subcategory_id')
                      ->orWhereHas('subcategory', function($sq) {
                          $sq->where('food_type', '!=', 'BAR');
                      });
                })
                ->update(['order_status' => 'DONE']);
        } elseif ($totalPaid > 0) {
            $order->payment_status = 'PARTIAL';
            $order->amount_paid = $totalPaid;
        }
        
        $order->save();
        
        if ($order->table_id) {
            $this->updateTableStatus($order->table_id);
        }
        
        // Get updated payments
        $payments = OrderToPayment::where('order_id', $order_id)
            ->orderBy('created_at', 'desc')
            ->get();
        
        return response()->json([
            'success' => true,
            'message' => 'Payment added successfully',
            'payments' => $payments,
            'total_paid' => $totalPaid,
            'balance_due' => $order->grand_total - $totalPaid
        ]);
        
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => $e->getMessage()
        ], 500);
    }
}

/**
 * Delete payment from order
 */
public function deletePayment($payment_id)
{
    try {
        $payment = OrderToPayment::findOrFail($payment_id);
        $order = OrderManage::findOrFail($payment->order_id);
        
        // If cash payment, remove from Cash Drawer
        if (strtoupper($payment->payment_method) === 'CASH') {
            app(CashDrawerService::class)->removeOrderPayment($payment->id);
        }

        $payment->delete();
        
        // Update order payment status
        $totalPaid = OrderToPayment::where('order_id', $order->id)->sum('amount');
        $balanceDue = $order->grand_total - $totalPaid;
        
        if ($totalPaid >= $order->grand_total) {
            $order->payment_status = 'PAID';
            $order->amount_paid = $order->grand_total;
        } elseif ($totalPaid > 0) {
            $order->payment_status = 'PARTIAL';
            $order->amount_paid = $totalPaid;
        } else {
            $order->payment_status = 'PENDING';
            $order->amount_paid = 0;
        }
        
        $order->save();
        
        // Get updated payments
        $payments = OrderToPayment::where('order_id', $order->id)
            ->orderBy('created_at', 'desc')
            ->get();
        
        return response()->json([
            'success' => true,
            'message' => 'Payment deleted successfully',
            'payments' => $payments,
            'total_paid' => $totalPaid,
            'balance_due' => $balanceDue
        ]);
        
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => $e->getMessage()
        ], 500);
    }
}
    /**
     * Generate PDF receipt
     */
    public function pdfReceipt($order_id)
    {
        $order = OrderManage::with(['orderItems.subcategory', 'table', 'restaurant'])->findOrFail($order_id);
        $data = $this->prepareReceiptData($order);

        if (request()->boolean('print_html')) {
            $restaurant = $data['restaurant_details'] ?? $order->restaurant;
            $data['thermal_print_size'] = $restaurant->thermal_print_size ?? '80mm';
            $data['isHtmlPrint'] = true;
            return view('receipt', $data);
        }

        $pdf = $this->buildReceiptPdf($order, $data);

        return $pdf->stream('receipt_' . ($order->order_id ?? $order->id) . '.pdf');
    }

    /**
     * Build thermal receipt PDF sized tightly to the order's content to avoid excess trailing whitespace.
     */
    private function buildReceiptPdf(OrderManage $order, array $data)
    {
        $restaurant = $data['restaurant_details'] ?? $order->restaurant;
        $printSize = $restaurant->thermal_print_size ?? '80mm';
        $is58mm = ($printSize === '58mm');

        $data['thermal_print_size'] = $printSize;
        $data['isHtmlPrint'] = false;

        $itemCount = count($order->orderItems ?? []);
        $hasQr = !empty($restaurant->qr_code_image);
        $hasUpi = !empty($restaurant->upi_id);
        $hasRemarks = !empty($order->remarks) && trim($order->remarks) !== '' && $order->remarks !== 'Rapid Bill Checkout';

        $baseHeight = $is58mm ? 230 : 250;
        $perItemHeight = $is58mm ? 28 : 30;
        $extraHeight = 40 + ($hasQr ? 115 : 0) + ($hasUpi ? 18 : 0) + ($hasRemarks ? 22 : 0);

        $paperWidth = $is58mm ? 164 : 226;
        $paperHeight = max($is58mm ? 300 : 320, $baseHeight + ($itemCount * $perItemHeight) + $extraHeight);

        return Pdf::loadView('receipt', $data)
            ->setPaper([0, 0, $paperWidth, $paperHeight]);
    }

    /**
     * Generate KOT PDF receipt for kitchen
     */
    public function kotPdf($id)
    {
        $item = OrderItems::with(['order.table', 'subcategory.category', 'subcategory.addons'])->findOrFail($id);
        $restaurant_details = RestaurantMaster::where('id', $item->restaurant_id)->first();

        // If this item has a KOT number, get all items belonging to this same KOT
        $kotItems = null;
        if (!empty($item->kot_no)) {
            $kotItems = OrderItems::with(['order.table', 'subcategory.category', 'subcategory.addons'])
                ->where('order_id', $item->order_id)
                ->where('kot_no', $item->kot_no)
                ->get();
        }

        $printSize = $restaurant_details->thermal_print_size ?? '80mm';
        $is58mm = ($printSize === '58mm');

        $data = [
            'item' => $item,
            'items' => $kotItems,
            'restaurant_details' => $restaurant_details,
            'thermal_print_size' => $printSize,
        ];

        $itemCount = $kotItems ? $kotItems->count() : 1;
        $paperWidth = $is58mm ? 164 : 226;
        $paperHeight = max($is58mm ? 300 : 350, ($is58mm ? 160 : 200) + ($itemCount * ($is58mm ? 38 : 45)));

        $pdf = Pdf::loadView('invoice_kot', $data)
            ->setPaper([0, 0, $paperWidth, $paperHeight]);

        return $pdf->stream('kot_' . ($item->kot_no ?? $item->id) . '.pdf');
    }

    /**
     * Show payment page
     */
    public function paymentPage($order_id)
    {
        $order = OrderManage::with('orderItems', 'table')->findOrFail($order_id);
        return view('order.payment', compact('order'));
    }

    /**
     * Submit payment
     */
    public function submitPayment(Request $request, $order_id)
    {
        $request->validate([
            'payment_method' => 'required',
            'payment_status' => 'required|in:PENDING,PAID',
        ]);

        DB::transaction(function() use ($request, $order_id) {
            $order = OrderManage::findOrFail($order_id);
            $order->payment_method = $request->payment_method;
            $order->remarks = $request->remarks;
            $order->payment_status = $request->payment_status;
            
            if ($request->payment_status == 'PAID') {
                $order->amount_paid = $order->grand_total;
                $order->order_complete = 'DONE';
                $order->order_status = 'COMPLETED';

                // Mark Bar KOT items as SERVED and Restaurant Kitchen items as DONE
                $servedBarItems = OrderItems::where('order_id', $order->id)
                    ->where(function($q) {
                        $q->whereNotNull('bar_variation_id')
                          ->orWhere('vat_rate', '>', 0)
                          ->orWhereHas('subcategory', function($sq) {
                              $sq->where('food_type', 'BAR');
                          });
                    })
                    ->get();
                foreach ($servedBarItems as $sItem) {
                    $sItem->order_status = 'SERVED';
                    $sItem->save();
                    $sItem->deductBarStock();
                }

                OrderItems::where('order_id', $order->id)
                    ->whereNull('bar_variation_id')
                    ->where(function($q) {
                        $q->whereNull('vat_rate')->orWhere('vat_rate', 0);
                    })
                    ->where(function($q) {
                        $q->whereNull('subcategory_id')
                          ->orWhereHas('subcategory', function($sq) {
                              $sq->where('food_type', '!=', 'BAR');
                          });
                    })
                    ->update(['order_status' => 'DONE']);
            }
            
            $order->save();

            if ($order->table_id) {
                $this->updateTableStatus($order->table_id);
            }
        });

        return redirect()->route('order.management.dashboard')
            ->with('success', 'Payment recorded successfully!');
    }

    /**
     * Delete order item
     */
    public function deleteOrderItem($id)
    {
        $item = OrderItems::find($id);
        if ($item) {
            $orderId = $item->order_id;
            $item->delete();
            if ($orderId) {
                $order = OrderManage::find($orderId);
                if ($order) {
                    $order->recalculateTotals();
                }
            }
            return response()->json(['success' => true]);
        }
        return response()->json(['success' => false, 'message' => 'Item not found']);
    }

    /**
     * Kitchen view (Food items only - excluding bar items)
     */
    public function kitchen(Request $request)
    {
        $restaurantId = auth()->user()->restaurant_id;
        $data['tables'] = TableManage::where('restaurant_id', $restaurantId)
            ->where('status', 'A')
            ->get();

        $query = OrderItems::with(['order', 'subcategory.addons', 'subcategory.category', 'order.table'])
            ->where('restaurant_id', $restaurantId)
            ->whereNull('bar_variation_id')
            ->where(function($q) {
                $q->whereNull('vat_rate')->orWhere('vat_rate', 0);
            })
            ->where(function($q) {
                $q->whereNull('subcategory_id')
                  ->orWhereHas('subcategory', function($sq) {
                      $sq->where(function($q2) {
                          $q2->whereNull('food_type')->orWhere('food_type', '!=', 'BAR');
                      })->whereDoesntHave('category', function($cq) {
                          $cq->where('category_type', 'BAR');
                      });
                  });
            });

        // Always default to last 2 days (yesterday 00:00:00 to today 23:59:59) if from_date / to_date not provided
        if ($request->filled('from_date') && $request->filled('to_date')) {
            $fromDate = Carbon::parse($request->from_date)->startOfDay();
            $toDate = Carbon::parse($request->to_date)->endOfDay();
            $query->whereBetween('created_at', [$fromDate, $toDate]);
        } elseif ($request->filled('from_date')) {
            $fromDate = Carbon::parse($request->from_date)->startOfDay();
            $query->where('created_at', '>=', $fromDate);
        } elseif ($request->filled('to_date')) {
            $toDate = Carbon::parse($request->to_date)->endOfDay();
            $query->where('created_at', '<=', $toDate);
        } else {
            // Default: last 2 days
            $fromDate = Carbon::now()->subDays(1)->startOfDay();
            $toDate = Carbon::now()->endOfDay();
            $query->whereBetween('created_at', [$fromDate, $toDate]);
        }

        if ($request->filled('status') && $request->status != 'all') {
            $query->where('order_status', $request->status);
        }

        if ($request->filled('table_id')) {
            $query->whereHas('order', function($q) use ($request) {
                $q->where('table_id', $request->table_id);
            });
        }

        $orderItems = $query->orderBy('created_at', 'desc')->get();

        // Group into KOT tickets where same KOT number and same Order ID share a single card
        $kotGroups = $orderItems->groupBy(function($item) {
            $kotKey = !empty($item->kot_no) ? $item->kot_no : ('ITEM_' . $item->id);
            return ($item->order_id ?? 0) . '_' . $kotKey;
        })->map(function($items) {
            $first = $items->first();
            
            // Overall status for the KOT card
            $statuses = $items->pluck('order_status')->unique()->toArray();
            if (count($statuses) === 1) {
                $overallStatus = $statuses[0];
            } elseif (in_array('PENDING', $statuses)) {
                $overallStatus = 'PENDING';
            } elseif (in_array('COOKING', $statuses)) {
                $overallStatus = 'COOKING';
            } else {
                $overallStatus = 'DONE';
            }

            $isDeliveryKot = strtoupper(@$first->order->order_type ?? '') === 'DELIVERY' || !empty(@$first->order->delivery_address);

            return (object) [
                'card_id' => 'kot_' . ($first->kot_no ? preg_replace('/[^a-zA-Z0-9_-]/', '_', $first->kot_no) : $first->id) . '_' . ($first->order_id ?? 0),
                'order_id' => $first->order_id,
                'order_no' => @$first->order->order_id ?? $first->order_id,
                'kot_no' => $first->kot_no,
                'table_name' => $isDeliveryKot ? 'Home Delivery' : (@$first->order->table->name ?? 'Take Away'),
                'is_takeaway' => !$isDeliveryKot && empty(@$first->order->table),
                'is_delivery' => $isDeliveryKot,
                'delivery_address' => @$first->order->delivery_address,
                'created_at' => $first->created_at,
                'status' => $overallStatus,
                'items' => $items,
                'item_ids' => $items->pluck('id')->toArray(),
                'primary_item_id' => $first->id,
                'total_quantity' => $items->sum('quantity'),
                'total_dishes' => $items->count(),
            ];
        });

        $data['OrderItems'] = $orderItems;
        $data['kotGroups'] = $kotGroups;
        $data['from_date'] = $request->from_date ?? Carbon::now()->subDays(1)->format('Y-m-d');
        $data['to_date'] = $request->to_date ?? Carbon::now()->format('Y-m-d');
        $data['selected_status'] = $request->status ?? 'all';
        $data['selected_table'] = $request->table_id ?? '';

        return view('kitchen.index', $data);
    }

    /**
     * Update kitchen item status (supports single item, KOT lot by kot_no + order_id, or array of item_ids)
     */
    public function updateKitchenStatus(Request $request)
    {
        $restaurantId = auth()->user()->restaurant_id;

        // 1. By KOT Number + Order ID (updates all dishes in that KOT at once)
        if ($request->filled('kot_no') && $request->filled('order_id')) {
            OrderItems::where('restaurant_id', $restaurantId)
                ->where('order_id', $request->order_id)
                ->where('kot_no', $request->kot_no)
                ->update([
                    'order_status' => $request->order_status,
                    'is_new' => 0
                ]);

            return response()->json([
                'success' => true,
                'message' => 'All dishes in KOT ' . $request->kot_no . ' updated to ' . $request->order_status . '.'
            ]);
        }

        // 2. By Item IDs Array
        if ($request->filled('item_ids') && is_array($request->item_ids)) {
            OrderItems::where('restaurant_id', $restaurantId)
                ->whereIn('id', $request->item_ids)
                ->update([
                    'order_status' => $request->order_status,
                    'is_new' => 0
                ]);

            return response()->json([
                'success' => true,
                'message' => 'Kitchen order status updated to ' . $request->order_status . '.'
            ]);
        }

        // 3. By Single Item ID
        if ($request->filled('id')) {
            $item = OrderItems::where('restaurant_id', $restaurantId)->find($request->id);
            if ($item) {
                if (!empty($item->kot_no)) {
                    // Update all items sharing this KOT number & order_id
                    OrderItems::where('restaurant_id', $restaurantId)
                        ->where('order_id', $item->order_id)
                        ->where('kot_no', $item->kot_no)
                        ->update([
                            'order_status' => $request->order_status,
                            'is_new' => 0
                        ]);
                } else {
                    $item->order_status = $request->order_status;
                    $item->is_new = 0;
                    $item->save();
                }

                return response()->json(['success' => true, 'message' => 'Status updated successfully.']);
            }
        }

        return response()->json(['success' => false, 'message' => 'Item or KOT not found.']);
    }

    /**
     * Refresh orders for kitchen
     */
    public function refreshOrders()
    {
        $newOrdersCount = OrderItems::where('created_at', '>=', Carbon::now()->subSeconds(30))
            ->where('order_status', 'PENDING')
            ->where('is_new', 1)
            ->where('restaurant_id', auth()->user()->restaurant_id)
            ->count();
            
        return response()->json([
            'new_orders' => $newOrdersCount > 0,
            'count' => $newOrdersCount
        ]);
    }

    /**
     * Generate the next KOT number for a restaurant
     */
    private function generateKOTNumber($restaurantId)
    {
        $todayDateStr = Carbon::now()->format('ymd');
        $nextSequence = 1;

        // Find the latest KOT number generated today for this restaurant
        $latestItem = OrderItems::where('restaurant_id', $restaurantId)
            ->whereNotNull('kot_no')
            ->where('kot_no', 'like', "KOT-{$todayDateStr}-%")
            ->orderBy('id', 'desc')
            ->first();

        // If none found for today with prefix, fallback to latest overall item
        if (!$latestItem) {
            $latestItem = OrderItems::where('restaurant_id', $restaurantId)
                ->whereNotNull('kot_no')
                ->orderBy('id', 'desc')
                ->first();
        }

        if ($latestItem && preg_match('/KOT-(\d{6})-(\d+)/', $latestItem->kot_no, $matches)) {
            $latestDateStr = $matches[1];
            $latestSequence = intval($matches[2]);
            if ($latestDateStr === $todayDateStr) {
                $nextSequence = $latestSequence + 1;
            }
        }
        
        return "KOT-{$todayDateStr}-" . str_pad($nextSequence, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Release or update table status based on remaining active orders
     */
    private function updateTableStatus($tableId, $excludeOrderId = null)
    {
        if (!$tableId) return;
        
        $query = OrderManage::where('table_id', $tableId)
            ->where('order_complete', '!=', 'DONE');
            
        if ($excludeOrderId) {
            $query->where('id', '!=', $excludeOrderId);
        }
        
        $nextActiveOrder = $query->first();
        
        if ($nextActiveOrder) {
            TableManage::where('id', $tableId)->update([
                'table_status' => 'OCCUPIED',
                'order_id' => $nextActiveOrder->id
            ]);
        } else {
            TableManage::where('id', $tableId)->update([
                'table_status' => 'AVAILABLE',
                'order_id' => null
            ]);
        }
    }

    /**
     * Get short prefix from restaurant name
     */
    private function getRestaurantPrefix($restaurantId)
    {
        $restaurant = RestaurantMaster::find($restaurantId);
        $prefix = $restaurant ? strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $restaurant->name), 0, 3)) : 'ORD';
        return empty($prefix) ? 'ORD' : $prefix;
    }
}