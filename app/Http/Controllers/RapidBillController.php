<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\DishAddon;
use App\Models\TableManage;
use App\Models\Category;
use App\Models\SubCategory;
use App\Models\OrderManage;
use App\Models\OrderItems;
use App\Models\OrderToPayment;
use App\Models\RestaurantMaster;
use App\Services\CashDrawerService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RapidBillController extends Controller
{
    /**
     * Display the ultra-fast one-page Rapid Bill POS interface.
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $activeRestId = $user->restaurant_id;

        $restaurant = RestaurantMaster::find($activeRestId);
        $restaurantGstin = $restaurant->gstin ?? null;
        $restaurantGstPercentage = floatval($restaurant->gst_percentage ?? 0);
        $gstPercentage = $restaurantGstPercentage;
        $isGstEnabled = !empty($restaurantGstin) || (!empty($restaurant->is_gst_enable) && $restaurant->is_gst_enable != 0);
        $isGstRegistered = $isGstEnabled;

        // Fetch Food categories (excluding BAR)
        $categories = Category::where('restaurant_id', $activeRestId)
            ->where('status', '!=', 'D')
            ->where(function($q) {
                $q->whereNull('category_type')->orWhere('category_type', '!=', 'BAR');
            })
            ->with(['subcategories' => function($q) use ($activeRestId) {
                $q->where('sub_category.restaurant_id', $activeRestId)
                  ->where('sub_category.status', '!=', 'D')
                  ->where(function($sq) {
                      $sq->whereNull('food_type')->orWhere('food_type', '!=', 'BAR');
                  })
                  ->with(['addons' => function($aq) use ($activeRestId) {
                      $aq->where('dish_addons.restaurant_id', $activeRestId)
                         ->where('dish_addons.status', '!=', 'D');
                  }]);
            }])
            ->orderBy('name', 'asc')
            ->get();

        // Check if restaurant plan has Bar Management enabled
        $isBarEnabled = auth()->check() ? auth()->user()->hasBarAccess() : false;

        if ($isBarEnabled) {
            // Fetch Bar categories with brand and variations (Only Available items)
            $bar_categories = Category::where('restaurant_id', $activeRestId)
                ->where('category_type', 'BAR')
                ->where('status', '!=', 'D')
                ->with(['subcategories' => function($q) use ($activeRestId) {
                    $q->where('sub_category.restaurant_id', $activeRestId)
                      ->where('sub_category.status', 'A')
                      ->with(['brand', 'variations' => function($vq) {
                          $vq->where('status', '!=', 'D')->orderBy('ml', 'asc');
                      }]);
                }])
                ->orderBy('name', 'asc')
                ->get();

            // Fetch all Available Bar Items (liquor products)
            $bar_items = SubCategory::where('restaurant_id', $activeRestId)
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
                ->orderBy('name', 'asc')
                ->get();
        } else {
            $bar_categories = collect();
            $bar_items = collect();
        }

        // Fetch all active restaurant addons
        $restaurant_addons = DishAddon::where('restaurant_id', $activeRestId)
            ->where('status', '!=', 'D')
            ->orderBy('name', 'asc')
            ->get();

        // Fetch all active dining tables
        $tables = TableManage::where('restaurant_id', $activeRestId)
            ->where('status', '!=', 'D')
            ->orderBy('name', 'asc')
            ->get();

        return view('order.rapid_bill', compact(
            'restaurant',
            'restaurantGstin',
            'restaurantGstPercentage',
            'gstPercentage',
            'isGstRegistered',
            'isGstEnabled',
            'categories',
            'bar_categories',
            'bar_items',
            'isBarEnabled',
            'restaurant_addons',
            'tables'
        ));
    }

    /**
     * Offline-capable Invoice Shell for Rapid Bill POS.
     * Cached by Service Worker and hydrated client-side from IndexedDB using ?uuid=<client_uuid>.
     */
    public function offlineInvoice()
    {
        $user = auth()->user();
        $restaurant = RestaurantMaster::find($user->restaurant_id);
        $restaurantGstin = $restaurant->gstin ?? null;
        $gstPercentage = floatval($restaurant->gst_percentage ?? 0);
        $isGstEnabled = !empty($restaurantGstin) || (!empty($restaurant->is_gst_enable) && $restaurant->is_gst_enable != 0);

        return view('order.offline_invoice', compact(
            'restaurant',
            'restaurantGstin',
            'gstPercentage',
            'isGstEnabled'
        ));
    }

    /**
     * Lightweight connectivity & CSRF refresh endpoint for Offline Rapid Bill POS.
     */
    public function ping()
    {
        return response()->json([
            'online'      => true,
            'csrf_token'  => csrf_token(),
            'server_time' => Carbon::now()->toIso8601String(),
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    /**
     * Store and process a rapid bill order with split Cash & UPI payment and KOT tracking.
     */
    public function store(Request $request)
    {
        $user = auth()->user();
        $restaurant = RestaurantMaster::find($user->restaurant_id);

        try {
            $result = $this->processSingleRapidBill($request->all(), $user, $restaurant);
        } catch (\InvalidArgumentException $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        } catch (\Exception $e) {
            Log::error('Rapid Bill Store Exception: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error placing rapid order: ' . $e->getMessage(),
                ], 500);
            }

            return redirect()->back()->with('error', 'Error creating bill: ' . $e->getMessage())->withInput();
        }

        $order = $result['order'];
        $shouldPrint = $result['should_print'];
        $invoiceUrl = $result['invoice_url'];
        $receiptData = $result['receipt_data'];

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success'      => true,
                'duplicate'    => $result['duplicate'],
                'message'      => $result['duplicate'] ? 'Order already synced.' : 'Rapid Bill generated successfully!',
                'order_id'     => $order->id,
                'order_no'     => $order->order_id,
                'kot_no'       => $result['kot_no'],
                'grand_total'  => $result['grand_total'],
                'total_paid'   => $result['total_paid'],
                'cash_amount'  => $result['cash_amount'],
                'upi_amount'   => $result['upi_amount'],
                'print_bill'   => $shouldPrint,
                'invoice_url'  => $invoiceUrl,
                'receipt'      => $receiptData,
                'receipt_data' => $receiptData,
            ]);
        }

        if ($shouldPrint) {
            return redirect($invoiceUrl);
        }

        return redirect()->route('rapid.bill')->with('success', "Order #{$order->order_id} placed successfully!");
    }

    /**
     * Scalable batch synchronization endpoint for offline Rapid Bills.
     * Processes up to 25 bills per request, each inside its own isolated DB transaction
     * with client_uuid idempotency so retries never create duplicates and one bad bill never blocks others.
     */
    public function syncBatch(Request $request)
    {
        $bills = $request->input('bills');
        if (!is_array($bills) || empty($bills)) {
            return response()->json([
                'success' => false,
                'message' => 'No bills supplied in sync batch.',
            ], 422);
        }

        if (count($bills) > 25) {
            return response()->json([
                'success' => false,
                'message' => 'Maximum 25 bills allowed per sync batch. Please chunk requests.',
            ], 422);
        }

        $user = auth()->user();
        $restaurant = RestaurantMaster::find($user->restaurant_id);

        $syncedCount = 0;
        $duplicateCount = 0;
        $failedCount = 0;
        $results = [];

        foreach ($bills as $index => $billPayload) {
            if (!is_array($billPayload)) {
                $failedCount++;
                $results[] = [
                    'index'       => $index,
                    'client_uuid' => null,
                    'status'      => 'failed',
                    'message'     => 'Invalid bill payload format.',
                ];
                continue;
            }

            $clientUuid = isset($billPayload['client_uuid']) ? trim((string) $billPayload['client_uuid']) : null;

            try {
                $res = $this->processSingleRapidBill($billPayload, $user, $restaurant);
                $order = $res['order'];

                if ($res['duplicate']) {
                    $duplicateCount++;
                    $results[] = [
                        'index'       => $index,
                        'client_uuid' => $clientUuid,
                        'status'      => 'duplicate',
                        'order_id'    => $order->id,
                        'order_no'    => $order->order_id,
                        'kot_no'      => $res['kot_no'],
                        'grand_total' => $res['grand_total'],
                        'invoice_url' => $res['invoice_url'],
                    ];
                } else {
                    $syncedCount++;
                    $results[] = [
                        'index'       => $index,
                        'client_uuid' => $clientUuid,
                        'status'      => 'synced',
                        'order_id'    => $order->id,
                        'order_no'    => $order->order_id,
                        'kot_no'      => $res['kot_no'],
                        'grand_total' => $res['grand_total'],
                        'invoice_url' => $res['invoice_url'],
                    ];
                }
            } catch (\InvalidArgumentException $e) {
                $failedCount++;
                $results[] = [
                    'index'       => $index,
                    'client_uuid' => $clientUuid,
                    'status'      => 'failed',
                    'retryable'   => false,
                    'message'     => $e->getMessage(),
                ];
            } catch (\Throwable $e) {
                Log::error('Rapid Bill Batch Sync Item Failed: ' . $e->getMessage(), [
                    'client_uuid' => $clientUuid,
                    'user_id'     => $user->id,
                ]);
                $failedCount++;
                $results[] = [
                    'index'       => $index,
                    'client_uuid' => $clientUuid,
                    'status'      => 'failed',
                    'retryable'   => true,
                    'message'     => 'Server error syncing bill: ' . $e->getMessage(),
                ];
            }
        }

        return response()->json([
            'success'         => true,
            'synced_count'    => $syncedCount,
            'duplicate_count' => $duplicateCount,
            'failed_count'    => $failedCount,
            'results'         => $results,
            'csrf_token'      => csrf_token(),
        ]);
    }

    /**
     * Core single rapid bill persistence engine shared by real-time store() and offline syncBatch().
     *
     * @throws \InvalidArgumentException on validation failure
     * @throws \Exception on database failure
     */
    private function processSingleRapidBill(array $payload, $user, ?RestaurantMaster $restaurant): array
    {
        $restaurantId = $user->restaurant_id;
        $clientUuid = !empty($payload['client_uuid']) ? substr(trim((string) $payload['client_uuid']), 0, 64) : null;

        // Idempotency guard: if this offline bill was already persisted, return existing order cleanly
        if ($clientUuid) {
            $existingOrder = OrderManage::where('restaurant_id', $restaurantId)
                ->where('client_uuid', $clientUuid)
                ->first();

            if ($existingOrder) {
                $existingKot = OrderItems::where('order_id', $existingOrder->id)->value('kot_no');
                $shouldPrint = !isset($payload['print_bill']) || filter_var($payload['print_bill'], FILTER_VALIDATE_BOOLEAN) || $payload['print_bill'] === '1' || $payload['print_bill'] === 'on' || $payload['print_bill'] === 1;
                $invoiceUrl = route('order.invoice', $existingOrder->id) . ($shouldPrint ? '?autoprint=1&return=rapid_bill' : '?return=rapid_bill');

                return [
                    'duplicate'    => true,
                    'order'        => $existingOrder,
                    'kot_no'       => $existingKot,
                    'grand_total'  => floatval($existingOrder->grand_total),
                    'total_paid'   => floatval($existingOrder->amount_paid),
                    'cash_amount'  => 0,
                    'upi_amount'   => 0,
                    'should_print' => $shouldPrint,
                    'invoice_url'  => $invoiceUrl,
                    'receipt_data' => [
                        'order_id'    => $existingOrder->id,
                        'order_no'    => $existingOrder->order_id,
                        'kot_no'      => $existingKot,
                        'grand_total' => floatval($existingOrder->grand_total),
                    ],
                ];
            }
        }

        // Support both 'items' and 'order_items'
        $rawItems = $payload['items'] ?? $payload['order_items'] ?? [];
        if (!is_array($rawItems) || empty($rawItems)) {
            throw new \InvalidArgumentException('Please add at least one item to generate bill.');
        }

        $restaurantGstin = $restaurant->gstin ?? null;
        $restaurantGstPercentage = floatval($restaurant->gst_percentage ?? 0);
        $isGstRegistered = !empty($restaurantGstin) || (!empty($restaurant->is_gst_enable) && $restaurant->is_gst_enable != 0);

        $orderDiscountPercent = floatval($payload['discount_percentage'] ?? $payload['discount'] ?? 0);
        $requestedOrderType = strtoupper(trim((string) ($payload['order_type'] ?? '')));
        $tableIdInput = $payload['table_id'] ?? null;

        if (in_array($requestedOrderType, ['DELIVERY', 'HOME_DELIVERY', 'HOMEDELIVERY'])) {
            $orderType = 'DELIVERY';
        } elseif ($requestedOrderType === 'DINE_IN') {
            $orderType = 'DINE_IN';
        } else {
            $isTakeaway = empty($tableIdInput) || strtolower((string) ($payload['order_type'] ?? '')) === 'takeaway';
            $orderType = $isTakeaway ? 'TAKEAWAY' : 'DINE_IN';
        }

        // Customer details default fallback for rapid counter billing
        $customerName = trim((string) ($payload['customer_name'] ?? '')) ?: 'Walk-in Customer';
        $customerPhone = trim((string) ($payload['customer_phone'] ?? ''));

        // Optional offline timestamp (preserve original bill creation time when synced later)
        $offlineCreatedAt = null;
        if (!empty($payload['offline_created_at'])) {
            try {
                $parsedTs = Carbon::parse($payload['offline_created_at']);
                if ($parsedTs->lessThanOrEqualTo(Carbon::now()->addMinutes(10))) {
                    $offlineCreatedAt = $parsedTs;
                }
            } catch (\Throwable $e) {
                $offlineCreatedAt = null;
            }
        }
        $billTimestamp = $offlineCreatedAt ?: Carbon::now();

        // 1. Calculate items with GST & Addons
        $calculatedItems = [];
        $originalSubtotal = 0;
        $foodTaxable = 0;
        $liquorTaxable = 0;
        $rawVatSum = 0;

        foreach ($rawItems as $item) {
            $dishId = $item['dish_id'] ?? $item['id'] ?? null;
            $origPrice = floatval($item['price'] ?? 0);
            $qty = floatval($item['quantity'] ?? $item['qty'] ?? 1);
            $itemDiscountPercent = floatval($item['discount_percentage'] ?? $item['item_discount'] ?? 0);
            $selectedAddons = $item['addons'] ?? [];

            // Calculate addons cost and summary with quantity support
            $addonsCost = 0;
            $addonNames = [];
            $cleanAddons = [];
            if (is_array($selectedAddons) && !empty($selectedAddons)) {
                foreach ($selectedAddons as $addon) {
                    $aPrice = floatval($addon['price'] ?? 0);
                    $aQty = max(1, intval($addon['qty'] ?? $addon['quantity'] ?? 1));
                    $aName = trim((string) ($addon['name'] ?? ''));
                    $aId = $addon['id'] ?? null;
                    $addonLineTotal = $aPrice * $aQty;
                    $addonsCost += $addonLineTotal;
                    if ($aName) {
                        $addonNames[] = $aQty > 1 ? "{$aName} x{$aQty}" : $aName;
                        $cleanAddons[] = [
                            'id'       => $aId,
                            'name'     => $aName,
                            'price'    => $aPrice,
                            'qty'      => $aQty,
                            'quantity' => $aQty,
                            'total'    => $addonLineTotal,
                        ];
                    }
                }
            }

            // Fetch dish details if dishId is provided
            $dishName = $item['name'] ?? null;
            $dishObj = null;
            if ($dishId && is_numeric($dishId)) {
                $dishObj = SubCategory::find($dishId);
                if ($dishObj) {
                    if (!$dishName) {
                        $dishName = $dishObj->name;
                    }
                    if ($origPrice <= 0) {
                        $origPrice = floatval($dishObj->price ?? 0);
                    }
                    if ($itemDiscountPercent <= 0 && !isset($item['discount_percentage']) && !isset($item['item_discount'])) {
                        $itemDiscountPercent = floatval($dishObj->discount_percentage ?? 0);
                    }
                }
            }
            if (!$dishName) {
                $dishName = 'Dish Item';
            }

            $isAddonItem = !empty($item['is_addon']) || str_starts_with(strval($dishId ?? ''), 'addon_') || !is_numeric($dishId);

            $isRawDish = !empty($item['is_raw_dish']);
            $weightInKg = isset($item['weight_in_kg']) && $item['weight_in_kg'] !== '' ? floatval($item['weight_in_kg']) : null;
            $weightGram = isset($item['weight_gram']) && $item['weight_gram'] !== '' ? intval($item['weight_gram']) : null;
            $perKgPrice = isset($item['per_kg_price']) && $item['per_kg_price'] !== '' ? floatval($item['per_kg_price']) : null;
            if ($dishObj && $dishObj->is_raw_dish) {
                $isRawDish = true;
                if ($perKgPrice === null || $perKgPrice <= 0) {
                    $perKgPrice = floatval($dishObj->price ?? 0);
                }
            }

            if ($isAddonItem && empty($cleanAddons)) {
                $cleanAddons[] = [
                    'id'        => is_numeric($dishId) ? $dishId : null,
                    'name'      => $dishName ?: 'Add-on',
                    'price'     => $origPrice,
                    'qty'       => 1,
                    'quantity'  => 1,
                    'total'     => $origPrice,
                    'food_type' => $item['food_type'] ?? 'VEG',
                ];
            }

            // Calculation: Dish base price scales with dish qty; addons cost is added separately
            $discountedUnitPrice = $origPrice - ($origPrice * $itemDiscountPercent / 100);
            if ($isAddonItem) {
                $taxableAmount = $discountedUnitPrice * $qty;
                $lineOriginal = $origPrice * $qty;
            } else {
                $taxableAmount = ($discountedUnitPrice * $qty) + $addonsCost;
                $lineOriginal = ($origPrice * $qty) + $addonsCost;
            }

            // Step B: GST / VAT Rate Check
            $vatRate = 0;
            if (isset($item['vat_rate']) && is_numeric($item['vat_rate'])) {
                $vatRate = floatval($item['vat_rate']);
            } elseif ($dishObj && ($dishObj->food_type === 'BAR' || floatval($dishObj->vat_rate ?? 0) > 0)) {
                $vatRate = floatval($dishObj->vat_rate ?? 0);
            }

            if ($vatRate > 0) {
                $gstRate = 0;
                $liquorTaxable += $taxableAmount;
                $lineVat = ($taxableAmount * $vatRate) / 100;
                $rawVatSum += $lineVat;
            } else {
                $vatRate = 0;
                $lineVat = 0;
                $gstRate = $isGstRegistered ? $restaurantGstPercentage : 0;
                $foodTaxable += $taxableAmount;
            }

            $displayName = $dishName;
            if (!empty($item['bar_variation_name'])) {
                $displayName .= ' (' . $item['bar_variation_name'] . ')';
            } elseif (!empty($addonNames)) {
                $displayName .= ' (' . implode(', ', $addonNames) . ')';
            }

            $calculatedItems[] = [
                'id'                       => $dishId,
                'name'                     => $displayName,
                'dish_name'                => $dishName,
                'addons'                   => $cleanAddons,
                'addons_cost'              => $addonsCost,
                'base_price'               => $origPrice,
                'quantity'                 => $qty,
                'original_price'           => $origPrice,
                'discounted_price'         => $discountedUnitPrice,
                'item_discount_percentage' => $itemDiscountPercent,
                'taxable_amount'           => $taxableAmount,
                'vat_rate'                 => $vatRate,
                'vat_amount'               => $lineVat,
                'bar_variation_id'         => $item['bar_variation_id'] ?? null,
                'bar_variation_name'       => $item['bar_variation_name'] ?? null,
                'bar_variation_ml'         => $item['bar_variation_ml'] ?? null,
                'gst_rate'                 => $gstRate,
                'gst_amount'               => 0,
                'cgst_amount'              => 0,
                'sgst_amount'              => 0,
                'igst_amount'              => 0,
                'total_amount'             => $taxableAmount,
                'is_addon_item'            => $isAddonItem,
                'is_raw_dish'              => $isRawDish,
                'weight_in_kg'             => $weightInKg,
                'weight_gram'              => $weightGram,
                'per_kg_price'             => $perKgPrice,
            ];

            $originalSubtotal += $lineOriginal;
        }

        // 2. Compute Overall Order Discount (Percentage or Fixed) on sum of taxable amounts
        $totalTaxableBeforeOrderDiscount = $foodTaxable + $liquorTaxable;
        $orderDiscountInput = floatval($payload['order_discount'] ?? $payload['discount'] ?? 0);
        $orderDiscountType = strtoupper(trim((string) ($payload['order_discount_type'] ?? $payload['discount_type'] ?? 'FIXED')));
        if (!in_array($orderDiscountType, ['PERCENT', 'FIXED'])) {
            $orderDiscountType = 'FIXED';
        }

        if ($orderDiscountType === 'PERCENT') {
            $orderDiscountPercent = max(0, min(100, $orderDiscountInput));
            $orderDiscountAmount = ($totalTaxableBeforeOrderDiscount * $orderDiscountPercent) / 100;
        } else {
            $orderDiscountAmount = max(0, min($totalTaxableBeforeOrderDiscount, $orderDiscountInput));
            $orderDiscountPercent = $totalTaxableBeforeOrderDiscount > 0 ? round(($orderDiscountAmount / $totalTaxableBeforeOrderDiscount) * 100, 2) : 0;
        }

        // Apply overall discount to taxable amounts before tax
        $foodRatio = $totalTaxableBeforeOrderDiscount > 0 ? ($foodTaxable / $totalTaxableBeforeOrderDiscount) : 1;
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

        $grandTotalRaw = $netTotalTaxable + $totalGst + $totalVat;
        $isRoundOffEnabled = $restaurant ? $restaurant->isRoundOffEnabled() : true;
        $finalTotal = $isRoundOffEnabled ? round($grandTotalRaw) : round($grandTotalRaw, 2);
        $roundOff = $isRoundOffEnabled ? ($finalTotal - $grandTotalRaw) : 0;

        // 3. Payment Split Breakdown
        $cashAmount = max(0, floatval($payload['cash_amount'] ?? 0));
        $upiAmount = max(0, floatval($payload['upi_amount'] ?? 0));
        $totalPaidInput = $cashAmount + $upiAmount;

        // Auto-fill full payment if user did not specify split but completed transaction
        if ($totalPaidInput <= 0) {
            $cashAmount = $finalTotal;
            $totalPaidInput = $finalTotal;
        } elseif ($totalPaidInput > ($finalTotal + 0.01)) {
            throw new \InvalidArgumentException(
                'Total payment amount (₹' . number_format($totalPaidInput, 2) . ') cannot exceed the Grand Total of ₹' . number_format($finalTotal, 2) . '.'
            );
        }

        $paymentStatus = 'PENDING';
        if ($totalPaidInput >= $finalTotal) {
            $paymentStatus = 'PAID';
        } elseif ($totalPaidInput > 0) {
            $paymentStatus = 'PARTIAL';
        }

        $paymentMethodLabel = 'CASH';
        if ($cashAmount > 0 && $upiAmount > 0) {
            $paymentMethodLabel = 'SPLIT (CASH + UPI)';
        } elseif ($upiAmount > 0) {
            $paymentMethodLabel = 'UPI';
        }

        // 4. Generate Order & KOT Numbers inside transaction
        DB::beginTransaction();

        try {
            $todayCount = OrderManage::withTrashed()
                ->where('restaurant_id', $restaurantId)
                ->whereDate('created_at', $billTimestamp->toDateString())
                ->count() + 1;
            $prefix = $this->getRestaurantPrefix($restaurantId);
            $dateStr = $billTimestamp->format('ymd');
            $orderNo = "{$prefix}-{$dateStr}-" . str_pad($todayCount, 3, '0', STR_PAD_LEFT);
            while (OrderManage::withTrashed()->where('restaurant_id', $restaurantId)->where('order_id', $orderNo)->exists()) {
                $todayCount++;
                $orderNo = "{$prefix}-{$dateStr}-" . str_pad($todayCount, 3, '0', STR_PAD_LEFT);
            }
            $kotNo = $this->generateKOTNumber($restaurantId);

            // Save Order
            $order = new OrderManage();
            $order->restaurant_id = $restaurantId;
            $order->user_id = $user->id;
            $order->customer_name = $customerName;
            $order->customer_phone = $customerPhone;
            $order->order_id = $orderNo;
            $order->client_uuid = $clientUuid;
            $order->offline_created_at = $offlineCreatedAt;
            $order->table_id = $orderType === 'DELIVERY' ? null : ($tableIdInput ?: null);
            $order->order_type = $orderType;
            $order->delivery_address = $payload['delivery_address'] ?? null;
            $order->delivery_latitude = !empty($payload['delivery_latitude']) ? floatval($payload['delivery_latitude']) : null;
            $order->delivery_longitude = !empty($payload['delivery_longitude']) ? floatval($payload['delivery_longitude']) : null;
            $order->total_amount = $originalSubtotal;
            $order->taxable_amount = $netTotalTaxable;
            $order->vat_amount = $totalVat;
            $order->gst_amount = $totalGst;
            $order->cgst_amount = $totalCgst;
            $order->sgst_amount = $totalSgst;
            $order->igst_amount = $totalIgst;
            $order->discount = $orderDiscountAmount;
            $order->discount_percentage = $orderDiscountPercent;
            $order->discount_type = $orderDiscountType;
            $order->grand_total = $finalTotal;
            $order->round_off = $roundOff;
            $order->is_gst_bill = $isGstRegistered ? 'YES' : 'NO';
            $order->restaurant_gst_percentage = $restaurantGstPercentage;
            $order->restaurant_gstin = $restaurantGstin;
            $order->amount_paid = min($totalPaidInput, $finalTotal);
            $order->payment_status = $paymentStatus;
            $order->payment_method = $paymentMethodLabel;
            $order->order_complete = ($paymentStatus === 'PAID') ? 'DONE' : 'PENDING';
            $order->order_status = ($paymentStatus === 'PAID') ? 'COMPLETED' : 'PENDING';
            $offlineRefTag = !empty($payload['offline_order_no']) ? ('[Offline Ref: ' . trim((string) $payload['offline_order_no']) . ']') : '';
            $baseRemarks = trim((string) ($payload['remarks'] ?? ''));
            $order->remarks = trim($baseRemarks . ($offlineRefTag ? ($baseRemarks ? ' ' : '') . $offlineRefTag : '')) ?: null;
            if ($offlineCreatedAt) {
                $order->created_at = $offlineCreatedAt;
            }
            $order->save();

            // Save Order Items
            foreach ($calculatedItems as $cItem) {
                $isNumericSubcat = is_numeric($cItem['id']) && intval($cItem['id']) > 0 && empty($cItem['is_addon_item']);

                $orderItem = new OrderItems();
                $orderItem->order_id = $order->id;
                $orderItem->subcategory_id = $isNumericSubcat ? intval($cItem['id']) : null;
                $orderItem->quantity = $cItem['quantity'];
                $orderItem->price = $cItem['original_price'];
                $orderItem->addons = !empty($cItem['addons']) ? $cItem['addons'] : null;
                $orderItem->discounted_price = $cItem['discounted_price'];
                $orderItem->item_discount_percentage = $cItem['item_discount_percentage'];
                $orderItem->taxable_amount = $cItem['taxable_amount'];
                $orderItem->vat_rate = $cItem['vat_rate'] ?? 0;
                $orderItem->vat_amount = $cItem['vat_amount'] ?? 0;
                $orderItem->bar_variation_id = $cItem['bar_variation_id'] ?? null;
                $orderItem->bar_variation_name = $cItem['bar_variation_name'] ?? null;
                $orderItem->bar_variation_ml = $cItem['bar_variation_ml'] ?? null;
                $orderItem->gst_rate = $cItem['gst_rate'];
                $orderItem->gst_amount = $cItem['gst_amount'];
                $orderItem->cgst_amount = $cItem['cgst_amount'];
                $orderItem->sgst_amount = $cItem['sgst_amount'];
                $orderItem->igst_amount = $cItem['igst_amount'];
                $orderItem->total_amount = $cItem['total_amount'];
                $orderItem->is_raw_dish = !empty($cItem['is_raw_dish']);
                $orderItem->weight_in_kg = $cItem['weight_in_kg'] ?? null;
                $orderItem->weight_gram = $cItem['weight_gram'] ?? null;
                $orderItem->per_kg_price = $cItem['per_kg_price'] ?? null;

                $isBar = !empty($cItem['bar_variation_id']) || ($cItem['vat_rate'] ?? 0) > 0;
                if (!$isBar && $isNumericSubcat) {
                    $dCheck = SubCategory::find(intval($cItem['id']));
                    if ($dCheck && $dCheck->food_type === 'BAR') {
                        $isBar = true;
                    }
                }

                // If paid: Bar KOT -> SERVED, Kitchen KOT -> DONE
                $orderItem->order_status = ($paymentStatus === 'PAID') ? ($isBar ? 'SERVED' : 'DONE') : 'PENDING';
                $orderItem->is_new = 1;
                $orderItem->restaurant_id = $restaurantId;
                $orderItem->user_id = $user->id;
                $orderItem->kot_no = $kotNo;
                $orderItem->save();

                if ($orderItem->order_status === 'SERVED') {
                    $orderItem->deductBarStock();
                }
            }

            // Record Payments (Split handling)
            if ($cashAmount > 0) {
                $cashPayment = OrderToPayment::create([
                    'order_id'       => $order->id,
                    'restaurant_id'  => $restaurantId,
                    'amount'         => $cashAmount,
                    'payment_method' => 'CASH',
                    'transaction_no' => null,
                    'remarks'        => !empty($payload['cash_remarks']) ? $payload['cash_remarks'] : null,
                    'payment_date'   => $billTimestamp,
                    'created_by'     => $user->id,
                ]);

                // Sync with Cash Drawer
                app(CashDrawerService::class)->recordOrderPayment($cashPayment, $order);
            }

            if ($upiAmount > 0) {
                $upiRef = !empty($payload['upi_ref']) ? $payload['upi_ref'] : null;
                OrderToPayment::create([
                    'order_id'       => $order->id,
                    'restaurant_id'  => $restaurantId,
                    'amount'         => $upiAmount,
                    'payment_method' => 'UPI',
                    'transaction_no' => $upiRef,
                    'remarks'        => $upiRef ? "Ref: {$upiRef}" : null,
                    'payment_date'   => $billTimestamp,
                    'created_by'     => $user->id,
                ]);
            }

            // Release table if dine-in and paid
            if ($tableIdInput && $orderType !== 'DELIVERY' && $paymentStatus === 'PAID') {
                TableManage::where('id', $tableIdInput)->update([
                    'table_status' => 'AVAILABLE',
                    'order_id'     => null,
                ]);
            }

            DB::commit();

            $shouldPrint = !isset($payload['print_bill']) || filter_var($payload['print_bill'], FILTER_VALIDATE_BOOLEAN) || $payload['print_bill'] === '1' || $payload['print_bill'] === 'on' || $payload['print_bill'] === 1 || $payload['print_bill'] === true;
            $invoiceUrl = route('order.invoice', $order->id) . ($shouldPrint ? '?autoprint=1&return=rapid_bill' : '?return=rapid_bill');

            $receiptData = [
                'restaurant_name' => $restaurant->name ?? 'Restaurant POS',
                'address'         => $restaurant->address ?? '',
                'gstin'           => $restaurantGstin,
                'order_id'        => $order->id,
                'order_no'        => $order->order_id,
                'kot_no'          => $kotNo,
                'date'            => $billTimestamp->format('d M Y, h:i A'),
                'customer'        => $customerName . ($customerPhone ? " ({$customerPhone})" : ''),
                'items'           => array_map(function ($i) {
                    return [
                        'name'  => $i['name'],
                        'qty'   => $i['quantity'],
                        'price' => $i['original_price'],
                        'total' => $i['total_amount'],
                    ];
                }, $calculatedItems),
                'subtotal'       => $originalSubtotal,
                'taxable'        => $netTotalTaxable,
                'gst'            => $totalGst,
                'discount'       => $orderDiscountAmount,
                'grand_total'    => $finalTotal,
                'cash_amount'    => $cashAmount,
                'upi_amount'     => $upiAmount,
                'payments'       => array_values(array_filter([
                    $cashAmount > 0 ? ['method' => 'Cash', 'amount' => $cashAmount] : null,
                    $upiAmount > 0 ? ['method' => 'UPI', 'amount' => $upiAmount] : null,
                ])),
                'payment_status' => $paymentStatus,
            ];

            return [
                'duplicate'    => false,
                'order'        => $order,
                'kot_no'       => $kotNo,
                'grand_total'  => $finalTotal,
                'total_paid'   => $totalPaidInput,
                'cash_amount'  => $cashAmount,
                'upi_amount'   => $upiAmount,
                'should_print' => $shouldPrint,
                'invoice_url'  => $invoiceUrl,
                'receipt_data' => $receiptData,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Generate the next sequential KOT number
     */
    private function generateKOTNumber(int $restaurantId): string
    {
        $todayDateStr = Carbon::now()->format('ymd');
        $nextSequence = 1;

        $latestItem = OrderItems::where('restaurant_id', $restaurantId)
            ->whereNotNull('kot_no')
            ->where('kot_no', 'like', "KOT-{$todayDateStr}-%")
            ->orderBy('id', 'desc')
            ->first();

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
     * Generate restaurant short uppercase prefix
     */
    private function getRestaurantPrefix(int $restaurantId): string
    {
        $restaurant = RestaurantMaster::find($restaurantId);
        $prefix = $restaurant ? strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $restaurant->name), 0, 3)) : 'RB';
        return empty($prefix) ? 'RB' : $prefix;
    }
}
