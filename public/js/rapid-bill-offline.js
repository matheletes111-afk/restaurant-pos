/**
 * Bill&Bite Rapid Bill Offline-First & Scalable Batch Sync Engine
 * - IndexedDB queue (supports hundreds/thousands of offline bills safely)
 * - Chunked batch sync (10 bills/batch) with client_uuid idempotency
 * - Pre-sync ping & automatic CSRF token refresh
 * - Multi-tab lock + exponential backoff retry
 * - Zero-internet 58mm/80mm client-side thermal receipt printer
 */
(function (window) {
  'use strict';

  const DB_NAME = 'BillBiteRapidOfflineDB';
  const DB_VERSION = 1;
  const STORE_BILLS = 'offline_bills';
  const STORE_META = 'meta';
  const BATCH_SIZE = 10;
  const MAX_AUTO_RETRIES = 5;
  const LOCK_KEY = 'bb_rapid_sync_lock_v1';
  const LOCK_TTL_MS = 25000;
  const SYNCED_RETENTION_MS = 24 * 60 * 60 * 1000; // 24 hours

  class RapidOfflineEngine {
    constructor(config) {
      this.config = Object.assign({
        restaurantId: 0,
        restaurantName: 'Restaurant POS',
        restaurantAddress: '',
        restaurantPhone: '',
        restaurantGstin: '',
        restaurantVatin: '',
        restaurantUpiId: '',
        restaurantQrUrl: '',
        currencySymbol: '₹',
        isGstEnabled: false,
        gstPercentage: 0,
        thermalPrintSize: '80mm',
        pingUrl: '/rapid-bill/ping',
        syncBatchUrl: '/rapid-bill/sync-batch',
        swUrl: '/rapid-pos-sw.js',
        swScope: null,
        extraWarmUrls: [],
        onStatusChange: null,
        onQueueUpdate: null,
        onToast: null,
      }, config || {});

      this.db = null;
      this.isOnline = navigator.onLine !== false;
      this.isSyncing = false;
      this.sessionExpired = false;
      this.syncProgress = { current: 0, total: 0, batch: 0, totalBatches: 0 };
      this.retryTimer = null;
      this.pollTimer = null;
      this.tabId = this._generateUUID();
      this._dbPromise = null;
      this._initPromise = null;
    }

    _ensureDB() {
      if (this.db) return Promise.resolve(this.db);
      if (this._dbPromise) return this._dbPromise;
      this._dbPromise = this._openDB().catch((err) => {
        this._dbPromise = null;
        throw err;
      });
      return this._dbPromise;
    }

    init() {
      if (this._initPromise) return this._initPromise;

      // Bind network events & service worker immediately (never blocked by DB async work)
      this._bindNetworkEvents();
      this._registerServiceWorker();
      this._emitStatus();

      this._initPromise = this._ensureDB()
        .then(async () => {
          await this._purgeOldSynced();
          await this._emitQueueUpdate();
          this._emitStatus();

          // Initial connectivity verification & auto-sync if bills waiting (non-blocking)
          this.checkConnectivityAndSync().catch(() => {});

          // Background check every 30s when pending bills exist
          if (!this.pollTimer) {
            this.pollTimer = setInterval(() => {
              if (!this.isSyncing && navigator.onLine !== false) {
                this.getCounts().then((counts) => {
                  if (counts.pending > 0) {
                    this.syncPendingBatches(false);
                  }
                }).catch(() => {});
              }
            }, 30000);
          }

          return this;
        })
        .catch((err) => {
          this._initPromise = null;
          throw err;
        });

      return this._initPromise;
    }

    _openDB() {
      return new Promise((resolve, reject) => {
        if (!window.indexedDB) {
          reject(new Error('IndexedDB is not supported in this browser.'));
          return;
        }
        const req = window.indexedDB.open(DB_NAME, DB_VERSION);
        req.onupgradeneeded = (e) => {
          const db = e.target.result;
          if (!db.objectStoreNames.contains(STORE_BILLS)) {
            const store = db.createObjectStore(STORE_BILLS, { keyPath: 'client_uuid' });
            store.createIndex('status', 'status', { unique: false });
            store.createIndex('restaurant_id', 'restaurant_id', { unique: false });
            store.createIndex('created_at', 'created_at', { unique: false });
          }
          if (!db.objectStoreNames.contains(STORE_META)) {
            db.createObjectStore(STORE_META, { keyPath: 'key' });
          }
        };
        req.onsuccess = (e) => {
          this.db = e.target.result;
          resolve(this.db);
        };
        req.onerror = (e) => reject(e.target.error || new Error('Failed to open IndexedDB'));
      });
    }

    _registerServiceWorker() {
      if (!('serviceWorker' in navigator)) return;
      const scopePath = this.config.swScope || (
        window.location.pathname.indexOf('/admin/rapid-bill') === 0
          ? '/admin/rapid-bill'
          : '/rapid-bill'
      );
      const swUrl = this.config.swUrl || '/rapid-pos-sw.js';

      navigator.serviceWorker.register(swUrl, { scope: scopePath })
        .then((reg) => {
          reg.update().catch(() => {});
          if (navigator.onLine !== false) {
            this._warmServiceWorkerCache(reg);
          }
        })
        .catch((err) => {
          console.warn('[RapidOffline] ServiceWorker registration skipped:', err);
        });
    }

    _warmServiceWorkerCache(reg) {
      try {
        const urls = new Set([window.location.href]);
        if (Array.isArray(this.config.extraWarmUrls)) {
          this.config.extraWarmUrls.forEach((u) => { if (u) urls.add(u); });
        }
        document.querySelectorAll('link[rel="stylesheet"][href]').forEach((el) => {
          if (el.href) urls.add(el.href);
        });
        document.querySelectorAll('script[src]').forEach((el) => {
          if (el.src && !el.src.includes('maps.googleapis.com') && !el.src.includes('gstatic.com/firebasejs')) {
            urls.add(el.src);
          }
        });
        const sendWarm = (worker) => {
          if (!worker) return;
          try {
            worker.postMessage({ type: 'WARM_CACHE', urls: Array.from(urls) });
          } catch (e) {}
        };
        if (navigator.serviceWorker.controller) {
          sendWarm(navigator.serviceWorker.controller);
        } else if (reg && (reg.active || reg.waiting || reg.installing)) {
          const target = reg.active || reg.waiting || reg.installing;
          if (target.state === 'activated') {
            sendWarm(target);
          } else {
            target.addEventListener('statechange', () => {
              if (target.state === 'activated') sendWarm(target);
            });
          }
        }
      } catch (e) {}
    }

    _bindNetworkEvents() {
      if (this._networkBound) return;
      this._networkBound = true;

      window.addEventListener('online', () => {
        this.isOnline = true;
        this.sessionExpired = false;
        this._emitStatus();
        this._toast('Internet connection restored. Checking offline bills to sync...', 'info');
        setTimeout(() => this.checkConnectivityAndSync(), 1200);
      });

      window.addEventListener('offline', () => {
        this.isOnline = false;
        this._emitStatus();
        this._toast('You are now in Offline Mode. Bills will be saved locally and synced automatically when online.', 'warning');
      });
    }

    _generateUUID() {
      if (window.crypto && typeof window.crypto.randomUUID === 'function') {
        return window.crypto.randomUUID();
      }
      return 'rb-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 10) + '-' + Math.random().toString(36).slice(2, 6);
    }

    async _nextOfflineReceiptNo() {
      const now = new Date();
      const yy = String(now.getFullYear()).slice(-2);
      const mm = String(now.getMonth() + 1).padStart(2, '0');
      const dd = String(now.getDate()).padStart(2, '0');
      const dateKey = `${yy}${mm}${dd}`;
      const metaKey = `seq_${this.config.restaurantId}_${dateKey}`;

      const current = await this._metaGet(metaKey);
      const nextNum = (current && Number(current.value) ? Number(current.value) : 0) + 1;
      await this._metaSet(metaKey, nextNum);

      return `OFF-${dateKey}-${String(nextNum).padStart(3, '0')}`;
    }

    _metaGet(key) {
      return new Promise((resolve, reject) => {
        const tx = this.db.transaction([STORE_META], 'readonly');
        const req = tx.objectStore(STORE_META).get(key);
        req.onsuccess = () => resolve(req.result || null);
        req.onerror = () => reject(req.error);
      });
    }

    _metaSet(key, value) {
      return new Promise((resolve, reject) => {
        const tx = this.db.transaction([STORE_META], 'readwrite');
        tx.objectStore(STORE_META).put({ key, value });
        tx.oncomplete = () => resolve();
        tx.onerror = () => reject(tx.error);
      });
    }

    /**
     * Save a Rapid Bill locally into IndexedDB for offline persistence & later batch sync.
     */
    async enqueueBill(payload, summaryMeta) {
      await this._ensureDB();

      const clientUuid = payload.client_uuid || this._generateUUID();
      const offlineOrderNo = await this._nextOfflineReceiptNo();
      const createdIso = new Date().toISOString();

      const cleanPayload = Object.assign({}, payload, {
        client_uuid: clientUuid,
        offline_order_no: offlineOrderNo,
        offline_created_at: createdIso,
      });
      delete cleanPayload._token;

      const record = {
        client_uuid: clientUuid,
        restaurant_id: Number(this.config.restaurantId) || 0,
        offline_order_no: offlineOrderNo,
        created_at: createdIso,
        status: 'pending', // pending | synced | failed
        retries: 0,
        last_error: null,
        server_order_id: null,
        server_order_no: null,
        server_kot_no: null,
        invoice_url: null,
        synced_at: null,
        summary: Object.assign({
          customer_name: cleanPayload.customer_name || 'Walk-in Customer',
          customer_phone: cleanPayload.customer_phone || '',
          order_type: cleanPayload.order_type || 'TAKEAWAY',
          delivery_address: cleanPayload.delivery_address || '',
          item_count: Array.isArray(cleanPayload.items) ? cleanPayload.items.length : 0,
          subtotal: 0,
          discount: 0,
          gst: 0,
          vat: 0,
          round_off: 0,
          grand_total: (Number(cleanPayload.cash_amount) || 0) + (Number(cleanPayload.upi_amount) || 0),
          cash_amount: Number(cleanPayload.cash_amount) || 0,
          upi_amount: Number(cleanPayload.upi_amount) || 0,
        }, summaryMeta || {}),
        payload: cleanPayload,
      };

      await this._putRecord(record);
      await this._emitQueueUpdate();
      return record;
    }

    _putRecord(record) {
      return new Promise((resolve, reject) => {
        const tx = this.db.transaction([STORE_BILLS], 'readwrite');
        tx.objectStore(STORE_BILLS).put(record);
        tx.oncomplete = () => resolve(record);
        tx.onerror = () => reject(tx.error);
      });
    }

    async deleteRecord(clientUuid) {
      await this._ensureDB();
      return new Promise((resolve, reject) => {
        const tx = this.db.transaction([STORE_BILLS], 'readwrite');
        tx.objectStore(STORE_BILLS).delete(clientUuid);
        tx.oncomplete = () => {
          this._emitQueueUpdate();
          resolve();
        };
        tx.onerror = () => reject(tx.error);
      });
    }

    async getRecordByUuid(clientUuid) {
      await this._ensureDB();
      if (!clientUuid) {
        const all = await this.getAllRecords();
        return all.length > 0 ? all[0] : null;
      }
      return new Promise((resolve, reject) => {
        const tx = this.db.transaction([STORE_BILLS], 'readonly');
        const req = tx.objectStore(STORE_BILLS).get(clientUuid);
        req.onsuccess = () => resolve(req.result || null);
        req.onerror = () => reject(req.error);
      });
    }

    async getAllRecords() {
      await this._ensureDB();
      return new Promise((resolve, reject) => {
        const tx = this.db.transaction([STORE_BILLS], 'readonly');
        const req = tx.objectStore(STORE_BILLS).getAll();
        req.onsuccess = () => {
          const restId = Number(this.config.restaurantId) || 0;
          const list = (req.result || [])
            .filter((r) => !restId || !r.restaurant_id || Number(r.restaurant_id) === restId)
            .sort((a, b) => new Date(b.created_at) - new Date(a.created_at));
          resolve(list);
        };
        req.onerror = () => reject(req.error);
      });
    }

    async getPendingRecords() {
      const all = await this.getAllRecords();
      // FIFO order (oldest first) so order numbers follow chronological sequence on server
      return all
        .filter((r) => r.status === 'pending')
        .sort((a, b) => new Date(a.created_at) - new Date(b.created_at));
    }

    async getCounts() {
      const all = await this.getAllRecords();
      let pending = 0, synced = 0, failed = 0;
      for (const r of all) {
        if (r.status === 'pending') pending++;
        else if (r.status === 'synced') synced++;
        else if (r.status === 'failed') failed++;
      }
      return { pending, synced, failed, total: all.length };
    }

    async retryFailedBills() {
      const all = await this.getAllRecords();
      const failed = all.filter((r) => r.status === 'failed');
      for (const rec of failed) {
        rec.status = 'pending';
        rec.retries = 0;
        rec.last_error = null;
        await this._putRecord(rec);
      }
      await this._emitQueueUpdate();
      if (failed.length > 0) {
        return this.syncPendingBatches(true);
      }
      return { synced: 0, failed: 0 };
    }

    async clearSyncedHistory() {
      const all = await this.getAllRecords();
      const synced = all.filter((r) => r.status === 'synced');
      for (const rec of synced) {
        await this.deleteRecord(rec.client_uuid);
      }
      await this._emitQueueUpdate();
      return synced.length;
    }

    async _purgeOldSynced() {
      try {
        const all = await this.getAllRecords();
        const cutoff = Date.now() - SYNCED_RETENTION_MS;
        for (const rec of all) {
          if (rec.status === 'synced' && rec.synced_at && new Date(rec.synced_at).getTime() < cutoff) {
            await this.deleteRecord(rec.client_uuid);
          }
        }
      } catch (e) {
        // Non-fatal cleanup
      }
    }

    _acquireLock() {
      try {
        const raw = localStorage.getItem(LOCK_KEY);
        const now = Date.now();
        if (raw) {
          const parsed = JSON.parse(raw);
          if (parsed && parsed.tabId !== this.tabId && (now - parsed.ts) < LOCK_TTL_MS) {
            return false;
          }
        }
        localStorage.setItem(LOCK_KEY, JSON.stringify({ tabId: this.tabId, ts: now }));
        return true;
      } catch (e) {
        return true;
      }
    }

    _refreshLock() {
      try {
        localStorage.setItem(LOCK_KEY, JSON.stringify({ tabId: this.tabId, ts: Date.now() }));
      } catch (e) {}
    }

    _releaseLock() {
      try {
        const raw = localStorage.getItem(LOCK_KEY);
        if (raw) {
          const parsed = JSON.parse(raw);
          if (parsed && parsed.tabId === this.tabId) {
            localStorage.removeItem(LOCK_KEY);
          }
        }
      } catch (e) {}
    }

    /**
     * Ping server to confirm genuine connectivity + refresh CSRF token before batch sync.
     */
    async pingServer() {
      if (navigator.onLine === false) {
        this.isOnline = false;
        this._emitStatus();
        return { ok: false, reason: 'offline' };
      }

      const controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
      const timeoutId = controller ? setTimeout(() => controller.abort(), 7000) : null;

      try {
        const res = await fetch(this.config.pingUrl, {
          method: 'GET',
          credentials: 'same-origin',
          cache: 'no-store',
          headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
          signal: controller ? controller.signal : undefined,
        });
        if (timeoutId) clearTimeout(timeoutId);

        if (res.status === 401 || res.status === 419 || (res.redirected && res.url && res.url.includes('/login'))) {
          this.isOnline = true;
          this.sessionExpired = true;
          this._emitStatus();
          return { ok: false, reason: 'auth_expired' };
        }

        if (!res.ok) {
          return { ok: false, reason: 'server_error' };
        }

        const data = await res.json();
        if (data && data.csrf_token) {
          this._updateCsrfToken(data.csrf_token);
        }

        this.isOnline = true;
        this.sessionExpired = false;
        this._emitStatus();
        return { ok: true, csrfToken: data.csrf_token || this._getCsrfToken() };
      } catch (e) {
        if (timeoutId) clearTimeout(timeoutId);
        this.isOnline = false;
        this._emitStatus();
        return { ok: false, reason: 'network_error' };
      }
    }

    _getCsrfToken() {
      const meta = document.querySelector('meta[name="csrf-token"]');
      return meta ? meta.getAttribute('content') : '';
    }

    _updateCsrfToken(token) {
      if (!token) return;
      const meta = document.querySelector('meta[name="csrf-token"]');
      if (meta) meta.setAttribute('content', token);
    }

    async checkConnectivityAndSync() {
      const pending = await this.getPendingRecords();
      if (pending.length === 0) {
        await this.pingServer();
        return;
      }
      return this.syncPendingBatches(false);
    }

    /**
     * Scalable Chunked Batch Sync:
     * Splits pending queue into batches of BATCH_SIZE (10) and commits sequentially.
     */
    async syncPendingBatches(isManual) {
      if (this.isSyncing) return { skipped: true };

      const pending = await this.getPendingRecords();
      if (pending.length === 0) {
        if (isManual) this._toast('All bills are already synced!', 'success');
        return { synced: 0, duplicate: 0, failed: 0 };
      }

      if (!this._acquireLock()) {
        if (isManual) this._toast('Sync is already running in another tab...', 'info');
        return { skipped: true };
      }

      if (this.retryTimer) {
        clearTimeout(this.retryTimer);
        this.retryTimer = null;
      }

      const ping = await this.pingServer();
      if (!ping.ok) {
        this._releaseLock();
        if (ping.reason === 'auth_expired') {
          this._toast('Session expired. Please log in again — your ' + pending.length + ' offline bill(s) are safe locally and will sync after login.', 'warning');
        } else if (isManual) {
          this._toast('Still offline. Unable to reach server right now.', 'warning');
        }
        return { offline: true };
      }

      this.isSyncing = true;
      const totalBills = pending.length;
      const totalBatches = Math.ceil(totalBills / BATCH_SIZE);
      let processedSoFar = 0;
      let totalSynced = 0;
      let totalDuplicates = 0;
      let totalFailed = 0;
      let hitNetworkDrop = false;

      this.syncProgress = { current: 0, total: totalBills, batch: 0, totalBatches };
      this._emitStatus();

      try {
        for (let b = 0; b < totalBatches; b++) {
          this._refreshLock();
          const chunk = pending.slice(b * BATCH_SIZE, (b + 1) * BATCH_SIZE);
          this.syncProgress = {
            current: processedSoFar,
            total: totalBills,
            batch: b + 1,
            totalBatches,
          };
          this._emitStatus();

          const res = await fetch(this.config.syncBatchUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': this._getCsrfToken(),
              'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({
              bills: chunk.map((rec) => rec.payload),
            }),
          });

          if (res.status === 401 || res.status === 419) {
            this.sessionExpired = true;
            this._toast('Session expired while syncing. Remaining bills are safely saved locally.', 'warning');
            hitNetworkDrop = true;
            break;
          }

          if (!res.ok) {
            throw new Error('HTTP ' + res.status);
          }

          const data = await res.json();
          if (data && data.csrf_token) {
            this._updateCsrfToken(data.csrf_token);
          }

          const byUuid = {};
          (data.results || []).forEach((item) => {
            if (item.client_uuid) byUuid[item.client_uuid] = item;
          });

          const nowIso = new Date().toISOString();
          for (const rec of chunk) {
            const r = byUuid[rec.client_uuid];
            if (r && (r.status === 'synced' || r.status === 'duplicate')) {
              rec.status = 'synced';
              rec.server_order_id = r.order_id || null;
              rec.server_order_no = r.order_no || null;
              rec.server_kot_no = r.kot_no || null;
              rec.invoice_url = r.invoice_url || null;
              rec.synced_at = nowIso;
              rec.last_error = null;
              await this._putRecord(rec);
              if (r.status === 'synced') totalSynced++;
              else totalDuplicates++;
            } else {
              rec.retries = (rec.retries || 0) + 1;
              rec.last_error = (r && r.message) ? r.message : 'Unknown sync error';
              if ((r && r.retryable === false) || rec.retries >= MAX_AUTO_RETRIES) {
                rec.status = 'failed';
                totalFailed++;
              }
              await this._putRecord(rec);
            }
            processedSoFar++;
          }

          this.syncProgress.current = processedSoFar;
          await this._emitQueueUpdate();
          this._emitStatus();
        }
      } catch (err) {
        hitNetworkDrop = true;
        this.isOnline = navigator.onLine !== false ? this.isOnline : false;
        console.warn('[RapidOffline] Batch sync interrupted:', err);
        this._scheduleBackoffRetry();
      } finally {
        this.isSyncing = false;
        this.syncProgress = { current: 0, total: 0, batch: 0, totalBatches: 0 };
        this._releaseLock();
        await this._emitQueueUpdate();
        this._emitStatus();
      }

      if (!hitNetworkDrop) {
        if (totalSynced > 0 || totalDuplicates > 0) {
          const msg = `Synced ${totalSynced} offline bill${totalSynced === 1 ? '' : 's'} to database`
            + (totalDuplicates > 0 ? ` (${totalDuplicates} already synced)` : '')
            + (totalFailed > 0 ? `, ${totalFailed} failed` : '!');
          this._toast(msg, totalFailed > 0 ? 'warning' : 'success');
        } else if (totalFailed > 0) {
          this._toast(`${totalFailed} offline bill(s) failed validation. Open Offline Queue to review.`, 'danger');
        }
      }

      return { synced: totalSynced, duplicate: totalDuplicates, failed: totalFailed };
    }

    _scheduleBackoffRetry() {
      if (this.retryTimer) return;
      const delayMs = 8000;
      this.retryTimer = setTimeout(() => {
        this.retryTimer = null;
        if (navigator.onLine !== false && !this.isSyncing) {
          this.syncPendingBatches(false);
        }
      }, delayMs);
    }

    async _emitQueueUpdate() {
      if (typeof this.config.onQueueUpdate === 'function') {
        const counts = await this.getCounts();
        const records = await this.getAllRecords();
        this.config.onQueueUpdate(counts, records);
      }
    }

    _emitStatus() {
      if (typeof this.config.onStatusChange === 'function') {
        this.config.onStatusChange({
          isOnline: this.isOnline,
          isSyncing: this.isSyncing,
          sessionExpired: this.sessionExpired,
          progress: this.syncProgress,
        });
      }
    }

    _toast(msg, type) {
      if (typeof this.config.onToast === 'function') {
        this.config.onToast(msg, type || 'info');
      }
    }

    /**
     * Zero-Internet 58mm / 80mm Client-Side Thermal Receipt Printer
     * Matches resources/views/receipt.blade.php layout & styling identically.
     */
    printOfflineReceipt(record) {
      const meta = this.config;
      const p = record.payload || {};
      const s = record.summary || {};
      const items = Array.isArray(p.items) ? p.items : [];
      const is58mm = String(meta.thermalPrintSize || '80mm').toLowerCase() === '58mm';
      const paperWidth = is58mm ? '58mm' : '80mm';
      const currSym = String(meta.currencySymbol || '₹');
      const isGstBill = Boolean(meta.isGstEnabled || Number(s.gst || 0) > 0);
      const gstPct = Number(meta.gstPercentage || 0);

      const esc = (str) => String(str == null ? '' : str)
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
      const limitStr = (str, len) => {
        const v = String(str || '');
        return v.length > len ? v.slice(0, len) + '...' : v;
      };

      const createdDate = new Date(record.created_at || Date.now());
      const dd = String(createdDate.getDate()).padStart(2, '0');
      const mm = String(createdDate.getMonth() + 1).padStart(2, '0');
      const yyyy = createdDate.getFullYear();
      let hrs = createdDate.getHours();
      const ampm = hrs >= 12 ? 'PM' : 'AM';
      hrs = hrs % 12 || 12;
      const mins = String(createdDate.getMinutes()).padStart(2, '0');
      const formattedDate = `${dd}/${mm}/${yyyy} ${String(hrs).padStart(2, '0')}:${mins} ${ampm}`;

      const orderTypeUpper = String(p.order_type || s.order_type || 'TAKEAWAY').toUpperCase();
      const isDelivery = orderTypeUpper === 'DELIVERY' || Boolean(p.delivery_address);
      const orderTypeLabel = isDelivery
        ? 'Home Delivery'
        : (orderTypeUpper === 'DINE_IN' ? 'Dine In' : 'Takeaway');

      const foodList = items.filter((it) => !it.bar_variation_id && Number(it.vat_rate || 0) <= 0 && !it.is_bar);
      const barList = items.filter((it) => Boolean(it.bar_variation_id) || Number(it.vat_rate || 0) > 0 || Boolean(it.is_bar));

      let itemsRowsHtml = '';
      if (foodList.length > 0) {
        if (barList.length > 0) {
          itemsRowsHtml += `<tr><td colspan="4" style="font-weight:bold;font-size:9px;padding-top:4px;padding-bottom:2px;color:#333;text-decoration:underline;">-- FOOD &amp; KITCHEN ITEMS --</td></tr>`;
        }
        foodList.forEach((it) => {
          const qty = Number(it.quantity || it.qty || 1);
          const origPrice = Number(it.price || 0);
          const discPct = Number(it.discount_percentage || 0);
          const discPrice = origPrice - (origPrice * discPct / 100);
          let addonsCost = 0;
          let addonsHtml = '';
          if (Array.isArray(it.addons) && it.addons.length > 0) {
            it.addons.forEach((a) => {
              const aQty = Number(a.qty || a.quantity || 1);
              const aTotal = Number(a.price || 0) * aQty;
              addonsCost += aTotal;
              addonsHtml += `<div style="font-size:8px;color:#333;padding-left:4px;font-weight:600;">+ ${esc(a.name || 'Addon')} x${aQty} (${aTotal.toFixed(2)})</div>`;
            });
          }
          let weightHtml = '';
          if (it.is_raw_dish && it.weight_in_kg) {
            const wKg = Number(it.weight_in_kg);
            const wTxt = wKg >= 1 ? `${wKg.toFixed(2)} Kg` : `${Math.round(wKg * 1000)} g`;
            weightHtml = `<div style="font-size:8px;color:#2563eb;font-weight:700;">[${esc(wTxt)}]</div>`;
          }
          const taxable = (discPrice * qty) + addonsCost;
          const gstAmt = isGstBill ? (taxable * gstPct / 100) : 0;
          const itemTotal = taxable + gstAmt;

          itemsRowsHtml += `
            <tr>
              <td class="item-name">
                ${esc(limitStr(it.name || 'Item', is58mm ? 15 : 24))}
                ${weightHtml}
                ${addonsHtml}
                ${discPct > 0 ? `<div class="item-discount">-${discPct}% off</div>` : ''}
              </td>
              <td class="right">${qty}</td>
              <td class="right">${discPct > 0 ? `<del>${origPrice.toFixed(2)}</del><br>${discPrice.toFixed(2)}` : origPrice.toFixed(2)}</td>
              <td class="right">${itemTotal.toFixed(2)}</td>
            </tr>
          `;
        });
      }

      if (barList.length > 0) {
        itemsRowsHtml += `<tr><td colspan="4" style="font-weight:bold;font-size:9px;padding-top:6px;padding-bottom:2px;color:#854d0e;text-decoration:underline;">-- BAR &amp; LIQUOR ITEMS --</td></tr>`;
        barList.forEach((b) => {
          const qty = Number(b.quantity || b.qty || 1);
          const origPrice = Number(b.price || 0);
          const discPct = Number(b.discount_percentage || 0);
          const discPrice = origPrice - (origPrice * discPct / 100);
          const taxable = discPrice * qty;
          const vatRate = Number(b.vat_rate || 0);
          const itemTotal = taxable + (taxable * vatRate / 100);
          const pegMeta = `[Peg: ${esc(b.bar_variation_name || 'Standard')}${b.bar_variation_ml ? ' • ' + b.bar_variation_ml + 'ml' : ''}]`;

          itemsRowsHtml += `
            <tr>
              <td class="item-name">
                ${esc(limitStr(b.name || 'Liquor Item', is58mm ? 15 : 24))}
                <div style="font-size:8px;color:#1e293b;font-weight:bold;padding-left:2px;">${pegMeta}</div>
                ${discPct > 0 ? `<div class="item-discount">-${discPct}% off</div>` : ''}
              </td>
              <td class="right">${qty}</td>
              <td class="right">${discPct > 0 ? `<del>${origPrice.toFixed(2)}</del><br>${discPrice.toFixed(2)}` : origPrice.toFixed(2)}</td>
              <td class="right">${itemTotal.toFixed(2)}</td>
            </tr>
          `;
        });
      }

      const cashAmt = Number(s.cash_amount != null ? s.cash_amount : (p.cash_amount || 0));
      const upiAmt = Number(s.upi_amount != null ? s.upi_amount : (p.upi_amount || 0));
      const totalPaid = cashAmt + upiAmt;
      const subtotal = Number(s.subtotal || 0);
      const totalDisc = Number(s.discount || 0);
      const gstVal = Number(s.gst || 0);
      const vatVal = Number(s.vat || 0);
      const roundOff = Number(s.round_off || 0);
      const grandTotal = Number(s.grand_total != null ? s.grand_total : totalPaid);
      const taxableVal = Math.max(0, grandTotal - gstVal - vatVal - roundOff);
      const balance = Math.max(0, grandTotal - totalPaid);
      const paymentStatusLabel = balance <= 0.01 ? 'Paid' : (totalPaid > 0 ? 'Partial' : 'Pending');
      const methodLabel = (cashAmt > 0 && upiAmt > 0)
        ? `Cash (${cashAmt.toFixed(2)}) + UPI (${upiAmt.toFixed(2)})`
        : (cashAmt > 0 ? 'CASH' : (upiAmt > 0 ? 'UPI' : 'N/A'));

      const orderDisplayNo = record.server_order_no || record.offline_order_no || 'OFFLINE';

      const html = `<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Receipt #${esc(orderDisplayNo)}</title>
  <style>
    @page { size: ${paperWidth} auto; margin: 0; }
    * { margin: 0; padding: 0; box-sizing: border-box; }
    html, body {
      width: ${paperWidth};
      max-width: ${paperWidth};
      margin: 0 auto;
      padding: ${is58mm ? '2px 4px' : '5px'};
      font-family: 'Courier New', Courier, monospace;
      font-size: ${is58mm ? '9px' : '11px'};
      background: #fff;
      color: #000;
    }
    .receipt { width: 100%; max-width: ${is58mm ? '54mm' : '76mm'}; margin: 0 auto; background: #fff; }
    .center { text-align: center; }
    .right { text-align: right; }
    .line { border-bottom: 1px dashed #aaa; margin: 5px 0; }
    .line-dotted { border-bottom: 1px dotted #ccc; margin: 4px 0; }
    .restaurant-name { font-size: 14px; font-weight: bold; margin-bottom: 3px; }
    .restaurant-details { font-size: 9px; color: #555; margin-bottom: 5px; line-height: 1.3; }
    .info-row { display: flex; justify-content: space-between; margin: 3px 0; font-size: 10px; }
    .info-label { font-weight: bold; }
    .items-table { width: 100%; border-collapse: collapse; margin: 5px 0; }
    .items-table th { text-align: left; font-size: 10px; padding: 4px 0; border-bottom: 1px solid #000; }
    .items-table th.right { text-align: right; }
    .items-table td { padding: 3px 0; vertical-align: top; }
    .item-name { font-size: 10px; word-break: break-word; max-width: 130px; }
    .item-discount { font-size: 8px; color: #27ae60; }
    .totals-table { width: 100%; border-collapse: collapse; margin: 6px 0; }
    .totals-table td { padding: 3px 0; }
    .totals-table td:last-child { text-align: right; }
    .total-row { font-weight: bold; font-size: 12px; border-top: 1px dashed #aaa; }
    .total-row td { padding-top: 6px; }
    .payment-info { margin: 6px 0; padding: 5px; background: #f9f9f9; }
    .footer { margin-top: 8px; padding-top: 5px; text-align: center; font-size: 9px; color: #666; }
    @media print {
      body { margin: 0; padding: 0; }
      .receipt { margin: 0; padding: 0; width: 100% !important; max-width: ${paperWidth} !important; }
    }
    ${is58mm ? `
      .restaurant-name { font-size: 11px !important; }
      .restaurant-details { font-size: 7.5px !important; line-height: 1.15 !important; }
      .info-row { font-size: 8px !important; margin: 2px 0 !important; }
      .items-table th, .items-table td { font-size: 8px !important; padding: 2px 0 !important; }
      .item-name { font-size: 8px !important; max-width: 85px !important; }
      .item-discount { font-size: 7px !important; }
      .totals-table td { padding: 1.5px 0 !important; font-size: 8px !important; }
      .total-row { font-size: 10px !important; }
      .total-row td { padding-top: 3px !important; }
      .payment-info { margin: 4px 0 !important; padding: 3px !important; font-size: 7.5px !important; }
      .footer { font-size: 7.5px !important; margin-top: 5px !important; }
      .line { margin: 3px 0 !important; }
      .line-dotted { margin: 2px 0 !important; }
    ` : ''}
  </style>
</head>
<body>
  <div class="receipt">
    <div class="center">
      <div class="restaurant-name">${esc(String(meta.restaurantName || 'RESTAURANT').toUpperCase())}</div>
      <div class="restaurant-details">
        ${meta.restaurantAddress ? `${esc(meta.restaurantAddress)}<br>` : ''}
        ${meta.restaurantPhone ? `Tel: ${esc(meta.restaurantPhone)}<br>` : ''}
        ${meta.restaurantGstin ? `<strong>GSTIN:</strong> ${esc(meta.restaurantGstin)}` : ''}
        ${meta.restaurantVatin ? `${meta.restaurantGstin ? ' | ' : ''}<strong>VATIN:</strong> ${esc(meta.restaurantVatin)}` : ''}
      </div>
    </div>

    <div class="line"></div>

    <div class="info-row"><span class="info-label">Order #:</span><span>${esc(orderDisplayNo)}</span></div>
    <div class="info-row"><span class="info-label">Date:</span><span>${esc(formattedDate)}</span></div>
    <div class="info-row"><span class="info-label">Customer:</span><span>${esc(p.customer_name || 'Walk-in Guest')}</span></div>
    ${p.customer_phone ? `<div class="info-row"><span class="info-label">Phone:</span><span>${esc(p.customer_phone)}</span></div>` : ''}
    <div class="info-row"><span class="info-label">Type:</span><span>${esc(orderTypeLabel)}</span></div>
    ${isDelivery && p.delivery_address ? `<div class="info-row"><span class="info-label">Address:</span><span style="text-align:right;max-width:70%;word-break:break-word;">${esc(p.delivery_address)}</span></div>` : ''}
    ${!isDelivery && s.table_name ? `<div class="info-row"><span class="info-label">Table:</span><span>${esc(s.table_name)}</span></div>` : ''}

    <div class="line-dotted"></div>

    <table class="items-table">
      <thead>
        <tr>
          <th>Item</th>
          <th class="right">Qty</th>
          <th class="right">Price</th>
          <th class="right">Total</th>
        </tr>
      </thead>
      <tbody>${itemsRowsHtml}</tbody>
    </table>

    <div class="line-dotted"></div>

    <table class="totals-table">
      ${subtotal > 0 ? `<tr><td>Subtotal:</td><td>${subtotal.toFixed(2)}</td></tr>` : ''}
      ${totalDisc > 0.01 ? `<tr><td>Discount:</td><td>- ${totalDisc.toFixed(2)}</td></tr>` : ''}
      <tr><td>Taxable Amount:</td><td>${taxableVal.toFixed(2)}</td></tr>
      ${isGstBill && gstVal > 0 ? `<tr><td>GST (${gstPct}%):</td><td>${gstVal.toFixed(2)}</td></tr>` : ''}
      ${vatVal > 0 ? `<tr><td>State VAT (Liquor):</td><td>${vatVal.toFixed(2)}</td></tr>` : ''}
      ${Math.abs(roundOff) > 0.01 ? `<tr><td>Round Off:</td><td>${roundOff.toFixed(2)}</td></tr>` : ''}
      <tr class="total-row"><td><strong>TOTAL:</strong></td><td><strong>${esc(currSym)} ${grandTotal.toFixed(2)}</strong></td></tr>
    </table>

    <div class="line"></div>

    <div class="payment-info">
      <div class="info-row"><span class="info-label">Payment:</span><span>${paymentStatusLabel}</span></div>
      <div class="info-row"><span class="info-label">Method:</span><span>${esc(methodLabel)}</span></div>
      ${totalPaid > 0 ? `<div class="info-row"><span class="info-label">Amount Paid:</span><span>${totalPaid.toFixed(2)}</span></div>` : ''}
      ${balance > 0.01 ? `<div class="info-row"><span class="info-label">Balance Due:</span><span>${balance.toFixed(2)}</span></div>` : ''}
    </div>

    ${(meta.restaurantQrUrl || meta.restaurantUpiId) ? `
      <div class="line-dotted"></div>
      <div class="center" style="margin:8px 0;">
        ${meta.restaurantQrUrl ? `<div style="margin-bottom:4px;"><img src="${esc(meta.restaurantQrUrl)}" style="width:100px;height:100px;object-fit:contain;display:inline-block;" onerror="this.style.display='none'"></div>` : ''}
        ${meta.restaurantUpiId ? `<div style="font-size:9px;font-weight:bold;">UPI ID: ${esc(meta.restaurantUpiId)}</div>` : ''}
      </div>
    ` : ''}

    <div class="line-dotted"></div>

    <div class="footer">
      Thank you for dining with us!<br>
      We hope to serve you again.<br>
      <span style="font-size:8px;">** Computer generated receipt **</span>
    </div>
  </div>
</body>
</html>`;

      try {
        let frame = document.getElementById('rapidOfflinePrintFrame');
        if (frame) frame.remove();
        frame = document.createElement('iframe');
        frame.id = 'rapidOfflinePrintFrame';
        frame.style.cssText = 'position:fixed;right:0;bottom:0;width:1px;height:1px;border:0;opacity:0;pointer-events:none;';
        document.body.appendChild(frame);

        const doc = frame.contentWindow && frame.contentWindow.document;
        if (doc) {
          doc.open();
          doc.write(html);
          doc.close();
          setTimeout(() => {
            try {
              frame.contentWindow.focus();
              frame.contentWindow.print();
            } catch (err) {
              console.warn('[RapidOffline] Iframe print failed:', err);
            }
          }, 200);
          return;
        }
      } catch (err) {
        console.warn('[RapidOffline] Iframe print setup failed, falling back to popup:', err);
      }

      const win = window.open('', '_blank', 'width=380,height=620');
      if (win) {
        win.document.open();
        win.document.write(html + '<script>window.onload=function(){setTimeout(function(){window.print();},180);window.onafterprint=function(){window.close();};};<\/script>');
        win.document.close();
      } else {
        this._toast('Pop-up blocked — click "Print Invoice" again to print receipt.', 'warning');
      }
    }
  }

  window.RapidOfflineEngine = RapidOfflineEngine;
})(window);
