<!-- Cancel / Reject Pending Order Modal -->
<div class="modal fade" id="rejectTempOrderModal" tabindex="-1" aria-labelledby="rejectTempOrderModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="rejectTempOrderForm" method="POST" action="">
        @csrf
        <div class="modal-header">
          <h5 class="modal-title" id="rejectTempOrderModalLabel">
            <span style="width: 34px; height: 34px; border-radius: 10px; background: #fef2f2; color: #dc2626; display: inline-flex; align-items: center; justify-content: center; margin-right: 10px;">
              <i class="fa-solid fa-ban"></i>
            </span>
            Cancel Customer Order
          </h5>
          <button type="button" class="btn-close-custom" data-bs-dismiss="modal" aria-label="Close">
            <i class="fa-solid fa-xmark"></i>
          </button>
        </div>

        <div class="modal-body">
          <div class="alert alert-danger d-flex align-items-start gap-2 mb-3" style="border-radius: 12px; font-size: 0.85rem;">
            <i class="fa-solid fa-circle-info mt-1"></i>
            <div>
              You are about to cancel order <strong id="rejectOrderDisplayNo">#</strong>
              for <strong id="rejectOrderCustomerName">Customer</strong>.
              <div class="small mt-1" style="opacity: 0.85;">The explanation below will be shown directly to the customer on their order screen.</div>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label mb-2">Quick Reasons (Optional)</label>
            <div class="d-flex flex-wrap gap-2">
              <button type="button" class="reject-reason-chip" data-reason="Ordered item is currently out of stock.">Item out of stock</button>
              <button type="button" class="reject-reason-chip" data-reason="Kitchen is currently closed or unable to take new orders right now.">Kitchen busy / closed</button>
              <button type="button" class="reject-reason-chip" data-reason="Delivery location is outside our serviceable area.">Delivery area unavailable</button>
              <button type="button" class="reject-reason-chip" data-reason="Table is currently unavailable or under maintenance.">Table unavailable</button>
              <button type="button" class="reject-reason-chip" data-reason="Duplicate order request.">Duplicate order</button>
            </div>
          </div>

          <div class="mb-2">
            <label for="rejectCancelReason" class="form-label">
              Reason for Cancellation <span class="text-danger">*</span>
            </label>
            <textarea
              name="cancel_reason"
              id="rejectCancelReason"
              class="form-control"
              rows="3"
              maxlength="500"
              required
              placeholder="Explain to the customer why their order was cancelled (e.g., Paneer Tikka is out of stock right now)..."
            ></textarea>
            <div class="d-flex justify-content-between align-items-center mt-1">
              <small id="rejectReasonError" class="text-danger fw-semibold" style="display: none;">Please enter a cancellation reason for the customer.</small>
              <small class="text-muted ms-auto"><span id="rejectReasonCharCount">0</span> / 500</small>
            </div>
          </div>
        </div>

        <div class="modal-footer border-0 pt-0 px-4 pb-4 d-flex justify-content-end gap-2">
          <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal" style="border-radius: 10px; font-weight: 600;">
            Keep Order
          </button>
          <button type="submit" id="confirmRejectTempOrderBtn" class="btn btn-danger px-4" style="border-radius: 10px; font-weight: 700;">
            <i class="fa-solid fa-circle-xmark me-1"></i> Confirm Cancel Order
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
  window.openRejectOrderModal = function(orderId, orderDisplayNo, customerName) {
    const form = document.getElementById('rejectTempOrderForm');
    const actionTemplate = "{{ route('admin.temporder.reject', ':id') }}";
    form.action = actionTemplate.replace(':id', orderId);

    document.getElementById('rejectOrderDisplayNo').textContent = orderDisplayNo || ('#' + orderId);
    document.getElementById('rejectOrderCustomerName').textContent = customerName || 'Guest Customer';

    const textarea = document.getElementById('rejectCancelReason');
    textarea.value = '';
    document.getElementById('rejectReasonCharCount').textContent = '0';
    document.getElementById('rejectReasonError').style.display = 'none';
    document.querySelectorAll('#rejectTempOrderModal .reject-reason-chip').forEach(c => c.classList.remove('active'));

    const modalEl = document.getElementById('rejectTempOrderModal');
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    modal.show();
    setTimeout(() => textarea.focus(), 250);
  };

  document.addEventListener('DOMContentLoaded', function() {
    const textarea = document.getElementById('rejectCancelReason');
    const charCount = document.getElementById('rejectReasonCharCount');
    const errorEl = document.getElementById('rejectReasonError');
    const form = document.getElementById('rejectTempOrderForm');
    const submitBtn = document.getElementById('confirmRejectTempOrderBtn');

    if (textarea) {
      textarea.addEventListener('input', function() {
        charCount.textContent = String(this.value.length);
        if (this.value.trim().length > 0) {
          errorEl.style.display = 'none';
        }
      });
    }

    document.querySelectorAll('#rejectTempOrderModal .reject-reason-chip').forEach(function(chip) {
      chip.addEventListener('click', function() {
        document.querySelectorAll('#rejectTempOrderModal .reject-reason-chip').forEach(c => c.classList.remove('active'));
        this.classList.add('active');
        if (textarea) {
          textarea.value = this.getAttribute('data-reason') || '';
          charCount.textContent = String(textarea.value.length);
          errorEl.style.display = 'none';
          textarea.focus();
        }
      });
    });

    if (form) {
      form.addEventListener('submit', function(e) {
        if (!textarea || textarea.value.trim().length === 0) {
          e.preventDefault();
          errorEl.style.display = 'inline';
          textarea && textarea.focus();
          return false;
        }
        if (submitBtn) {
          submitBtn.disabled = true;
          submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Cancelling...';
        }
      });
    }
  });
</script>
