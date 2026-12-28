@php
    $mmUser = auth()->user();
    $mmCanCategories = $mmUser && $mmUser->hasPermission('menu_master');
    $mmCanAvailability = $mmUser && $mmUser->hasPermission('menu_availability');
    $mmCanAddons = $mmUser && ($mmUser->hasPermission('dish_addon_master') || $mmUser->hasPermission('menu_master'));

    $mmRestId = $mmUser ? ($mmUser->getSubscriptionRestaurantId() ?: $mmUser->restaurant_id) : null;
    $mmCatCount = $catCount ?? ($mmRestId ? \App\Models\Category::where('restaurant_id', $mmRestId)->where('status', '!=', 'D')->count() : 0);
    $mmAvailCount = $availCount ?? ($mmRestId ? \App\Models\SubCategory::where('restaurant_id', $mmRestId)->where('status', '!=', 'D')->count() : 0);
    $mmAddonCount = $addonCount ?? ($mmRestId ? \App\Models\DishAddon::where('restaurant_id', $mmRestId)->where('status', '!=', 'D')->count() : 0);
@endphp

<style>
  .mm-hero-banner {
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
  .mm-hero-left {
    display: flex;
    align-items: center;
    gap: 16px;
    min-width: 0;
  }
  .mm-hero-icon {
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
  .mm-hero-eyebrow {
    display: block;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 0.7rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: #FB923C;
    margin-bottom: 2px;
  }
  .mm-hero-title {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 1.4rem;
    font-weight: 800;
    color: #FFFFFF;
    margin: 0 0 2px 0;
    line-height: 1.2;
  }
  .mm-hero-sub {
    font-size: 0.84rem;
    color: #CBD5E1;
    margin: 0;
  }
  .mm-sync-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 14px;
    border-radius: 9999px;
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(148, 163, 184, 0.25);
    color: #F8FAFC;
    font-size: 0.78rem;
    font-weight: 600;
    white-space: nowrap;
  }
  .mm-sync-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #10B981;
    box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.22);
  }
  .mm-tabs-card {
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
  .mm-tab-link {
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
  .mm-tab-link:hover {
    background: #FFF7ED;
    color: #C2410C;
    border-color: #FED7AA;
  }
  .mm-tab-link.active {
    background: #C2410C;
    color: #FFFFFF !important;
    border-color: #C2410C;
    box-shadow: 0 4px 12px rgba(194, 65, 12, 0.28);
  }
  .mm-tab-count {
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
  .mm-tab-link.active .mm-tab-count {
    background: rgba(15, 23, 42, 0.45);
    color: #FFFFFF;
  }
</style>

<div class="mm-hero-banner">
  <div class="mm-hero-left">
    <div class="mm-hero-icon">
      <i class="fas fa-utensils"></i>
    </div>
    <div>
      <span class="mm-hero-eyebrow">Live Menu Management</span>
      <h1 class="mm-hero-title">Menu Availability &amp; Master</h1>
      <p class="mm-hero-sub">Control real-time item visibility on POS / QR menus, apply instant discounts, and manage categories &amp; dish addons.</p>
    </div>
  </div>
  <div class="mm-sync-pill">
    <span class="mm-sync-dot"></span>
    <span>Live POS Sync Active</span>
  </div>
</div>

<div class="mm-tabs-card" role="tablist" aria-label="Menu Master Sections">
  @if($mmCanCategories)
  <a href="{{ route('manage.category') }}" class="mm-tab-link {{ ($activeTab ?? '') === 'categories' ? 'active' : '' }}">
    <i class="fas fa-layer-group"></i>
    <span>Menu Master (Categories)</span>
    <span class="mm-tab-count">{{ $mmCatCount }}</span>
  </a>
  @endif

  @if($mmCanAvailability)
  <a href="{{ route('menu.availability') }}" class="mm-tab-link {{ ($activeTab ?? '') === 'availability' ? 'active' : '' }}">
    <i class="fas fa-toggle-on"></i>
    <span>Menu Availability &amp; Discounts</span>
    <span class="mm-tab-count">{{ $mmAvailCount }}</span>
  </a>
  @endif

  @if($mmCanAddons)
  <a href="{{ route('addon.index') }}" class="mm-tab-link {{ ($activeTab ?? '') === 'addons' ? 'active' : '' }}">
    <i class="fas fa-puzzle-piece"></i>
    <span>Dish Addon Master</span>
    <span class="mm-tab-count">{{ $mmAddonCount }}</span>
  </a>
  @endif
</div>
