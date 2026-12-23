<!DOCTYPE html><html lang="en"><head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Bill&amp;Bite — Top Square Navigation Dashboard</title>
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <script id="tailwind-config">/** @type {import('tailwindcss').Config} */
globalThis.tailwind = globalThis.tailwind || {};
globalThis.tailwind.config = {
  darkMode: 'class',
  theme: {
    extend: {
      colors: {
        'brand-orange': '#EA580C',
        'brand-indigo': '#4F46E5',
        'success': '#0D6E48',
        'on-success': '#FFFFFF',
        'success-container': '#D1FAE5',
        'on-success-container': '#064E3B',
        'warning': '#92400E',
        'on-warning': '#FFFFFF',
        'warning-container': '#FEF3C7',
        'on-warning-container': '#78350F',
        'light-primary': '#3525CD',
        'light-on-primary': '#FFFFFF',
        'light-primary-container': '#4F46E5',
        'light-on-primary-container': '#FFFFFF',
        'light-secondary': '#C2410C',
        'light-on-secondary': '#FFFFFF',
        'light-secondary-container': '#FFEDD5',
        'light-on-secondary-container': '#7C2D12',
        'light-tertiary': '#0F766E',
        'light-on-tertiary': '#FFFFFF',
        'light-tertiary-container': '#CCFBF1',
        'light-on-tertiary-container': '#134E4A',
        'light-error': '#BA1A1A',
        'light-on-error': '#FFFFFF',
        'light-error-container': '#FFDAD6',
        'light-on-error-container': '#93000A',
        'light-background': '#F8FAFC',
        'light-on-background': '#0F172A',
        'light-surface': '#F8FAFC',
        'light-surface-dim': '#E2E8F0',
        'light-surface-bright': '#FFFFFF',
        'light-surface-container-lowest': '#FFFFFF',
        'light-surface-container-low': '#F1F5F9',
        'light-surface-container': '#E2E8F0',
        'light-surface-container-high': '#CBD5E1',
        'light-surface-container-highest': '#94A3B8',
        'light-on-surface': '#0F172A',
        'light-surface-variant': '#EEF2FF',
        'light-on-surface-variant': '#475569',
        'light-outline': '#64748B',
        'light-outline-variant': '#CBD5E1',
        'light-inverse-surface': '#0F172A',
        'light-inverse-on-surface': '#F8FAFC',
        'light-inverse-primary': '#C7D2FE',
        'dark-primary': '#C3C0FF',
        'dark-on-primary': '#1D00A5',
        'dark-primary-container': '#4F46E5',
        'dark-on-primary-container': '#FFFFFF',
        'dark-secondary': '#FFB599',
        'dark-on-secondary': '#5A1C00',
        'dark-secondary-container': '#EA580C',
        'dark-on-secondary-container': '#212121',
        'dark-tertiary': '#99F6E4',
        'dark-on-tertiary': '#134E4A',
        'dark-tertiary-container': '#0F766E',
        'dark-on-tertiary-container': '#FFFFFF',
        'dark-error': '#FFB4AB',
        'dark-on-error': '#690005',
        'dark-error-container': '#93000A',
        'dark-on-error-container': '#FFDAD6',
        'dark-background': '#0F172A',
        'dark-on-background': '#F8FAFC',
        'dark-surface': '#0F172A',
        'dark-surface-dim': '#0F172A',
        'dark-surface-bright': '#1E293B',
        'dark-surface-container-lowest': '#020617',
        'dark-surface-container-low': '#1E293B',
        'dark-surface-container': '#334155',
        'dark-surface-container-high': '#475569',
        'dark-surface-container-highest': '#64748B',
        'dark-on-surface': '#F8FAFC',
        'dark-surface-variant': '#334155',
        'dark-on-surface-variant': '#CBD5E1',
        'dark-outline': '#94A3B8',
        'dark-outline-variant': '#334155',
        'dark-inverse-surface': '#F8FAFC',
        'dark-inverse-on-surface': '#0F172A',
        'dark-inverse-primary': '#4F46E5',
      },
      borderRadius: {
        'sm': '4px',
        'DEFAULT': '8px',
        'md': '12px',
        'lg': '16px',
        'full': '9999px',
      },
      spacing: {
        'gutter-xs': '4px',
        'gutter-sm': '8px',
        'gutter-md': '16px',
        'gutter-lg': '24px',
        'gutter-xl': '32px',
        'section': '24px',
        'page-margin': '24px',
      },
      fontFamily: {
        'display': ['"Plus Jakarta Sans"', 'sans-serif'],
        'headline': ['"Plus Jakarta Sans"', 'sans-serif'],
        'title': ['"Plus Jakarta Sans"', 'sans-serif'],
        'body': ['"Rubik"', 'sans-serif'],
        'label': ['"Rubik"', 'sans-serif'],
        'mono': ['"Red Hat Mono"', 'monospace'],
      },
      fontSize: {
        'display-lg': ['32px', { lineHeight: '38px', letterSpacing: '-0.4px', fontWeight: '700' }],
        'display-lg-mobile': ['26px', { lineHeight: '32px', letterSpacing: '-0.25px', fontWeight: '700' }],
        'headline-lg': ['24px', { lineHeight: '30px', letterSpacing: '-0.25px', fontWeight: '700' }],
        'headline-md': ['18px', { lineHeight: '24px', letterSpacing: '-0.1px', fontWeight: '600' }],
        'title-md': ['15px', { lineHeight: '20px', letterSpacing: '0px', fontWeight: '600' }],
        'body-md': ['14px', { lineHeight: '20px', letterSpacing: '0px', fontWeight: '400' }],
        'body-sm': ['12px', { lineHeight: '16px', letterSpacing: '0.1px', fontWeight: '400' }],
        'label-lg': ['13px', { lineHeight: '18px', letterSpacing: '0.1px', fontWeight: '500' }],
        'label-sm': ['12px', { lineHeight: '14px', letterSpacing: '0.3px', fontWeight: '500' }],
        'mono-sm': ['12px', { lineHeight: '16px', letterSpacing: '0px', fontWeight: '500' }],
      },
      transitionDuration: {
        'state-change': '120ms',
      },
      transitionDelay: {
        'state-change': '0ms',
      },
      transitionTimingFunction: {
        'state-change': 'ease-out',
      },
    },
  },
};
if (typeof module !== 'undefined') module.exports = globalThis.tailwind.config;
</script>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700&amp;display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Rubik:wght@400;500&amp;display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Red+Hat+Mono:wght@500&amp;display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet">
  <style>
    .material-symbols-outlined, .material-symbols-rounded, .material-symbols-sharp, .material-icons {
      display: inline-block;
      width: 1em;
      height: 1em;
      line-height: 1 !important;
      box-sizing: content-box;
      overflow: hidden;
      white-space: nowrap;
      direction: ltr;
      vertical-align: middle;
    }
  </style>
</head>
<body class="bg-light-surface text-light-on-surface font-body antialiased">

  <div class="min-h-[1024px] flex flex-col w-full" data-stitch-vh="min-h-[1024px]===min-h-screen">

    <!-- 1. Top Brand & Utility Bar (Dark Slate with Bill&Bite Orange core accent) -->
    <header class="bg-light-inverse-surface text-light-inverse-on-surface border-b-2 border-brand-orange px-6 py-3 flex flex-wrap items-center justify-between gap-4">
      <div class="flex items-center gap-4">
        <!-- Bill&Bite Brand Pill -->
        <a href="#dashboard" class="inline-flex items-center gap-1 px-3 py-1.5 rounded bg-light-surface-container-lowest text-light-on-surface font-headline text-title-md shadow-sm">
          <span data-design-text-token="title-md">Bill&amp;</span><span class="text-light-secondary" data-design-text-token="title-md">Bite</span>
        </a>

        <!-- Outlet & GST Badge -->
        <div class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded bg-light-on-surface/40 border border-light-outline/40">
          <span class="material-symbols-outlined text-[16px] text-brand-orange" aria-hidden="true">storefront</span>
          <span class="font-body text-label-lg text-light-inverse-on-surface" data-design-text-token="label-lg">Cafe Town</span>
          <span class="font-mono text-mono-sm text-light-inverse-on-surface/75" data-design-text-token="mono-sm">GST: 22WWWWE8888A1Z6</span>
        </div>
      </div>

      <!-- Global Quick Search -->
      <button type="button" id="open-cmd-palette" class="flex-1 max-w-md flex items-center justify-between px-3 py-2 rounded bg-light-surface-container-lowest/10 border border-light-outline/40 text-light-inverse-on-surface/85 hover:bg-light-surface-container-lowest/15 transition-colors duration-state-change">
        <span class="flex items-center gap-2">
          <span class="material-symbols-outlined text-[18px] text-brand-orange" aria-hidden="true">search</span>
          <span class="font-body text-body-sm" data-design-text-token="body-sm">Search any option, order, or dish...</span>
        </span>
        <kbd class="px-1.5 py-0.5 rounded-sm bg-light-inverse-surface border border-light-outline/50 font-mono text-mono-sm text-light-inverse-on-surface/80">⌘K</kbd>
      </button>

      <!-- User Profile (with Support tucked inside) & Notifications -->
      <div class="flex items-center gap-3">
        <button type="button" aria-label="Notifications" class="relative w-9 h-9 rounded bg-light-surface-container-lowest/10 hover:bg-light-surface-container-lowest/20 flex items-center justify-center text-light-inverse-on-surface transition-colors">
          <span class="material-symbols-outlined text-[20px]" aria-hidden="true">notifications</span>
          <span class="absolute top-2 right-2 w-2 h-2 rounded-full bg-brand-orange"></span>
        </button>

        <div class="relative pl-3 border-l border-light-outline/40">
          <button type="button" id="profile-menu-btn" aria-expanded="false" class="flex items-center gap-2.5 rounded px-2 py-1 hover:bg-light-surface-container-lowest/10 transition-colors">
            <div class="w-8 h-8 rounded bg-light-secondary text-light-on-secondary flex items-center justify-center font-headline text-label-sm">
              <span data-design-text-token="label-sm">VS</span>
            </div>
            <div class="hidden md:block text-left">
              <p class="font-body text-label-lg text-light-inverse-on-surface leading-tight" data-design-text-token="label-lg">Vikrant Singh</p>
              <p class="font-body text-body-sm text-light-inverse-on-surface/75 leading-tight" data-design-text-token="body-sm">Owner</p>
            </div>
            <span class="material-symbols-outlined text-[18px] text-light-inverse-on-surface/75" aria-hidden="true">expand_more</span>
          </button>

          <!-- Profile Dropdown (Restaurant Profile, Billing, Support, Logout) -->
          <div id="profile-menu" class="hidden absolute right-0 mt-2 w-60 rounded-md bg-light-surface-container-lowest border border-light-outline-variant shadow-lg p-1.5 z-40 text-light-on-surface">
            <div class="px-3 py-2 border-b border-light-outline-variant/60">
              <p class="font-body text-label-lg text-light-on-surface" data-design-text-token="label-lg">Vikrant Singh</p>
              <p class="font-body text-body-sm text-light-on-surface-variant" data-design-text-token="body-sm">Cafe Town · Owner</p>
            </div>
            <a href="#restaurant-profile" class="flex items-center gap-2.5 px-3 py-2 rounded hover:bg-light-secondary-container/60 font-body text-body-sm text-light-on-surface mt-1">
              <span class="material-symbols-outlined text-[18px] text-light-secondary" aria-hidden="true">store</span>
              <span data-design-text-token="body-sm">Restaurant Profile</span>
            </a>
            <a href="#billing" class="flex items-center gap-2.5 px-3 py-2 rounded hover:bg-light-secondary-container/60 font-body text-body-sm text-light-on-surface">
              <span class="material-symbols-outlined text-[18px] text-light-secondary" aria-hidden="true">credit_card</span>
              <span data-design-text-token="body-sm">Billing &amp; Subscription</span>
            </a>
            <a href="#support" class="flex items-center gap-2.5 px-3 py-2 rounded hover:bg-light-secondary-container/60 font-body text-body-sm text-light-on-surface">
              <span class="material-symbols-outlined text-[18px] text-light-secondary" aria-hidden="true">support_agent</span>
              <span data-design-text-token="body-sm">Customer Support</span>
            </a>
            <a href="#logout" class="flex items-center gap-2.5 px-3 py-2 rounded hover:bg-light-error-container/60 font-body text-body-sm text-light-error border-t border-light-outline-variant/60 mt-1 pt-2">
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">logout</span>
              <span data-design-text-token="body-sm">Logout</span>
            </a>
          </div>
        </div>
      </div>
    </header>

    <!-- 2. Top Solid-Square Navigation Dock (Single Row: 9 Core Modules + More Options) -->
    <nav aria-label="All restaurant modules" class="relative bg-light-surface-container-lowest border-b border-light-outline-variant px-6 py-2.5 shadow-sm">
      <div class="max-w-[1440px] mx-auto grid grid-cols-5 lg:grid-cols-10 gap-2">

        <!-- 1. Dashboard (Active) -->
        <a href="#dashboard" aria-current="page" class="group flex flex-col items-center gap-1.5 px-2 py-1.5 rounded bg-light-secondary-container border border-light-secondary/40 text-center">
          <span class="w-10 h-10 rounded bg-light-secondary text-light-on-secondary flex items-center justify-center shadow-sm">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">dashboard</span>
          </span>
          <span class="font-body text-label-sm text-light-on-secondary-container" data-design-text-token="label-sm">Dashboard</span>
        </a>

        <!-- 2. Rapid Bill (FAST POS) -->
        <a href="#rapid-bill" class="group flex flex-col items-center gap-1.5 px-2 py-1.5 rounded hover:bg-light-secondary-container/50 text-center transition-colors duration-state-change">
          <span class="w-10 h-10 rounded bg-brand-orange text-light-on-secondary flex items-center justify-center shadow-sm">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">bolt</span>
          </span>
          <span class="font-body text-label-sm text-light-on-surface" data-design-text-token="label-sm">Rapid Bill</span>
        </a>

        <!-- 3. Order Master -->
        <a href="#order-master" class="group flex flex-col items-center gap-1.5 px-2 py-1.5 rounded hover:bg-light-secondary-container/50 text-center transition-colors duration-state-change">
          <span class="w-10 h-10 rounded bg-light-secondary text-light-on-secondary flex items-center justify-center">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">receipt_long</span>
          </span>
          <span class="font-body text-label-sm text-light-on-surface" data-design-text-token="label-sm">Order Master</span>
        </a>

        <!-- 4. Kitchen Order -->
        <a href="#kitchen-order" class="group flex flex-col items-center gap-1.5 px-2 py-1.5 rounded hover:bg-light-secondary-container/50 text-center transition-colors duration-state-change">
          <span class="w-10 h-10 rounded bg-light-secondary-container text-light-on-secondary-container flex items-center justify-center">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">skillet</span>
          </span>
          <span class="font-body text-label-sm text-light-on-surface" data-design-text-token="label-sm">Kitchen Order</span>
        </a>

        <!-- 5. Pending Order -->
        <a href="#pending-order" class="group flex flex-col items-center gap-1.5 px-2 py-1.5 rounded hover:bg-light-secondary-container/50 text-center transition-colors duration-state-change">
          <span class="w-10 h-10 rounded bg-light-secondary-container text-light-on-secondary-container flex items-center justify-center">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">pending_actions</span>
          </span>
          <span class="font-body text-label-sm text-light-on-surface" data-design-text-token="label-sm">Pending Order</span>
        </a>

        <!-- 6. Table Management -->
        <a href="#table-management" class="group flex flex-col items-center gap-1.5 px-2 py-1.5 rounded hover:bg-light-secondary-container/50 text-center transition-colors duration-state-change">
          <span class="w-10 h-10 rounded bg-light-secondary-container text-light-on-secondary-container flex items-center justify-center">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">table_restaurant</span>
          </span>
          <span class="font-body text-label-sm text-light-on-surface" data-design-text-token="label-sm">Table Mgmt</span>
        </a>

        <!-- 7. Menu Master -->
        <a href="#menu-master" class="group flex flex-col items-center gap-1.5 px-2 py-1.5 rounded hover:bg-light-secondary-container/50 text-center transition-colors duration-state-change">
          <span class="w-10 h-10 rounded bg-light-secondary text-light-on-secondary flex items-center justify-center">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">restaurant_menu</span>
          </span>
          <span class="font-body text-label-sm text-light-on-surface" data-design-text-token="label-sm">Menu Master</span>
        </a>

        <!-- 8. Cash Drawer -->
        <a href="#cash-drawer" class="group flex flex-col items-center gap-1.5 px-2 py-1.5 rounded hover:bg-light-secondary-container/50 text-center transition-colors duration-state-change">
          <span class="w-10 h-10 rounded bg-light-secondary text-light-on-secondary flex items-center justify-center">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">point_of_sale</span>
          </span>
          <span class="font-body text-label-sm text-light-on-surface" data-design-text-token="label-sm">Cash Drawer</span>
        </a>

        <!-- 9. Reports -->
        <a href="#reports" class="group flex flex-col items-center gap-1.5 px-2 py-1.5 rounded hover:bg-light-secondary-container/50 text-center transition-colors duration-state-change">
          <span class="w-10 h-10 rounded bg-light-secondary text-light-on-secondary flex items-center justify-center">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">monitoring</span>
          </span>
          <span class="font-body text-label-sm text-light-on-surface" data-design-text-token="label-sm">Reports</span>
        </a>

        <!-- 10. More Options Toggle (Opens remaining 11 modules) -->
        <button type="button" id="more-modules-btn" aria-expanded="false" aria-controls="more-modules-menu" class="group flex flex-col items-center gap-1.5 px-2 py-1.5 rounded hover:bg-light-secondary-container/60 border border-dashed border-light-outline-variant hover:border-light-secondary text-center transition-colors duration-state-change">
          <span class="relative w-10 h-10 rounded bg-light-inverse-surface text-light-inverse-on-surface flex items-center justify-center shadow-sm">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">apps</span>
            <span class="absolute -top-1.5 -right-1.5 px-1.5 py-0.5 rounded-full bg-light-secondary text-light-on-secondary font-mono text-[10px] leading-none shadow-sm">+11</span>
          </span>
          <span class="inline-flex items-center gap-0.5 font-body text-label-sm text-light-secondary" data-design-text-token="label-sm">
            <span>More</span>
            <span class="material-symbols-outlined text-[14px]" aria-hidden="true">expand_more</span>
          </span>
        </button>

      </div>

      <!-- More Options Popover (Remaining 11 Restaurant Modules) -->
      <div id="more-modules-menu" class="hidden absolute right-6 top-full mt-2 w-full max-w-2xl rounded-md bg-light-surface-container-lowest border border-light-outline-variant shadow-xl p-4 z-40">
        <div class="flex items-center justify-between pb-3 mb-3 border-b border-light-outline-variant/60">
          <div>
            <p class="font-headline text-title-md text-light-on-surface" data-design-text-token="title-md">More Restaurant Options</p>
            <p class="font-body text-body-sm text-light-on-surface-variant" data-design-text-token="body-sm">Menu controls, inventory, customers, finance, and HRM</p>
          </div>
          <span class="px-2 py-0.5 rounded bg-light-secondary-container text-light-on-secondary-container font-body text-label-sm" data-design-text-token="label-sm">11 Modules</span>
        </div>

        <div class="grid grid-cols-3 sm:grid-cols-4 gap-2">
          <!-- Reservation -->
          <a href="#reservation" class="flex flex-col items-center gap-1.5 p-2.5 rounded hover:bg-light-secondary-container/50 text-center transition-colors">
            <span class="w-10 h-10 rounded bg-light-secondary-container text-light-on-secondary-container flex items-center justify-center">
              <span class="material-symbols-outlined text-[20px]" aria-hidden="true">event_available</span>
            </span>
            <span class="font-body text-label-sm text-light-on-surface" data-design-text-token="label-sm">Reservation</span>
          </a>

          <!-- Dish Addon Master -->
          <a href="#dish-addon-master" class="flex flex-col items-center gap-1.5 p-2.5 rounded hover:bg-light-secondary-container/50 text-center transition-colors">
            <span class="w-10 h-10 rounded bg-light-secondary-container text-light-on-secondary-container flex items-center justify-center">
              <span class="material-symbols-outlined text-[20px]" aria-hidden="true">extension</span>
            </span>
            <span class="font-body text-label-sm text-light-on-surface" data-design-text-token="label-sm">Dish Addons</span>
          </a>

          <!-- Menu Availability -->
          <a href="#menu-availability" class="flex flex-col items-center gap-1.5 p-2.5 rounded hover:bg-light-secondary-container/50 text-center transition-colors">
            <span class="w-10 h-10 rounded bg-light-secondary-container text-light-on-secondary-container flex items-center justify-center">
              <span class="material-symbols-outlined text-[20px]" aria-hidden="true">fact_check</span>
            </span>
            <span class="font-body text-label-sm text-light-on-surface" data-design-text-token="label-sm">Availability</span>
          </a>

          <!-- Customer List -->
          <a href="#customer-list" class="flex flex-col items-center gap-1.5 p-2.5 rounded hover:bg-light-secondary-container/50 text-center transition-colors">
            <span class="w-10 h-10 rounded bg-light-inverse-surface text-light-inverse-on-surface flex items-center justify-center">
              <span class="material-symbols-outlined text-[20px]" aria-hidden="true">groups</span>
            </span>
            <span class="font-body text-label-sm text-light-on-surface" data-design-text-token="label-sm">Customers</span>
          </a>

          <!-- Expense Management -->
          <a href="#expense-management" class="flex flex-col items-center gap-1.5 p-2.5 rounded hover:bg-light-secondary-container/50 text-center transition-colors">
            <span class="w-10 h-10 rounded bg-light-secondary-container text-light-on-secondary-container flex items-center justify-center">
              <span class="material-symbols-outlined text-[20px]" aria-hidden="true">account_balance_wallet</span>
            </span>
            <span class="font-body text-label-sm text-light-on-surface" data-design-text-token="label-sm">Expenses</span>
          </a>

          <!-- Inventory Setting -->
          <a href="#inventory-setting" class="flex flex-col items-center gap-1.5 p-2.5 rounded hover:bg-light-secondary-container/50 text-center transition-colors">
            <span class="w-10 h-10 rounded bg-light-secondary-container text-light-on-secondary-container flex items-center justify-center">
              <span class="material-symbols-outlined text-[20px]" aria-hidden="true">inventory_2</span>
            </span>
            <span class="font-body text-label-sm text-light-on-surface" data-design-text-token="label-sm">Inventory</span>
          </a>

          <!-- Staff -->
          <a href="#staff" class="flex flex-col items-center gap-1.5 p-2.5 rounded hover:bg-light-secondary-container/50 text-center transition-colors">
            <span class="w-10 h-10 rounded bg-light-inverse-surface text-light-inverse-on-surface flex items-center justify-center">
              <span class="material-symbols-outlined text-[20px]" aria-hidden="true">badge</span>
            </span>
            <span class="font-body text-label-sm text-light-on-surface" data-design-text-token="label-sm">Staff</span>
          </a>

          <!-- Admin HRM -->
          <a href="#admin-hrm" class="flex flex-col items-center gap-1.5 p-2.5 rounded hover:bg-light-secondary-container/50 text-center transition-colors">
            <span class="w-10 h-10 rounded bg-light-inverse-surface text-light-inverse-on-surface flex items-center justify-center">
              <span class="material-symbols-outlined text-[20px]" aria-hidden="true">admin_panel_settings</span>
            </span>
            <span class="font-body text-label-sm text-light-on-surface" data-design-text-token="label-sm">Admin HRM</span>
          </a>

          <!-- User HRM -->
          <a href="#user-hrm" class="flex flex-col items-center gap-1.5 p-2.5 rounded hover:bg-light-secondary-container/50 text-center transition-colors">
            <span class="w-10 h-10 rounded bg-light-inverse-surface text-light-inverse-on-surface flex items-center justify-center">
              <span class="material-symbols-outlined text-[20px]" aria-hidden="true">manage_accounts</span>
            </span>
            <span class="font-body text-label-sm text-light-on-surface" data-design-text-token="label-sm">User HRM</span>
          </a>

          <!-- Outlets / Branches -->
          <a href="#outlets" class="flex flex-col items-center gap-1.5 p-2.5 rounded hover:bg-light-secondary-container/50 text-center transition-colors">
            <span class="w-10 h-10 rounded bg-light-secondary-container text-light-on-secondary-container flex items-center justify-center">
              <span class="material-symbols-outlined text-[20px]" aria-hidden="true">storefront</span>
            </span>
            <span class="font-body text-label-sm text-light-on-surface" data-design-text-token="label-sm">Outlets</span>
          </a>

          <!-- Master Report (VIP) -->
          <a href="#master-report" class="flex flex-col items-center gap-1.5 p-2.5 rounded hover:bg-light-secondary-container/50 text-center transition-colors">
            <span class="w-10 h-10 rounded bg-brand-orange text-light-on-secondary flex items-center justify-center shadow-sm">
              <span class="material-symbols-outlined text-[20px]" aria-hidden="true">crown</span>
            </span>
            <span class="font-body text-label-sm text-light-on-surface" data-design-text-token="label-sm">Master VIP</span>
          </a>
        </div>
      </div>
    </nav>

    <!-- 3. Full-Width Enterprise Dashboard Workspace -->
    <main class="flex-1 p-6 max-w-[1440px] w-full mx-auto flex flex-col gap-6">

      <!-- Page Header & Export Actions -->
      <section class="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 class="font-headline text-display-lg text-light-on-surface" data-design-text-token="display-lg">Master Executive Report</h1>
          <p class="font-body text-body-md text-light-on-surface-variant" data-design-text-token="body-md">
            Unified analytics, sales revenue, live stock, purchases, expenses, and branch performance.
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
          <span class="inline-flex items-center gap-2 px-3 py-2 rounded bg-light-surface-container-lowest border border-light-outline-variant font-body text-label-lg text-light-on-surface">
            <span class="material-symbols-outlined text-[18px] text-light-secondary" aria-hidden="true">calendar_today</span>
            <span data-design-text-token="label-lg">Dec 22, 2026</span>
          </span>
          <button type="button" class="inline-flex items-center gap-2 px-4 py-2 rounded bg-light-secondary text-light-on-secondary font-body text-label-lg hover:opacity-90 transition-opacity">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">table_view</span>
            <span data-design-text-token="label-lg">Export Excel</span>
          </button>
          <button type="button" class="inline-flex items-center gap-2 px-4 py-2 rounded bg-light-surface-container-lowest text-light-on-surface border border-light-outline-variant font-body text-label-lg hover:bg-light-surface-container-low transition-colors">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">print</span>
            <span data-design-text-token="label-lg">Print</span>
          </button>
        </div>
      </section>

      <!-- Report View Tabs -->
      <div role="tablist" aria-label="Executive Report Sections" class="flex flex-wrap items-center gap-2 p-1.5 rounded-md bg-light-surface-container-lowest border border-light-outline-variant shadow-sm">
        <button role="tab" aria-selected="true" class="inline-flex items-center gap-2 px-3.5 py-2 rounded bg-light-secondary text-light-on-secondary font-body text-label-lg">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">pie_chart</span>
          <span data-design-text-token="label-lg">Executive Overview</span>
        </button>
        <button role="tab" aria-selected="false" class="inline-flex items-center gap-2 px-3.5 py-2 rounded text-light-on-surface-variant hover:bg-light-surface-container-low hover:text-light-on-surface font-body text-label-lg">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">receipt_long</span>
          <span data-design-text-token="label-lg">Orders List</span>
        </button>
        <button role="tab" aria-selected="false" class="inline-flex items-center gap-2 px-3.5 py-2 rounded text-light-on-surface-variant hover:bg-light-surface-container-low hover:text-light-on-surface font-body text-label-lg">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">restaurant</span>
          <span data-design-text-token="label-lg">Order Items</span>
        </button>
        <button role="tab" aria-selected="false" class="inline-flex items-center gap-2 px-3.5 py-2 rounded text-light-on-surface-variant hover:bg-light-surface-container-low hover:text-light-on-surface font-body text-label-lg">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">local_shipping</span>
          <span data-design-text-token="label-lg">Purchases</span>
        </button>
        <button role="tab" aria-selected="false" class="inline-flex items-center gap-2 px-3.5 py-2 rounded text-light-on-surface-variant hover:bg-light-surface-container-low hover:text-light-on-surface font-body text-label-lg">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">warehouse</span>
          <span data-design-text-token="label-lg">Live Stock</span>
        </button>
        <button role="tab" aria-selected="false" class="inline-flex items-center gap-2 px-3.5 py-2 rounded text-light-on-surface-variant hover:bg-light-surface-container-low hover:text-light-on-surface font-body text-label-lg">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">payments</span>
          <span data-design-text-token="label-lg">Expenses</span>
        </button>
        <button role="tab" aria-selected="false" class="inline-flex items-center gap-2 px-3.5 py-2 rounded text-light-on-surface-variant hover:bg-light-surface-container-low hover:text-light-on-surface font-body text-label-lg">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">insights</span>
          <span data-design-text-token="label-lg">BI Analytics</span>
        </button>
        <button role="tab" aria-selected="false" class="inline-flex items-center gap-2 px-3.5 py-2 rounded text-light-on-surface-variant hover:bg-light-surface-container-low hover:text-light-on-surface font-body text-label-lg">
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">group</span>
          <span data-design-text-token="label-lg">Customers</span>
        </button>
      </div>

      <!-- 4-Column Full-Width KPI Strip -->
      <section aria-label="Today&#39;s Key Metrics" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-stretch">
        <article class="h-full bg-light-surface-container-lowest rounded-md border border-light-outline-variant p-5 shadow-sm flex flex-col justify-between gap-3">
          <header class="flex items-center justify-between gap-2">
            <h2 class="font-body text-label-sm uppercase text-light-on-surface-variant" data-design-text-token="label-sm">Today&#39;s Order Value</h2>
            <span class="w-9 h-9 rounded bg-light-secondary-container text-light-on-secondary-container flex items-center justify-center">
              <span class="material-symbols-outlined text-[20px]" aria-hidden="true">receipt_long</span>
            </span>
          </header>
          <p class="font-headline text-headline-lg text-light-on-surface tabular-nums" data-design-text-token="headline-lg">₹28,450.00</p>
          <p class="font-body text-body-sm text-light-on-surface-variant tabular-nums" data-design-text-token="body-sm">GST ₹1,354.76 · Disc ₹420.00</p>
        </article>

        <article class="h-full bg-light-surface-container-lowest rounded-md border border-light-outline-variant p-5 shadow-sm flex flex-col justify-between gap-3">
          <header class="flex items-center justify-between gap-2">
            <h2 class="font-body text-label-sm uppercase text-light-on-surface-variant" data-design-text-token="label-sm">Today&#39;s Collected</h2>
            <span class="w-9 h-9 rounded bg-success-container text-on-success-container flex items-center justify-center">
              <span class="material-symbols-outlined text-[20px]" aria-hidden="true">check_circle</span>
            </span>
          </header>
          <p class="font-headline text-headline-lg text-success tabular-nums" data-design-text-token="headline-lg">₹26,950.00</p>
          <p class="font-body text-body-sm text-light-on-surface-variant" data-design-text-token="body-sm">Realized Cash &amp; Digital Inflow</p>
        </article>

        <article class="h-full bg-light-surface-container-lowest rounded-md border border-light-outline-variant p-5 shadow-sm flex flex-col justify-between gap-3">
          <header class="flex items-center justify-between gap-2">
            <h2 class="font-body text-label-sm uppercase text-light-on-surface-variant" data-design-text-token="label-sm">Today&#39;s Due</h2>
            <span class="w-9 h-9 rounded bg-light-error-container text-light-on-error-container flex items-center justify-center">
              <span class="material-symbols-outlined text-[20px]" aria-hidden="true">schedule</span>
            </span>
          </header>
          <p class="font-headline text-headline-lg text-light-error tabular-nums" data-design-text-token="headline-lg">₹1,500.00</p>
          <p class="font-body text-body-sm text-light-on-surface-variant" data-design-text-token="body-sm">Outstanding unpaid table tabs</p>
        </article>

        <article class="h-full bg-light-surface-container-lowest rounded-md border border-light-outline-variant p-5 shadow-sm flex flex-col justify-between gap-3">
          <header class="flex items-center justify-between gap-2">
            <h2 class="font-body text-label-sm uppercase text-light-on-surface-variant" data-design-text-token="label-sm">Today&#39;s Orders</h2>
            <span class="w-9 h-9 rounded bg-light-secondary-container text-light-on-secondary-container flex items-center justify-center">
              <span class="material-symbols-outlined text-[20px]" aria-hidden="true">shopping_bag</span>
            </span>
          </header>
          <p class="font-headline text-headline-lg text-light-on-surface tabular-nums" data-design-text-token="headline-lg">48</p>
          <p class="font-body text-body-sm text-light-on-surface-variant tabular-nums" data-design-text-token="body-sm">42 Active Dishes · 6 Categories</p>
        </article>
      </section>

      <!-- Main 12-Column Grid: Orders & Velocity (8 cols) + Month Snapshot & Payments (4 cols) -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- Left 8 Columns -->
        <div class="lg:col-span-8 flex flex-col gap-6">

          <!-- Latest Orders Placed Today -->
          <section class="bg-light-surface-container-lowest rounded-md border border-light-outline-variant p-5 shadow-sm flex flex-col gap-4">
            <header class="flex items-center justify-between">
              <h2 class="font-headline text-headline-md text-light-on-surface" data-design-text-token="headline-md">Latest Orders Placed Today</h2>
              <a href="#orders" class="inline-flex items-center gap-1.5 text-light-secondary font-body text-label-lg hover:underline">
                <span data-design-text-token="label-lg">View All Orders</span>
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_forward</span>
              </a>
            </header>

            <div class="w-full rounded border border-light-outline-variant/60 overflow-x-auto">
              <table class="w-full text-left border-collapse">
                <thead class="bg-light-surface-container-low border-b border-light-outline-variant/60">
                  <tr>
                    <th scope="col" class="px-4 py-3 font-body text-label-sm uppercase text-light-on-surface-variant"><span data-design-text-token="label-sm">Order ID</span></th>
                    <th scope="col" class="px-4 py-3 font-body text-label-sm uppercase text-light-on-surface-variant"><span data-design-text-token="label-sm">Channel / Table</span></th>
                    <th scope="col" class="px-4 py-3 font-body text-label-sm uppercase text-light-on-surface-variant"><span data-design-text-token="label-sm">Items</span></th>
                    <th scope="col" class="px-3 py-3 min-w-36 font-body text-label-sm uppercase text-light-on-surface-variant"><span data-design-text-token="label-sm">Payment</span></th>
                    <th scope="col" class="px-4 py-3 font-body text-label-sm uppercase text-light-on-surface-variant text-right"><span data-design-text-token="label-sm">Amount</span></th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-light-outline-variant/40">
                  <tr class="hover:bg-light-surface-container-low/60 transition-colors">
                    <td class="px-4 py-3 font-mono text-mono-sm text-light-on-surface"><span data-design-text-token="mono-sm">#ORD-1048</span></td>
                    <td class="px-4 py-3 font-body text-body-md text-light-on-surface"><span data-design-text-token="body-md">Dine-In · Table 04</span></td>
                    <td class="px-4 py-3 font-body text-body-sm text-light-on-surface-variant"><span data-design-text-token="body-sm">2x Cold Brew, 1x Truffle Toast</span></td>
                    <td class="px-3 py-3 min-w-36">
                      <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-success-container text-on-success-container font-body text-label-sm">
                        <span class="w-1.5 h-1.5 rounded-full bg-success" aria-hidden="true"></span>
                        <span data-design-text-token="label-sm">Paid · UPI</span>
                      </span>
                    </td>
                    <td class="px-4 py-3 font-body text-body-md text-light-on-surface text-right tabular-nums"><span data-design-text-token="body-md">₹1,240.00</span></td>
                  </tr>
                  <tr class="hover:bg-light-surface-container-low/60 transition-colors">
                    <td class="px-4 py-3 font-mono text-mono-sm text-light-on-surface"><span data-design-text-token="mono-sm">#ORD-1047</span></td>
                    <td class="px-4 py-3 font-body text-body-md text-light-on-surface"><span data-design-text-token="body-md">Rapid Bill · Counter</span></td>
                    <td class="px-4 py-3 font-body text-body-sm text-light-on-surface-variant"><span data-design-text-token="body-sm">1x Paneer Tikka Bowl, 2x Chai</span></td>
                    <td class="px-3 py-3 min-w-36">
                      <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-success-container text-on-success-container font-body text-label-sm">
                        <span class="w-1.5 h-1.5 rounded-full bg-success" aria-hidden="true"></span>
                        <span data-design-text-token="label-sm">Paid · Card</span>
                      </span>
                    </td>
                    <td class="px-4 py-3 font-body text-body-md text-light-on-surface text-right tabular-nums"><span data-design-text-token="body-md">₹680.00</span></td>
                  </tr>
                  <tr class="hover:bg-light-surface-container-low/60 transition-colors">
                    <td class="px-4 py-3 font-mono text-mono-sm text-light-on-surface"><span data-design-text-token="mono-sm">#ORD-1046</span></td>
                    <td class="px-4 py-3 font-body text-body-md text-light-on-surface"><span data-design-text-token="body-md">Dine-In · Table 09</span></td>
                    <td class="px-4 py-3 font-body text-body-sm text-light-on-surface-variant"><span data-design-text-token="body-sm">3x Flat White, 2x Croissant</span></td>
                    <td class="px-3 py-3 min-w-36">
                      <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-light-error-container text-light-on-error-container font-body text-label-sm">
                        <span class="w-1.5 h-1.5 rounded-full bg-light-error" aria-hidden="true"></span>
                        <span data-design-text-token="label-sm">Unpaid Due</span>
                      </span>
                    </td>
                    <td class="px-4 py-3 font-body text-body-md text-light-on-surface text-right tabular-nums"><span data-design-text-token="body-md">₹1,500.00</span></td>
                  </tr>
                </tbody>
              </table>
            </div>
          </section>

          <!-- Current Month Performance Snapshot -->
          <section class="bg-light-surface-container-lowest rounded-md border border-light-outline-variant p-5 shadow-sm flex flex-col gap-4">
            <header class="flex items-center justify-between">
              <h2 class="font-headline text-headline-md text-light-on-surface" data-design-text-token="headline-md">Current Month Performance Snapshot</h2>
              <span class="font-body text-body-sm text-light-on-surface-variant" data-design-text-token="body-sm">December 2026</span>
            </header>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
              <div class="p-3.5 rounded bg-light-surface-container-low flex flex-col gap-1">
                <span class="font-body text-label-sm uppercase text-light-on-surface-variant" data-design-text-token="label-sm">Month Orders</span>
                <span class="font-headline text-headline-md text-light-on-surface tabular-nums" data-design-text-token="headline-md">1,284</span>
              </div>
              <div class="p-3.5 rounded bg-light-surface-container-low flex flex-col gap-1">
                <span class="font-body text-label-sm uppercase text-light-on-surface-variant" data-design-text-token="label-sm">Month Gross</span>
                <span class="font-headline text-headline-md text-light-secondary tabular-nums" data-design-text-token="headline-md">₹6,84,920</span>
              </div>
              <div class="p-3.5 rounded bg-light-surface-container-low flex flex-col gap-1">
                <span class="font-body text-label-sm uppercase text-light-on-surface-variant" data-design-text-token="label-sm">Month Collected</span>
                <span class="font-headline text-headline-md text-success tabular-nums" data-design-text-token="headline-md">₹6,79,420</span>
              </div>
              <div class="p-3.5 rounded bg-light-surface-container-low flex flex-col gap-1">
                <span class="font-body text-label-sm uppercase text-light-on-surface-variant" data-design-text-token="label-sm">Month Due</span>
                <span class="font-headline text-headline-md text-light-error tabular-nums" data-design-text-token="headline-md">₹5,500</span>
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div class="p-3.5 rounded border border-light-outline-variant/60 flex items-center justify-between">
                <div>
                  <p class="font-body text-label-lg text-light-on-surface" data-design-text-token="label-lg">Today&#39;s Purchases</p>
                  <p class="font-body text-body-sm text-light-on-surface-variant" data-design-text-token="body-sm">Procurement recorded today</p>
                </div>
                <span class="font-headline text-title-md text-light-secondary tabular-nums" data-design-text-token="title-md">₹4,850.00</span>
              </div>
              <div class="p-3.5 rounded border border-light-outline-variant/60 flex items-center justify-between">
                <div>
                  <p class="font-body text-label-lg text-light-on-surface" data-design-text-token="label-lg">Today&#39;s Expenses</p>
                  <p class="font-body text-body-sm text-light-on-surface-variant" data-design-text-token="body-sm">Direct operational expenses</p>
                </div>
                <span class="font-headline text-title-md text-light-error tabular-nums" data-design-text-token="title-md">₹1,920.00</span>
              </div>
            </div>
          </section>

        </div>

        <!-- Right 4 Columns: Payment Modes & Quick Actions -->
        <aside class="lg:col-span-4 flex flex-col gap-6">
          <section class="bg-light-surface-container-lowest rounded-md border border-light-outline-variant p-5 shadow-sm flex flex-col gap-4">
            <header class="flex items-center justify-between">
              <h2 class="font-headline text-headline-md text-light-on-surface" data-design-text-token="headline-md">Today&#39;s Payment Modes</h2>
              <span class="font-body text-body-sm text-light-on-surface-variant" data-design-text-token="body-sm">Live</span>
            </header>

            <div class="flex flex-col gap-3.5">
              <div class="flex flex-col gap-1.5">
                <div class="flex items-center justify-between">
                  <span class="font-body text-body-sm text-light-on-surface" data-design-text-token="body-sm">UPI / QR</span>
                  <span class="font-body text-label-lg text-light-on-surface tabular-nums" data-design-text-token="label-lg">₹16,420.00 (61%)</span>
                </div>
                <div class="w-full h-2 rounded-full bg-light-surface-container-low overflow-hidden">
                  <div class="h-full bg-brand-orange rounded-full w-[61%]"></div>
                </div>
              </div>

              <div class="flex flex-col gap-1.5">
                <div class="flex items-center justify-between">
                  <span class="font-body text-body-sm text-light-on-surface" data-design-text-token="body-sm">Card</span>
                  <span class="font-body text-label-lg text-light-on-surface tabular-nums" data-design-text-token="label-lg">₹6,830.00 (25%)</span>
                </div>
                <div class="w-full h-2 rounded-full bg-light-surface-container-low overflow-hidden">
                  <div class="h-full bg-light-secondary rounded-full w-[25%]"></div>
                </div>
              </div>

              <div class="flex flex-col gap-1.5">
                <div class="flex items-center justify-between">
                  <span class="font-body text-body-sm text-light-on-surface" data-design-text-token="body-sm">Cash Drawer</span>
                  <span class="font-body text-label-lg text-light-on-surface tabular-nums" data-design-text-token="label-lg">₹3,700.00 (14%)</span>
                </div>
                <div class="w-full h-2 rounded-full bg-light-surface-container-low overflow-hidden">
                  <div class="h-full bg-light-inverse-surface rounded-full w-[14%]"></div>
                </div>
              </div>
            </div>

            <footer class="pt-3 border-t border-light-outline-variant/60 flex justify-end">
              <a href="#cash-drawer" class="inline-flex items-center gap-1.5 text-light-secondary font-body text-label-lg hover:underline">
                <span data-design-text-token="label-lg">Open Cash Drawer</span>
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_forward</span>
              </a>
            </footer>
          </section>
        </aside>

      </div>

    </main>

  </div>

  <script>
    (function () {
      const menus = [
        {
          btn: document.getElementById('profile-menu-btn'),
          panel: document.getElementById('profile-menu')
        },
        {
          btn: document.getElementById('more-modules-btn'),
          panel: document.getElementById('more-modules-menu')
        }
      ].filter((m) => m.btn && m.panel);

      function closeAll(except) {
        menus.forEach(({ btn, panel }) => {
          if (panel !== except) {
            panel.classList.add('hidden');
            btn.setAttribute('aria-expanded', 'false');
          }
        });
      }

      menus.forEach(({ btn, panel }) => {
        btn.addEventListener('click', (e) => {
          e.stopPropagation();
          const willOpen = panel.classList.contains('hidden');
          closeAll(willOpen ? panel : null);
          panel.classList.toggle('hidden', !willOpen);
          btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        });
      });

      document.addEventListener('click', (e) => {
        const insideAny = menus.some(({ btn, panel }) => panel.contains(e.target) || btn.contains(e.target));
        if (!insideAny) closeAll(null);
      });

      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeAll(null);
      });
    })();
  </script>



</body></html>