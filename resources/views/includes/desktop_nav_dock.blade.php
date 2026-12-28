@php
  $bbNavVersion = session('nav_layout', 'v2');
  $bbIsV1 = ($bbNavVersion === 'v1');
  $bbUser = auth()->user();
  $bbRole = $bbUser->role ?? 'RES';
  $bbIsRes = $bbRole === 'RES';
  $bbIsSa = $bbRole === 'SA';
  $bbIsFso = $bbRole === 'FSO';

  $bbRestaurant = $bbIsRes ? optional($bbUser->restaurant) : null;
  $bbOutletName = $bbIsRes
      ? ($bbRestaurant->name ?? 'My Restaurant')
      : ($bbIsSa ? 'Super Admin Panel' : 'Franchise Portal');
  $bbSubBadge = $bbIsRes && !empty($bbRestaurant->gstin)
      ? 'GST: ' . $bbRestaurant->gstin
      : ($bbIsRes ? 'POS & Management' : ($bbIsSa ? 'Platform Control' : 'Multi-Outlet'));
  $bbHomeUrl = $bbIsSa ? route('admin.dashboard') : ($bbIsFso ? route('franchise.dashboard') : route('dashboard'));

  $bbNameParts = preg_split('/\s+/', trim((string) ($bbUser->name ?? 'U')));
  $bbInitials = strtoupper(substr($bbNameParts[0] ?? 'U', 0, 1) . substr($bbNameParts[1] ?? '', 0, 1));
  if (strlen($bbInitials) < 1) {
      $bbInitials = 'U';
  }
@endphp

<style>
  .bb-desktop-shell {
    display: none;
  }

  @if(!$bbIsV1)
  @media (min-width: 768px) {
    .pc-sidebar,
    .pc-header {
      display: none !important;
    }

    .pc-container {
      margin-left: 0 !important;
      top: 0 !important;
      padding-top: 0 !important;
      min-height: calc(100vh - 140px) !important;
    }

    .pc-container .pc-content {
      max-width: 1440px;
      margin: 0 auto;
      padding: 24px !important;
    }

    .bb-desktop-shell {
      display: block;
      position: relative;
      z-index: 1025;
      font-family: 'Rubik', -apple-system, BlinkMacSystemFont, sans-serif;
    }
  }

  /* System-wide V2 Clean Table Design (Desktop, Tablet & Mobile) */
  .pc-container .table-responsive:not(.no-v2-table) {
    border: 1px solid #CBD5E1;
    border-radius: 14px;
    background: #FFFFFF;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
  }

  .pc-container .table:not(.no-v2-table) {
    margin-bottom: 0 !important;
    border-collapse: collapse;
  }

  .pc-container .table:not(.no-v2-table) thead th {
    background: #F8FAFC !important;
    color: #475569 !important;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 0.72rem !important;
    font-weight: 700 !important;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    padding: 12px 14px !important;
    border-top: none !important;
    border-bottom: 1px solid #E2E8F0 !important;
    white-space: nowrap;
  }

  .pc-container .table:not(.no-v2-table) tbody td {
    padding: 12px 14px !important;
    font-size: 0.86rem;
    color: #0F172A;
    border-bottom: 1px solid #F1F5F9 !important;
    vertical-align: middle;
  }

  .pc-container .table:not(.no-v2-table) tbody tr:last-child td {
    border-bottom: none !important;
  }

  .pc-container .table:not(.no-v2-table) tbody tr:hover td {
    background-color: #FFF7ED !important;
  }

  @media (max-width: 767.98px) {
    .pc-container .table-responsive:not(.no-v2-table) {
      border-radius: 12px;
    }
    .pc-container .table:not(.no-v2-table) thead th {
      font-size: 0.68rem !important;
      padding: 10px 10px !important;
    }
    .pc-container .table:not(.no-v2-table) tbody td {
      font-size: 0.8rem;
      padding: 10px 10px !important;
    }
  }
  @endif

  /* 1. Top Brand & Utility Bar */
  .bb-topbar {
    background: #0F172A;
    color: #F8FAFC;
    border-bottom: 2px solid #EA580C;
    padding: 12px 24px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
  }

  .bb-topbar-left {
    display: flex;
    align-items: center;
    gap: 14px;
    min-width: 0;
  }

  .bb-brand-pill {
    display: inline-flex;
    align-items: center;
    padding: 6px 12px;
    border-radius: 8px;
    background: #FFFFFF;
    color: #0F172A;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-weight: 700;
    font-size: 15px;
    text-decoration: none;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.12);
    white-space: nowrap;
  }

  .bb-brand-pill span:last-child {
    color: #C2410C;
  }

  .bb-outlet-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 6px 12px;
    border-radius: 8px;
    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(148, 163, 184, 0.3);
    min-width: 0;
  }

  .bb-outlet-badge i,
  .bb-outlet-badge .material-symbols-outlined {
    color: #EA580C;
    font-size: 16px;
  }

  .bb-outlet-name {
    font-size: 13px;
    font-weight: 500;
    color: #F8FAFC;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 190px;
  }

  .bb-outlet-sub {
    font-family: 'Red Hat Mono', monospace;
    font-size: 11.5px;
    color: rgba(248, 250, 252, 0.72);
    white-space: nowrap;
  }

  .bb-cmd-btn {
    flex: 1;
    max-width: 420px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 8px 12px;
    border-radius: 8px;
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(148, 163, 184, 0.35);
    color: rgba(248, 250, 252, 0.85);
    cursor: pointer;
    transition: background 120ms ease-out;
  }

  .bb-cmd-btn:hover {
    background: rgba(255, 255, 255, 0.14);
  }

  .bb-cmd-btn-left {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12.5px;
  }

  .bb-cmd-btn-left .material-symbols-outlined {
    color: #EA580C;
    font-size: 18px;
  }

  .bb-cmd-kbd {
    padding: 2px 6px;
    border-radius: 4px;
    background: #0F172A;
    border: 1px solid rgba(148, 163, 184, 0.45);
    font-family: 'Red Hat Mono', monospace;
    font-size: 11px;
    color: rgba(248, 250, 252, 0.82);
  }

  .bb-topbar-right {
    display: flex;
    align-items: center;
    gap: 12px;
  }

  .bb-profile-wrap {
    position: relative;
    padding-left: 12px;
    border-left: 1px solid rgba(148, 163, 184, 0.35);
  }

  .bb-profile-btn {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 4px 8px;
    border-radius: 8px;
    background: transparent;
    border: none;
    color: #F8FAFC;
    cursor: pointer;
    transition: background 120ms ease-out;
  }

  .bb-profile-btn:hover {
    background: rgba(255, 255, 255, 0.1);
  }

  .bb-avatar-sq {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    background: #C2410C;
    color: #FFFFFF;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-weight: 700;
    font-size: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
  }

  .bb-profile-meta {
    text-align: left;
    line-height: 1.2;
  }

  .bb-profile-name {
    font-size: 13px;
    font-weight: 500;
    color: #F8FAFC;
    margin: 0;
  }

  .bb-profile-role {
    font-size: 11.5px;
    color: rgba(248, 250, 252, 0.72);
    margin: 0;
  }

  .bb-profile-menu {
    display: none;
    position: absolute;
    right: 0;
    top: calc(100% + 8px);
    width: 245px;
    border-radius: 12px;
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    box-shadow: 0 12px 30px rgba(15, 23, 42, 0.16);
    padding: 6px;
    z-index: 1050;
    color: #0F172A;
  }

  .bb-profile-menu.show {
    display: block;
  }

  .bb-profile-menu-head {
    padding: 8px 12px;
    border-bottom: 1px solid #E2E8F0;
    margin-bottom: 4px;
  }

  .bb-profile-menu-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 12px;
    border-radius: 8px;
    font-size: 12.5px;
    color: #0F172A;
    text-decoration: none;
    transition: background 120ms ease-out;
  }

  .bb-profile-menu-item:hover {
    background: rgba(255, 237, 213, 0.7);
    color: #0F172A;
  }

  .bb-profile-menu-item i {
    width: 18px;
    text-align: center;
    color: #C2410C;
    font-size: 14px;
  }

  .bb-profile-menu-item.danger {
    color: #BA1A1A;
    border-top: 1px solid #E2E8F0;
    margin-top: 4px;
    padding-top: 10px;
  }

  .bb-profile-menu-item.danger i {
    color: #BA1A1A;
  }

  /* 2. Top Solid-Square Navigation Dock */
  .bb-dock-nav {
    position: relative;
    background: #FFFFFF;
    border-bottom: 1px solid #CBD5E1;
    padding: 10px 24px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
  }

  .bb-dock-grid {
    max-width: 1440px;
    margin: 0 auto;
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 8px;
  }

  @media (min-width: 1024px) {
    .bb-dock-grid {
      grid-template-columns: repeat(10, minmax(0, 1fr));
    }
  }

  .bb-dock-tile {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
    padding: 6px 8px;
    border-radius: 8px;
    text-align: center;
    text-decoration: none;
    background: transparent;
    border: 1px solid transparent;
    color: #0F172A;
    cursor: pointer;
    transition: background 120ms ease-out, border-color 120ms ease-out;
  }

  .bb-dock-tile:hover {
    background: rgba(255, 237, 213, 0.55);
    color: #0F172A;
  }

  .bb-dock-tile.active {
    background: #FFEDD5;
    border-color: rgba(194, 65, 12, 0.4);
    color: #7C2D12;
  }

  .bb-dock-tile.disabled-link {
    opacity: 0.45;
    pointer-events: none;
  }

  .bb-dock-sq {
    position: relative;
    width: 40px;
    height: 40px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 17px;
    transition: transform 120ms ease-out;
  }

  .bb-dock-tile:hover .bb-dock-sq {
    transform: translateY(-1px);
  }

  .bb-sq-solid {
    background: #C2410C;
    color: #FFFFFF;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.12);
  }

  .bb-sq-bolt {
    background: #EA580C;
    color: #FFFFFF;
    box-shadow: 0 1px 3px rgba(234, 88, 12, 0.35);
  }

  .bb-sq-soft {
    background: #FFEDD5;
    color: #7C2D12;
  }

  .bb-sq-dark {
    background: #0F172A;
    color: #F8FAFC;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.18);
  }

  .bb-dock-label {
    font-size: 12px;
    font-weight: 500;
    line-height: 1.2;
    color: inherit;
    max-width: 100%;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  .bb-more-btn {
    border: 1px dashed #CBD5E1;
  }

  .bb-more-btn:hover {
    border-color: #C2410C;
    background: rgba(255, 237, 213, 0.6);
  }

  .bb-more-badge {
    position: absolute;
    top: -6px;
    right: -6px;
    padding: 2px 6px;
    border-radius: 9999px;
    background: #C2410C;
    color: #FFFFFF;
    font-family: 'Red Hat Mono', monospace;
    font-size: 10px;
    line-height: 1;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
  }

  .bb-more-popover {
    display: none;
    position: absolute;
    right: 24px;
    top: calc(100% + 8px);
    width: min(940px, calc(100vw - 48px));
    max-width: 940px;
    border-radius: 12px;
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    box-shadow: 0 20px 35px rgba(15, 23, 42, 0.16);
    padding: 18px;
    z-index: 1045;
  }

  .bb-more-popover.show {
    display: block;
  }

  .bb-more-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-bottom: 12px;
    margin-bottom: 12px;
    border-bottom: 1px solid #E2E8F0;
  }

  .bb-more-grid {
    display: grid;
    grid-template-columns: repeat(6, minmax(0, 1fr));
    gap: 10px;
    max-height: 400px;
    overflow-y: auto;
  }

  /* Submenu Popover */
  .bb-submenu-popover {
    display: none;
    position: fixed;
    min-width: 230px;
    max-width: 290px;
    border-radius: 12px;
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    box-shadow: 0 20px 35px rgba(15, 23, 42, 0.22);
    padding: 8px;
    z-index: 9999;
    font-family: 'Rubik', -apple-system, BlinkMacSystemFont, sans-serif;
  }

  .bb-submenu-popover.show {
    display: block !important;
  }

  .bb-submenu-title {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-weight: 700;
    font-size: 12.5px;
    color: #0F172A;
    padding: 6px 10px 8px;
    border-bottom: 1px solid #E2E8F0;
    margin-bottom: 6px;
    display: flex;
    align-items: center;
    justify-content: space-between;
  }

  .bb-submenu-list {
    display: flex;
    flex-direction: column;
    gap: 3px;
    max-height: 320px;
    overflow-y: auto;
  }

  .bb-submenu-link {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 10px;
    border-radius: 8px;
    font-size: 12.5px;
    font-weight: 500;
    color: #0F172A;
    text-decoration: none;
    transition: background 120ms ease-out;
  }

  .bb-submenu-link:hover {
    background: rgba(255, 237, 213, 0.75);
    color: #7C2D12;
  }

  .bb-submenu-link.active {
    background: #FFEDD5;
    color: #C2410C;
    font-weight: 600;
  }

  .bb-submenu-dot {
    width: 6px;
    height: 6px;
    border-radius: 9999px;
    background: #CBD5E1;
    flex-shrink: 0;
  }

  .bb-submenu-link.active .bb-submenu-dot,
  .bb-submenu-link:hover .bb-submenu-dot {
    background: #EA580C;
  }

  /* Quick Search Modal */
  .bb-cmd-modal {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.45);
    backdrop-filter: blur(4px);
    z-index: 1060;
    align-items: flex-start;
    justify-content: center;
    padding-top: 90px;
  }

  .bb-cmd-modal.show {
    display: flex;
  }

  .bb-cmd-dialog {
    width: 100%;
    max-width: 540px;
    background: #FFFFFF;
    border-radius: 12px;
    border: 1px solid #CBD5E1;
    box-shadow: 0 25px 50px rgba(15, 23, 42, 0.25);
    overflow: hidden;
  }

  .bb-cmd-input-wrap {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 16px;
    border-bottom: 1px solid #E2E8F0;
  }

  .bb-cmd-input-wrap input {
    border: none;
    outline: none;
    width: 100%;
    font-size: 14px;
    color: #0F172A;
    font-family: 'Rubik', sans-serif;
  }

  .bb-cmd-results {
    max-height: 320px;
    overflow-y: auto;
    padding: 8px;
  }

  .bb-cmd-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 9px 12px;
    border-radius: 8px;
    text-decoration: none;
    color: #0F172A;
    font-size: 13px;
    font-weight: 500;
  }

  .bb-cmd-item:hover {
    background: #FFEDD5;
    color: #7C2D12;
  }
</style>

<div class="bb-desktop-shell" id="bbDesktopShell">
  <!-- 1. Top Brand & Utility Bar -->
  <header class="bb-topbar">
    <div class="bb-topbar-left">
      <a href="{{ $bbHomeUrl }}" class="bb-brand-pill">
        <span>Bill&amp;</span><span>Bite</span>
      </a>
      <div class="bb-outlet-badge">
        <span class="material-symbols-outlined" aria-hidden="true">{{ $bbIsRes ? 'storefront' : 'admin_panel_settings' }}</span>
        <span class="bb-outlet-name">{{ $bbOutletName }}</span>
        <span class="bb-outlet-sub">{{ $bbSubBadge }}</span>
      </div>
    </div>

    <button type="button" id="bbOpenCmdBtn" class="bb-cmd-btn">
      <span class="bb-cmd-btn-left">
        <span class="material-symbols-outlined" aria-hidden="true">search</span>
        <span>Search any option...</span>
      </span>
      <kbd class="bb-cmd-kbd">⌘K</kbd>
    </button>

    <div class="bb-topbar-right">
      <a href="{{ route('nav.layout.switch', 'v1') }}"
         title="Switch to Classic V1 Sidebar (this session only)"
         style="display:inline-flex;align-items:center;gap:6px;padding:6px 11px;border-radius:8px;background:rgba(255,255,255,0.08);border:1px solid rgba(148,163,184,0.35);color:#F8FAFC;font-size:12px;font-weight:500;text-decoration:none;white-space:nowrap;">
        <span class="material-symbols-outlined" style="font-size:16px;color:#FB923C;" aria-hidden="true">dock_to_right</span>
        <span>V1 Classic</span>
      </a>
      <div class="bb-profile-wrap">
        <button type="button" id="bbProfileBtn" class="bb-profile-btn" aria-expanded="false">
          <div class="bb-avatar-sq">{{ $bbInitials }}</div>
          <div class="bb-profile-meta">
            <p class="bb-profile-name">{{ $bbUser->name }}</p>
            <p class="bb-profile-role">{{ $bbIsRes ? ($bbUser->isOwner() ? 'Owner' : ($bbUser->role_type ?: 'Staff')) : ($bbIsFso ? 'Franchise Owner' : 'Super Admin') }}</p>
          </div>
          <span class="material-symbols-outlined" style="font-size: 18px; color: rgba(248,250,252,0.75);" aria-hidden="true">expand_more</span>
        </button>

        <div id="bbProfileMenu" class="bb-profile-menu">
          <div class="bb-profile-menu-head">
            <div style="font-weight: 600; font-size: 13px;">{{ $bbUser->name }}</div>
            <div style="font-size: 11.5px; color: #475569;">{{ $bbOutletName }}</div>
          </div>
          @if($bbIsRes && ($bbUser->isOwner() || $bbUser->role_type === 'ADMIN'))
            <a href="{{ route('restaurant.profile.index') }}" class="bb-profile-menu-item">
              <i class="fas fa-store"></i>
              <span>Restaurant Profile</span>
            </a>
            <a href="{{ route('admin.subscriptions.index') }}" class="bb-profile-menu-item">
              <i class="fas fa-credit-card"></i>
              <span>Billing &amp; Subscription</span>
            </a>
            <a href="{{ route('restaurant.support.tickets') }}" class="bb-profile-menu-item">
              <i class="fas fa-headset"></i>
              <span>Customer Support</span>
            </a>
          @elseif($bbIsRes && $bbUser->hasHrmAccess())
            <a href="{{ route('user.hrm.index') }}" class="bb-profile-menu-item">
              <i class="fas fa-id-card-alt"></i>
              <span>My User HRM</span>
            </a>
          @endif
          <a href="{{ route('logout') }}" class="bb-profile-menu-item danger">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
          </a>
        </div>
      </div>
    </div>
  </header>

  <!-- 2. Top Solid-Square Navigation Dock -->
  <nav class="bb-dock-nav" aria-label="Primary module navigation">
    <div class="bb-dock-grid" id="bbDockGrid"></div>

    <div class="bb-more-popover" id="bbMorePopover">
      <div class="bb-more-head">
        <div>
          <div style="font-family: 'Plus Jakarta Sans', sans-serif; font-weight: 700; font-size: 15px; color: #0F172A;">More Modules</div>
          <div style="font-size: 12px; color: #475569;">Additional tools, settings, and reports</div>
        </div>
        <span id="bbMoreCountPill" style="padding: 2px 10px; border-radius: 6px; background: #FFEDD5; color: #7C2D12; font-size: 11.5px; font-weight: 600;">0 Modules</span>
      </div>
      <div class="bb-more-grid" id="bbMoreGrid"></div>
    </div>
  </nav>
</div>

<!-- Submenu Popover (rendered at body level to avoid stacking-context clipping) -->
<div class="bb-submenu-popover" id="bbSubmenuPopover" role="menu">
  <div class="bb-submenu-title">
    <span id="bbSubmenuTitle">Submenu</span>
    <span class="material-symbols-outlined" style="font-size:15px;color:#64748B;">chevron_right</span>
  </div>
  <div class="bb-submenu-list" id="bbSubmenuList"></div>
</div>

<!-- Quick Search Command Modal -->
<div class="bb-cmd-modal" id="bbCmdModal" role="dialog" aria-modal="true" aria-label="Quick navigation search">
  <div class="bb-cmd-dialog">
    <div class="bb-cmd-input-wrap">
      <span class="material-symbols-outlined" style="color: #EA580C;" aria-hidden="true">search</span>
      <input type="text" id="bbCmdInput" placeholder="Type to jump to any page (e.g. Rapid Bill, Plans, Orders)...">
      <button type="button" id="bbCmdClose" style="border: none; background: #F1F5F9; border-radius: 6px; padding: 3px 8px; font-size: 11px; cursor: pointer;">ESC</button>
    </div>
    <div class="bb-cmd-results" id="bbCmdResults"></div>
  </div>
</div>

<script>
(function () {
  var dockGrid = document.getElementById('bbDockGrid');
  var moreGrid = document.getElementById('bbMoreGrid');
  var morePopover = document.getElementById('bbMorePopover');
  var moreCountPill = document.getElementById('bbMoreCountPill');
  var submenuPopover = document.getElementById('bbSubmenuPopover');
  var submenuTitle = document.getElementById('bbSubmenuTitle');
  var submenuList = document.getElementById('bbSubmenuList');
  if (submenuPopover && submenuPopover.parentNode !== document.body) {
    document.body.appendChild(submenuPopover);
  }
  var sidebarLinks = document.querySelectorAll('.pc-sidebar .pc-navbar > li.pc-item > a.pc-link');

  if (!dockGrid || !sidebarLinks.length) return;

  var items = [];
  var activeSubmenuOwner = null;

  sidebarLinks.forEach(function (a) {
    var parentLi = a.closest('li.pc-item');
    if (parentLi && parentLi.classList.contains('v2-dock-hide')) return;
    var textEl = a.querySelector('.pc-mtext');
    var iconEl = a.querySelector('.pc-micon i');
    var label = textEl ? textEl.textContent.trim() : a.textContent.trim();
    if (!label) return;
    var isDisabled =
      a.classList.contains('disabled') ||
      a.classList.contains('sidebar-disabled-item') ||
      (parentLi && (parentLi.classList.contains('disabled') || parentLi.classList.contains('sidebar-disabled-item')));

    var children = [];
    if (parentLi) {
      Array.prototype.forEach.call(parentLi.children, function (childEl) {
        if (childEl.tagName === 'UL' && childEl.classList.contains('pc-submenu')) {
          childEl.querySelectorAll('li.pc-item > a.pc-link').forEach(function (subA) {
            var subHref = subA.getAttribute('href') || '#';
            var subLabel = subA.textContent.trim();
            if (!subLabel || subHref === '#!' || subHref === '#') return;
            children.push({
              href: subHref,
              label: subLabel,
              isActive: subA.classList.contains('active_class') || subA.classList.contains('active')
            });
          });
        }
      });
    }

    var hasActiveChild = children.some(function (c) { return c.isActive; });
    var isParentActive = a.classList.contains('active_class') || a.classList.contains('active') ||
      (parentLi && (parentLi.classList.contains('active') || parentLi.classList.contains('pc-trigger'))) ||
      hasActiveChild;

    items.push({
      href: a.getAttribute('href') || '#',
      label: label,
      iconClass: iconEl ? iconEl.className : 'fas fa-circle',
      isActive: isParentActive,
      isDisabled: isDisabled,
      children: children
    });
  });

  function getSquareTone(label, idx, isActive) {
    var lower = label.toLowerCase();
    if (isActive) return 'bb-sq-solid';
    if (lower.includes('rapid bill') || lower.includes('master report') || lower.includes('vip')) return 'bb-sq-bolt';
    if (lower.includes('hrm') || lower.includes('staff') || lower.includes('customer') || lower.includes('user')) return 'bb-sq-dark';
    return idx % 2 === 0 ? 'bb-sq-solid' : 'bb-sq-soft';
  }

  function openSubmenuForItem(item, triggerEl) {
    if (!submenuPopover || !item.children.length) return;
    if (activeSubmenuOwner === triggerEl && submenuPopover.classList.contains('show')) {
      submenuPopover.classList.remove('show');
      activeSubmenuOwner = null;
      return;
    }

    activeSubmenuOwner = triggerEl;
    submenuTitle.textContent = item.label;
    submenuList.innerHTML = '';

    item.children.forEach(function (child) {
      var link = document.createElement('a');
      link.href = child.href;
      link.className = 'bb-submenu-link' + (child.isActive ? ' active' : '');
      link.innerHTML = '<span class="bb-submenu-dot"></span><span>' + child.label + '</span>';
      submenuList.appendChild(link);
    });

    var rect = triggerEl.getBoundingClientRect();
    submenuPopover.classList.add('show');
    var popWidth = submenuPopover.offsetWidth || 240;
    var popHeight = submenuPopover.offsetHeight || 220;
    var left = Math.min(Math.max(12, rect.left), window.innerWidth - popWidth - 12);
    var top = rect.bottom + 8;
    if (top + popHeight > window.innerHeight - 12) {
      var aboveTop = rect.top - popHeight - 8;
      top = aboveTop >= 12 ? aboveTop : Math.max(12, window.innerHeight - popHeight - 12);
    }
    submenuPopover.style.left = left + 'px';
    submenuPopover.style.top = top + 'px';
  }

  function createTile(item, idx, isInsideMore) {
    var hasSubmenu = item.children && item.children.length > 0;
    var el = document.createElement(hasSubmenu ? 'button' : 'a');
    if (hasSubmenu) {
      el.type = 'button';
      el.setAttribute('data-has-submenu', '1');
      if (item.isDisabled) el.disabled = true;
    } else if (item.isDisabled) {
      el.href = 'javascript:void(0)';
      el.setAttribute('aria-disabled', 'true');
      el.setAttribute('tabindex', '-1');
      el.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
      });
    } else {
      el.href = item.href;
    }
    el.className = 'bb-dock-tile' + (item.isActive ? ' active' : '') + (item.isDisabled ? ' disabled-link' : '');
    el.title = item.label;

    var sq = document.createElement('span');
    sq.className = 'bb-dock-sq ' + getSquareTone(item.label, idx, item.isActive);
    var ic = document.createElement('i');
    ic.className = item.iconClass;
    ic.setAttribute('aria-hidden', 'true');
    sq.appendChild(ic);

    var lbl = document.createElement('span');
    lbl.className = 'bb-dock-label';
    lbl.textContent = item.label + (hasSubmenu ? ' ▾' : '');

    el.appendChild(sq);
    el.appendChild(lbl);

    if (hasSubmenu && !item.isDisabled) {
      el.addEventListener('click', function (e) {
        e.stopPropagation();
        if (!isInsideMore && morePopover) {
          morePopover.classList.remove('show');
        }
        openSubmenuForItem(item, el);
      });
    }

    return el;
  }

  var maxDirect = items.length > 10 ? 9 : items.length;
  var directItems = items.slice(0, maxDirect);
  var extraItems = items.slice(maxDirect);

  directItems.forEach(function (item, idx) {
    dockGrid.appendChild(createTile(item, idx, false));
  });

  if (extraItems.length > 0) {
    var moreBtn = document.createElement('button');
    moreBtn.type = 'button';
    moreBtn.id = 'bbMoreBtn';
    moreBtn.className = 'bb-dock-tile bb-more-btn';
    moreBtn.setAttribute('aria-expanded', 'false');

    var hasActiveExtra = extraItems.some(function (i) { return i.isActive; });
    if (hasActiveExtra) moreBtn.classList.add('active');

    moreBtn.innerHTML =
      '<span class="bb-dock-sq bb-sq-dark">' +
        '<span class="material-symbols-outlined" style="font-size:20px;" aria-hidden="true">apps</span>' +
        '<span class="bb-more-badge">+' + extraItems.length + '</span>' +
      '</span>' +
      '<span class="bb-dock-label" style="color:#C2410C;">More ▾</span>';

    dockGrid.appendChild(moreBtn);
    moreCountPill.textContent = extraItems.length + ' Modules';

    extraItems.forEach(function (item, idx) {
      moreGrid.appendChild(createTile(item, idx, true));
    });

    moreBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      var open = morePopover.classList.toggle('show');
      moreBtn.setAttribute('aria-expanded', String(open));
    });
  }

  // Profile Dropdown
  var profileBtn = document.getElementById('bbProfileBtn');
  var profileMenu = document.getElementById('bbProfileMenu');
  if (profileBtn && profileMenu) {
    profileBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      var open = profileMenu.classList.toggle('show');
      profileBtn.setAttribute('aria-expanded', String(open));
      if (morePopover) morePopover.classList.remove('show');
    });
  }

  document.addEventListener('click', function (e) {
    if (submenuPopover && !submenuPopover.contains(e.target) && !e.target.closest('.bb-dock-tile[data-has-submenu="1"]')) {
      submenuPopover.classList.remove('show');
      activeSubmenuOwner = null;
    }
    if (morePopover && !morePopover.contains(e.target) && !e.target.closest('#bbMoreBtn')) {
      morePopover.classList.remove('show');
    }
    if (profileMenu && !profileMenu.contains(e.target) && !e.target.closest('#bbProfileBtn')) {
      profileMenu.classList.remove('show');
    }
  });

  // Quick Search Command Modal (⌘K / Ctrl+K)
  var cmdModal = document.getElementById('bbCmdModal');
  var cmdInput = document.getElementById('bbCmdInput');
  var cmdResults = document.getElementById('bbCmdResults');
  var openCmdBtn = document.getElementById('bbOpenCmdBtn');
  var closeCmdBtn = document.getElementById('bbCmdClose');

  var searchableItems = [];
  items.forEach(function (it) {
    if (it.isDisabled) return;
    if (it.children && it.children.length > 0) {
      it.children.forEach(function (ch) {
        searchableItems.push({
          href: ch.href,
          label: it.label + ' → ' + ch.label,
          iconClass: it.iconClass
        });
      });
    } else if (it.href && it.href !== '#!' && it.href !== '#') {
      searchableItems.push(it);
    }
  });

  function renderCmdResults(query) {
    var q = (query || '').toLowerCase().trim();
    cmdResults.innerHTML = '';
    var matches = searchableItems.filter(function (it) {
      return !q || it.label.toLowerCase().includes(q);
    });
    if (!matches.length) {
      cmdResults.innerHTML = '<div style="padding:16px;text-align:center;color:#64748B;font-size:13px;">No matching modules found.</div>';
      return;
    }
    matches.forEach(function (it) {
      var a = document.createElement('a');
      a.href = it.href;
      a.className = 'bb-cmd-item';
      a.innerHTML = '<span class="bb-dock-sq bb-sq-soft" style="width:30px;height:30px;font-size:14px;"><i class="' + it.iconClass + '"></i></span><span>' + it.label + '</span>';
      cmdResults.appendChild(a);
    });
  }

  function openCmd() {
    cmdModal.classList.add('show');
    cmdInput.value = '';
    renderCmdResults('');
    setTimeout(function () { cmdInput.focus(); }, 30);
  }

  function closeCmd() {
    cmdModal.classList.remove('show');
  }

  if (openCmdBtn) openCmdBtn.addEventListener('click', openCmd);
  if (closeCmdBtn) closeCmdBtn.addEventListener('click', closeCmd);
  if (cmdModal) {
    cmdModal.addEventListener('click', function (e) {
      if (e.target === cmdModal) closeCmd();
    });
  }
  if (cmdInput) {
    cmdInput.addEventListener('input', function () {
      renderCmdResults(cmdInput.value);
    });
    cmdInput.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') {
        var first = cmdResults.querySelector('a.bb-cmd-item');
        if (first) window.location.href = first.getAttribute('href');
      }
    });
  }

  document.addEventListener('keydown', function (e) {
    if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
      e.preventDefault();
      if (cmdModal.classList.contains('show')) closeCmd();
      else openCmd();
    } else if (e.key === 'Escape' && cmdModal.classList.contains('show')) {
      closeCmd();
    }
  });
})();
</script>
