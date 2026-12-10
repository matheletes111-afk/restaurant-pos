<!DOCTYPE html>
<html lang="en">
<head>
  <title>⚡ Rapid Bill POS • {{ $restaurant->name ?? 'Restaurant' }}</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <meta name="csrf-token" content="{{ csrf_token() }}">

  @include('includes.style')

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700;800&display=swap" rel="stylesheet">
  
  <!-- Font Awesome 6 -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
  <link rel="stylesheet" href="{{ asset('admin_template/css/order-terminal.css') }}?v={{ time() }}">

  <!-- Leaflet Map CSS for Delivery Location Picking -->
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />

  <style>
    :root {
      --rp-primary: #ff5e14;
      --rp-primary-dark: #e04a08;
      --rp-primary-light: #fff3ed;
      --rp-primary-gradient: linear-gradient(135deg, #ff5e14 0%, #ff8c42 100%);
      --rp-dark: #0f172a;
      --rp-slate: #1e293b;
      --rp-muted: #64748b;
      --rp-border: #e2e8f0;
      --rp-border-light: #f1f5f9;
      --rp-bg: #f4f6f9;
      --rp-card: #ffffff;
      --rp-success: #10b981;
      --rp-success-dark: #059669;
      --rp-success-bg: #ecfdf5;
      --rp-danger: #ef4444;
      --rp-danger-bg: #fef2f2;
      --rp-upi: #6366f1;
      --rp-upi-gradient: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
      --rp-cash: #059669;
      --rp-cash-gradient: linear-gradient(135deg, #059669 0%, #10b981 100%);
      --rp-radius-lg: 16px;
      --rp-radius-md: 12px;
      --rp-radius-sm: 8px;
    }

    *, *::before, *::after {
      box-sizing: border-box;
    }

    body {
      font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
      background-color: var(--rp-bg);
      color: var(--rp-slate);
      -webkit-font-smoothing: antialiased;
      overflow-x: hidden;
    }

    /* Top Navigation Bar */
    .rapid-topbar {
      background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
      color: #ffffff;
      padding: 10px 18px;
      border-radius: var(--rp-radius-lg);
      margin-bottom: 14px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      box-shadow: 0 8px 20px rgba(15, 23, 42, 0.12);
      border-bottom: 3px solid var(--rp-primary);
    }

    .rapid-brand {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .btn-rapid-hamburger {
      width: 40px;
      height: 40px;
      border-radius: 10px;
      background: rgba(255, 255, 255, 0.12);
      border: 1px solid rgba(255, 255, 255, 0.25);
      color: #ffffff;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.15rem;
      cursor: pointer;
      transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
      flex-shrink: 0;
    }

    .btn-rapid-hamburger:hover,
    .btn-rapid-hamburger:active {
      background: var(--rp-primary);
      border-color: var(--rp-primary);
      color: #ffffff;
      transform: scale(1.05);
      box-shadow: 0 4px 14px rgba(255, 94, 20, 0.4);
    }

    /* Sidebar Drawer & Toggle CSS Overrides */
    .pc-sidebar {
      z-index: 1030 !important;
    }

    @media (min-width: 1025px) {
      .pc-sidebar {
        transition: width 0.25s ease, margin 0.25s ease, transform 0.25s ease !important;
      }
      .pc-sidebar.pc-sidebar-hide {
        width: 0 !important;
        min-width: 0 !important;
        overflow: hidden !important;
        visibility: hidden !important;
        border: none !important;
        transform: translateX(-100%) !important;
      }
      .pc-sidebar.pc-sidebar-hide ~ .pc-container {
        margin-left: 0 !important;
      }
    }

    @media (max-width: 1024px) {
      .pc-sidebar {
        position: fixed !important;
        top: 0 !important;
        bottom: 0 !important;
        z-index: 1040 !important;
        left: -280px !important;
        width: 280px !important;
        max-width: 85vw !important;
        transition: left 0.3s cubic-bezier(0.4, 0, 0.2, 1), transform 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
        box-shadow: none !important;
        background: #0f172a !important;
      }
      .pc-sidebar.mob-sidebar-active {
        left: 0 !important;
        box-shadow: 10px 0 40px rgba(0, 0, 0, 0.5) !important;
      }
      .pc-sidebar .navbar-wrapper {
        position: relative !important;
        z-index: 1045 !important;
        background: #0f172a !important;
        backdrop-filter: none !important;
        -webkit-backdrop-filter: none !important;
      }
      .pc-menu-overlay {
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        bottom: 0 !important;
        right: 0 !important;
        width: 100vw !important;
        height: 100vh !important;
        background: rgba(15, 23, 42, 0.55) !important;
        backdrop-filter: none !important;
        -webkit-backdrop-filter: none !important;
        z-index: 1035 !important;
      }
    }

    .rapid-brand-icon {
      width: 40px;
      height: 40px;
      background: var(--rp-primary-gradient);
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #fff;
      font-size: 1.2rem;
      box-shadow: 0 4px 10px rgba(255, 94, 20, 0.35);
      flex-shrink: 0;
    }

    .rapid-title {
      font-family: 'Outfit', sans-serif;
      font-size: 1.25rem;
      font-weight: 800;
      color: #ffffff;
      margin: 0;
      display: flex;
      align-items: center;
      gap: 6px;
      flex-wrap: wrap;
    }

    .rapid-badge-speed {
      background: rgba(255, 94, 20, 0.2);
      border: 1px solid rgba(255, 94, 20, 0.4);
      color: #ff9d66;
      font-size: 0.68rem;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.06em;
      padding: 2px 8px;
      border-radius: 16px;
    }

    .rapid-top-actions {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-shrink: 0;
    }

    .rapid-btn-secondary {
      background: rgba(255, 255, 255, 0.1);
      border: 1px solid rgba(255, 255, 255, 0.2);
      color: #ffffff !important;
      padding: 6px 14px;
      border-radius: 24px;
      font-size: 0.82rem;
      font-weight: 700;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      transition: all 0.2s ease;
      white-space: nowrap;
    }

    .rapid-btn-secondary:hover {
      background: rgba(255, 255, 255, 0.2);
      color: #ffffff !important;
      transform: translateY(-1px);
    }

    /* Offline Mode & Batch Sync UI */
    .rapid-net-pill {
      display: inline-flex;
      align-items: center;
      gap: 7px;
      padding: 6px 12px;
      border-radius: 24px;
      font-size: 0.78rem;
      font-weight: 800;
      letter-spacing: 0.02em;
      border: 1px solid rgba(255, 255, 255, 0.2);
      background: rgba(16, 185, 129, 0.16);
      color: #6ee7b7;
      white-space: nowrap;
      transition: all 0.2s ease;
    }
    .rapid-net-pill .net-dot {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background: #10b981;
      box-shadow: 0 0 8px #10b981;
    }
    .rapid-net-pill.is-offline {
      background: rgba(245, 158, 11, 0.2);
      border-color: rgba(245, 158, 11, 0.5);
      color: #fde68a;
    }
    .rapid-net-pill.is-offline .net-dot {
      background: #f59e0b;
      box-shadow: 0 0 8px #f59e0b;
      animation: rapidOfflinePulse 1.4s infinite;
    }
    .rapid-net-pill.is-syncing {
      background: rgba(59, 130, 246, 0.22);
      border-color: rgba(96, 165, 250, 0.55);
      color: #bfdbfe;
    }
    .rapid-net-pill.is-syncing .net-dot {
      background: #60a5fa;
      box-shadow: 0 0 8px #60a5fa;
    }
    @keyframes rapidOfflinePulse {
      0%, 100% { opacity: 1; transform: scale(1); }
      50% { opacity: 0.45; transform: scale(0.8); }
    }
    .rapid-btn-queue {
      background: rgba(255, 255, 255, 0.1);
      border: 1px solid rgba(255, 255, 255, 0.22);
      color: #ffffff;
      padding: 6px 13px;
      border-radius: 24px;
      font-size: 0.8rem;
      font-weight: 700;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      cursor: pointer;
      white-space: nowrap;
      transition: all 0.2s ease;
    }
    .rapid-btn-queue:hover {
      background: rgba(255, 255, 255, 0.2);
    }
    .rapid-btn-queue.has-pending {
      background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
      border-color: transparent;
      color: #ffffff;
      box-shadow: 0 4px 12px rgba(245, 158, 11, 0.35);
    }
    .rapid-offline-banner {
      display: none;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
      padding: 10px 16px;
      border-radius: 12px;
      margin-bottom: 12px;
      font-size: 0.84rem;
      font-weight: 600;
    }
    .rapid-offline-banner.mode-offline {
      background: #fffbeb;
      border: 1.5px solid #fcd34d;
      color: #92400e;
    }
    .rapid-offline-banner.mode-syncing {
      background: #eff6ff;
      border: 1.5px solid #93c5fd;
      color: #1e40af;
    }
    .rapid-offline-banner.mode-warning {
      background: #fef2f2;
      border: 1.5px solid #fca5a5;
      color: #991b1b;
    }
    .rapid-offline-toast-host {
      position: fixed;
      bottom: 20px;
      right: 20px;
      z-index: 10950;
      display: flex;
      flex-direction: column;
      gap: 8px;
      max-width: 380px;
      pointer-events: none;
    }
    .rapid-offline-toast {
      pointer-events: auto;
      padding: 12px 16px;
      border-radius: 12px;
      color: #ffffff;
      font-size: 0.84rem;
      font-weight: 700;
      box-shadow: 0 12px 30px rgba(15, 23, 42, 0.28);
      display: flex;
      align-items: center;
      gap: 10px;
      background: #0f172a;
      border-left: 4px solid #ff5e14;
    }
    .rapid-offline-toast.toast-success { border-left-color: #10b981; }
    .rapid-offline-toast.toast-warning { border-left-color: #f59e0b; }
    .rapid-offline-toast.toast-danger  { border-left-color: #ef4444; }
    .rapid-offline-toast.toast-info    { border-left-color: #3b82f6; }

    /* Main Grid Layout */
    .rapid-workspace {
      display: grid;
      grid-template-columns: minmax(0, 1fr) 420px;
      gap: 16px;
      align-items: start;
      width: 100%;
      max-width: 100%;
      box-sizing: border-box;
    }

    .rapid-workspace > * {
      min-width: 0;
    }

    /* Mobile Segmented Switcher */
    .mobile-pos-switcher {
      display: none;
      background: #e2e8f0;
      padding: 4px;
      border-radius: 30px;
      gap: 4px;
      margin-bottom: 12px;
      width: 100%;
    }

    .mobile-pos-tab {
      flex: 1;
      border: none;
      background: transparent;
      padding: 9px 12px;
      border-radius: 24px;
      font-size: 0.88rem;
      font-weight: 700;
      color: var(--rp-muted);
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      transition: all 0.2s ease;
    }

    .mobile-pos-tab.active {
      background: #ffffff;
      color: var(--rp-dark);
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .mobile-pos-tab.active.tab-bill {
      background: var(--rp-primary);
      color: #ffffff;
    }

    /* Mobile Floating Cart Bar */
    .mobile-floating-cart-bar {
      display: none;
      position: fixed;
      bottom: 0;
      left: 0;
      right: 0;
      background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
      color: #ffffff;
      padding: 10px 16px;
      z-index: 1040;
      box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.25);
      border-top: 2px solid var(--rp-primary);
      animation: slideUpFloat 0.25s ease-out;
    }

    @keyframes slideUpFloat {
      from { transform: translateY(100%); }
      to { transform: translateY(0); }
    }

    /* Menu Section Styles */
    .menu-panel {
      background: var(--rp-card);
      border-radius: var(--rp-radius-lg);
      border: 1.5px solid var(--rp-border);
      padding: 16px;
      box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);
      min-width: 0;
    }

    .menu-filters-bar {
      display: flex;
      flex-direction: column;
      gap: 10px;
      margin-bottom: 14px;
    }

    .search-veg-row {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }

    .search-input-wrap {
      position: relative;
      flex: 1;
      min-width: 180px;
    }

    .search-input-wrap i {
      position: absolute;
      left: 14px;
      top: 50%;
      transform: translateY(-50%);
      color: var(--rp-muted);
      font-size: 0.9rem;
    }

    .search-input {
      width: 100%;
      border: 1.5px solid var(--rp-border);
      border-radius: 30px;
      padding: 8px 16px 8px 36px;
      font-size: 0.88rem;
      font-weight: 600;
      background: #f8fafc;
      outline: none;
      transition: all 0.2s ease;
      box-sizing: border-box;
    }

    .search-input:focus {
      background: #ffffff;
      border-color: var(--rp-primary);
      box-shadow: 0 0 0 3px rgba(255, 94, 20, 0.12);
    }

    .search-clear-btn {
      position: absolute;
      right: 12px;
      top: 50%;
      transform: translateY(-50%);
      background: transparent;
      border: none;
      color: var(--rp-muted);
      cursor: pointer;
      display: none;
      padding: 2px;
    }

    /* Food Type Switcher */
    .food-type-toggles {
      display: flex;
      align-items: center;
      background: #f1f5f9;
      border-radius: 30px;
      padding: 3px;
      gap: 2px;
      flex-shrink: 0;
    }

    .type-toggle-btn {
      border: none;
      background: transparent;
      padding: 6px 12px;
      border-radius: 20px;
      font-size: 0.78rem;
      font-weight: 700;
      color: var(--rp-muted);
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 5px;
      transition: all 0.2s ease;
    }

    .type-toggle-btn.active {
      background: #ffffff;
      color: var(--rp-dark);
      box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
    }

    .type-toggle-btn.active.veg { color: var(--rp-success-dark); }
    .type-toggle-btn.active.nonveg { color: var(--rp-danger); }

    /* Category Filter Tabs */
    .category-scroll-tabs {
      display: flex;
      align-items: center;
      gap: 6px;
      overflow-x: auto;
      padding-bottom: 4px;
      scrollbar-width: thin;
      width: 100%;
    }

    .category-scroll-tabs::-webkit-scrollbar { height: 4px; }
    .category-scroll-tabs::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }

    .cat-tab-btn {
      white-space: nowrap;
      border: 1.5px solid var(--rp-border);
      background: #f8fafc;
      color: var(--rp-slate);
      padding: 6px 12px;
      border-radius: 24px;
      font-size: 0.78rem;
      font-weight: 700;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 5px;
      transition: all 0.2s ease;
      flex-shrink: 0;
    }

    .cat-tab-btn:hover {
      background: #f1f5f9;
      border-color: #cbd5e1;
    }

    .cat-tab-btn.active {
      background: var(--rp-primary);
      border-color: var(--rp-primary);
      color: #ffffff;
      box-shadow: 0 3px 10px rgba(255, 94, 20, 0.3);
    }

    .cat-tab-badge {
      background: rgba(0, 0, 0, 0.08);
      padding: 1px 6px;
      border-radius: 10px;
      font-size: 0.7rem;
    }

    .cat-tab-btn.active .cat-tab-badge {
      background: rgba(255, 255, 255, 0.25);
      color: #ffffff;
    }

    /* Dish Cards Grid */
    .dishes-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
      gap: 10px;
      max-height: calc(100vh - 240px);
      overflow-y: auto;
      overflow-x: hidden;
      padding-right: 4px;
    }

    .dishes-grid::-webkit-scrollbar { width: 5px; }
    .dishes-grid::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }

    .dish-card {
      background: #ffffff;
      border: 1.5px solid var(--rp-border);
      border-radius: var(--rp-radius-md);
      padding: 10px;
      cursor: pointer;
      transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
      position: relative;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      user-select: none;
      min-width: 0;
      box-sizing: border-box;
    }

    .dish-card:hover {
      border-color: var(--rp-primary);
      transform: translateY(-2px);
      box-shadow: 0 6px 16px rgba(255, 94, 20, 0.12);
    }

    .dish-card.in-cart {
      border-color: var(--rp-primary);
      background: #fffcf8;
      box-shadow: 0 0 0 1px var(--rp-primary);
    }

    .dish-top-meta {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 5px;
      gap: 4px;
    }

    .food-symbol {
      width: 15px;
      height: 15px;
      border: 1.5px solid #ccc;
      border-radius: 3px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      padding: 1px;
      flex-shrink: 0;
    }

    .food-symbol.veg { border-color: #10b981; }
    .food-symbol.veg::after {
      content: '';
      width: 7px;
      height: 7px;
      background: #10b981;
      border-radius: 50%;
    }

    .food-symbol.nonveg { border-color: #ef4444; }
    .food-symbol.nonveg::after {
      content: '';
      width: 7px;
      height: 7px;
      background: #ef4444;
      border-radius: 50%;
    }

    .dish-cart-badge {
      background: var(--rp-primary);
      color: #ffffff;
      font-size: 0.72rem;
      font-weight: 800;
      padding: 1px 6px;
      border-radius: 10px;
      display: none;
    }

    .dish-card.in-cart .dish-cart-badge {
      display: inline-block;
    }

    .dish-title {
      font-family: 'Outfit', sans-serif;
      font-size: 0.88rem;
      font-weight: 700;
      color: var(--rp-dark);
      margin: 0 0 3px 0;
      line-height: 1.25;
      display: -webkit-box;
      -webkit-line-clamp: 2;
      -webkit-box-orient: vertical;
      overflow: hidden;
      min-height: 2.2em;
    }

    .dish-category-label {
      font-size: 0.7rem;
      color: var(--rp-muted);
      font-weight: 600;
      margin-bottom: 6px;
    }

    .dish-bottom-bar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-top: auto;
      padding-top: 5px;
      border-top: 1px dashed var(--rp-border-light);
    }

    .dish-price {
      font-family: 'Outfit', sans-serif;
      font-size: 0.98rem;
      font-weight: 800;
      color: var(--rp-dark);
    }

    .dish-add-btn {
      width: 26px;
      height: 26px;
      background: var(--rp-primary-light);
      border: 1px solid rgba(255, 94, 20, 0.3);
      color: var(--rp-primary);
      border-radius: 7px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 0.8rem;
      transition: all 0.15s ease;
      flex-shrink: 0;
    }

    .dish-card:hover .dish-add-btn {
      background: var(--rp-primary);
      color: #ffffff;
    }

    /* Right Checkout Pane */
    .bill-checkout-panel {
      background: #ffffff;
      border-radius: var(--rp-radius-lg);
      border: 1.5px solid var(--rp-border);
      box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
      display: flex;
      flex-direction: column;
      position: sticky;
      top: 16px;
      max-height: calc(100vh - 32px);
      min-width: 0;
      width: 100%;
      box-sizing: border-box;
      overflow-y: auto;
      overflow-x: hidden;
      scroll-behavior: smooth;
    }

    .bill-checkout-panel::-webkit-scrollbar {
      width: 6px;
    }

    .bill-checkout-panel::-webkit-scrollbar-track {
      background: #f8fafc;
      border-radius: 4px;
    }

    .bill-checkout-panel::-webkit-scrollbar-thumb {
      background: #cbd5e1;
      border-radius: 4px;
    }

    .bill-checkout-panel::-webkit-scrollbar-thumb:hover {
      background: #94a3b8;
    }

    .checkout-header {
      background: #f8fafc;
      padding: 10px 14px;
      border-bottom: 1.5px solid var(--rp-border);
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-shrink: 0;
      position: sticky;
      top: 0;
      z-index: 10;
    }

    .checkout-title {
      font-family: 'Outfit', sans-serif;
      font-size: 1.05rem;
      font-weight: 800;
      color: var(--rp-dark);
      margin: 0;
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .btn-clear-all {
      background: transparent;
      border: none;
      color: var(--rp-danger);
      font-size: 0.78rem;
      font-weight: 700;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 4px;
      padding: 3px 6px;
      border-radius: 6px;
      flex-shrink: 0;
    }

    .btn-clear-all:hover {
      background: var(--rp-danger-bg);
    }

    /* Customer & Dining Meta Row */
    .customer-meta-box {
      padding: 10px 14px 8px;
      background: #ffffff;
      border-bottom: 1px solid var(--rp-border-light);
      flex-shrink: 0;
    }

    .customer-input-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 6px;
      margin-bottom: 6px;
    }

    .c-input {
      width: 100%;
      min-width: 0;
      border: 1px solid var(--rp-border);
      border-radius: 6px;
      padding: 6px 8px;
      font-size: 0.8rem;
      font-weight: 600;
      background: #f8fafc;
      outline: none;
      box-sizing: border-box;
    }

    .c-input:focus {
      background: #ffffff;
      border-color: var(--rp-primary);
    }

    .dining-type-selector {
      display: grid;
      grid-template-columns: 1fr 1fr 1fr;
      gap: 6px;
    }

    .pac-container {
      z-index: 99999999 !important;
      border-radius: 8px;
      box-shadow: 0 10px 25px rgba(0,0,0,0.2);
    }

    .custom-map-pin {
      background: transparent !important;
      border: none !important;
    }

    .dining-btn {
      border: 1.5px solid var(--rp-border);
      background: #f8fafc;
      border-radius: 6px;
      padding: 5px 8px;
      font-size: 0.76rem;
      font-weight: 700;
      color: var(--rp-slate);
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 4px;
      transition: all 0.15s ease;
      white-space: nowrap;
    }

    .dining-btn.active {
      background: #0f172a;
      border-color: #0f172a;
      color: #ffffff;
    }

    .table-select-wrap {
      margin-top: 6px;
      display: none;
    }

    /* Cart Items Container */
    .cart-items-wrapper {
      flex: 1 1 auto;
      min-height: 90px;
      max-height: 240px;
      overflow-y: auto;
      overflow-x: hidden;
      padding: 6px 12px;
      background: #ffffff;
      border-bottom: 1.5px solid var(--rp-border);
    }

    .cart-items-wrapper::-webkit-scrollbar { width: 4px; }
    .cart-items-wrapper::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }

    .cart-empty-state {
      padding: 24px 12px;
      text-align: center;
      color: var(--rp-muted);
    }

    .cart-empty-icon {
      font-size: 1.8rem;
      color: #cbd5e1;
      margin-bottom: 4px;
    }

    /* Cart Item Card & Main Row */
    .cart-item-card {
      padding: 7px 0 5px;
      border-bottom: 1px dashed var(--rp-border);
      transition: background 0.15s ease;
      min-width: 0;
      width: 100%;
    }

    .cart-item-card:last-child {
      border-bottom: none;
    }

    .cart-item-main-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 6px;
      min-width: 0;
      width: 100%;
    }

    .cart-item-info {
      flex: 1 1 auto;
      min-width: 0;
      overflow: hidden;
      padding-right: 2px;
    }

    .cart-item-title {
      font-size: 0.84rem;
      font-weight: 700;
      color: var(--rp-dark);
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
      display: block;
      min-width: 0;
    }

    .cart-item-price-meta {
      font-size: 0.7rem;
      color: var(--rp-muted);
      font-weight: 600;
      margin-top: 1px;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .cart-item-actions-wrap {
      display: flex;
      align-items: center;
      gap: 4px;
      flex-shrink: 0;
    }

    /* Associated Addons Nested Panel & Table */
    .cart-dish-addons-panel {
      margin-top: 5px;
      margin-left: 6px;
      background: #fffcf8;
      border: 1px solid #ffedd5;
      border-left: 3px solid #ff5e14;
      border-radius: 6px;
      padding: 4px 6px;
      box-shadow: 0 1px 3px rgba(255, 94, 20, 0.05);
      animation: fadeIn 0.15s ease-out;
    }

    .addons-panel-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 3px;
      padding-bottom: 2px;
      border-bottom: 1px dashed #fed7aa;
    }

    .addons-panel-title {
      font-size: 0.7rem;
      font-weight: 800;
      color: #c2410c;
      display: flex;
      align-items: center;
      gap: 4px;
    }

    .btn-clear-all-addons {
      background: transparent;
      border: none;
      color: #ef4444;
      font-size: 0.65rem;
      font-weight: 700;
      cursor: pointer;
      padding: 0 3px;
    }

    .btn-clear-all-addons:hover {
      text-decoration: underline;
    }

    .addons-nested-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 0.72rem;
    }

    .nested-addon-row td {
      padding: 2px 2px;
      vertical-align: middle;
    }

    .addon-td-name {
      display: flex;
      align-items: center;
      gap: 4px;
      font-weight: 600;
      color: #1e293b;
      max-width: 110px;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .addon-name-txt {
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .addon-td-rate {
      font-size: 0.68rem;
      color: var(--rp-muted);
      font-weight: 600;
      text-align: right;
      padding-right: 3px !important;
      white-space: nowrap;
    }

    .addon-td-qty {
      text-align: center;
      width: 50px;
    }

    .nested-addon-qty-ctrl {
      display: inline-flex;
      align-items: center;
      background: #ffffff;
      border: 1px solid #cbd5e1;
      border-radius: 4px;
      padding: 1px;
    }

    .nested-addon-qty-ctrl .btn-addon-chip-dec,
    .nested-addon-qty-ctrl .btn-addon-chip-inc {
      width: 15px;
      height: 15px;
      background: #f1f5f9;
      border: none;
      border-radius: 2px;
      font-size: 0.65rem;
      font-weight: 800;
      color: #334155;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      padding: 0;
      transition: all 0.1s ease;
    }

    .nested-addon-qty-ctrl .btn-addon-chip-dec:hover,
    .nested-addon-qty-ctrl .btn-addon-chip-inc:hover {
      background: var(--rp-primary);
      color: #ffffff;
    }

    .nested-addon-qty-num {
      font-size: 0.72rem;
      font-weight: 800;
      min-width: 14px;
      text-align: center;
      color: #0f172a;
    }

    .addon-td-total {
      font-family: 'Outfit', sans-serif;
      font-weight: 800;
      font-size: 0.75rem;
      color: #0f172a;
      text-align: right;
      white-space: nowrap;
    }

    .addon-td-del {
      text-align: right;
      width: 16px;
    }

    .addon-td-del .btn-remove-addon {
      background: transparent;
      border: none;
      color: #94a3b8;
      cursor: pointer;
      padding: 1px 2px;
      font-size: 0.72rem;
      transition: color 0.15s ease;
    }

    .addon-td-del .btn-remove-addon:hover {
      color: #ef4444;
    }

    /* Addon Badges & Customization in Rapid Bill */
    .dish-addon-pill {
      background: #fff3ed;
      color: #ff5e14;
      border: 1px solid #ffdecb;
      font-size: 0.62rem;
      font-weight: 700;
      border-radius: 8px;
      padding: 1px 5px;
      display: inline-flex;
      align-items: center;
      gap: 3px;
    }

    .btn-customize-addons {
      background: #f0f9ff;
      border: 1px solid #bae6fd;
      color: #0284c7;
      border-radius: 5px;
      font-size: 0.65rem;
      font-weight: 700;
      padding: 1px 5px;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 2px;
      transition: all 0.15s ease;
      text-decoration: none;
      white-space: nowrap;
      flex-shrink: 0;
    }

    .btn-customize-addons:hover {
      background: #0284c7;
      color: #ffffff;
      border-color: #0284c7;
    }

    .btn-customize-addons.active {
      background: #fff3ed;
      border-color: #ffdecb;
      color: #ff5e14;
    }

    .btn-customize-addons.active:hover {
      background: #ff5e14;
      color: #ffffff;
      border-color: #ff5e14;
    }

    .food-symbol-micro {
      width: 7px;
      height: 7px;
      border-radius: 50%;
      display: inline-block;
      flex-shrink: 0;
    }

    .food-symbol-micro.veg {
      background: #10b981;
    }

    .food-symbol-micro.nonveg {
      background: #ef4444;
    }

    .addon-selection-row {
      display: flex !important;
      align-items: center;
      justify-content: space-between;
      padding: 7px 10px;
      border-radius: 8px;
      background: #f8fafc;
      border: 1.5px solid #e2e8f0;
      cursor: pointer;
      transition: all 0.15s ease;
      user-select: none;
      margin-bottom: 5px;
    }

    .addon-selection-row:hover {
      background: #fff8f5;
      border-color: #ff5e14;
    }

    .addon-selection-row.is-selected {
      background: #fff9f6;
      border-color: #ff5e14;
      box-shadow: 0 2px 6px rgba(255, 94, 20, 0.12);
    }

    .addon-selection-row.is-hidden-addon {
      display: none !important;
    }

    .addon-modal-qty-control {
      display: inline-flex;
      align-items: center;
      background: #ffffff;
      border: 1.5px solid var(--rp-primary);
      border-radius: 5px;
      padding: 1px 2px;
      gap: 3px;
    }

    .btn-addon-modal-qty {
      width: 20px;
      height: 20px;
      background: #fff3ed;
      border: none;
      border-radius: 3px;
      color: var(--rp-primary);
      font-size: 0.8rem;
      font-weight: 800;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      transition: all 0.1s ease;
      line-height: 1;
      padding: 0;
    }

    .btn-addon-modal-qty:hover {
      background: var(--rp-primary);
      color: #ffffff;
    }

    .addon-modal-qty-val {
      min-width: 16px;
      text-align: center;
      font-weight: 800;
      font-size: 0.8rem;
      color: var(--rp-dark);
    }

    /* Qty Control */
    .qty-control {
      display: inline-flex;
      align-items: center;
      background: #f1f5f9;
      border-radius: 5px;
      padding: 1px;
      flex-shrink: 0;
    }

    .btn-qty {
      width: 19px;
      height: 19px;
      border: none;
      background: #ffffff;
      border-radius: 3px;
      font-size: 0.72rem;
      font-weight: 800;
      color: var(--rp-slate);
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: all 0.1s ease;
      padding: 0;
    }

    .btn-qty:hover { background: var(--rp-primary); color: #fff; }

    .qty-display {
      min-width: 18px;
      text-align: center;
      font-size: 0.76rem;
      font-weight: 800;
      color: var(--rp-dark);
      padding: 0 1px;
    }

    /* Item-wise Discount Box */
    .item-disc-wrap {
      display: inline-flex;
      align-items: center;
      background: #f8fafc;
      border: 1px solid var(--rp-border);
      border-radius: 5px;
      padding: 1px 3px;
      gap: 1px;
      flex-shrink: 0;
    }

    .item-disc-label {
      font-size: 0.65rem;
      font-weight: 700;
      color: var(--rp-muted);
    }

    .item-disc-input {
      width: 24px;
      border: none;
      background: transparent;
      font-size: 0.72rem;
      font-weight: 800;
      color: #059669;
      text-align: right;
      outline: none;
      padding: 0;
    }

    .item-disc-unit {
      font-size: 0.65rem;
      font-weight: 800;
      color: var(--rp-muted);
    }

    .cart-item-total {
      font-family: 'Outfit', sans-serif;
      min-width: 48px;
      text-align: right;
      flex-shrink: 0;
    }

    .cart-item-net-val {
      font-size: 0.84rem;
      font-weight: 800;
      color: var(--rp-dark);
      line-height: 1.1;
    }

    .item-disc-tag {
      font-size: 0.6rem;
      color: #059669;
      font-weight: 700;
      line-height: 1;
    }

    .btn-remove-item {
      background: transparent;
      border: none;
      color: #94a3b8;
      cursor: pointer;
      padding: 2px 3px;
      font-size: 0.78rem;
      transition: color 0.15s ease;
      flex-shrink: 0;
    }

    .btn-remove-item:hover { color: var(--rp-danger); }

    /* Summary Calculation Deck */
    .summary-deck {
      background: #f8fafc;
      padding: 8px 14px;
      border-bottom: 1.5px solid var(--rp-border);
      flex-shrink: 0;
    }

    .summary-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      font-size: 0.78rem;
      font-weight: 600;
      color: var(--rp-muted);
      margin-bottom: 2px;
    }

    .summary-row.grand-total-row {
      margin-top: 5px;
      padding-top: 5px;
      border-top: 1.5px dashed #cbd5e1;
      font-size: 1.12rem;
      font-weight: 900;
      color: var(--rp-dark);
    }

    .grand-total-val {
      font-family: 'Outfit', sans-serif;
      color: var(--rp-primary);
      font-size: 1.32rem;
    }

    /* Split Payment Box (Cash & UPI) */
    .split-payment-box {
      padding: 8px 14px;
      background: #ffffff;
      border-bottom: 1.5px solid var(--rp-border);
      flex-shrink: 0;
    }

    .split-header {
      font-size: 0.76rem;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      color: var(--rp-dark);
      margin-bottom: 6px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 4px;
    }

    .split-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 6px;
      margin-bottom: 6px;
    }

    .payment-field-card {
      border: 1.5px solid var(--rp-border);
      border-radius: 8px;
      padding: 5px 8px;
      background: #f8fafc;
      min-width: 0;
      box-sizing: border-box;
      transition: all 0.2s ease;
    }

    .payment-field-card.active-cash {
      border-color: #10b981;
      background: #f0fdf4;
    }

    .payment-field-card.active-upi {
      border-color: #6366f1;
      background: #f5f3ff;
    }

    .p-label {
      font-size: 0.68rem;
      font-weight: 800;
      text-transform: uppercase;
      margin-bottom: 2px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    .p-label.cash-label { color: #059669; }
    .p-label.upi-label { color: #4f46e5; }

    .p-input-wrap {
      position: relative;
      display: flex;
      align-items: center;
      width: 100%;
    }

    .p-input-wrap span {
      position: absolute;
      left: 6px;
      font-weight: 800;
      color: var(--rp-slate);
      font-size: 0.8rem;
    }

    .p-input {
      width: 100%;
      border: 1px solid #cbd5e1;
      border-radius: 5px;
      padding: 4px 6px 4px 18px;
      font-family: 'Outfit', monospace;
      font-size: 0.95rem;
      font-weight: 800;
      color: var(--rp-dark);
      background: #ffffff;
      outline: none;
      box-sizing: border-box;
    }

    .p-input:focus {
      border-color: var(--rp-primary);
    }

    /* Quick Split Action Chips */
    .quick-split-bar {
      display: flex;
      align-items: center;
      gap: 4px;
      flex-wrap: wrap;
    }

    .btn-split-chip {
      background: #f1f5f9;
      border: 1px solid var(--rp-border);
      border-radius: 12px;
      padding: 2px 7px;
      font-size: 0.68rem;
      font-weight: 700;
      color: var(--rp-slate);
      cursor: pointer;
      transition: all 0.15s ease;
    }

    .btn-split-chip:hover {
      background: #e2e8f0;
    }

    .btn-split-chip.chip-cash {
      color: #047857;
      background: #ecfdf5;
      border-color: #a7f3d0;
    }

    .btn-split-chip.chip-upi {
      color: #4338ca;
      background: #eef2ff;
      border-color: #c7d2fe;
    }

    /* Payment Balance Badge */
    .payment-status-badge {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-top: 5px;
      padding: 4px 8px;
      border-radius: 6px;
      font-size: 0.74rem;
      font-weight: 700;
    }

    .payment-status-badge.exact {
      background: #ecfdf5;
      color: #065f46;
      border: 1px solid #a7f3d0;
    }

    .payment-status-badge.due {
      background: #fffbeb;
      color: #92400e;
      border: 1px solid #fde68a;
    }

    .payment-status-badge.excess {
      background: #eff6ff;
      color: #1e40af;
      border: 1px solid #bfdbfe;
    }

    /* Action Footer */
    .checkout-footer {
      padding: 10px 14px;
      background: #ffffff;
      flex-shrink: 0;
      position: sticky;
      bottom: 0;
      z-index: 10;
      border-top: 1.5px solid var(--rp-border);
      box-shadow: 0 -4px 14px rgba(15, 23, 42, 0.08);
    }

    .print-toggle-wrap {
      display: flex;
      align-items: center;
      gap: 6px;
      margin-bottom: 8px;
      font-size: 0.8rem;
      font-weight: 700;
      color: var(--rp-dark);
      cursor: pointer;
    }

    .print-toggle-checkbox {
      width: 16px;
      height: 16px;
      accent-color: var(--rp-primary);
      cursor: pointer;
    }

    .btn-submit-rapid {
      width: 100%;
      background: var(--rp-primary-gradient);
      color: #ffffff;
      border: none;
      border-radius: 10px;
      padding: 11px;
      font-family: 'Outfit', sans-serif;
      font-size: 1.02rem;
      font-weight: 800;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      box-shadow: 0 4px 16px rgba(255, 94, 20, 0.3);
      cursor: pointer;
      transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    }

    .btn-submit-rapid:hover {
      transform: translateY(-1px);
      box-shadow: 0 8px 20px rgba(255, 94, 20, 0.4);
      color: #ffffff;
    }

    .btn-submit-rapid:disabled {
      background: #cbd5e1;
      box-shadow: none;
      cursor: not-allowed;
      transform: none;
    }

    /* Print Preview Modal */
    .modal-backdrop-custom {
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      width: 100vw;
      height: 100vh;
      background: rgba(15, 23, 42, 0.72);
      backdrop-filter: blur(5px);
      -webkit-backdrop-filter: blur(5px);
      z-index: 100000;
      display: none;
      align-items: center;
      justify-content: center;
      padding: 16px;
      overflow-y: auto;
      box-sizing: border-box;
    }

    /* Force center-aligned flex layout even if jQuery sets display: block */
    .modal-backdrop-custom[style*="display: block"],
    .modal-backdrop-custom[style*="display:block"] {
      display: flex !important;
      align-items: center !important;
      justify-content: center !important;
    }

    .modal-box-custom {
      background: #ffffff;
      width: 100%;
      max-width: 460px;
      margin: auto !important;
      border-radius: var(--rp-radius-lg);
      box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);
      overflow: hidden;
      animation: modalSlideIn 0.25s ease-out;
      max-height: 92vh;
      display: flex;
      flex-direction: column;
      position: relative;
    }

    @keyframes modalSlideIn {
      from { transform: translateY(20px) scale(0.96); opacity: 0; }
      to { transform: translateY(0) scale(1); opacity: 1; }
    }

    .modal-header-custom {
      background: #0f172a;
      color: #ffffff;
      padding: 14px 18px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    /* Bar Variation Card & Multi-Peg Stepper */
    .bar-var-card-multi {
      padding: 12px 14px;
      border-radius: 12px;
      border: 2px solid #e2e8f0;
      background: #ffffff;
      transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
      cursor: pointer;
      user-select: none;
      margin-bottom: 8px;
    }

    .bar-var-card-multi:hover {
      border-color: #f59e0b;
      background: #fffcf8;
    }

    .bar-var-card-multi.active {
      border-color: #f59e0b;
      background: #fffcf8;
      box-shadow: 0 4px 14px rgba(245, 158, 11, 0.15);
    }

    .bar-var-checkbox {
      width: 20px;
      height: 20px;
      cursor: pointer;
      accent-color: #f59e0b;
      flex-shrink: 0;
    }

    .btn-bar-var-step {
      width: 28px;
      height: 28px;
      border-radius: 6px;
      border: 1px solid #cbd5e1;
      background: #f8fafc;
      color: #1e293b;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 0.8rem;
      font-weight: 800;
      cursor: pointer;
      transition: all 0.15s ease;
      padding: 0;
    }

    .btn-bar-var-step:hover {
      background: #f59e0b;
      border-color: #f59e0b;
      color: #ffffff;
    }

    .bar-var-qty-val {
      min-width: 24px;
      text-align: center;
      font-size: 0.95rem;
    }

    /* ===================================================
       RESPONSIVE BREAKPOINTS
       =================================================== */
    @media (max-width: 1300px) {
      .rapid-workspace {
        grid-template-columns: minmax(0, 1fr) 380px;
        gap: 12px;
      }
      .dishes-grid {
        grid-template-columns: repeat(auto-fill, minmax(145px, 1fr));
      }
    }

    @media (max-width: 1100px) {
      .rapid-workspace {
        grid-template-columns: minmax(0, 1fr) 350px;
        gap: 10px;
      }
      .dishes-grid {
        grid-template-columns: repeat(auto-fill, minmax(135px, 1fr));
      }
      .dish-title {
        font-size: 0.82rem;
      }
      .dish-price {
        font-size: 0.92rem;
      }
    }

    @media (max-width: 991.98px) {
      .pc-content {
        padding: 10px 8px 90px 8px !important;
      }
      .rapid-workspace {
        display: block !important;
      }
      .mobile-pos-switcher {
        display: flex !important;
      }
      .menu-panel {
        display: none;
        padding: 12px;
      }
      .menu-panel.mobile-active {
        display: block !important;
      }
      .bill-checkout-panel {
        display: none;
        max-height: none !important;
      }
      .bill-checkout-panel.mobile-active {
        display: flex !important;
        position: static !important;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.06);
        border-radius: var(--rp-radius-md);
      }
      .cart-items-wrapper {
        max-height: 320px;
      }
      .dishes-grid {
        max-height: calc(100vh - 260px);
        grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
      }
    }

    @media (max-width: 768px) {
      .search-veg-row {
        flex-direction: column;
        align-items: stretch;
        gap: 8px;
      }
      .food-type-toggles {
        width: 100%;
        justify-content: space-between;
      }
      .type-toggle-btn {
        flex: 1;
        justify-content: center;
        padding: 7px 10px;
      }
    }

    @media (max-width: 576px) {
      .rapid-topbar {
        padding: 8px 12px;
        margin-bottom: 10px;
        border-radius: 10px;
      }
      .rapid-brand {
        gap: 8px;
      }
      .rapid-brand-icon {
        width: 34px;
        height: 34px;
        font-size: 1rem;
        border-radius: 8px;
      }
      .rapid-title {
        font-size: 1rem;
      }
      .rapid-badge-speed {
        font-size: 0.62rem;
        padding: 1px 5px;
      }
      .rapid-btn-secondary {
        padding: 4px 8px;
        font-size: 0.72rem;
      }
      .dishes-grid {
        grid-template-columns: repeat(2, 1fr) !important;
        gap: 8px !important;
        max-height: calc(100vh - 280px);
      }
      .dish-card {
        padding: 8px !important;
      }
      .dish-title {
        font-size: 0.8rem;
        min-height: 2em;
        margin-bottom: 2px;
      }
      .dish-category-label {
        font-size: 0.65rem;
        margin-bottom: 3px;
      }
      .dish-price {
        font-size: 0.9rem;
      }
      .dish-add-btn {
        width: 24px;
        height: 24px;
        font-size: 0.72rem;
      }
      .customer-input-grid {
        grid-template-columns: 1fr;
        gap: 5px;
      }
      .split-row {
        grid-template-columns: 1fr;
        gap: 6px;
      }
      .quick-split-bar {
        gap: 3px;
      }
      .btn-split-chip {
        padding: 2px 6px;
        font-size: 0.66rem;
      }
      .cart-item-main-row {
        flex-wrap: wrap;
      }
      .cart-item-info {
        width: 100%;
        margin-bottom: 3px;
      }
      .cart-item-actions-wrap {
        width: 100%;
        justify-content: space-between;
      }
      .cart-dish-addons-panel {
        margin-left: 2px;
      }
      .modal-box-custom {
        max-width: 95% !important;
        width: 95% !important;
        margin: auto !important;
        border-radius: 14px !important;
      }
      .raw-weight-input-box {
        font-size: 1.15rem !important;
      }
      .raw-weight-stepper-btn {
        font-size: 0.74rem !important;
        padding: 4px 7px !important;
      }
    }
  </style>
</head>
<body>

@include('includes.sidebar')

<div class="pc-container">
  <div class="pc-content">

    <!-- Top Header Bar -->
    <div class="rapid-topbar">
      <div class="rapid-brand">
        <button type="button" class="btn-rapid-hamburger" id="rapidSidebarToggle" title="Toggle Navigation Menu">
          <i class="fa-solid fa-bars"></i>
        </button>
        <div class="rapid-brand-icon">
          <i class="fa-solid fa-bolt"></i>
        </div>
        <div>
          <h1 class="rapid-title">
            Rapid Bill Terminal
            <span class="rapid-badge-speed">⚡ Fast POS</span>
          </h1>
          <div style="font-size: 0.78rem; color: #94a3b8;">
            {{ $restaurant->name ?? 'Restaurant' }} @if(!empty($restaurant->gstin) && $restaurant->shouldShowGstinOnBill()) • GSTIN: {{ $restaurant->gstin }} @endif
          </div>
        </div>
      </div>

      <div class="rapid-top-actions">
        <span class="rapid-net-pill" id="rapidNetStatusPill" title="Live connection status">
          <span class="net-dot"></span>
          <span id="rapidNetStatusText">Online</span>
        </span>
        <button type="button" class="rapid-btn-queue" id="btnOpenOfflineQueue" title="View Offline Bills & Batch Sync Queue">
          <i class="fa-solid fa-cloud-arrow-up"></i>
          <span class="d-none d-sm-inline">Sync Queue</span>
          <span class="badge bg-dark text-white rounded-pill" id="offlinePendingBadge" style="display:none; font-size:0.72rem;">0</span>
        </button>
        <span class="text-white small fw-bold d-none d-lg-inline" id="liveClock">
          <i class="fa-regular fa-clock me-1"></i> --:--:--
        </span>
        <a href="{{ route('order.management.dashboard') }}" class="rapid-btn-secondary">
          <i class="fa-solid fa-table-cells"></i> <span class="d-none d-sm-inline">Floor Orders</span>
        </a>
      </div>
    </div>

    <!-- Offline / Batch Sync Status Banner -->
    <div class="rapid-offline-banner" id="rapidOfflineBanner">
      <div class="d-flex align-items-center gap-2">
        <i class="fa-solid fa-wifi" id="rapidOfflineBannerIcon"></i>
        <span id="rapidOfflineBannerText">Offline Mode active. Bills will be queued locally and synced in batches once internet returns.</span>
      </div>
      <div class="d-flex align-items-center gap-2">
        <div id="rapidSyncProgressWrap" style="display:none; width: 150px;">
          <div class="progress" style="height: 8px; border-radius: 99px; background: rgba(30,64,175,0.15);">
            <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" id="rapidSyncProgressBar" style="width: 0%;"></div>
          </div>
        </div>
        <button type="button" class="btn btn-sm btn-warning fw-bold" id="btnBannerSyncNow" style="border-radius: 20px; font-size: 0.76rem;">
          <i class="fa-solid fa-rotate me-1"></i> Sync Now
        </button>
      </div>
    </div>

    <!-- Mobile View Segmented Switcher (Visible on <= 991px) -->
    <div class="mobile-pos-switcher" id="mobilePosSwitcher">
      <button type="button" class="mobile-pos-tab active" data-tab="menu" id="tabMobileMenu">
        <i class="fa-solid fa-utensils"></i> Menu Items
      </button>
      <button type="button" class="mobile-pos-tab tab-bill" data-tab="bill" id="tabMobileBill">
        <i class="fa-solid fa-receipt"></i> Current Bill
        <span class="badge bg-white text-dark ms-1" id="mobileBillBadge" style="display: none;">0</span>
      </button>
    </div>

    <!-- Main Workspace Grid -->
    <div class="rapid-workspace">

      <!-- LEFT: Fast Menu & Dish Explorer -->
      <div class="menu-panel mobile-active" id="menuPanelSection">
        
        @if(!empty($isBarEnabled))
        <!-- Mode Switcher: Food Menu vs Bar Menu (Smooth Zero Refresh) -->
        <div class="pos-menu-type-tabs mb-3 d-flex gap-2" style="background:#fff; padding:6px; border-radius:12px; border:1.5px solid var(--rp-border);">
          <button type="button" class="btn-menu-mode-tab active" id="btnTabFoodMenu" style="flex:1; padding:9px 16px; border-radius:8px; border:none; font-weight:800; font-size:0.88rem; cursor:pointer; background:var(--rp-primary-gradient); color:#fff; display:flex; align-items:center; justify-content:center; gap:8px;">
            <i class="fa-solid fa-utensils"></i> Food Menu
            <span class="badge ms-1 bg-white text-dark">{{ $categories->sum(function($c) { return $c->subcategories->count(); }) + (isset($restaurant_addons) ? $restaurant_addons->count() : 0) }}</span>
          </button>
          <button type="button" class="btn-menu-mode-tab" id="btnTabBarMenu" style="flex:1; padding:9px 16px; border-radius:8px; border:none; font-weight:800; font-size:0.88rem; cursor:pointer; background:#f1f5f9; color:var(--rp-slate); display:flex; align-items:center; justify-content:center; gap:8px;">
            <i class="fa-solid fa-wine-glass text-warning"></i> Bar &amp; Liquor Menu
            <span class="badge ms-1 bg-warning text-dark">{{ isset($bar_items) ? $bar_items->count() : 0 }}</span>
          </button>
        </div>
        @endif

        <div id="foodMenuSection">
        <div class="menu-filters-bar">
          <!-- Search & Veg/Non-veg Row -->
          <div class="search-veg-row">
            <div class="search-input-wrap">
              <i class="fa-solid fa-magnifying-glass"></i>
              <input type="text" id="menuSearchInput" class="search-input" placeholder="Search dish name, code or keyword... (Press / to focus)" autocomplete="off">
              <button type="button" id="clearSearchBtn" class="search-clear-btn">
                <i class="fa-solid fa-circle-xmark"></i>
              </button>
            </div>

            <div class="food-type-toggles">
              <button type="button" class="type-toggle-btn active" data-type="all">All</button>
              <button type="button" class="type-toggle-btn" data-type="veg">
                <span class="food-symbol veg"></span> Veg
              </button>
              <button type="button" class="type-toggle-btn" data-type="nonveg">
                <span class="food-symbol nonveg"></span> Non-Veg
              </button>
            </div>
          </div>

          <!-- Category Scroll Pills -->
          <div class="category-scroll-tabs" id="categoryScrollTabs">
            <button type="button" class="cat-tab-btn active" data-category="all">
              <i class="fa-solid fa-border-all"></i> All Items
              <span class="cat-tab-badge">{{ $categories->sum(function($c) { return $c->subcategories->count(); }) + (isset($restaurant_addons) ? $restaurant_addons->count() : 0) }}</span>
            </button>
            @foreach($categories as $cat)
              <button type="button" class="cat-tab-btn" data-category="{{ $cat->id }}">
                {{ $cat->name }}
                <span class="cat-tab-badge">{{ $cat->subcategories->count() }}</span>
              </button>
            @endforeach
            @if(isset($restaurant_addons) && $restaurant_addons->count() > 0)
              <button type="button" class="cat-tab-btn cat-tab-addons" data-category="addons" style="background: #fff7ed; border-color: #fed7aa; color: #c2410c; font-weight: 800;">
                <i class="fa-solid fa-puzzle-piece text-warning"></i> Add-ons
                <span class="cat-tab-badge" style="background: #ea580c; color: #fff;">{{ $restaurant_addons->count() }}</span>
              </button>
            @endif
          </div>
        </div>

        <!-- Dishes Grid -->
        <div class="dishes-grid" id="dishesGridContainer">
          @forelse($categories as $category)
            @foreach($category->subcategories as $dish)
              @php
                $dishPrice = floatval($dish->price ?? 0);
                $dishFoodType = strtolower($dish->food_type ?? 'veg');
                $dishDiscount = floatval($dish->discount_percentage ?? $dish->discount ?? 0);
                $dishFinalPrice = $dishDiscount > 0 ? ($dishPrice - ($dishPrice * $dishDiscount / 100)) : $dishPrice;
                $dishAddons = ($dish->addons && $dish->addons->count() > 0) ? $dish->addons->where('status', '!=', 'D')->where('status', '!=', 'I')->values() : collect([]);
                $isRawDish = !empty($dish->is_raw_dish);
              @endphp
              <div class="dish-card {{ $isRawDish ? 'raw-dish-card' : '' }}" 
                   data-id="{{ $dish->id }}"
                   data-name="{{ $dish->name }}"
                   data-price="{{ $dishPrice }}"
                   data-category-id="{{ $category->id }}"
                   data-food-type="{{ $dishFoodType }}"
                   data-discount="{{ $dishDiscount }}"
                   data-is-raw="{{ $isRawDish ? '1' : '0' }}"
                   data-addons='@json($dishAddons)'
                   data-search-terms="{{ strtolower($dish->name . ' ' . $category->name . ' ' . ($dish->code ?? '')) }}">
                
                <div>
                  <div class="dish-top-meta">
                    <span class="food-symbol {{ $dishFoodType === 'non-veg' || $dishFoodType === 'nonveg' ? 'nonveg' : 'veg' }}"></span>
                    <div class="d-flex align-items-center gap-1">
                      @if($isRawDish)
                      <span class="badge ms-1" style="background: #fef3c7; color: #92400e; font-size: 0.65rem; font-weight: 800; border-radius: 6px; border: 1px solid #fde68a;" title="Raw Dish sold by weight (Kg/Grams)">
                        <i class="fa-solid fa-weight-scale me-1"></i>/Kg
                      </span>
                      @endif
                      @if($dishAddons->count() > 0)
                      <span class="dish-addon-pill" title="{{ $dishAddons->count() }} Addon(s) Available">
                        <i class="fa-solid fa-puzzle-piece"></i> {{ $dishAddons->count() }} Addon{{ $dishAddons->count() > 1 ? 's' : '' }}
                      </span>
                      @endif
                      @if($dishDiscount > 0)
                      <span class="badge bg-success-subtle text-success border border-success-subtle px-1 py-0.5" style="font-size: 0.65rem; font-weight: 800; border-radius: 6px;" title="{{ $dishDiscount }}% Discount">
                        <i class="fa-solid fa-tag"></i> {{ $dishDiscount }}% OFF
                      </span>
                      @endif
                      <span class="dish-cart-badge" id="dishBadge-{{ $dish->id }}">0</span>
                    </div>
                  </div>

                  <h3 class="dish-title" title="{{ $dish->name }}">{{ $dish->name }}</h3>
                </div>

                <div class="dish-bottom-bar">
                  <div class="dish-price">
                    @if($dishDiscount > 0)
                      <span>{{ restaurant_currency_symbol($restaurant ?? null) }}{{ number_format($dishFinalPrice, 2) }}</span>
                      <small class="text-muted text-decoration-line-through ms-1" style="font-size: 0.75rem; font-weight: normal;">{{ restaurant_currency_symbol($restaurant ?? null) }}{{ number_format($dishPrice, 2) }}</small>
                    @else
                      {{ restaurant_currency_symbol($restaurant ?? null) }}{{ number_format($dishPrice, 2) }}
                    @endif
                    @if($isRawDish)
                      <small class="text-muted fw-bold" style="font-size: 0.72rem;">/Kg</small>
                    @endif
                  </div>
                  <div class="dish-add-btn">
                    <i class="fa-solid {{ $isRawDish ? 'fa-scale-balanced' : 'fa-plus' }}"></i>
                  </div>
                </div>
              </div>
            @endforeach
          @empty
            <div class="col-12 text-center py-5 text-muted">
              <i class="fa-solid fa-utensils fa-3x mb-3 text-secondary opacity-50"></i>
              <p class="fw-bold">No active dishes found in the menu.</p>
            </div>
          @endforelse

          @if(isset($restaurant_addons) && $restaurant_addons->count() > 0)
            @foreach($restaurant_addons as $addon)
              @php
                $addonPrice = floatval($addon->price ?? 0);
                $addonFoodType = strtolower($addon->food_type ?? 'veg');
                $isNonVeg = ($addonFoodType === 'non-veg' || $addonFoodType === 'nonveg');
              @endphp
              <div class="dish-card addon-menu-card"
                   data-id="addon-{{ $addon->id }}"
                   data-addon-id="{{ $addon->id }}"
                   data-name="{{ $addon->name }}"
                   data-price="{{ $addonPrice }}"
                   data-category-id="addons"
                   data-food-type="{{ $addonFoodType }}"
                   data-is-addon="1"
                   data-search-terms="{{ strtolower($addon->name . ' addon add-on extra topping portion') }}"
                   style="border-color: #fed7aa; background: linear-gradient(180deg, #ffffff 0%, #fffbf8 100%);">
                <div>
                  <div class="dish-top-meta">
                    <span class="food-symbol {{ $isNonVeg ? 'nonveg' : 'veg' }}"></span>
                    <div class="d-flex align-items-center gap-1">
                      <span class="badge bg-warning-subtle text-warning border px-2 py-1" style="font-size: 0.65rem; font-weight: 800; border-radius: 6px;">
                        <i class="fa-solid fa-puzzle-piece"></i> ADD-ON
                      </span>
                      <span class="dish-cart-badge" id="dishBadge-addon-{{ $addon->id }}">0</span>
                    </div>
                  </div>
                  <h3 class="dish-title" title="{{ $addon->name }}">{{ $addon->name }}</h3>
                </div>

                <div class="dish-bottom-bar">
                  <div class="dish-price">{{ restaurant_currency_symbol($restaurant ?? null) }}{{ number_format($addonPrice, 2) }}</div>
                  <div class="dish-add-btn" style="background: linear-gradient(135deg, #ff5e14 0%, #ff8c42 100%); color: #fff;">
                    <i class="fa-solid fa-plus"></i>
                  </div>
                </div>
              </div>
            @endforeach
          @endif
        </div>
        </div><!-- /#foodMenuSection -->

        @if(!empty($isBarEnabled))
        <!-- BAR MENU SECTION (Smooth no-refresh tab) -->
        <div id="barMenuSection" style="display: none;">
          <div class="menu-filters-bar">
            <!-- Bar Search Row -->
            <div class="search-veg-row">
              <div class="search-input-wrap" style="flex: 1;">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="barSearchInput" class="search-input" placeholder="Search liquor brand, drink name or category..." autocomplete="off">
                <button type="button" id="clearBarSearchBtn" class="search-clear-btn" style="display: none;">
                  <i class="fa-solid fa-circle-xmark"></i>
                </button>
              </div>
            </div>

            <!-- Bar Category Scroll Pills -->
            <div class="category-scroll-tabs" id="barCategoryScrollTabs">
              <button type="button" class="cat-tab-btn bar-cat-tab-btn active" data-bar-category="all">
                <i class="fa-solid fa-wine-bottle text-warning me-1"></i> All Liquors
                <span class="cat-tab-badge" style="background:#f59e0b; color:#fff;">{{ isset($bar_items) ? $bar_items->count() : 0 }}</span>
              </button>
              @foreach($bar_categories ?? [] as $bcat)
                <button type="button" class="cat-tab-btn bar-cat-tab-btn" data-bar-category="{{ $bcat->id }}">
                  <i class="fa-solid fa-glass-water me-1"></i> {{ $bcat->name }}
                  <span class="cat-tab-badge">{{ $bcat->subcategories->count() }}</span>
                </button>
              @endforeach
            </div>
          </div>

          <!-- Bar Items Grid -->
          <div class="dishes-grid" id="barDishesGridContainer">
            @php $hasRapidBarItems = false; @endphp
            @foreach($bar_items ?? [] as $bItem)
              @php
                $hasRapidBarItems = true;
                $bBrandName = $bItem->brand->name ?? null;
                $bCatName = $bItem->category->name ?? 'Liquor';
                $bVariations = ($bItem->variations && $bItem->variations->count() > 0)
                    ? $bItem->variations->where('status', '!=', 'D')->sortBy('ml')->values()
                    : collect([]);
                $bMinPrice = $bVariations->count() > 0 ? $bVariations->min('price') : $bItem->price;
                $bVatRate = floatval($bItem->vat_rate ?? 0);
              @endphp
              <div class="dish-card bar-dish-card"
                   data-id="bar-{{ $bItem->id }}"
                   data-dish-id="{{ $bItem->id }}"
                   data-name="{{ $bItem->name }}"
                   data-category-id="{{ $bItem->category_id }}"
                   data-bar-category="{{ $bItem->category_id }}"
                   data-vat-rate="{{ $bVatRate }}"
                   data-item='@json($bItem)'
                   data-search-terms="{{ strtolower($bItem->name . ' ' . ($bBrandName ?? '') . ' ' . $bCatName) }}"
                   style="border-color: #fde68a; background: linear-gradient(180deg, #ffffff 0%, #fffdfa 100%);">
                <div>
                  <div class="dish-top-meta">
                    <span class="badge" style="background:#fef3c7; color:#92400e; border:1px solid #fde68a; font-size:0.68rem; font-weight:800; border-radius:6px; padding:2px 6px;">
                      <i class="fa-solid fa-wine-glass me-1"></i>{{ $bCatName }}
                    </span>
                    @if($bVatRate > 0)
                      <span class="badge bg-success-subtle text-success border border-success-subtle px-1 py-0.5" style="font-size: 0.65rem; font-weight: 800; border-radius: 6px;" title="State VAT">
                        VAT {{ $bVatRate }}%
                      </span>
                    @endif
                    <span class="dish-cart-badge" id="dishBadge-bar-{{ $bItem->id }}">0</span>
                  </div>

                  @if($bBrandName)
                    <div class="text-muted fw-bold text-uppercase" style="letter-spacing:0.04em; font-size:0.65rem; margin-top:2px;">
                      <i class="fa-solid fa-award text-warning me-1"></i>{{ $bBrandName }}
                    </div>
                  @endif
                  <h3 class="dish-title" title="{{ $bItem->name }}">{{ $bItem->name }}</h3>
                  @if($bVariations->count() > 0)
                    <div class="text-muted small mt-1">
                      <span class="badge bg-light text-dark border" style="font-size:0.68rem;">
                        <i class="fa-solid fa-cubes-stacked me-1 text-warning"></i>{{ $bVariations->count() }} Peg Sizes
                      </span>
                    </div>
                  @endif
                </div>

                <div class="dish-bottom-bar">
                  <div class="dish-price">
                    From {{ restaurant_currency_symbol($restaurant ?? null) }}{{ number_format($bMinPrice, 2) }}
                  </div>
                  <div class="dish-add-btn" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: #fff; width:auto; padding:2px 8px; border-radius:6px; font-weight:700; font-size:0.75rem; gap:4px;">
                    <i class="fa-solid fa-wine-glass"></i> Select Peg
                  </div>
                </div>
              </div>
            @endforeach
            @if(!$hasRapidBarItems)
              <div class="col-12 text-center py-5 text-muted">
                <i class="fa-solid fa-wine-bottle fa-3x mb-3 text-warning opacity-50"></i>
                <p class="fw-bold">No active bar or liquor items found.</p>
              </div>
            @endif
          </div>
        </div><!-- /#barMenuSection -->
        @endif

      </div>

      <!-- RIGHT: Rapid Checkout & Split Payment Pane -->
      <div class="bill-checkout-panel" id="billCheckoutSection">
        
        <div class="checkout-header">
          <button type="button" class="btn btn-sm btn-outline-primary fw-bold d-lg-none me-2" id="btnBackToMenuMobile" style="border-radius: 20px; font-size: 0.78rem; padding: 4px 10px;">
            <i class="fa-solid fa-arrow-left me-1"></i> Menu
          </button>
          <h2 class="checkout-title me-auto">
            <i class="fa-solid fa-receipt text-warning"></i> Current Bill
          </h2>
          <button type="button" class="btn-clear-all" id="clearCartBtn">
            <i class="fa-solid fa-trash-can"></i> Clear
          </button>
        </div>

        <!-- Customer & Order Type Box (Optional Info) -->
        <div class="customer-meta-box">
          <div class="customer-input-grid">
            <input type="text" id="custName" class="c-input" placeholder="Customer Name (Optional)">
            <input type="tel" id="custPhone" class="c-input" placeholder="Phone No. (Optional)" maxlength="15" inputmode="numeric" onkeydown="if(['e','E','+','-','.'].includes(event.key)) event.preventDefault();" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
          </div>

          <div class="dining-type-selector">
            <button type="button" class="dining-btn active" data-type="takeaway" id="btnTakeaway">
              <i class="fa-solid fa-bag-shopping"></i> Takeaway
            </button>
            <button type="button" class="dining-btn" data-type="delivery" id="btnDelivery">
              <i class="fa-solid fa-motorcycle"></i> Delivery
            </button>
            <button type="button" class="dining-btn" data-type="dine_in" id="btnDineIn">
              <i class="fa-solid fa-chair"></i> Dine-In
            </button>
          </div>

          <div class="table-select-wrap" id="tableSelectWrap">
            <select class="c-input" id="tableIdSelect" style="margin-top: 6px;">
              <option value="">-- Select Dining Table (Optional) --</option>
              @foreach($tables as $t)
                <option value="{{ $t->id }}">Table {{ $t->name }} ({{ $t->seating_capacity ?? '4' }} seats)</option>
              @endforeach
            </select>
          </div>

          <div id="rapidDeliveryWrap" style="display: none; margin-top: 8px; background: #fff; border: 1.5px solid var(--rp-border); border-radius: 10px; padding: 10px;">
            <div class="d-flex align-items-center justify-content-between mb-1">
              <span class="small fw-bold text-dark"><i class="fa-solid fa-motorcycle text-success me-1"></i> Delivery Location</span>
              <button type="button" class="btn btn-xs btn-outline-primary" id="btnDetectRapidGps" style="border-radius: 999px; font-size: 0.7rem; padding: 2px 8px;">
                <i class="fa-solid fa-crosshairs me-1"></i> Current GPS
              </button>
            </div>
            <div class="mb-2">
              <div class="input-group input-group-sm">
                <input type="text" id="rapidDeliveryAddress" class="c-input form-control" placeholder="Enter address, locality or landmark..." style="font-size: 0.82rem; height: 34px;" autocomplete="off">
                <button type="button" class="btn btn-secondary px-2" id="btnSearchRapidAddress" title="Locate address on map">
                  <i class="fa-solid fa-magnifying-glass"></i>
                </button>
              </div>
              <small class="text-muted d-block mt-1" style="font-size: 0.70rem;">
                <i class="fa-solid fa-circle-info text-primary me-1"></i> Type address &amp; press Enter or <i class="fa-solid fa-magnifying-glass"></i> to locate. You can also drag the red pin.
              </small>
            </div>
            <!-- Map Container -->
            <div id="rapidDeliveryMap" style="height: 165px; width: 100%; border-radius: 8px; border: 1.5px solid var(--rp-border); margin-bottom: 6px; background: #e2e8f0; position: relative;"></div>
            <div class="row g-1">
              <div class="col-6">
                <input type="text" id="rapid_delivery_lat" class="c-input font-monospace bg-light" readonly placeholder="Latitude" style="font-size: 0.72rem; height: 28px;">
              </div>
              <div class="col-6">
                <input type="text" id="rapid_delivery_lng" class="c-input font-monospace bg-light" readonly placeholder="Longitude" style="font-size: 0.72rem; height: 28px;">
              </div>
            </div>
          </div>
        </div>

        <!-- Cart Items List -->
        <div class="cart-items-wrapper" id="cartItemsList">
          <div class="cart-empty-state" id="cartEmptyMessage">
            <div class="cart-empty-icon"><i class="fa-solid fa-cart-shopping"></i></div>
            <div class="fw-bold">Bill is empty</div>
            <div class="small">Click any dish on the left to add</div>
          </div>
        </div>

        <!-- Summary & Bill Calculation -->
        <div class="summary-deck">
          <div class="summary-row">
            <span>Items Subtotal:</span>
            <span class="fw-bold" id="lblSubtotal">{{ restaurant_currency_symbol($restaurant ?? null) }}0.00</span>
          </div>

          <div class="summary-row" id="rowItemDiscounts" style="display: none; color: #059669;">
            <span>Total Item Discount:</span>
            <span class="fw-bold" id="lblItemDiscounts">-{{ restaurant_currency_symbol($restaurant ?? null) }}0.00</span>
          </div>

          <!-- Overall Order Discount Input -->
          <div class="order-discount-deck my-2 p-2 rounded" style="background: #f8fafc; border: 1px dashed #cbd5e1;">
            <div class="d-flex align-items-center justify-content-between mb-1">
              <span class="small fw-bold text-dark"><i class="fa-solid fa-tags text-primary me-1"></i> Order Discount:</span>
              <div class="btn-group btn-group-sm" role="group">
                <button type="button" class="btn btn-sm btn-outline-primary active btn-rapid-disc-type py-0 px-2" data-type="FIXED" id="btnRapidDiscFixed" style="font-size: 0.72rem; height: 22px;">{{ restaurant_currency_symbol($restaurant ?? null) }} Fixed</button>
                <button type="button" class="btn btn-sm btn-outline-primary btn-rapid-disc-type py-0 px-2" data-type="PERCENT" id="btnRapidDiscPercent" style="font-size: 0.72rem; height: 22px;">% Percent</button>
              </div>
            </div>
            <div class="input-group input-group-sm">
              <span class="input-group-text bg-white px-2 py-0" id="lblRapidDiscSymbol" style="font-size: 0.75rem; font-weight: 700;">{{ restaurant_currency_symbol($restaurant ?? null) }}</span>
              <input type="number" step="any" min="0" class="form-control form-control-sm py-0" id="txtOrderDiscount" placeholder="0" value="0" style="font-weight: 600; font-size: 0.85rem; height: 28px;">
              <input type="hidden" id="selOrderDiscountType" value="FIXED">
            </div>
          </div>

          <div class="summary-row" id="rowOrderDiscount" style="display: none; color: #dc2626;">
            <span id="lblOrderDiscountTitle">Order Discount:</span>
            <span class="fw-bold" id="lblOrderDiscountAmount">-{{ restaurant_currency_symbol($restaurant ?? null) }}0.00</span>
          </div>

          @if($isGstEnabled)
            <div class="summary-row" id="rowFoodTaxable">
              <span>Taxable Amount (Food):</span>
              <span id="lblTaxable">{{ restaurant_currency_symbol($restaurant ?? null) }}0.00</span>
            </div>
            <div class="summary-row" id="rowGst">
              <span>GST ({{ $gstPercentage }}%):</span>
              <span id="lblGst">{{ restaurant_currency_symbol($restaurant ?? null) }}0.00</span>
            </div>
          @endif

          <div class="summary-row" id="rowTotalVatable" style="display: none; color: #047857;">
            <span>Vatable Amount (Liquor):</span>
            <span class="fw-bold" id="lblTotalVatable">{{ restaurant_currency_symbol($restaurant ?? null) }}0.00</span>
          </div>

          <div class="summary-row" id="rowTotalVat" style="display: none; color: #047857;">
            <span>State VAT (Liquor):</span>
            <span class="fw-bold" id="lblTotalVat">+{{ restaurant_currency_symbol($restaurant ?? null) }}0.00</span>
          </div>

          <div class="summary-row" id="rowRoundOff" @if(isset($restaurant) && !$restaurant->isRoundOffEnabled()) style="display: none;" @endif>
            <span>Round Off:</span>
            <span id="lblRoundOff">{{ restaurant_currency_symbol($restaurant ?? null) }}0.00</span>
          </div>

          <div class="summary-row grand-total-row">
            <span>Grand Total:</span>
            <span class="grand-total-val" id="lblGrandTotal">{{ restaurant_currency_symbol($restaurant ?? null) }}0.00</span>
          </div>
        </div>

        <!-- Split Payment (Cash & UPI) -->
        <div class="split-payment-box">
          <div class="split-header">
            <span>Payment Mode</span>
            <div class="quick-split-bar">
              <button type="button" class="btn-split-chip chip-cash" id="btnFullCash">Full Cash</button>
              <button type="button" class="btn-split-chip chip-upi" id="btnFullUpi">Full UPI</button>
              <button type="button" class="btn-split-chip" id="btnSplit5050">50 / 50</button>
            </div>
          </div>

          <div class="split-row">
            <!-- Cash Input Card -->
            <div class="payment-field-card active-cash" id="cashCard">
              <div class="p-label cash-label">
                <span><i class="fa-solid fa-money-bill-wave"></i> Cash</span>
              </div>
              <div class="p-input-wrap">
                <span>{{ restaurant_currency_symbol($restaurant ?? null) }}</span>
                <input type="number" id="inputCashAmount" class="p-input" min="0" step="any" value="0" inputmode="decimal" onkeydown="if(['e','E','+','-'].includes(event.key)) event.preventDefault();">
              </div>
            </div>

            <!-- UPI Input Card -->
            <div class="payment-field-card active-upi" id="upiCard">
              <div class="p-label upi-label">
                <span><i class="fa-solid fa-qrcode"></i> UPI / QR</span>
              </div>
              <div class="p-input-wrap">
                <span>{{ restaurant_currency_symbol($restaurant ?? null) }}</span>
                <input type="number" id="inputUpiAmount" class="p-input" min="0" step="any" value="0" inputmode="decimal" onkeydown="if(['e','E','+','-'].includes(event.key)) event.preventDefault();">
              </div>
            </div>
          </div>

          <!-- Payment Status / Balance Indicator -->
          <div class="payment-status-badge exact" id="paymentStatusBadge">
            <span id="paymentStatusText"><i class="fa-solid fa-check-circle"></i> Payment Balanced</span>
            <span id="paymentDiffText">{{ restaurant_currency_symbol($restaurant ?? null) }}0.00</span>
          </div>
        </div>

        <!-- Footer Actions -->
        <div class="checkout-footer">
          <label class="print-toggle-wrap">
            <input type="checkbox" id="chkPrintBill" class="print-toggle-checkbox" checked>
            <span><i class="fa-solid fa-print me-1 text-primary"></i> Print Bill & Receipt</span>
          </label>

          <button type="button" class="btn-submit-rapid" id="btnSubmitBill">
            <i class="fa-solid fa-bolt"></i> Place & Generate Bill
          </button>
        </div>

      </div>

    </div>

  </div>
</div>

<!-- ===================================================
     MODAL: DISH ADDONS CUSTOMIZATION
     =================================================== -->
<div class="modal-backdrop-custom" id="rapidAddonModal">
  <div class="modal-box-custom" style="max-width: 480px;">
    <div class="modal-header-custom" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);">
      <div class="d-flex align-items-center gap-2">
        <span class="food-symbol veg" id="addonModalFoodSymbol"></span>
        <div>
          <h5 class="m-0 text-white fw-bold" id="addonModalDishTitle" style="font-size: 1.05rem;">Customize Add-ons</h5>
          <small class="text-white-50" id="addonModalBasePrice" style="font-size: 0.78rem;">Base Price: {{ restaurant_currency_symbol($restaurant ?? null) }}0.00</small>
        </div>
      </div>
      <button type="button" class="btn-close btn-close-white" id="btnCloseAddonModal"></button>
    </div>
    
    <div class="p-3" style="background: #ffffff;">
      <!-- Search filter for addons inside modal -->
      <div class="input-group input-group-sm mb-2" id="addonModalSearchWrap">
        <span class="input-group-text bg-light border-end-0" style="border-radius: 8px 0 0 8px;">
          <i class="fa-solid fa-magnifying-glass text-muted" style="font-size: 0.8rem;"></i>
        </span>
        <input type="text" id="addonModalSearchInput" class="form-control form-control-sm border-start-0" placeholder="Search toppings, cheese, dips..." style="border-radius: 0 8px 8px 0; font-size: 0.82rem;">
      </div>

      <!-- Quick select all / clear -->
      <div class="d-flex justify-content-between align-items-center mb-2 px-1">
        <span class="text-muted" style="font-size: 0.75rem;">Select toppings or sides for this dish:</span>
        <div>
          <a href="javascript:void(0)" class="text-primary small fw-bold me-2" id="btnSelectAllAddons" style="font-size: 0.75rem; text-decoration: none;">Select All</a>
          <a href="javascript:void(0)" class="text-muted small fw-bold" id="btnClearAllAddons" style="font-size: 0.75rem; text-decoration: none;">Clear</a>
        </div>
      </div>

      <!-- Scrollable list of addons -->
      <div class="addon-selection-list" id="addonModalItemsList" style="max-height: 250px; overflow-y: auto;">
        <!-- Rendered dynamically -->
      </div>
      
      <!-- Summary Bar in Modal -->
      <div class="mt-3 p-2 rounded d-flex align-items-center justify-content-between" style="background: #f8fafc; border: 1.5px solid #e2e8f0;">
        <div>
          <div class="small text-muted" style="font-size: 0.72rem;">Selected Add-ons</div>
          <div class="fw-bold text-dark" id="addonModalSelectedSummary" style="font-size: 0.86rem;">0 Add-ons (+{{ restaurant_currency_symbol($restaurant ?? null) }}0.00)</div>
        </div>
        <div class="text-end">
          <div class="small text-muted" style="font-size: 0.72rem;">New Unit Price</div>
          <div class="fw-bold text-primary" id="addonModalNewUnitPrice" style="font-size: 1.05rem; font-family: 'Outfit', sans-serif;">{{ restaurant_currency_symbol($restaurant ?? null) }}0.00</div>
        </div>
      </div>

      <div class="d-flex gap-2 mt-3">
        <button type="button" class="btn btn-light flex-grow-1 fw-bold border" id="btnCancelAddonModal" style="border-radius: 8px;">
          Cancel
        </button>
        <button type="button" class="btn btn-primary flex-grow-1 fw-bold" id="btnApplyAddons" style="background: linear-gradient(135deg, #ff5e14 0%, #ff8c42 100%); border: none; border-radius: 8px; box-shadow: 0 4px 12px rgba(255, 94, 20, 0.3);">
          <i class="fa-solid fa-check me-1"></i> Apply Add-ons
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Mobile Floating Cart Bar (Appears when cart has items on mobile) -->
<div class="mobile-floating-cart-bar" id="mobileFloatingCartBar">
  <div class="d-flex align-items-center justify-content-between">
    <div class="d-flex align-items-center gap-2">
      <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; font-size: 0.95rem;">
        <i class="fa-solid fa-cart-shopping"></i>
      </div>
      <div>
        <div class="fw-bold text-white" style="font-size: 0.95rem;" id="floatCartItemCount">0 Items</div>
        <div class="text-warning fw-bold" style="font-size: 0.85rem;" id="floatCartTotal">{{ restaurant_currency_symbol($restaurant ?? null) }}0.00</div>
      </div>
    </div>
    <button type="button" class="btn btn-sm btn-light fw-bold px-3 py-2 text-dark shadow-sm" id="btnFloatViewBill" style="border-radius: 20px; font-size: 0.84rem;">
      View Bill & Pay <i class="fa-solid fa-arrow-right ms-1 text-primary"></i>
    </button>
  </div>
</div>
<!-- Map Addon To Dish Modal -->
<div class="modal-backdrop-custom" id="rapidMapAddonModal" style="display: none; z-index: 100000;">
  <div class="modal-box-custom" style="max-width: 440px; border-radius: 18px; overflow: hidden; box-shadow: 0 20px 50px rgba(0,0,0,0.3);">
    <div class="modal-header-custom" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); padding: 16px 20px;">
      <div class="d-flex align-items-center gap-2">
        <span class="food-symbol veg" id="mapAddonFoodSymbol"></span>
        <div>
          <h5 class="m-0 text-white fw-bold" id="mapAddonTitle" style="font-size: 1.02rem;">Add Add-on</h5>
          <small class="text-warning fw-bold" id="mapAddonPrice" style="font-size: 0.8rem;">+{{ restaurant_currency_symbol($restaurant ?? null) }}0.00 / portion</small>
        </div>
      </div>
      <button type="button" class="btn-close btn-close-white" id="btnCloseMapAddonModal"></button>
    </div>

    <div class="p-3" style="background: #ffffff;">
      <div class="mb-3 text-center">
        <span class="badge bg-light text-dark border px-3 py-1 fw-semibold" style="font-size: 0.8rem;">
          <i class="fa-solid fa-layer-group text-primary me-1"></i> Choose which dish in bill to attach this add-on to:
        </span>
      </div>

      <!-- Dishes in Cart Options -->
      <div class="d-flex flex-column gap-2 mb-3" id="mapAddonDishesList" style="max-height: 240px; overflow-y: auto;">
        <!-- Injected dynamically based on cart -->
      </div>

      <div class="pt-2 border-top">
        <button type="button" class="btn btn-light w-100 fw-bold border text-muted" id="btnCancelMapAddon">
          Cancel
        </button>
      </div>
    </div>
  </div>
</div>

<!-- ===================================================
     MODAL: BAR LIQUOR VARIATION SELECTOR
     =================================================== -->
<div class="modal-backdrop-custom" id="rapidBarVariationModal" style="display: none; z-index: 100000;">
  <div class="modal-box-custom" style="max-width: 520px; border-radius: 18px; overflow: hidden; box-shadow: 0 25px 60px rgba(0,0,0,0.35);">
    <div class="modal-header-custom" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); padding: 16px 20px;">
      <div>
        <div class="d-flex align-items-center gap-2 mb-1">
          <span class="badge bg-warning text-dark font-monospace fw-bold" id="rapidBarModalCat">Liquor</span>
          <span class="badge bg-success text-white" id="rapidBarModalVatTag">VAT 20%</span>
        </div>
        <h5 class="m-0 text-white fw-bold" id="rapidBarModalDrinkName" style="font-size: 1.15rem;">Select Variation</h5>
        <small class="text-white-50" id="rapidBarModalBrandName" style="font-size: 0.8rem;">Brand Name</small>
      </div>
      <button type="button" class="btn-close btn-close-white" id="btnCloseRapidBarModal"></button>
    </div>

    <div class="p-3" style="background: #ffffff;">
      <div class="d-flex align-items-center justify-content-between mb-2">
        <label class="fw-bold small text-muted text-uppercase mb-0" style="letter-spacing: 0.05em;">Choose Peg / Pour Sizes &amp; Quantities:</label>
        <span class="small text-muted"><i class="fa-solid fa-layer-group me-1 text-warning"></i> Add multiple pegs</span>
      </div>
      <div class="d-flex flex-column gap-2 mb-3" id="rapidBarVariationsList" style="max-height: 280px; overflow-y: auto;">
        <!-- Injected via JS with individual quantity steppers -->
      </div>

      <!-- Breakdown Box -->
      <div class="p-3 rounded-3 mb-3" style="background: #fffbeb; border: 1px solid #fde68a;">
        <div class="d-flex justify-content-between text-muted small mb-1">
          <span>Total Selected Drinks:</span>
          <strong class="text-dark"><span id="rapidBarTotalQtyVal">0</span> pour(s)</strong>
        </div>
        <div class="d-flex justify-content-between text-muted small mb-1">
          <span>Vatable Base Amount:</span>
          <strong class="text-dark font-monospace">{{ restaurant_currency_symbol($restaurant ?? null) }}<span id="rapidBarTaxableAmt">0.00</span></strong>
        </div>
        <div class="d-flex justify-content-between text-muted small mb-1">
          <span>State VAT (<span id="rapidBarVatRateVal">0</span>%):</span>
          <strong class="text-success font-monospace">+{{ restaurant_currency_symbol($restaurant ?? null) }}<span id="rapidBarVatAmt">0.00</span></strong>
        </div>
        <div class="d-flex justify-content-between fs-6 fw-bold pt-2 border-top" style="border-color: #fef3c7 !important;">
          <span class="text-dark">Total Amount (Incl. VAT):</span>
          <span class="text-warning-dark font-monospace fs-5 text-dark">{{ restaurant_currency_symbol($restaurant ?? null) }}<span id="rapidBarLineTotal">0.00</span></span>
        </div>
      </div>

      <div class="d-flex gap-2">
        <button type="button" class="btn btn-light fw-bold border text-muted px-3" id="btnCancelRapidBarModal" style="border-radius: 10px;">
          Cancel
        </button>
        <button type="button" class="btn btn-warning fw-bold text-dark flex-grow-1" id="btnConfirmRapidBarVariation" style="border-radius: 10px; background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); border: none; color: #fff;">
          <i class="fa-solid fa-plus-circle me-1"></i> <span id="rapidBarConfirmBtnText">Add Variations to Bill</span>
        </button>
      </div>
    </div>
  </div>
</div>

<!-- ===================================================
     MODAL: RAW DISH WEIGHT ENTRY (KG & GRAMS)
     =================================================== -->
<div class="modal-backdrop-custom" id="rapidRawWeightModal" style="display: none; z-index: 100000;">
  <div class="modal-box-custom" style="width: 95%; max-width: 460px; margin: auto !important; border-radius: 18px; overflow: hidden; box-shadow: 0 25px 60px rgba(0,0,0,0.35);">
    <div class="modal-header-custom" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); padding: 16px 20px;">
      <div>
        <div class="d-flex align-items-center gap-2 mb-1">
          <span class="badge" style="background:#fef3c7; color:#92400e; font-weight: 800; font-size: 0.72rem; padding: 2px 7px; border-radius: 6px;">
            <i class="fa-solid fa-weight-scale me-1"></i> Raw Dish (By Weight)
          </span>
          <span class="food-symbol-micro veg" id="rawModalFoodSymbol"></span>
        </div>
        <h5 class="m-0 text-white fw-bold" id="rawModalDishTitle" style="font-size: 1.15rem;">Dish Name</h5>
        <small class="text-white-50" id="rawModalRateText" style="font-size: 0.82rem;">Rate: {{ restaurant_currency_symbol($restaurant ?? null) }}0.00 / Kg</small>
      </div>
      <button type="button" class="btn-close btn-close-white" id="btnCloseRawModal"></button>
    </div>

    <div class="p-3 p-sm-4" style="background: #ffffff; overflow-y: auto;">
      <div class="mb-3 text-center">
        <label class="form-label text-muted fw-bold small text-uppercase mb-2" style="letter-spacing: 0.05em;">Enter Item Weight:</label>
        
        <div class="row g-2 align-items-center justify-content-center">
          <div class="col-5">
            <div class="input-group shadow-sm" style="border-radius: 12px; overflow: hidden; border: 1.5px solid #cbd5e1;">
              <input type="number" id="rawModalKgInput" min="0" step="1" value="0" class="form-control text-center fw-bold border-0 px-1 py-2 raw-weight-input-box" style="font-size: 1.3rem; font-family: 'Outfit', sans-serif;">
              <span class="input-group-text fw-bold bg-light border-0 px-2 text-dark" style="font-size: 0.88rem;">Kg</span>
            </div>
            <div class="text-center mt-1"><small class="text-muted fw-semibold" style="font-size: 0.72rem;">Kilograms</small></div>
          </div>
          <div class="col-2 text-center fw-bold text-muted" style="font-size: 1.3rem;">+</div>
          <div class="col-5">
            <div class="input-group shadow-sm" style="border-radius: 12px; overflow: hidden; border: 1.5px solid #cbd5e1;">
              <input type="number" id="rawModalGramInput" min="0" max="999" step="50" value="0" class="form-control text-center fw-bold border-0 px-1 py-2 raw-weight-input-box" style="font-size: 1.3rem; font-family: 'Outfit', sans-serif;">
              <span class="input-group-text fw-bold bg-light border-0 px-2 text-dark" style="font-size: 0.88rem;">Grams</span>
            </div>
            <div class="text-center mt-1"><small class="text-muted fw-semibold" style="font-size: 0.72rem;">Grams (0-999)</small></div>
          </div>
        </div>
      </div>

      <!-- Quick Weight Stepper Buttons -->
      <div class="d-flex flex-wrap gap-1.5 justify-content-center mb-3">
        <button type="button" class="btn btn-sm btn-outline-secondary btn-quick-raw-add raw-weight-stepper-btn px-2.5 py-1 fw-semibold" data-kg="0" data-g="100" style="font-size: 0.8rem; border-radius: 8px;">+100g</button>
        <button type="button" class="btn btn-sm btn-outline-secondary btn-quick-raw-add raw-weight-stepper-btn px-2.5 py-1 fw-semibold" data-kg="0" data-g="250" style="font-size: 0.8rem; border-radius: 8px;">+250g</button>
        <button type="button" class="btn btn-sm btn-outline-secondary btn-quick-raw-add raw-weight-stepper-btn px-2.5 py-1 fw-semibold" data-kg="0" data-g="500" style="font-size: 0.8rem; border-radius: 8px;">+500g</button>
        <button type="button" class="btn btn-sm btn-outline-secondary btn-quick-raw-add raw-weight-stepper-btn px-2.5 py-1 fw-semibold" data-kg="1" data-g="0" style="font-size: 0.8rem; border-radius: 8px;">+1 Kg</button>
        <button type="button" class="btn btn-sm btn-outline-secondary btn-quick-raw-add raw-weight-stepper-btn px-2.5 py-1 fw-semibold" data-kg="2" data-g="0" style="font-size: 0.8rem; border-radius: 8px;">+2 Kg</button>
        <button type="button" class="btn btn-sm btn-outline-danger btn-quick-raw-reset raw-weight-stepper-btn px-2.5 py-1 fw-semibold" style="font-size: 0.8rem; border-radius: 8px;" title="Reset Weight"><i class="fa-solid fa-rotate-left me-1"></i>Reset</button>
      </div>

      <!-- Live Calculation Display Card -->
      <div class="p-3 rounded-3 mb-3 shadow-sm" style="background: #f8fafc; border: 1.5px solid #e2e8f0;">
        <div class="d-flex justify-content-between align-items-center mb-1">
          <span class="text-muted small fw-bold">Total Weight:</span>
          <span class="fw-bold text-dark" id="rawModalTotalWeightDisplay" style="font-size: 0.95rem;">0 Kg 0 g (0.000 Kg)</span>
        </div>
        <div class="d-flex justify-content-between align-items-center mb-1">
          <span class="text-muted small fw-bold">Base Price / Kg:</span>
          <span class="text-dark font-monospace fw-bold" id="rawModalPerKgDisplay">{{ restaurant_currency_symbol($restaurant ?? null) }}0.00 / Kg</span>
        </div>
        <div class="d-flex justify-content-between align-items-center pt-2 border-top" style="border-color: #cbd5e1 !important;">
          <span class="text-dark fw-bold">Calculated Price:</span>
          <span class="text-primary fw-bold font-monospace" id="rawModalCalculatedPrice" style="font-size: 1.35rem; font-family: 'Outfit', sans-serif;">{{ restaurant_currency_symbol($restaurant ?? null) }}0.00</span>
        </div>
      </div>

      <div class="d-flex gap-2">
        <button type="button" class="btn btn-light fw-bold border text-muted px-3 py-2" id="btnCancelRawModal" style="border-radius: 10px;">
          Cancel
        </button>
        <button type="button" class="btn btn-primary fw-bold text-white flex-grow-1 py-2" id="btnConfirmRawWeight" style="border-radius: 10px; background: linear-gradient(135deg, #ff5e14 0%, #ff8c42 100%); border: none; box-shadow: 0 4px 12px rgba(255, 94, 20, 0.3);">
          <i class="fa-solid fa-cart-plus me-1"></i> Add to Bill
        </button>
      </div>
    </div>
  </div>
</div>

@include('includes.footer')

<script src="{{ asset('js/jquery-3.6.0.min.js') }}"></script>

<script>
window.POS_RESTAURANT_ADDONS = @json($restaurant_addons ?? []);
$(document).ready(function() {
  // Global POS State
  const RESTAURANT_GST_PERCENT = parseFloat("{{ $gstPercentage ?? 0 }}");
  const IS_GST_ENABLED = {{ $isGstEnabled ? 'true' : 'false' }};
  const IS_ROUND_OFF_ENABLED = {{ (!isset($restaurant) || $restaurant->isRoundOffEnabled()) ? 'true' : 'false' }};
  
  let cart = {}; // { dishId: { id, name, price, qty, discount_percent } }
  let orderType = 'takeaway';
  let activeCategoryId = 'all';
  let activeFoodType = 'all';
  let currentMobileTab = 'menu';

  // Mobile POS Tab Switcher
  function switchMobileTab(tab) {
    currentMobileTab = tab;
    $('.mobile-pos-tab').removeClass('active');
    $(`.mobile-pos-tab[data-tab="${tab}"]`).addClass('active');

    if (tab === 'menu') {
      $('#menuPanelSection').addClass('mobile-active');
      $('#billCheckoutSection').removeClass('mobile-active');
      let itemCount = Object.values(cart).reduce(function(sum, it) { return sum + it.qty; }, 0);
      if (itemCount > 0 && window.innerWidth <= 991.98) {
        $('#mobileFloatingCartBar').fadeIn(150);
      } else {
        $('#mobileFloatingCartBar').hide();
      }
    } else {
      $('#billCheckoutSection').addClass('mobile-active');
      $('#menuPanelSection').removeClass('mobile-active');
      $('#mobileFloatingCartBar').hide();
      if ($('#billCheckoutSection').length && window.innerWidth <= 991.98) {
        $('html, body').animate({ scrollTop: $('#billCheckoutSection').offset().top - 20 }, 200);
      }
    }
  }

  $('.mobile-pos-tab').on('click', function() {
    let tab = $(this).data('tab');
    switchMobileTab(tab);
  });

  $('#btnFloatViewBill').on('click', function() {
    switchMobileTab('bill');
  });

  $('#btnBackToMenuMobile').on('click', function() {
    switchMobileTab('menu');
  });

  $(window).on('resize', function() {
    if (window.innerWidth > 991.98) {
      $('#mobileFloatingCartBar').hide();
    } else {
      switchMobileTab(currentMobileTab);
    }
  });

  // Live Clock
  function updateLiveClock() {
    const now = new Date();
    $('#liveClock').html('<i class="fa-regular fa-clock me-1"></i> ' + now.toLocaleTimeString());
  }
  setInterval(updateLiveClock, 1000);
  updateLiveClock();

  // Search & Filter Events
  $('#menuSearchInput').on('input', function() {
    let val = $(this).val().trim();
    if (val.length > 0) {
      $('#clearSearchBtn').show();
    } else {
      $('#clearSearchBtn').hide();
    }
    filterMenuDishes();
  });

  $('#clearSearchBtn').on('click', function() {
    $('#menuSearchInput').val('').focus();
    $(this).hide();
    filterMenuDishes();
  });

  $('.cat-tab-btn').on('click', function() {
    $('.cat-tab-btn').removeClass('active');
    $(this).addClass('active');
    activeCategoryId = $(this).data('category');
    filterMenuDishes();
  });

  $('.type-toggle-btn').on('click', function() {
    $('.type-toggle-btn').removeClass('active veg nonveg');
    let type = $(this).data('type');
    activeFoodType = type;
    $(this).addClass('active');
    if (type === 'veg') $(this).addClass('veg');
    if (type === 'nonveg') $(this).addClass('nonveg');
    filterMenuDishes();
  });

  function filterMenuDishes() {
    let search = $('#menuSearchInput').val().toLowerCase().trim();

    $('.dish-card').each(function() {
      let card = $(this);
      let catId = card.data('category-id');
      let foodType = (card.data('food-type') || 'veg').toString().toLowerCase();
      let searchTerms = (card.data('search-terms') || '').toString();

      let matchesCategory = (activeCategoryId === 'all' || activeCategoryId == catId);
      let matchesFood = (activeFoodType === 'all' || 
                        (activeFoodType === 'veg' && (foodType === 'veg' || foodType === 'vegetarian')) ||
                        (activeFoodType === 'nonveg' && (foodType === 'non-veg' || foodType === 'nonveg')));
      let matchesSearch = (!search || searchTerms.includes(search));

      if (matchesCategory && matchesFood && matchesSearch) {
        card.show();
      } else {
        card.hide();
      }
    });
  }

  // Dining Type Switcher
  $('.dining-btn').on('click', function() {
    $('.dining-btn').removeClass('active');
    $(this).addClass('active');
    orderType = $(this).data('type');
    if (orderType === 'dine_in') {
      $('#tableSelectWrap').slideDown(150);
      $('#rapidDeliveryWrap').slideUp(150);
    } else if (orderType === 'delivery') {
      $('#tableSelectWrap').slideUp(150);
      $('#tableIdSelect').val('');
      $('#rapidDeliveryWrap').slideDown(200, function() {
        if (typeof initRapidDeliveryMap === 'function') {
          initRapidDeliveryMap();
        }
      });
      setTimeout(function() {
        if (typeof initRapidDeliveryMap === 'function') {
          initRapidDeliveryMap();
        }
      }, 250);
    } else {
      $('#tableSelectWrap').slideUp(150);
      $('#rapidDeliveryWrap').slideUp(150);
      $('#tableIdSelect').val('');
    }
  });

  let pendingMappingAddon = null;

  // Food vs Bar Tab Switcher (Smooth zero refresh)
  $('#btnTabFoodMenu').on('click', function(e) {
    e.preventDefault();
    $(this).css({'background': 'var(--rp-primary-gradient)', 'color': '#fff'});
    $('#btnTabBarMenu').css({'background': '#f1f5f9', 'color': 'var(--rp-slate)'});
    $('#barMenuSection').hide();
    $('#foodMenuSection').fadeIn(150);
  });

  $('#btnTabBarMenu').on('click', function(e) {
    e.preventDefault();
    $(this).css({'background': 'linear-gradient(135deg, #f59e0b 0%, #d97706 100%)', 'color': '#fff'});
    $('#btnTabFoodMenu').css({'background': '#f1f5f9', 'color': 'var(--rp-slate)'});
    $('#foodMenuSection').hide();
    $('#barMenuSection').fadeIn(150);
  });

  // Bar Category Pill Filter
  $('.bar-cat-tab-btn').on('click', function() {
    $('.bar-cat-tab-btn').removeClass('active');
    $(this).addClass('active');
    let cat = $(this).data('bar-category');
    filterBarDishes(cat);
  });

  $('#barSearchInput').on('input', function() {
    let val = $(this).val().trim();
    if (val.length > 0) {
      $('#clearBarSearchBtn').show();
    } else {
      $('#clearBarSearchBtn').hide();
    }
    let cat = $('.bar-cat-tab-btn.active').data('bar-category') || 'all';
    filterBarDishes(cat);
  });

  $('#clearBarSearchBtn').on('click', function() {
    $('#barSearchInput').val('').focus();
    $(this).hide();
    let cat = $('.bar-cat-tab-btn.active').data('bar-category') || 'all';
    filterBarDishes(cat);
  });

  function filterBarDishes(category) {
    let search = ($('#barSearchInput').val() || '').toLowerCase().trim();
    $('.bar-dish-card').each(function() {
      let card = $(this);
      let catId = card.data('bar-category');
      let searchTerms = (card.data('search-terms') || '').toString();

      let matchesCat = (category === 'all' || category == catId);
      let matchesSearch = (!search || searchTerms.includes(search));

      if (matchesCat && matchesSearch) {
        card.show();
      } else {
        card.hide();
      }
    });
  }

  // ==========================================
  // RAPID BAR VARIATION MODAL LOGIC (Multi-Variation Stepper)
  // ==========================================
  let currentRapidBarItem = null;
  let rapidBarVariationsState = {};

  function openRapidBarModal(itemData) {
    currentRapidBarItem = itemData;
    rapidBarVariationsState = {};

    $('#rapidBarModalDrinkName').text(itemData.name);
    let brand = (itemData.brand && itemData.brand.name) ? itemData.brand.name : 'Selected Brand';
    $('#rapidBarModalBrandName').text(brand);
    let cat = (itemData.category && itemData.category.name) ? itemData.category.name : 'Liquor';
    $('#rapidBarModalCat').text(cat);

    let vatRate = parseFloat(itemData.vat_rate || 0);
    $('#rapidBarModalVatTag').text(`State VAT ${vatRate}%`);
    $('#rapidBarVatRateVal').text(vatRate);

    let variations = (itemData.variations && Array.isArray(itemData.variations)) ? itemData.variations.slice() : [];
    variations.sort((a, b) => (parseFloat(a.ml) || 0) - (parseFloat(b.ml) || 0));

    let container = $('#rapidBarVariationsList');
    container.empty();

    if (variations.length === 0) {
      let basePrice = parseFloat(itemData.price || 0);
      rapidBarVariationsState['base'] = {
        id: 'base',
        name: 'Standard Pour / Bottle',
        ml: null,
        price: basePrice,
        qty: 1
      };
      let vatAmt = (basePrice * vatRate) / 100;
      container.html(`
        <div class="bar-var-card-multi active" data-var-id="base">
          <div class="d-flex align-items-center justify-content-between mb-2">
            <div class="d-flex align-items-center gap-2">
              <input type="checkbox" class="form-check-input bar-var-checkbox mt-0" id="chk_peg_base" data-var-id="base" checked style="width: 20px; height: 20px; cursor: pointer; accent-color: #f59e0b;">
              <label for="chk_peg_base" class="m-0" style="cursor: pointer;">
                <div class="fw-bold text-dark fs-6">Standard Pour / Bottle</div>
                <div class="small text-muted">Standard Portion</div>
              </label>
            </div>
            <div class="text-end">
              <div class="fw-bold text-dark fs-6 font-monospace">{{ restaurant_currency_symbol($restaurant ?? null) }}${basePrice.toFixed(2)}</div>
              <div class="small text-success font-monospace">+{{ restaurant_currency_symbol($restaurant ?? null) }}${vatAmt.toFixed(2)} VAT (${vatRate}%)</div>
            </div>
          </div>
          <div class="d-flex align-items-center justify-content-between pt-2 border-top">
            <span class="small text-muted fw-semibold">Quantity:</span>
            <div class="d-flex align-items-center gap-2">
              <button type="button" class="btn-bar-var-step btn-dec btn-rapid-var-step-dec" data-var-id="base" title="Decrease quantity"><i class="fa-solid fa-minus"></i></button>
              <span class="bar-var-qty-val font-monospace fs-6 text-dark fw-bold" id="rapid_bar_var_qty_base">1</span>
              <button type="button" class="btn-bar-var-step btn-inc btn-rapid-var-step-inc" data-var-id="base" title="Increase quantity"><i class="fa-solid fa-plus"></i></button>
            </div>
          </div>
        </div>
      `);
    } else {
      variations.forEach((v, vIdx) => {
        let vPrice = parseFloat(v.price || 0);
        let vatAmt = (vPrice * vatRate) / 100;
        let defaultQty = (vIdx === 0) ? 1 : 0;
        let isChecked = defaultQty > 0;
        rapidBarVariationsState[v.id] = {
          id: v.id,
          name: v.name,
          ml: v.ml || null,
          price: vPrice,
          qty: defaultQty
        };

        let cardHtml = `
          <div class="bar-var-card-multi ${isChecked ? 'active' : ''}" data-var-id="${v.id}">
            <div class="d-flex align-items-center justify-content-between mb-2">
              <div class="d-flex align-items-center gap-2">
                <input type="checkbox" class="form-check-input bar-var-checkbox mt-0" id="chk_peg_${v.id}" data-var-id="${v.id}" ${isChecked ? 'checked' : ''} style="width: 20px; height: 20px; cursor: pointer; accent-color: #f59e0b;">
                <label for="chk_peg_${v.id}" class="m-0" style="cursor: pointer;">
                  <div class="d-flex align-items-center gap-1">
                    <span class="fw-bold text-dark fs-6">${v.name}</span>
                    ${v.ml ? `<span class="badge bg-light text-dark border font-monospace ms-1">${v.ml} ml</span>` : ''}
                  </div>
                  <div class="small text-muted">Peg / Pour Size</div>
                </label>
              </div>
              <div class="text-end">
                <div class="fw-bold text-dark fs-6 font-monospace">{{ restaurant_currency_symbol($restaurant ?? null) }}${vPrice.toFixed(2)}</div>
                <div class="small text-success font-monospace">+{{ restaurant_currency_symbol($restaurant ?? null) }}${vatAmt.toFixed(2)} VAT (${vatRate}%)</div>
              </div>
            </div>
            <div class="d-flex align-items-center justify-content-between pt-2 border-top">
              <span class="small text-muted fw-semibold">Quantity:</span>
              <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn-bar-var-step btn-dec btn-rapid-var-step-dec" data-var-id="${v.id}" title="Decrease quantity"><i class="fa-solid fa-minus"></i></button>
                <span class="bar-var-qty-val font-monospace fs-6 text-dark fw-bold" id="rapid_bar_var_qty_${v.id}">${defaultQty}</span>
                <button type="button" class="btn-bar-var-step btn-inc btn-rapid-var-step-inc" data-var-id="${v.id}" title="Increase quantity"><i class="fa-solid fa-plus"></i></button>
              </div>
            </div>
          </div>
        `;
        container.append(cardHtml);
      });
    }

    updateRapidBarCalculations();
    $('#rapidBarVariationModal').css('display', 'flex').fadeIn(150);
  }

  function updateRapidBarCalculations() {
    if (!currentRapidBarItem) return;
    let vatRate = parseFloat(currentRapidBarItem.vat_rate || 0);
    let totalQty = 0;
    let totalTaxableAmt = 0;

    Object.values(rapidBarVariationsState).forEach(v => {
      let q = parseInt(v.qty) || 0;
      if (q > 0) {
        totalQty += q;
        totalTaxableAmt += (v.price * q);
      }
    });

    let totalVatAmt = (totalTaxableAmt * vatRate) / 100;
    let totalLineAmt = totalTaxableAmt + totalVatAmt;

    $('#rapidBarTotalQtyVal').text(totalQty);
    $('#rapidBarTaxableAmt').text(totalTaxableAmt.toFixed(2));
    $('#rapidBarVatAmt').text(totalVatAmt.toFixed(2));
    $('#rapidBarLineTotal').text(totalLineAmt.toFixed(2));

    let confirmBtn = $('#btnConfirmRapidBarVariation');
    if (totalQty === 0) {
      confirmBtn.prop('disabled', true).css('opacity', '0.6');
      $('#rapidBarConfirmBtnText').text('Select at least 1 peg');
    } else {
      confirmBtn.prop('disabled', false).css('opacity', '1');
      $('#rapidBarConfirmBtnText').text(`Add ${totalQty} Drink(s) to Bill ({{ restaurant_currency_symbol($restaurant ?? null) }}${totalLineAmt.toFixed(2)})`);
    }
  }

  // Live Checkbox change inside Bar Variation Modal
  $(document).on('change', '.bar-var-checkbox', function(e) {
    let varId = $(this).data('var-id');
    let isChecked = $(this).is(':checked');
    let card = $(this).closest('.bar-var-card-multi');

    if (rapidBarVariationsState[varId]) {
      if (isChecked) {
        if ((parseInt(rapidBarVariationsState[varId].qty) || 0) <= 0) {
          rapidBarVariationsState[varId].qty = 1;
        }
        card.addClass('active');
      } else {
        rapidBarVariationsState[varId].qty = 0;
        card.removeClass('active');
      }
      $(`#rapid_bar_var_qty_${varId}`).text(rapidBarVariationsState[varId].qty);
      updateRapidBarCalculations();
    }
  });

  // Step Increment
  $(document).on('click', '.btn-rapid-var-step-inc', function(e) {
    e.stopPropagation();
    let varId = $(this).data('var-id');
    if (rapidBarVariationsState[varId]) {
      rapidBarVariationsState[varId].qty = (parseInt(rapidBarVariationsState[varId].qty) || 0) + 1;
      let card = $(this).closest('.bar-var-card-multi');
      card.addClass('active');
      card.find('.bar-var-checkbox').prop('checked', true);
      $(`#rapid_bar_var_qty_${varId}`).text(rapidBarVariationsState[varId].qty);
      updateRapidBarCalculations();
    }
  });

  // Step Decrement
  $(document).on('click', '.btn-rapid-var-step-dec', function(e) {
    e.stopPropagation();
    let varId = $(this).data('var-id');
    if (rapidBarVariationsState[varId] && rapidBarVariationsState[varId].qty > 0) {
      rapidBarVariationsState[varId].qty = Math.max(0, (parseInt(rapidBarVariationsState[varId].qty) || 0) - 1);
      let card = $(this).closest('.bar-var-card-multi');
      if (rapidBarVariationsState[varId].qty === 0) {
        card.removeClass('active');
        card.find('.bar-var-checkbox').prop('checked', false);
      }
      $(`#rapid_bar_var_qty_${varId}`).text(rapidBarVariationsState[varId].qty);
      updateRapidBarCalculations();
    }
  });

  // Click on Card (excluding direct click on steppers, checkbox or label)
  $(document).on('click', '#rapidBarVariationsList .bar-var-card-multi', function(e) {
    if ($(e.target).closest('.btn-bar-var-step').length || $(e.target).is('.bar-var-checkbox') || $(e.target).closest('label').length) {
      return;
    }
    let varId = $(this).data('var-id');
    if (rapidBarVariationsState[varId]) {
      let chk = $(this).find('.bar-var-checkbox');
      let currentQ = parseInt(rapidBarVariationsState[varId].qty) || 0;
      if (currentQ === 0) {
        rapidBarVariationsState[varId].qty = 1;
        $(this).addClass('active');
        chk.prop('checked', true);
      } else {
        rapidBarVariationsState[varId].qty = 0;
        $(this).removeClass('active');
        chk.prop('checked', false);
      }
      $(`#rapid_bar_var_qty_${varId}`).text(rapidBarVariationsState[varId].qty);
      updateRapidBarCalculations();
    }
  });

  $('#btnCloseRapidBarModal, #btnCancelRapidBarModal').on('click', function() {
    $('#rapidBarVariationModal').fadeOut(120);
    currentRapidBarItem = null;
    rapidBarVariationsState = {};
  });

  $('#btnConfirmRapidBarVariation').on('click', function() {
    if (!currentRapidBarItem) return;
    let vatRate = parseFloat(currentRapidBarItem.vat_rate || 0);

    let addedAny = false;
    Object.values(rapidBarVariationsState).forEach(v => {
      if (v.qty > 0) {
        addedAny = true;
        let cartKey = 'bar_' + currentRapidBarItem.id + '_' + (v.id || 'base');
        let varName = (v.id !== 'base' && v.name) ? v.name : '';
        let varMl = (v.id !== 'base') ? v.ml : null;
        let unitPrice = v.price;

        if (cart[cartKey]) {
          cart[cartKey].qty += v.qty;
        } else {
          cart[cartKey] = {
            id: cartKey,
            dish_id: currentRapidBarItem.id,
            name: currentRapidBarItem.name + (varName ? ` (${varName})` : ''),
            dish_name: currentRapidBarItem.name,
            base_price: unitPrice,
            price: unitPrice,
            qty: v.qty,
            discount_percent: 0,
            vat_rate: vatRate,
            bar_variation_id: (v.id !== 'base' ? v.id : null),
            bar_variation_name: varName,
            bar_variation_ml: varMl,
            is_bar: true,
            food_type: 'BAR',
            addons: []
          };
        }
      }
    });

    if (addedAny) {
      $('#rapidBarVariationModal').fadeOut(120);
      currentRapidBarItem = null;
      rapidBarVariationsState = {};
      renderCart();
    }
  });

  // Raw Dish Weight Modal Logic
  let currentRapidRawDish = null;

  function openRapidRawModal(dish) {
    currentRapidRawDish = dish;
    $('#rawModalDishTitle').text(dish.name);
    let isNonVeg = (dish.food_type === 'non-veg' || dish.food_type === 'nonveg');
    $('#rawModalFoodSymbol').removeClass('veg nonveg').addClass(isNonVeg ? 'nonveg' : 'veg');
    let perKg = parseFloat(dish.price) || 0;
    $('#rawModalRateText').text('Rate: {{ restaurant_currency_symbol($restaurant ?? null) }}' + perKg.toFixed(2) + ' / Kg');
    $('#rawModalPerKgDisplay').text('{{ restaurant_currency_symbol($restaurant ?? null) }}' + perKg.toFixed(2) + ' / Kg');
    
    // Default 1 kg 0 grams
    $('#rawModalKgInput').val(1);
    $('#rawModalGramInput').val(0);
    recalculateRawModal();
    $('#rapidRawWeightModal').css('display', 'flex').hide().fadeIn(150);
  }

  function recalculateRawModal() {
    if (!currentRapidRawDish) return;
    let kg = parseInt($('#rawModalKgInput').val()) || 0;
    let gram = parseInt($('#rawModalGramInput').val()) || 0;
    if (kg < 0) { kg = 0; $('#rawModalKgInput').val(0); }
    if (gram < 0) { gram = 0; $('#rawModalGramInput').val(0); }
    
    let totalKg = kg + (gram / 1000);
    let perKg = parseFloat(currentRapidRawDish.price) || 0;
    let calculated = Math.round(totalKg * perKg * 100) / 100;

    let weightText = `${kg > 0 ? kg + ' Kg ' : ''}${gram > 0 ? gram + ' g' : ''}`.trim();
    if (!weightText) weightText = '0 g';
    $('#rawModalTotalWeightDisplay').text(`${weightText} (${totalKg.toFixed(3)} Kg)`);
    $('#rawModalCalculatedPrice').text('{{ restaurant_currency_symbol($restaurant ?? null) }}' + calculated.toFixed(2));
  }

  $(document).on('input change', '#rawModalKgInput, #rawModalGramInput', function() {
    recalculateRawModal();
  });

  $(document).on('click', '.btn-quick-raw-add', function(e) {
    e.preventDefault();
    let addKg = parseInt($(this).data('kg')) || 0;
    let addG = parseInt($(this).data('g')) || 0;
    let curKg = parseInt($('#rawModalKgInput').val()) || 0;
    let curG = parseInt($('#rawModalGramInput').val()) || 0;

    let newG = curG + addG;
    let carryKg = Math.floor(newG / 1000);
    newG = newG % 1000;
    let newKg = curKg + addKg + carryKg;

    $('#rawModalKgInput').val(newKg);
    $('#rawModalGramInput').val(newG);
    recalculateRawModal();
  });

  $(document).on('click', '.btn-quick-raw-reset', function(e) {
    e.preventDefault();
    $('#rawModalKgInput').val(0);
    $('#rawModalGramInput').val(0);
    recalculateRawModal();
  });

  $(document).on('click', '#btnCloseRawModal, #btnCancelRawModal', function(e) {
    e.preventDefault();
    $('#rapidRawWeightModal').fadeOut(120);
    currentRapidRawDish = null;
  });

  $(document).on('click', '#rapidRawWeightModal', function(e) {
    if ($(e.target).is('#rapidRawWeightModal')) {
      $('#rapidRawWeightModal').fadeOut(120);
      currentRapidRawDish = null;
    }
  });

  $(document).on('click', '#btnConfirmRawWeight', function(e) {
    e.preventDefault();
    if (!currentRapidRawDish) return;
    let kg = parseInt($('#rawModalKgInput').val()) || 0;
    let gram = parseInt($('#rawModalGramInput').val()) || 0;
    let totalKg = kg + (gram / 1000);

    if (totalKg <= 0) {
      alert('Please enter a weight greater than 0.');
      return;
    }

    let perKg = parseFloat(currentRapidRawDish.price) || 0;
    let calculatedPrice = Math.round(totalKg * perKg * 100) / 100;
    let cartKey = 'raw_' + currentRapidRawDish.id + '_' + Date.now();

    cart[cartKey] = {
      id: currentRapidRawDish.id,
      cart_key: cartKey,
      name: currentRapidRawDish.name,
      base_price: calculatedPrice,
      price: calculatedPrice,
      qty: 1,
      is_raw_dish: true,
      weight_in_kg: totalKg,
      weight_kg: kg,
      weight_gram: gram,
      per_kg_price: perKg,
      discount_percent: currentRapidRawDish.discount || 0,
      food_type: currentRapidRawDish.food_type,
      available_addons: currentRapidRawDish.addons || [],
      addons: []
    };

    $('#rapidRawWeightModal').fadeOut(120);
    currentRapidRawDish = null;
    renderCart();
  });

  // Add Dish or Map Add-on to Cart
  $(document).on('click', '.dish-card', function(e) {
    if ($(this).hasClass('bar-dish-card')) {
      let rawItem = $(this).attr('data-item') || $(this).data('item');
      let itemData = typeof rawItem === 'string' ? JSON.parse(rawItem) : rawItem;
      openRapidBarModal(itemData);
      return;
    }

    let isAddon = $(this).data('is-addon');

    if (isAddon) {
      let addonId = $(this).data('addon-id') || String($(this).data('id')).replace('addon-', '');
      let addonName = $(this).data('name');
      let addonPrice = parseFloat($(this).data('price')) || 0;
      let foodType = $(this).data('food-type') || 'veg';
      let cartKey = 'addon-' + addonId;

      if (cart[cartKey]) {
        cart[cartKey].qty += 1;
      } else {
        cart[cartKey] = {
          id: cartKey,
          name: addonName,
          base_price: addonPrice,
          price: addonPrice,
          qty: 1,
          discount_percent: 0,
          food_type: foodType,
          is_addon: true,
          addon_id: addonId,
          available_addons: [],
          addons: [{
            id: addonId,
            name: addonName,
            price: addonPrice,
            qty: 1,
            quantity: 1,
            food_type: foodType
          }]
        };
      }
      renderCart();
      return;
    }

    let isRaw = parseInt($(this).data('is-raw')) === 1;
    let dishId = $(this).data('id');
    let dishName = $(this).data('name');
    let dishPrice = parseFloat($(this).data('price')) || 0;
    let dishDiscount = parseFloat($(this).data('discount')) || 0;
    let foodType = $(this).data('food-type') || 'veg';
    
    let rawAddons = $(this).attr('data-addons') || $(this).data('addons');
    let availableAddons = [];
    if (typeof rawAddons === 'string') {
      try { availableAddons = JSON.parse(rawAddons); } catch (err) { availableAddons = []; }
    } else if (Array.isArray(rawAddons)) {
      availableAddons = rawAddons;
    }

    if (isRaw) {
      openRapidRawModal({
        id: dishId,
        name: dishName,
        price: dishPrice,
        discount: dishDiscount,
        food_type: foodType,
        addons: availableAddons
      });
      return;
    }

    if (cart[dishId]) {
      cart[dishId].qty += 1;
    } else {
      cart[dishId] = {
        id: dishId,
        name: dishName,
        base_price: dishPrice,
        price: dishPrice,
        qty: 1,
        discount_percent: dishDiscount,
        food_type: foodType,
        available_addons: availableAddons,
        addons: []
      };
    }
    renderCart();
  });

  function attachAddonToDish(dishId, addonData) {
    if (!cart[dishId]) return;
    if (!cart[dishId].addons) cart[dishId].addons = [];

    let existing = cart[dishId].addons.find(a => String(a.id) === String(addonData.id));
    if (existing) {
      existing.qty = (existing.qty || existing.quantity || 1) + 1;
      existing.quantity = existing.qty;
    } else {
      cart[dishId].addons.push({
        id: addonData.id,
        name: addonData.name,
        price: addonData.price,
        qty: 1,
        quantity: 1,
        food_type: addonData.food_type || 'VEG'
      });
    }

    let base = cart[dishId].base_price !== undefined ? cart[dishId].base_price : cart[dishId].price;
    cart[dishId].price = base;

    $('#rapidMapAddonModal').fadeOut(150);
    renderCart();
  }

  $(document).on('click', '.btn-attach-addon-target', function(e) {
    e.preventDefault();
    let dishId = $(this).data('dish-id');
    if (pendingMappingAddon && dishId) {
      attachAddonToDish(dishId, pendingMappingAddon);
    }
  });

  $('#btnCloseMapAddonModal, #btnCancelMapAddon').on('click', function() {
    $('#rapidMapAddonModal').fadeOut(150);
    pendingMappingAddon = null;
  });

  // Quantity and Remove Handlers in Cart
  $(document).on('click', '.btn-inc-qty', function(e) {
    e.stopPropagation();
    let id = $(this).data('id');
    if (cart[id]) {
      cart[id].qty += 1;
      renderCart();
    }
  });

  $(document).on('click', '.btn-dec-qty', function(e) {
    e.stopPropagation();
    let id = $(this).data('id');
    if (cart[id]) {
      cart[id].qty -= 1;
      if (cart[id].qty <= 0) {
        delete cart[id];
      }
      renderCart();
    }
  });

  $(document).on('click', '.btn-remove-item', function(e) {
    e.stopPropagation();
    let id = $(this).data('id');
    delete cart[id];
    renderCart();
  });

  $('#clearCartBtn').on('click', function() {
    cart = {};
    renderCart();
  });

  // Item-wise discount change
  $(document).on('input', '.item-disc-input', function() {
    let id = $(this).data('id');
    let val = parseFloat($(this).val()) || 0;
    val = Math.min(100, Math.max(0, val));
    if (cart[id]) {
      cart[id].discount_percent = val;
      recalculateTotals();

      // Update current line net total immediately
      let item = cart[id];
      let base = item.base_price !== undefined ? parseFloat(item.base_price) : parseFloat(item.price);
      let origTotal = base * item.qty;
      let discAmt = (origTotal * (item.discount_percent || 0)) / 100;
      let netTotal = origTotal - discAmt;
      let vatAmt = (item.is_bar && item.vat_rate > 0) ? (netTotal * parseFloat(item.vat_rate)) / 100 : 0;
      let displayTotal = netTotal + vatAmt;

      let row = $(this).closest('.cart-item-card');
      row.find('.cart-item-net-val').text('{{ restaurant_currency_symbol($restaurant ?? null) }}' + displayTotal.toFixed(2));
      if (discAmt > 0) {
        row.find('.item-disc-tag').text(`-{{ restaurant_currency_symbol($restaurant ?? null) }}${discAmt.toFixed(2)}`).show();
      } else {
        row.find('.item-disc-tag').hide();
      }
    }
  });

  // Payment amount change: Auto-calculate remaining amount on the other input with max cap
  $('#inputCashAmount').on('input change', function() {
    let grandTotal = getComputedGrandTotal();
    let valStr = $(this).val();
    if (valStr === '') {
      $('#inputUpiAmount').val(grandTotal > 0 ? grandTotal : 0);
    } else {
      let cashVal = parseFloat(valStr) || 0;
      if (cashVal < 0) {
        cashVal = 0;
        $(this).val(0);
      }
      if (cashVal > grandTotal) {
        cashVal = grandTotal;
        $(this).val(grandTotal);
      }
      let remainingUpi = Math.max(0, grandTotal - cashVal);
      $('#inputUpiAmount').val(grandTotal > 0 ? Math.round(remainingUpi) : 0);
    }
    updatePaymentIndicator();
  });

  $('#inputUpiAmount').on('input change', function() {
    let grandTotal = getComputedGrandTotal();
    let valStr = $(this).val();
    if (valStr === '') {
      $('#inputCashAmount').val(grandTotal > 0 ? grandTotal : 0);
    } else {
      let upiVal = parseFloat(valStr) || 0;
      if (upiVal < 0) {
        upiVal = 0;
        $(this).val(0);
      }
      if (upiVal > grandTotal) {
        upiVal = grandTotal;
        $(this).val(grandTotal);
      }
      let remainingCash = Math.max(0, grandTotal - upiVal);
      $('#inputCashAmount').val(grandTotal > 0 ? Math.round(remainingCash) : 0);
    }
    updatePaymentIndicator();
  });

  // Auto-select entire amount on focus for quick cashier replacement
  $('#inputCashAmount, #inputUpiAmount').on('focus', function() {
    $(this).select();
  });

  // Quick Payment Chips
  $('#btnFullCash').on('click', function() {
    let grandTotal = getComputedGrandTotal();
    $('#inputCashAmount').val(grandTotal);
    $('#inputUpiAmount').val(0);
    updatePaymentIndicator();
  });

  $('#btnFullUpi').on('click', function() {
    let grandTotal = getComputedGrandTotal();
    $('#inputCashAmount').val(0);
    $('#inputUpiAmount').val(grandTotal);
    updatePaymentIndicator();
  });

  $('#btnSplit5050').on('click', function() {
    let grandTotal = getComputedGrandTotal();
    let half = Math.round(grandTotal / 2);
    $('#inputCashAmount').val(half);
    $('#inputUpiAmount').val(grandTotal - half);
    updatePaymentIndicator();
  });

  // ===================================================
  // DISH ADDON CUSTOMIZATION MODAL LOGIC WITH QUANTITY
  // ===================================================
  let currentEditingDishId = null;

  function openAddonModal(dishId) {
    currentEditingDishId = dishId;
    let item = cart[dishId];
    if (!item) return;

    let availableAddons = item.available_addons || [];
    if (availableAddons.length === 0 && window.POS_RESTAURANT_ADDONS && window.POS_RESTAURANT_ADDONS.length > 0) {
      availableAddons = window.POS_RESTAURANT_ADDONS;
    }
    if (availableAddons.length === 0) return;

    let selectedAddonMap = {};
    (item.addons || []).forEach(function(a) {
      selectedAddonMap[String(a.id)] = a.qty || a.quantity || 1;
    });

    $('#addonModalDishTitle').text(item.name);
    $('#addonModalBasePrice').text('Base Price: {{ restaurant_currency_symbol($restaurant ?? null) }}' + (item.base_price || item.price).toFixed(2));
    
    let foodSymbol = $('#addonModalFoodSymbol');
    foodSymbol.removeClass('veg nonveg');
    let foodType = item.food_type || 'veg';
    foodSymbol.addClass(foodType === 'non-veg' || foodType === 'nonveg' ? 'nonveg' : 'veg');

    let listHtml = '';
    availableAddons.forEach(function(addon) {
      let isChecked = selectedAddonMap.hasOwnProperty(String(addon.id));
      let initialQty = isChecked ? (selectedAddonMap[String(addon.id)] || 1) : 1;
      let isNonVeg = (addon.food_type === 'NON-VEG' || addon.food_type === 'non-veg');

      listHtml += `
        <div class="addon-selection-row ${isChecked ? 'is-selected' : ''}" 
             data-id="${addon.id}"
             data-name="${(addon.name || '').toLowerCase()}"
             data-price="${addon.price}">
          <div class="d-flex align-items-center gap-2">
            <input type="checkbox" class="form-check-input addon-modal-checkbox mt-0" 
                   value="${addon.id}" 
                   data-id="${addon.id}"
                   data-name="${addon.name}"
                   data-price="${addon.price}"
                   data-food-type="${addon.food_type || 'VEG'}"
                   ${isChecked ? 'checked' : ''}
                   style="width: 18px; height: 18px; cursor: pointer;">
            
            <span class="badge ${isNonVeg ? 'bg-danger' : 'bg-success'} text-white" style="font-size: 0.65rem; padding: 2px 5px;">
              ${isNonVeg ? '🔴 Non-Veg' : '🟢 Veg'}
            </span>
            
            <span class="fw-bold text-dark" style="font-size: 0.86rem;">${addon.name}</span>
          </div>

          <div class="d-flex align-items-center gap-2">
            <span class="badge bg-light text-dark font-monospace fw-bold border" style="font-size: 0.82rem;">
              +{{ restaurant_currency_symbol($restaurant ?? null) }}${parseFloat(addon.price).toFixed(2)}
            </span>
            <div class="addon-modal-qty-control ${isChecked ? '' : 'd-none'}" data-id="${addon.id}">
              <button type="button" class="btn-addon-modal-qty btn-addon-modal-dec" data-id="${addon.id}" title="Decrease quantity">-</button>
              <span class="addon-modal-qty-val" data-id="${addon.id}">${initialQty}</span>
              <button type="button" class="btn-addon-modal-qty btn-addon-modal-inc" data-id="${addon.id}" title="Increase quantity">+</button>
            </div>
          </div>
        </div>
      `;
    });

    $('#addonModalItemsList').html(listHtml);
    $('#addonModalSearchInput').val('');
    updateAddonModalSummary();
    $('#rapidAddonModal').css('display', 'flex').fadeIn(150);
  }

  function updateAddonModalSummary() {
    if (!currentEditingDishId || !cart[currentEditingDishId]) return;
    let item = cart[currentEditingDishId];

    let selectedAddons = [];
    let totalAddonsCost = 0;
    let totalAddonQty = 0;

    $('#addonModalItemsList .addon-selection-row').each(function() {
      let chk = $(this).find('.addon-modal-checkbox');
      if (chk.is(':checked')) {
        let price = parseFloat(chk.data('price')) || 0;
        let name = chk.data('name');
        let id = chk.data('id');
        let foodType = chk.data('food-type');
        let qty = parseInt($(this).find('.addon-modal-qty-val').text()) || 1;

        let lineCost = price * qty;
        totalAddonsCost += lineCost;
        totalAddonQty += qty;

        selectedAddons.push({
          id: id,
          name: name,
          price: price,
          qty: qty,
          quantity: qty,
          food_type: foodType
        });
      }
    });

    let countTypes = selectedAddons.length;
    $('#addonModalSelectedSummary').text(countTypes + ' Add-on' + (countTypes === 1 ? '' : 's') + ' (' + totalAddonQty + ' item' + (totalAddonQty === 1 ? '' : 's') + ') (+{{ restaurant_currency_symbol($restaurant ?? null) }}' + totalAddonsCost.toFixed(2) + ')');
    
    let base = item.base_price !== undefined ? item.base_price : item.price;
    let newUnitPrice = base + totalAddonsCost;
    $('#addonModalNewUnitPrice').text('{{ restaurant_currency_symbol($restaurant ?? null) }}' + newUnitPrice.toFixed(2));
  }

  // Live Checkbox toggle inside Modal
  $(document).on('change', '.addon-modal-checkbox', function() {
    let row = $(this).closest('.addon-selection-row');
    let qtyCtrl = row.find('.addon-modal-qty-control');
    let qtyVal = row.find('.addon-modal-qty-val');

    if ($(this).is(':checked')) {
      row.addClass('is-selected');
      let currentVal = parseInt(qtyVal.text()) || 0;
      if (currentVal <= 0) {
        qtyVal.text(1);
      }
      qtyCtrl.removeClass('d-none');
    } else {
      row.removeClass('is-selected');
      qtyCtrl.addClass('d-none');
    }
    updateAddonModalSummary();
  });

  // Increment Addon Qty inside Modal
  $(document).on('click', '.btn-addon-modal-inc', function(e) {
    e.preventDefault();
    e.stopPropagation();
    let row = $(this).closest('.addon-selection-row');
    let chk = row.find('.addon-modal-checkbox');
    let qtySpan = row.find('.addon-modal-qty-val');
    let currentVal = parseInt(qtySpan.text()) || 1;
    let newVal = currentVal + 1;
    qtySpan.text(newVal);

    if (!chk.is(':checked')) {
      chk.prop('checked', true);
      row.addClass('is-selected');
      row.find('.addon-modal-qty-control').removeClass('d-none');
    }
    updateAddonModalSummary();
  });

  // Decrement Addon Qty inside Modal
  $(document).on('click', '.btn-addon-modal-dec', function(e) {
    e.preventDefault();
    e.stopPropagation();
    let row = $(this).closest('.addon-selection-row');
    let chk = row.find('.addon-modal-checkbox');
    let qtySpan = row.find('.addon-modal-qty-val');
    let currentVal = parseInt(qtySpan.text()) || 1;

    if (currentVal > 1) {
      qtySpan.text(currentVal - 1);
    } else {
      // Reached 0 -> uncheck
      qtySpan.text(1);
      chk.prop('checked', false);
      row.removeClass('is-selected');
      row.find('.addon-modal-qty-control').addClass('d-none');
    }
    updateAddonModalSummary();
  });

  // Search Addons inside Modal
  $(document).on('input keyup search change paste', '#addonModalSearchInput', function() {
    let query = ($(this).val() || '').toLowerCase().trim();
    $('#addonModalItemsList .addon-selection-row').each(function() {
      let name = String($(this).data('name') || '').toLowerCase();
      let price = String($(this).data('price') || '').toLowerCase();
      let text = $(this).text().toLowerCase();

      if (!query || name.includes(query) || price.includes(query) || text.includes(query)) {
        $(this).removeClass('is-hidden-addon');
      } else {
        $(this).addClass('is-hidden-addon');
      }
    });
  });

  // Select All / Clear inside Modal
  $('#btnSelectAllAddons').on('click', function() {
    $('#addonModalItemsList .addon-selection-row:not(.is-hidden-addon)').each(function() {
      let row = $(this);
      row.find('.addon-modal-checkbox').prop('checked', true);
      row.addClass('is-selected');
      let qtySpan = row.find('.addon-modal-qty-val');
      let currentVal = parseInt(qtySpan.text()) || 0;
      if (currentVal <= 0) qtySpan.text(1);
      row.find('.addon-modal-qty-control').removeClass('d-none');
    });
    updateAddonModalSummary();
  });

  $('#btnClearAllAddons').on('click', function() {
    $('#addonModalItemsList .addon-selection-row').each(function() {
      let row = $(this);
      row.find('.addon-modal-checkbox').prop('checked', false);
      row.removeClass('is-selected');
      row.find('.addon-modal-qty-control').addClass('d-none');
      row.find('.addon-modal-qty-val').text(1);
    });
    updateAddonModalSummary();
  });

  // Apply Addons
  $('#btnApplyAddons').on('click', function() {
    if (!currentEditingDishId || !cart[currentEditingDishId]) {
      $('#rapidAddonModal').fadeOut(150);
      return;
    }

    let selectedAddons = [];
    let totalAddonsCost = 0;

    $('#addonModalItemsList .addon-selection-row').each(function() {
      let chk = $(this).find('.addon-modal-checkbox');
      if (chk.is(':checked')) {
        let price = parseFloat(chk.data('price')) || 0;
        let name = chk.data('name');
        let id = chk.data('id');
        let foodType = chk.data('food-type');
        let qty = parseInt($(this).find('.addon-modal-qty-val').text()) || 1;

        let lineCost = price * qty;
        totalAddonsCost += lineCost;
        selectedAddons.push({
          id: id,
          name: name,
          price: price,
          qty: qty,
          quantity: qty,
          food_type: foodType
        });
      }
    });

    let base = cart[currentEditingDishId].base_price !== undefined ? cart[currentEditingDishId].base_price : cart[currentEditingDishId].price;
    cart[currentEditingDishId].addons = selectedAddons;
    cart[currentEditingDishId].price = base;

    $('#rapidAddonModal').fadeOut(150);
    renderCart();
  });

  // Close / Cancel Addon Modal
  $('#btnCloseAddonModal, #btnCancelAddonModal').on('click', function() {
    $('#rapidAddonModal').fadeOut(150);
  });

  // Increment addon qty from cart chip
  $(document).on('click', '.btn-addon-chip-inc', function(e) {
    e.stopPropagation();
    let dishId = $(this).data('dish-id');
    let addonId = $(this).data('addon-id');

    if (cart[dishId] && cart[dishId].addons) {
      let addon = cart[dishId].addons.find(function(a) { return String(a.id) === String(addonId); });
      if (addon) {
        addon.qty = (addon.qty || addon.quantity || 1) + 1;
        addon.quantity = addon.qty;
        let base = cart[dishId].base_price !== undefined ? cart[dishId].base_price : cart[dishId].price;
        cart[dishId].price = base;
        renderCart();
      }
    }
  });

  // Decrement addon qty from cart chip
  $(document).on('click', '.btn-addon-chip-dec', function(e) {
    e.stopPropagation();
    let dishId = $(this).data('dish-id');
    let addonId = $(this).data('addon-id');

    if (cart[dishId] && cart[dishId].addons) {
      let addon = cart[dishId].addons.find(function(a) { return String(a.id) === String(addonId); });
      if (addon) {
        let currentQty = addon.qty || addon.quantity || 1;
        if (currentQty > 1) {
          addon.qty = currentQty - 1;
          addon.quantity = addon.qty;
        } else {
          cart[dishId].addons = cart[dishId].addons.filter(function(a) {
            return String(a.id) !== String(addonId);
          });
        }
        let base = cart[dishId].base_price !== undefined ? cart[dishId].base_price : cart[dishId].price;
        cart[dishId].price = base;
        renderCart();
      }
    }
  });

  // Remove individual addon directly from cart item
  $(document).on('click', '.btn-remove-addon', function(e) {
    e.stopPropagation();
    let dishId = $(this).data('dish-id');
    let addonId = $(this).data('addon-id');

    if (cart[dishId] && cart[dishId].addons) {
      cart[dishId].addons = cart[dishId].addons.filter(function(a) {
        return String(a.id) !== String(addonId);
      });
      let base = cart[dishId].base_price !== undefined ? cart[dishId].base_price : cart[dishId].price;
      cart[dishId].price = base;
      renderCart();
    }
  });

  // Clear all addons from a cart item directly
  $(document).on('click', '.btn-clear-all-addons', function(e) {
    e.stopPropagation();
    let dishId = $(this).data('dish-id');

    if (cart[dishId]) {
      cart[dishId].addons = [];
      let base = cart[dishId].base_price !== undefined ? cart[dishId].base_price : cart[dishId].price;
      cart[dishId].price = base;
      renderCart();
    }
  });

  // Click Customize button on cart row
  $(document).on('click', '.btn-customize-addons', function(e) {
    e.stopPropagation();
    let id = $(this).data('id') || $(this).closest('.cart-item-card').data('id');
    openAddonModal(id);
  });

  // Render Cart Function
  function renderCart() {
    let container = $('#cartItemsList');
    let items = Object.values(cart);

    // Update dish badges and highlighted cards
    $('.dish-card').removeClass('in-cart');
    $('.dish-cart-badge').hide().text('0');

    if (items.length === 0) {
      container.html(`
        <div class="cart-empty-state" id="cartEmptyMessage">
          <div class="cart-empty-icon"><i class="fa-solid fa-cart-shopping"></i></div>
          <div class="fw-bold">Bill is empty</div>
          <div class="small">Click any dish on the left to add</div>
        </div>
      `);
      recalculateTotals();
      return;
    }

    let html = '';
    items.forEach(function(item) {
      let cartKey = item.cart_key || item.id;

      // Highlight card
      let card = $(`.dish-card[data-id="${item.id}"]`);
      if (card.length) {
        card.addClass('in-cart');
        let currentBadgeVal = parseInt(card.find('.dish-cart-badge').text()) || 0;
        card.find('.dish-cart-badge').text(currentBadgeVal + item.qty).show();
      }

      let basePrice = item.base_price !== undefined ? parseFloat(item.base_price) : parseFloat(item.price);
      let discPercent = parseFloat(item.discount_percent) || 0;
      let addonsCost = (item.addons || []).reduce(function(sum, a) {
        return sum + ((parseFloat(a.price) || 0) * (a.qty || a.quantity || 1));
      }, 0);

      let lineOriginal = 0;
      let discAmt = 0;
      let lineNet = 0;

      if (item.is_addon) {
        lineOriginal = basePrice * item.qty;
        discAmt = (lineOriginal * discPercent) / 100;
        lineNet = lineOriginal - discAmt;
      } else {
        let dishOriginal = basePrice * item.qty;
        discAmt = (dishOriginal * discPercent) / 100;
        lineOriginal = dishOriginal + addonsCost;
        lineNet = (dishOriginal - discAmt) + addonsCost;
      }

      let lineVat = 0;
      if (item.is_bar && item.vat_rate > 0) {
        lineVat = (lineNet * parseFloat(item.vat_rate)) / 100;
      }
      let lineDisplayTotal = lineNet + lineVat;

      let hasAvailableAddons = item.available_addons && item.available_addons.length > 0;
      let totalAddonsQtyCount = (item.addons || []).reduce(function(sum, a) { return sum + (a.qty || 1); }, 0);

      let customizeBtnHtml = '';
      if (hasAvailableAddons) {
        let btnClass = totalAddonsQtyCount > 0 ? 'btn-customize-addons active' : 'btn-customize-addons';
        let btnText = totalAddonsQtyCount > 0 ? `<i class="fa-solid fa-sliders"></i> ${totalAddonsQtyCount} Add-on${totalAddonsQtyCount > 1 ? 's' : ''}` : `<i class="fa-solid fa-plus"></i> Add-ons`;
        customizeBtnHtml = `<button type="button" class="${btnClass}" data-id="${cartKey}" title="Customize Add-ons">${btnText}</button>`;
      }

      let addonsSubTableHtml = '';
      if (item.addons && item.addons.length > 0) {
        let rowsHtml = '';
        item.addons.forEach(function(a) {
          let dotClass = (a.food_type === 'NON-VEG' || a.food_type === 'non-veg') ? 'nonveg' : 'veg';
          let aQty = a.qty || a.quantity || 1;
          let aPrice = parseFloat(a.price) || 0;
          let aTotal = aPrice * aQty;

          rowsHtml += `
            <tr class="nested-addon-row">
              <td class="addon-td-name">
                <span class="food-symbol-micro ${dotClass}"></span>
                <span class="addon-name-txt" title="${a.name}">${a.name}</span>
              </td>
              <td class="addon-td-rate">{{ restaurant_currency_symbol($restaurant ?? null) }}${aPrice.toFixed(0)}</td>
              <td class="addon-td-qty">
                <div class="nested-addon-qty-ctrl">
                  <button type="button" class="btn-addon-chip-dec" data-dish-id="${cartKey}" data-addon-id="${a.id}" title="Decrease quantity">-</button>
                  <span class="nested-addon-qty-num">${aQty}</span>
                  <button type="button" class="btn-addon-chip-inc" data-dish-id="${cartKey}" data-addon-id="${a.id}" title="Increase quantity">+</button>
                </div>
              </td>
              <td class="addon-td-total">{{ restaurant_currency_symbol($restaurant ?? null) }}${aTotal.toFixed(2)}</td>
              <td class="addon-td-del">
                <button type="button" class="btn-remove-addon" data-dish-id="${cartKey}" data-addon-id="${a.id}" title="Remove ${a.name}">
                  <i class="fa-solid fa-xmark"></i>
                </button>
              </td>
            </tr>
          `;
        });

        addonsSubTableHtml = `
          <div class="cart-dish-addons-panel">
            <div class="addons-panel-header">
              <span class="addons-panel-title">
                <i class="fa-solid fa-puzzle-piece"></i> Mapped Add-ons
              </span>
              <button type="button" class="btn-clear-all-addons" data-dish-id="${cartKey}" title="Clear all add-ons from this dish">
                Clear all
              </button>
            </div>
            <table class="addons-nested-table">
              <tbody>
                ${rowsHtml}
              </tbody>
            </table>
          </div>
        `;
      }

      let foodTypeDot = (item.food_type === 'non-veg' || item.food_type === 'nonveg') ? 'nonveg' : 'veg';

      let itemHeaderHtml = '';
      if (item.is_bar) {
        let vatRate = parseFloat(item.vat_rate || 0);
        let unitVat = vatRate > 0 ? (basePrice * vatRate) / 100 : 0;
        let unitTotal = basePrice + unitVat;
        itemHeaderHtml = `
          <div class="d-flex align-items-center gap-1 min-w-0" style="min-width: 0;">
            <span class="badge" style="background:#fef3c7; color:#92400e; border:1px solid #fde68a; font-size:0.6rem; font-weight:800; padding:1px 4px; border-radius:4px;"><i class="fa-solid fa-wine-glass me-1"></i>BAR</span>
            <span class="cart-item-title text-truncate" title="${item.name}">${item.name}</span>
          </div>
          <div class="cart-item-price-meta">
            Rate: {{ restaurant_currency_symbol($restaurant ?? null) }}${basePrice.toFixed(2)} / peg ${vatRate > 0 ? `• <span class="text-success fw-bold">+VAT ${vatRate}% = {{ restaurant_currency_symbol($restaurant ?? null) }}${unitTotal.toFixed(2)}</span>` : ''}
          </div>
        `;
      } else if (item.is_addon) {
        itemHeaderHtml = `
          <div class="d-flex align-items-center gap-1 min-w-0" style="min-width: 0;">
            <span class="food-symbol-micro ${foodTypeDot}"></span>
            <span class="cart-item-title text-truncate" title="${item.name}">${item.name}</span>
            <span class="badge bg-warning text-dark ms-1" style="font-size: 0.6rem; font-weight: 800; padding: 1px 4px; border-radius: 4px; flex-shrink: 0;">Add-on</span>
          </div>
          <div class="cart-item-price-meta">
            Rate: {{ restaurant_currency_symbol($restaurant ?? null) }}${basePrice.toFixed(2)} / portion
          </div>
        `;
      } else if (item.is_raw_dish) {
        let weightParts = [];
        if (item.weight_kg && item.weight_kg > 0) weightParts.push(item.weight_kg + ' kg');
        if (item.weight_gram && item.weight_gram > 0) weightParts.push(item.weight_gram + ' gm');
        let weightStr = weightParts.join(' ');
        if (!weightStr) weightStr = (item.weight_in_kg ? item.weight_in_kg + ' kg' : 'Raw Weight');
        itemHeaderHtml = `
          <div class="d-flex align-items-center gap-1 min-w-0" style="min-width: 0;">
            <span class="food-symbol-micro ${foodTypeDot}"></span>
            <span class="cart-item-title text-truncate" title="${item.name}">${item.name}</span>
            <span class="badge ms-1" style="background:#fef3c7; color:#92400e; border:1px solid #fde68a; font-size: 0.6rem; font-weight: 800; padding: 1px 4px; border-radius: 4px; flex-shrink: 0;"><i class="fa-solid fa-weight-scale me-1"></i>${weightStr}</span>
            ${customizeBtnHtml}
          </div>
          <div class="cart-item-price-meta">
            <span class="badge bg-light text-dark border me-1"><i class="fa-solid fa-scale-balanced me-1 text-warning"></i>${weightStr}</span>
          </div>
        `;
      } else {
        itemHeaderHtml = `
          <div class="d-flex align-items-center gap-1 min-w-0" style="min-width: 0;">
            <span class="food-symbol-micro ${foodTypeDot}"></span>
            <span class="cart-item-title text-truncate" title="${item.name}">${item.name}</span>
            ${customizeBtnHtml}
          </div>
          <div class="cart-item-price-meta">
            Rate: {{ restaurant_currency_symbol($restaurant ?? null) }}${basePrice.toFixed(2)} / portion${addonsCost > 0 ? ` • <span class="text-warning-dark fw-bold">+{{ restaurant_currency_symbol($restaurant ?? null) }}${addonsCost.toFixed(2)} Add-ons</span>` : ''}
          </div>
        `;
      }

      html += `
        <div class="cart-item-card" data-id="${cartKey}">
          <div class="cart-item-main-row">
            <div class="cart-item-info">
              ${itemHeaderHtml}
            </div>
            
            <div class="cart-item-actions-wrap">
              <div class="qty-control">
                <button type="button" class="btn-qty btn-dec-qty" data-id="${cartKey}">-</button>
                <div class="qty-display">${item.qty}</div>
                <button type="button" class="btn-qty btn-inc-qty" data-id="${cartKey}">+</button>
              </div>

              <div class="item-disc-wrap" title="Discount % for this item">
                <span class="item-disc-label">Disc</span>
                <input type="number" class="item-disc-input" data-id="${cartKey}" min="0" max="100" step="any" value="${discPercent}" placeholder="0" inputmode="decimal" onkeydown="if(['e','E','+','-'].includes(event.key)) event.preventDefault();">
                <span class="item-disc-unit">%</span>
              </div>

              <div class="cart-item-total">
                <div class="cart-item-net-val">{{ restaurant_currency_symbol($restaurant ?? null) }}${lineDisplayTotal.toFixed(2)}</div>
                ${item.is_bar && item.vat_rate > 0 ? `<div class="small text-muted" style="font-size: 0.6rem; line-height: 1;">(incl. VAT)</div>` : ''}
                <div class="item-disc-tag" style="${discAmt > 0 ? '' : 'display: none;'}">-{{ restaurant_currency_symbol($restaurant ?? null) }}${discAmt.toFixed(2)}</div>
              </div>

              <button type="button" class="btn-remove-item" data-id="${cartKey}" title="Remove item">
                <i class="fa-solid fa-xmark"></i>
              </button>
            </div>
          </div>

          ${addonsSubTableHtml}
        </div>
      `;
    });

    container.html(html);
    recalculateTotals();
  }

  function getComputedGrandTotal() {
    let items = Object.values(cart);
    let foodTaxable = 0;
    let liquorVatable = 0;
    let rawVatSum = 0;

    items.forEach(function(i) {
      let base = i.base_price !== undefined ? parseFloat(i.base_price) : parseFloat(i.price);
      let q = parseFloat(i.qty) || 1;
      let discPercent = parseFloat(i.discount_percent) || 0;
      let vatRate = parseFloat(i.vat_rate || 0);
      let isLiquor = (i.is_bar || vatRate > 0);
      let aCost = (i.addons || []).reduce(function(sum, a) {
        return sum + ((parseFloat(a.price) || 0) * (a.qty || a.quantity || 1));
      }, 0);

      let lineTaxable = 0;
      if (i.is_addon) {
        let orig = base * q;
        let discAmt = (orig * discPercent) / 100;
        lineTaxable = orig - discAmt;
      } else {
        let dishOrig = base * q;
        let discAmt = (dishOrig * discPercent) / 100;
        lineTaxable = (dishOrig - discAmt) + aCost;
      }

      if (isLiquor) {
        liquorVatable += lineTaxable;
        if (vatRate > 0) {
          rawVatSum += (lineTaxable * vatRate) / 100;
        }
      } else {
        foodTaxable += lineTaxable;
      }
    });

    let totalTaxableBeforeOrderDiscount = foodTaxable + liquorVatable;
    let orderDiscountInput = parseFloat($('#txtOrderDiscount').val()) || 0;
    let orderDiscountType = $('#selOrderDiscountType').val() || 'FIXED';
    let overallDiscountAmt = 0;

    if (orderDiscountType === 'PERCENT') {
      let discPercent = Math.max(0, Math.min(100, orderDiscountInput));
      overallDiscountAmt = (totalTaxableBeforeOrderDiscount * discPercent) / 100;
    } else {
      overallDiscountAmt = Math.max(0, Math.min(totalTaxableBeforeOrderDiscount, orderDiscountInput));
    }

    let foodRatio = totalTaxableBeforeOrderDiscount > 0 ? (foodTaxable / totalTaxableBeforeOrderDiscount) : 1;
    let foodDiscount = overallDiscountAmt * foodRatio;
    let liquorDiscount = overallDiscountAmt - foodDiscount;

    let netFoodTaxable = Math.max(0, foodTaxable - foodDiscount);
    let netLiquorTaxable = Math.max(0, liquorVatable - liquorDiscount);

    let gstAmount = 0;
    if (IS_GST_ENABLED && RESTAURANT_GST_PERCENT > 0 && netFoodTaxable > 0) {
      gstAmount = (netFoodTaxable * RESTAURANT_GST_PERCENT) / 100;
    }

    let totalVat = 0;
    if (netLiquorTaxable > 0 && liquorVatable > 0) {
      let effectiveVatRate = rawVatSum / liquorVatable;
      totalVat = netLiquorTaxable * effectiveVatRate;
    }

    let exactTotal = netFoodTaxable + gstAmount + netLiquorTaxable + totalVat;
    return IS_ROUND_OFF_ENABLED ? Math.round(exactTotal) : parseFloat(exactTotal.toFixed(2));
  }

  function recalculateTotals() {
    let items = Object.values(cart);
    let grossSubtotal = 0;
    let totalDiscountAmount = 0;
    let foodTaxable = 0;
    let liquorVatable = 0;
    let rawVatSum = 0;

    items.forEach(function(i) {
      let base = i.base_price !== undefined ? parseFloat(i.base_price) : parseFloat(i.price);
      let q = parseFloat(i.qty) || 1;
      let discPercent = parseFloat(i.discount_percent) || 0;
      let vatRate = parseFloat(i.vat_rate || 0);
      let isLiquor = (i.is_bar || vatRate > 0);
      let aCost = (i.addons || []).reduce(function(sum, a) {
        return sum + ((parseFloat(a.price) || 0) * (a.qty || a.quantity || 1));
      }, 0);

      let lineTaxable = 0;
      if (i.is_addon) {
        let orig = base * q;
        let discAmt = (orig * discPercent) / 100;
        grossSubtotal += orig;
        totalDiscountAmount += discAmt;
        lineTaxable = orig - discAmt;
      } else {
        let dishOrig = base * q;
        let discAmt = (dishOrig * discPercent) / 100;
        let orig = dishOrig + aCost;
        grossSubtotal += orig;
        totalDiscountAmount += discAmt;
        lineTaxable = (dishOrig - discAmt) + aCost;
      }

      if (isLiquor) {
        liquorVatable += lineTaxable;
        if (vatRate > 0) {
          rawVatSum += (lineTaxable * vatRate) / 100;
        }
      } else {
        foodTaxable += lineTaxable;
      }
    });

    let totalTaxableBeforeOrderDiscount = foodTaxable + liquorVatable;

    // Overall Order Discount Calculation (Percentage or Fixed)
    let orderDiscountInput = parseFloat($('#txtOrderDiscount').val()) || 0;
    let orderDiscountType = $('#selOrderDiscountType').val() || 'FIXED';
    let overallDiscountAmt = 0;
    let overallDiscountPercent = 0;

    if (orderDiscountType === 'PERCENT') {
      overallDiscountPercent = Math.max(0, Math.min(100, orderDiscountInput));
      overallDiscountAmt = (totalTaxableBeforeOrderDiscount * overallDiscountPercent) / 100;
    } else {
      overallDiscountAmt = Math.max(0, Math.min(totalTaxableBeforeOrderDiscount, orderDiscountInput));
      overallDiscountPercent = totalTaxableBeforeOrderDiscount > 0 ? ((overallDiscountAmt / totalTaxableBeforeOrderDiscount) * 100) : 0;
    }

    // Apply overall discount to taxable amounts before tax
    let foodRatio = totalTaxableBeforeOrderDiscount > 0 ? (foodTaxable / totalTaxableBeforeOrderDiscount) : 1;
    let foodDiscount = overallDiscountAmt * foodRatio;
    let liquorDiscount = overallDiscountAmt - foodDiscount;

    let netFoodTaxable = Math.max(0, foodTaxable - foodDiscount);
    let netLiquorTaxable = Math.max(0, liquorVatable - liquorDiscount);

    // Apply GST on post-discount food taxable amount
    let gstAmount = 0;
    if (IS_GST_ENABLED && RESTAURANT_GST_PERCENT > 0 && netFoodTaxable > 0) {
      gstAmount = (netFoodTaxable * RESTAURANT_GST_PERCENT) / 100;
    }

    // Apply VAT on post-discount liquor taxable amount
    let totalVat = 0;
    if (netLiquorTaxable > 0 && liquorVatable > 0) {
      let effectiveVatRate = rawVatSum / liquorVatable;
      totalVat = netLiquorTaxable * effectiveVatRate;
    }

    let exactTotal = netFoodTaxable + gstAmount + netLiquorTaxable + totalVat;
    let grandTotal = IS_ROUND_OFF_ENABLED ? Math.round(exactTotal) : parseFloat(exactTotal.toFixed(2));
    let roundOff = IS_ROUND_OFF_ENABLED ? (grandTotal - exactTotal) : 0;

    $('#lblSubtotal').text('{{ restaurant_currency_symbol($restaurant ?? null) }}' + grossSubtotal.toFixed(2));
    
    if (totalDiscountAmount > 0) {
      $('#rowItemDiscounts').show();
      $('#lblItemDiscounts').text('-{{ restaurant_currency_symbol($restaurant ?? null) }}' + totalDiscountAmount.toFixed(2));
    } else {
      $('#rowItemDiscounts').hide();
    }

    if (overallDiscountAmt > 0) {
      $('#rowOrderDiscount').show();
      let discLabel = orderDiscountType === 'PERCENT' ? `Order Disc (${overallDiscountPercent.toFixed(1)}%):` : 'Order Disc (Fixed):';
      $('#lblOrderDiscountTitle').text(discLabel);
      $('#lblOrderDiscountAmount').text('-{{ restaurant_currency_symbol($restaurant ?? null) }}' + overallDiscountAmt.toFixed(2));
    } else {
      $('#rowOrderDiscount').hide();
    }

    if (IS_GST_ENABLED) {
      if (netFoodTaxable > 0 || netLiquorTaxable === 0) {
        $('#rowFoodTaxable').show();
        $('#rowGst').show();
        $('#lblTaxable').text('{{ restaurant_currency_symbol($restaurant ?? null) }}' + netFoodTaxable.toFixed(2));
        $('#lblGst').text('{{ restaurant_currency_symbol($restaurant ?? null) }}' + gstAmount.toFixed(2));
      } else {
        // Only liquor items in cart: hide food GST rows
        $('#rowFoodTaxable').hide();
        $('#rowGst').hide();
      }
    }

    if (netLiquorTaxable > 0) {
      $('#rowTotalVatable').show();
      $('#lblTotalVatable').text('{{ restaurant_currency_symbol($restaurant ?? null) }}' + netLiquorTaxable.toFixed(2));
      $('#rowTotalVat').show();
      $('#lblTotalVat').text('+{{ restaurant_currency_symbol($restaurant ?? null) }}' + totalVat.toFixed(2));
    } else {
      $('#rowTotalVatable').hide();
      $('#rowTotalVat').hide();
    }

    if (IS_ROUND_OFF_ENABLED) {
      $('#rowRoundOff').show();
      $('#lblRoundOff').text((roundOff >= 0 ? '+' : '') + '{{ restaurant_currency_symbol($restaurant ?? null) }}' + roundOff.toFixed(2));
    } else {
      $('#rowRoundOff').hide();
      $('#lblRoundOff').text('{{ restaurant_currency_symbol($restaurant ?? null) }}0.00');
    }
    $('#lblGrandTotal').text('{{ restaurant_currency_symbol($restaurant ?? null) }}' + grandTotal.toFixed(2));

    // Update max attribute on payment input fields
    $('#inputCashAmount').attr('max', grandTotal > 0 ? grandTotal : 0);
    $('#inputUpiAmount').attr('max', grandTotal > 0 ? grandTotal : 0);

    // Automatically update cash/payment amounts when grand total changes (e.g. from discount or quantity change)
    let cash = parseFloat($('#inputCashAmount').val()) || 0;
    let upi = parseFloat($('#inputUpiAmount').val()) || 0;

    if (grandTotal <= 0) {
      $('#inputCashAmount').val(0);
      $('#inputUpiAmount').val(0);
    } else if (upi <= 0) {
      // Full Cash mode: auto-adjust cash amount to match new discounted total
      $('#inputCashAmount').val(grandTotal);
    } else if (cash > 0 && upi > 0) {
      // Split payment mode: keep UPI as set, auto-adjust cash to remaining balance
      let remainingCash = Math.max(0, grandTotal - Math.min(grandTotal, upi));
      $('#inputCashAmount').val(remainingCash);
    } else if (cash <= 0 && upi > 0) {
      // Full UPI mode: auto-adjust UPI to match new discounted total
      $('#inputUpiAmount').val(grandTotal);
    }

    // Update Mobile POS Floating Bar & Badges
    let totalItemCount = items.reduce(function(sum, it) { return sum + it.qty; }, 0);
    $('#floatCartItemCount').text(totalItemCount + ' Item' + (totalItemCount === 1 ? '' : 's'));
    $('#floatCartTotal').text('{{ restaurant_currency_symbol($restaurant ?? null) }}' + grandTotal.toFixed(2));

    if (totalItemCount > 0) {
      $('#mobileBillBadge').text(totalItemCount).show();
      if (currentMobileTab === 'menu' && window.innerWidth <= 991.98) {
        $('#mobileFloatingCartBar').fadeIn(150);
      }
    } else {
      $('#mobileBillBadge').hide();
      $('#mobileFloatingCartBar').hide();
    }

    updatePaymentIndicator();
  }

  function updatePaymentIndicator() {
    let grandTotal = getComputedGrandTotal();
    let cash = parseFloat($('#inputCashAmount').val()) || 0;
    let upi = parseFloat($('#inputUpiAmount').val()) || 0;
    let totalPaid = cash + upi;
    let diff = totalPaid - grandTotal;

    let badge = $('#paymentStatusBadge');
    let text = $('#paymentStatusText');
    let diffLbl = $('#paymentDiffText');

    badge.removeClass('exact due excess');

    if (diff === 0 && grandTotal > 0) {
      badge.addClass('exact');
      text.html('<i class="fa-solid fa-circle-check"></i> Payment Balanced');
      diffLbl.text('{{ restaurant_currency_symbol($restaurant ?? null) }}' + totalPaid.toFixed(2));
    } else if (diff < 0) {
      badge.addClass('due');
      text.html('<i class="fa-solid fa-circle-exclamation"></i> Remaining Due:');
      diffLbl.text('{{ restaurant_currency_symbol($restaurant ?? null) }}' + Math.abs(diff).toFixed(2));
    } else {
      badge.addClass('excess');
      text.html('<i class="fa-solid fa-circle-exclamation text-danger"></i> Over Payment:');
      diffLbl.text('{{ restaurant_currency_symbol($restaurant ?? null) }}' + diff.toFixed(2));
    }
  }

  // Keyboard Shortcuts: Press '/' or 'F2' to search, 'Ctrl+Enter' to place order
  $(document).on('keydown', function(e) {
    if (e.key === '/' && !$(e.target).is('input, textarea, select')) {
      e.preventDefault();
      $('#menuSearchInput').focus();
    }
    if (e.ctrlKey && e.key === 'Enter') {
      e.preventDefault();
      $('#btnSubmitBill').trigger('click');
    }
    if (e.key === 'Escape') {
      $('#rapidAddonModal').fadeOut(150);
    }
  });

  // Order-level Discount Event Handlers
  $(document).on('click', '.btn-rapid-disc-type', function() {
    $('.btn-rapid-disc-type').removeClass('active');
    $(this).addClass('active');
    let type = $(this).data('type');
    $('#selOrderDiscountType').val(type);
    $('#lblRapidDiscSymbol').text(type === 'PERCENT' ? '%' : '{{ restaurant_currency_symbol($restaurant ?? null) }}');
    recalculateTotals();
  });

  $(document).on('input change', '#txtOrderDiscount', function() {
    recalculateTotals();
  });

  // Submit Rapid Bill
  $('#btnSubmitBill').on('click', function() {
    let items = Object.values(cart);
    if (items.length === 0) {
      alert('Please add at least one dish to generate bill.');
      return;
    }

    let grandTotal = getComputedGrandTotal();
    let cash = parseFloat($('#inputCashAmount').val()) || 0;
    let upi = parseFloat($('#inputUpiAmount').val()) || 0;

    if (cash <= 0 && upi <= 0) {
      alert('Please specify either Cash or UPI payment amount.');
      return;
    }

    if ((cash + upi) > grandTotal) {
      alert('Total payment ({{ restaurant_currency_symbol($restaurant ?? null) }}' + (cash + upi).toFixed(2) + ') cannot exceed the Grand Total ({{ restaurant_currency_symbol($restaurant ?? null) }}' + grandTotal.toFixed(2) + ').');
      return;
    }

    let btn = $(this);
    btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Processing Bill...');

    let clientUuid = (window.rapidOfflineEngine && typeof window.rapidOfflineEngine._generateUUID === 'function')
      ? window.rapidOfflineEngine._generateUUID()
      : ('rb-' + Date.now() + '-' + Math.random().toString(36).slice(2, 8));

    let payload = {
      _token: $('meta[name="csrf-token"]').attr('content'),
      client_uuid: clientUuid,
      customer_name: $('#custName').val().trim(),
      customer_phone: $('#custPhone').val().trim(),
      order_type: orderType,
      delivery_address: $('#rapidDeliveryAddress').val() ? $('#rapidDeliveryAddress').val().trim() : null,
      delivery_latitude: $('#rapid_delivery_lat').val() || null,
      delivery_longitude: $('#rapid_delivery_lng').val() || null,
      table_id: $('#tableIdSelect').val() || null,
      order_discount: parseFloat($('#txtOrderDiscount').val()) || 0,
      order_discount_type: $('#selOrderDiscountType').val() || 'FIXED',
      cash_amount: cash,
      upi_amount: upi,
      print_bill: $('#chkPrintBill').is(':checked') ? 1 : 0,
      items: items.map(function(i) {
        return {
          dish_id: i.dish_id || i.id,
          name: i.name,
          quantity: i.qty,
          price: i.base_price !== undefined ? i.base_price : i.price,
          discount_percentage: parseFloat(i.discount_percent) || 0,
          vat_rate: i.vat_rate || 0,
          bar_variation_id: i.bar_variation_id || null,
          bar_variation_name: i.bar_variation_name || null,
          bar_variation_ml: i.bar_variation_ml || null,
          is_bar: i.is_bar ? 1 : 0,
          is_raw_dish: i.is_raw_dish ? 1 : 0,
          weight_in_kg: i.weight_in_kg || null,
          weight_gram: i.weight_gram || null,
          per_kg_price: i.per_kg_price || null,
          addons: (i.addons || []).map(function(a) {
            return {
              id: a.id,
              name: a.name,
              price: a.price,
              qty: a.qty || a.quantity || 1,
              quantity: a.qty || a.quantity || 1
            };
          })
        };
      })
    };

    let selectedTableText = ($('#tableIdSelect option:selected').text() || '').trim();
    let offlineSummaryMeta = {
      customer_name: payload.customer_name || 'Walk-in Customer',
      customer_phone: payload.customer_phone || '',
      order_type: payload.order_type,
      table_name: payload.table_id ? selectedTableText : '',
      delivery_address: payload.delivery_address || '',
      item_count: payload.items.length,
      subtotal: parseFloat(($('#lblSubtotal').text() || '0').replace(/[^0-9.\-]/g, '')) || 0,
      discount: (parseFloat(($('#lblItemDiscounts').text() || '0').replace(/[^0-9.\-]/g, '')) || 0)
        + (parseFloat(($('#lblOrderDiscountAmount').text() || '0').replace(/[^0-9.\-]/g, '')) || 0),
      gst: parseFloat(($('#lblGst').text() || '0').replace(/[^0-9.\-]/g, '')) || 0,
      vat: parseFloat(($('#lblTotalVat').text() || '0').replace(/[^0-9.\-]/g, '')) || 0,
      round_off: parseFloat(($('#lblRoundOff').text() || '0').replace(/[^0-9.\-]/g, '')) || 0,
      grand_total: grandTotal,
      cash_amount: cash,
      upi_amount: upi
    };

    const offlineInvoiceBaseUrl = "{{ request()->is('admin/*') ? url('admin/rapid-bill/offline-invoice') : route('rapid.bill.offline_invoice') }}";

    function saveBillOfflineFallback() {
      if (!window.rapidOfflineEngine) {
        alert('Offline engine not initialized. Please check your internet connection.');
        btn.prop('disabled', false).html('<i class="fa-solid fa-bolt"></i> Place & Generate Bill');
        return;
      }

      window.rapidOfflineEngine.enqueueBill(payload, offlineSummaryMeta)
        .then(function(record) {
          const autoPrintFlag = payload.print_bill ? '1' : '0';
          window.location.href = offlineInvoiceBaseUrl
            + '?uuid=' + encodeURIComponent(record.client_uuid)
            + '&autoprint=' + autoPrintFlag;
        })
        .catch(function(err) {
          alert('Failed to save bill offline: ' + (err && err.message ? err.message : 'Storage error'));
          btn.prop('disabled', false).html('<i class="fa-solid fa-bolt"></i> Place & Generate Bill');
        });
    }

    // Immediate zero-latency offline path when browser or POS engine detects no internet
    if (navigator.onLine === false || (window.rapidOfflineEngine && !window.rapidOfflineEngine.isOnline)) {
      saveBillOfflineFallback();
      return;
    }

    $.ajax({
      url: "{{ route('rapid.bill.store') }}",
      type: "POST",
      timeout: 12000,
      contentType: "application/json",
      data: JSON.stringify(payload),
      dataType: "json",
      success: function(res) {
        if (res.success) {
          if (res.invoice_url) {
            window.location.href = res.invoice_url;
          } else {
            window.location.href = "{{ route('order.management.dashboard') }}";
          }
        } else {
          alert('Error: ' + (res.message || 'Failed to create rapid bill'));
          btn.prop('disabled', false).html('<i class="fa-solid fa-bolt"></i> Place & Generate Bill');
        }
      },
      error: function(xhr, textStatus) {
        // Automatic offline queue fallback on network disconnect / timeout / unreachable server
        if (xhr.status === 0 || textStatus === 'timeout' || navigator.onLine === false) {
          if (window.rapidOfflineEngine) {
            window.rapidOfflineEngine.isOnline = false;
            window.rapidOfflineEngine._emitStatus();
          }
          saveBillOfflineFallback();
          return;
        }
        let msg = 'Failed to generate rapid bill.';
        if (xhr.responseJSON && xhr.responseJSON.message) {
          msg = xhr.responseJSON.message;
        }
        alert(msg);
        btn.prop('disabled', false).html('<i class="fa-solid fa-bolt"></i> Place & Generate Bill');
      }
    });
  });

  // Rapid Sidebar Toggle Handler (delegates to standard pcoded sidebar handlers)
  $(document).on('click', '#rapidSidebarToggle', function(e) {
    e.preventDefault();
    if (window.innerWidth <= 1024) {
      let mobBtn = document.querySelector('#mobile-collapse');
      if (mobBtn) {
        mobBtn.click();
      } else {
        document.querySelector('.pc-sidebar')?.classList.toggle('mob-sidebar-active');
      }
    } else {
      let deskBtn = document.querySelector('#sidebar-hide');
      if (deskBtn) {
        deskBtn.click();
      } else {
        document.querySelector('.pc-sidebar')?.classList.toggle('pc-sidebar-hide');
      }
    }
  });

  $(document).on('keydown', function(e) {
    if (e.key === 'Escape') {
      $('.pc-sidebar').removeClass('mob-sidebar-active');
      $('.pc-menu-overlay').remove();
    }
  });

  $(document).on('click', '.pc-sidebar a', function() {
    if (window.innerWidth <= 1024 && !$(this).parent().hasClass('pc-hasmenu')) {
      $('.pc-sidebar').removeClass('mob-sidebar-active');
      $('.pc-menu-overlay').remove();
    }
  });

});
</script>

<!-- Google Maps & Leaflet SDKs (loaded only when online so offline POS never blocks or errors) -->
<script>
(function() {
  if (navigator.onLine === false) return;
  var gm = document.createElement('script');
  gm.src = 'https://maps.googleapis.com/maps/api/js?key=AIzaSyBZjbObdj2LqX-_hIE6Y6NJB5e5CBD-e8w&libraries=places';
  gm.async = true;
  document.head.appendChild(gm);

  var lf = document.createElement('script');
  lf.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
  lf.async = true;
  document.head.appendChild(lf);
})();
</script>

<script>
let rapidCurrentLat = parseFloat("{{ $restaurant->latitude ?? 22.5726 }}") || 22.5726;
let rapidCurrentLng = parseFloat("{{ $restaurant->longitude ?? 88.3639 }}") || 88.3639;
let rapidGoogleMap = null;
let rapidGoogleMarker = null;
let rapidGoogleGeocoder = null;
let rapidGoogleAutocomplete = null;
let rapidLeafletMap = null;
let rapidLeafletMarker = null;
let rapidActiveMapType = null;

function initRapidDeliveryMap() {
  let mapEl = document.getElementById('rapidDeliveryMap');
  if (!mapEl) return;

  if (window.google && window.google.maps && typeof google.maps.Map === 'function') {
    setupRapidGoogleMap();
  } else {
    setupRapidLeafletMap();
  }
}

function setupRapidGoogleMap() {
  let mapEl = document.getElementById('rapidDeliveryMap');
  if (!mapEl) return;
  rapidActiveMapType = 'google';

  let initialPos = { lat: rapidCurrentLat, lng: rapidCurrentLng };

  if (!rapidGoogleMap) {
    try {
      rapidGoogleGeocoder = new google.maps.Geocoder();
      rapidGoogleMap = new google.maps.Map(mapEl, {
        center: initialPos,
        zoom: 16,
        mapTypeControl: false,
        streetViewControl: false,
        fullscreenControl: false
      });

      rapidGoogleMarker = new google.maps.Marker({
        position: initialPos,
        map: rapidGoogleMap,
        draggable: true,
        title: "Delivery Pin"
      });

      updateRapidCoords(rapidCurrentLat, rapidCurrentLng, false);

      // Drag listener: updates coordinates and reverse geocodes address
      rapidGoogleMarker.addListener('dragend', function(e) {
        rapidCurrentLat = e.latLng.lat();
        rapidCurrentLng = e.latLng.lng();
        updateRapidCoords(rapidCurrentLat, rapidCurrentLng, true);
      });

      // Click listener: moves pin and reverse geocodes
      rapidGoogleMap.addListener('click', function(e) {
        rapidCurrentLat = e.latLng.lat();
        rapidCurrentLng = e.latLng.lng();
        rapidGoogleMarker.setPosition(e.latLng);
        updateRapidCoords(rapidCurrentLat, rapidCurrentLng, true);
      });

      // Google Places Autocomplete
      let inputEl = document.getElementById('rapidDeliveryAddress');
      if (inputEl) {
        rapidGoogleAutocomplete = new google.maps.places.Autocomplete(inputEl);
        rapidGoogleAutocomplete.bindTo('bounds', rapidGoogleMap);
        rapidGoogleAutocomplete.addListener('place_changed', function() {
          let place = rapidGoogleAutocomplete.getPlace();
          if (place && place.geometry && place.geometry.location) {
            rapidCurrentLat = place.geometry.location.lat();
            rapidCurrentLng = place.geometry.location.lng();
            rapidGoogleMap.setCenter(place.geometry.location);
            rapidGoogleMap.setZoom(17);
            rapidGoogleMarker.setPosition(place.geometry.location);
            updateRapidCoords(rapidCurrentLat, rapidCurrentLng, false);
          } else {
            geocodeRapidAddress();
          }
        });
      }
    } catch(err) {
      console.warn("Google Maps init error, falling back to Leaflet:", err);
      setupRapidLeafletMap();
      return;
    }
  }

  setTimeout(function() {
    if (rapidGoogleMap) {
      google.maps.event.trigger(rapidGoogleMap, 'resize');
      rapidGoogleMap.setCenter({ lat: rapidCurrentLat, lng: rapidCurrentLng });
    }
  }, 120);
}

function setupRapidLeafletMap() {
  let mapEl = document.getElementById('rapidDeliveryMap');
  if (!mapEl) return;
  if (typeof L === 'undefined') {
    mapEl.innerHTML = '<div class="d-flex align-items-center justify-content-center h-100 text-muted small px-3 text-center">Map unavailable while offline — you can still type the delivery address manually.</div>';
    return;
  }
  rapidActiveMapType = 'leaflet';

  let pinIcon = L.divIcon({
    className: 'custom-map-pin',
    html: '<div style="color: #ef4444; font-size: 28px; line-height: 1; filter: drop-shadow(0 2px 4px rgba(0,0,0,0.4));"><i class="fa-solid fa-location-dot"></i></div>',
    iconSize: [28, 28],
    iconAnchor: [14, 28],
    popupAnchor: [0, -28]
  });

  if (!rapidLeafletMap) {
    rapidLeafletMap = L.map('rapidDeliveryMap').setView([rapidCurrentLat, rapidCurrentLng], 15);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '&copy; OpenStreetMap contributors',
      maxZoom: 19
    }).addTo(rapidLeafletMap);

    rapidLeafletMarker = L.marker([rapidCurrentLat, rapidCurrentLng], {
      draggable: true,
      icon: pinIcon
    }).addTo(rapidLeafletMap);

    updateRapidCoords(rapidCurrentLat, rapidCurrentLng, false);

    rapidLeafletMarker.on('dragend', function() {
      let pos = rapidLeafletMarker.getLatLng();
      rapidCurrentLat = pos.lat;
      rapidCurrentLng = pos.lng;
      updateRapidCoords(rapidCurrentLat, rapidCurrentLng, true);
    });

    rapidLeafletMap.on('click', function(e) {
      rapidCurrentLat = e.latlng.lat;
      rapidCurrentLng = e.latlng.lng;
      rapidLeafletMarker.setLatLng(e.latlng);
      updateRapidCoords(rapidCurrentLat, rapidCurrentLng, true);
    });
  }

  setTimeout(function() {
    if (rapidLeafletMap) {
      rapidLeafletMap.invalidateSize();
      rapidLeafletMap.setView([rapidCurrentLat, rapidCurrentLng], 15);
    }
  }, 120);
}

function geocodeRapidAddress(query) {
  query = (query || $('#rapidDeliveryAddress').val() || '').trim();
  if (!query || query.length < 2) return;

  let $btn = $('#btnSearchRapidAddress');
  let origBtn = $btn.html();
  $btn.html('<i class="fa-solid fa-spinner fa-spin"></i>').prop('disabled', true);

  function applyPos(lat, lng, formattedAddr) {
    rapidCurrentLat = parseFloat(lat);
    rapidCurrentLng = parseFloat(lng);

    if (rapidActiveMapType === 'google' && rapidGoogleMap && rapidGoogleMarker) {
      let latLng = new google.maps.LatLng(rapidCurrentLat, rapidCurrentLng);
      rapidGoogleMap.setCenter(latLng);
      rapidGoogleMap.setZoom(17);
      rapidGoogleMarker.setPosition(latLng);
    } else if (rapidLeafletMap && rapidLeafletMarker) {
      rapidLeafletMap.setView([rapidCurrentLat, rapidCurrentLng], 17);
      rapidLeafletMarker.setLatLng([rapidCurrentLat, rapidCurrentLng]);
    }

    $('#rapid_delivery_lat').val(rapidCurrentLat.toFixed(6));
    $('#rapid_delivery_lng').val(rapidCurrentLng.toFixed(6));
    if (formattedAddr) {
      $('#rapidDeliveryAddress').val(formattedAddr);
    }
    $btn.html(origBtn).prop('disabled', false);
  }

  if (rapidGoogleGeocoder && window.google) {
    rapidGoogleGeocoder.geocode({ address: query }, function(results, status) {
      if (status === 'OK' && results[0] && results[0].geometry) {
        let loc = results[0].geometry.location;
        applyPos(loc.lat(), loc.lng(), results[0].formatted_address);
      } else {
        searchNominatim(query, function(lat, lng, displayName) {
          if (lat && lng) {
            applyPos(lat, lng, displayName);
          } else {
            $btn.html(origBtn).prop('disabled', false);
            alert('Location could not be found. Please check spelling or drag the map pin.');
          }
        });
      }
    });
  } else {
    searchNominatim(query, function(lat, lng, displayName) {
      if (lat && lng) {
        applyPos(lat, lng, displayName);
      } else {
        $btn.html(origBtn).prop('disabled', false);
        alert('Location could not be found. Please check spelling or drag the map pin.');
      }
    });
  }
}

function updateRapidCoords(lat, lng, reverse) {
  $('#rapid_delivery_lat').val(parseFloat(lat).toFixed(6));
  $('#rapid_delivery_lng').val(parseFloat(lng).toFixed(6));
  if (reverse) {
    if (rapidGoogleGeocoder && window.google) {
      rapidGoogleGeocoder.geocode({ location: { lat: parseFloat(lat), lng: parseFloat(lng) } }, function(results, status) {
        if (status === 'OK' && results[0]) {
          $('#rapidDeliveryAddress').val(results[0].formatted_address);
        } else {
          reverseGeocodeNominatim(lat, lng, function(addr) {
            if (addr && !$('#rapidDeliveryAddress').is(':focus')) {
              $('#rapidDeliveryAddress').val(addr);
            }
          });
        }
      });
    } else {
      reverseGeocodeNominatim(lat, lng, function(addr) {
        if (addr && !$('#rapidDeliveryAddress').is(':focus')) {
          $('#rapidDeliveryAddress').val(addr);
        }
      });
    }
  }
}

function searchNominatim(query, cb) {
  $.ajax({
    url: 'https://nominatim.openstreetmap.org/search',
    data: { format: 'json', limit: 1, q: query },
    dataType: 'json',
    timeout: 8000
  }).done(function(data) {
    if (data && data.length > 0) {
      cb(data[0].lat, data[0].lon, data[0].display_name);
    } else {
      cb(null, null, null);
    }
  }).fail(function() {
    cb(null, null, null);
  });
}

function reverseGeocodeNominatim(lat, lng, cb) {
  $.ajax({
    url: 'https://nominatim.openstreetmap.org/reverse',
    data: { format: 'json', lat: lat, lon: lng },
    dataType: 'json',
    timeout: 8000
  }).done(function(data) {
    if (data && data.display_name) {
      cb(data.display_name);
    } else {
      cb(null);
    }
  }).fail(function() {
    cb(null);
  });
}

// Enter key in address input -> geocode immediately
$(document).on('keydown', '#rapidDeliveryAddress', function(e) {
  if (e.key === 'Enter') {
    e.preventDefault();
    e.stopPropagation();
    geocodeRapidAddress();
  }
});

// Search button click
$(document).on('click', '#btnSearchRapidAddress', function(e) {
  e.preventDefault();
  geocodeRapidAddress();
});

// Change event fallback
$(document).on('change', '#rapidDeliveryAddress', function() {
  if (!$('#rapid_delivery_lat').val() || !$('#rapid_delivery_lng').val()) {
    geocodeRapidAddress();
  }
});

// GPS Locate Me
$(document).on('click', '#btnDetectRapidGps', function(e) {
  e.preventDefault();
  if (!navigator.geolocation) {
    alert('Geolocation not supported by browser.');
    return;
  }
  let $b = $(this);
  let orig = $b.html();
  $b.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i>');
  navigator.geolocation.getCurrentPosition(function(pos) {
    let lat = pos.coords.latitude;
    let lng = pos.coords.longitude;
    rapidCurrentLat = lat;
    rapidCurrentLng = lng;
    if (rapidActiveMapType === 'google' && rapidGoogleMap && rapidGoogleMarker) {
      let latLng = new google.maps.LatLng(lat, lng);
      rapidGoogleMap.setCenter(latLng);
      rapidGoogleMap.setZoom(17);
      rapidGoogleMarker.setPosition(latLng);
      updateRapidCoords(lat, lng, true);
    } else if (rapidLeafletMap && rapidLeafletMarker) {
      rapidLeafletMap.setView([lat, lng], 17);
      rapidLeafletMarker.setLatLng([lat, lng]);
      updateRapidCoords(lat, lng, true);
    }
    $b.prop('disabled', false).html(orig);
  }, function(err) {
    $b.prop('disabled', false).html(orig);
    alert('GPS Error: ' + err.message);
  }, { enableHighAccuracy: true, timeout: 8000 });
});

// Fallback if Google Maps fails auth
window.gm_authFailure = function() {
  console.warn("Google Maps auth error. Switching to Leaflet map fallback.");
  setupRapidLeafletMap();
};
</script>

@include('includes.script')

<!-- Offline Toast Host -->
<div class="rapid-offline-toast-host" id="rapidOfflineToastHost"></div>

<!-- Offline Bills & Scalable Batch Sync Queue Modal -->
<div class="modal fade" id="rapidOfflineQueueModal" tabindex="-1" aria-labelledby="rapidOfflineQueueModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="rapidOfflineQueueModalLabel">
          <i class="fa-solid fa-cloud-arrow-up text-primary me-2"></i>
          Offline Rapid Bills &amp; Batch Sync Queue
        </h5>
        <button type="button" class="btn-close-custom" data-bs-dismiss="modal" aria-label="Close">
          <i class="fa-solid fa-xmark"></i>
        </button>
      </div>
      <div class="modal-body">
        <!-- Live Sync Stats -->
        <div class="row g-2 mb-3">
          <div class="col-4">
            <div class="p-3 rounded-3 text-center" style="background:#fffbeb; border:1px solid #fde68a;">
              <div class="small text-muted fw-bold text-uppercase">Pending</div>
              <div class="fs-4 fw-bold text-warning" id="queueStatPending">0</div>
            </div>
          </div>
          <div class="col-4">
            <div class="p-3 rounded-3 text-center" style="background:#ecfdf5; border:1px solid #a7f3d0;">
              <div class="small text-muted fw-bold text-uppercase">Synced</div>
              <div class="fs-4 fw-bold text-success" id="queueStatSynced">0</div>
            </div>
          </div>
          <div class="col-4">
            <div class="p-3 rounded-3 text-center" style="background:#fef2f2; border:1px solid #fecaca;">
              <div class="small text-muted fw-bold text-uppercase">Failed</div>
              <div class="fs-4 fw-bold text-danger" id="queueStatFailed">0</div>
            </div>
          </div>
        </div>

        <!-- Batch Sync Progress Bar inside Modal -->
        <div id="modalSyncProgressBox" class="alert alert-info py-2 px-3 mb-3" style="display:none; border-radius:10px; font-size:0.84rem;">
          <div class="d-flex justify-content-between align-items-center mb-1">
            <strong id="modalSyncProgressText">Syncing batch...</strong>
            <span id="modalSyncProgressPct">0%</span>
          </div>
          <div class="progress" style="height: 8px; border-radius: 99px;">
            <div class="progress-bar progress-bar-striped progress-bar-animated" id="modalSyncProgressBar" style="width: 0%;"></div>
          </div>
        </div>

        <!-- Action Toolbar -->
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
          <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-sm btn-primary fw-bold px-3" id="btnModalSyncNow" style="border-radius:10px;">
              <i class="fa-solid fa-rotate me-1"></i> Sync All Batches Now
            </button>
            <button type="button" class="btn btn-sm btn-outline-warning fw-bold px-3" id="btnModalRetryFailed" style="border-radius:10px; display:none;">
              <i class="fa-solid fa-arrows-rotate me-1"></i> Retry Failed
            </button>
          </div>
          <button type="button" class="btn btn-sm btn-outline-secondary fw-bold px-3" id="btnModalClearSynced" style="border-radius:10px; display:none;">
            <i class="fa-solid fa-broom me-1"></i> Clear Synced History
          </button>
        </div>

        <!-- Queue Table -->
        <div class="table-responsive" style="max-height: 360px; overflow-y: auto; border: 1px solid #e2e8f0; border-radius: 12px;">
          <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.83rem;">
            <thead class="table-light" style="position: sticky; top: 0; z-index: 2;">
              <tr>
                <th>Receipt #</th>
                <th>Customer / Type</th>
                <th class="text-end">Total</th>
                <th class="text-center">Status</th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody id="offlineQueueTableBody">
              <tr>
                <td colspan="5" class="text-center py-4 text-muted">
                  <i class="fa-solid fa-circle-check text-success me-1"></i> No offline bills in queue.
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="small text-muted mt-2">
          <i class="fa-solid fa-shield-halved text-primary me-1"></i>
          Bills are saved safely in browser IndexedDB and uploaded in scalable batches of <strong>10 bills per request</strong> with duplicate protection (<code>client_uuid</code>).
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Offline Rapid Billing & Batch Sync Engine -->
<script>window.RAPID_CURRENCY_SYMBOL = @json(restaurant_currency_symbol($restaurant ?? null));</script>
<script src="{{ asset('js/rapid-bill-offline.js') }}?v=8"></script>
<script>
function showRapidOfflineToast(message, type) {
  const host = document.getElementById('rapidOfflineToastHost');
  if (!host) return;
  const el = document.createElement('div');
  const t = type || 'info';
  const icon = t === 'success' ? 'fa-circle-check text-success'
    : (t === 'warning' ? 'fa-triangle-exclamation text-warning'
    : (t === 'danger' ? 'fa-circle-xmark text-danger' : 'fa-cloud-arrow-up text-info'));
  el.className = 'rapid-offline-toast toast-' + t;
  el.innerHTML = '<i class="fa-solid ' + icon + '"></i><span>' + String(message).replace(/</g, '&lt;') + '</span>';
  host.appendChild(el);
  setTimeout(function() {
    el.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
    el.style.opacity = '0';
    el.style.transform = 'translateY(8px)';
    setTimeout(function() { el.remove(); }, 320);
  }, 4500);
}

(function() {
  let latestQueueCounts = { pending: 0, synced: 0, failed: 0, total: 0 };
  let latestQueueRecords = [];
  let latestNetState = { isOnline: navigator.onLine !== false, isSyncing: false, sessionExpired: false, progress: { current: 0, total: 0, batch: 0, totalBatches: 0 } };

  function escapeHtml(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function refreshOfflineUi() {
    const pill = document.getElementById('rapidNetStatusPill');
    const pillText = document.getElementById('rapidNetStatusText');
    const badge = document.getElementById('offlinePendingBadge');
    const qBtn = document.getElementById('btnOpenOfflineQueue');
    const banner = document.getElementById('rapidOfflineBanner');
    const bannerIcon = document.getElementById('rapidOfflineBannerIcon');
    const bannerText = document.getElementById('rapidOfflineBannerText');
    const progWrap = document.getElementById('rapidSyncProgressWrap');
    const progBar = document.getElementById('rapidSyncProgressBar');
    const btnBannerSync = document.getElementById('btnBannerSyncNow');

    const pendingPlusFailed = (latestQueueCounts.pending || 0) + (latestQueueCounts.failed || 0);
    if (badge && qBtn) {
      if (pendingPlusFailed > 0) {
        badge.textContent = String(pendingPlusFailed);
        badge.style.display = 'inline-block';
        qBtn.classList.add('has-pending');
      } else {
        badge.style.display = 'none';
        qBtn.classList.remove('has-pending');
      }
    }

    if (pill && pillText) {
      pill.classList.remove('is-offline', 'is-syncing');
      if (latestNetState.isSyncing) {
        pill.classList.add('is-syncing');
        const p = latestNetState.progress || {};
        pillText.textContent = 'Syncing ' + (p.current || 0) + '/' + (p.total || 0);
      } else if (!latestNetState.isOnline) {
        pill.classList.add('is-offline');
        pillText.textContent = 'Offline Mode';
      } else {
        pillText.textContent = 'Online';
      }
    }

    if (banner && bannerText) {
      banner.classList.remove('mode-offline', 'mode-syncing', 'mode-warning');
      if (latestNetState.isSyncing) {
        const p = latestNetState.progress || {};
        const pct = p.total > 0 ? Math.min(100, Math.round((p.current / p.total) * 100)) : 10;
        banner.style.display = 'flex';
        banner.classList.add('mode-syncing');
        if (bannerIcon) bannerIcon.className = 'fa-solid fa-rotate fa-spin';
        bannerText.textContent = 'Syncing batch ' + (p.batch || 1) + ' of ' + (p.totalBatches || 1) + ' (' + (p.current || 0) + '/' + (p.total || 0) + ' bills)...';
        if (progWrap) progWrap.style.display = 'block';
        if (progBar) progBar.style.width = pct + '%';
        if (btnBannerSync) btnBannerSync.style.display = 'none';
      } else if (latestNetState.sessionExpired && latestQueueCounts.pending > 0) {
        banner.style.display = 'flex';
        banner.classList.add('mode-warning');
        if (bannerIcon) bannerIcon.className = 'fa-solid fa-lock';
        bannerText.textContent = 'Session expired. ' + latestQueueCounts.pending + ' offline bill(s) are safely stored locally — please sign in again to resume auto-sync.';
        if (progWrap) progWrap.style.display = 'none';
        if (btnBannerSync) btnBannerSync.style.display = 'none';
      } else if (!latestNetState.isOnline) {
        banner.style.display = 'flex';
        banner.classList.add('mode-offline');
        if (bannerIcon) bannerIcon.className = 'fa-solid fa-wifi';
        bannerText.textContent = 'Offline Mode — You can keep billing! ' + latestQueueCounts.pending + ' bill(s) queued locally for automatic batch sync.';
        if (progWrap) progWrap.style.display = 'none';
        if (btnBannerSync) btnBannerSync.style.display = 'none';
      } else if (latestQueueCounts.pending > 0 || latestQueueCounts.failed > 0) {
        banner.style.display = 'flex';
        banner.classList.add(latestQueueCounts.failed > 0 ? 'mode-warning' : 'mode-offline');
        if (bannerIcon) bannerIcon.className = 'fa-solid fa-cloud-arrow-up';
        bannerText.textContent = latestQueueCounts.pending + ' pending, ' + latestQueueCounts.failed + ' failed offline bill(s) ready to sync.';
        if (progWrap) progWrap.style.display = 'none';
        if (btnBannerSync) btnBannerSync.style.display = 'inline-block';
      } else {
        banner.style.display = 'none';
      }
    }

    // Modal stats & progress
    const stP = document.getElementById('queueStatPending');
    const stS = document.getElementById('queueStatSynced');
    const stF = document.getElementById('queueStatFailed');
    if (stP) stP.textContent = String(latestQueueCounts.pending || 0);
    if (stS) stS.textContent = String(latestQueueCounts.synced || 0);
    if (stF) stF.textContent = String(latestQueueCounts.failed || 0);

    const btnRetry = document.getElementById('btnModalRetryFailed');
    const btnClear = document.getElementById('btnModalClearSynced');
    const btnSync = document.getElementById('btnModalSyncNow');
    if (btnRetry) btnRetry.style.display = (latestQueueCounts.failed > 0) ? 'inline-block' : 'none';
    if (btnClear) btnClear.style.display = (latestQueueCounts.synced > 0) ? 'inline-block' : 'none';
    if (btnSync) btnSync.disabled = latestNetState.isSyncing || latestQueueCounts.pending === 0;

    const mProgBox = document.getElementById('modalSyncProgressBox');
    if (mProgBox) {
      if (latestNetState.isSyncing) {
        const p = latestNetState.progress || {};
        const pct = p.total > 0 ? Math.min(100, Math.round((p.current / p.total) * 100)) : 10;
        mProgBox.style.display = 'block';
        document.getElementById('modalSyncProgressText').textContent = 'Syncing Batch ' + (p.batch || 1) + '/' + (p.totalBatches || 1) + ' (' + (p.current || 0) + '/' + (p.total || 0) + ' bills)';
        document.getElementById('modalSyncProgressPct').textContent = pct + '%';
        document.getElementById('modalSyncProgressBar').style.width = pct + '%';
      } else {
        mProgBox.style.display = 'none';
      }
    }

    renderOfflineQueueTable();
  }

  function renderOfflineQueueTable() {
    const tbody = document.getElementById('offlineQueueTableBody');
    if (!tbody) return;

    if (!latestQueueRecords || latestQueueRecords.length === 0) {
      tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-muted"><i class="fa-solid fa-circle-check text-success me-1"></i> No offline bills in queue.</td></tr>';
      return;
    }

    tbody.innerHTML = latestQueueRecords.map(function(rec) {
      const s = rec.summary || {};
      const timeStr = new Date(rec.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
      const statusBadge = rec.status === 'synced'
        ? '<span class="badge bg-success-subtle text-success border border-success-subtle"><i class="fa-solid fa-check me-1"></i>Synced</span>'
        : (rec.status === 'failed'
          ? '<span class="badge bg-danger-subtle text-danger border border-danger-subtle" title="' + escapeHtml(rec.last_error || '') + '"><i class="fa-solid fa-triangle-exclamation me-1"></i>Failed</span>'
          : '<span class="badge bg-warning-subtle text-warning border border-warning-subtle"><i class="fa-solid fa-clock me-1"></i>Pending</span>');

      const orderRef = rec.server_order_no
        ? '<div class="fw-bold text-success">' + escapeHtml(rec.server_order_no) + '</div><div class="text-muted" style="font-size:0.72rem;">' + escapeHtml(rec.offline_order_no) + ' • ' + timeStr + '</div>'
        : '<div class="fw-bold text-dark">' + escapeHtml(rec.offline_order_no) + '</div><div class="text-muted" style="font-size:0.72rem;">' + timeStr + '</div>';

      const errLine = (rec.status === 'failed' && rec.last_error)
        ? '<div class="text-danger" style="font-size:0.72rem; max-width:200px;">' + escapeHtml(rec.last_error) + '</div>'
        : '';

      const offlineInvLink = "{{ request()->is('admin/*') ? url('admin/rapid-bill/offline-invoice') : route('rapid.bill.offline_invoice') }}?uuid=" + encodeURIComponent(rec.client_uuid);
      const invoiceBtn = rec.invoice_url && latestNetState.isOnline
        ? '<a href="' + escapeHtml(rec.invoice_url) + '" target="_blank" class="btn btn-xs btn-outline-success py-0 px-2" title="Open Synced Server Invoice" style="font-size:0.72rem;"><i class="fa-solid fa-file-invoice"></i></a> '
        : '<a href="' + escapeHtml(offlineInvLink) + '" class="btn btn-xs btn-outline-dark py-0 px-2" title="Open Offline Invoice" style="font-size:0.72rem;"><i class="fa-solid fa-file-invoice"></i></a> ';

      const deleteBtn = rec.status === 'failed'
        ? ' <button type="button" class="btn btn-xs btn-outline-danger py-0 px-2 btn-del-offline-rec" data-uuid="' + escapeHtml(rec.client_uuid) + '" title="Remove Failed Bill" style="font-size:0.72rem;"><i class="fa-solid fa-trash"></i></button>'
        : '';

      return '<tr>'
        + '<td>' + orderRef + '</td>'
        + '<td><div class="fw-semibold">' + escapeHtml(s.customer_name || 'Walk-in') + '</div>'
        + '<div class="text-muted" style="font-size:0.72rem;">' + escapeHtml(String(s.order_type || 'TAKEAWAY').toUpperCase()) + ' • ' + (s.item_count || 0) + ' item(s)</div>' + errLine + '</td>'
        + '<td class="text-end fw-bold">' + escapeHtml(window.RAPID_CURRENCY_SYMBOL || '{{ restaurant_currency_symbol($restaurant ?? null) }}') + Number(s.grand_total || 0).toFixed(2) + '</td>'
        + '<td class="text-center">' + statusBadge + '</td>'
        + '<td class="text-end text-nowrap">'
        + invoiceBtn
        + '<button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 btn-reprint-offline-rec" data-uuid="' + escapeHtml(rec.client_uuid) + '" title="Print Offline Thermal Receipt" style="font-size:0.72rem;"><i class="fa-solid fa-print"></i></button>'
        + deleteBtn
        + '</td></tr>';
    }).join('');
  }

  function bootRapidOfflineEngine() {
    if (window.rapidOfflineEngine || typeof window.RapidOfflineEngine !== 'function') return;

    window.rapidOfflineEngine = new window.RapidOfflineEngine({
      restaurantId: {{ (int) ($restaurant->id ?? auth()->user()->restaurant_id ?? 0) }},
      restaurantName: @json($restaurant->name ?? 'Restaurant POS'),
      restaurantAddress: @json($restaurant->address ?? ''),
      restaurantPhone: @json($restaurant->phone_number ?? $restaurant->phone ?? ''),
      restaurantGstin: @json((!empty($restaurantGstin) && (!isset($restaurant) || $restaurant->shouldShowGstinOnBill())) ? $restaurantGstin : ''),
      restaurantVatin: @json($restaurant->vatin ?? ''),
      restaurantUpiId: @json($restaurant->upi_id ?? ''),
      restaurantQrUrl: @json(!empty($restaurant->qr_code_image) ? asset('storage/restaurant/' . $restaurant->qr_code_image) : ''),
      currencySymbol: @json(restaurant_currency_symbol($restaurant ?? null)),
      isGstEnabled: {{ $isGstEnabled ? 'true' : 'false' }},
      gstPercentage: {{ floatval($gstPercentage ?? 0) }},
      thermalPrintSize: @json($restaurant->thermal_print_size ?? '80mm'),
      pingUrl: "{{ route('rapid.bill.ping') }}",
      syncBatchUrl: "{{ route('rapid.bill.sync_batch') }}",
      swUrl: "{{ asset('rapid-pos-sw.js') }}",
      swScope: "{{ request()->is('admin/*') ? (parse_url(url('admin/rapid-bill'), PHP_URL_PATH) ?: '/admin/rapid-bill') : (parse_url(route('rapid.bill'), PHP_URL_PATH) ?: '/rapid-bill') }}",
      extraWarmUrls: ["{{ request()->is('admin/*') ? url('admin/rapid-bill/offline-invoice') : route('rapid.bill.offline_invoice') }}"],
      onStatusChange: function(state) {
        latestNetState = state;
        refreshOfflineUi();
      },
      onQueueUpdate: function(counts, records) {
        latestQueueCounts = counts;
        latestQueueRecords = records;
        refreshOfflineUi();
      },
      onToast: function(msg, type) {
        showRapidOfflineToast(msg, type);
      }
    });

    window.rapidOfflineEngine.init().catch(function(err) {
      console.warn('[RapidOffline] Init error:', err);
    });

    var btnOpenQueue = document.getElementById('btnOpenOfflineQueue');
    if (btnOpenQueue) {
      btnOpenQueue.addEventListener('click', function() {
        var modalEl = document.getElementById('rapidOfflineQueueModal');
        if (modalEl && window.bootstrap) {
          bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
      });
    }

    ['btnBannerSyncNow', 'btnModalSyncNow'].forEach(function(id) {
      var el = document.getElementById(id);
      if (el) {
        el.addEventListener('click', function() {
          if (window.rapidOfflineEngine) {
            window.rapidOfflineEngine.syncPendingBatches(true);
          }
        });
      }
    });

    var btnRetry = document.getElementById('btnModalRetryFailed');
    if (btnRetry) {
      btnRetry.addEventListener('click', function() {
        if (window.rapidOfflineEngine) {
          window.rapidOfflineEngine.retryFailedBills();
        }
      });
    }

    var btnClear = document.getElementById('btnModalClearSynced');
    if (btnClear) {
      btnClear.addEventListener('click', function() {
        if (window.rapidOfflineEngine) {
          window.rapidOfflineEngine.clearSyncedHistory().then(function(count) {
            showRapidOfflineToast('Cleared ' + count + ' synced bill(s) from local history.', 'info');
          });
        }
      });
    }

    document.addEventListener('click', function(e) {
      var reprintBtn = e.target && e.target.closest ? e.target.closest('.btn-reprint-offline-rec') : null;
      if (reprintBtn) {
        var uuid = reprintBtn.getAttribute('data-uuid');
        var rec = latestQueueRecords.find(function(r) { return r.client_uuid === uuid; });
        if (rec && window.rapidOfflineEngine) {
          window.rapidOfflineEngine.printOfflineReceipt(rec);
        }
        return;
      }

      var delBtn = e.target && e.target.closest ? e.target.closest('.btn-del-offline-rec') : null;
      if (delBtn) {
        var delUuid = delBtn.getAttribute('data-uuid');
        if (confirm('Remove this failed bill from local offline queue?')) {
          window.rapidOfflineEngine.deleteRecord(delUuid);
        }
      }
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootRapidOfflineEngine);
  } else {
    bootRapidOfflineEngine();
  }
})();
</script>

</body>
</html>
