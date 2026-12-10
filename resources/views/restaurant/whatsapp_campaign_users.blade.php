<!DOCTYPE html>
<html lang="en">
<head>
    <title>Campaign Users — {{ $campaign->campaign_name }} | {{ $restaurant->name ?? 'Restaurant' }}</title>
    @include('includes.style')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    <style>
        .campaign-hero {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: #ffffff;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.14);
        }
        .premium-card {
            background: #ffffff;
            border-radius: 14px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 2px 12px rgba(15, 23, 42, 0.05);
        }
        .nav-pills .nav-link {
            border-radius: 10px;
            font-weight: 600;
            color: #475569;
            padding: 10px 18px;
        }
        .nav-pills .nav-link.active {
            background: #059669;
            color: #ffffff;
        }
        .upload-dropzone {
            border: 2px dashed #cbd5e1;
            border-radius: 12px;
            background: #f8fafc;
            padding: 22px;
            transition: border-color 0.2s ease, background 0.2s ease;
        }
        .upload-dropzone:hover {
            border-color: #059669;
            background: #ecfdf5;
        }
    </style>
</head>
<body data-pc-preset="preset-1" data-pc-direction="ltr" data-pc-theme="light">
    @include('includes.sidebar')

    <div class="pc-container">
        <div class="pc-content">
            <!-- Header -->
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                <div>
                    <a href="{{ route('restaurant.whatsapp.campaigns.index') }}" class="text-decoration-none small fw-semibold text-primary">
                        <i class="fas fa-arrow-left me-1"></i> Back to WhatsApp Campaigns
                    </a>
                    <h4 class="mb-0 mt-1 fw-bold"><i class="fas fa-users text-success me-2"></i>Campaign Recipients — {{ $campaign->campaign_name }}</h4>
                </div>
                <a href="{{ route('restaurant.whatsapp.campaigns.import_customers', $campaign->id) }}"
                   class="btn btn-success fw-semibold">
                    <i class="fas fa-address-book me-1"></i> Import Existing Customers
                </a>
            </div>

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <ul class="mb-0 ps-3">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <!-- Campaign Limit Progress Card -->
            @php
                $limit = max(1, (int) $campaign->message_count);
                $pct = min(100, round(($currentCount / $limit) * 100, 1));
            @endphp
            <div class="campaign-hero mb-4">
                <div class="row g-3 align-items-center">
                    <div class="col-md-4">
                        <small class="text-white-50 text-uppercase">Campaign Capacity</small>
                        <h3 class="fw-bold text-white mb-0">{{ number_format($currentCount) }} / {{ number_format($campaign->message_count) }} <small class="fs-6 fw-normal text-white-50">users</small></h3>
                    </div>
                    <div class="col-md-4">
                        <small class="text-white-50 text-uppercase">Remaining Slots</small>
                        <h3 class="fw-bold {{ $remainingSlots > 0 ? 'text-success' : 'text-warning' }} mb-0">{{ number_format($remainingSlots) }}</h3>
                    </div>
                    <div class="col-md-4">
                        <div class="d-flex justify-content-between small text-white-50 mb-1">
                            <span>Slot Usage</span>
                            <span>{{ $pct }}%</span>
                        </div>
                        <div class="progress" style="height: 10px; background: rgba(255,255,255,0.16); border-radius: 999px;">
                            <div class="progress-bar bg-success" role="progressbar" style="width: {{ $pct }}%;"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Add / Bulk Upload / Import Tabs -->
            <div class="premium-card p-4 mb-4">
                <ul class="nav nav-pills gap-2 mb-4" id="campaignUserTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link {{ $errors->has('file') ? '' : 'active' }}" id="tab-manual-btn" data-bs-toggle="pill" data-bs-target="#tab-manual" type="button" role="tab">
                            <i class="fas fa-user-plus me-1"></i> Add Manually
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link {{ $errors->has('file') ? 'active' : '' }}" id="tab-bulk-btn" data-bs-toggle="pill" data-bs-target="#tab-bulk" type="button" role="tab">
                            <i class="fas fa-file-upload me-1"></i> Bulk Upload (Name &amp; Phone)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <a class="nav-link border border-success text-success"
                           href="{{ route('restaurant.whatsapp.campaigns.import_customers', $campaign->id) }}">
                            <i class="fas fa-address-book me-1"></i> Import Existing Customers
                        </a>
                    </li>
                </ul>

                <div class="tab-content">
                    <!-- Tab 1: Add Manually -->
                    <div class="tab-pane fade {{ $errors->has('file') ? '' : 'show active' }}" id="tab-manual" role="tabpanel">
                        @if($remainingSlots <= 0)
                            <div class="alert alert-warning mb-0">
                                <i class="fas fa-exclamation-circle me-1"></i>
                                Campaign message limit ({{ number_format($campaign->message_count) }}) has been reached. Remove a user to add someone else.
                            </div>
                        @else
                            <form method="POST" action="{{ route('restaurant.whatsapp.campaigns.users.store', $campaign->id) }}" class="row g-3 align-items-end">
                                @csrf
                                <div class="col-md-5">
                                    <label class="form-label fw-semibold">Customer Name <span class="text-danger">*</span></label>
                                    <input type="text" name="name" class="form-control" value="{{ old('name') }}" required maxlength="255" placeholder="e.g. Rahul Sharma">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold">Phone Number <span class="text-danger">*</span></label>
                                    <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" required maxlength="30" placeholder="e.g. 9876543210">
                                </div>
                                <div class="col-md-3">
                                    <button type="submit" class="btn btn-success w-100 fw-semibold">
                                        <i class="fas fa-plus me-1"></i> Add User
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>

                    <!-- Tab 2: Bulk Upload -->
                    <div class="tab-pane fade {{ $errors->has('file') ? 'show active' : '' }}" id="tab-bulk" role="tabpanel">
                        @if($remainingSlots <= 0)
                            <div class="alert alert-warning mb-0">
                                <i class="fas fa-exclamation-circle me-1"></i>
                                Campaign message limit ({{ number_format($campaign->message_count) }}) has been reached. Remove users before uploading more.
                            </div>
                        @else
                            <form method="POST" action="{{ route('restaurant.whatsapp.campaigns.users.bulk', $campaign->id) }}" enctype="multipart/form-data">
                                @csrf
                                <div class="upload-dropzone">
                                    <div class="row g-3 align-items-center">
                                        <div class="col-md-8">
                                            <label class="form-label fw-bold mb-1">Upload CSV or Excel File (.csv, .xlsx, .xls)</label>
                                            <p class="text-muted small mb-2">
                                                File must contain only 2 columns: <strong>Name</strong> (Column A) and <strong>Phone</strong> (Column B). Duplicate phone numbers and entries beyond your limit ({{ number_format($remainingSlots) }} slots left) will be skipped automatically.
                                            </p>
                                            <input type="file" name="file" accept=".csv,.txt,.xlsx,.xls" class="form-control" required>
                                        </div>
                                        <div class="col-md-4 d-flex flex-column gap-2">
                                            <button type="submit" class="btn btn-success fw-semibold">
                                                <i class="fas fa-cloud-upload-alt me-1"></i> Upload &amp; Import
                                            </button>
                                            <a href="{{ route('restaurant.whatsapp.campaigns.sample_csv') }}" class="btn btn-outline-secondary btn-sm">
                                                <i class="fas fa-download me-1"></i> Download Sample CSV
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Added Campaign Users Table -->
            <div class="premium-card overflow-hidden">
                <div class="p-3 bg-light border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-list text-primary me-2"></i>Added Campaign Users ({{ number_format($currentCount) }})</h6>
                    <form method="GET" action="{{ route('restaurant.whatsapp.campaigns.users', $campaign->id) }}" class="d-flex gap-2">
                        <input type="text" name="search" class="form-control form-control-sm" style="min-width: 220px;"
                               placeholder="Search name or phone..." value="{{ $search }}">
                        <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-search"></i></button>
                        @if($search !== '')
                            <a href="{{ route('restaurant.whatsapp.campaigns.users', $campaign->id) }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                        @endif
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Phone Number</th>
                                <th>Source</th>
                                <th>Added On</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($users as $idx => $u)
                                <tr>
                                    <td class="small text-muted">{{ $users->firstItem() + $idx }}</td>
                                    <td class="fw-semibold text-dark">{{ $u->name }}</td>
                                    <td class="fw-semibold text-primary">{{ $u->phone }}</td>
                                    <td>
                                        @if($u->source === 'bulk_upload')
                                            <span class="badge bg-info text-dark">Bulk Upload</span>
                                        @elseif($u->source === 'existing_customer')
                                            <span class="badge bg-success">Existing Customer</span>
                                        @else
                                            <span class="badge bg-secondary">Manual</span>
                                        @endif
                                    </td>
                                    <td class="small text-muted">{{ $u->created_at ? $u->created_at->format('d M Y, h:i A') : '' }}</td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-outline-primary me-1"
                                                onclick="openEditUserModal({{ $u->id }}, @js($u->name), @js($u->phone))">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <form method="POST" action="{{ route('restaurant.whatsapp.campaigns.users.destroy', [$campaign->id, $u->id]) }}"
                                              class="d-inline" onsubmit="return confirm('Remove this user from the campaign?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">
                                        No users added yet. Add manually, bulk upload a CSV/Excel file, or import existing customers.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($users->hasPages())
                    <div class="p-3 border-top">
                        {{ $users->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div class="modal fade" id="editCampaignUserModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" id="editCampaignUserForm" class="modal-content">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Edit Campaign User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Name</label>
                        <input type="text" name="name" id="editUserName" class="form-control" required maxlength="255">
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-semibold">Phone Number</label>
                        <input type="text" name="phone" id="editUserPhone" class="form-control" required maxlength="30">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-semibold">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    @include('includes.script')
    <script>
        function openEditUserModal(userId, name, phone) {
            const baseUrl = @json(url('admin/whatsapp-campaigns/' . $campaign->id . '/users'));
            document.getElementById('editCampaignUserForm').action = baseUrl + '/' + userId;
            document.getElementById('editUserName').value = name;
            document.getElementById('editUserPhone').value = phone;
            new bootstrap.Modal(document.getElementById('editCampaignUserModal')).show();
        }
    </script>
</body>
</html>
