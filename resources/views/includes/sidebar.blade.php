<style type="text/css">
  /* =========================================================
     PREMIUM SIDEBAR THEME & ACTIVE MENU BACKGROUND
     ========================================================= */
  .pc-sidebar {
    background: #0f172a !important;
    background: linear-gradient(180deg, #0f172a 0%, #111827 50%, #090d16 100%) !important;
    border-right: 1px solid rgba(255, 255, 255, 0.07) !important;
    box-shadow: 4px 0 25px rgba(0, 0, 0, 0.18) !important;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
  }
  .pc-sidebar .navbar-wrapper {
    background: transparent !important;
  }
  
  /* Brand Header Container */
  .pc-sidebar .m-header {
    background: rgba(255, 255, 255, 0.03) !important;
    border-bottom: 1px solid rgba(255, 255, 255, 0.07) !important;
    padding: 14px 18px !important;
    height: auto !important;
    min-height: 70px !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
  }
  .pc-sidebar .m-header .b-brand {
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    width: 100% !important;
  }
  .pc-sidebar .m-header img {
    max-height: 42px !important;
    width: auto !important;
    object-fit: contain !important;
    background: #ffffff;
    padding: 6px 14px;
    border-radius: 10px;
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.25);
  }

  /* Section Captions */
  .pc-sidebar .pc-caption {
    padding: 16px 16px 6px 16px !important;
  }
  .pc-sidebar .pc-caption label {
    color: #64748b !important;
    font-size: 11px !important;
    font-weight: 700 !important;
    text-transform: uppercase !important;
    letter-spacing: 0.8px !important;
  }

  /* Navigation Items & Links */
  .pc-sidebar .pc-navbar {
    padding: 12px 10px 40px 10px !important;
  }
  .pc-sidebar .pc-item {
    margin-bottom: 3px !important;
    position: relative !important;
  }
  .pc-sidebar .pc-link {
    color: #94a3b8 !important;
    padding: 10px 14px !important;
    border-radius: 10px !important;
    font-size: 13.5px !important;
    font-weight: 500 !important;
    display: flex !important;
    align-items: center !important;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1) !important;
    border: 1px solid transparent !important;
    text-decoration: none !important;
    position: relative !important;
  }
  .pc-sidebar .pc-link:hover {
    color: #ffffff !important;
    background: rgba(255, 255, 255, 0.08) !important;
    transform: translateX(3px) !important;
  }
  .pc-sidebar .pc-link:hover .pc-micon {
    color: #ff8c42 !important;
    transform: scale(1.1) !important;
  }
  .pc-sidebar .pc-micon {
    color: #94a3b8 !important;
    margin-right: 12px !important;
    width: 22px !important;
    text-align: center !important;
    font-size: 15.5px !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    transition: all 0.2s ease !important;
  }
  .pc-sidebar .pc-micon i, .pc-sidebar .pc-micon svg {
    color: inherit !important;
    font-size: 15.5px !important;
  }
  .pc-sidebar .pc-mtext {
    flex: 1 !important;
    white-space: nowrap !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
    letter-spacing: 0.2px !important;
  }
  .pc-sidebar .pc-arrow {
    color: #64748b !important;
    font-size: 12px !important;
    transition: transform 0.22s ease !important;
  }

  /* =========================================================
     ACTIVE MENU HIGHLIGHT (GLOWING BRAND ORANGE PILL)
     ========================================================= */
  .active_class,
  .pc-sidebar .pc-link.active_class,
  .pc-sidebar .pc-navbar > .pc-item.active > .pc-link:not(.pc-hasmenu > .pc-link) {
    background: linear-gradient(135deg, #ff6a00 0%, #ff8533 100%) !important;
    color: #ffffff !important;
    font-weight: 600 !important;
    box-shadow: 0 4px 18px rgba(255, 106, 0, 0.45) !important;
    border-radius: 10px !important;
    border: 1px solid rgba(255, 255, 255, 0.2) !important;
    transform: none !important;
  }
  .active_class .pc-micon,
  .active_class .pc-micon i,
  .active_class .pc-mtext,
  .pc-sidebar .pc-link.active_class .pc-micon,
  .pc-sidebar .pc-link.active_class .pc-micon i,
  .pc-sidebar .pc-link.active_class .pc-mtext {
    color: #ffffff !important;
  }
  .pc-sidebar .pc-link.active_class::before,
  .active_class::before {
    display: none !important;
  }

  /* Active Parent Dropdown Menu Trigger */
  .pc-sidebar .pc-item.pc-hasmenu.pc-trigger > .pc-link,
  .pc-sidebar .pc-link.active-parent {
    background: rgba(255, 106, 0, 0.14) !important;
    color: #ff8c42 !important;
    border: 1px solid rgba(255, 106, 0, 0.28) !important;
    border-radius: 10px !important;
  }
  .pc-sidebar .pc-item.pc-hasmenu.pc-trigger > .pc-link .pc-micon,
  .pc-sidebar .pc-item.pc-hasmenu.pc-trigger > .pc-link .pc-arrow,
  .pc-sidebar .pc-link.active-parent .pc-micon,
  .pc-sidebar .pc-link.active-parent .pc-arrow {
    color: #ff8c42 !important;
  }

  /* Submenu Dropdown Container */
  .pc-sidebar .pc-submenu {
    background: rgba(0, 0, 0, 0.32) !important;
    border-radius: 10px !important;
    margin: 4px 4px 8px 4px !important;
    padding: 6px 4px !important;
    border: 1px solid rgba(255, 255, 255, 0.05) !important;
    list-style: none !important;
  }
  .pc-sidebar .pc-submenu .pc-item {
    margin-bottom: 2px !important;
  }
  .pc-sidebar .pc-submenu .pc-link {
    padding: 8px 12px 8px 20px !important;
    font-size: 13px !important;
    color: #94a3b8 !important;
    border-radius: 8px !important;
  }
  .pc-sidebar .pc-submenu .pc-link:hover {
    background: rgba(255, 255, 255, 0.08) !important;
    color: #ffffff !important;
    transform: translateX(2px) !important;
  }
  .pc-sidebar .pc-submenu .pc-link.active_class {
    background: linear-gradient(135deg, #ff6a00 0%, #ff8533 100%) !important;
    color: #ffffff !important;
    box-shadow: 0 3px 12px rgba(255, 106, 0, 0.35) !important;
    border: 1px solid rgba(255, 255, 255, 0.15) !important;
  }

  /* Disabled State */
  .sidebar-disabled-item {
    pointer-events: none !important;
    opacity: 0.45 !important;
    filter: grayscale(80%) blur(0.6px) !important;
    user-select: none !important;
  }

  /* Custom Sleek Scrollbar */
  .pc-sidebar .navbar-content {
    max-height: calc(100vh - 70px) !important;
    overflow-y: auto !important;
  }
  .pc-sidebar .navbar-content::-webkit-scrollbar {
    width: 4px;
  }
  .pc-sidebar .navbar-content::-webkit-scrollbar-track {
    background: transparent;
  }
  .pc-sidebar .navbar-content::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.15);
    border-radius: 10px;
  }
  .pc-sidebar .navbar-content::-webkit-scrollbar-thumb:hover {
    background: rgba(255, 255, 255, 0.3);
  }

  /* Robust Sidebar Toggle Support */
  @media (min-width: 1025px) {
    .pc-sidebar.pc-sidebar-hide {
      width: 0 !important;
      min-width: 0 !important;
      overflow: hidden !important;
      transform: translateX(-260px) !important;
      opacity: 0 !important;
      pointer-events: none !important;
      border-right: none !important;
    }
    .pc-sidebar.pc-sidebar-hide ~ .pc-header {
      left: 0 !important;
      width: 100% !important;
      transition: left 0.25s ease, width 0.25s ease !important;
    }
    .pc-sidebar.pc-sidebar-hide ~ .pc-container,
    .pc-sidebar.pc-sidebar-hide ~ .pc-footer {
      margin-left: 0 !important;
      transition: margin-left 0.25s ease !important;
    }
  }

  /* Robust Mobile Sidebar Drawer Support */
  @media (max-width: 1024px) {
    .pc-sidebar {
      left: -260px !important;
      width: 260px !important;
      transform: none !important;
      opacity: 1 !important;
      pointer-events: auto !important;
      z-index: 1050 !important;
      transition: left 0.25s cubic-bezier(0.4, 0, 0.2, 1) !important;
    }
    .pc-sidebar.mob-sidebar-active {
      left: 0 !important;
      box-shadow: 6px 0 30px rgba(0, 0, 0, 0.35) !important;
    }
    .pc-sidebar.mob-sidebar-active .navbar-wrapper {
      position: relative !important;
      z-index: 5 !important;
      background: linear-gradient(180deg, #0f172a 0%, #111827 50%, #090d16 100%) !important;
      height: 100vh !important;
    }
    .pc-sidebar .pc-menu-overlay {
      z-index: 1 !important;
      background: rgba(15, 23, 42, 0.45) !important;
      cursor: pointer;
    }
  }
</style>

<nav class="pc-sidebar">
  <div class="navbar-wrapper">
    <div class="m-header">
      <a href="#" class="b-brand text-primary">
        <img src="{{asset('logo.png')}}" class="img-fluid logo-lg" alt="logo">
      </a>
    </div>
    <div class="navbar-content">
      <ul class="pc-navbar">

        @if(auth()->user()->role == "SA")
        {{-- ==================== ADMIN ROUTES ==================== --}}
        @php
          $saUser = auth()->user();
          $saPerms = $saUser->permissions ?? [];
          $hasEuUsProvision = ($saUser->role === 'SA');
          $activeAdminRegion = $hasEuUsProvision ? strtoupper((string) session('admin_region', 'IND')) : 'IND';
          if (!in_array($activeAdminRegion, ['IND', 'US', 'EU'], true)) {
              $activeAdminRegion = 'IND';
          }
          $isEuUsRegionActive = in_array($activeAdminRegion, ['US', 'EU'], true);
        @endphp

        <li class="pc-item">
          <a href="{{route('admin.dashboard')}}" class="pc-link @if(Request::is('admin/dashboard*') || request()->routeIs('admin.dashboard')) active_class @endif">
            <span class="pc-micon"><i class="fas fa-sitemap"></i></span>
            <span class="pc-mtext">Dashboard</span>
          </a>
        </li>

        <li class="pc-item">
          <a href="{{route('admin.notifications.index')}}" class="pc-link @if(Request::is('admin/notifications*')) active_class @endif">
            <span class="pc-micon"><i class="fas fa-bell"></i></span>
            <span class="pc-mtext">Notifications</span>
          </a>
        </li>

        @if($saUser->id == 1 || in_array('restaurant_master', $saPerms))
        @if(!$isEuUsRegionActive)
        <li class="pc-item">
          <a href="{{route('manage.restaurant')}}" class="pc-link @if(Request::is('*manage-restaurant*') && !Request::is('*eu-us-manage-restaurant*')) active_class @endif">
            <span class="pc-micon"><i class="fas fa-utensils"></i></span>
            <span class="pc-mtext">Restaurant Master</span>
          </a>
        </li>
        @else
        <li class="pc-item">
          <a href="{{route('eu_us.manage.restaurant')}}" class="pc-link @if(Request::is('*eu-us-manage-restaurant*')) active_class @endif">
            <span class="pc-micon"><i class="fas fa-globe"></i></span>
            <span class="pc-mtext">EU / US Restaurant Master</span>
          </a>
        </li>
        @endif
        @endif

        @if($saUser->id == 1 || in_array('plan_master', $saPerms))
        @if(!$isEuUsRegionActive)
        <li class="pc-item">
          <a href="{{route('plans.index')}}" class="pc-link @if(Request::is('*plans*') && !Request::is('*eu-us-plans*') && !Request::is('*manage-restaurant/plans*')) active_class @endif">
            <span class="pc-micon"><i class="fas fa-layer-group"></i></span>
            <span class="pc-mtext">Plan Master</span>
          </a>
        </li>
        @else
        <li class="pc-item">
          <a href="{{route('eu-us-plans.index')}}" class="pc-link @if(Request::is('*eu-us-plans*')) active_class @endif">
            <span class="pc-micon"><i class="fas fa-globe"></i></span>
            <span class="pc-mtext">EU / US Plan Master</span>
          </a>
        </li>
        @endif
        @endif

        @if($saUser->id == 1 || in_array('payment_history', $saPerms))
        @if(!$isEuUsRegionActive)
        <li class="pc-item">
          <a href="{{route('admin.payment.history')}}" class="pc-link @if(Request::is('*payment-history*') && !Request::is('*eu-us-payment-history*')) active_class @endif">
            <span class="pc-micon"><i class="fas fa-receipt"></i></span>
            <span class="pc-mtext">Payment History</span>
          </a>
        </li>
        <li class="pc-item">
          <a href="{{route('admin.gst.report')}}" class="pc-link @if(Request::is('*gst-report*')) active_class @endif">
            <span class="pc-micon"><i class="fas fa-file-invoice-dollar"></i></span>
            <span class="pc-mtext">GST Report</span>
          </a>
        </li>
        @else
        <li class="pc-item">
          <a href="{{route('admin.eu-us.payment.history')}}" class="pc-link @if(Request::is('*eu-us-payment-history*')) active_class @endif">
            <span class="pc-micon"><i class="fab fa-stripe-s"></i></span>
            <span class="pc-mtext">EU / US Payment History</span>
          </a>
        </li>
        @endif
        <li class="pc-item">
          <a href="{{route('admin.whatsapp.wallet.index')}}" class="pc-link @if(Request::is('*whatsapp-wallet*')) active_class @endif">
            <span class="pc-micon"><i class="fab fa-whatsapp"></i></span>
            <span class="pc-mtext">WhatsApp Wallet &amp; Rate</span>
          </a>
        </li>
        @endif

        @if($saUser->id == 1 || in_array('admin_crm', $saPerms))
        @if(!$isEuUsRegionActive)
        <li class="pc-item">
          <a href="{{route('admin.crm.index')}}" class="pc-link @if(Request::is('admin/crm*')) active_class @endif">
            <span class="pc-micon"><i class="fas fa-address-book"></i></span>
            <span class="pc-mtext">Admin CRM</span>
          </a>
        </li>
        @else
        <li class="pc-item">
          <a href="{{route('admin.eu-us-leads.index')}}" class="pc-link @if(Request::is('*eu-us-leads*')) active_class @endif">
            <span class="pc-micon"><i class="fas fa-globe-americas"></i></span>
            <span class="pc-mtext">US / EU Leads</span>
          </a>
        </li>
        @endif
        @endif

        @if($saUser->id == 1 || in_array('marketing_notifications', $saPerms))
        <li class="pc-item">
          <a href="{{route('admin.marketing.index')}}" class="pc-link @if(Request::is('*marketing*')) active_class @endif">
            <span class="pc-micon"><i class="fas fa-paper-plane"></i></span>
            <span class="pc-mtext">Send Notification</span>
          </a>
        </li>
        @endif

        @if($saUser->id == 1 || in_array('blog_posts', $saPerms))
        <li class="pc-item">
          <a href="{{route('admin.blog.index')}}" class="pc-link @if(Request::is('*admin/blog*')) active_class @endif">
            <span class="pc-micon"><i class="fas fa-newspaper"></i></span>
            <span class="pc-mtext">Blog Posts</span>
          </a>
        </li>
        @endif

        @if($saUser->id == 1 || in_array('customer_support', $saPerms))
        <li class="pc-item">
          <a href="{{ route('admin.support.tickets') }}" class="pc-link @if(Request::is('*admin-support*')) active_class @endif">
            <span class="pc-micon"><i class="fas fa-headset"></i></span>
            <span class="pc-mtext">Customer Support</span>
          </a>
        </li>
        @endif

        @if($saUser->id == 1 || in_array('admin_user_management', $saPerms))
        <li class="pc-item">
          <a href="{{route('admin.users.index')}}" class="pc-link @if(Request::is('admin/users*') || Request::is('users*')) active_class @endif">
            <span class="pc-micon"><i class="fas fa-users-cog"></i></span>
            <span class="pc-mtext">Admin Users</span>
          </a>
        </li>
        @endif

        @if($saUser->id == 1 || in_array('admin_user_management', $saPerms) || in_array('fso_management', $saPerms))
        <li class="pc-item">
          <a href="{{route('admin.fso.index')}}" class="pc-link @if(Request::is('*franchise-owners*') || Request::is('*fso*')) active_class @endif">
            <span class="pc-micon"><i class="fas fa-handshake"></i></span>
            <span class="pc-mtext">Franchise Owners</span>
          </a>
        </li>
        @endif
        {{-- ==================== END ADMIN ROUTES ==================== --}}
        @elseif(auth()->user()->role == "FSO")
        {{-- ==================== FRANCHISE SPONSORSHIP OWNER ROUTES ==================== --}}
        <li class="pc-item">
          <a href="{{ route('franchise.dashboard') }}" class="pc-link @if(Request::is('*franchise-owners-dashboard*') || Request::is('*franchise-dashboard*')) active_class @endif">
            <span class="pc-micon"><i class="fas fa-chart-line"></i></span>
            <span class="pc-mtext">Franchise Dashboard</span>
          </a>
        </li>
        <li class="pc-item">
          <a href="{{ route('franchise.performance.index') }}" class="pc-link @if(Request::is('*franchise/performance*') || Request::is('*franchise-performance*')) active_class @endif">
            <span class="pc-micon"><i class="fas fa-tachometer-alt"></i></span>
            <span class="pc-mtext">Performance</span>
          </a>
        </li>
        @endif


        @php
          $subRestId = method_exists(auth()->user(), 'getSubscriptionRestaurantId') ? auth()->user()->getSubscriptionRestaurantId() : auth()->user()->restaurant_id;
          $active = null;
          if (!empty($subRestId)) {
            $active = DB::table('subscriptions')
              ->where('user_id', $subRestId)
              ->where(function($query) {
                  $query->where('status', 'active')
                        ->orWhere(function($q) {
                            $q->where('status', 'completed')
                              ->whereDate('end_date', '>=', now());
                        });
              })
              ->latest('id')
              ->first();
          }
          $plan_details = $active ? DB::table('plans')->where('id', $active->plan_id)->first() : null;
          $disabledClass = empty($active) ? 'sidebar-disabled-item' : '';
          $isBarPlanEnabled = (auth()->user()->role === 'SA') || ($plan_details && ($plan_details->bar_management_checkbox ?? 'N') === 'Y');
          $isHrmPlanEnabled = (auth()->user()->role === 'SA') || !$plan_details || (($plan_details->hrm_management_checkbox ?? 'Y') !== 'N');
        @endphp

        @if(auth()->user()->role == "RES")
        {{-- ==================== RESTAURANT ROUTES ==================== --}}

        <li class="pc-item {{ $disabledClass }}">
          <a href="{{route('dashboard')}}" class="pc-link @if(request()->routeIs('dashboard') || (Request::is('dashboard*') && !Request::is('admin/dashboard*'))) active_class @endif">
            <span class="pc-micon"><i class="fas fa-sitemap"></i></span>
            <span class="pc-mtext">Dashboard</span>
          </a>
        </li>
        {{-- Hidden: New Dashboard
        <li class="pc-item {{ $disabledClass }}">
          <a href="{{route('restaurant.new_dashboard')}}" class="pc-link @if(request()->routeIs('restaurant.new_dashboard')) active_class @endif">
            <span class="pc-micon"><i class="fas fa-th-large"></i></span>
            <span class="pc-mtext">New Dashboard</span>
          </a>
        </li>
        --}}

        @php
          $hasAnyMenuTabPerm = auth()->user()->hasPermission('menu_master')
            || auth()->user()->hasPermission('dish_addon_master')
            || auth()->user()->hasPermission('menu_availability');
          $menuMasterLandingRoute = auth()->user()->hasPermission('menu_master')
            ? route('manage.category')
            : (auth()->user()->hasPermission('menu_availability') ? route('menu.availability') : route('addon.index'));
          $isMenuMasterHubActive = Request::is('*manage-menu-category*')
            || Request::is('*manage-category*')
            || Request::is('*manage-food-items*')
            || Request::is('*dish-addons*')
            || Request::is('*addon*')
            || Request::is('*menu-availability*')
            || Request::is('*menu-discount*');
        @endphp

        @if($hasAnyMenuTabPerm)
        <li class="pc-item {{ $disabledClass }}">
          <a href="{{ $menuMasterLandingRoute }}" class="pc-link @if($isMenuMasterHubActive) active_class @endif">
            <span class="pc-micon"><i class="fas fa-utensils"></i></span>
            <span class="pc-mtext">Menu Master</span>
          </a>
        </li>
        @endif

        @if(auth()->user()->hasPermission('dish_addon_master') || auth()->user()->hasPermission('menu_master'))
        <li class="pc-item v2-dock-hide {{ $disabledClass }}">
          <a href="{{route('addon.index')}}" class="pc-link @if(Request::is('*dish-addons*') || Request::is('*addon*')) active_class @endif">
            <span class="pc-micon"><i class="fas fa-puzzle-piece"></i></span>
            <span class="pc-mtext">Dish Addon Master</span>
          </a>
        </li>
        @endif

        @if(auth()->user()->hasPermission('menu_availability'))
        <li class="pc-item v2-dock-hide {{ $disabledClass }}">
          <a href="{{route('menu.availability')}}" class="pc-link @if(Request::is('*menu-availability*') || Request::is('*menu-discount*')) active_class @endif">
            <span class="pc-micon"><i class="fas fa-clipboard-list"></i></span>
            <span class="pc-mtext">Menu Availability</span>
          </a>
        </li>
        @endif

        {{-- Table Management (Direct Link to Tabbed Hub) --}}
        @if(auth()->user()->hasPermission('table_master'))
        @php
          $isTableActive = Request::is('*table-category*') || Request::is('*table-manage*');
        @endphp
        <li class="pc-item {{ $disabledClass }}">
          <a href="{{ route('table.manage') }}" class="pc-link {{ $isTableActive ? 'active_class' : '' }}">
            <span class="pc-micon">
              <i class="fas fa-chair"></i>
            </span>
            <span class="pc-mtext">Table Management</span>
          </a>
        </li>
        @endif

        <li class="pc-item {{ $disabledClass }}">
          <a href="{{ route('restaurant.reservations.index') }}" class="pc-link @if(Request::is('*restaurant-reservations*')) active_class @endif">
            <span class="pc-micon"><i class="fas fa-calendar-check text-warning"></i></span>
            <span class="pc-mtext">Restaurant Reservation</span>
          </a>
        </li>

        {{-- Bar Management Dropdown --}}
        @if($isBarPlanEnabled && (auth()->user()->hasPermission('bar_management') || auth()->user()->hasPermission('menu_master')))
        @php
          $isBarActive = Request::is('*bar/*') || Request::is('*bar-*') || request()->routeIs('bar.*');
        @endphp
        <li class="pc-item pc-hasmenu {{ $isBarActive ? 'pc-trigger active' : '' }} {{ $disabledClass }}">
          <a href="#!" class="pc-link {{ $isBarActive ? 'active-parent' : '' }}">
            <span class="pc-micon">
              <i class="fas fa-cocktail"></i>
            </span>
            <span class="pc-mtext">Bar Management</span>
            <span class="pc-arrow">
              <i data-feather="chevron-right"></i>
            </span>
          </a>

          <ul class="pc-submenu" style="{{ $isBarActive ? 'display: block;' : '' }}">
            <li class="pc-item">
              <a href="{{ route('bar.category.index') }}" class="pc-link @if(Request::is('*bar/manage-category*') || request()->routeIs('bar.category.*')) active_class @endif">
                <span class="pc-micon"><i class="fas fa-layer-group"></i></span>
                <span class="pc-mtext">Category Management</span>
              </a>
            </li>
            <li class="pc-item">
              <a href="{{ route('bar.brand.index') }}" class="pc-link @if(Request::is('*bar/brands*') || request()->routeIs('bar.brand.*')) active_class @endif">
                <span class="pc-micon"><i class="fas fa-certificate"></i></span>
                <span class="pc-mtext">Brand Management</span>
              </a>
            </li>
            <li class="pc-item">
              <a href="{{ route('bar.item.index') }}" class="pc-link @if(Request::is('*bar/items*') || request()->routeIs('bar.item.*') || Request::is('*bar/variations*') || request()->routeIs('bar.variation.*')) active_class @endif">
                <span class="pc-micon"><i class="fas fa-wine-bottle"></i></span>
                <span class="pc-mtext">Item Management</span>
              </a>
            </li>
            <!-- <li class="pc-item">
              <a href="{{ route('bar.kot.index') }}" class="pc-link @if(Request::is('*bar/kot-counter*') || request()->routeIs('bar.kot.*')) active_class @endif">
                <span class="pc-micon"><i class="fas fa-martini-glass-citrus text-warning"></i></span>
                <span class="pc-mtext">Bar KOT Counter</span>
              </a>
            </li> -->
          </ul>
        </li>
        @endif

        @if(auth()->user()->hasPermission('rapid_bill') || auth()->user()->hasPermission('order_master'))
        <li class="pc-item {{ $disabledClass }}">
          <a href="{{route('rapid.bill')}}" class="pc-link @if(Request::is('*rapid-bill*')) active_class @endif">
            <span class="pc-micon" style="color: #ff6a00;"><i class="fa-solid fa-bolt-lightning"></i></span>
            <span class="pc-mtext d-flex align-items-center justify-content-between">
              <span>Rapid Bill</span>
              <span class="badge bg-warning text-dark font-weight-bold ms-2" style="font-size: 0.65rem; border-radius: 6px; padding: 2px 6px;">FAST POS</span>
            </span>
          </a>
        </li>
        @endif

        @if(auth()->user()->hasPermission('order_master'))
        <li class="pc-item {{ $disabledClass }}">
          <a href="{{route('order.management.dashboard')}}" class="pc-link @if((Request::is('*order-management*') || Request::is('*order-management-dashboard*') || Request::is('admin/order*') || Request::is('order/*')) && !Request::is('*rapid-bill*')) active_class @endif">
            <span class="pc-micon"><i class="fas fa-receipt"></i></span>
            <span class="pc-mtext">Order Master</span>
          </a>
        </li>
        @endif

        {{-- Customer List --}}
        @if(auth()->user()->isOwner() || auth()->user()->hasPermission('order_master') || auth()->user()->hasPermission('customer_list'))
        <li class="pc-item {{ $disabledClass }}">
          <a href="{{ route('restaurant.customers.index') }}" class="pc-link @if(Request::is('*customer-list*') || Request::is('*customers*')) active_class @endif">
            <span class="pc-micon"><i class="fas fa-users"></i></span>
            <span class="pc-mtext">Customer List</span>
          </a>
        </li>
        @endif

        @if(auth()->user()->hasPermission('kitchen_order'))
        <li class="pc-item {{ $disabledClass }}">
          <a href="{{route('manage.kitchen-panel')}}" class="pc-link @if(Request::is('*kitchen*')) active_class @endif">
            <span class="pc-micon"><i class="fas fa-utensils"></i></span>
            <span class="pc-mtext">Kitchen Order</span>
          </a>
        </li>
        @endif

        @if($isBarPlanEnabled && (auth()->user()->hasPermission('bar_management') || auth()->user()->hasPermission('kitchen_order') || auth()->user()->hasPermission('order_master')))
        <li class="pc-item {{ $disabledClass }}">
          <a href="{{ route('bar.kot.index') }}" class="pc-link @if(Request::is('*bar/kot-counter*') || request()->routeIs('bar.kot.*')) active_class @endif">
            <span class="pc-micon"><i class="fas fa-cocktail text-warning"></i></span>
            <span class="pc-mtext">Bar KOT Counter</span>
          </a>
        </li>
        @endif

        @if(auth()->user()->hasPermission('pending_order'))
        <li class="pc-item {{ $disabledClass }}">
          <a href="{{ route('temp.orders') }}" class="pc-link @if(Request::is('*pending-temp-orders*') || Request::is('*temp-orders*') || Request::is('*temp-order*')) active_class @endif">
            <span class="pc-micon"><i class="fas fa-clock"></i></span>
            <span class="pc-mtext">Pending Order</span>
          </a>
        </li>
        @endif

        @if(auth()->user()->hasPermission('billing_subscription'))
        <li class="pc-item">
          <a href="{{ route('admin.subscriptions.index') }}" class="pc-link @if(Request::is('*subscriptions*') || Request::is('*plans/*/subscribe*')) active_class @endif">
            <span class="pc-micon"><i class="fas fa-credit-card"></i></span>
            <span class="pc-mtext">Billing & Subscription</span>
          </a>
        </li>
        @endif

        @if(auth()->user()->hasPermission('customer_support'))
        <li class="pc-item">
          <a href="{{ route('restaurant.support.tickets') }}" class="pc-link @if(Request::is('*restaurant-support*')) active_class @endif">
            <span class="pc-micon"><i class="fas fa-headset"></i></span>
            <span class="pc-mtext">Customer Support</span>
          </a>
        </li>
        @endif

        @if(auth()->user()->hasPermission('staff'))
        <li class="pc-item {{ $disabledClass }}">
          <a href="{{route('restaurant.staff.index')}}" class="pc-link @if(Request::is('*restaurant-staff*') || Request::is('*manage-staff*')) active_class @endif">
            <span class="pc-micon"><i class="fas fa-users"></i></span>
            <span class="pc-mtext">Staff</span>
          </a>
        </li>

        {{-- Admin HRM Dropdown Menu --}}
        @if($isHrmPlanEnabled)
        @php
          $isHrmActive = (Request::is('*attendance*') && !Request::is('*report*') && !Request::is('*user-hrm*')) 
                      || Request::is('*leave-management*') 
                      || Request::is('*staff-extras*') 
                      || Request::is('*extras*') 
                      || Request::is('*salary-management*') 
                      || Request::is('*payroll*');
        @endphp
        <li class="pc-item pc-hasmenu {{ $isHrmActive ? 'pc-trigger active' : '' }} {{ $disabledClass }}">
          <a href="#!" class="pc-link {{ $isHrmActive ? 'active-parent' : '' }}">
            <span class="pc-micon">
              <i class="fas fa-user-tie"></i>
            </span>
            <span class="pc-mtext">Admin HRM</span>
            <span class="pc-arrow">
              <i data-feather="chevron-right"></i>
            </span>
          </a>

          <ul class="pc-submenu" style="{{ $isHrmActive ? 'display: block;' : '' }}">
            <li class="pc-item">
              <a href="{{route('restaurant.attendance.index')}}" class="pc-link @if(Request::is('*attendance*') && !Request::is('*report*') && !Request::is('*user-hrm*')) active_class @endif">
                <span class="pc-micon"><i class="fas fa-user-clock"></i></span>
                <span class="pc-mtext">Attendance</span>
              </a>
            </li>
            <li class="pc-item">
              <a href="{{route('restaurant.leaves.index')}}" class="pc-link @if(Request::is('*leave-management*')) active_class @endif">
                <span class="pc-micon"><i class="fas fa-calendar-minus"></i></span>
                <span class="pc-mtext">Leave Management</span>
              </a>
            </li>
            <li class="pc-item">
              <a href="{{route('restaurant.staff.extras.index')}}" class="pc-link @if(Request::is('*staff-extras*') || Request::is('*extras*')) active_class @endif">
                <span class="pc-micon"><i class="fas fa-coins"></i></span>
                <span class="pc-mtext">Extras</span>
              </a>
            </li>
            <li class="pc-item">
              <a href="{{route('restaurant.salary.index')}}" class="pc-link @if(Request::is('*salary-management*') || Request::is('*payroll*')) active_class @endif">
                <span class="pc-micon"><i class="fas fa-money-check-alt"></i></span>
                <span class="pc-mtext">Salary Management</span>
              </a>
            </li>
          </ul>
        </li>
        @endif
        @endif

        {{-- User HRM (Staff Self-Service Portal) --}}
        @if($isHrmPlanEnabled)
        @php
          $isUserHrmActive = Request::is('*user-hrm*');
        @endphp
        <li class="pc-item pc-hasmenu {{ $isUserHrmActive ? 'pc-trigger active' : '' }} {{ $disabledClass }}">
          <a href="#!" class="pc-link {{ $isUserHrmActive ? 'active-parent' : '' }}">
            <span class="pc-micon">
              <i class="fas fa-id-card-alt"></i>
            </span>
            <span class="pc-mtext">User HRM</span>
            <span class="pc-arrow">
              <i data-feather="chevron-right"></i>
            </span>
          </a>

          <ul class="pc-submenu" style="{{ $isUserHrmActive ? 'display: block;' : '' }}">
            <li class="pc-item">
              <a href="{{ route('user.hrm.index', ['tab' => 'attendance']) }}" class="pc-link @if(Request::is('*user-hrm*') && (request('tab') == 'attendance' || !request('tab'))) active_class @endif">
                <span class="pc-micon"><i class="fas fa-user-clock"></i></span>
                <span class="pc-mtext">My Attendance</span>
              </a>
            </li>
            <li class="pc-item">
              <a href="{{ route('user.hrm.index', ['tab' => 'leaves']) }}" class="pc-link @if(Request::is('*user-hrm*') && request('tab') == 'leaves') active_class @endif">
                <span class="pc-micon"><i class="fas fa-calendar-minus"></i></span>
                <span class="pc-mtext">My Leaves</span>
              </a>
            </li>
            <li class="pc-item">
              <a href="{{ route('user.hrm.index', ['tab' => 'extras']) }}" class="pc-link @if(Request::is('*user-hrm*') && request('tab') == 'extras') active_class @endif">
                <span class="pc-micon"><i class="fas fa-coins"></i></span>
                <span class="pc-mtext">My Extras</span>
              </a>
            </li>
            <li class="pc-item">
              <a href="{{ route('user.hrm.index', ['tab' => 'salary']) }}" class="pc-link @if(Request::is('*user-hrm*') && request('tab') == 'salary') active_class @endif">
                <span class="pc-micon"><i class="fas fa-file-invoice-dollar"></i></span>
                <span class="pc-mtext">My Salary &amp; Slips</span>
              </a>
            </li>
          </ul>
        </li>
        @endif

        @if(auth()->user()->hasPermission('cash_drawer'))
        <li class="pc-item {{ $disabledClass }}">
          <a href="{{ route('cash.drawer.index') }}" class="pc-link @if(Request::is('*cash-drawer*')) active_class @endif">
            <span class="pc-micon"><i class="fas fa-cash-register"></i></span>
            <span class="pc-mtext">Cash Drawer</span>
          </a>
        </li>
        @endif

        @if(auth()->user()->hasPermission('expense_management'))
        <li class="pc-item {{ $disabledClass }}">
          <a href="{{ route('expense.index') }}" class="pc-link @if(Request::is('*expense*')) active_class @endif">
            <span class="pc-micon"><i class="fas fa-wallet"></i></span>
            <span class="pc-mtext">Expense Management</span>
          </a>
        </li>
        @endif

        @if(auth()->user()->isOwner())
        <li class="pc-item {{ $disabledClass }}">
          <a href="{{ route('restaurant.outlets.index') }}" class="pc-link @if(Request::is('*outlets*')) active_class @endif">
            <span class="pc-micon"><i class="fas fa-store-alt"></i></span>
            <span class="pc-mtext">Outlets / Branches</span>
          </a>
        </li>
        @endif

        @if(auth()->user()->isOwner() || auth()->user()->role_type === 'ADMIN' || auth()->user()->hasPermission('restaurant_profile'))
        <li class="pc-item {{ $disabledClass }}">
          <a href="{{ route('restaurant.profile.index') }}" class="pc-link @if(Request::is('*restaurant/profile*')) active_class @endif">
            <span class="pc-micon"><i class="fas fa-id-card"></i></span>
            <span class="pc-mtext">Restaurant Profile</span>
          </a>
        </li>
        @endif

        {{-- Inventory Setting Dropdown --}}
        @if(auth()->user()->hasPermission('inventory_setting'))
        @if(@$plan_details->inventory_checkbox=="Y" || $active == "")
        @php
          $isInvActive = Request::is('*manage-units*') || Request::is('*units*') || Request::is('*products*') || Request::is('*product*') || (Request::is('*supplier*') && !Request::is('*debit-note*')) || Request::is('*purchase*') || Request::is('*stock-out*') || Request::is('*debit-note*') || Request::is('*waste-inventory*');
        @endphp
        <li class="pc-item pc-hasmenu {{ $isInvActive ? 'pc-trigger active' : '' }} {{ $disabledClass }}">
          <a href="#!" class="pc-link {{ $isInvActive ? 'active-parent' : '' }}">
            <span class="pc-micon">
              <i class="fas fa-boxes"></i>
            </span>
            <span class="pc-mtext">Inventory Setting</span>
            <span class="pc-arrow">
              <i data-feather="chevron-right"></i>
            </span>
          </a>

          <ul class="pc-submenu" style="{{ $isInvActive ? 'display: block;' : '' }}">
            <!-- Manage Units -->
            <li class="pc-item">
              <a href="{{ route('manage.units') }}" class="pc-link @if(Request::is('*manage-units*') || Request::is('*units*')) active_class @endif">
                <span class="pc-micon"><i class="fas fa-ruler-combined"></i></span>
                <span class="pc-mtext">Manage Units</span>
              </a>
            </li>

            <!-- Manage Products -->
            <li class="pc-item">
              <a href="{{ route('products.manage') }}" class="pc-link @if(Request::is('*products*') || Request::is('*product*')) active_class @endif">
                <span class="pc-micon"><i class="fas fa-th-list"></i></span>
                <span class="pc-mtext">Manage Products</span>
              </a>
            </li>

            <!-- Manage Suppliers -->
            <li class="pc-item">
              <a href="{{ route('suppliers.index') }}" class="pc-link @if((Request::is('*supplier*') || Request::is('*suppliers*')) && !Request::is('*debit-note*')) active_class @endif">
                <span class="pc-micon"><i class="fas fa-truck"></i></span>
                <span class="pc-mtext">Manage Suppliers</span>
              </a>
            </li>

            <!-- Manage Purchases -->
            <li class="pc-item">
              <a href="{{ route('purchases.index') }}" class="pc-link @if(Request::is('*purchases*') || Request::is('*purchase*')) active_class @endif">
                <span class="pc-micon"><i class="fas fa-file-invoice-dollar"></i></span>
                <span class="pc-mtext">Manage Purchases</span>
              </a>
            </li>

            <!-- Manage Stockout -->
            <li class="pc-item">
              <a href="{{ route('stock-outs.index') }}" class="pc-link @if(Request::is('*stock-outs*') || Request::is('*stock-out*')) active_class @endif">
                <span class="pc-micon"><i class="fas fa-box-open"></i></span>
                <span class="pc-mtext">Manage Stockout</span>
              </a>
            </li>

            <!-- Supplier Debit Note -->
            <li class="pc-item">
              <a href="{{ route('debit-notes.index') }}" class="pc-link @if(Request::is('*debit-notes*') || Request::is('*debit-note*')) active_class @endif">
                <span class="pc-micon"><i class="fas fa-file-invoice"></i></span>
                <span class="pc-mtext">Supplier Debit Note</span>
              </a>
            </li>
            <!-- Waste Inventory -->
            <li class="pc-item">
              <a href="{{ route('waste-inventory.index') }}" class="pc-link @if(Request::is('*waste-inventory*')) active_class @endif">
                <span class="pc-micon"><i class="fas fa-dumpster"></i></span>
                <span class="pc-mtext">Waste Inventory</span>
              </a>
            </li>
          </ul>
        </li>
        @endif
        @endif

        {{-- Master Report Standalone Menu Item --}}
        @php
          $isReportPlanEnabled = !isset($plan_details->report_management_checkbox) || $plan_details->report_management_checkbox != 'N' || empty($active);
        @endphp
        @if(auth()->user()->hasPermission('master_report') && $isReportPlanEnabled)
        @php
          $isMasterReportActive = Request::is('*admin/reports/master*') || Request::is('*master-report*');
        @endphp
        <li class="pc-item {{ $isMasterReportActive ? 'active' : '' }} {{ $disabledClass }}">
          <a href="{{ route('admin.reports.master.overview') }}" class="pc-link {{ $isMasterReportActive ? 'active_class' : '' }}">
            <span class="pc-micon">
              <i class="fas fa-crown text-warning"></i>
            </span>
            <span class="pc-mtext font-weight-bold">Master Report</span>
            <span class="badge bg-warning text-dark ms-auto" style="font-size: 9px; padding: 2px 6px;">VIP</span>
          </a>
        </li>
        @endif

        {{-- Reports Dropdown --}}
        @if((auth()->user()->hasPermission('reports') || auth()->user()->hasPermission('master_report')) && $isReportPlanEnabled)
        @php
          $isReportsActive = Request::is('*report*') || Request::is('*item-gst-summary*') || Request::is('*inventory/live*') || Request::is('*admin/reports/master*');
        @endphp
        <li class="pc-item pc-hasmenu {{ $isReportsActive ? 'pc-trigger active' : '' }} {{ $disabledClass }}">
          <a href="#!" class="pc-link {{ $isReportsActive ? 'active-parent' : '' }}">
            <span class="pc-micon">
              <i class="ti ti-report-analytics"></i>
            </span>
            <span class="pc-mtext">Reports</span>
            <span class="pc-arrow">
              <i data-feather="chevron-right"></i>
            </span>
          </a>

          <ul class="pc-submenu" style="{{ $isReportsActive ? 'display: block;' : '' }}">
            @if(auth()->user()->hasPermission('master_report'))
            <li class="pc-item">
              <a href="{{ route('admin.reports.master.overview') }}" class="pc-link @if(Request::is('*admin/reports/master*')) active_class @endif">
                <span class="pc-micon"><i class="fas fa-crown text-warning"></i></span>
                <span class="pc-mtext font-weight-bold text-warning">Master Executive</span>
              </a>
            </li>
            @endif

            <li class="pc-item">
              <a href="{{ route('order.report.management') }}" class="pc-link @if(Request::is('*report-order-management*')) active_class @endif">
                <span class="pc-micon"><i class="ti ti-file-text"></i></span>
                <span class="pc-mtext">Order Report</span>
              </a>
            </li>

            <li class="pc-item">
              <a href="{{ route('report.item.gst.summary') }}" class="pc-link @if(Request::is('*item-gst-summary*')) active_class @endif">
                <span class="pc-micon"><i class="fas fa-file-invoice-dollar"></i></span>
                <span class="pc-mtext">Item-Wise GST</span>
              </a>
            </li>

            <li class="pc-item">
              <a href="{{ route('order.report.top.analysis') }}" class="pc-link @if(Request::is('*report-top-analysis*')) active_class @endif">
                <span class="pc-micon"><i class="ti ti-trophy"></i></span>
                <span class="pc-mtext">Top Cust. / Dish</span>
              </a>
            </li>

            <li class="pc-item">
              <a href="{{ route('order.report.analysis') }}" class="pc-link @if(Request::is('*report-order-analysis*')) active_class @endif">
                <span class="pc-micon"><i class="ti ti-chart-line"></i></span>
                <span class="pc-mtext">Order Analysis</span>
              </a>
            </li>

            <li class="pc-item">
              <a href="{{ route('report.sales.by.category') }}" class="pc-link @if(Request::is('*report-sales-by-category*')) active_class @endif">
                <span class="pc-micon"><i class="fas fa-layer-group"></i></span>
                <span class="pc-mtext">Sales By Category</span>
              </a>
            </li>

            <li class="pc-item">
              <a href="{{ route('report.popular.items') }}" class="pc-link @if(Request::is('*report-popular-items*')) active_class @endif">
                <span class="pc-micon"><i class="fas fa-fire text-danger"></i></span>
                <span class="pc-mtext">Popular Items</span>
              </a>
            </li>

            <li class="pc-item">
              <a href="{{ route('report.payment.methods') }}" class="pc-link @if(Request::is('*report-payment-methods*')) active_class @endif">
                <span class="pc-micon"><i class="fas fa-credit-card"></i></span>
                <span class="pc-mtext">Payment Methods</span>
              </a>
            </li>

            <li class="pc-item">
              <a href="{{ route('report.customer.analysis') }}" class="pc-link @if(Request::is('*report-customer-analysis*')) active_class @endif">
                <span class="pc-micon"><i class="fas fa-user-friends text-info"></i></span>
                <span class="pc-mtext">New vs Return Cust.</span>
              </a>
            </li>

            @if($isHrmPlanEnabled)
            <li class="pc-item">
              <a href="{{ route('report.staff.attendance') }}" class="pc-link @if(Request::is('*report-staff-attendance*')) active_class @endif">
                <span class="pc-micon"><i class="fas fa-user-clock text-warning"></i></span>
                <span class="pc-mtext">Attendance Report</span>
              </a>
            </li>
            @endif

            <!-- Live Stocks -->
            @if(@$plan_details->inventory_checkbox=="Y" || $active == "")
            <li class="pc-item">
              <a href="{{ route('inventory.live') }}" class="pc-link @if(Request::is('*inventory/live*')) active_class @endif">
                <span class="pc-micon"><i class="fas fa-warehouse"></i></span>
                <span class="pc-mtext">Live Stocks</span>
              </a>
            </li>
            @endif
          </ul>
        </li>
        @endif

        {{-- Hidden for now: WhatsApp Wallet, WhatsApp Campaigns
        <li class="pc-item {{ $disabledClass }}">
          <a href="{{ route('restaurant.whatsapp.wallet') }}" class="pc-link @if(Request::is('*whatsapp-wallet*')) active_class @endif">
            <span class="pc-micon"><i class="fab fa-whatsapp text-success"></i></span>
            <span class="pc-mtext">WhatsApp Wallet</span>
          </a>
        </li>
        <li class="pc-item {{ $disabledClass }}">
          <a href="{{ route('restaurant.whatsapp.campaigns.index') }}" class="pc-link @if(Request::is('*whatsapp-campaigns*')) active_class @endif">
            <span class="pc-micon"><i class="fas fa-bullhorn text-success"></i></span>
            <span class="pc-mtext">WhatsApp Campaigns</span>
          </a>
        </li>
        --}}

        {{-- ==================== END RESTAURANT ROUTES ==================== --}}
        @endif

        <li class="pc-item mt-2">
          <a href="{{route('logout')}}" class="pc-link text-danger">
            <span class="pc-micon"><i class="fas fa-sign-out-alt text-danger"></i></span>
            <span class="pc-mtext text-danger fw-semibold">Logout</span>
          </a>
        </li>
        
      </ul>
      
    </div>
  </div>
</nav>
<!-- [ Sidebar Menu ] end -->


 <!-- [ Header Topbar ] start -->
<header class="pc-header">
  <div class="header-wrapper"> <!-- [Mobile Media Block] start -->
<div class="me-auto pc-mob-drp">
  <ul class="list-unstyled">
    <!-- ======= Menu collapse Icon ===== -->
    <li class="pc-h-item pc-sidebar-collapse">
      <a href="#" class="pc-head-link ms-0" id="sidebar-hide">
        <i class="ti ti-menu-2"></i>
      </a>
    </li>
    <li class="pc-h-item pc-sidebar-popup">
      <a href="#" class="pc-head-link ms-0" id="mobile-collapse">
        <i class="ti ti-menu-2"></i>
      </a>
    </li>
    <li class="dropdown pc-h-item d-inline-flex d-md-none">
      <a
        class="pc-head-link dropdown-toggle arrow-none m-0"
        data-bs-toggle="dropdown"
        href="#"
        role="button"
        aria-haspopup="false"
        aria-expanded="false"
      >
        <i class="ti ti-search"></i>
      </a>
      <div class="dropdown-menu pc-h-dropdown drp-search">
        <form class="px-3">
          <div class="form-group mb-0 d-flex align-items-center">
            <i data-feather="search"></i>
            <input type="search" class="form-control border-0 shadow-none" placeholder="Search here. . .">
          </div>
        </form>
      </div>
    </li>
    <li class="pc-h-item d-none d-md-inline-flex">
      <form class="header-search">
        <i data-feather="search" class="icon-search"></i>
        <input type="search" class="form-control" placeholder="Search here. . .">
      </form>
    </li>
  </ul>
</div>
<!-- [Mobile Media Block end] -->
<div class="ms-auto">
  <ul class="list-unstyled d-flex align-items-center mb-0">
    @include('includes.qr_notification_dropdown')
    @if(auth()->user()->role === 'RES' && auth()->user()->isOwner())
    @php
      $availableOutlets = auth()->user()->getAvailableOutlets();
      $currRest = \App\Models\RestaurantMaster::find(auth()->user()->restaurant_id);
    @endphp
    @if($availableOutlets->count() > 1 || auth()->user()->hasMultiOutletAccess())
    <li class="dropdown pc-h-item me-2 d-none d-sm-inline-flex">
      <a class="btn btn-outline-warning btn-sm dropdown-toggle d-flex align-items-center gap-2" 
         href="#" 
         data-bs-toggle="dropdown" 
         style="border-radius: 20px; font-weight: 600; padding: 6px 14px; background: rgba(255, 106, 0, 0.08); border-color: #ff6a00; color: #e65100;">
        <i class="fas fa-store-alt text-primary"></i>
        <span class="text-truncate" style="max-width: 160px;">{{ $currRest ? $currRest->name : 'Select Outlet' }}</span>
      </a>
      <div class="dropdown-menu dropdown-menu-end shadow border-0 p-2" style="min-width: 250px; border-radius: 12px;">
        <div class="dropdown-header text-muted text-uppercase fw-bold pb-2" style="font-size: 0.75rem; letter-spacing: 0.5px;">
          <i class="fas fa-exchange-alt me-1"></i> Switch Working Outlet
        </div>
        @foreach($availableOutlets as $outItem)
          <a class="dropdown-item d-flex align-items-center justify-content-between py-2 rounded mb-1 {{ $outItem->id == auth()->user()->restaurant_id ? 'bg-light-primary text-primary fw-bold' : '' }}" 
             href="{{ route('restaurant.outlets.switch', $outItem->id) }}">
            <div class="d-flex align-items-center text-truncate">
              <i class="fas fa-{{ $outItem->isMainRestaurant() ? 'crown text-warning' : 'store text-secondary' }} me-2"></i>
              <span class="text-truncate">{{ $outItem->name }}</span>
            </div>
            @if($outItem->id == auth()->user()->restaurant_id)
              <i class="fas fa-check-circle text-primary ms-2"></i>
            @endif
          </a>
        @endforeach
        <div class="dropdown-divider my-1"></div>
        <a class="dropdown-item text-primary fw-semibold py-2 text-center" href="{{ route('restaurant.outlets.index') }}">
          <i class="fas fa-cog me-1"></i> Manage All Outlets
        </a>
      </div>
    </li>
    @endif
    @endif

    @if(session('nav_layout', 'v2') === 'v1')
    <li class="pc-h-item me-2 d-none d-md-inline-flex">
      <a href="{{ route('nav.layout.switch', 'v2') }}"
         class="btn btn-sm d-flex align-items-center gap-1"
         title="Switch to Modern V2 Top Dock (this session only)"
         style="border-radius: 20px; font-weight: 600; padding: 6px 13px; background: #0F172A; color: #FFFFFF; border: 1px solid #EA580C;">
        <i class="fas fa-sparkles text-warning"></i>
        <span>Switch to V2</span>
      </a>
    </li>
    @endif

    <li class="dropdown pc-h-item header-user-profile">
      <a
        class="pc-head-link dropdown-toggle arrow-none me-0 justify-content-center gap-2"
        data-bs-toggle="dropdown"
        href="#"
        role="button"
        aria-haspopup="false"
        data-bs-auto-close="outside"
        aria-expanded="false"
        title="{{ auth()->user()->name }}"
      >
        <i class="ti ti-user" style="font-size: 20px; line-height: 1; display: inline-flex; align-items: center; justify-content: center;"></i>
        <span>Welcome, {{ auth()->user()->name }}</span>
      </a>
      <div class="dropdown-menu dropdown-user-profile dropdown-menu-end pc-h-dropdown shadow border-0 p-2" style="min-width: 230px; border-radius: 12px;">
        <div class="dropdown-header pb-2">
          <div class="d-flex align-items-center justify-content-between">
            <div class="flex-grow-1 me-2 text-truncate">
              <h6 class="mb-0 text-truncate fw-bold">@if(auth()->user()->role=="RES"){{ optional(auth()->user()->restaurant)->name ?? auth()->user()->name }}@else{{ auth()->user()->name }}@endif</h6>
              <small class="text-muted" style="font-size: 0.75rem;">{{ auth()->user()->role == 'RES' ? (auth()->user()->isOwner() ? 'Restaurant Admin' : (auth()->user()->role_type ?: 'Staff')) : (auth()->user()->role == 'FSO' ? 'Franchise Owner' : 'Super Admin') }}</small>
            </div>
            <a href="{{ route('logout') }}" class="pc-head-link bg-transparent p-1" title="Logout">
              <i class="ti ti-power text-danger fs-5"></i>
            </a>
          </div>
        </div>
        <div class="dropdown-divider my-1"></div>
        @if(auth()->user()->isOwner() || auth()->user()->role_type === 'ADMIN')
        <a href="{{ route('restaurant.profile.index') }}" class="dropdown-item d-flex align-items-center py-2 px-3 rounded mb-1" style="color: #ff6a00; font-weight: 600;">
          <i class="fas fa-user-circle me-2 fs-5"></i>
          <span>Restaurant Profile</span>
        </a>
        @elseif(auth()->user()->hasHrmAccess())
        <a href="{{ route('user.hrm.index') }}" class="dropdown-item d-flex align-items-center py-2 px-3 rounded mb-1" style="color: #ff6a00; font-weight: 600;">
          <i class="fas fa-id-card-alt me-2 fs-5"></i>
          <span>My User HRM</span>
        </a>
        @endif
        <a href="{{ route('logout') }}" class="dropdown-item d-flex align-items-center py-2 px-3 rounded text-danger" style="font-weight: 600;">
          <i class="fas fa-sign-out-alt me-2"></i>
          <span>Logout</span>
        </a>
      </div>
    </li>
  </ul>
</div>
 </div>
</header>

<script>
(function() {
  function closeMobileSidebar() {
    const sidebar = document.querySelector('.pc-sidebar');
    if (sidebar) {
      sidebar.classList.remove('mob-sidebar-active');
    }
    document.querySelectorAll('.pc-menu-overlay').forEach(function(el) {
      el.remove();
    });
  }

  function openMobileSidebar(sidebar) {
    sidebar.classList.remove('pc-sidebar-hide');
    sidebar.classList.add('mob-sidebar-active');
    document.querySelectorAll('.pc-menu-overlay').forEach(function(el) {
      el.remove();
    });
    const overlay = document.createElement('div');
    overlay.className = 'pc-menu-overlay';
    overlay.addEventListener('click', function(ev) {
      ev.preventDefault();
      ev.stopPropagation();
      closeMobileSidebar();
    });
    sidebar.appendChild(overlay);
  }

  // Capture-phase single source of truth so pcoded.js target listeners cannot double-toggle
  document.addEventListener('click', function(e) {
    const toggleBtn = e.target.closest('#sidebar-hide, #mobile-collapse, .pc-sidebar-collapse, .pc-sidebar-popup');
    if (!toggleBtn) return;

    e.preventDefault();
    e.stopPropagation();
    e.stopImmediatePropagation();

    const sidebar = document.querySelector('.pc-sidebar');
    if (!sidebar) return;

    if (window.innerWidth < 768) {
      if (sidebar.classList.contains('mob-sidebar-active')) {
        closeMobileSidebar();
      } else {
        openMobileSidebar(sidebar);
      }
    } else {
      closeMobileSidebar();
      sidebar.classList.toggle('pc-sidebar-hide');
    }
  }, true);

  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && window.innerWidth < 768) {
      closeMobileSidebar();
    }
  });

  window.addEventListener('resize', function() {
    if (window.innerWidth >= 768) {
      closeMobileSidebar();
    }
  });
})();
</script>
@include('includes.desktop_nav_dock')