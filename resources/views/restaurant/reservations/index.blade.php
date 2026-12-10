<!DOCTYPE html>
<html lang="en">
<head>
    <title>Restaurant Reservations | {{ $restaurant->name ?? 'Restaurant' }}</title>
    @include('includes.style')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    <style>
        .res-card {
            background: #ffffff;
            border-radius: 14px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.05);
        }
        .link-banner {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: #ffffff;
            border-radius: 14px;
            padding: 18px 22px;
        }
        .status-pill {
            font-weight: 600;
            font-size: 0.78rem;
            padding: 5px 12px;
            border-radius: 999px;
        }
    </style>
</head>
<body data-pc-preset="preset-1" data-pc-direction="ltr" data-pc-theme="light">
    @include('includes.sidebar')

    <div class="pc-container">
        <div class="pc-content">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                <div>
                    <h4 class="mb-1 fw-bold"><i class="fas fa-calendar-check text-primary me-2"></i>Restaurant Reservations</h4>
                    <p class="text-muted mb-0 small">Review customer table reservation requests, assign tables, and allot guests directly to billing.</p>
                </div>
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
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if($publicUrl)
            <div class="link-banner mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <small class="text-white-50 text-uppercase fw-semibold d-block">Public Table Reservation Link</small>
                    <span class="fw-semibold text-warning" id="publicReserveUrl">{{ $publicUrl }}</span>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-light" onclick="copyReserveLink()">
                        <i class="fas fa-copy me-1"></i> Copy Link
                    </button>
                    <a href="{{ $publicUrl }}" target="_blank" class="btn btn-sm btn-warning fw-semibold">
                        <i class="fas fa-external-link-alt me-1"></i> Open Page
                    </a>
                </div>
            </div>
            @endif

            <!-- Status Filter Tabs + Search -->
            <div class="res-card p-3 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex flex-wrap gap-2">
                    @foreach(['' => 'All (' . $counts['all'] . ')', 'Pending' => 'Pending (' . $counts['Pending'] . ')', 'Accepted' => 'Accepted (' . $counts['Accepted'] . ')', 'Allotted' => 'Allotted (' . $counts['Allotted'] . ')', 'Rejected' => 'Rejected (' . $counts['Rejected'] . ')'] as $st => $label)
                        <a href="{{ route('restaurant.reservations.index', array_filter(['status' => $st, 'search' => $search])) }}"
                           class="btn btn-sm {{ $statusFilter === $st ? 'btn-primary' : 'btn-outline-secondary' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>

                <form method="GET" action="{{ route('restaurant.reservations.index') }}" class="d-flex gap-2">
                    @if($statusFilter !== '')
                        <input type="hidden" name="status" value="{{ $statusFilter }}">
                    @endif
                    <input type="text" name="search" class="form-control form-control-sm" style="min-width: 210px;"
                           placeholder="Search customer, phone, code..." value="{{ $search }}">
                    <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-search"></i></button>
                </form>
            </div>

            <!-- Reservations Table -->
            <div class="res-card overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Code</th>
                                <th>Customer</th>
                                <th>Date &amp; Time</th>
                                <th class="text-center">People</th>
                                <th>Table</th>
                                <th>Status</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($reservations as $res)
                                <tr>
                                    <td class="fw-bold text-primary">{{ $res->reservation_code ?? ('#' . $res->id) }}</td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $res->customer_name }}</div>
                                        <small class="text-muted"><i class="fas fa-phone-alt me-1"></i>{{ $res->customer_phone }}</small>
                                    </td>
                                    <td>
                                        <div class="fw-semibold">{{ $res->reservation_date ? $res->reservation_date->format('d M Y') : '' }}</div>
                                        <small class="text-muted"><i class="far fa-clock me-1"></i>{{ $res->formatted_time }}</small>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-dark border">{{ $res->guest_count }}</span>
                                    </td>
                                    <td>
                                        @if($res->table)
                                            <span class="badge bg-info text-dark">{{ $res->table->name }}</span>
                                        @else
                                            <span class="text-muted small">Not assigned</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($res->status === 'Pending')
                                            <span class="status-pill bg-warning text-dark">Pending</span>
                                        @elseif($res->status === 'Accepted')
                                            <span class="status-pill bg-success text-white">Accepted</span>
                                        @elseif($res->status === 'Allotted')
                                            <span class="status-pill bg-primary text-white">Allotted</span>
                                        @else
                                            <span class="status-pill bg-danger text-white">Rejected</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="d-inline-flex gap-1 flex-wrap justify-content-center">
                                            <a href="{{ route('restaurant.reservations.show', $res->id) }}"
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye me-1"></i> View
                                            </a>

                                            @if($res->status === 'Accepted' && $res->table_id)
                                                <form method="POST" action="{{ route('restaurant.reservations.allot', $res->id) }}" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-success fw-semibold">
                                                        <i class="fas fa-chair me-1"></i> Allot
                                                    </button>
                                                </form>
                                            @endif

                                            <form method="POST" action="{{ route('restaurant.reservations.destroy', $res->id) }}"
                                                  class="d-inline" onsubmit="return confirm('Delete this reservation?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">
                                        No table reservations found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($reservations->hasPages())
                    <div class="p-3 border-top">
                        {{ $reservations->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    @include('includes.script')
    <script>
        function copyReserveLink() {
            const url = document.getElementById('publicReserveUrl')?.textContent?.trim();
            if (!url) return;
            navigator.clipboard.writeText(url).then(() => {
                alert('Reservation link copied!');
            });
        }
    </script>
</body>
</html>
