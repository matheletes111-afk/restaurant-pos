<!DOCTYPE html>
<html lang="en">
<head>
    <title>Import Existing Customers — {{ $campaign->campaign_name }} | {{ $restaurant->name ?? 'Restaurant' }}</title>
    @include('includes.style')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    <style>
        .import-hero {
            background: linear-gradient(135deg, #065f46 0%, #059669 100%);
            color: #ffffff;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 10px 25px rgba(5, 150, 105, 0.22);
        }
        .import-card {
            background: #ffffff;
            border-radius: 14px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 2px 12px rgba(15, 23, 42, 0.05);
            overflow: hidden;
        }
        .row-added {
            background-color: #f8fafc;
            opacity: 0.75;
        }
    </style>
</head>
<body data-pc-preset="preset-1" data-pc-direction="ltr" data-pc-theme="light">
    @include('includes.sidebar')

    <div class="pc-container">
        <div class="pc-content">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                <div>
                    <a href="{{ route('restaurant.whatsapp.campaigns.users', $campaign->id) }}" class="text-decoration-none small fw-semibold text-primary">
                        <i class="fas fa-arrow-left me-1"></i> Back to Campaign Users
                    </a>
                    <h4 class="mb-0 mt-1 fw-bold"><i class="fas fa-address-book text-success me-2"></i>Import Existing Customers</h4>
                    <p class="text-muted small mb-0">Unique customers with valid phone numbers (duplicate phone numbers are automatically hidden/protected).</p>
                </div>
            </div>

            <div id="importAlertHolder"></div>

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if(session('warning'))
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle me-1"></i> {{ session('warning') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <!-- Capacity Banner -->
            <div class="import-hero mb-4">
                <div class="row g-3 align-items-center">
                    <div class="col-md-4">
                        <small class="text-white-50 text-uppercase">Campaign</small>
                        <h5 class="fw-bold text-white mb-0">{{ $campaign->campaign_name }}</h5>
                    </div>
                    <div class="col-md-3">
                        <small class="text-white-50 text-uppercase">Added / Limit</small>
                        <h4 class="fw-bold text-white mb-0" id="heroCountDisplay">{{ number_format($currentCount) }} / {{ number_format($campaign->message_count) }}</h4>
                    </div>
                    <div class="col-md-3">
                        <small class="text-white-50 text-uppercase">Remaining Slots</small>
                        <h4 class="fw-bold text-white mb-0" id="heroRemainingDisplay">{{ number_format($remainingSlots) }}</h4>
                    </div>
                    <div class="col-md-2 text-md-end">
                        <span class="badge bg-white text-success px-3 py-2 fw-bold" id="selectedCountBadge">0 Selected</span>
                    </div>
                </div>
            </div>

            <div class="import-card">
                <div class="p-3 bg-light border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <form method="GET" action="{{ route('restaurant.whatsapp.campaigns.import_customers', $campaign->id) }}" class="d-flex gap-2">
                        <input type="text" name="search" class="form-control form-control-sm" style="min-width: 240px;"
                               placeholder="Search customer name or phone..." value="{{ $search }}">
                        <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-search"></i></button>
                        @if($search !== '')
                            <a href="{{ route('restaurant.whatsapp.campaigns.import_customers', $campaign->id) }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                        @endif
                    </form>

                    <div class="d-flex align-items-center gap-2">
                        <button type="button" id="btnImportSelected" class="btn btn-success fw-semibold"
                                onclick="importSelectedCustomers()" {{ $remainingSlots <= 0 ? 'disabled' : '' }}>
                            <i class="fas fa-file-import me-1"></i> Import Selected (<span id="btnSelectedCount">0</span>)
                        </button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 44px;" class="text-center">
                                    <input type="checkbox" class="form-check-input" id="checkAllCustomers"
                                           onchange="toggleSelectAllCustomers(this)" {{ $remainingSlots <= 0 ? 'disabled' : '' }}>
                                </th>
                                <th>Customer Name</th>
                                <th>Phone Number</th>
                                <th>Status</th>
                                <th class="text-center">Quick Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($customers as $idx => $cust)
                                <tr class="{{ $cust['already_added'] ? 'row-added' : '' }}" data-phone="{{ $cust['phone'] }}">
                                    <td class="text-center">
                                        <input type="checkbox"
                                               class="form-check-input customer-checkbox"
                                               data-name="{{ $cust['name'] }}"
                                               data-phone="{{ $cust['phone'] }}"
                                               onchange="updateSelectedCounter()"
                                               {{ ($cust['already_added'] || $remainingSlots <= 0) ? 'disabled' : '' }}>
                                    </td>
                                    <td class="fw-semibold text-dark">{{ $cust['name'] }}</td>
                                    <td class="fw-semibold text-primary">{{ $cust['phone'] }}</td>
                                    <td>
                                        @if($cust['already_added'])
                                            <span class="badge bg-success"><i class="fas fa-check me-1"></i> Already in Campaign</span>
                                        @else
                                            <span class="badge bg-light text-dark border">Available</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if($cust['already_added'])
                                            <button type="button" class="btn btn-sm btn-outline-secondary" disabled>Imported</button>
                                        @else
                                            <button type="button" class="btn btn-sm btn-outline-success fw-semibold single-import-btn"
                                                    onclick="importSingleCustomer(@js($cust['name']), @js($cust['phone']), this)"
                                                    {{ $remainingSlots <= 0 ? 'disabled' : '' }}>
                                                <i class="fas fa-plus me-1"></i> Import
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">
                                        No existing customers with phone numbers found for this restaurant.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    @include('includes.script')
    <script>
        let remainingSlots = {{ (int) $remainingSlots }};
        const IMPORT_URL = @json(route('restaurant.whatsapp.campaigns.import_customers.store', $campaign->id));
        const USERS_PAGE_URL = @json(route('restaurant.whatsapp.campaigns.users', $campaign->id));
        const CSRF_TOKEN = @json(csrf_token());

        function showImportAlert(msg, type) {
            document.getElementById('importAlertHolder').innerHTML = `
                <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                    ${msg}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>`;
        }

        function updateSelectedCounter() {
            const checked = document.querySelectorAll('.customer-checkbox:checked:not(:disabled)');
            const count = checked.length;
            document.getElementById('selectedCountBadge').textContent = count + ' Selected';
            document.getElementById('btnSelectedCount').textContent = count;
            document.getElementById('btnImportSelected').disabled = count === 0 || remainingSlots <= 0;
        }

        function toggleSelectAllCustomers(master) {
            const boxes = Array.from(document.querySelectorAll('.customer-checkbox:not(:disabled)'));
            if (master.checked) {
                let selected = 0;
                boxes.forEach(cb => {
                    if (selected < remainingSlots) {
                        cb.checked = true;
                        selected++;
                    } else {
                        cb.checked = false;
                    }
                });
                if (boxes.length > remainingSlots) {
                    showImportAlert(`Only ${remainingSlots} slot(s) remaining in this campaign. Selected first ${remainingSlots} customer(s).`, 'info');
                }
            } else {
                boxes.forEach(cb => cb.checked = false);
            }
            updateSelectedCounter();
        }

        async function sendImportRequest(customers) {
            const res = await fetch(IMPORT_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ customers }),
            });
            return res.json();
        }

        async function importSingleCustomer(name, phone, btn) {
            if (remainingSlots <= 0) {
                showImportAlert('Campaign message limit reached.', 'warning');
                return;
            }
            btn.disabled = true;
            try {
                const data = await sendImportRequest([{ name, phone }]);
                showImportAlert(data.message || 'Imported!', data.success ? 'success' : 'warning');
                if (data.success) {
                    window.location.href = data.redirect_url || USERS_PAGE_URL;
                } else {
                    btn.disabled = false;
                }
            } catch (e) {
                showImportAlert('Failed to import customer.', 'danger');
                btn.disabled = false;
            }
        }

        async function importSelectedCustomers() {
            const checked = Array.from(document.querySelectorAll('.customer-checkbox:checked:not(:disabled)'));
            if (checked.length === 0) return;

            const customers = checked.slice(0, remainingSlots).map(cb => ({
                name: cb.getAttribute('data-name'),
                phone: cb.getAttribute('data-phone'),
            }));

            const btn = document.getElementById('btnImportSelected');
            btn.disabled = true;
            try {
                const data = await sendImportRequest(customers);
                showImportAlert(data.message || 'Customers imported!', data.success ? 'success' : 'warning');
                if (data.success) {
                    window.location.href = data.redirect_url || USERS_PAGE_URL;
                } else {
                    btn.disabled = false;
                }
            } catch (e) {
                showImportAlert('Failed to import selected customers.', 'danger');
                btn.disabled = false;
            }
        }
    </script>
</body>
</html>
