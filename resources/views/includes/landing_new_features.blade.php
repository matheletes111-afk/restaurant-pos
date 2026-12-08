{{-- ==========================================================================
     NEWLY LAUNCHED CAPABILITIES:
     1. Salary & Attendance Management (Location-Wise HRM)
     2. Dine-In, Takeaway & Home Delivery with Google Maps Address
     3. Weight-Wise Food Ordering (Per-KG / Gram Precision)
     Shared cleanly between Homepage (welcome.blade.php) & Bar POS (bar_welcome.blade.php)
     ========================================================================== --}}
@php
    $isBarLanding = ($context ?? 'restaurant') === 'bar';
@endphp

<style>
    /* Scoped Modern Styles for New Feature Sections (bb-new-*) */
    .bb-new-section {
        padding: 84px 0;
        position: relative;
        overflow: hidden;
    }
    .bb-new-section-hrm {
        background: linear-gradient(180deg, #0f172a 0%, #111827 100%);
        color: #f8fafc;
    }
    .bb-new-section-modes {
        background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        border-top: 1px solid #f1f5f9;
        border-bottom: 1px solid #f1f5f9;
    }
    .bb-new-section-weight {
        background: linear-gradient(180deg, #fffaf5 0%, #ffffff 100%);
        border-top: 1px solid #ffedd5;
        border-bottom: 1px solid #f1f5f9;
    }

    .bb-new-header {
        text-align: center;
        max-width: 780px;
        margin: 0 auto 52px;
    }
    .bb-new-pill {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 6px 16px;
        border-radius: 9999px;
        font-size: 0.78rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        margin-bottom: 14px;
    }
    .bb-new-pill-dark {
        background: rgba(255, 106, 0, 0.16);
        color: #ff9f5a;
        border: 1px solid rgba(255, 106, 0, 0.35);
    }
    .bb-new-pill-light {
        background: #fff4ed;
        color: #ea580c;
        border: 1px solid #fed7aa;
    }
    .bb-new-header h2 {
        font-size: 2.35rem;
        font-weight: 800;
        line-height: 1.22;
        margin-bottom: 14px;
    }
    .bb-new-section-hrm .bb-new-header h2 {
        color: #ffffff;
    }
    .bb-new-header p {
        font-size: 1.05rem;
        line-height: 1.65;
        margin: 0 auto;
    }
    .bb-new-section-hrm .bb-new-header p {
        color: #cbd5e1;
    }
    .bb-new-section-modes .bb-new-header p,
    .bb-new-section-weight .bb-new-header p {
        color: #64748b;
    }

    /* Section 1: HRM Grid */
    .bb-hrm-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 22px;
    }
    .bb-hrm-card {
        background: rgba(255, 255, 255, 0.04);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 18px;
        padding: 28px 24px;
        transition: all 0.28s ease;
        display: flex;
        flex-direction: column;
        height: 100%;
    }
    .bb-hrm-card:hover {
        transform: translateY(-5px);
        background: rgba(255, 255, 255, 0.07);
        border-color: rgba(255, 106, 0, 0.5);
        box-shadow: 0 18px 36px rgba(0, 0, 0, 0.28);
    }
    .bb-hrm-icon {
        width: 52px;
        height: 52px;
        border-radius: 14px;
        background: linear-gradient(135deg, #ff6a00 0%, #ff8c42 100%);
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 25px;
        margin-bottom: 18px;
        box-shadow: 0 8px 20px rgba(255, 106, 0, 0.3);
        flex-shrink: 0;
    }
    .bb-hrm-card h3 {
        font-size: 1.15rem;
        font-weight: 700;
        color: #ffffff;
        margin-bottom: 10px;
    }
    .bb-hrm-card p {
        font-size: 0.92rem;
        color: #94a3b8;
        line-height: 1.6;
        margin-bottom: 14px;
        flex-grow: 1;
    }
    .bb-hrm-tag {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.76rem;
        font-weight: 700;
        color: #ff9f5a;
        background: rgba(255, 106, 0, 0.12);
        border: 1px solid rgba(255, 106, 0, 0.25);
        padding: 4px 11px;
        border-radius: 9999px;
        align-self: flex-start;
    }
    .bb-hrm-cta-bar {
        margin-top: 40px;
        background: linear-gradient(135deg, rgba(255, 106, 0, 0.16) 0%, rgba(255, 140, 66, 0.08) 100%);
        border: 1px solid rgba(255, 106, 0, 0.32);
        border-radius: 18px;
        padding: 24px 30px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        flex-wrap: wrap;
    }
    .bb-hrm-cta-bar h4 {
        color: #ffffff;
        font-size: 1.2rem;
        font-weight: 700;
        margin: 0 0 4px;
    }
    .bb-hrm-cta-bar p {
        color: #cbd5e1;
        font-size: 0.92rem;
        margin: 0;
    }

    /* Section 2: Dine-In, Takeaway & Home Delivery Grid */
    .bb-modes-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 26px;
        align-items: stretch;
    }
    .bb-mode-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 22px;
        padding: 30px 26px 26px;
        display: flex;
        flex-direction: column;
        height: 100%;
        transition: transform 0.28s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.28s ease, border-color 0.28s ease;
        position: relative;
        overflow: hidden;
        box-shadow: 0 10px 30px -8px rgba(15, 23, 42, 0.06);
    }
    .bb-mode-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, #cbd5e1 0%, #94a3b8 100%);
        transition: background 0.28s ease;
    }
    .bb-mode-card.bb-mode-dine::before {
        background: linear-gradient(90deg, #2563eb 0%, #60a5fa 100%);
    }
    .bb-mode-card.bb-mode-takeaway::before {
        background: linear-gradient(90deg, #059669 0%, #34d399 100%);
    }
    .bb-mode-card.bb-mode-delivery::before {
        background: linear-gradient(90deg, #ff6a00 0%, #fb923c 100%);
    }
    .bb-mode-card:hover {
        transform: translateY(-6px);
        box-shadow: 0 22px 44px -12px rgba(15, 23, 42, 0.12);
        border-color: #cbd5e1;
    }
    .bb-mode-card.bb-mode-delivery {
        background: linear-gradient(180deg, #fffaf5 0%, #ffffff 38%);
        border-color: #fed7aa;
    }
    .bb-mode-card.bb-mode-delivery:hover {
        border-color: #fb923c;
        box-shadow: 0 22px 44px -12px rgba(255, 106, 0, 0.16);
    }
    .bb-mode-card-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 20px;
    }
    .bb-mode-badge {
        font-size: 0.7rem;
        font-weight: 800;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        padding: 5px 12px;
        border-radius: 9999px;
        white-space: nowrap;
    }
    .bb-mode-badge-dine {
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
    }
    .bb-mode-badge-takeaway {
        background: #ecfdf5;
        color: #047857;
        border: 1px solid #a7f3d0;
    }
    .bb-mode-badge-delivery {
        background: linear-gradient(135deg, #ff6a00 0%, #ea580c 100%);
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(255, 106, 0, 0.25);
    }
    .bb-mode-icon {
        width: 56px;
        height: 56px;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 26px;
        flex-shrink: 0;
    }
    .bb-mode-icon-dine {
        background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
        color: #2563eb;
        border: 1px solid #bfdbfe;
    }
    .bb-mode-icon-takeaway {
        background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
        color: #059669;
        border: 1px solid #a7f3d0;
    }
    .bb-mode-icon-delivery {
        background: linear-gradient(135deg, #ff6a00 0%, #ff8c42 100%);
        color: #ffffff;
        box-shadow: 0 8px 20px rgba(255, 106, 0, 0.28);
    }
    .bb-mode-card h3 {
        font-size: 1.24rem;
        font-weight: 800;
        color: #0f172a;
        margin: 0 0 10px;
        line-height: 1.3;
    }
    .bb-mode-card > p {
        font-size: 0.92rem;
        color: #64748b;
        line-height: 1.62;
        margin: 0 0 20px;
        min-height: 3.2em;
    }
    .bb-mode-list {
        list-style: none;
        padding: 0;
        margin: 0;
        display: flex;
        flex-direction: column;
        gap: 11px;
        flex-grow: 1;
    }
    .bb-mode-list li {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        font-size: 0.89rem;
        color: #334155;
        font-weight: 500;
        line-height: 1.5;
    }
    .bb-mode-list li i {
        font-size: 1.05rem;
        margin-top: 2px;
        flex-shrink: 0;
    }
    .bb-mode-dine .bb-mode-list li i { color: #2563eb; }
    .bb-mode-takeaway .bb-mode-list li i { color: #059669; }
    .bb-mode-delivery .bb-mode-list li i { color: #ff6a00; }

    .bb-mode-footer-chip {
        margin-top: 22px;
        padding: 12px 14px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 0.82rem;
        font-weight: 600;
        line-height: 1.45;
    }
    .bb-mode-footer-chip i {
        font-size: 1.2rem;
        flex-shrink: 0;
    }
    .bb-mode-footer-dine {
        background: #eff6ff;
        border: 1px dashed #93c5fd;
        color: #1e40af;
    }
    .bb-mode-footer-dine i { color: #2563eb; }
    .bb-mode-footer-takeaway {
        background: #ecfdf5;
        border: 1px dashed #6ee7b7;
        color: #065f46;
    }
    .bb-mode-footer-takeaway i { color: #059669; }
    .bb-mode-footer-delivery {
        background: #fff7ed;
        border: 1px dashed #fdba74;
        color: #9a3412;
    }
    .bb-mode-footer-delivery i { color: #ea580c; }

    /* Section 3: Weight-Wise Food Ordering */
    .bb-weight-layout {
        display: grid;
        grid-template-columns: 1.1fr 0.9fr;
        gap: 42px;
        align-items: center;
    }
    .bb-weight-features {
        display: flex;
        flex-direction: column;
        gap: 18px;
        margin-top: 24px;
    }
    .bb-weight-item {
        display: flex;
        align-items: flex-start;
        gap: 14px;
        background: #ffffff;
        border: 1px solid #f1f5f9;
        border-radius: 14px;
        padding: 16px 18px;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
    }
    .bb-weight-item-icon {
        width: 42px;
        height: 42px;
        border-radius: 11px;
        background: #fff4ed;
        color: #ff6a00;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 21px;
        flex-shrink: 0;
    }
    .bb-weight-item h4 {
        font-size: 1rem;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 4px;
    }
    .bb-weight-item p {
        font-size: 0.89rem;
        color: #64748b;
        margin: 0;
        line-height: 1.5;
    }
    .bb-weight-mockup {
        background: #ffffff;
        border: 1.5px solid #fed7aa;
        border-radius: 22px;
        padding: 26px;
        box-shadow: 0 20px 50px rgba(255, 106, 0, 0.12);
    }
    .bb-weight-mockup-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding-bottom: 16px;
        border-bottom: 1px dashed #e2e8f0;
        margin-bottom: 18px;
    }
    .bb-weight-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin: 14px 0 18px;
    }
    .bb-weight-chip {
        padding: 7px 14px;
        border-radius: 10px;
        font-size: 0.84rem;
        font-weight: 700;
        border: 1.5px solid #e2e8f0;
        color: #334155;
        background: #f8fafc;
    }
    .bb-weight-chip.active {
        background: linear-gradient(135deg, #ff6a00 0%, #ff8c42 100%);
        color: #ffffff;
        border-color: #ff6a00;
        box-shadow: 0 6px 14px rgba(255, 106, 0, 0.26);
    }
    .bb-weight-calc-box {
        background: #0f172a;
        color: #ffffff;
        border-radius: 14px;
        padding: 16px 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }
    .bb-weight-ideal-tags {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 16px;
    }
    .bb-weight-ideal-tags span {
        font-size: 0.78rem;
        font-weight: 600;
        color: #475569;
        background: #f1f5f9;
        padding: 5px 11px;
        border-radius: 9999px;
    }

    @media (max-width: 992px) {
        .bb-hrm-grid,
        .bb-modes-grid,
        .bb-weight-layout {
            grid-template-columns: 1fr;
        }
        .bb-new-header h2 {
            font-size: 1.85rem;
        }
    }
    @media (max-width: 640px) {
        .bb-new-section {
            padding: 60px 0;
        }
        .bb-new-header h2 {
            font-size: 1.6rem;
        }
        .bb-hrm-cta-bar {
            padding: 20px;
        }
        .bb-weight-mockup {
            padding: 20px;
        }
    }
</style>

<!-- ==========================================================================
     1. WORRIED ABOUT SALARY & ATTENDANCE MANAGEMENT? NO NEED TO PANIC! (HRM)
     ========================================================================== -->
<section class="bb-new-section bb-new-section-hrm" id="staff-hrm">
    <div class="container">
        <div class="bb-new-header">
            <span class="bb-new-pill bb-new-pill-dark">
                <i class="ph-fill ph-users-three"></i> Built-In Restaurant &amp; Bar HRM Suite
            </span>
            <h2>Worried About Salary &amp; Attendance Management? <span class="text-orange">No Need to Panic!</span></h2>
            <p>
                Stop chasing paper registers and Excel sheets every month-end. Bill&amp;Bite includes a complete, location-verified
                HRM &amp; Payroll module built right into your {{ $isBarLanding ? 'Bar & Restaurant POS' : 'Restaurant POS' }} — manage attendance, leaves, advances, and automated salary slips effortlessly.
            </p>
        </div>

        <div class="bb-hrm-grid">
            <div class="bb-hrm-card">
                <div class="bb-hrm-icon"><i class="ph ph-map-pin-area"></i></div>
                <h3>Location-Wise GPS Attendance</h3>
                <p>Configure your restaurant or branch geofence radius so staff can punch In &amp; Out only when physically present at their assigned outlet — zero buddy punching or fake check-ins.</p>
                <span class="bb-hrm-tag"><i class="ph-fill ph-gps-fix"></i> Geofence Verified</span>
            </div>

            <div class="bb-hrm-card">
                <div class="bb-hrm-icon"><i class="ph ph-calendar-check"></i></div>
                <h3>Smart Shift &amp; Monthly Calendar</h3>
                <p>Track Present, Absent, Half-Day, Late, Overtime, and Paid Leave status for both Full-Time and Part-Time staff in a clean visual calendar with one-click attendance reports.</p>
                <span class="bb-hrm-tag"><i class="ph-fill ph-clock-clockwise"></i> Live Attendance Log</span>
            </div>

            <div class="bb-hrm-card">
                <div class="bb-hrm-icon"><i class="ph ph-currency-inr"></i></div>
                <h3>Automated Payroll &amp; Payslips</h3>
                <p>Support Fixed Monthly or Percentage-based salaries with automatic calculation for unpaid absences, overtime, and deductions — generate &amp; download accurate monthly payslips in seconds.</p>
                <span class="bb-hrm-tag"><i class="ph-fill ph-calculator"></i> 1-Click Payroll</span>
            </div>

            <div class="bb-hrm-card">
                <div class="bb-hrm-icon"><i class="ph ph-airplane-tilt"></i></div>
                <h3>Leave Policy &amp; Quick Approvals</h3>
                <p>Define custom monthly or yearly paid leave policies per staff member. Employees apply right from their portal and managers approve or reject leaves with instant attendance sync.</p>
                <span class="bb-hrm-tag"><i class="ph-fill ph-check-circle"></i> Policy Controlled</span>
            </div>

            <div class="bb-hrm-card">
                <div class="bb-hrm-icon"><i class="ph ph-wallet"></i></div>
                <h3>Staff Advances, Bonuses &amp; Extras</h3>
                <p>Log mid-month cash advances, performance incentives, tips, and deductions with automatic adjustment during monthly payroll settlement and complete payment history.</p>
                <span class="bb-hrm-tag"><i class="ph-fill ph-receipt"></i> Zero Salary Disputes</span>
            </div>

            <div class="bb-hrm-card">
                <div class="bb-hrm-icon"><i class="ph ph-identification-card"></i></div>
                <h3>Staff Self-Service &amp; KYC Vault</h3>
                <p>Every employee gets a dedicated User HRM portal to mark location-based attendance, check leave balance, view salary records, while admins store staff ID proofs and documents securely.</p>
                <span class="bb-hrm-tag"><i class="ph-fill ph-shield-check"></i> Multi-Outlet Ready</span>
            </div>
        </div>

        <div class="bb-hrm-cta-bar">
            <div>
                <h4>Manage POS Billing + Staff HRM from One Single Dashboard</h4>
                <p>Save hours every week with location-wise attendance tracking and error-free monthly salary processing.</p>
            </div>
            <a href="javascript:void(0)" class="btn btn-primary open-enquiry-btn" style="white-space: nowrap;">
                Book Free HRM + POS Demo <i class="ph ph-arrow-right"></i>
            </a>
        </div>
    </div>
</section>

<!-- ==========================================================================
     2. DINE-IN, TAKEAWAY & HOME DELIVERY WITH GOOGLE MAPS ADDRESS
     ========================================================================== -->
<section class="bb-new-section bb-new-section-modes" id="order-modes">
    <div class="container">
        <div class="bb-new-header">
            <span class="bb-new-pill bb-new-pill-light">
                <i class="ph-fill ph-storefront"></i> All-In-One Ordering Channels
            </span>
            <h2>Dine-In, Takeaway &amp; <span class="text-orange">Home Delivery</span> with Google Maps</h2>
            <p>
                Serve every guest seamlessly from one unified system — table dining, express counter takeaway, and direct commission-free
                Home Delivery powered by live Google Maps address search &amp; GPS pin drop.
            </p>
        </div>

        <div class="bb-modes-grid">
            <!-- Dine-In -->
            <div class="bb-mode-card bb-mode-dine">
                <div class="bb-mode-card-top">
                    <div class="bb-mode-icon bb-mode-icon-dine">
                        <i class="ph-fill ph-armchair"></i>
                    </div>
                    <span class="bb-mode-badge bb-mode-badge-dine">Table Dining</span>
                </div>
                <h3>Dine-In Table Service</h3>
                <p>Deliver a smooth floor experience with visual table occupancy, branded QR self-ordering, and instant waiter alerts.</p>
                <ul class="bb-mode-list">
                    <li><i class="ph-fill ph-check-circle"></i> <span><strong>Table-Wise QR Menu</strong> with add-more-items &amp; add-ons</span></li>
                    <li><i class="ph-fill ph-check-circle"></i> <span>Instant <strong>"Call Waiter"</strong> push alerts to assigned staff</span></li>
                    <li><i class="ph-fill ph-check-circle"></i> <span>Split bills, running <strong>KOT sync</strong> &amp; live kitchen tracking</span></li>
                </ul>
                <div class="bb-mode-footer-chip bb-mode-footer-dine">
                    <i class="ph-fill ph-chair"></i>
                    <span>Live table status, KOT batches &amp; bills synced across Order Master &amp; Kitchen!</span>
                </div>
            </div>

            <!-- Takeaway -->
            <div class="bb-mode-card bb-mode-takeaway">
                <div class="bb-mode-card-top">
                    <div class="bb-mode-icon bb-mode-icon-takeaway">
                        <i class="ph-fill ph-bag"></i>
                    </div>
                    <span class="bb-mode-badge bb-mode-badge-takeaway">Express Counter</span>
                </div>
                <h3>Express Takeaway / Parcel</h3>
                <p>Clear rush-hour queues fast with one-screen Rapid Billing built specifically for quick counter pickup orders.</p>
                <ul class="bb-mode-list">
                    <li><i class="ph-fill ph-check-circle"></i> <span>Fast <strong>1-Click Checkout</strong> with split Cash, UPI &amp; Card</span></li>
                    <li><i class="ph-fill ph-check-circle"></i> <span>Auto-print <strong>58mm / 80mm</strong> thermal parcel KOT &amp; bill</span></li>
                    <li><i class="ph-fill ph-check-circle"></i> <span>Instant digital invoice sharing directly on <strong>WhatsApp</strong></span></li>
                </ul>
                <div class="bb-mode-footer-chip bb-mode-footer-takeaway">
                    <i class="ph-fill ph-lightning"></i>
                    <span>Works both online &amp; offline with automatic batch sync when internet returns!</span>
                </div>
            </div>

            <!-- Home Delivery with Google Maps -->
            <div class="bb-mode-card bb-mode-delivery">
                <div class="bb-mode-card-top">
                    <div class="bb-mode-icon bb-mode-icon-delivery">
                        <i class="ph-fill ph-moped"></i>
                    </div>
                    <span class="bb-mode-badge bb-mode-badge-delivery">Google Maps GPS</span>
                </div>
                <h3>Home Delivery with Google Maps</h3>
                <p>Accept direct doorstep orders from your QR menu or POS counter with pinpoint Google Maps addresses and zero commission.</p>
                <ul class="bb-mode-list">
                    <li><i class="ph-fill ph-check-circle"></i> <span><strong>Google Maps Address Search</strong> &amp; draggable location pin</span></li>
                    <li><i class="ph-fill ph-check-circle"></i> <span>One-tap <strong>"Locate Me (GPS)"</strong> auto-fills exact coordinates</span></li>
                    <li><i class="ph-fill ph-check-circle"></i> <span>Landmark details + <strong>1-click Google Maps</strong> navigation for riders</span></li>
                </ul>
                <div class="bb-mode-footer-chip bb-mode-footer-delivery">
                    <i class="ph-fill ph-map-pin-line"></i>
                    <span>Delivery address &amp; map pin visible in Pending Orders, Order Master &amp; Invoices!</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ==========================================================================
     3. WEIGHT-WISE FOOD ORDERING (KG / GRAM PRECISION)
     ========================================================================== -->
<section class="bb-new-section bb-new-section-weight" id="weight-wise-ordering">
    <div class="container">
        <div class="bb-weight-layout">
            <div>
                <span class="bb-new-pill bb-new-pill-light">
                    <i class="ph-fill ph-scales"></i> Newly Launched Feature
                </span>
                <h2 style="font-size: 2.25rem; font-weight: 800; line-height: 1.22; color: #0f172a; margin-bottom: 14px;">
                    Precision <span class="text-orange">Weight-Wise Food Ordering</span> (KG &amp; Grams)
                </h2>
                <p style="font-size: 1.02rem; color: #64748b; line-height: 1.65; margin: 0;">
                    Sell raw dishes, live seafood, fresh cuts, barbecue platters, sweets, or bulk biryani strictly by weight. Set a per-KG rate once and let Bill&amp;Bite calculate the exact price for any gram or kilogram quantity automatically.
                </p>

                <div class="bb-weight-features">
                    <div class="bb-weight-item">
                        <div class="bb-weight-item-icon"><i class="ph-fill ph-sliders-horizontal"></i></div>
                        <div>
                            <h4>Flexible Kilogram &amp; Gram Selection</h4>
                            <p>Order 100g, 250g, 500g, 750g, 1 kg, or enter any custom weight across Customer QR Menu, POS Order Create, and Rapid Bill.</p>
                        </div>
                    </div>
                    <div class="bb-weight-item">
                        <div class="bb-weight-item-icon"><i class="ph-fill ph-calculator"></i></div>
                        <div>
                            <h4>Auto Pro-Rata Price &amp; Tax Calculation</h4>
                            <p>Eliminate manual math errors — item price, discounts, and GST compute automatically from the per-KG rate in real time.</p>
                        </div>
                    </div>
                    <div class="bb-weight-item">
                        <div class="bb-weight-item-icon"><i class="ph-fill ph-printer"></i></div>
                        <div>
                            <h4>Exact Weight Printed on KOT &amp; Customer Bills</h4>
                            <p>Kitchen tickets, pending order reviews, and thermal invoices clearly display the exact ordered weight so chefs prepare the right portion every time.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div>
                <div class="bb-weight-mockup">
                    <div class="bb-weight-mockup-head">
                        <div>
                            <span style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.06em; color: #ea580c; display: block;">Weight-Wise Dish Example</span>
                            <h3 style="font-size: 1.22rem; font-weight: 800; color: #0f172a; margin: 4px 0 0;">Fresh Tiger Prawns (Raw / Grill)</h3>
                        </div>
                        <span style="background: #fff4ed; color: #c2410c; border: 1px solid #fed7aa; padding: 6px 12px; border-radius: 10px; font-weight: 800; font-size: 0.88rem; white-space: nowrap;">
                            ₹1,200 / kg
                        </span>
                    </div>

                    <div style="font-size: 0.82rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.05em;">
                        Select Weight (Grams / KG)
                    </div>
                    <div class="bb-weight-chips">
                        <span class="bb-weight-chip">250 g</span>
                        <span class="bb-weight-chip active">350 g</span>
                        <span class="bb-weight-chip">500 g</span>
                        <span class="bb-weight-chip">750 g</span>
                        <span class="bb-weight-chip">1 kg</span>
                        <span class="bb-weight-chip">+ Custom</span>
                    </div>

                    <div class="bb-weight-calc-box">
                        <div>
                            <div style="font-size: 0.76rem; color: #94a3b8; font-weight: 600;">Selected Weight: <strong style="color: #fff;">350 g (0.350 kg)</strong></div>
                            <div style="font-size: 0.78rem; color: #ff9f5a; margin-top: 2px;"><i class="ph-fill ph-check-circle"></i> Synced to KOT &amp; GST Invoice</div>
                        </div>
                        <div style="text-align: right;">
                            <span style="display: block; font-size: 0.7rem; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.06em;">Auto Price</span>
                            <strong style="font-size: 1.45rem; font-weight: 800; color: #ffffff;">₹420.00</strong>
                        </div>
                    </div>

                    <div class="bb-weight-ideal-tags">
                        <span><i class="ph-fill ph-fish"></i> Live Seafood</span>
                        <span><i class="ph-fill ph-fire"></i> Tandoori &amp; Grill</span>
                        <span><i class="ph-fill ph-bowl-food"></i> Biryani by KG</span>
                        <span><i class="ph-fill ph-cookie"></i> Sweets &amp; Bakery</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
