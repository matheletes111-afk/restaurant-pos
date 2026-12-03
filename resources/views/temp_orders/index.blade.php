<!DOCTYPE html>
<html lang="en">
<head>
  <title>Pending Customer QR Orders • Bill&Bite POS</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, minimal-ui">

  @include('includes.style')

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  
  <!-- Font Awesome 6 CDN -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />

  <!-- DataTables CSS -->
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">

  <!-- Pending Orders CSS -->
  <link rel="stylesheet" href="{{ asset('admin_template/css/pending-temp-orders.css') }}">
</head>
<body data-pc-theme="light">

@include('includes.sidebar')

<div class="pc-container">
  <div class="pc-content">
    
    <div class="pos-page-wrap">
      
      <!-- ===================================================
           1. TOP HEADER DECK
           =================================================== -->
      <div class="pos-header-deck">
        <div class="pos-header-left">
          <div class="pos-header-icon">
            <i class="fa-solid fa-qrcode"></i>
          </div>
          <div class="pos-header-title-meta">
            <span class="pos-header-eyebrow">Customer Self-Service QR</span>
            <h1 class="pos-header-title">Pending Customer Orders</h1>
            <p class="pos-header-sub">Real-time contactless customer QR orders awaiting manager approval &amp; kitchen dispatch</p>
          </div>
        </div>

        <div class="pos-header-actions">
          <div class="pos-table-badge dine-in">
            <i class="fa-solid fa-bell text-primary"></i>
            <span>{{ $orders->count() }} Orders Awaiting Review</span>
          </div>

          <button type="button" class="btn-pos-pill btn-pos-pill-primary" id="refreshOrdersBtn">
            <i class="fa-solid fa-rotate"></i>
            <span>Refresh</span>
          </button>
        </div>
      </div>

      <!-- Flash Messages -->
      @include('includes.message')

      @php
        $totalPendingCount = $orders->count();
        $deliveryCount = $orders->filter(fn($o) => strtoupper($o->order_type ?? '') === 'DELIVERY' || !empty($o->delivery_address))->count();
        $dineInCount = $orders->filter(fn($o) => strtoupper($o->order_type ?? '') === 'DINE_IN' && empty($o->delivery_address))->count();
        $takeawayCount = max(0, $totalPendingCount - $dineInCount - $deliveryCount);
        $totalPendingValue = 0;
        foreach ($orders as $ord) {
            $totalPendingValue += floatval($ord->grand_total ?: ($ord->total_amount ?: 0));
        }
      @endphp

      <!-- ===================================================
           2. QUICK METRICS STATS DECK
           =================================================== -->
      <div class="pos-metrics-grid">
        <!-- Total Pending -->
        <div class="pos-metric-card metric-pending">
          <div class="pos-metric-info">
            <span class="pos-metric-label">⏳ Pending Orders</span>
            <span class="pos-metric-val">{{ $totalPendingCount }}</span>
          </div>
          <div class="pos-metric-icon">
            <i class="fa-solid fa-clock"></i>
          </div>
        </div>

        <!-- Dine In Orders -->
        <div class="pos-metric-card metric-dinein">
          <div class="pos-metric-info">
            <span class="pos-metric-label">🪑 Dine-In QR</span>
            <span class="pos-metric-val">{{ $dineInCount }}</span>
          </div>
          <div class="pos-metric-icon">
            <i class="fa-solid fa-chair"></i>
          </div>
        </div>

        <!-- Home Delivery & Takeaway Orders -->
        <div class="pos-metric-card metric-takeaway">
          <div class="pos-metric-info">
            <span class="pos-metric-label">🛵 Home Delivery / Takeaway</span>
            <span class="pos-metric-val">
              {{ $deliveryCount }}
              @if($takeawayCount > 0)
                <small style="font-size: 0.72rem; font-weight: 600; color: #64748b;">(+{{ $takeawayCount }} Takeaway)</small>
              @endif
            </span>
          </div>
          <div class="pos-metric-icon">
            <i class="fa-solid fa-motorcycle"></i>
          </div>
        </div>

        <!-- Total Pending Value -->
        <div class="pos-metric-card metric-value">
          <div class="pos-metric-info">
            <span class="pos-metric-label">💰 Total Order Value</span>
            <span class="pos-metric-val">{{ restaurant_currency_symbol() }}{{ number_format($totalPendingValue, 2) }}</span>
          </div>
          <div class="pos-metric-icon">
            <i class="fa-solid fa-receipt"></i>
          </div>
        </div>
      </div>

      <!-- ===================================================
           3. PENDING ORDERS CONTAINER
           =================================================== -->
      <div class="pos-card-container">
        
        <div class="pos-card-header">
          <h2 class="pos-card-title">
            <i class="fa-solid fa-list-check text-primary"></i>
            <span>Pending Order Queue</span>
            <span class="pos-badge-count">{{ $totalPendingCount }} Pending</span>
          </h2>

          <div class="d-flex align-items-center gap-2 flex-wrap">
            <div class="pos-search-wrap">
              <i class="fa-solid fa-magnifying-glass"></i>
              <input type="text" id="customOrderSearch" class="pos-search-input" placeholder="Search order #, customer, table...">
            </div>
          </div>
        </div>

        <!-- Desktop Table View -->
        <div class="pos-desktop-table-wrap table-responsive">
          <table id="pendingOrdersTable" class="pos-table-custom">
            <thead>
              <tr>
                <th>Order #</th>
                <th>Customer Details</th>
                <th>Dining Type &amp; Table</th>
                <th>Items</th>
                <th>Grand Total</th>
                <th>Bill Type</th>
                <th>Placed Time</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              @forelse($orders as $o)
              @php
                $itemCount = $o->items ? $o->items->count() : 0;
                $isGst = ($o->is_gst_bill ?? 'NO') == 'YES';
                $customerInitial = strtoupper(substr($o->customer_name ?? 'G', 0, 1));
                $orderDisplayNo = $o->order_id ?? ('#' . $o->id);
                $orderGrandTotal = floatval($o->grand_total ?: ($o->total_amount ?: 0));
              @endphp
              <tr>
                <!-- Order ID -->
                <td>
                  <span class="pos-order-id-badge">
                    <i class="fa-solid fa-hashtag text-primary"></i> {{ $orderDisplayNo }}
                  </span>
                </td>

                <!-- Customer Details -->
                <td>
                  <div class="pos-customer-cell">
                    <div class="pos-avatar-initial">{{ $customerInitial }}</div>
                    <div class="pos-customer-meta">
                      <span class="pos-customer-name">{{ $o->customer_name ?? 'Guest Customer' }}</span>
                      <span class="pos-customer-phone">
                        <i class="fa-solid fa-phone me-1"></i> {{ $o->customer_phone ?? 'No Phone' }}
                      </span>
                    </div>
                  </div>
                </td>

                <!-- Dining Type & Table -->
                <td>
                  @php
                    $isDelivery = strtoupper($o->order_type ?? '') === 'DELIVERY' || !empty($o->delivery_address);
                  @endphp
                  @if($isDelivery)
                    <span class="pos-table-badge" style="background: #fff7ed; color: #c2410c; border: 1px solid #fed7aa;">
                      <i class="fa-solid fa-motorcycle" style="color: #ea580c;"></i> Home Delivery
                    </span>
                    @if(!empty($o->delivery_address))
                      <div class="text-muted mt-1" style="font-size: 0.76rem; max-width: 240px; line-height: 1.35; word-break: break-word;" title="{{ $o->delivery_address }}">
                        <i class="fa-solid fa-location-dot text-danger me-1"></i>{{ \Illuminate\Support\Str::limit($o->delivery_address, 80) }}
                      </div>
                    @endif
                    @if(!empty($o->delivery_latitude) && !empty($o->delivery_longitude))
                      <a href="https://maps.google.com/?q={{ $o->delivery_latitude }},{{ $o->delivery_longitude }}" target="_blank" style="font-size: 0.72rem; font-weight: 700; color: #ea580c; text-decoration: none;">
                        <i class="fa-solid fa-map-location-dot me-1"></i>View Map
                      </a>
                    @endif
                  @elseif(strtoupper($o->order_type ?? '') === 'DINE_IN')
                    <span class="pos-table-badge dine-in">
                      <i class="fa-solid fa-chair text-primary"></i> {{ @$o->table_details->name ?? 'Table' }}
                    </span>
                  @else
                    <span class="pos-table-badge takeaway">
                      <i class="fa-solid fa-bag-shopping text-success"></i> Takeaway
                    </span>
                  @endif
                </td>

                <!-- Items Count -->
                <td>
                  <span class="pos-items-count-pill">
                    <i class="fa-solid fa-utensils me-1"></i> {{ $itemCount }} {{ $itemCount == 1 ? 'item' : 'items' }}
                  </span>
                </td>

                <!-- Grand Total -->
                <td>
                  <span class="pos-amount-text">{{ restaurant_currency_symbol() }}{{ number_format($orderGrandTotal, 2) }}</span>
                </td>

                <!-- Bill Type -->
                <td>
                  @if($isGst)
                    <span class="pos-bill-type-tag gst">
                      <i class="fa-solid fa-percent me-1"></i> GST ({{ $o->restaurant_gst_percentage ?? 0 }}%)
                    </span>
                  @else
                    <span class="pos-bill-type-tag nongst">Non-GST</span>
                  @endif
                </td>

                <!-- Time Placed -->
                <td>
                  <span class="text-muted" style="font-size: 0.82rem;">
                    <i class="fa-regular fa-clock me-1"></i> {{ $o->created_at ? $o->created_at->format('d M, h:i A') : '-' }}
                  </span>
                </td>

                <!-- Action Button -->
                <td class="text-end">
                  <div class="d-inline-flex align-items-center justify-content-end gap-2 flex-nowrap">
                    <a href="{{ route('temp.orders.view', $o->id) }}" class="btn-review-order" title="Review & Approve Order">
                      <i class="fa-solid fa-eye"></i>
                      <span>Review &amp; Approve</span>
                    </a>
                    <button type="button"
                            class="btn-cancel-order-inline"
                            title="Cancel Order with Reason"
                            onclick="openRejectOrderModal({{ $o->id }}, '{{ addslashes($orderDisplayNo) }}', '{{ addslashes($o->customer_name ?? 'Guest Customer') }}')">
                      <i class="fa-solid fa-circle-xmark"></i>
                      <span>Cancel</span>
                    </button>
                  </div>
                </td>
              </tr>
              @empty
              @endforelse
            </tbody>
          </table>
        </div>

        <!-- Mobile Touch Cards Grid -->
        <div class="pos-mobile-cards-grid">
          @forelse($orders as $o)
          @php
            $itemCount = $o->items ? $o->items->count() : 0;
            $isGst = ($o->is_gst_bill ?? 'NO') == 'YES';
            $customerInitial = strtoupper(substr($o->customer_name ?? 'G', 0, 1));
            $orderDisplayNo = $o->order_id ?? ('#' . $o->id);
            $orderGrandTotal = floatval($o->grand_total ?: ($o->total_amount ?: 0));
          @endphp
          <div class="pos-mobile-order-card">
            <div class="pos-mobile-card-header">
              <span class="pos-order-id-badge">
                <i class="fa-solid fa-hashtag text-primary"></i> {{ $orderDisplayNo }}
              </span>

              @php
                $isMobDelivery = strtoupper($o->order_type ?? '') === 'DELIVERY' || !empty($o->delivery_address);
              @endphp
              @if($isMobDelivery)
                <span class="pos-table-badge" style="background: #fff7ed; color: #c2410c; border: 1px solid #fed7aa;">
                  <i class="fa-solid fa-motorcycle" style="color: #ea580c;"></i> Home Delivery
                </span>
              @elseif(strtoupper($o->order_type ?? '') === 'DINE_IN')
                <span class="pos-table-badge dine-in">
                  <i class="fa-solid fa-chair text-primary"></i> {{ @$o->table_details->name ?? 'Table' }}
                </span>
              @else
                <span class="pos-table-badge takeaway">
                  <i class="fa-solid fa-bag-shopping text-success"></i> Takeaway
                </span>
              @endif
            </div>

            @if($isMobDelivery && !empty($o->delivery_address))
              <div style="background: #fff7ed; border: 1px solid #fed7aa; border-radius: 10px; padding: 8px 10px; font-size: 0.78rem; color: #7c2d12; margin-bottom: 8px; line-height: 1.35;">
                <i class="fa-solid fa-location-dot text-danger me-1"></i>
                <strong>Delivery Address:</strong> {{ $o->delivery_address }}
                @if(!empty($o->delivery_latitude) && !empty($o->delivery_longitude))
                  <a href="https://maps.google.com/?q={{ $o->delivery_latitude }},{{ $o->delivery_longitude }}" target="_blank" class="ms-2" style="color: #ea580c; font-weight: 700; text-decoration: none;">
                    <i class="fa-solid fa-map-location-dot"></i> Map
                  </a>
                @endif
              </div>
            @endif

            <div class="pos-customer-cell">
              <div class="pos-avatar-initial">{{ $customerInitial }}</div>
              <div class="pos-customer-meta">
                <span class="pos-customer-name">{{ $o->customer_name ?? 'Guest Customer' }}</span>
                <span class="pos-customer-phone">
                  <i class="fa-solid fa-phone me-1"></i> {{ $o->customer_phone ?? 'No Phone' }}
                </span>
              </div>
            </div>

            <div class="pos-mobile-card-row">
              <span class="text-muted" style="font-size: 0.8rem;">
                <i class="fa-solid fa-utensils me-1"></i> {{ $itemCount }} items • {{ $isGst ? 'GST Bill' : 'Non-GST' }}
              </span>
              <span class="pos-amount-text">{{ restaurant_currency_symbol() }}{{ number_format($orderGrandTotal, 2) }}</span>
            </div>

            <div class="d-flex gap-2">
              <a href="{{ route('temp.orders.view', $o->id) }}" class="btn-review-order flex-grow-1" style="justify-content: center; height: 42px;">
                <i class="fa-solid fa-eye"></i>
                <span>Review &amp; Approve</span>
              </a>
              <button type="button"
                      class="btn-cancel-order-inline"
                      style="height: 42px; padding: 0 16px;"
                      onclick="openRejectOrderModal({{ $o->id }}, '{{ addslashes($orderDisplayNo) }}', '{{ addslashes($o->customer_name ?? 'Guest Customer') }}')">
                <i class="fa-solid fa-circle-xmark"></i>
                <span>Cancel</span>
              </button>
            </div>
          </div>
          @empty
          @endforelse
        </div>

        @if($orders->count() == 0)
        <!-- Empty State -->
        <div class="text-center py-5 px-3">
          <div style="width: 70px; height: 70px; border-radius: 50%; background: #fff0e6; color: #ff5e14; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; margin: 0 auto 16px;">
            <i class="fa-solid fa-clipboard-check"></i>
          </div>
          <h3 style="font-family: 'Outfit', sans-serif; font-weight: 800; color: #0f172a; margin-bottom: 6px;">No Pending Customer Orders</h3>
          <p style="color: #64748b; font-size: 0.88rem; max-width: 400px; margin: 0 auto;">All contactless customer QR orders have been reviewed and dispatched to the kitchen.</p>
        </div>
        @endif

      </div>

    </div><!-- /.pos-page-wrap -->

  </div><!-- /.pc-content -->
</div><!-- /.pc-container -->

<!-- JS & Scripts -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
@include('includes.script')
@include('temp_orders._reject_modal')

<script>
$(document).ready(function() {
  const table = $('#pendingOrdersTable').DataTable({
    order: [[0, 'desc']],
    responsive: true,
    pageLength: 25,
    dom: 't<"d-flex justify-content-between align-items-center p-3"ip>',
    language: {
      zeroRecords: "No matching pending customer orders found"
    }
  });

  // Connect Custom Search
  $('#customOrderSearch').on('keyup', function() {
    table.search($(this).val()).draw();
  });

  // Refresh Button
  $('#refreshOrdersBtn').on('click', function() {
    $(this).find('i').addClass('fa-spin');
    location.reload();
  });
});
</script>

</body>
</html>