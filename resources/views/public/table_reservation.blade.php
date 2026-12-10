<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reserve a Table | {{ $restaurant->name }}</title>
    <link rel="shortcut icon" href="{{ asset('fav_web.png') }}">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --brand-dark: #0f172a;
            --brand-accent: #d97706;
            --brand-accent-light: #fef3c7;
            --surface: #ffffff;
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: radial-gradient(circle at top right, #1e293b 0%, #0f172a 55%, #020617 100%);
            min-height: 100vh;
            color: #0f172a;
            padding: 32px 14px;
        }
        .reservation-shell {
            max-width: 1040px;
            margin: 0 auto;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 30px 70px rgba(0, 0, 0, 0.45);
            background: var(--surface);
        }
        .brand-panel {
            background: linear-gradient(155deg, #0f172a 0%, #1e293b 65%, #334155 100%);
            color: #ffffff;
            padding: 42px 34px;
            position: relative;
        }
        .brand-panel::after {
            content: '';
            position: absolute;
            bottom: -60px;
            right: -60px;
            width: 220px;
            height: 220px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(217, 119, 6, 0.25), transparent 70%);
            pointer-events: none;
        }
        .serif-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 2.3rem;
            line-height: 1.1;
            font-weight: 700;
        }
        .info-pill {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 14px;
            padding: 14px 16px;
            margin-bottom: 14px;
        }
        .form-panel {
            padding: 42px 36px;
            background: #ffffff;
        }
        .form-label {
            font-weight: 600;
            font-size: 0.85rem;
            color: #334155;
            margin-bottom: 6px;
        }
        .form-control {
            border-radius: 12px;
            border: 1.5px solid #e2e8f0;
            padding: 11px 14px;
            font-size: 0.95rem;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }
        .form-control:focus {
            border-color: #d97706;
            box-shadow: 0 0 0 4px rgba(217, 119, 6, 0.12);
        }
        .btn-reserve {
            background: linear-gradient(135deg, #d97706 0%, #b45309 100%);
            border: none;
            color: #ffffff;
            border-radius: 12px;
            padding: 13px 24px;
            font-weight: 700;
            font-size: 1rem;
            letter-spacing: 0.3px;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .btn-reserve:hover {
            transform: translateY(-1px);
            box-shadow: 0 12px 24px rgba(217, 119, 6, 0.28);
            color: #ffffff;
        }
        .rest-logo {
            width: 68px;
            height: 68px;
            border-radius: 16px;
            object-fit: cover;
            border: 2px solid rgba(255, 255, 255, 0.25);
            background: #ffffff;
        }
    </style>
</head>
<body>
    <div class="reservation-shell">
        <div class="row g-0">
            <!-- Left Restaurant Showcase -->
            <div class="col-lg-5 brand-panel d-flex flex-column justify-content-between">
                <div>
                    <span class="badge rounded-pill px-3 py-2 mb-3" style="background: rgba(217,119,6,0.22); color: #fbbf24; font-weight: 600;">
                        <i class="fas fa-concierge-bell me-1"></i> Table Reservation
                    </span>

                    <div class="d-flex align-items-center gap-3 mb-3">
                        @if(!empty($restaurant->logo))
                            <img src="{{ asset('storage/restaurant/' . $restaurant->logo) }}" alt="{{ $restaurant->name }}" class="rest-logo">
                        @else
                            <div class="rest-logo d-flex align-items-center justify-content-center text-warning fs-3" style="background: rgba(255,255,255,0.1);">
                                <i class="fas fa-utensils"></i>
                            </div>
                        @endif
                        <div>
                            <h1 class="serif-title text-white mb-0">{{ $restaurant->name }}</h1>
                            <small class="text-white-50">{{ $restaurant->restaurant_id_unique }}</small>
                        </div>
                    </div>

                    <p class="text-white-50 small mb-4">
                        Book your table in advance for a seamless, memorable dining experience. Our team will confirm your table shortly.
                    </p>

                    <div class="info-pill">
                        <div class="small text-white-50 mb-1"><i class="fas fa-map-marker-alt text-warning me-2"></i>Restaurant Address</div>
                        <div class="fw-semibold text-white small">
                            {{ $restaurant->address ?: 'Address not updated' }}
                            @if(!empty($restaurant->pincode))
                                — {{ $restaurant->pincode }}
                            @endif
                        </div>
                    </div>

                    @if(!empty($restaurantPhone))
                    <div class="info-pill">
                        <div class="small text-white-50 mb-1"><i class="fas fa-phone-alt text-warning me-2"></i>Phone Number</div>
                        <a href="tel:{{ $restaurantPhone }}" class="fw-semibold text-white text-decoration-none">
                            {{ $restaurantPhone }}
                        </a>
                    </div>
                    @endif
                </div>

                <div class="pt-3 border-top border-white border-opacity-10 small text-white-50">
                    <i class="fas fa-shield-check text-warning me-1"></i> Instant reservation request &bull; Status starts as Pending
                </div>
            </div>

            <!-- Right Form Panel -->
            <div class="col-lg-7 form-panel">
                @if(session('reservation_success'))
                    @php $conf = session('reservation_success'); @endphp
                    <div class="alert alert-success border-0 shadow-sm p-4 mb-4" style="border-radius: 16px; background: #ecfdf5;">
                        <div class="d-flex align-items-start gap-3">
                            <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
                                <i class="fas fa-check fs-5"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold text-success mb-1">Reservation Request Sent!</h5>
                                <p class="mb-2 small text-dark">
                                    Thank you, <strong>{{ $conf['customer_name'] }}</strong>. Your request <strong>#{{ $conf['code'] }}</strong> for
                                    <strong>{{ $conf['guests'] }} {{ Str::plural('guest', $conf['guests']) }}</strong> on
                                    <strong>{{ $conf['date'] }}</strong> at <strong>{{ $conf['time'] }}</strong> is currently <span class="badge bg-warning text-dark">Pending</span>.
                                </p>
                                <small class="text-muted">The restaurant will review and confirm your table shortly.</small>
                            </div>
                        </div>
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger border-0 mb-4" style="border-radius: 12px;">
                        <ul class="mb-0 ps-3 small">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <h4 class="fw-bold mb-1">Book Your Table</h4>
                <p class="text-muted small mb-4">Fill in your preferred date, time, and party size below.</p>

                <form method="POST" action="{{ route('public.reservation.store', $restaurant->restaurant_id_unique) }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Name Of The Customer <span class="text-danger">*</span></label>
                            <input type="text" name="customer_name" class="form-control" value="{{ old('customer_name') }}"
                                   required maxlength="255" placeholder="Enter your full name">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Phone Number <span class="text-danger">*</span></label>
                            <input type="tel" name="customer_phone" class="form-control" value="{{ old('customer_phone') }}"
                                   required maxlength="30" placeholder="e.g. 9876543210">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Date <span class="text-danger">*</span></label>
                            <input type="date" name="reservation_date" class="form-control"
                                   value="{{ old('reservation_date', date('Y-m-d')) }}" min="{{ date('Y-m-d') }}" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Preferred Time <span class="text-danger">*</span></label>
                            <input type="time" name="preferred_time" class="form-control"
                                   value="{{ old('preferred_time', '19:30') }}" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">No Of People Coming <span class="text-danger">*</span></label>
                            <input type="number" name="guest_count" class="form-control"
                                   value="{{ old('guest_count', 2) }}" min="1" max="200" required>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Any Special Message <span class="text-muted fw-normal">(Optional)</span></label>
                            <textarea name="special_message" rows="3" class="form-control" maxlength="1000"
                                      placeholder="Birthday celebration, window seat preference, high chair needed, etc.">{{ old('special_message') }}</textarea>
                        </div>

                        <div class="col-12 pt-2">
                            <button type="submit" class="btn btn-reserve w-100">
                                <i class="fas fa-calendar-check me-2"></i> Send Reservation Request
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
