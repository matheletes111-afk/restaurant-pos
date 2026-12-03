@if(auth()->check())
<script>
(function() {
  if (navigator.onLine === false) {
    return;
  }

  var firebaseConfig = {
    apiKey: "{{ config('services.firebase.api_key') }}",
    authDomain: "{{ config('services.firebase.auth_domain') }}",
    projectId: "{{ config('services.firebase.project_id') }}",
    storageBucket: "{{ config('services.firebase.storage_bucket') }}",
    messagingSenderId: "{{ config('services.firebase.messaging_sender_id') }}",
    appId: "{{ config('services.firebase.app_id') }}"
  };

  var vapidKey = "{{ config('services.firebase.vapid_key') }}";
  var csrfToken = "{{ csrf_token() }}";
  var storeTokenUrl = "/device-token/store";

  if (!('serviceWorker' in navigator) || !('Notification' in window)) {
    console.warn('[FCM] Browser does not support Service Workers or Notifications.');
    return;
  }
  if (!firebaseConfig.apiKey || !firebaseConfig.projectId) {
    console.warn('[FCM] Firebase configuration is missing in .env');
    return;
  }

  function loadScript(src, cb) {
    var s = document.createElement('script');
    s.src = src;
    s.async = true;
    s.onload = cb;
    s.onerror = function() {};
    document.head.appendChild(s);
  }

  function initFirebaseMessaging() {
    if (typeof firebase === 'undefined') {
      return;
    }

  try {
    if (!firebase.apps.length) {
      firebase.initializeApp(firebaseConfig);
    }
    var messaging = firebase.messaging();

    var swQuery = "?apiKey=" + encodeURIComponent(firebaseConfig.apiKey) +
                  "&authDomain=" + encodeURIComponent(firebaseConfig.authDomain) +
                  "&projectId=" + encodeURIComponent(firebaseConfig.projectId) +
                  "&storageBucket=" + encodeURIComponent(firebaseConfig.storageBucket) +
                  "&messagingSenderId=" + encodeURIComponent(firebaseConfig.messagingSenderId) +
                  "&appId=" + encodeURIComponent(firebaseConfig.appId);

    var swUrl = "/firebase-messaging-sw.js" + swQuery;

    navigator.serviceWorker.register(swUrl)
      .then(function(registration) {
        registration.update();

        function obtainAndSaveToken() {
          messaging.getToken({ serviceWorkerRegistration: registration, vapidKey: vapidKey })
            .then(function(currentToken) {
              if (currentToken) {
                console.log('[FCM] Device token obtained:', currentToken.substring(0, 20) + '...');
                saveDeviceToken(currentToken);
              } else {
                console.warn('[FCM] No registration token available from FCM.');
              }
            })
            .catch(function(err) {
              console.error('[FCM] Token retrieval failed:', err);
            });
        }

        if (Notification.permission === 'granted') {
          // If already granted, fetch token directly without asking again
          obtainAndSaveToken();
        } else if (Notification.permission === 'default') {
          // Show subtle prompt banner to invite user to enable web push
          showPermissionBanner(function() {
            Notification.requestPermission().then(function(perm) {
              if (perm === 'granted') {
                hidePermissionBanner();
                obtainAndSaveToken();
                if (typeof toastr !== 'undefined') {
                  toastr.success('Web notifications enabled successfully!', 'Notifications');
                }
              } else if (perm === 'denied') {
                hidePermissionBanner();
              }
            });
          });
        }
      })
      .catch(function(err) {
        console.error('[FCM] ServiceWorker registration failed:', err);
      });

    function showPermissionBanner(onAllowClick) {
      if (document.getElementById('fcm-permission-prompt')) return;
      var banner = document.createElement('div');
      banner.id = 'fcm-permission-prompt';
      banner.style.cssText = 'position:fixed; bottom:24px; right:24px; z-index:999999; background:#0f172a; color:#fff; padding:16px 20px; border-radius:14px; box-shadow:0 12px 35px rgba(0,0,0,0.4); border:1px solid #ff5e14; max-width:380px; font-family:inherit; animation:slideInUp 0.3s ease;';
      banner.innerHTML = '<div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:6px;">' +
        '<strong style="font-size:0.95rem; display:flex; align-items:center; gap:8px;"><span style="color:#ff5e14; font-size:1.1rem;">🔔</span> Enable Web Push Alerts</strong>' +
        '<button id="fcm-banner-close" style="background:none; border:none; color:#94a3b8; font-size:1.2rem; cursor:pointer; line-height:1;">&times;</button>' +
        '</div>' +
        '<p style="margin:0 0 12px; font-size:0.82rem; color:#94a3b8; line-height:1.4;">Allow browser notifications to receive instant audio & desktop alerts when customers call a waiter or place orders.</p>' +
        '<div style="display:flex; justify-content:flex-end; gap:10px;">' +
        '<button id="fcm-banner-dismiss" style="background:transparent; border:none; color:#94a3b8; font-size:0.82rem; cursor:pointer; padding:6px 12px;">Later</button>' +
        '<button id="fcm-banner-allow" style="background:#ff5e14; border:none; color:#fff; font-size:0.82rem; font-weight:600; padding:6px 16px; border-radius:8px; cursor:pointer;">Enable Notifications</button>' +
        '</div>';
      document.body.appendChild(banner);

      document.getElementById('fcm-banner-allow').onclick = onAllowClick;
      document.getElementById('fcm-banner-dismiss').onclick = hidePermissionBanner;
      document.getElementById('fcm-banner-close').onclick = hidePermissionBanner;
    }

    function hidePermissionBanner() {
      var el = document.getElementById('fcm-permission-prompt');
      if (el) el.remove();
    }

    // Foreground Push Listener (When the user has the browser tab active)
    messaging.onMessage(function(payload) {
      console.log('[FCM] Foreground push message received:', payload);
      var title = (payload.notification && payload.notification.title) || (payload.data && payload.data.title) || '🔔 New Notification';
      var body = (payload.notification && payload.notification.body) || (payload.data && payload.data.body) || '';
      var targetUrl = (payload.data && (payload.data.target_url || payload.data.click_action)) || '/';

      // 1. Play audio chime (synthetic Web Audio fallback, no external MP3 dependency)
      try {
        if (typeof window.playNotificationChime === 'function') {
          window.playNotificationChime();
        } else {
          var audioCtx = new (window.AudioContext || window.webkitAudioContext)();
          var osc = audioCtx.createOscillator();
          var gain = audioCtx.createGain();
          osc.type = 'sine';
          osc.frequency.setValueAtTime(880, audioCtx.currentTime);
          gain.gain.setValueAtTime(0.3, audioCtx.currentTime);
          gain.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.6);
          osc.connect(gain);
          gain.connect(audioCtx.destination);
          osc.start();
          osc.stop(audioCtx.currentTime + 0.6);
        }
      } catch (e) {
        console.warn('[FCM] Audio chime could not play:', e);
      }

      // 2. Render prominent in-app floating banner on screen
      if (typeof window.showOrderToast === 'function') {
        window.showOrderToast({
          id: (payload.data && payload.data.order_id) || Date.now(),
          notif_type: (payload.data && payload.data.type) || 'call_waiter',
          customer_name: (payload.data && payload.data.customer_name) || title,
          table_name: (payload.data && payload.data.table_name) || body,
          view_url: targetUrl
        });
      } else {
        renderFloatingPushCard(title, body, targetUrl);
      }

      // 3. Display native OS desktop banner
      if (Notification.permission === 'granted' && navigator.serviceWorker) {
        navigator.serviceWorker.ready.then(function(reg) {
          reg.showNotification(title, {
            body: body,
            icon: '/logo.png',
            badge: '/logo.png',
            data: { target_url: targetUrl },
            requireInteraction: true,
            vibrate: [300, 150, 300]
          });
        }).catch(function() {
          try {
            new Notification(title, { body: body, icon: '/logo.png' });
          } catch (e) {}
        });
      }

      if (typeof toastr !== 'undefined') {
        toastr.info(body, title, {
          closeButton: true,
          progressBar: true,
          timeOut: 8000,
          onclick: function() {
            if (targetUrl) window.location.href = targetUrl;
          }
        });
      }
    });

    function renderFloatingPushCard(title, body, url) {
      var toast = document.createElement('div');
      toast.style.cssText = 'position:fixed; top:20px; right:20px; z-index:9999999; background:linear-gradient(135deg, #1e293b, #0f172a); color:#fff; padding:16px 20px; border-radius:14px; box-shadow:0 12px 35px rgba(0,0,0,0.45); border-left:5px solid #ff5e14; max-width:380px; font-family:inherit; animation:slideInDown 0.3s ease; cursor:pointer;';
      toast.innerHTML = '<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">' +
        '<strong style="font-size:0.95rem; color:#ff8c42;">' + title + '</strong>' +
        '<span style="color:#94a3b8; font-size:1.1rem; cursor:pointer;" onclick="this.parentElement.parentElement.remove();">&times;</span>' +
        '</div>' +
        '<p style="margin:0; font-size:0.88rem; color:#e2e8f0; line-height:1.4;">' + body + '</p>' +
        (url ? '<div style="margin-top:8px; font-size:0.78rem; color:#ff8c42; text-decoration:underline;">Click to view order &rarr;</div>' : '');

      if (url) {
        toast.onclick = function(e) {
          if (e.target.tagName !== 'SPAN') window.location.href = url;
        };
      }
      document.body.appendChild(toast);
      setTimeout(function() {
        if (toast && toast.parentNode) toast.remove();
      }, 10000);
    }

  } catch (e) {
    console.warn('[FCM Web Push Init Error]', e);
  }

  function saveDeviceToken(token) {
    fetch(storeTokenUrl, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrfToken,
        'Accept': 'application/json'
      },
      credentials: 'same-origin',
      body: JSON.stringify({ token: token, device_type: 'web' })
    })
    .then(function(res) {
      return res.json();
    })
    .then(function(data) {
      console.log('[FCM] Token stored on server successfully:', data);
    })
    .catch(function(err) {
      console.error('[FCM] Store token error:', err);
    });
  }
  }

  if (typeof firebase !== 'undefined' && typeof firebase.messaging === 'function') {
    initFirebaseMessaging();
  } else {
    loadScript('https://www.gstatic.com/firebasejs/9.23.0/firebase-app-compat.js', function() {
      loadScript('https://www.gstatic.com/firebasejs/9.23.0/firebase-messaging-compat.js', initFirebaseMessaging);
    });
  }
})();
</script>
@endif
