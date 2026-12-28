@php
    $tmUser = auth()->user();
    $tmRestId = $tmUser ? ($tmUser->getSubscriptionRestaurantId() ?: $tmUser->restaurant_id) : null;

    $tmTablesCount = $tablesCount ?? ($tmRestId
        ? \App\Models\TableManage::where('restaurant_id', $tmRestId)->where('status', '!=', 'D')->count()
        : 0);
    $tmCatsCount = $catsCount ?? ($tmRestId
        ? \App\Models\TableCategory::where('restaurant_id', $tmRestId)->where('status', '!=', 'D')->count()
        : 0);

    $tmQuotaLimit = (isset($plan_details) && isset($plan_details->total_number_of_table)) ? (int) $plan_details->total_number_of_table : 0;
    $tmIsUnlimited = ($tmQuotaLimit <= 0);
    $tmIsQuotaReached = (!$tmIsUnlimited && $tmTablesCount >= $tmQuotaLimit);
@endphp

<style>
  .tm-hero-banner {
    background: linear-gradient(135deg, #0F172A 0%, #1E293B 100%);
    border-radius: 16px;
    border-top: 3px solid #EA580C;
    padding: 20px 24px;
    margin-bottom: 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    box-shadow: 0 10px 25px rgba(15, 23, 42, 0.10);
  }
  .tm-hero-left {
    display: flex;
    align-items: center;
    gap: 16px;
    min-width: 0;
  }
  .tm-hero-icon {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    background: linear-gradient(135deg, #EA580C 0%, #C2410C 100%);
    color: #FFFFFF;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
    flex-shrink: 0;
    box-shadow: 0 6px 16px rgba(234, 88, 12, 0.35);
  }
  .tm-hero-eyebrow {
    display: block;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 0.7rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: #FB923C;
    margin-bottom: 2px;
  }
  .tm-hero-title {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 1.4rem;
    font-weight: 800;
    color: #FFFFFF;
    margin: 0 0 4px 0;
    line-height: 1.2;
  }
  .tm-hero-sub {
    font-size: 0.82rem;
    color: #CBD5E1;
    margin: 0;
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
  }
  .tm-logo-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 2px 10px;
    border-radius: 9999px;
    background: rgba(16, 185, 129, 0.16);
    border: 1px solid rgba(16, 185, 129, 0.35);
    color: #6EE7B7;
    font-size: 0.72rem;
    font-weight: 700;
  }
  .tm-hero-actions {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
  }
  .tm-pill-btn {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 8px 14px;
    border-radius: 10px;
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(148, 163, 184, 0.28);
    color: #F8FAFC !important;
    font-size: 0.8rem;
    font-weight: 600;
    text-decoration: none;
    transition: background 0.16s ease;
  }
  .tm-pill-btn:hover {
    background: rgba(255, 255, 255, 0.16);
    color: #FFFFFF !important;
  }
  .tm-pill-btn.quota-exceeded {
    border-color: rgba(239, 68, 68, 0.55);
    background: rgba(239, 68, 68, 0.16);
  }
  .tm-primary-btn {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 9px 18px;
    border-radius: 10px;
    background: #EA580C;
    border: 1px solid #EA580C;
    color: #FFFFFF !important;
    font-size: 0.82rem;
    font-weight: 700;
    cursor: pointer;
    text-decoration: none;
    box-shadow: 0 4px 12px rgba(234, 88, 12, 0.35);
    transition: background 0.16s ease;
  }
  .tm-primary-btn:hover {
    background: #C2410C;
    color: #FFFFFF !important;
  }
  .tm-tabs-card {
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    border-radius: 14px;
    padding: 8px;
    margin-bottom: 18px;
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
  }
  .tm-tab-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 9px 16px;
    border-radius: 10px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 0.84rem;
    font-weight: 700;
    color: #334155;
    background: #F8FAFC;
    border: 1px solid transparent;
    text-decoration: none;
    transition: all 0.16s ease;
  }
  .tm-tab-link:hover {
    background: #FFF7ED;
    color: #C2410C;
    border-color: #FED7AA;
  }
  .tm-tab-link.active {
    background: #C2410C;
    color: #FFFFFF !important;
    border-color: #C2410C;
    box-shadow: 0 4px 12px rgba(194, 65, 12, 0.28);
  }
  .tm-tab-count {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 22px;
    height: 20px;
    padding: 0 6px;
    border-radius: 9999px;
    font-size: 0.72rem;
    font-weight: 700;
    background: #E2E8F0;
    color: #334155;
  }
  .tm-tab-link.active .tm-tab-count {
    background: rgba(15, 23, 42, 0.45);
    color: #FFFFFF;
  }

  /* Clean Screenshot-Matched KPI Counter Cards */
  .table-kpi-grid {
    display: grid !important;
    grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
    gap: 14px !important;
    margin-bottom: 20px !important;
  }
  @media (max-width: 991.98px) {
    .table-kpi-grid {
      grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
    }
  }
  @media (max-width: 575.98px) {
    .table-kpi-grid {
      grid-template-columns: 1fr !important;
    }
  }
  .table-kpi-card {
    background: #FFFFFF !important;
    border: 1px solid #CBD5E1 !important;
    border-top: 1px solid #CBD5E1 !important;
    border-bottom: 1px solid #CBD5E1 !important;
    border-radius: 14px !important;
    padding: 16px 18px !important;
    display: flex !important;
    align-items: center !important;
    gap: 14px !important;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03) !important;
    transition: transform 0.16s ease, box-shadow 0.16s ease !important;
  }
  .table-kpi-card::before,
  .table-kpi-card::after {
    display: none !important;
    content: none !important;
  }
  .table-kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06) !important;
  }
  .table-kpi-card .table-kpi-icon {
    width: 44px !important;
    height: 44px !important;
    border-radius: 12px !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    font-size: 1.15rem !important;
    flex-shrink: 0 !important;
  }
  .table-kpi-card.kpi-table-total .table-kpi-icon { background: #F1F5F9 !important; color: #334155 !important; }
  .table-kpi-card.kpi-table-active .table-kpi-icon { background: #DCFCE7 !important; color: #16A34A !important; }
  .table-kpi-card.kpi-table-inactive .table-kpi-icon { background: #FEE2E2 !important; color: #DC2626 !important; }
  .table-kpi-card.kpi-table-quota .table-kpi-icon { background: #FFEDD5 !important; color: #EA580C !important; }

  .table-kpi-card .table-kpi-info {
    display: flex !important;
    flex-direction: column !important;
    min-width: 0 !important;
  }
  .table-kpi-card .table-kpi-number {
    font-family: 'Plus Jakarta Sans', sans-serif !important;
    font-size: 1.5rem !important;
    font-weight: 800 !important;
    line-height: 1.1 !important;
    margin-bottom: 3px !important;
  }
  .table-kpi-card.kpi-table-total .table-kpi-number { color: #0F172A !important; }
  .table-kpi-card.kpi-table-active .table-kpi-number { color: #16A34A !important; }
  .table-kpi-card.kpi-table-inactive .table-kpi-number { color: #DC2626 !important; }
  .table-kpi-card.kpi-table-quota .table-kpi-number { color: #EA580C !important; }

  .table-kpi-card .table-kpi-label {
    font-family: 'Plus Jakarta Sans', sans-serif !important;
    font-size: 0.7rem !important;
    font-weight: 700 !important;
    text-transform: uppercase !important;
    letter-spacing: 0.05em !important;
    color: #64748B !important;
  }
</style>

<div class="tm-hero-banner">
  <div class="tm-hero-left">
    <div class="tm-hero-icon">
      <i class="fa-solid fa-chair"></i>
    </div>
    <div>
      <span class="tm-hero-eyebrow">Floor &amp; Seating Master</span>
      <h1 class="tm-hero-title">
        {{ ($activeTab ?? 'tables') === 'categories' ? 'Table Category Master' : 'Manage Floor Tables & QR Standees' }}
      </h1>
      <p class="tm-hero-sub">
        @if(isset($restaurant))
          <span><i class="fa-solid fa-store text-warning me-1"></i> <strong>{{ $restaurant->name }}</strong></span>
          @if(!empty($restaurant->logo))
            <span class="tm-logo-pill"><i class="fa-solid fa-circle-check"></i> Custom Logo Active</span>
          @endif
        @endif
        <span>&bull; Auto-branded QR Standees &amp; Dining Zones</span>
      </p>
    </div>
  </div>

  <div class="tm-hero-actions">
    @if(isset($plan_details))
      <span class="tm-pill-btn {{ $tmIsQuotaReached ? 'quota-exceeded' : '' }}" title="Subscription Plan Quota">
        <i class="fa-solid {{ $tmIsQuotaReached ? 'fa-triangle-exclamation text-danger' : 'fa-gem text-warning' }}"></i>
        <span>{{ $tmIsUnlimited ? 'Unlimited Tables' : "{$tmTablesCount} / {$tmQuotaLimit} Tables Used" }}</span>
      </span>
    @endif

    @if($tmTablesCount > 0 && auth()->user()->hasPermission('table_master', 'edit'))
      <a href="{{ route('table.manage.regenerate.all') }}"
         onclick="return confirm('Regenerate QR standees for ALL active tables with the latest logo and restaurant branding?')"
         class="tm-pill-btn"
         title="Delete old and regenerate all QR standees">
        <i class="fa-solid fa-arrows-rotate"></i> Regenerate All QRs
      </a>
    @endif

    @if(($activeTab ?? 'tables') === 'categories')
      @if(auth()->user()->hasPermission('table_master', 'add'))
        <button type="button" class="tm-primary-btn" data-toggle="modal" data-target="#addCategoryModal" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
          <i class="fa-solid fa-plus-circle"></i> Add Table Category
        </button>
      @endif
    @else
      @if(auth()->user()->hasPermission('table_master', 'add'))
        @if(!$tmIsQuotaReached)
          <button type="button" class="tm-primary-btn" data-toggle="modal" data-target="#addTableModal" data-bs-toggle="modal" data-bs-target="#addTableModal">
            <i class="fa-solid fa-plus-circle"></i> Add Table
          </button>
        @else
          <button type="button" class="tm-primary-btn disabled" disabled title="Table quota limit reached under current subscription plan">
            <i class="fa-solid fa-lock"></i> Quota Reached
          </button>
        @endif
      @endif
    @endif
  </div>
</div>

<div class="tm-tabs-card" role="tablist" aria-label="Table Management Sections">
  <a href="{{ route('table.manage') }}" class="tm-tab-link {{ ($activeTab ?? '') === 'tables' ? 'active' : '' }}">
    <i class="fa-solid fa-qrcode"></i>
    <span>Floor Tables &amp; QR Standees</span>
    <span class="tm-tab-count">{{ $tmTablesCount }}</span>
  </a>

  <a href="{{ route('table.category.manage') }}" class="tm-tab-link {{ ($activeTab ?? '') === 'categories' ? 'active' : '' }}">
    <i class="fa-solid fa-layer-group"></i>
    <span>Table Categories (Zones)</span>
    <span class="tm-tab-count">{{ $tmCatsCount }}</span>
  </a>
</div>
