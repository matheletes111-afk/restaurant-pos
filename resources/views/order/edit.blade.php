<!DOCTYPE html>
<html lang="en">
<head>
  <title>Edit Order #{{ $order->order_id ?? $order->id }} • Bill&Bite POS</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, minimal-ui">

  @include('includes.style')

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Public+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  
  <!-- Font Awesome 6 CDN Loaded after includes.style -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
  
  <!-- External Order Terminal CSS -->
  <link rel="stylesheet" href="{{ asset('admin_template/css/order-terminal.css') }}?v={{ time() }}">
</head>
<body>
@include('includes.sidebar')

@php
  $totalDishesCount = $categories->sum(function($c) { return $c->subcategories->count(); });
@endphp

<div class="pc-container">
  <div class="pc-content">
    
    <!-- Hero Terminal Header -->
    <div class="terminal-header-card">
      <div class="terminal-header-left">
        <a href="{{ route('order.management.dashboard') }}" class="btn-back-floor" title="Back to Floor Dashboard">
          <i class="fa-solid fa-arrow-left"></i>
        </a>
        <div class="terminal-header-meta">
          <span class="terminal-breadcrumb-tag">
            <i class="fa-solid fa-pen-to-square"></i> Edit Order Management
          </span>
          <h1 class="terminal-main-title">
            Order #{{ $order->order_id ?? $order->id }}
            @if($table)
              • {{ $table->name }}
            @endif
          </h1>
        </div>
      </div>

      <div class="d-flex align-items-center gap-2">
        @if(strtoupper($order->order_type ?? '') === 'DELIVERY' || !empty($order->delivery_address))
          <span class="terminal-sub-badge" style="background: rgba(249, 115, 22, 0.16); color: #ea580c; border: 1px solid rgba(249, 115, 22, 0.35);">
            <i class="fa-solid fa-motorcycle"></i> Home Delivery
          </span>
        @elseif($table)
          <span class="terminal-sub-badge terminal-badge-table">
            <i class="fa-solid fa-chair"></i> {{ $table->name }}
          </span>
        @else
          <span class="terminal-sub-badge terminal-badge-takeaway">
            <i class="fa-solid fa-bag-shopping"></i> Takeaway / Parcel
          </span>
        @endif

        <span class="badge bg-warning text-dark font-weight-bold px-3 py-2 rounded-pill">
          <i class="fa-solid fa-circle-dot me-1"></i> {{ strtoupper($order->order_status ?? 'PENDING') }}
        </span>
      </div>
    </div>

    <!-- Alert Messages -->
    @include('includes.message')

    <div class="row g-4">
      
      <!-- Left Main Column -->
      <div class="col-lg-8 col-xl-8">
        
        <!-- Customer & Seating Panel -->
        <div class="pos-panel-card">
          <div class="pos-panel-header">
            <h3 class="pos-panel-title">
              <i class="fa-solid fa-user-check text-primary"></i> Customer &amp; Order Details
            </h3>
            <span class="text-muted small">Bill ID: #{{ $order->order_id ?? $order->id }}</span>
          </div>
          <div class="pos-panel-body">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="pos-form-label">Customer Name</label>
                <input type="text" class="pos-form-control" id="customer_name" value="{{ $order->customer_name }}" readonly style="background:#f1f5f9; cursor:not-allowed;">
              </div>
              <div class="col-md-6">
                <label class="pos-form-label">Customer Mobile</label>
                <input type="tel" class="pos-form-control" id="customer_phone" value="{{ $order->customer_phone ?? '' }}" placeholder="Enter phone number" inputmode="numeric" onkeydown="if(['e','E','+','-','.'].includes(event.key)) event.preventDefault();" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
              </div>
              <input type="hidden" id="table_id" value="{{ $table ? $table->id : '' }}">
            </div>

            @if(strtoupper($order->order_type ?? '') === 'DELIVERY' || !empty($order->delivery_address))
            <!-- Delivery Info Banner -->
            <div class="mt-3 p-3 bg-light rounded-3 border">
              <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="badge bg-success text-white"><i class="fa-solid fa-motorcycle me-1"></i> Home Delivery</span>
                @if($order->delivery_latitude && $order->delivery_longitude)
                  <a href="https://maps.google.com/?q={{ $order->delivery_latitude }},{{ $order->delivery_longitude }}" target="_blank" class="btn btn-xs btn-outline-primary" style="font-size: 0.72rem; padding: 2px 8px; border-radius: 6px;">
                    <i class="fa-solid fa-location-arrow me-1"></i> View in Maps
                  </a>
                @endif
              </div>
              <div class="small text-dark fw-bold mt-1">
                <i class="fa-solid fa-map-pin text-danger me-1"></i> {{ $order->delivery_address ?: 'Address not specified' }}
              </div>
              @if($order->delivery_latitude && $order->delivery_longitude)
                <div class="small text-muted font-monospace mt-1">
                  GPS: {{ number_format($order->delivery_latitude, 6) }}, {{ number_format($order->delivery_longitude, 6) }}
                </div>
              @endif
            </div>
            @endif
          </div>
        </div>

        @if(!empty($isBarEnabled))
        <!-- Menu Mode Switcher (Food vs Bar) - Premium RapidPOS Tab Design -->
        <div class="pos-menu-type-tabs mb-3 d-flex gap-2" style="background:#fff; padding:6px; border-radius:14px; border:1.5px solid var(--pos-border); box-shadow: 0 4px 16px rgba(15, 23, 42, 0.05);">
          <button type="button" class="btn-menu-mode-tab tab-food active" id="btnTabFoodMenu" style="flex:1; padding:10px 18px; border-radius:10px; border:none; font-weight:800; font-size:0.92rem; cursor:pointer; background:linear-gradient(135deg, #ff5e14 0%, #ff8c42 100%); color:#fff; display:flex; align-items:center; justify-content:center; gap:8px; box-shadow: 0 4px 14px rgba(255, 94, 20, 0.28);">
            <i class="fa-solid fa-utensils"></i> Food Menu
            <span class="badge ms-1 bg-white text-dark">{{ $totalDishesCount }}</span>
          </button>
          <button type="button" class="btn-menu-mode-tab tab-bar" id="btnTabBarMenu" style="flex:1; padding:10px 18px; border-radius:10px; border:none; font-weight:800; font-size:0.92rem; cursor:pointer; background:#f1f5f9; color:#1e293b; display:flex; align-items:center; justify-content:center; gap:8px;">
            <i class="fa-solid fa-wine-glass text-warning"></i> Bar &amp; Liquor Menu
            <span class="badge ms-1 bg-warning text-dark">{{ isset($bar_items) ? $bar_items->count() : 0 }}</span>
          </button>
        </div>
        @endif

        <!-- FOOD MENU SECTION -->
        <div id="foodMenuSection">
        <!-- Menu Browser Toolbar -->
        <div class="menu-toolbar-panel">
          <div class="menu-search-wrapper">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" id="nameFilter" class="menu-search-input" placeholder="Search dishes &amp; add more items...">
          </div>
          <select id="vegFilter" class="menu-type-select">
            <option value="">All Dietary Types</option>
            <option value="veg">🌱 Pure Vegetarian</option>
            <option value="non-veg">🍗 Non-Vegetarian</option>
          </select>
        </div>

        <!-- Category Horizontal Tabs & Food Items -->
        <div class="pos-panel-card">
          <div class="pos-panel-body">
            
            <!-- Category Scroll Tabs -->
            <div class="menu-category-tabs">
              <button type="button" class="cat-pill-tab active" data-category-id="all">
                <i class="fa-solid fa-layer-group me-1"></i> All Menu
                <span class="badge bg-light text-dark ms-1" style="font-size: 0.72rem;">{{ $totalDishesCount }}</span>
              </button>
              @foreach($categories as $category)
                <button type="button" class="cat-pill-tab" data-category-id="{{ $category->id }}">
                  <i class="fa-solid fa-utensils me-1"></i> {{ $category->name }}
                  <span class="badge bg-light text-dark ms-1" style="font-size: 0.72rem;">{{ $category->subcategories->count() }}</span>
                </button>
              @endforeach
              @if(isset($restaurant_addons) && $restaurant_addons->count() > 0)
                <button type="button" class="cat-pill-tab tab-addons" data-category-id="addons">
                  <i class="fa-solid fa-puzzle-piece me-1 text-warning"></i> Add-ons
                  <span class="badge bg-warning text-dark ms-1" style="font-size: 0.72rem;">{{ $restaurant_addons->count() }}</span>
                </button>
              @endif
            </div>

            <!-- All Dishes Unified Grid -->
            <div id="dishesContainer">
              <div class="food-items-grid" id="foodItemsGrid">
                @php $hasAnyDishes = false; @endphp
                
                @foreach($categories as $category)
                  @foreach($category->subcategories as $item)
                    @php
                      $hasAnyDishes = true;
                      $isNonVeg = (strtolower($item->food_type ?? 'veg') == 'non-veg');
                      $discount = (float)($item->discount_percentage ?? 0);
                      $finalPrice = $discount > 0 ? ($item->price - ($item->price * $discount / 100)) : $item->price;
                      $isRawDish = !empty($item->is_raw_dish);
                      
                      $mappedAddons = ($item->addons) ? $item->addons->where('status', '!=', 'D')->where('status', '!=', 'I')->values() : collect([]);
                      $availableDishAddons = $mappedAddons;
                      $addonsCount = $availableDishAddons->count();
                    @endphp
                    <div class="food-menu-card food-card" 
                         data-category-id="{{ $category->id }}"
                         data-category-name="{{ strtolower($category->name) }}"
                         data-type="{{ $isNonVeg ? 'non-veg' : 'veg' }}" 
                         data-name="{{ strtolower($item->name) }}">
                      
                      <div>
                        <div class="food-badge-strip">
                          <span class="badge-food-type {{ $isNonVeg ? 'badge-food-nonveg' : 'badge-food-veg' }}">
                            <i class="fa-solid {{ $isNonVeg ? 'fa-drumstick-bite' : 'fa-leaf' }}"></i>
                            {{ $item->food_type ?? 'Veg' }}
                          </span>
                          @if($isRawDish)
                            <span class="badge" style="background:#fef3c7; color:#92400e; border:1px solid #fde68a; font-size:0.65rem; font-weight:800; border-radius:6px;" title="Raw Dish sold by weight (Kg/Grams)">
                              <i class="fa-solid fa-weight-scale me-1"></i>/Kg
                            </span>
                          @endif
                          @if($addonsCount > 0)
                            <span class="badge-addon-pill" title="{{ $addonsCount }} Add-ons available">
                              <i class="fa-solid fa-plus-circle"></i> {{ $addonsCount }} Add-on{{ $addonsCount > 1 ? 's' : '' }}
                            </span>
                          @endif
                          @if($discount > 0)
                            <span class="badge-food-discount">
                              <i class="fa-solid fa-tag"></i> {{ $discount }}% OFF
                            </span>
                          @endif
                        </div>

                        <h4 class="food-item-name">{{ $item->name }}</h4>
                      </div>

                      <div>
                        <div class="food-pricing-row">
                          <span class="price-final">{{ restaurant_currency_symbol() }}{{ number_format($finalPrice, 2) }}</span>
                          @if($isRawDish)
                            <small class="text-muted fw-bold" style="font-size:0.75rem;">/Kg</small>
                          @endif
                          @if($discount > 0)
                            <span class="price-original-del">{{ restaurant_currency_symbol() }}{{ number_format($item->price, 2) }}</span>
                          @endif
                        </div>

                        @if($addonsCount > 0)
                          <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn-add-food add-item-btn flex-grow-1"
                                    data-id="{{ $item->id }}"
                                    data-name="{{ $item->name }}"
                                    data-price="{{ $item->price }}"
                                    data-discount="{{ $discount }}"
                                    data-is-raw="{{ $isRawDish ? '1' : '0' }}"
                                    data-addons='@json($availableDishAddons)'>
                              <i class="fa-solid {{ $isRawDish ? 'fa-scale-balanced' : 'fa-plus' }}"></i> {{ $isRawDish ? 'Weigh & Add' : 'Add' }}
                            </button>
                            <button type="button" class="btn-customize-addons-pos open-addon-modal-btn"
                                    data-id="{{ $item->id }}"
                                    data-name="{{ $item->name }}"
                                    data-price="{{ $item->price }}"
                                    data-discount="{{ $discount }}"
                                    data-addons='@json($availableDishAddons)'
                                    title="Customize with Add-ons">
                              <i class="fa-solid fa-sliders"></i> Add-ons
                            </button>
                          </div>
                        @else
                          <button type="button" class="btn-add-food add-item-btn"
                                  data-id="{{ $item->id }}"
                                  data-name="{{ $item->name }}"
                                  data-price="{{ $item->price }}"
                                  data-discount="{{ $discount }}"
                                  data-is-raw="{{ $isRawDish ? '1' : '0' }}"
                                  data-addons='@json($availableDishAddons)'>
                            <i class="fa-solid {{ $isRawDish ? 'fa-scale-balanced' : 'fa-plus' }}"></i> {{ $isRawDish ? 'Weigh & Add' : 'Add Item' }}
                          </button>
                        @endif
                      </div>
                    </div>
                  @endforeach
                @endforeach

                @if(isset($restaurant_addons) && $restaurant_addons->count() > 0)
                  @foreach($restaurant_addons as $addon)
                    @php
                      $hasAnyDishes = true;
                      $addonPrice = floatval($addon->price ?? 0);
                      $addonFoodType = strtolower($addon->food_type ?? 'veg');
                      $isNonVeg = ($addonFoodType === 'non-veg' || $addonFoodType === 'nonveg');
                    @endphp
                    <div class="food-menu-card food-card addon-card"
                         data-category-id="addons"
                         data-category-name="addons"
                         data-type="{{ $isNonVeg ? 'non-veg' : 'veg' }}"
                         data-name="{{ strtolower($addon->name) }}"
                         data-is-addon="1">
                      <div>
                        <div class="food-badge-strip">
                          <span class="badge-food-type {{ $isNonVeg ? 'badge-food-nonveg' : 'badge-food-veg' }}">
                            <i class="fa-solid {{ $isNonVeg ? 'fa-drumstick-bite' : 'fa-leaf' }}"></i>
                            {{ $addon->food_type ?? 'Veg' }}
                          </span>
                          <span class="badge-addon-pill" style="background: #fff7ed; color: #ea580c; border: 1px solid #fed7aa;">
                            <i class="fa-solid fa-puzzle-piece"></i> Standalone Add-on
                          </span>
                        </div>
                        <h4 class="food-item-name">{{ $addon->name }}</h4>
                      </div>
                      <div>
                        <div class="food-pricing-row">
                          <span class="price-final">{{ restaurant_currency_symbol() }}{{ number_format($addonPrice, 2) }}</span>
                          <span class="small text-muted">/ portion</span>
                        </div>
                        <button type="button" class="btn-add-food btn-add-addon-direct add-addon-direct-btn"
                                data-id="{{ $addon->id }}"
                                data-name="{{ $addon->name }}"
                                data-price="{{ $addonPrice }}"
                                data-food-type="{{ $addon->food_type ?? 'VEG' }}">
                          <i class="fa-solid fa-plus"></i> Add Add-on
                        </button>
                      </div>
                    </div>
                  @endforeach
                @endif
              </div>

              <!-- No Matching Dishes Notice -->
              <div id="noDishesNotice" class="text-center py-5 text-muted" style="display: {{ $hasAnyDishes ? 'none' : 'block' }};">
                <i class="fa-solid fa-utensils fa-3x mb-3 text-muted opacity-50"></i>
                <h5 class="fw-bold text-dark">No Dishes Found</h5>
                <p class="small text-muted mb-0">No menu items match your search or filter selection.</p>
              </div>
            </div>

          </div>
        </div>
        </div><!-- /#foodMenuSection -->

        @if(!empty($isBarEnabled))
        <!-- BAR MENU SECTION (Smooth no-refresh tab) -->
        <div id="barMenuSection" style="display: none;">
          <!-- Bar Menu Browser Toolbar -->
          <div class="menu-toolbar-panel">
            <div class="menu-search-wrapper" style="flex: 1;">
              <i class="fa-solid fa-magnifying-glass"></i>
              <input type="text" id="barNameFilter" class="menu-search-input" placeholder="Search liquor by brand, drink name or category...">
            </div>
          </div>

          <!-- Bar Categories & Items -->
          <div class="pos-panel-card">
            <div class="pos-panel-body">
              <!-- Bar Category Scroll Tabs -->
              <div class="menu-category-tabs" id="barCategoryTabs">
                <button type="button" class="cat-pill-tab bar-cat-pill active" data-bar-category-id="all">
                  <i class="fa-solid fa-wine-bottle me-1 text-warning"></i> All Liquors
                  <span class="badge bg-warning text-dark ms-1" style="font-size: 0.72rem;">{{ isset($bar_items) ? $bar_items->count() : 0 }}</span>
                </button>
                @foreach($bar_categories ?? [] as $bcat)
                  <button type="button" class="cat-pill-tab bar-cat-pill" data-bar-category-id="{{ $bcat->id }}">
                    <i class="fa-solid fa-glass-water me-1"></i> {{ $bcat->name }}
                    <span class="badge bg-light text-dark ms-1" style="font-size: 0.72rem;">{{ $bcat->subcategories->count() }}</span>
                  </button>
                @endforeach
              </div>

              <!-- Bar Items Grid -->
              <div id="barContainer">
                <div class="food-items-grid" id="barItemsGrid">
                  @php $hasAnyBarItems = false; @endphp
                  @foreach($bar_items ?? [] as $bItem)
                    @php
                      $hasAnyBarItems = true;
                      $bBrandName = $bItem->brand->name ?? null;
                      $bCatName = $bItem->category->name ?? 'Liquor';
                      $bVariations = ($bItem->variations && $bItem->variations->count() > 0) 
                          ? $bItem->variations->where('status', '!=', 'D')->sortBy('ml')->values() 
                          : collect([]);
                      $bMinPrice = $bVariations->count() > 0 ? $bVariations->min('price') : $bItem->price;
                      $bVatRate = floatval($bItem->vat_rate ?? 0);
                    @endphp
                    <div class="food-menu-card bar-menu-card"
                         data-bar-category-id="{{ $bItem->category_id }}"
                         data-bar-category-name="{{ strtolower($bCatName) }}"
                         data-bar-name="{{ strtolower($bItem->name . ' ' . ($bBrandName ?? '') . ' ' . $bCatName) }}"
                         data-item='@json($bItem)'>
                      <div>
                        <div class="food-badge-strip">
                          <span class="badge-food-type" style="background:#fef3c7; color:#92400e; border:1px solid #fde68a;">
                            <i class="fa-solid fa-wine-glass"></i> {{ $bCatName }}
                          </span>
                          @if($bVatRate > 0)
                            <span class="badge-addon-pill" style="background:#ecfdf5; color:#047857; border:1px solid #a7f3d0;" title="State VAT Applicable">
                              <i class="fa-solid fa-percent"></i> VAT {{ $bVatRate }}%
                            </span>
                          @endif
                        </div>
                        @if($bBrandName)
                          <div class="text-muted fw-bold text-uppercase" style="letter-spacing:0.04em; font-size:0.68rem; margin-top:3px;">
                            <i class="fa-solid fa-award text-warning me-1"></i>{{ $bBrandName }}
                          </div>
                        @endif
                        <h4 class="food-item-name" style="margin-top:2px;">{{ $bItem->name }}</h4>
                        @if($bVariations->count() > 0)
                          <div class="text-muted small mt-1">
                            <span class="badge bg-light text-dark border">
                              <i class="fa-solid fa-cubes-stacked me-1 text-warning"></i>{{ $bVariations->count() }} Peg / Pour Variations
                            </span>
                          </div>
                        @endif
                      </div>

                      <div>
                        <div class="food-pricing-row">
                          <span class="price-final">From {{ restaurant_currency_symbol() }}{{ number_format($bMinPrice, 2) }}</span>
                          <span class="small text-muted">+ State VAT</span>
                        </div>
                        <button type="button" class="btn-add-food open-bar-variation-btn w-100"
                                style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color:#fff; border:none; box-shadow: 0 4px 12px rgba(245, 158, 11, 0.3);"
                                data-item='@json($bItem)'>
                          <i class="fa-solid fa-wine-glass me-1"></i> Select Peg / Pour
                        </button>
                      </div>
                    </div>
                  @endforeach
                </div>

                <!-- No Bar Items Notice -->
                <div id="noBarNotice" class="text-center py-5 text-muted" style="display: {{ $hasAnyBarItems ? 'none' : 'block' }};">
                  <i class="fa-solid fa-wine-bottle fa-3x mb-3 text-warning opacity-50"></i>
                  <h5 class="fw-bold text-dark">No Bar Items Found</h5>
                  <p class="small text-muted mb-0">No liquor items match your search or category filter.</p>
                </div>
              </div>
            </div>
          </div>
        </div><!-- /#barMenuSection -->
        @endif

        <!-- Existing Order Items Table -->
        <div class="pos-panel-card">
          <div class="pos-panel-header">
            <h3 class="pos-panel-title">
              <i class="fa-solid fa-fire text-warning"></i> Existing Order Items (Active KOTs)
            </h3>
            <span class="badge bg-secondary text-white">{{ count($order->orderItems) }} Fired Items</span>
          </div>

          <div class="pos-panel-body p-0">
            <div class="pos-table-wrap">
              <table class="pos-order-table">
                <thead>
                  <tr>
                    <th>Item &amp; Dish</th>
                    <th class="text-end">Price</th>
                    <th class="text-center">Disc %</th>
                    <th class="text-center">Qty</th>
                    <th class="text-end">Disc Price</th>
                    <th class="text-end">Taxable</th>
                    @if(isset($restaurant_gstin) && $restaurant_gstin)
                      <th class="text-center">GST %</th>
                      <th class="text-end">GST Amt</th>
                    @endif
                    <th class="text-end">Total</th>
                    @if($order->order_status == 'PENDING')
                      <th class="text-center" style="width: 50px;">Action</th>
                    @endif
                  </tr>
                </thead>
                <tbody id="existingItems">
                  @forelse($order->orderItems as $item)
                    @php
                      $itemDiscount = $item->item_discount_percentage ?? 0;
                      $discountedPrice = $item->discounted_price ?? ($item->price - ($item->price * $itemDiscount / 100));
                      $addonsList = $item->addons_list ?? [];
                      $addonsCost = 0;
                      if (!empty($addonsList) && is_array($addonsList)) {
                          foreach ($addonsList as $a) {
                              $addonsCost += (floatval($a['price'] ?? 0) * intval($a['qty'] ?? $a['quantity'] ?? 1));
                          }
                      }
                      $isAddon = empty($item->subcategory_id);
                      $isBar = !empty($item->bar_variation_id) || floatval($item->vat_rate ?? 0) > 0;
                      $vatRate = floatval($item->vat_rate ?? 0);
                      $taxableAmount = $item->taxable_amount ?? ($isAddon ? ($discountedPrice * $item->quantity) : (($discountedPrice * $item->quantity) + $addonsCost));
                      $vatAmount = $item->vat_amount ?? ($vatRate > 0 ? (($taxableAmount * $vatRate) / 100) : 0);
                      $gstAmount = ($vatRate > 0) ? 0 : ($item->gst_amount ?? (($taxableAmount * ($item->gst_rate ?? 0)) / 100));
                      $itemTotal = $item->total_amount ?? ($taxableAmount + $gstAmount + $vatAmount);
                    @endphp
                    <tr data-item-id="{{ $item->id }}"
                        data-base-price="{{ $item->price }}"
                        data-qty="{{ $item->quantity }}"
                        data-addons-cost="{{ $addonsCost }}"
                        data-gst-rate="{{ $item->gst_rate ?? ($is_gst_registered ? $restaurant_gst_percentage : 0) }}"
                        data-vat-rate="{{ $vatRate }}"
                        data-is-bar="{{ $isBar ? '1' : '0' }}"
                        data-is-addon="{{ $isAddon ? '1' : '0' }}">
                      <td>
                        <strong class="text-dark">{{ $item->subcategory->name ?? $item->name ?? 'Dish Item' }}</strong>
                        @if($item->is_raw_dish || !empty($item->formatted_weight))
                          <span class="badge ms-1" style="background:#fef3c7; color:#92400e; border:1px solid #fde68a; font-size:0.7rem; font-weight:700;">
                            <i class="fa-solid fa-weight-scale me-1"></i>{{ $item->formatted_weight }}
                          </span>
                        @endif
                        @if(!empty($item->bar_variation_name))
                          <span class="badge bg-warning text-dark ms-1" style="font-size: 0.72rem;"><i class="fa-solid fa-wine-glass me-1"></i>{{ $item->bar_variation_name }}</span>
                        @elseif($isBar)
                          <span class="badge bg-warning text-dark ms-1" style="font-size: 0.72rem;">BAR</span>
                        @endif
                        @if($vatRate > 0)
                          <span class="badge bg-success text-white ms-1" style="font-size: 0.7rem;">VAT {{ $vatRate }}%</span>
                        @endif
                        @if(!empty($item->kot_no))
                          <span class="badge bg-dark text-white ms-1" style="font-size: 0.72rem;">{{ $item->kot_no }}</span>
                        @endif
                        @if(!empty($addonsList) && count($addonsList) > 0 && !$isAddon)
                          <div class="terminal-item-addons-box mt-2">
                            <div class="terminal-addons-header">
                              <span class="terminal-addons-title">
                                <i class="fa-solid fa-plus-circle"></i> Dish Add-ons ({{ count($addonsList) }})
                              </span>
                            </div>
                            <table class="terminal-addons-table">
                              <thead>
                                <tr>
                                  <th>Add-on Name</th>
                                  <th class="text-end">Unit Price</th>
                                  <th class="text-center">Qty</th>
                                  <th class="text-end">Total</th>
                                </tr>
                              </thead>
                              <tbody>
                                @foreach($addonsList as $addon)
                                  @php
                                    $aPrice = floatval($addon['price'] ?? 0);
                                    $aQty = intval($addon['quantity'] ?? $addon['qty'] ?? 1);
                                    $aTotal = $aPrice * $aQty;
                                    $isAddonNonVeg = (strtolower($addon['food_type'] ?? 'veg') === 'non-veg');
                                  @endphp
                                  <tr>
                                    <td>
                                      <span class="badge {{ $isAddonNonVeg ? 'bg-danger' : 'bg-success' }} rounded-circle me-1" style="display: inline-block; width: 7px; height: 7px; padding: 0;"></span>
                                      <strong class="text-dark">{{ $addon['name'] ?? 'Add-on' }}</strong>
                                    </td>
                                    <td class="text-end">{{ restaurant_currency_symbol() }}{{ number_format($aPrice, 2) }}</td>
                                    <td class="text-center fw-bold text-dark">×{{ $aQty }}</td>
                                    <td class="text-end fw-bold text-dark">{{ restaurant_currency_symbol() }}{{ number_format($aTotal, 2) }}</td>
                                  </tr>
                                @endforeach
                              </tbody>
                            </table>
                          </div>
                        @endif
                      </td>
                      <td class="text-end">{{ restaurant_currency_symbol() }}{{ number_format($item->price, 2) }}</td>
                      <td class="text-center">
                        <input type="number" class="item-disc-input existing-item-discount-input" 
                               data-id="{{ $item->id }}" value="{{ $itemDiscount }}" 
                               min="0" max="100" step="any" inputmode="decimal" onkeydown="if(['e','E','+','-'].includes(event.key)) event.preventDefault();">
                        <span class="small text-muted">%</span>
                      </td>
                      <td class="text-center fw-bold">{{ $item->quantity }}</td>
                      <td class="text-end existing-disc-price">{{ restaurant_currency_symbol() }}{{ number_format($discountedPrice, 2) }}</td>
                      <td class="text-end existing-taxable">{{ restaurant_currency_symbol() }}{{ number_format($taxableAmount, 2) }}</td>
                      @if(isset($restaurant_gstin) && $restaurant_gstin)
                        <td class="text-center">{{ $item->gst_rate ?? 0 }}%</td>
                        <td class="text-end existing-gst-amt">{{ restaurant_currency_symbol() }}{{ number_format($gstAmount, 2) }}</td>
                      @endif
                      <td class="text-end fw-bold text-dark existing-total">{{ restaurant_currency_symbol() }}{{ number_format($itemTotal, 2) }}</td>
                      @if($order->order_status == 'PENDING')
                        <td class="text-center">
                          <button type="button" class="btn-remove-row delete-existing" data-id="{{ $item->id }}" title="Delete item from bill">
                            <i class="fa-solid fa-trash"></i>
                          </button>
                        </td>
                      @endif
                    </tr>
                  @empty
                    <tr>
                      <td colspan="10" class="text-center py-4 text-muted">
                        No active items found in this order.
                      </td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Newly Added Items Section -->
        <div class="pos-panel-card" id="newItemsSection">
          <div class="pos-panel-header">
            <h3 class="pos-panel-title">
              <i class="fa-solid fa-plus-circle text-success"></i> Newly Added Items to Fire
            </h3>
            <span id="newItemsCountBadge" class="badge bg-success text-white">0 New Items</span>
          </div>

          <div class="pos-panel-body p-0">
            <div class="pos-table-wrap">
              <table class="pos-order-table" id="newItemsTable">
                <thead>
                  <tr>
                    <th>Item &amp; Dish</th>
                    <th class="text-end">Price</th>
                    <th class="text-center">Disc %</th>
                    <th class="text-center">Qty</th>
                    <th class="text-end">Disc Price</th>
                    <th class="text-end">Taxable</th>
                    @if(isset($restaurant_gstin) && $restaurant_gstin)
                      <th class="text-center">GST %</th>
                      <th class="text-end">GST Amt</th>
                    @endif
                    <th class="text-end">Total</th>
                    <th class="text-center" style="width: 50px;">Action</th>
                  </tr>
                </thead>
                <tbody id="newItemsBody">
                  <!-- Dynamic content injected via JS -->
                </tbody>
              </table>
            </div>

            <div id="emptyNewItems" class="terminal-empty-items">
              <i class="fa-solid fa-circle-plus"></i>
              <h5>No New Items Added Yet</h5>
              <p>Click "+ Add Item" from the food catalog above to append more items to this order.</p>
            </div>
          </div>
        </div>

      </div>

      <!-- Right Column (Sticky Summary) -->
      <div class="col-lg-4 col-xl-4">
        <div class="sticky-summary-dock">
          
          <!-- GST Status Callout -->
          @if(isset($restaurant_gstin) && $restaurant_gstin)
            <div class="gst-status-callout">
              <div>
                <i class="fa-solid fa-file-invoice text-success me-1"></i>
                <strong class="text-success">GST Tax Invoice</strong>
                <div class="small text-muted">GSTIN: {{ $restaurant_gstin }}</div>
              </div>
              <span class="badge bg-success text-white px-2 py-1">Rate: {{ $restaurant_gst_percentage ?? 0 }}%</span>
            </div>
          @else
            <div class="gst-status-callout non-gst">
              <div>
                <i class="fa-solid fa-receipt text-warning me-1"></i>
                <strong style="color: #92400e;">Non-GST Bill</strong>
                <div class="small text-muted">Standard Composite Bill</div>
              </div>
              <span class="badge bg-secondary text-white px-2 py-1">No GST</span>
            </div>
          @endif

          <!-- Quick Action Button Above Order Summary / Bill Calculation -->
          <div class="mb-3">
            <button type="button" class="btn-terminal-save btn-trigger-save-order" id="saveOrderBtnTop">
              @if($order->order_complete == 'DONE')
                <i class="fa-solid fa-circle-check"></i> Done &amp; Checkout Bill
              @elseif(!empty($order->table_id))
                <i class="fa-solid fa-fire"></i> Save &amp; Fire KOT
              @else
                <i class="fa-solid fa-floppy-disk"></i> Save &amp; Update Order
              @endif
            </button>
          </div>

          <!-- Order Summary Card -->
          <div class="summary-details-card">
            <h4 class="pos-panel-title mb-3">
              <i class="fa-solid fa-receipt text-primary"></i> Order Summary
            </h4>

            @php
              $currentDiscType = strtoupper($discount_type ?? $order->discount_type ?? 'FIXED');
              $initialDiscInput = ($currentDiscType === 'PERCENT') ? ($order->discount_percentage ?? 0) : ($order->discount ?? 0);
            @endphp

            <div class="summary-row-item">
              <span class="summary-row-label">Original Subtotal</span>
              <span class="summary-row-val">{{ restaurant_currency_symbol() }}<span id="original_subtotal">{{ number_format($original_subtotal, 2) }}</span></span>
            </div>

            <div class="summary-row-item">
              <span class="summary-row-label">Item Discounts</span>
              <span class="summary-row-val text-success">- {{ restaurant_currency_symbol() }}<span id="item_discount_total">0.00</span></span>
            </div>

            <!-- Overall Order Discount Control Box -->
            <div class="p-2 my-2 rounded" style="background: #f8fafc; border: 1px dashed #cbd5e1;">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <label class="small font-weight-bold mb-0 text-dark" style="font-size: 0.78rem;">
                  <i class="fa-solid fa-tags text-primary me-1"></i> Order Discount
                </label>
                <div class="btn-group btn-group-sm" role="group">
                  <button type="button" class="btn btn-sm {{ $currentDiscType === 'FIXED' ? 'btn-primary active' : 'btn-outline-primary' }} btn-order-disc-type py-0 px-2" data-type="FIXED" id="btnOrderDiscFixed" style="font-size: 0.72rem; height: 22px;">{{ restaurant_currency_symbol() }} Fixed</button>
                  <button type="button" class="btn btn-sm {{ $currentDiscType === 'PERCENT' ? 'btn-primary active' : 'btn-outline-primary' }} btn-order-disc-type py-0 px-2" data-type="PERCENT" id="btnOrderDiscPercent" style="font-size: 0.72rem; height: 22px;">% Percent</button>
                </div>
              </div>
              <div class="input-group input-group-sm">
                <span class="input-group-text bg-white px-2 py-0" id="lblOrderDiscSymbol" style="font-size: 0.78rem; font-weight: 700;">{{ $currentDiscType === 'PERCENT' ? '%' : restaurant_currency_symbol() }}</span>
                <input type="number" step="any" min="0" class="form-control form-control-sm py-0" id="order_discount_input" placeholder="0" value="{{ $initialDiscInput }}" style="font-weight: 600; font-size: 0.85rem; height: 28px;">
                <input type="hidden" id="order_discount_type" value="{{ $currentDiscType }}">
              </div>
            </div>

            <div class="summary-row-item" id="order_discount_row" style="{{ ($discount_amount ?? 0) > 0 ? '' : 'display: none;' }} color: #dc2626;">
              <span class="summary-row-label text-danger" id="order_discount_label">Order Discount{{ ($currentDiscType === 'PERCENT' && ($order->discount_percentage ?? 0) > 0) ? ' (' . ($order->discount_percentage) . '%)' : '' }}:</span>
              <span class="summary-row-val text-danger">- {{ restaurant_currency_symbol() }}<span id="order_discount_amount">{{ number_format($discount_amount ?? 0, 2) }}</span></span>
            </div>

            <div class="summary-row-item">
              <span class="summary-row-label">Taxable Subtotal</span>
              <span class="summary-row-val">{{ restaurant_currency_symbol() }}<span id="total_taxable">{{ number_format($total_taxable, 2) }}</span></span>
            </div>

            @if(isset($restaurant_gstin) && $restaurant_gstin)
              <div class="summary-row-item">
                <span class="summary-row-label">GST Total ({{ $restaurant_gst_percentage ?? 0 }}%)</span>
                <span class="summary-row-val">{{ restaurant_currency_symbol() }}<span id="total_gst">{{ number_format($total_gst, 2) }}</span></span>
              </div>
            @endif

            <div class="summary-row-item" id="vat_row_item" style="{{ ($total_vat ?? 0) > 0 ? '' : 'display: none;' }}">
              <span class="summary-row-label">State VAT (Liquor)</span>
              <span class="summary-row-val text-success">{{ restaurant_currency_symbol() }}<span id="total_vat">{{ number_format($total_vat ?? 0, 2) }}</span></span>
            </div>

            <div class="summary-row-item" id="round_off_item" style="{{ abs($round_off ?? 0) > 0.01 ? '' : 'display: none;' }}">
              <span class="summary-row-label">Round Off</span>
              <span class="summary-row-val" id="round_off">{{ restaurant_currency_symbol() }}{{ number_format($round_off ?? 0, 2) }}</span>
            </div>

            <!-- Grand Final Total Box -->
            <div class="summary-grand-box">
              <span class="grand-label-title">Final Total</span>
              <span class="grand-amount-total">{{ restaurant_currency_symbol() }}<span id="final_total">{{ number_format($final_total, 2) }}</span></span>
            </div>

            <!-- Checkout / Order Status -->
            <div class="mt-4">
              @if(empty($order->table_id) || (isset($order->order_type) && strtoupper($order->order_type) === 'TAKEAWAY'))
                <input type="hidden" id="order_complete" value="DONE">
              @else
                <label class="pos-form-label d-flex align-items-center justify-content-between">
                  <span><i class="fa-solid fa-list-check me-1 text-primary"></i> Order Status &amp; Action</span>
                  <span class="badge bg-light text-dark font-weight-bold" id="statusBadgeTag">
                    {{ $order->order_complete == 'DONE' ? 'Done & Checkout' : 'Running Service' }}
                  </span>
                </label>
                <select class="pos-form-control" id="order_complete">
                  <option value="PENDING" {{ $order->order_complete == 'PENDING' ? 'selected' : '' }}>⏳ Active / Running in Service</option>
                  <option value="DONE" {{ $order->order_complete == 'DONE' ? 'selected' : '' }}>✅ Done &amp; Checkout Bill</option>
                </select>
              @endif
            </div>

            <!-- Instant Checkout Split Payment Box -->
            <div class="checkout-payment-box active-mode" id="checkoutPaymentSection" style="display: {{ (empty($order->table_id) || (isset($order->order_type) && strtoupper($order->order_type) === 'TAKEAWAY') || $order->order_complete == 'DONE') ? 'block' : 'none' }};">
              <div class="payment-box-header">
                <div class="payment-box-title">
                  <i class="fa-solid fa-cash-register text-success"></i> Settlement Mode
                </div>
                <span class="payment-badge-status" id="paymentStatusBadge">
                  @if(($total_paid ?? 0) >= $final_total)
                    Settled Full
                  @else
                    Due {{ restaurant_currency_symbol() }}{{ number_format($balance_due ?? 0, 2) }}
                  @endif
                </span>
              </div>

              @if(($total_paid ?? 0) > 0)
                <div class="d-flex align-items-center justify-content-between mb-2 p-2 rounded" style="background:#f1f5f9; font-size: 0.78rem;">
                  <span class="text-muted"><i class="fa-solid fa-clock-rotate-left me-1"></i> Paid in History:</span>
                  <strong class="text-success">{{ restaurant_currency_symbol() }}{{ number_format($total_paid, 2) }}</strong>
                </div>
              @endif

              <!-- Quick Split Helper Pills -->
              <div class="payment-quick-pills">
                <button type="button" class="btn-quick-split active" id="btnAllCash">
                  <i class="fa-solid fa-money-bill-wave text-success"></i> All Cash
                </button>
                <button type="button" class="btn-quick-split" id="btnAllUpi">
                  <i class="fa-solid fa-qrcode text-primary"></i> All UPI
                </button>
                <button type="button" class="btn-quick-split" id="btnSplitFifty">
                  <i class="fa-solid fa-arrows-split-up-and-left text-warning"></i> 50/50 Split
                </button>
              </div>

              <!-- Payment Inputs: Cash & UPI -->
              <div class="pos-pay-grid">
                <div class="pos-pay-field">
                  <label class="pos-pay-label" for="cash_payment_amount">
                    <span class="method-tag text-success"><i class="fa-solid fa-money-bill-wave"></i> Cash ({{ restaurant_currency_symbol() }})</span>
                  </label>
                  <div class="pos-pay-input-wrap">
                    <span class="pay-currency-prefix">{{ restaurant_currency_symbol() }}</span>
                    <input type="number" step="any" min="0" class="pos-pay-input cash-focus" id="cash_payment_amount" placeholder="0.00" value="0.00" inputmode="decimal" onkeydown="if(['e','E','+','-'].includes(event.key)) event.preventDefault();">
                  </div>
                </div>

                <div class="pos-pay-field">
                  <label class="pos-pay-label" for="upi_payment_amount">
                    <span class="method-tag text-primary"><i class="fa-solid fa-qrcode"></i> UPI ({{ restaurant_currency_symbol() }})</span>
                  </label>
                  <div class="pos-pay-input-wrap">
                    <span class="pay-currency-prefix">{{ restaurant_currency_symbol() }}</span>
                    <input type="number" step="any" min="0" class="pos-pay-input upi-focus" id="upi_payment_amount" placeholder="0.00" value="0.00" inputmode="decimal" onkeydown="if(['e','E','+','-'].includes(event.key)) event.preventDefault();">
                  </div>
                </div>
              </div>

              <div class="payment-split-summary">
                <span>Paying Now: <strong id="totalPayingText">{{ restaurant_currency_symbol() }}0.00</strong></span>
                <span id="balanceDueText">Remaining: <strong>{{ restaurant_currency_symbol() }}0.00</strong></span>
              </div>
            </div>

            <div class="mt-4">
              <button type="button" class="btn-terminal-save" id="saveOrderBtn">
                @if($order->order_complete == 'DONE')
                  <i class="fa-solid fa-circle-check"></i> Done &amp; Checkout Bill
                @elseif(!empty($order->table_id))
                  <i class="fa-solid fa-fire"></i> Save &amp; Fire KOT
                @else
                  <i class="fa-solid fa-floppy-disk"></i> Save &amp; Update Order
                @endif
              </button>
            </div>
          </div>

        </div>
      </div>

    </div>

  </div>
</div>

<!-- Dish Add-on Customization Modal -->
<div class="pos-addon-modal-backdrop" id="addonModalBackdrop" style="display: none;">
  <div class="pos-addon-modal-box">
    <div class="pos-addon-modal-header">
      <div>
        <h4 class="pos-addon-modal-title" id="addonModalDishName">Customize Dish</h4>
        <div class="pos-addon-modal-subtitle">Base Dish Price: {{ restaurant_currency_symbol() }}<span id="addonModalBasePrice">0.00</span></div>
      </div>
      <button type="button" class="btn-close-addon-modal" id="closeAddonModalBtn"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="pos-addon-modal-body" id="addonModalBody">
      <!-- Dynamically rendered add-on options -->
    </div>
    <div class="pos-addon-modal-footer">
      <div class="addon-modal-total-preview">
        <span>Unit Price (Dish + Add-ons):</span>
        <strong id="addonModalFinalItemTotal">{{ restaurant_currency_symbol() }}0.00</strong>
      </div>
      <button type="button" class="btn-confirm-addons" id="btnConfirmAddons">
        <i class="fa-solid fa-check"></i> Add to Order Cart
      </button>
    </div>
  </div>
</div>

<!-- Map Standalone Add-on to Dish in Cart Modal -->
<div class="pos-addon-modal-backdrop" id="mapAddonModalBackdrop" style="display: none;">
  <div class="pos-addon-modal-box" style="max-width: 480px;">
    <div class="pos-addon-modal-header" style="background: #0f172a; color: #fff;">
      <div>
        <h4 class="pos-addon-modal-title text-white" id="mapAddonModalTitle">Map Add-on to Dish</h4>
        <div class="pos-addon-modal-subtitle text-white-50" id="mapAddonModalSubtitle">Select a dish from newly added items</div>
      </div>
      <button type="button" class="btn-close-addon-modal text-white" id="closeMapAddonModalBtn"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="pos-addon-modal-body" style="padding: 16px;">
      <div class="p-3 mb-3 rounded-3" style="background: #fff8f5; border: 1px solid #fed7aa;">
        <div class="d-flex align-items-center justify-content-between">
          <strong class="text-dark" id="mapAddonName" style="font-size: 1rem;">Add-on Name</strong>
          <span class="badge bg-warning text-dark font-monospace fw-bold fs-6" id="mapAddonRate">+{{ restaurant_currency_symbol() }}0.00</span>
        </div>
      </div>
      <label class="fw-bold small text-muted text-uppercase mb-2" style="letter-spacing: 0.05em;">Attach to which dish in order?</label>
      <div class="d-flex flex-column gap-2" id="mapAddonDishesList">
        <!-- Injected via JS -->
      </div>
    </div>
    <div class="pos-addon-modal-footer">
      <button type="button" class="btn btn-secondary w-100 fw-bold" id="cancelMapAddonBtn" style="border-radius: 8px;">
        Cancel
      </button>
    </div>
  </div>
</div>

<!-- Bar Drink Variation Modal -->
<!-- Bar Drink Variation Modal (Multi-Variation with Individual Steppers) -->
<div class="pos-addon-modal-backdrop" id="barVariationModalBackdrop" style="display: none;">
  <div class="pos-addon-modal-box" style="max-width: 580px;">
    <div class="pos-addon-modal-header" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); color: #fff;">
      <div>
        <div class="d-flex align-items-center gap-2 mb-1">
          <span class="badge bg-warning text-dark font-monospace fw-bold" id="barModalCategory">Liquor</span>
          <span class="badge bg-success text-white" id="barModalVatTag">VAT 20%</span>
        </div>
        <h4 class="pos-addon-modal-title text-white mb-0" id="barModalDrinkName">Select Variations &amp; Pegs</h4>
        <div class="pos-addon-modal-subtitle text-white-50" id="barModalBrandName">Brand</div>
      </div>
      <button type="button" class="btn-close-addon-modal text-white" id="closeBarVariationModalBtn"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="pos-addon-modal-body" style="padding: 20px;">
      <div class="d-flex align-items-center justify-content-between mb-2">
        <label class="fw-bold small text-muted text-uppercase mb-0" style="letter-spacing: 0.05em;">Choose Peg / Pour Sizes &amp; Quantities:</label>
        <span class="small text-muted"><i class="fa-solid fa-layer-group me-1 text-warning"></i> Add multiple pegs</span>
      </div>
      <div class="d-flex flex-column gap-2 mb-3" id="barVariationsList" style="max-height: 280px; overflow-y: auto;">
        <!-- Rendered dynamically via JS with individual quantity steppers -->
      </div>

      <!-- Live Calculation Breakdown Box -->
      <div class="p-3 rounded-3" style="background: #fffbeb; border: 1px solid #fde68a;">
        <div class="d-flex justify-content-between text-muted small mb-1">
          <span>Total Selected Drinks:</span>
          <strong class="text-dark"><span id="barModalTotalQty">0</span> pour(s)</strong>
        </div>
        <div class="d-flex justify-content-between text-muted small mb-1">
          <span>Base Taxable Amount:</span>
          <strong class="text-dark font-monospace">{{ restaurant_currency_symbol() }}<span id="barModalTaxableAmt">0.00</span></strong>
        </div>
        <div class="d-flex justify-content-between text-muted small mb-1">
          <span>State VAT (<span id="barModalVatRate">0</span>%):</span>
          <strong class="text-success font-monospace">+{{ restaurant_currency_symbol() }}<span id="barModalVatAmt">0.00</span></strong>
        </div>
        <div class="d-flex justify-content-between fs-6 fw-bold pt-2 border-top" style="border-color: #fef3c7 !important;">
          <span class="text-dark">Total Amount (Incl. VAT):</span>
          <span class="text-warning-dark font-monospace fs-5 text-dark">{{ restaurant_currency_symbol() }}<span id="barModalLineTotal">0.00</span></span>
        </div>
      </div>
    </div>
    <div class="pos-addon-modal-footer">
      <button type="button" class="btn btn-secondary fw-bold" id="cancelBarVariationBtn" style="border-radius: 10px; padding: 10px 18px;">
        Cancel
      </button>
      <button type="button" class="btn btn-warning fw-bold text-dark flex-grow-1" id="confirmBarVariationBtn" style="border-radius: 10px; padding: 10px 20px; background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); border: none; color: #fff;">
        <i class="fa-solid fa-plus-circle me-1"></i> <span id="confirmBarBtnText">Add Variations to Order</span>
      </button>
    </div>
  </div>
</div>

<!-- Raw Dish Weight Entry Modal (Kg & Grams) -->
<div class="pos-addon-modal-backdrop" id="orderEditRawWeightModalBackdrop" style="display: none; z-index: 99999;">
  <div class="pos-addon-modal-box" style="width: 95%; max-width: 460px; margin: auto !important; border-radius: 18px; overflow: hidden;">
    <div class="pos-addon-modal-header" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); color: #fff; padding: 16px 20px;">
      <div>
        <div class="d-flex align-items-center gap-2 mb-1">
          <span class="badge" style="background:#fef3c7; color:#92400e; font-weight: 800; font-size: 0.72rem; padding: 2px 7px; border-radius: 6px;">
            <i class="fa-solid fa-weight-scale me-1"></i> Raw Dish (By Weight)
          </span>
          <span class="badge-food-type badge-food-veg" id="orderEditRawFoodTypeBadge" style="font-size: 0.7rem; padding: 2px 6px;">Veg</span>
        </div>
        <h4 class="pos-addon-modal-title text-white mb-0" id="orderEditRawDishTitle" style="font-size: 1.15rem;">Dish Name</h4>
        <div class="pos-addon-modal-subtitle text-white-50" id="orderEditRawRateText" style="font-size: 0.82rem;">Rate: {{ restaurant_currency_symbol() }}0.00 / Kg</div>
      </div>
      <button type="button" class="btn-close-addon-modal text-white" id="closeOrderEditRawModalBtn"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="pos-addon-modal-body" style="padding: 20px; background: #fff;">
      <div class="mb-3 text-center">
        <label class="form-label text-muted fw-bold small text-uppercase mb-2" style="letter-spacing: 0.05em;">Enter Item Weight:</label>
        <div class="row g-2 align-items-center justify-content-center">
          <div class="col-5">
            <div class="input-group">
              <input type="number" id="orderEditRawKgInput" min="0" step="1" value="0" class="form-control text-center fw-bold" style="font-size: 1.25rem; border-radius: 10px 0 0 10px; font-family: 'Outfit', sans-serif;">
              <span class="input-group-text fw-bold bg-light" style="border-radius: 0 10px 10px 0; font-size: 0.88rem;">Kg</span>
            </div>
          </div>
          <div class="col-1 text-center fw-bold text-muted" style="font-size: 1.2rem;">+</div>
          <div class="col-5">
            <div class="input-group">
              <input type="number" id="orderEditRawGramInput" min="0" max="999" step="50" value="0" class="form-control text-center fw-bold" style="font-size: 1.25rem; border-radius: 10px 0 0 10px; font-family: 'Outfit', sans-serif;">
              <span class="input-group-text fw-bold bg-light" style="border-radius: 0 10px 10px 0; font-size: 0.88rem;">Grams</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Quick Steppers -->
      <div class="d-flex flex-wrap gap-1 justify-content-center mb-3">
        <button type="button" class="btn btn-sm btn-outline-secondary btn-order-edit-quick-raw" data-kg="0" data-g="100" style="font-size: 0.76rem; border-radius: 8px;">+100g</button>
        <button type="button" class="btn btn-sm btn-outline-secondary btn-order-edit-quick-raw" data-kg="0" data-g="250" style="font-size: 0.76rem; border-radius: 8px;">+250g</button>
        <button type="button" class="btn btn-sm btn-outline-secondary btn-order-edit-quick-raw" data-kg="0" data-g="500" style="font-size: 0.76rem; border-radius: 8px;">+500g</button>
        <button type="button" class="btn btn-sm btn-outline-secondary btn-order-edit-quick-raw" data-kg="1" data-g="0" style="font-size: 0.76rem; border-radius: 8px;">+1 Kg</button>
        <button type="button" class="btn btn-sm btn-outline-secondary btn-order-edit-quick-raw" data-kg="2" data-g="0" style="font-size: 0.76rem; border-radius: 8px;">+2 Kg</button>
        <button type="button" class="btn btn-sm btn-outline-danger btn-order-edit-quick-raw-reset" style="font-size: 0.76rem; border-radius: 8px;">Reset</button>
      </div>

      <!-- Calculation Display -->
      <div class="p-3 rounded-3 mb-3" style="background: #f8fafc; border: 1.5px solid #e2e8f0;">
        <div class="d-flex justify-content-between align-items-center mb-1">
          <span class="text-muted small fw-bold">Total Weight:</span>
          <span class="fw-bold text-dark" id="orderEditRawTotalWeightDisplay" style="font-size: 0.95rem;">0 Kg 0 g (0.000 Kg)</span>
        </div>
        <div class="d-flex justify-content-between align-items-center mb-1">
          <span class="text-muted small fw-bold">Base Price / Kg:</span>
          <span class="text-dark font-monospace fw-bold" id="orderEditRawPerKgDisplay">{{ restaurant_currency_symbol() }}0.00 / Kg</span>
        </div>
        <div class="d-flex justify-content-between align-items-center pt-2 border-top" style="border-color: #cbd5e1 !important;">
          <span class="text-dark fw-bold">Calculated Price:</span>
          <span class="text-primary fw-bold font-monospace" id="orderEditRawCalculatedPrice" style="font-size: 1.35rem; font-family: 'Outfit', sans-serif;">{{ restaurant_currency_symbol() }}0.00</span>
        </div>
      </div>
    </div>
    <div class="pos-addon-modal-footer" style="padding: 14px 20px; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; gap: 10px;">
      <button type="button" class="btn btn-secondary fw-bold" id="cancelOrderEditRawBtn" style="border-radius: 10px; padding: 10px 18px;">
        Cancel
      </button>
      <button type="button" class="btn btn-primary fw-bold text-white flex-grow-1" id="confirmOrderEditRawBtn" style="border-radius: 10px; padding: 10px 20px; background: linear-gradient(135deg, #ff5e14 0%, #ff8c42 100%); border: none;">
        <i class="fa-solid fa-cart-plus me-1"></i> Add to Order
      </button>
    </div>
  </div>
</div>

<!-- Luxury Toast Notification -->
<div class="pos-toast" id="toastNotification">
  <i class="fa-solid fa-circle-check text-success"></i>
  <span id="toastMessage">Order updated successfully</span>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
@include('includes.script')

<script>
let newOrderItems = [];
let isGstRegistered = {{ isset($restaurant_gstin) && $restaurant_gstin ? 'true' : 'false' }};
let isRoundOffEnabled = {{ (!isset($is_round_off_enabled) || $is_round_off_enabled) ? 'true' : 'false' }};
let restaurantGstPercentage = {{ $restaurant_gst_percentage ?? 0 }};
let existingSubtotal = {{ $original_subtotal ?? 0 }};
let existingTaxable = {{ $total_taxable ?? 0 }};
let existingGst = {{ $total_gst ?? 0 }};
let currentCustomizingDish = null;
window.POS_RESTAURANT_ADDONS = @json($restaurant_addons ?? []);

function showToast(message, isError = false) {
    let toast = $('#toastNotification');
    toast.find('#toastMessage').text(message);
    
    if (isError) {
        toast.addClass('error');
        toast.find('i').attr('class', 'fa-solid fa-circle-exclamation text-danger');
    } else {
        toast.removeClass('error');
        toast.find('i').attr('class', 'fa-solid fa-circle-check text-success');
    }
    
    toast.addClass('show');
    setTimeout(() => {
        toast.removeClass('show');
    }, 2800);
}

function calculateItemDetails(item) {
    let basePrice = parseFloat(item.price) || 0;
    let qty = parseInt(item.qty) || 1;
    let discountPercent = parseFloat(item.itemDiscount || 0) || 0;
    let isStandaloneAddon = !!item.is_addon;
    let vatRate = parseFloat(item.vat_rate || 0) || 0;
    let isBar = !!(item.is_bar || item.bar_variation_id || vatRate > 0);

    let addonsCost = 0;
    if (!isStandaloneAddon && item.addons && Array.isArray(item.addons)) {
        item.addons.forEach(a => {
            let p = parseFloat(a.price) || 0;
            let q = parseInt(a.qty || a.quantity) || 1;
            addonsCost += (p * q);
        });
    }
    
    let discountedPricePerItem = basePrice - (basePrice * discountPercent / 100);
    let taxableAmount = isStandaloneAddon ? (discountedPricePerItem * qty) : ((discountedPricePerItem * qty) + addonsCost);
    let originalAmount = isStandaloneAddon ? (basePrice * qty) : ((basePrice * qty) + addonsCost);
    let itemDiscountAmount = (basePrice * discountPercent / 100) * qty;

    let vatAmount = 0;
    let gstRate = 0;
    let gstAmount = 0;

    // In India, liquor is exempt from GST and taxed under State VAT
    if (vatRate > 0) {
        vatAmount = (taxableAmount * vatRate) / 100;
        gstRate = 0;
        gstAmount = 0;
    } else {
        gstRate = isGstRegistered ? restaurantGstPercentage : 0;
        gstAmount = (taxableAmount * gstRate) / 100;
    }
    let totalAmount = taxableAmount + gstAmount + vatAmount;
    
    return {
        basePrice: basePrice,
        discountedPricePerItem: discountedPricePerItem,
        taxableAmount: taxableAmount,
        originalAmount: originalAmount,
        vatRate: vatRate,
        vatAmount: vatAmount,
        gstAmount: gstAmount,
        gstRate: gstRate,
        totalAmount: totalAmount,
        itemDiscountAmount: itemDiscountAmount,
        addonsCost: addonsCost,
        isBar: isBar
    };
}

function getItemEffectiveUnitPrice(item) {
    return parseFloat(item.price) || 0;
}

function getExistingTotals() {
    let subtotal = 0;
    let foodTaxable = 0;
    let liquorTaxable = 0;
    let rawVatSum = 0;
    let itemDiscountTotal = 0;
    
    $('#existingItems tr[data-item-id]').each(function() {
        let row = $(this);
        let basePrice = parseFloat(row.attr('data-base-price')) || 0;
        let qty = parseInt(row.attr('data-qty')) || 1;
        let addonsCost = parseFloat(row.attr('data-addons-cost')) || 0;
        let vatRate = parseFloat(row.attr('data-vat-rate')) || 0;
        let isAddon = row.attr('data-is-addon') === '1';
        let discInput = row.find('.existing-item-discount-input');
        let discPercent = parseFloat(discInput.val()) || 0;
        
        let discPrice = basePrice - (basePrice * discPercent / 100);
        let lineTaxable = isAddon ? (discPrice * qty) : ((discPrice * qty) + addonsCost);
        let lineOriginal = isAddon ? (basePrice * qty) : ((basePrice * qty) + addonsCost);
        let lineVat = vatRate > 0 ? ((lineTaxable * vatRate) / 100) : 0;
        let lineItemDisc = (basePrice * discPercent / 100) * qty;
        
        subtotal += lineOriginal;
        if (vatRate > 0) {
            liquorTaxable += lineTaxable;
            rawVatSum += lineVat;
        } else {
            foodTaxable += lineTaxable;
        }
        itemDiscountTotal += lineItemDisc;
    });
    
    return { subtotal, foodTaxable, liquorTaxable, rawVatSum, itemDiscountTotal };
}

function updateSummary() {
    let newOriginalSubtotal = 0;
    let newFoodTaxable = 0;
    let newLiquorTaxable = 0;
    let newRawVatSum = 0;
    let newItemDiscount = 0;
    let newCount = 0;
    
    newOrderItems.forEach(item => {
        let details = calculateItemDetails(item);
        newOriginalSubtotal += details.originalAmount;
        newItemDiscount += details.itemDiscountAmount;
        newCount += item.qty;

        let vatRate = parseFloat(item.vat_rate || 0) || 0;
        if (vatRate > 0) {
            newLiquorTaxable += details.taxableAmount;
            newRawVatSum += details.vatAmount;
        } else {
            newFoodTaxable += details.taxableAmount;
        }
    });
    
    let existing = getExistingTotals();
    
    let totalOriginalSubtotal = existing.subtotal + newOriginalSubtotal;
    let totalFoodTaxable = existing.foodTaxable + newFoodTaxable;
    let totalLiquorTaxable = existing.liquorTaxable + newLiquorTaxable;
    let totalRawVat = existing.rawVatSum + newRawVatSum;
    let totalTaxableBeforeDiscount = totalFoodTaxable + totalLiquorTaxable;
    let totalItemDiscount = existing.itemDiscountTotal + newItemDiscount;
    
    let discountInput = parseFloat($('#order_discount_input').val()) || 0;
    let discountType = $('#order_discount_type').val() || 'FIXED';
    let orderDiscountAmt = 0;
    let orderDiscountPct = 0;

    if (discountType === 'PERCENT') {
        orderDiscountPct = Math.max(0, Math.min(100, discountInput));
        orderDiscountAmt = (totalTaxableBeforeDiscount * orderDiscountPct) / 100;
    } else {
        orderDiscountAmt = Math.max(0, Math.min(totalTaxableBeforeDiscount, discountInput));
        orderDiscountPct = totalTaxableBeforeDiscount > 0 ? ((orderDiscountAmt / totalTaxableBeforeDiscount) * 100) : 0;
    }

    let foodRatio = totalTaxableBeforeDiscount > 0 ? (totalFoodTaxable / totalTaxableBeforeDiscount) : 1;
    let foodDiscount = orderDiscountAmt * foodRatio;
    let liquorDiscount = orderDiscountAmt - foodDiscount;

    let netFoodTaxable = Math.max(0, totalFoodTaxable - foodDiscount);
    let netLiquorTaxable = Math.max(0, totalLiquorTaxable - liquorDiscount);
    let netTotalTaxable = netFoodTaxable + netLiquorTaxable;

    let totalGst = 0;
    if (isGstRegistered && netFoodTaxable > 0 && restaurantGstPercentage > 0) {
        totalGst = (netFoodTaxable * restaurantGstPercentage) / 100;
    }

    let totalVat = 0;
    if (netLiquorTaxable > 0 && totalLiquorTaxable > 0) {
        let effectiveVatRate = totalRawVat / totalLiquorTaxable;
        totalVat = netLiquorTaxable * effectiveVatRate;
    }

    let grandTotal = netTotalTaxable + totalGst + totalVat;
    let finalTotal = isRoundOffEnabled ? Math.round(grandTotal) : parseFloat(grandTotal.toFixed(2));
    let roundOff = isRoundOffEnabled ? (finalTotal - grandTotal) : 0;
    
    $('#original_subtotal').text(totalOriginalSubtotal.toFixed(2));
    $('#item_discount_total').text(totalItemDiscount.toFixed(2));
    $('#total_taxable').text(netTotalTaxable.toFixed(2));
    if (isGstRegistered) {
        $('#total_gst').text(totalGst.toFixed(2));
    }
    if (totalVat > 0) {
        $('#vat_row_item').show();
        $('#total_vat').text(totalVat.toFixed(2));
    } else {
        $('#vat_row_item').hide();
    }

    if (orderDiscountAmt > 0.001) {
        $('#order_discount_row').show();
        let discTitle = discountType === 'PERCENT' ? `Order Discount (${orderDiscountPct.toFixed(1)}%):` : 'Order Discount:';
        $('#order_discount_label').text(discTitle);
        $('#order_discount_amount').text(orderDiscountAmt.toFixed(2));
    } else {
        $('#order_discount_row').hide();
        $('#order_discount_amount').text('0.00');
    }
    
    if (isRoundOffEnabled && Math.abs(roundOff) > 0.01) {
        $('#round_off_item').show();
        $('#round_off').text(`{{ restaurant_currency_symbol() }}${roundOff.toFixed(2)}`);
    } else {
        $('#round_off_item').hide();
    }
    
    $('#final_total').text(finalTotal.toFixed(2));
    $('#newItemsCountBadge').text(newCount + (newCount === 1 ? ' New Item' : ' New Items'));

    // Automatically synchronize cash / upi split payment amounts with remaining net due
    syncPaymentSplit('total_change');
}

let alreadyPaidHistory = {{ (float)($total_paid ?? 0) }};
let userEditedSplit = false;

function syncPaymentSplit(triggerSource = 'none') {
    let finalTotal = parseFloat($('#final_total').text()) || 0;
    let netDue = Math.max(0, finalTotal - alreadyPaidHistory);
    
    let cashInput = $('#cash_payment_amount');
    let upiInput = $('#upi_payment_amount');
    
    let isCheckoutActive = $('#order_complete').val() === 'DONE';
    if (!isCheckoutActive) {
        return;
    }

    // On total change, if user hasn't typed custom amounts, default Cash to the new net due
    if (triggerSource === 'total_change') {
        if (!userEditedSplit) {
            cashInput.val(netDue.toFixed(2));
            upiInput.val('0.00');
        }
    } else if (triggerSource === 'user_input') {
        userEditedSplit = true;
    }

    let cashVal = parseFloat(cashInput.val()) || 0;
    let upiVal = parseFloat(upiInput.val()) || 0;

    let totalPayingNow = cashVal + upiVal;
    let remainingDue = netDue - totalPayingNow;

    $('#totalPayingText').text(`{{ restaurant_currency_symbol() }}${totalPayingNow.toFixed(2)}`);

    let badge = $('#paymentStatusBadge');
    if (netDue <= 0.01) {
        $('#balanceDueText').html('Remaining: <strong class="text-success">{{ restaurant_currency_symbol() }}0.00</strong>');
        badge.attr('class', 'payment-badge-status').text('Settled Full');
    } else if (Math.abs(remainingDue) < 0.01 && totalPayingNow > 0) {
        $('#balanceDueText').html('Remaining: <strong class="text-success">{{ restaurant_currency_symbol() }}0.00</strong>');
        badge.attr('class', 'payment-badge-status').text('Settled Full');
    } else if (remainingDue > 0) {
        $('#balanceDueText').html(`Remaining: <strong class="text-warning">{{ restaurant_currency_symbol() }}${remainingDue.toFixed(2)}</strong>`);
        badge.attr('class', 'payment-badge-status partial').text(`Partial ({{ restaurant_currency_symbol() }}${remainingDue.toFixed(2)} due)`);
    } else if (totalPayingNow === 0) {
        $('#balanceDueText').html(`Remaining: <strong class="text-warning">{{ restaurant_currency_symbol() }}${netDue.toFixed(2)}</strong>`);
        badge.attr('class', 'payment-badge-status partial').text(`Due {{ restaurant_currency_symbol() }}${netDue.toFixed(2)}`);
    } else {
        let change = Math.abs(remainingDue);
        $('#balanceDueText').html(`Change: <strong class="text-primary">{{ restaurant_currency_symbol() }}${change.toFixed(2)}</strong>`);
        badge.attr('class', 'payment-badge-status').text(`Change {{ restaurant_currency_symbol() }}${change.toFixed(2)}`);
    }

    // Update quick pill highlights
    $('.btn-quick-split').removeClass('active');
    if (Math.abs(cashVal - netDue) < 0.01 && upiVal === 0 && netDue > 0) {
        $('#btnAllCash').addClass('active');
    } else if (Math.abs(upiVal - netDue) < 0.01 && cashVal === 0 && netDue > 0) {
        $('#btnAllUpi').addClass('active');
    } else if (Math.abs(cashVal - upiVal) < 1.0 && cashVal > 0 && Math.abs(totalPayingNow - netDue) < 0.01) {
        $('#btnSplitFifty').addClass('active');
    }
}

function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str).replace(/[&<>]/g, function(m) {
        if (m === '&') return '&amp;';
        if (m === '<') return '&lt;';
        if (m === '>') return '&gt;';
        return m;
    });
}

function updateNewItemsTable() {
    let tbody = $('#newItemsBody');
    let emptyState = $('#emptyNewItems');
    
    if (newOrderItems.length === 0) {
        tbody.empty();
        emptyState.show();
        $('#newItemsCountBadge').text('0 New Items');
        updateSummary();
        return;
    }
    
    emptyState.hide();
    tbody.empty();
    $('#newItemsCountBadge').text(`${newOrderItems.length} New Item${newOrderItems.length > 1 ? 's' : ''}`);
    
    newOrderItems.forEach((item, index) => {
        let isStandaloneAddon = !!item.is_addon;
        let details = calculateItemDetails(item);
        let hasAddons = !isStandaloneAddon && item.addons && Array.isArray(item.addons) && item.addons.length > 0;
        
        let addonsHtml = '';
        if (hasAddons) {
            let addonRows = item.addons.map((addon, aIdx) => {
                let aPrice = parseFloat(addon.price) || 0;
                let aQty = parseInt(addon.qty || addon.quantity) || 1;
                let aTotal = aPrice * aQty;
                let isNonVeg = String(addon.food_type || '').toLowerCase() === 'non-veg';
                
                return `
                    <div class="pos-cart-addon-row">
                        <div class="addon-info">
                            <span class="addon-dot ${isNonVeg ? 'nonveg' : 'veg'}"></span>
                            <span class="addon-name" title="${escapeHtml(addon.name)}">${escapeHtml(addon.name)}</span>
                            <span class="addon-unit-rate">{{ restaurant_currency_symbol() }}${aPrice.toFixed(2)}</span>
                        </div>
                        <div class="addon-controls">
                            <div class="addon-stepper">
                                <button type="button" class="addon-step-btn dec-cart-addon-qty" data-item-idx="${index}" data-addon-idx="${aIdx}" title="Decrease">-</button>
                                <span class="addon-step-qty">${aQty}</span>
                                <button type="button" class="addon-step-btn inc-cart-addon-qty" data-item-idx="${index}" data-addon-idx="${aIdx}" title="Increase">+</button>
                            </div>
                            <span class="addon-subtotal">+{{ restaurant_currency_symbol() }}${aTotal.toFixed(2)}</span>
                            <button type="button" class="btn-delete-addon remove-cart-addon" data-item-idx="${index}" data-addon-idx="${aIdx}" title="Remove">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                    </div>
                `;
            }).join('');

            addonsHtml = `
                <div class="pos-cart-addons-box">
                    <div class="pos-cart-addons-title">
                        <span><i class="fa-solid fa-puzzle-piece text-primary"></i> Add-ons (${item.addons.length})</span>
                        <button type="button" class="btn-clear-cart-addons clear-all-addons-btn" data-item-idx="${index}" title="Remove all add-ons">Clear all</button>
                    </div>
                    <div class="pos-cart-addons-list">
                        ${addonRows}
                    </div>
                </div>
            `;
        }
        
        let isBar = !!(item.is_bar || item.bar_variation_id || (parseFloat(item.vat_rate || 0) > 0));
        let hasAvailableAddons = !isStandaloneAddon && !isBar && Array.isArray(item.available_addons) && item.available_addons.length > 0;
        let itemTitleHtml = '';
        if (isBar) {
            itemTitleHtml = `
                <div class="d-flex align-items-center gap-2">
                    <span class="badge" style="background:#fef3c7; color:#92400e; border:1px solid #fde68a; font-size:0.7rem;"><i class="fa-solid fa-wine-glass me-1"></i>BAR</span>
                    <strong class="text-dark" style="font-size: 0.95rem;">${escapeHtml(item.name)}</strong>
                </div>
                ${item.bar_variation_name ? `<div class="small text-muted font-monospace"><i class="fa-solid fa-layer-group me-1 text-warning"></i>${escapeHtml(item.bar_variation_name)} ${item.bar_variation_ml ? `(${item.bar_variation_ml} ml)` : ''}</div>` : ''}
                ${(parseFloat(item.vat_rate || 0) > 0) ? `<div class="small text-success font-monospace">+ State VAT: ${item.vat_rate}%</div>` : ''}
            `;
        } else if (isStandaloneAddon) {
            itemTitleHtml = `<div class="d-flex align-items-center gap-2">
                 <span class="addon-dot ${String(item.food_type || '').toLowerCase() === 'non-veg' ? 'nonveg' : 'veg'}"></span>
                 <strong class="text-dark" style="font-size: 0.95rem;">${escapeHtml(item.name)}</strong>
               </div>`;
        } else if (item.is_raw_dish) {
            let weightParts = [];
            if (item.weight_kg && item.weight_kg > 0) weightParts.push(item.weight_kg + ' kg');
            if (item.weight_gram && item.weight_gram > 0) weightParts.push(item.weight_gram + ' gm');
            let weightStr = weightParts.join(' ');
            if (!weightStr) weightStr = (item.weight_in_kg ? item.weight_in_kg + ' kg' : 'Raw Weight');
            itemTitleHtml = `
                <div>
                    <div class="d-flex align-items-center gap-1">
                        <strong class="text-dark" style="font-size: 0.95rem;">${escapeHtml(item.name)}</strong>
                        <span class="badge ms-1" style="background:#fef3c7; color:#92400e; border:1px solid #fde68a; font-size: 0.65rem; font-weight: 800; padding:1px 5px; border-radius:4px;">
                            <i class="fa-solid fa-weight-scale me-1"></i>${weightStr}
                        </span>
                    </div>
                </div>
            `;
        } else {
            itemTitleHtml = `<div class="d-flex align-items-center justify-content-between">
                 <strong class="text-dark" style="font-size: 0.95rem;">${escapeHtml(item.name)}</strong>
                 ${hasAvailableAddons ? `
                 <button type="button" class="btn-cart-customize-item cart-customize-btn" data-index="${index}" title="Edit add-ons">
                     <i class="fa-solid fa-sliders"></i> ${hasAddons ? 'Edit Add-ons' : '+ Add-ons'}
                 </button>` : ''}
               </div>`;
        }

        let row = `
            <tr data-index="${index}">
                <td>
                    ${itemTitleHtml}
                    ${addonsHtml}
                </td>
                <td class="text-end">
                    <div class="fw-bold text-dark">{{ restaurant_currency_symbol() }}${details.basePrice.toFixed(2)}</div>
                    ${(hasAddons && !isStandaloneAddon) ? `<div class="small text-muted" style="font-size: 0.72rem;">+{{ restaurant_currency_symbol() }}${details.addonsCost.toFixed(2)} Add-ons</div>` : ''}
                </td>
                <td class="text-center">
                    <input type="number" class="item-disc-input item-discount-input" 
                           data-index="${index}" value="${item.itemDiscount || 0}" 
                           min="0" max="100" step="any" inputmode="decimal" onkeydown="if(['e','E','+','-'].includes(event.key)) event.preventDefault();">
                    <span class="small text-muted">%</span>
                </td>
                <td class="text-center">
                    <div class="qty-stepper">
                        <button type="button" class="qty-step-btn decrease-qty" data-index="${index}">-</button>
                        <input type="number" class="qty-step-input qty-input" value="${item.qty}" min="1" step="1" data-index="${index}" inputmode="numeric" onkeydown="if(['e','E','+','-','.'].includes(event.key)) event.preventDefault();" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                        <button type="button" class="qty-step-btn increase-qty" data-index="${index}">+</button>
                    </div>
                </td>
                <td class="text-end">{{ restaurant_currency_symbol() }}${details.discountedPricePerItem.toFixed(2)}</td>
                <td class="text-end">{{ restaurant_currency_symbol() }}${details.taxableAmount.toFixed(2)}</td>`;
        
        if (isGstRegistered) {
            if (details.isBar && details.vatRate > 0) {
                row += `<td class="text-center"><span class="badge bg-success text-white" style="font-size:0.7rem;">VAT ${details.vatRate}%</span></td>
                        <td class="text-end">{{ restaurant_currency_symbol() }}${details.vatAmount.toFixed(2)}</td>`;
            } else {
                row += `<td class="text-center">${details.gstRate}%</td>
                        <td class="text-end">{{ restaurant_currency_symbol() }}${details.gstAmount.toFixed(2)}</td>`;
            }
        }
        
        row += `<td class="text-end fw-bold text-dark">{{ restaurant_currency_symbol() }}${details.totalAmount.toFixed(2)}</td>
                <td class="text-center">
                    <button type="button" class="btn-remove-row delete-new" data-index="${index}" title="Remove dish">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                </td>
              </tr>`;
        tbody.append(row);
    });
    
    updateSummary();
}
window.updateNewItemsTable = updateNewItemsTable;
window.renderNewOrderTable = updateNewItemsTable;

// Category and Food Item Filtering Logic
function applyFoodFilters() {
    let activeTab = $('.cat-pill-tab.active');
    let selectedCatId = String(activeTab.attr('data-category-id') || 'all').trim();
    let vegType = String($('#vegFilter').val() || '').toLowerCase().trim();
    let searchKeyword = String($('#nameFilter').val() || '').toLowerCase().trim();

    let visibleCount = 0;

    $('.food-card').each(function() {
        let cardCatId = String($(this).attr('data-category-id') || '').trim();
        let cardType = String($(this).attr('data-type') || '').toLowerCase().trim();
        let cardName = String($(this).attr('data-name') || '').toLowerCase().trim();

        let matchesCat = (selectedCatId === 'all') || (cardCatId === selectedCatId);
        let matchesType = (!vegType) || (cardType === vegType);
        let matchesName = (!searchKeyword) || (cardName.indexOf(searchKeyword) !== -1);

        if (matchesCat && matchesType && matchesName) {
            $(this).css('display', 'flex');
            visibleCount++;
        } else {
            $(this).css('display', 'none');
        }
    });

    if (visibleCount === 0) {
        $('#noDishesNotice').show();
    } else {
        $('#noDishesNotice').hide();
    }
}

// Update Modal Total Calculation
function updateAddonModalTotal() {
    if (!currentCustomizingDish) return;
    let basePrice = parseFloat(currentCustomizingDish.price) || 0;
    let addonsTotal = 0;
    
    currentCustomizingDish.availableAddons.forEach(addon => {
        let aId = String(addon.id);
        let count = currentCustomizingDish.selectedCounts[aId] || 0;
        let price = parseFloat(addon.price) || 0;
        addonsTotal += (price * count);
    });
    
    let finalItemTotal = basePrice + addonsTotal;
    $('#addonModalFinalItemTotal').text(`{{ restaurant_currency_symbol() }}${finalItemTotal.toFixed(2)}`);
}

// Open Addon Customization Modal
function openAddonModal(dishData) {
    let availableAddons = [];
    let rawAddons = dishData.addons;
    if (typeof rawAddons === 'string') {
        try { 
            let decoded = rawAddons;
            if (decoded.includes('&quot;') || decoded.includes('&#039;') || decoded.includes('&amp;')) {
                let txt = document.createElement('textarea');
                txt.innerHTML = decoded;
                decoded = txt.value;
            }
            availableAddons = JSON.parse(decoded); 
        } catch(e) { 
            availableAddons = []; 
        }
    } else if (Array.isArray(rawAddons)) {
        availableAddons = rawAddons;
    } else if (typeof rawAddons === 'object' && rawAddons !== null) {
        availableAddons = Object.values(rawAddons);
    }

    // Filter only active addons (status !== 'D' and status !== 'I')
    if (Array.isArray(availableAddons)) {
        availableAddons = availableAddons.filter(a => a && a.status !== 'D' && a.status !== 'I');
    } else {
        availableAddons = [];
    }

    if (availableAddons.length === 0) {
        showToast('No active add-ons mapped to this dish.', true);
        return;
    }

    let prefillCounts = {};
    if (dishData.prefillAddons && Array.isArray(dishData.prefillAddons)) {
        dishData.prefillAddons.forEach(pa => {
            let paId = String(pa.id);
            prefillCounts[paId] = parseInt(pa.qty || pa.quantity) || 1;
        });
    }

    currentCustomizingDish = {
        id: dishData.id,
        name: dishData.name,
        price: parseFloat(dishData.price) || 0,
        discount: parseFloat(dishData.discount) || 0,
        cartItemIndex: (dishData.cartItemIndex !== undefined) ? dishData.cartItemIndex : null,
        availableAddons: availableAddons,
        selectedCounts: {}
    };

    availableAddons.forEach(a => {
        let aId = String(a.id);
        currentCustomizingDish.selectedCounts[aId] = prefillCounts[aId] || 0;
    });

    $('#addonModalDishName').text(dishData.name);
    $('#addonModalBasePrice').text(currentCustomizingDish.price.toFixed(2));

    let modalBody = $('#addonModalBody');
    modalBody.empty();

    availableAddons.forEach(addon => {
        let aId = String(addon.id);
        let count = currentCustomizingDish.selectedCounts[aId] || 0;
        let isNonVeg = String(addon.food_type || '').toLowerCase() === 'non-veg';
        let price = parseFloat(addon.price) || 0;
        let lineTotal = price * count;
        
        let addonRow = `
            <div class="pos-addon-selection-row ${count > 0 ? 'is-selected' : ''}" data-addon-id="${addon.id}">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge ${isNonVeg ? 'bg-danger' : 'bg-success'} rounded-circle" style="width: 10px; height: 10px; padding: 0;"></span>
                    <div>
                        <div class="fw-bold text-dark" style="font-size: 0.95rem;">${escapeHtml(addon.name)}</div>
                        <div class="small text-muted">+{{ restaurant_currency_symbol() }}${price.toFixed(2)} / portion</div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <span class="fw-bold text-primary modal-addon-line-total" style="font-size: 0.95rem;">{{ restaurant_currency_symbol() }}${lineTotal.toFixed(2)}</span>
                    <div class="pos-addon-ctrl-wrap" style="padding: 2px 4px;">
                        <button type="button" class="btn-addon-step modal-addon-dec" data-addon-id="${addon.id}">-</button>
                        <span class="addon-qty-num modal-addon-qty-val" data-addon-id="${addon.id}" style="min-width: 24px;">${count}</span>
                        <button type="button" class="btn-addon-step modal-addon-inc" data-addon-id="${addon.id}">+</button>
                    </div>
                </div>
            </div>
        `;
        modalBody.append(addonRow);
    });

    updateAddonModalTotal();
    $('#addonModalBackdrop').addClass('is-open').css('display', 'flex').hide().fadeIn(180);
}

function closeAddonModal() {
    $('#addonModalBackdrop').fadeOut(150, function() {
        $(this).removeClass('is-open');
    });
    currentCustomizingDish = null;
}

let pendingStandaloneAddon = null;

function attachAddonToCartItem(itemIndex, addonData) {
    if (!newOrderItems[itemIndex]) return;
    if (!newOrderItems[itemIndex].addons) newOrderItems[itemIndex].addons = [];

    let existing = newOrderItems[itemIndex].addons.find(a => String(a.id) === String(addonData.id));
    if (existing) {
        existing.qty = (parseInt(existing.qty || existing.quantity) || 1) + 1;
        existing.quantity = existing.qty;
    } else {
        newOrderItems[itemIndex].addons.push({
            id: addonData.id,
            name: addonData.name,
            price: parseFloat(addonData.price) || 0,
            qty: 1,
            quantity: 1,
            food_type: addonData.food_type || 'VEG'
        });
    }

    $('#mapAddonModalBackdrop').fadeOut(150);
    pendingStandaloneAddon = null;
    updateNewItemsTable();
    showToast(`Mapped ${addonData.name} to ${newOrderItems[itemIndex].name}`);
}

$(document).ready(function() {
    // Category pill tab click
    $(document).on('click', '.cat-pill-tab', function(e) {
        e.preventDefault();
        $('.cat-pill-tab').removeClass('active');
        $(this).closest('.cat-pill-tab').addClass('active');
        applyFoodFilters();
    });

    // Search and Veg Filter inputs
    $('#vegFilter, #nameFilter').on('input change keyup', function() {
        applyFoodFilters();
    });

    // Add standalone add-on directly button
    $(document).on('click', '.add-addon-direct-btn', function(e) {
        e.preventDefault();
        let addonId = $(this).data('id');
        let addonName = $(this).data('name');
        let addonPrice = parseFloat($(this).data('price')) || 0;
        let foodType = $(this).data('food-type') || 'VEG';

        let cartKey = 'addon_' + addonId;
        let existing = newOrderItems.find(i => i.id === cartKey || (i.is_addon && i.addon_id == addonId));

        if (existing) {
            existing.qty += 1;
            showToast(`${addonName} quantity increased to ${existing.qty}`);
        } else {
            newOrderItems.push({
                id: cartKey,
                name: addonName,
                price: addonPrice,
                qty: 1,
                itemDiscount: 0,
                is_addon: true,
                addon_id: addonId,
                food_type: foodType,
                addons: [{
                    id: addonId,
                    name: addonName,
                    price: addonPrice,
                    qty: 1,
                    quantity: 1,
                    food_type: foodType
                }]
            });
            showToast(`${addonName} added to order`);
        }
        updateNewItemsTable();
    });

    $(document).on('click', '.btn-map-dish-target', function(e) {
        e.preventDefault();
        let itemIdx = $(this).data('item-index');
        if (pendingStandaloneAddon && itemIdx !== undefined) {
            attachAddonToCartItem(itemIdx, pendingStandaloneAddon);
        }
    });

    $(document).on('click', '#closeMapAddonModalBtn, #cancelMapAddonBtn', function(e) {
        e.preventDefault();
        $('#mapAddonModalBackdrop').fadeOut(150);
        pendingStandaloneAddon = null;
    });

    // Raw Dish Weight Modal Logic (Edit Mode)
    let currentOrderEditRawDish = null;

    function openOrderEditRawModal(dish) {
        currentOrderEditRawDish = dish;
        $('#orderEditRawDishTitle').text(dish.name);
        let isNonVeg = (String(dish.food_type).toLowerCase() === 'non-veg');
        $('#orderEditRawFoodTypeBadge')
            .removeClass('badge-food-veg badge-food-nonveg')
            .addClass(isNonVeg ? 'badge-food-nonveg' : 'badge-food-veg')
            .text(isNonVeg ? 'Non-Veg' : 'Veg');

        let perKg = parseFloat(dish.price) || 0;
        $('#orderEditRawRateText').text('Rate: {{ restaurant_currency_symbol() }}' + perKg.toFixed(2) + ' / Kg');
        $('#orderEditRawPerKgDisplay').text('{{ restaurant_currency_symbol() }}' + perKg.toFixed(2) + ' / Kg');

        $('#orderEditRawKgInput').val(1);
        $('#orderEditRawGramInput').val(0);
        recalculateOrderEditRawModal();
        $('#orderEditRawWeightModalBackdrop').addClass('is-open').css('display', 'flex').hide().fadeIn(150);
    }

    function closeOrderEditRawModal() {
        $('#orderEditRawWeightModalBackdrop').removeClass('is-open').fadeOut(120, function() {
            $(this).css('display', 'none');
        });
        currentOrderEditRawDish = null;
    }

    function recalculateOrderEditRawModal() {
        if (!currentOrderEditRawDish) return;
        let kg = parseInt($('#orderEditRawKgInput').val()) || 0;
        let gram = parseInt($('#orderEditRawGramInput').val()) || 0;
        if (kg < 0) { kg = 0; $('#orderEditRawKgInput').val(0); }
        if (gram < 0) { gram = 0; $('#orderEditRawGramInput').val(0); }

        let totalKg = kg + (gram / 1000);
        let perKg = parseFloat(currentOrderEditRawDish.price) || 0;
        let calculated = Math.round(totalKg * perKg * 100) / 100;

        let weightText = `${kg > 0 ? kg + ' Kg ' : ''}${gram > 0 ? gram + ' g' : ''}`.trim();
        if (!weightText) weightText = '0 g';
        $('#orderEditRawTotalWeightDisplay').text(`${weightText} (${totalKg.toFixed(3)} Kg)`);
        $('#orderEditRawCalculatedPrice').text('{{ restaurant_currency_symbol() }}' + calculated.toFixed(2));
    }

    $(document).on('input change', '#orderEditRawKgInput, #orderEditRawGramInput', function() {
        recalculateOrderEditRawModal();
    });

    $(document).on('click', '.btn-order-edit-quick-raw', function(e) {
        e.preventDefault();
        let addKg = parseInt($(this).data('kg')) || 0;
        let addG = parseInt($(this).data('g')) || 0;
        let curKg = parseInt($('#orderEditRawKgInput').val()) || 0;
        let curG = parseInt($('#orderEditRawGramInput').val()) || 0;

        let newG = curG + addG;
        let carryKg = Math.floor(newG / 1000);
        newG = newG % 1000;
        let newKg = curKg + addKg + carryKg;

        $('#orderEditRawKgInput').val(newKg);
        $('#orderEditRawGramInput').val(newG);
        recalculateOrderEditRawModal();
    });

    $(document).on('click', '.btn-order-edit-quick-raw-reset', function(e) {
        e.preventDefault();
        $('#orderEditRawKgInput').val(0);
        $('#orderEditRawGramInput').val(0);
        recalculateOrderEditRawModal();
    });

    $(document).on('click', '#closeOrderEditRawModalBtn, #cancelOrderEditRawBtn', function(e) {
        e.preventDefault();
        closeOrderEditRawModal();
    });

    $(document).on('click', '#orderEditRawWeightModalBackdrop', function(e) {
        if (e.target === this) {
            closeOrderEditRawModal();
        }
    });

    $(document).on('click', '#confirmOrderEditRawBtn', function(e) {
        e.preventDefault();
        if (!currentOrderEditRawDish) return;
        let kg = parseInt($('#orderEditRawKgInput').val()) || 0;
        let gram = parseInt($('#orderEditRawGramInput').val()) || 0;
        let totalKg = kg + (gram / 1000);

        if (totalKg <= 0) {
            alert('Please enter a weight greater than 0.');
            return;
        }

        let perKg = parseFloat(currentOrderEditRawDish.price) || 0;
        let calculatedPrice = Math.round(totalKg * perKg * 100) / 100;
        let dishName = currentOrderEditRawDish.name;
        let weightText = `${kg > 0 ? kg + ' kg ' : ''}${gram > 0 ? gram + ' gm' : ''}`.trim();
        if (!weightText) weightText = `${totalKg.toFixed(3)} kg`;

        newOrderItems.push({
            id: currentOrderEditRawDish.id,
            dish_id: currentOrderEditRawDish.id,
            name: currentOrderEditRawDish.name,
            price: calculatedPrice,
            qty: 1,
            is_raw_dish: true,
            weight_in_kg: totalKg,
            weight_kg: kg,
            weight_gram: gram,
            per_kg_price: perKg,
            itemDiscount: currentOrderEditRawDish.discount || 0,
            available_addons: currentOrderEditRawDish.addons || [],
            addons: []
        });

        closeOrderEditRawModal();
        showToast(`${dishName} (${weightText}) added to order`);
        updateNewItemsTable();
    });

    // Allow clicking the dish card anywhere to trigger add
    $(document).on('click', '.food-card', function(e) {
        if ($(e.target).closest('.add-item-btn, .open-addon-modal-btn, button, a, input').length) return;
        $(this).find('.add-item-btn').first().trigger('click');
    });

    // Add new item button from dish card
    $(document).on('click', '.add-item-btn', function(e) {
        e.preventDefault();
        let itemId = $(this).data('id');
        let itemName = $(this).data('name');
        let itemPrice = parseFloat($(this).data('price'));
        let itemDiscount = parseFloat($(this).data('discount')) || 0;
        let isRaw = parseInt($(this).data('is-raw')) === 1;
        
        let rawAddons = $(this).attr('data-addons') || $(this).data('addons');
        let availableAddons = [];
        if (typeof rawAddons === 'string') {
            try { availableAddons = JSON.parse(rawAddons); } catch(e) { availableAddons = []; }
        } else if (Array.isArray(rawAddons)) {
            availableAddons = rawAddons;
        }

        if (isRaw) {
            openOrderEditRawModal({
                id: itemId,
                name: itemName,
                price: itemPrice,
                discount: itemDiscount,
                food_type: $(this).closest('.food-card').data('type') || 'veg',
                addons: availableAddons
            });
            return;
        }

        let existingItem = newOrderItems.find(i => i.id == itemId && (!i.addons || i.addons.length === 0));
        
        if (existingItem) {
            existingItem.qty += 1;
            showToast(`${itemName} quantity updated to ${existingItem.qty}`);
        } else {
            newOrderItems.push({
                id: itemId,
                name: itemName,
                price: itemPrice,
                qty: 1,
                itemDiscount: itemDiscount,
                available_addons: availableAddons,
                addons: []
            });
            showToast(`${itemName} added to order`);
        }
        
        updateNewItemsTable();
    });

    // Open Add-on Customization modal button from Dish Card
    $(document).on('click', '.open-addon-modal-btn', function(e) {
        e.preventDefault();
        let dishData = {
            id: $(this).data('id'),
            name: $(this).data('name'),
            price: $(this).data('price'),
            discount: $(this).data('discount'),
            addons: $(this).attr('data-addons') || $(this).data('addons')
        };
        openAddonModal(dishData);
    });

    // Open Add-on Customization modal from Cart Row
    $(document).on('click', '.cart-customize-btn', function(e) {
        e.preventDefault();
        let index = $(this).data('index');
        let item = newOrderItems[index];
        if (!item) return;
        
        let dishCardBtn = $(`.open-addon-modal-btn[data-id="${item.id}"]`);
        let rawAddons = item.available_addons || (dishCardBtn.length ? (dishCardBtn.attr('data-addons') || dishCardBtn.data('addons')) : []);
        
        openAddonModal({
            id: item.id,
            name: item.name,
            price: item.price,
            discount: item.itemDiscount || 0,
            cartItemIndex: index,
            prefillAddons: item.addons || [],
            addons: rawAddons
        });
    });

    // Close Addon Modal
    $(document).on('click', '#closeAddonModalBtn', function(e) {
        e.preventDefault();
        closeAddonModal();
    });

    $(document).on('click', '#addonModalBackdrop', function(e) {
        if (e.target === this) {
            closeAddonModal();
        }
    });

    // Modal Addon Increment
    $(document).on('click', '.modal-addon-inc', function(e) {
        e.preventDefault();
        let addonId = String($(this).attr('data-addon-id') || $(this).data('addon-id'));
        if (!currentCustomizingDish) return;
        let count = (parseInt(currentCustomizingDish.selectedCounts[addonId]) || 0) + 1;
        currentCustomizingDish.selectedCounts[addonId] = count;
        
        let row = $(`.pos-addon-selection-row[data-addon-id="${addonId}"]`);
        row.find('.modal-addon-qty-val').text(count);
        
        let addon = currentCustomizingDish.availableAddons.find(a => String(a.id) === addonId);
        let lineTotal = addon ? (parseFloat(addon.price) * count) : 0;
        row.find('.modal-addon-line-total').text(`{{ restaurant_currency_symbol() }}${lineTotal.toFixed(2)}`);
        
        if (count > 0) {
            row.addClass('is-selected');
        }
        
        updateAddonModalTotal();
    });

    // Modal Addon Decrement
    $(document).on('click', '.modal-addon-dec', function(e) {
        e.preventDefault();
        let addonId = String($(this).attr('data-addon-id') || $(this).data('addon-id'));
        if (!currentCustomizingDish) return;
        let count = Math.max(0, (parseInt(currentCustomizingDish.selectedCounts[addonId]) || 0) - 1);
        currentCustomizingDish.selectedCounts[addonId] = count;
        
        let row = $(`.pos-addon-selection-row[data-addon-id="${addonId}"]`);
        row.find('.modal-addon-qty-val').text(count);
        
        let addon = currentCustomizingDish.availableAddons.find(a => String(a.id) === addonId);
        let lineTotal = addon ? (parseFloat(addon.price) * count) : 0;
        row.find('.modal-addon-line-total').text(`{{ restaurant_currency_symbol() }}${lineTotal.toFixed(2)}`);
        
        if (count === 0) {
            row.removeClass('is-selected');
        }
        
        updateAddonModalTotal();
    });

    // Toggle selection on row click
    $(document).on('click', '.pos-addon-selection-row', function(e) {
        if ($(e.target).closest('.pos-addon-ctrl-wrap, .btn-addon-step').length) {
            return;
        }
        let addonId = String($(this).attr('data-addon-id') || $(this).data('addon-id'));
        if (!currentCustomizingDish) return;
        let currentCount = parseInt(currentCustomizingDish.selectedCounts[addonId]) || 0;
        let count = currentCount === 0 ? 1 : 0;
        currentCustomizingDish.selectedCounts[addonId] = count;
        
        $(this).find('.modal-addon-qty-val').text(count);
        let addon = currentCustomizingDish.availableAddons.find(a => String(a.id) === addonId);
        let lineTotal = addon ? (parseFloat(addon.price) * count) : 0;
        $(this).find('.modal-addon-line-total').text(`{{ restaurant_currency_symbol() }}${lineTotal.toFixed(2)}`);
        
        if (count > 0) {
            $(this).addClass('is-selected');
        } else {
            $(this).removeClass('is-selected');
        }
        updateAddonModalTotal();
    });

    // Confirm Addons & Add to Cart
    $('#btnConfirmAddons').on('click', function() {
        if (!currentCustomizingDish) return;
        
        let selectedAddonsList = [];
        currentCustomizingDish.availableAddons.forEach(addon => {
            let aId = String(addon.id);
            let count = currentCustomizingDish.selectedCounts[aId] || 0;
            if (count > 0) {
                let price = parseFloat(addon.price) || 0;
                selectedAddonsList.push({
                    id: addon.id,
                    name: addon.name,
                    price: price,
                    qty: count,
                    quantity: count,
                    total: price * count,
                    food_type: addon.food_type || 'VEG'
                });
            }
        });

        // Case 1: Editing existing cart item directly
        if (currentCustomizingDish.cartItemIndex !== null && newOrderItems[currentCustomizingDish.cartItemIndex]) {
            newOrderItems[currentCustomizingDish.cartItemIndex].addons = selectedAddonsList;
            showToast(`Updated add-ons for ${currentCustomizingDish.name}`);
        } else {
            // Case 2: Opened from dish card
            // Check if there is an uncustomized dish in cart with 0 addons: update that item!
            let uncustomizedIndex = newOrderItems.findIndex(i => i.id == currentCustomizingDish.id && (!i.addons || i.addons.length === 0));
            
            if (uncustomizedIndex !== -1 && selectedAddonsList.length > 0) {
                newOrderItems[uncustomizedIndex].addons = selectedAddonsList;
                showToast(`${currentCustomizingDish.name} updated with add-ons`);
            } else {
                // Check if exact same dish + same addons already exists
                let exactMatch = newOrderItems.find(i => {
                    if (i.id != currentCustomizingDish.id) return false;
                    let iAddons = i.addons || [];
                    if (iAddons.length !== selectedAddonsList.length) return false;
                    return selectedAddonsList.every(sa => {
                        let match = iAddons.find(ia => String(ia.id) === String(sa.id));
                        return match && (parseInt(match.qty || match.quantity) === parseInt(sa.qty));
                    });
                });

                if (exactMatch) {
                    exactMatch.qty += 1;
                    showToast(`${currentCustomizingDish.name} quantity increased to ${exactMatch.qty}`);
                } else {
                    newOrderItems.push({
                        id: currentCustomizingDish.id,
                        name: currentCustomizingDish.name,
                        price: currentCustomizingDish.price,
                        qty: 1,
                        itemDiscount: currentCustomizingDish.discount,
                        addons: selectedAddonsList
                    });
                    showToast(`${currentCustomizingDish.name} added to order`);
                }
            }
        }

        closeAddonModal();
        updateNewItemsTable();
    });

    // Cart Addon Quantity Step Controls
    $(document).on('click', '.inc-cart-addon-qty', function() {
        let itemIdx = $(this).data('item-idx');
        let addonIdx = $(this).data('addon-idx');
        if (newOrderItems[itemIdx] && newOrderItems[itemIdx].addons && newOrderItems[itemIdx].addons[addonIdx]) {
            newOrderItems[itemIdx].addons[addonIdx].qty = (parseInt(newOrderItems[itemIdx].addons[addonIdx].qty) || 1) + 1;
            newOrderItems[itemIdx].addons[addonIdx].quantity = newOrderItems[itemIdx].addons[addonIdx].qty;
            updateNewItemsTable();
        }
    });

    $(document).on('click', '.dec-cart-addon-qty', function() {
        let itemIdx = $(this).data('item-idx');
        let addonIdx = $(this).data('addon-idx');
        if (newOrderItems[itemIdx] && newOrderItems[itemIdx].addons && newOrderItems[itemIdx].addons[addonIdx]) {
            let currentQty = parseInt(newOrderItems[itemIdx].addons[addonIdx].qty) || 1;
            if (currentQty > 1) {
                newOrderItems[itemIdx].addons[addonIdx].qty = currentQty - 1;
                newOrderItems[itemIdx].addons[addonIdx].quantity = newOrderItems[itemIdx].addons[addonIdx].qty;
            } else {
                newOrderItems[itemIdx].addons.splice(addonIdx, 1);
            }
            updateNewItemsTable();
        }
    });

    $(document).on('click', '.remove-cart-addon', function() {
        let itemIdx = $(this).data('item-idx');
        let addonIdx = $(this).data('addon-idx');
        if (newOrderItems[itemIdx] && newOrderItems[itemIdx].addons && newOrderItems[itemIdx].addons[addonIdx]) {
            let removedName = newOrderItems[itemIdx].addons[addonIdx].name;
            newOrderItems[itemIdx].addons.splice(addonIdx, 1);
            updateNewItemsTable();
            showToast(`Removed add-on "${removedName}"`, false);
        }
    });

    $(document).on('click', '.clear-all-addons-btn', function() {
        let itemIdx = $(this).data('item-idx');
        if (newOrderItems[itemIdx]) {
            newOrderItems[itemIdx].addons = [];
            updateNewItemsTable();
            showToast(`Cleared add-ons for ${newOrderItems[itemIdx].name}`);
        }
    });
    
    // Discount change
    $(document).on('change', '.item-discount-input', function() {
        let index = $(this).data('index');
        let newDiscount = parseFloat($(this).val()) || 0;
        if (newDiscount < 0) newDiscount = 0;
        if (newDiscount > 100) newDiscount = 100;
        
        if (newOrderItems[index]) {
            newOrderItems[index].itemDiscount = newDiscount;
            $(this).val(newDiscount);
            updateNewItemsTable();
            showToast(`Discount set to ${newDiscount}% for ${newOrderItems[index].name}`);
        }
    });
    
    // Increase quantity
    $(document).on('click', '.increase-qty', function() {
        let index = $(this).closest('tr').data('index');
        if (newOrderItems[index]) {
            newOrderItems[index].qty += 1;
            updateNewItemsTable();
        }
    });
    
    // Decrease quantity
    $(document).on('click', '.decrease-qty', function() {
        let index = $(this).closest('tr').data('index');
        if (newOrderItems[index] && newOrderItems[index].qty > 1) {
            newOrderItems[index].qty -= 1;
            updateNewItemsTable();
        } else if (newOrderItems[index] && newOrderItems[index].qty === 1) {
            if (confirm(`Remove ${newOrderItems[index].name} from order?`)) {
                let removedItem = newOrderItems[index];
                newOrderItems.splice(index, 1);
                updateNewItemsTable();
                showToast(`${removedItem.name} removed`, true);
            }
        }
    });
    
    // Quantity input change
    $(document).on('change', '.qty-input', function() {
        let index = $(this).closest('tr').data('index');
        let newQty = parseInt($(this).val());
        if (!isNaN(newQty) && newQty > 0 && newOrderItems[index]) {
            newOrderItems[index].qty = newQty;
            updateNewItemsTable();
        } else if (newOrderItems[index]) {
            $(this).val(newOrderItems[index].qty);
        }
    });
    
    // Delete new item
    $(document).on('click', '.delete-new', function() {
        let index = $(this).closest('tr').data('index');
        let removedItem = newOrderItems[index];
        newOrderItems.splice(index, 1);
        updateNewItemsTable();
        showToast(`${removedItem.name} removed`, true);
    });
    
    // Delete existing item from DB
    $(document).on('click', '.delete-existing', function() {
        if (!confirm('Are you sure you want to remove this active item from order?')) return;
        
        let itemId = $(this).data('id');
        let button = $(this);
        button.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i>');
        
        $.ajax({
            url: "{{ route('order.update', $order->id) }}",
            type: "POST",
            data: {
                _token: "{{ csrf_token() }}",
                delete_item_id: itemId
            },
            success: function(res) {
                if (res.success) {
                    showToast('Item removed successfully', false);
                    location.reload();
                } else {
                    showToast(res.message || 'Error removing item', true);
                    button.prop('disabled', false).html('<i class="fa-solid fa-trash"></i>');
                }
            },
            error: function() {
                showToast('Error removing item', true);
                button.prop('disabled', false).html('<i class="fa-solid fa-trash"></i>');
            }
        });
    });

    // Overall Order Discount Toggle and Input Listeners
    $(document).on('click', '.btn-order-disc-type', function(e) {
        e.preventDefault();
        let type = $(this).attr('data-type');
        $('.btn-order-disc-type').removeClass('btn-primary active').addClass('btn-outline-primary');
        $(this).removeClass('btn-outline-primary').addClass('btn-primary active');
        $('#order_discount_type').val(type);
        $('#lblOrderDiscSymbol').text(type === 'PERCENT' ? '%' : '{{ restaurant_currency_symbol() }}');
        updateSummary();
    });

    $(document).on('input change', '#order_discount_input', function() {
        updateSummary();
    });

    // Order status dropdown change (Done & Checkout Bill vs Running Service)
    $('#order_complete').on('change', function() {
        let val = $(this).val();
        if (val === 'DONE') {
            $('#checkoutPaymentSection').slideDown(250);
            $('#statusBadgeTag').text('Done & Checkout');
            $('#saveOrderBtn, #saveOrderBtnTop').html('<i class="fa-solid fa-circle-check"></i> Done &amp; Checkout Bill');
            syncPaymentSplit('total_change');
        } else {
            $('#checkoutPaymentSection').slideUp(250);
            $('#statusBadgeTag').text('Running Service');
            let runText = $('#table_id').val() ? '<i class="fa-solid fa-fire"></i> Save &amp; Fire KOT' : '<i class="fa-solid fa-floppy-disk"></i> Save &amp; Update Order';
            $('#saveOrderBtn, #saveOrderBtnTop').html(runText);
        }
    });

    // Quick Split Buttons
    $('#btnAllCash').on('click', function(e) {
        e.preventDefault();
        userEditedSplit = true;
        let finalTotal = parseFloat($('#final_total').text()) || 0;
        let netDue = Math.max(0, finalTotal - alreadyPaidHistory);
        $('#cash_payment_amount').val(netDue.toFixed(2));
        $('#upi_payment_amount').val('0.00');
        syncPaymentSplit('quick_all_cash');
    });

    $('#btnAllUpi').on('click', function(e) {
        e.preventDefault();
        userEditedSplit = true;
        let finalTotal = parseFloat($('#final_total').text()) || 0;
        let netDue = Math.max(0, finalTotal - alreadyPaidHistory);
        $('#cash_payment_amount').val('0.00');
        $('#upi_payment_amount').val(netDue.toFixed(2));
        syncPaymentSplit('quick_all_upi');
    });

    $('#btnSplitFifty').on('click', function(e) {
        e.preventDefault();
        userEditedSplit = true;
        let finalTotal = parseFloat($('#final_total').text()) || 0;
        let netDue = Math.max(0, finalTotal - alreadyPaidHistory);
        let half = Math.round((netDue / 2) * 100) / 100;
        let otherHalf = Math.round((netDue - half) * 100) / 100;
        $('#cash_payment_amount').val(half.toFixed(2));
        $('#upi_payment_amount').val(otherHalf.toFixed(2));
        syncPaymentSplit('quick_split');
    });

    // Existing item discount input change
    $(document).on('input change', '.existing-item-discount-input', function() {
        let input = $(this);
        let row = input.closest('tr');
        let basePrice = parseFloat(row.attr('data-base-price')) || 0;
        let qty = parseInt(row.attr('data-qty')) || 1;
        let addonsCost = parseFloat(row.attr('data-addons-cost')) || 0;
        let gstRate = isGstRegistered ? (parseFloat(row.attr('data-gst-rate')) || 0) : 0;
        let isAddon = row.attr('data-is-addon') === '1';
        
        let discPercent = parseFloat(input.val()) || 0;
        if (discPercent < 0) { discPercent = 0; input.val(0); }
        if (discPercent > 100) { discPercent = 100; input.val(100); }
        
        let discPrice = basePrice - (basePrice * discPercent / 100);
        let lineTaxable = isAddon ? (discPrice * qty) : ((discPrice * qty) + addonsCost);
        let lineGst = isGstRegistered ? ((lineTaxable * gstRate) / 100) : 0;
        let lineTotal = lineTaxable + lineGst;
        
        row.find('.existing-disc-price').text('{{ restaurant_currency_symbol() }}' + discPrice.toFixed(2));
        row.find('.existing-taxable').text('{{ restaurant_currency_symbol() }}' + lineTaxable.toFixed(2));
        row.find('.existing-gst-amt').text('{{ restaurant_currency_symbol() }}' + lineGst.toFixed(2));
        row.find('.existing-total').text('{{ restaurant_currency_symbol() }}' + lineTotal.toFixed(2));
        
        updateSummary();
    });

    // Auto-calculate remaining amount when manually editing Cash or UPI
    $('#cash_payment_amount').on('input keyup change', function() {
        let finalTotal = parseFloat($('#final_total').text()) || 0;
        let netDue = Math.max(0, finalTotal - alreadyPaidHistory);
        let cashRaw = $(this).val();
        let cashVal = parseFloat(cashRaw);
        if (isNaN(cashVal) || cashVal < 0) {
            cashVal = 0;
            $(this).val('0.00');
        }
        if (cashVal > netDue) {
            cashVal = netDue;
            $(this).val(netDue.toFixed(2));
        }
        let remaining = Math.max(0, netDue - cashVal);
        $('#upi_payment_amount').val(remaining.toFixed(2));
        userEditedSplit = true;
        syncPaymentSplit('cash_input');
    });

    $('#upi_payment_amount').on('input keyup change', function() {
        let finalTotal = parseFloat($('#final_total').text()) || 0;
        let netDue = Math.max(0, finalTotal - alreadyPaidHistory);
        let upiRaw = $(this).val();
        let upiVal = parseFloat(upiRaw);
        if (isNaN(upiVal) || upiVal < 0) {
            upiVal = 0;
            $(this).val('0.00');
        }
        if (upiVal > netDue) {
            upiVal = netDue;
            $(this).val(netDue.toFixed(2));
        }
        let remaining = Math.max(0, netDue - upiVal);
        $('#cash_payment_amount').val(remaining.toFixed(2));
        userEditedSplit = true;
        syncPaymentSplit('upi_input');
    });
    
    // Save Order Top Button Delegate
    $(document).on('click', '#saveOrderBtnTop', function(e) {
        e.preventDefault();
        $('#saveOrderBtn').trigger('click');
    });

    // Save Order Changes
    $('#saveOrderBtn').click(function() {
        let customer_phone = $('#customer_phone').val().trim();
        let order_complete = $('#order_complete').val();
        let remarks = $('#remarks').val();
        let finalTotal = parseFloat($('#final_total').text()) || 0;
        let netDue = Math.max(0, finalTotal - alreadyPaidHistory);
        
        if (customer_phone && !/^[0-9]{10}$/.test(customer_phone)) {
            showToast('Please enter a valid 10-digit phone number', true);
            $('#customer_phone').focus();
            return;
        }

        let cashAmount = 0;
        let upiAmount = 0;

        if (order_complete === 'DONE') {
            cashAmount = parseFloat($('#cash_payment_amount').val()) || 0;
            upiAmount = parseFloat($('#upi_payment_amount').val()) || 0;

            if ((cashAmount + upiAmount) > (netDue + 0.01)) {
                showToast(`Payment amount ({{ restaurant_currency_symbol() }}${(cashAmount + upiAmount).toFixed(2)}) cannot exceed balance due ({{ restaurant_currency_symbol() }}${netDue.toFixed(2)})`, true);
                return;
            }
        }
        
        let data = {
            _token: "{{ csrf_token() }}",
            order_complete: order_complete,
            cash_amount: cashAmount,
            upi_amount: upiAmount,
            customer_phone: customer_phone,
            remarks: remarks,
            is_gst_registered: isGstRegistered,
            gst_percentage: restaurantGstPercentage
        };
        
        if ($('#order_discount_input').length) {
            data.discount = $('#order_discount_input').val() || 0;
            data.discount_type = $('#order_discount_type').val() || 'FIXED';
        }

        // Collect existing items discounts
        let existingItemsData = [];
        $('#existingItems tr[data-item-id]').each(function() {
            let row = $(this);
            let itemId = row.attr('data-item-id');
            let discVal = parseFloat(row.find('.existing-item-discount-input').val()) || 0;
            existingItemsData.push({
                id: itemId,
                item_discount: discVal
            });
        });
        if (existingItemsData.length > 0) {
            data.existing_items = existingItemsData;
        }
        
        if (newOrderItems.length > 0) {
            data.order_items = newOrderItems.map(item => ({
                id: item.dish_id || item.id,
                name: item.name,
                price: item.price,
                qty: item.qty,
                item_discount: item.itemDiscount || 0,
                addons: item.addons || [],
                vat_rate: item.vat_rate || 0,
                bar_variation_id: item.bar_variation_id || null,
                bar_variation_name: item.bar_variation_name || null,
                bar_variation_ml: item.bar_variation_ml || null,
                is_bar: item.is_bar ? 1 : 0,
                is_raw_dish: item.is_raw_dish ? 1 : 0,
                weight_in_kg: item.weight_in_kg || null,
                weight_gram: item.weight_gram || null,
                per_kg_price: item.per_kg_price || null
            }));
        }
        
        let btnText = (order_complete === 'DONE') ? 'Updating & Processing Checkout...' : 'Saving Changes...';
        $('#saveOrderBtn, #saveOrderBtnTop').prop('disabled', true).html(`<i class="fa-solid fa-spinner fa-spin me-2"></i> ${btnText}`);
        
        $.ajax({
            url: "{{ route('order.update', $order->id) }}",
            type: "POST",
            data: data,
            success: function(response) {
                if (response.success) {
                    showToast('Order and Payment updated successfully!', false);
                    let targetUrl = response.redirect_url || "{{ route('order.invoice', $order->id) }}?autoprint=1";
                    if (order_complete === 'DONE' || response.redirect_url) {
                        setTimeout(() => { 
                            window.location.href = targetUrl; 
                        }, 600);
                    } else {
                        setTimeout(() => { location.reload(); }, 600);
                    }
                } else {
                    showToast(response.message || 'Error saving order', true);
                    let fallbackText = (order_complete === 'DONE') 
                        ? '<i class="fa-solid fa-circle-check"></i> Done &amp; Checkout Bill' 
                        : ($('#table_id').val() ? '<i class="fa-solid fa-fire"></i> Save &amp; Fire KOT' : '<i class="fa-solid fa-floppy-disk"></i> Save &amp; Update Order');
                    $('#saveOrderBtn, #saveOrderBtnTop').prop('disabled', false).html(fallbackText);
                }
            },
            error: function(xhr) {
                showToast(xhr.responseJSON?.message || 'An error occurred while saving', true);
                let fallbackText = (order_complete === 'DONE') 
                    ? '<i class="fa-solid fa-circle-check"></i> Done &amp; Checkout Bill' 
                    : ($('#table_id').val() ? '<i class="fa-solid fa-fire"></i> Save &amp; Fire KOT' : '<i class="fa-solid fa-floppy-disk"></i> Save &amp; Update Order');
                $('#saveOrderBtn, #saveOrderBtnTop').prop('disabled', false).html(fallbackText);
            }
        });
    });

    // ==========================================
    // BAR MENU & VARIATION MODAL LOGIC
    // ==========================================

    // Switch between Food Menu and Bar Menu Tabs (Smooth no page refresh - RapidPOS Style)
    $('#btnTabFoodMenu').on('click', function(e) {
        e.preventDefault();
        $(this).addClass('active').css({'background': 'linear-gradient(135deg, #ff5e14 0%, #ff8c42 100%)', 'color': '#ffffff', 'box-shadow': '0 4px 14px rgba(255, 94, 20, 0.28)'});
        $('#btnTabBarMenu').removeClass('active').css({'background': '#f1f5f9', 'color': '#1e293b', 'box-shadow': 'none'});
        $('#barMenuSection').hide();
        $('#foodMenuSection').fadeIn(150);
    });

    $('#btnTabBarMenu').on('click', function(e) {
        e.preventDefault();
        $(this).addClass('active').css({'background': 'linear-gradient(135deg, #f59e0b 0%, #d97706 100%)', 'color': '#ffffff', 'box-shadow': '0 4px 14px rgba(245, 158, 11, 0.28)'});
        $('#btnTabFoodMenu').removeClass('active').css({'background': '#f1f5f9', 'color': '#1e293b', 'box-shadow': 'none'});
        $('#foodMenuSection').hide();
        $('#barMenuSection').fadeIn(150);
    });

    // Bar Category Pill Filter
    $(document).on('click', '.bar-cat-pill', function(e) {
        e.preventDefault();
        $('.bar-cat-pill').removeClass('active');
        $(this).addClass('active');
        applyBarFilters();
    });

    // Bar Search Input
    $('#barNameFilter').on('input keyup', function() {
        applyBarFilters();
    });

    function applyBarFilters() {
        let search = ($('#barNameFilter').val() || '').toLowerCase().trim();
        let catId = $('.bar-cat-pill.active').data('bar-category-id') || 'all';

        let visibleCount = 0;
        $('#barItemsGrid .bar-menu-card').each(function() {
            let itemCat = String($(this).data('bar-category-id'));
            let itemName = String($(this).data('bar-name') || '').toLowerCase();

            let matchCat = (catId === 'all' || itemCat === String(catId));
            let matchSearch = !search || itemName.includes(search);

            if (matchCat && matchSearch) {
                $(this).show();
                visibleCount++;
            } else {
                $(this).hide();
            }
        });

        if (visibleCount === 0) {
            $('#noBarNotice').show();
        } else {
            $('#noBarNotice').hide();
        }
    }

    // ========================================================
    // MULTI-VARIATION PEG / POUR SIZE MODAL WITH QTY STEPPERS
    // ========================================================
    let currentBarItem = null;
    let barVariationsState = {}; // { [varId]: { id, name, ml, price, qty } }

    function openBarVariationModal(itemData) {
        currentBarItem = itemData;
        barVariationsState = {};

        $('#barModalDrinkName').text(itemData.name);
        let brandName = (itemData.brand && itemData.brand.name) ? itemData.brand.name : 'Selected Brand';
        $('#barModalBrandName').text(brandName);
        let catName = (itemData.category && itemData.category.name) ? itemData.category.name : 'Liquor';
        $('#barModalCategory').text(catName);

        let vatRate = parseFloat(itemData.vat_rate || 0);
        $('#barModalVatTag').text(`State VAT ${vatRate}%`);
        $('#barModalVatRate').text(vatRate);

        let variations = (itemData.variations && Array.isArray(itemData.variations)) ? itemData.variations.slice() : [];
        variations.sort((a, b) => (parseFloat(a.ml) || 0) - (parseFloat(b.ml) || 0));

        let container = $('#barVariationsList');
        container.empty();

        if (variations.length === 0) {
            let basePrice = parseFloat(itemData.price || 0);
            let vatAmt = (basePrice * vatRate) / 100;
            barVariationsState['base'] = {
                id: 'base',
                name: 'Standard Pour / Bottle',
                ml: null,
                price: basePrice,
                qty: 1
            };

            container.html(`
                <div class="bar-var-card-multi is-selected" data-var-id="base" data-price="${basePrice}" data-name="Standard Bottle/Pour" style="padding: 12px 14px; border-radius: 12px; display: flex; align-items: center; justify-content: space-between; gap: 12px; border: 2px solid #f59e0b; background: #fffcf8;">
                    <div class="d-flex align-items-center gap-2 flex-grow-1">
                        <div class="bar-var-check-badge" style="border-color: #f59e0b; background: #f59e0b;">
                            <i class="fa-solid fa-check"></i>
                        </div>
                        <div>
                            <strong class="text-dark fs-6">Standard Pour / Bottle</strong>
                            <div class="small text-muted font-monospace">{{ restaurant_currency_symbol() }}${basePrice.toFixed(2)} + {{ restaurant_currency_symbol() }}${vatAmt.toFixed(2)} VAT (${vatRate}%)</div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                        <button type="button" class="btn-bar-var-step btn-dec btn-bar-var-step-dec" data-var-id="base">
                            <i class="fa-solid fa-minus"></i>
                        </button>
                        <span class="fw-bold font-monospace fs-6 bar-var-qty-val" data-var-id="base" style="min-width: 26px; text-align: center; color: #d97706;">1</span>
                        <button type="button" class="btn-bar-var-step btn-inc btn-bar-var-step-inc" data-var-id="base">
                            <i class="fa-solid fa-plus"></i>
                        </button>
                    </div>
                </div>
            `);
        } else {
            variations.forEach((v, vIdx) => {
                let vPrice = parseFloat(v.price || 0);
                let vatAmt = (vPrice * vatRate) / 100;
                let defaultQty = (vIdx === 0) ? 1 : 0;
                barVariationsState[v.id] = {
                    id: v.id,
                    name: v.name,
                    ml: v.ml || '',
                    price: vPrice,
                    qty: defaultQty
                };

                let isSelected = defaultQty > 0;
                let rowHtml = `
                    <div class="bar-var-card-multi ${isSelected ? 'is-selected' : ''}" data-var-id="${v.id}" data-price="${vPrice}" data-name="${escapeHtml(v.name)}" data-ml="${v.ml || ''}" style="padding: 12px 14px; border-radius: 12px; display: flex; align-items: center; justify-content: space-between; gap: 12px; border: 2px solid ${isSelected ? '#f59e0b' : '#e2e8f0'}; background: ${isSelected ? '#fffcf8' : '#ffffff'};">
                        <div class="d-flex align-items-center gap-2 flex-grow-1 bar-var-info-area">
                            <div class="bar-var-check-badge" style="border-color: ${isSelected ? '#f59e0b' : '#cbd5e1'}; background: ${isSelected ? '#f59e0b' : '#ffffff'};">
                                ${isSelected ? '<i class="fa-solid fa-check"></i>' : ''}
                            </div>
                            <div>
                                <div class="d-flex align-items-center gap-1">
                                    <strong class="text-dark fs-6">${escapeHtml(v.name)}</strong>
                                    ${v.ml ? `<span class="badge bg-light text-dark border ms-1 font-monospace" style="font-size: 0.72rem;">${v.ml} ml</span>` : ''}
                                </div>
                                <div class="small text-muted font-monospace">
                                    {{ restaurant_currency_symbol() }}${vPrice.toFixed(2)} + {{ restaurant_currency_symbol() }}${vatAmt.toFixed(2)} VAT (${vatRate}%)
                                </div>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-shrink-0">
                            <button type="button" class="btn-bar-var-step btn-dec btn-bar-var-step-dec" data-var-id="${v.id}">
                                <i class="fa-solid fa-minus"></i>
                            </button>
                            <span class="fw-bold font-monospace fs-6 bar-var-qty-val" data-var-id="${v.id}" style="min-width: 26px; text-align: center; color: ${isSelected ? '#d97706' : '#64748b'};">${defaultQty}</span>
                            <button type="button" class="btn-bar-var-step btn-inc btn-bar-var-step-inc" data-var-id="${v.id}">
                                <i class="fa-solid fa-plus"></i>
                            </button>
                        </div>
                    </div>
                `;
                container.append(rowHtml);
            });
        }

        updateBarModalCalculations();
        $('#barVariationModalBackdrop').fadeIn(150);
    }

    function updateVarRowUI(varId) {
        let v = barVariationsState[varId];
        if (!v) return;
        let qty = parseInt(v.qty) || 0;
        let card = $(`.bar-var-card-multi[data-var-id="${varId}"]`);
        card.find('.bar-var-qty-val').text(qty).css('color', qty > 0 ? '#d97706' : '#64748b');

        if (qty > 0) {
            card.addClass('is-selected').css({'border-color': '#f59e0b', 'background': '#fffcf8'});
            card.find('.bar-var-check-badge').css({'border-color': '#f59e0b', 'background': '#f59e0b'}).html('<i class="fa-solid fa-check"></i>');
        } else {
            card.removeClass('is-selected').css({'border-color': '#e2e8f0', 'background': '#ffffff'});
            card.find('.bar-var-check-badge').css({'border-color': '#cbd5e1', 'background': '#ffffff'}).empty();
        }
    }

    function updateBarModalCalculations() {
        if (!currentBarItem) return;
        let vatRate = parseFloat(currentBarItem.vat_rate || 0);

        let totalQty = 0;
        let totalTaxable = 0;

        Object.keys(barVariationsState).forEach(varId => {
            let v = barVariationsState[varId];
            let q = parseInt(v.qty) || 0;
            if (q > 0) {
                totalQty += q;
                totalTaxable += (v.price * q);
            }
        });

        let totalVat = (totalTaxable * vatRate) / 100;
        let grandTotal = totalTaxable + totalVat;

        $('#barModalTotalQty').text(totalQty);
        $('#barModalTaxableAmt').text(totalTaxable.toFixed(2));
        $('#barModalVatAmt').text(totalVat.toFixed(2));
        $('#barModalLineTotal').text(grandTotal.toFixed(2));

        if (totalQty > 0) {
            $('#confirmBarBtnText').html(`Add ${totalQty} Drink${totalQty > 1 ? 's' : ''} to Order ({{ restaurant_currency_symbol() }}${grandTotal.toFixed(2)})`);
            $('#confirmBarVariationBtn').prop('disabled', false).css({'opacity': '1'});
        } else {
            $('#confirmBarBtnText').text('Select Pegs to Add');
            $('#confirmBarVariationBtn').prop('disabled', false).css({'opacity': '0.75'});
        }
    }

    function closeBarVariationModal() {
        $('#barVariationModalBackdrop').fadeOut(120);
        currentBarItem = null;
        barVariationsState = {};
    }

    // Click bar item card or button to open modal
    $(document).on('click', '.open-bar-variation-btn, .bar-menu-card', function(e) {
        if ($(e.target).closest('.open-bar-variation-btn').length && !$(this).hasClass('open-bar-variation-btn')) {
            return;
        }
        let rawItem = $(this).attr('data-item') || $(this).data('item');
        let itemData = (typeof rawItem === 'string') ? JSON.parse(rawItem) : rawItem;
        openBarVariationModal(itemData);
    });

    $(document).on('click', '#closeBarVariationModalBtn, #cancelBarVariationBtn', function() {
        closeBarVariationModal();
    });

    // Step Increment for a Variation
    $(document).on('click', '.btn-bar-var-step-inc', function(e) {
        e.stopPropagation();
        let varId = String($(this).data('var-id'));
        if (barVariationsState[varId]) {
            barVariationsState[varId].qty = (parseInt(barVariationsState[varId].qty) || 0) + 1;
            updateVarRowUI(varId);
            updateBarModalCalculations();
        }
    });

    // Step Decrement for a Variation
    $(document).on('click', '.btn-bar-var-step-dec', function(e) {
        e.stopPropagation();
        let varId = String($(this).data('var-id'));
        if (barVariationsState[varId]) {
            let currentQ = parseInt(barVariationsState[varId].qty) || 0;
            barVariationsState[varId].qty = Math.max(0, currentQ - 1);
            updateVarRowUI(varId);
            updateBarModalCalculations();
        }
    });

    // Click on Variation Row (Quick select/toggle to 1 if 0)
    $(document).on('click', '.bar-var-card-multi', function(e) {
        if ($(e.target).closest('.btn-bar-var-step').length) return;
        let varId = String($(this).data('var-id'));
        if (barVariationsState[varId]) {
            let currentQ = parseInt(barVariationsState[varId].qty) || 0;
            if (currentQ === 0) {
                barVariationsState[varId].qty = 1;
            } else if (Object.keys(barVariationsState).length > 1 && currentQ === 1 && $(e.target).closest('.bar-var-check-badge').length) {
                barVariationsState[varId].qty = 0;
            }
            updateVarRowUI(varId);
            updateBarModalCalculations();
        }
    });

    // Confirm adding all selected variations to new order items
    $('#confirmBarVariationBtn').on('click', function() {
        if (!currentBarItem) return;
        let vatRate = parseFloat(currentBarItem.vat_rate || 0);
        let itemsToAdd = [];

        Object.keys(barVariationsState).forEach(varId => {
            let v = barVariationsState[varId];
            let q = parseInt(v.qty) || 0;
            if (q > 0) {
                itemsToAdd.push({
                    varId: v.id !== 'base' ? v.id : null,
                    name: v.name,
                    ml: v.ml || null,
                    price: v.price,
                    qty: q
                });
            }
        });

        if (itemsToAdd.length === 0) {
            showToast('Please select quantity for at least one variation', true);
            return;
        }

        let totalAdded = 0;
        itemsToAdd.forEach(item => {
            let cartKey = 'bar_' + currentBarItem.id + '_' + (item.varId || 'base');
            let existing = newOrderItems.find(i => i.id === cartKey || (i.dish_id == currentBarItem.id && i.bar_variation_id == item.varId));

            if (existing) {
                existing.qty += item.qty;
            } else {
                newOrderItems.push({
                    id: cartKey,
                    dish_id: currentBarItem.id,
                    name: currentBarItem.name + (item.name ? ` (${item.name})` : ''),
                    dish_name: currentBarItem.name,
                    price: item.price,
                    qty: item.qty,
                    itemDiscount: 0,
                    vat_rate: vatRate,
                    bar_variation_id: item.varId,
                    bar_variation_name: item.name,
                    bar_variation_ml: item.ml,
                    is_bar: true,
                    food_type: 'BAR',
                    addons: []
                });
            }
            totalAdded += item.qty;
        });

        showToast(`Added ${totalAdded} drink(s) to new items to fire!`);
        closeBarVariationModal();
        updateNewItemsTable();
    });
    
    updateNewItemsTable();
    applyFoodFilters();
    applyBarFilters();
});
</script>
</body>
</html>