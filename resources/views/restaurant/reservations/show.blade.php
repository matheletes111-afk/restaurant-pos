<!DOCTYPE html>
<html lang="en">
<head>
    <title>Reservation #{{ $reservation->reservation_code ?? $reservation->id }} | {{ $restaurant->name ?? 'Restaurant' }}</title>
    @include('includes.style')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    <style>
        .detail-card {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.06);
        }
    </style>
</head>
<body data-pc-preset="preset-1" data-pc-direction="ltr" data-pc-theme="light">
    @include('includes.sidebar')

    <div class="pc-container">
        <div class="pc-content">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                <div>
                    <a href="{{ route('restaurant.reservations.index') }}" class="text-decoration-none small fw-semibold text-primary">
                        <i class="fas fa-arrow-left me-1"></i> Back to Restaurant Reservations
                    </a>
                    <h4 class="mb-0 mt-1 fw-bold">
                        Reservation {{ $reservation->reservation_code ?? ('#' . $reservation->id) }}
                        @if($reservation->status === 'Pending')
                            <span class="badge bg-warning text-dark ms-2">Pending</span>
                        @elseif($reservation->status === 'Accepted')
                            <span class="badge bg-success ms-2">Accepted</span>
                        @elseif($reservation->status === 'Allotted')
                            <span class="badge bg-primary ms-2">Allotted</span>
                        @else
                            <span class="badge bg-danger ms-2">Rejected</span>
                        @endif
                    </h4>
                </div>

                @if($reservation->status === 'Accepted' && $reservation->table_id)
                    <form method="POST" action="{{ route('restaurant.reservations.allot', $reservation->id) }}">
                        @csrf
                        <button type="submit" class="btn btn-success fw-semibold px-4">
                            <i class="fas fa-chair me-2"></i> Allot Table ({{ optional($reservation->table)->name }}) &amp; Open Billing
                        </button>
                    </form>
                @endif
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

            <div class="detail-card p-4">
                <form method="POST" action="{{ route('restaurant.reservations.update', $reservation->id) }}" id="reservationDetailForm">
                    @csrf
                    <input type="hidden" name="action_type" id="reservationActionType" value="save">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Customer Name <span class="text-danger">*</span></label>
                            <input type="text" name="customer_name" class="form-control"
                                   value="{{ old('customer_name', $reservation->customer_name) }}" required maxlength="255">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Phone Number <span class="text-danger">*</span></label>
                            <input type="text" name="customer_phone" class="form-control"
                                   value="{{ old('customer_phone', $reservation->customer_phone) }}" required maxlength="30">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Date <span class="text-danger">*</span></label>
                            <input type="date" name="reservation_date" class="form-control"
                                   value="{{ old('reservation_date', $reservation->reservation_date ? $reservation->reservation_date->format('Y-m-d') : '') }}" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Preferred Time <span class="text-danger">*</span></label>
                            <input type="time" name="preferred_time" class="form-control"
                                   value="{{ old('preferred_time', $reservation->preferred_time) }}" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">No. Of People Coming <span class="text-danger">*</span></label>
                            <input type="number" name="guest_count" class="form-control"
                                   value="{{ old('guest_count', $reservation->guest_count) }}" min="1" max="200" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Customer Special Message</label>
                            <textarea name="special_message" rows="3" class="form-control" maxlength="1000">{{ old('special_message', $reservation->special_message) }}</textarea>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Restaurant Remarks</label>
                            <textarea name="restaurant_remarks" rows="3" class="form-control" maxlength="1000"
                                      placeholder="Internal notes, table preferences, rejection reason, etc.">{{ old('restaurant_remarks', $reservation->restaurant_remarks) }}</textarea>
                        </div>

                        <div class="col-md-6" id="tableSelectWrapper">
                            <label class="form-label fw-semibold">Assign Table <span class="text-muted small">(Required when Accepting)</span></label>
                            <select name="table_id" id="reservationTableSelect" class="form-select">
                                <option value="">-- Select Table --</option>
                                @foreach($tables as $tbl)
                                    <option value="{{ $tbl->id }}" {{ (string) old('table_id', $reservation->table_id) === (string) $tbl->id ? 'selected' : '' }}>
                                        {{ $tbl->name }}
                                        @if($tbl->category) ({{ $tbl->category->name }}) @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <button type="submit" class="btn btn-outline-primary fw-semibold" onclick="submitReservationAction('save')">
                            <i class="fas fa-save me-1"></i> Save Changes
                        </button>

                        <div class="d-flex flex-wrap gap-2">
                            @if($reservation->status !== 'Allotted')
                                <button type="button" class="btn btn-danger fw-semibold" onclick="submitReservationAction('reject')">
                                    <i class="fas fa-times-circle me-1"></i> Reject
                                </button>
                                <button type="button" class="btn btn-success fw-semibold" onclick="submitReservationAction('accept')">
                                    <i class="fas fa-check-circle me-1"></i> Accept &amp; Assign Table
                                </button>
                            @endif
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @include('includes.script')
    <script>
        function submitReservationAction(action) {
            document.getElementById('reservationActionType').value = action;
            const tableSelect = document.getElementById('reservationTableSelect');
            if (action === 'accept') {
                if (!tableSelect.value) {
                    alert('Please select a table before accepting this reservation.');
                    tableSelect.focus();
                    return;
                }
            }
            if (action === 'save') {
                return; // normal submit button
            }
            document.getElementById('reservationDetailForm').submit();
        }
    </script>
</body>
</html>
