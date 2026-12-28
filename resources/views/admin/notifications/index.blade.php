@extends('layouts.app')

@section('title')
<title>Admin || Restaurant Notifications</title>
@endsection

@section('style')
@include('includes.style')
<style>
  .notif-shell {
    max-width: 1400px;
    margin: 0 auto;
  }
  .notif-header {
    background: #0F172A;
    color: #F8FAFC;
    border-radius: 14px;
    padding: 20px 24px;
    border-bottom: 3px solid #EA580C;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    margin-bottom: 22px;
  }
  .notif-header h1 {
    font-size: 1.35rem;
    font-weight: 700;
    margin: 0 0 4px;
    color: #FFFFFF;
  }
  .notif-header p {
    margin: 0;
    font-size: 0.85rem;
    color: rgba(248, 250, 252, 0.78);
  }
  .notif-card {
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    border-radius: 14px;
    box-shadow: 0 4px 16px rgba(15, 23, 42, 0.05);
    overflow: hidden;
  }
  .notif-card-head {
    padding: 15px 20px;
    background: #F8FAFC;
    border-bottom: 1px solid #E2E8F0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
  }
  .notif-card-head h5 {
    margin: 0;
    font-size: 0.98rem;
    font-weight: 700;
    color: #0F172A;
  }
  .notif-card-body {
    padding: 20px;
  }
  .tpl-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
  }
  @media (max-width: 576px) {
    .tpl-grid { grid-template-columns: 1fr; }
  }
  .tpl-option input[type="radio"] {
    position: absolute;
    opacity: 0;
    pointer-events: none;
  }
  .tpl-card {
    display: block;
    border: 2px solid #E2E8F0;
    border-radius: 12px;
    padding: 12px;
    cursor: pointer;
    transition: all 0.18s ease;
    background: #FFFFFF;
    height: 100%;
  }
  .tpl-option input:checked + .tpl-card {
    border-color: #EA580C;
    background: #FFF7ED;
    box-shadow: 0 0 0 2px rgba(234, 88, 12, 0.18);
  }
  .tpl-preview-bar {
    height: 38px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 10px;
    margin-bottom: 10px;
    font-size: 11px;
    font-weight: 700;
    color: #FFFFFF;
  }
  .tpl-preview-bar.classic {
    background: #0F172A;
    border-bottom: 2px solid #EA580C;
  }
  .tpl-preview-bar.modern {
    background: linear-gradient(135deg, #EA580C 0%, #C2410C 100%);
  }
  .recipient-list {
    max-height: 520px;
    overflow-y: auto;
    border: 1px solid #E2E8F0;
    border-radius: 10px;
    background: #FFFFFF;
  }
  .recipient-row {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 10px 14px;
    border-bottom: 1px solid #F1F5F9;
    cursor: pointer;
    transition: background 0.14s ease;
    margin-bottom: 0;
  }
  .recipient-row:last-child {
    border-bottom: none;
  }
  .recipient-row:hover {
    background: #FFF7ED;
  }
  .recipient-row.is-disabled {
    opacity: 0.55;
    cursor: not-allowed;
    background: #F8FAFC;
  }
  .recipient-row input[type="checkbox"] {
    width: 17px;
    height: 17px;
    margin-top: 2px;
    accent-color: #EA580C;
    flex-shrink: 0;
    cursor: pointer;
  }
  .recipient-name {
    font-weight: 600;
    font-size: 0.88rem;
    color: #0F172A;
    line-height: 1.25;
  }
  .recipient-email {
    font-size: 0.78rem;
    color: #475569;
    word-break: break-all;
  }
  .btn-send-notif {
    background: #EA580C;
    border: none;
    color: #FFFFFF;
    font-weight: 700;
    padding: 11px 22px;
    border-radius: 10px;
    transition: background 0.18s ease;
  }
  .btn-send-notif:hover {
    background: #C2410C;
    color: #FFFFFF;
  }
  .log-box {
    background: #0F172A;
    color: #E2E8F0;
    border-radius: 10px;
    padding: 12px 14px;
    font-family: 'Red Hat Mono', monospace;
    font-size: 11.5px;
    max-height: 220px;
    overflow-y: auto;
    line-height: 1.5;
  }
  .log-line-error { color: #FCA5A5; }
  .log-line-warn { color: #FDE68A; }
  .log-line-info { color: #86EFAC; }
</style>
@endsection

@section('body')
@include('includes.sidebar')

<div class="pc-container">
  <div class="pc-content">
    <div class="notif-shell">
      @include('includes.message')

      <div class="notif-header">
        <div>
          <h1><i class="fas fa-bell me-2 text-warning"></i>Restaurant Email Notifications</h1>
          <p>Select restaurants, pick a branded email template with Bill&amp;Bite logo &amp; {{ $supportEmail }}, and dispatch via scalable background queue.</p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
          <span class="badge bg-light text-dark px-3 py-2">
            <i class="fas fa-store me-1 text-warning"></i> {{ $restaurants->count() }} Restaurants ({{ $validEmailCount }} with valid email)
          </span>
          <span class="badge bg-warning text-dark px-3 py-2">
            <i class="fas fa-layer-group me-1"></i> Queue: {{ config('queue.default') }}
          </span>
        </div>
      </div>

      <form action="{{ route('admin.notifications.send') }}" method="POST" enctype="multipart/form-data" id="adminNotifForm">
        @csrf
        <div class="row g-4">
          {{-- LEFT: Email Composer & Template Picker --}}
          <div class="col-lg-7">
            <div class="notif-card mb-4">
              <div class="notif-card-head">
                <h5><i class="fas fa-envelope-open-text me-2 text-warning"></i>Compose Email Notification</h5>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#templatePreviewModal" onclick="updateTemplatePreview()">
                  <i class="fas fa-eye me-1"></i> Preview Email
                </button>
              </div>
              <div class="notif-card-body">
                {{-- 2 Selectable Email Templates --}}
                <div class="mb-4">
                  <label class="form-label fw-bold text-dark mb-2">Select Email Template <span class="text-danger">*</span></label>
                  <div class="tpl-grid">
                    <div class="tpl-option position-relative">
                      <input type="radio" name="template" id="tpl_classic" value="classic" {{ old('template', 'classic') === 'classic' ? 'checked' : '' }}>
                      <label class="tpl-card" for="tpl_classic">
                        <div class="tpl-preview-bar classic">
                          <span>Bill&amp;Bite</span>
                          <span style="font-size:10px;opacity:0.85;">{{ $supportEmail }}</span>
                        </div>
                        <div class="fw-bold text-dark small mb-1">Template 1: Classic Executive</div>
                        <div class="text-muted" style="font-size:11.5px;">Navy header with Bill&amp;Bite logo, clean announcement card &amp; dashboard CTA.</div>
                      </label>
                    </div>

                    <div class="tpl-option position-relative">
                      <input type="radio" name="template" id="tpl_modern" value="modern" {{ old('template') === 'modern' ? 'checked' : '' }}>
                      <label class="tpl-card" for="tpl_modern">
                        <div class="tpl-preview-bar modern">
                          <span>Bill&amp;Bite</span>
                          <span style="font-size:10px;opacity:0.9;">Partner Update</span>
                        </div>
                        <div class="fw-bold text-dark small mb-1">Template 2: Vibrant Announcement</div>
                        <div class="text-muted" style="font-size:11.5px;">Orange gradient hero with Bill&amp;Bite logo, highlighted message box &amp; footer.</div>
                      </label>
                    </div>
                  </div>
                </div>

                {{-- Subject --}}
                <div class="mb-3">
                  <label for="notif_subject" class="form-label fw-bold text-dark">Email Subject <span class="text-danger">*</span></label>
                  <input type="text" name="subject" id="notif_subject" class="form-control @error('subject') is-invalid @enderror"
                         value="{{ old('subject') }}" placeholder="e.g. Important System Update & New Features in Bill&Bite" required>
                  @error('subject')
                    <div class="invalid-feedback">{{ $message }}</div>
                  @enderror
                </div>

                {{-- Message --}}
                <div class="mb-3">
                  <label for="notif_message" class="form-label fw-bold text-dark">Email Message <span class="text-danger">*</span></label>
                  <textarea name="message" id="notif_message" rows="7" class="form-control @error('message') is-invalid @enderror"
                            placeholder="Write your announcement or notification message here..." required>{{ old('message') }}</textarea>
                  @error('message')
                    <div class="invalid-feedback">{{ $message }}</div>
                  @enderror
                </div>

                {{-- Optional Image --}}
                <div class="mb-4">
                  <label for="notif_image" class="form-label fw-bold text-dark">Image Attachment / Banner <span class="text-muted fw-normal">(Optional)</span></label>
                  <input type="file" name="image" id="notif_image" accept="image/jpeg,image/png,image/webp,image/jpg" class="form-control @error('image') is-invalid @enderror">
                  <small class="text-muted d-block mt-1">Supported: JPG, PNG, WEBP (max 4MB). Shown inside the email template.</small>
                  @error('image')
                    <div class="invalid-feedback">{{ $message }}</div>
                  @enderror
                  <div id="imagePreviewWrap" class="mt-2 d-none">
                    <img id="imagePreviewEl" src="" alt="Preview" style="max-height:140px;border-radius:8px;border:1px solid #CBD5E1;">
                    <button type="button" class="btn btn-sm btn-outline-danger ms-2" onclick="clearNotifImage()">Remove</button>
                  </div>
                </div>

                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pt-2 border-top">
                  <div class="text-muted small">
                    Selected recipients: <strong id="selectedCountBadge" class="text-dark">0</strong>
                  </div>
                  <button type="submit" class="btn btn-send-notif" id="sendNotifBtn">
                    <i class="fas fa-paper-plane me-2"></i>Send Notification
                  </button>
                </div>
              </div>
            </div>
          </div>

          {{-- RIGHT: All Restaurants List with Check All / Uncheck All & Individual Checkboxes --}}
          <div class="col-lg-5">
            <div class="notif-card">
              <div class="notif-card-head">
                <h5><i class="fas fa-store me-2 text-warning"></i>Select Restaurants</h5>
                <div class="d-flex gap-2">
                  <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" id="checkAllBtn">
                    <i class="fas fa-check-double me-1"></i>Check All
                  </button>
                  <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold" id="uncheckAllBtn">
                    <i class="fas fa-times me-1"></i>Uncheck All
                  </button>
                </div>
              </div>
              <div class="notif-card-body">
                <div class="input-group input-group-sm mb-3">
                  <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                  <input type="text" id="restaurantSearchInput" class="form-control" placeholder="Search restaurant name or email...">
                </div>

                @error('restaurant_ids')
                  <div class="alert alert-danger py-2 small">{{ $message }}</div>
                @enderror

                <div class="recipient-list" id="recipientList">
                  @forelse($restaurants as $rest)
                    <label class="recipient-row {{ $rest['has_valid_email'] ? '' : 'is-disabled' }}"
                           data-search="{{ strtolower($rest['name'] . ' ' . $rest['email'] . ' ' . $rest['region']) }}">
                      <input type="checkbox"
                             name="restaurant_ids[]"
                             value="{{ $rest['id'] }}"
                             class="restaurant-checkbox"
                             {{ !$rest['has_valid_email'] ? 'disabled' : '' }}
                             {{ in_array($rest['id'], old('restaurant_ids', [])) ? 'checked' : '' }}>
                      <div class="flex-grow-1 min-w-0">
                        <div class="d-flex align-items-center justify-content-between gap-2">
                          <span class="recipient-name">{{ $rest['name'] }}</span>
                          <span class="badge bg-light text-dark border" style="font-size:10px;">{{ $rest['region'] }}</span>
                        </div>
                        <div class="recipient-email">
                          @if($rest['has_valid_email'])
                            <i class="fas fa-envelope text-muted me-1"></i>{{ $rest['email'] }}
                          @else
                            <span class="text-danger"><i class="fas fa-exclamation-circle me-1"></i>No valid email</span>
                          @endif
                        </div>
                      </div>
                    </label>
                  @empty
                    <div class="p-4 text-center text-muted small">No restaurants found.</div>
                  @endforelse
                </div>
              </div>
            </div>
          </div>
        </div>
      </form>

      {{-- Recent Email Delivery Logs --}}
      <div class="notif-card mt-4">
        <div class="notif-card-head">
          <h5><i class="fas fa-file-alt me-2 text-warning"></i>Background Email Delivery Logs (<code>storage/logs/admin_notifications.log</code>)</h5>
          <span class="badge bg-secondary">Latest 30 entries</span>
        </div>
        <div class="notif-card-body">
          @if(!empty($recentLogs))
            <div class="log-box">
              @foreach($recentLogs as $line)
                @php
                  $cls = str_contains($line, '.ERROR:') ? 'log-line-error' : (str_contains($line, '.WARNING:') ? 'log-line-warn' : 'log-line-info');
                @endphp
                <div class="{{ $cls }}">{{ $line }}</div>
              @endforeach
            </div>
          @else
            <div class="text-muted small">No notification logs recorded yet. Delivery &amp; failure logs will appear here automatically.</div>
          @endif
        </div>
      </div>
    </div>
  </div>
</div>

{{-- Template Preview Modal --}}
<div class="modal fade" id="templatePreviewModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Email Template Preview</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-0" id="templatePreviewBody" style="background:#f1f5f9;"></div>
    </div>
  </div>
</div>
@endsection

@section('script')
@include('includes.script')
<script>
(function () {
  var checkboxes = Array.prototype.slice.call(document.querySelectorAll('.restaurant-checkbox:not(:disabled)'));
  var countBadge = document.getElementById('selectedCountBadge');
  var checkAllBtn = document.getElementById('checkAllBtn');
  var uncheckAllBtn = document.getElementById('uncheckAllBtn');
  var searchInput = document.getElementById('restaurantSearchInput');
  var rows = Array.prototype.slice.call(document.querySelectorAll('.recipient-row'));
  var imageInput = document.getElementById('notif_image');
  var imagePreviewWrap = document.getElementById('imagePreviewWrap');
  var imagePreviewEl = document.getElementById('imagePreviewEl');
  var uploadedImageDataUrl = '';

  function updateCount() {
    var count = checkboxes.filter(function (cb) { return cb.checked; }).length;
    if (countBadge) countBadge.textContent = count;
  }

  checkboxes.forEach(function (cb) {
    cb.addEventListener('change', updateCount);
  });

  if (checkAllBtn) {
    checkAllBtn.addEventListener('click', function () {
      rows.forEach(function (row) {
        if (row.style.display === 'none') return;
        var cb = row.querySelector('.restaurant-checkbox:not(:disabled)');
        if (cb) cb.checked = true;
      });
      updateCount();
    });
  }

  if (uncheckAllBtn) {
    uncheckAllBtn.addEventListener('click', function () {
      rows.forEach(function (row) {
        if (row.style.display === 'none') return;
        var cb = row.querySelector('.restaurant-checkbox:not(:disabled)');
        if (cb) cb.checked = false;
      });
      updateCount();
    });
  }

  if (searchInput) {
    searchInput.addEventListener('input', function () {
      var q = this.value.trim().toLowerCase();
      rows.forEach(function (row) {
        var hay = row.getAttribute('data-search') || '';
        row.style.display = (!q || hay.indexOf(q) !== -1) ? '' : 'none';
      });
    });
  }

  if (imageInput) {
    imageInput.addEventListener('change', function () {
      var file = this.files && this.files[0];
      if (!file) {
        uploadedImageDataUrl = '';
        imagePreviewWrap.classList.add('d-none');
        return;
      }
      var reader = new FileReader();
      reader.onload = function (e) {
        uploadedImageDataUrl = e.target.result;
        imagePreviewEl.src = uploadedImageDataUrl;
        imagePreviewWrap.classList.remove('d-none');
      };
      reader.readAsDataURL(file);
    });
  }

  window.clearNotifImage = function () {
    if (imageInput) imageInput.value = '';
    uploadedImageDataUrl = '';
    if (imagePreviewWrap) imagePreviewWrap.classList.add('d-none');
  };

  window.updateTemplatePreview = function () {
    var tpl = (document.querySelector('input[name="template"]:checked') || {}).value || 'classic';
    var subject = (document.getElementById('notif_subject').value || 'Important Notification from Bill&Bite').replace(/</g, '&lt;');
    var msg = (document.getElementById('notif_message').value || 'Your announcement message will appear here.').replace(/</g, '&lt;').replace(/\n/g, '<br>');
    var logo = @json(asset('logo.png'));
    var email = @json($supportEmail);
    var imgHtml = uploadedImageDataUrl
      ? '<div style="margin-bottom:16px;"><img src="' + uploadedImageDataUrl + '" style="width:100%;max-height:220px;object-fit:cover;border-radius:8px;"></div>'
      : '';

    var html = '';
    if (tpl === 'modern') {
      html = '<div style="padding:24px;background:#fff7ed;">' +
        '<div style="max-width:560px;margin:0 auto;background:#fff;border-radius:14px;overflow:hidden;border:1px solid #fed7aa;">' +
          '<div style="background:linear-gradient(135deg,#ea580c,#c2410c);padding:22px;text-align:center;color:#fff;">' +
            '<img src="' + logo + '" style="height:38px;background:#fff;padding:4px 10px;border-radius:8px;margin-bottom:10px;">' +
            '<div style="font-size:11px;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:#ffedd5;">Bill&amp;Bite Partner Update</div>' +
            '<h3 style="margin:6px 0 0;color:#fff;font-weight:800;">' + subject + '</h3>' +
          '</div>' +
          '<div style="padding:22px;">' + imgHtml +
            '<p style="font-weight:600;color:#0f172a;">Dear Sample Restaurant,</p>' +
            '<div style="background:#fffbeb;border:1px solid #fde68a;border-radius:10px;padding:14px;color:#334155;line-height:1.6;">' + msg + '</div>' +
          '</div>' +
          '<div style="background:#0f172a;color:#cbd5e1;padding:14px;text-align:center;font-size:12px;">Email: <span style="color:#fb923c;">' + email + '</span></div>' +
        '</div></div>';
    } else {
      html = '<div style="padding:24px;background:#f1f5f9;">' +
        '<div style="max-width:560px;margin:0 auto;background:#fff;border-radius:12px;overflow:hidden;border:1px solid #cbd5e1;">' +
          '<div style="background:#0f172a;padding:18px 22px;border-bottom:3px solid #ea580c;display:flex;justify-content:space-between;align-items:center;">' +
            '<img src="' + logo + '" style="height:36px;background:#fff;padding:4px 8px;border-radius:6px;">' +
            '<div style="text-align:right;color:#fb923c;font-size:12px;">' + email + '</div>' +
          '</div>' +
          '<div style="padding:22px;">' + imgHtml +
            '<div style="font-size:11px;font-weight:700;color:#c2410c;text-transform:uppercase;margin-bottom:6px;">Official Admin Notification</div>' +
            '<h3 style="margin:0 0 12px;color:#0f172a;font-weight:700;">' + subject + '</h3>' +
            '<p style="color:#334155;">Hello <strong>Sample Restaurant</strong>,</p>' +
            '<div style="background:#f8fafc;border-left:4px solid #0f172a;padding:14px;color:#334155;line-height:1.6;">' + msg + '</div>' +
          '</div>' +
          '<div style="background:#f8fafc;color:#64748b;padding:14px;text-align:center;font-size:12px;border-top:1px solid #e2e8f0;">Bill&amp;Bite &bull; ' + email + '</div>' +
        '</div></div>';
    }
    document.getElementById('templatePreviewBody').innerHTML = html;
  };

  updateCount();
})();
</script>
@endsection
