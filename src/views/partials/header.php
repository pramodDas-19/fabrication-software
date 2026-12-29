<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($conn)) include_once __DIR__ . '/../../config/db.php';
$role = isset($_SESSION['user']['role']) ? $_SESSION['user']['role'] : '';

if (!isset($assets_path)) {
    $docRoot = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
    if (basename($docRoot) === 'public' || (file_exists($docRoot . '/assets/css/style.css'))) {
        $assets_path = '/assets/';
        $index_path  = '/index.php';
        $logout_path = '/logout.php';
        $view_path   = '/src/views/';
    } elseif (file_exists($docRoot . '/public/assets/css/style.css')) {
        $assets_path = '/public/assets/';
        $index_path  = '/public/index.php';
        $logout_path = '/public/logout.php';
        $view_path   = '/src/views/';
    } else {
        $current_dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_FILENAME'] ?? ''));
        $is_public = (basename($current_dir) === 'public');
        $assets_path = $is_public ? 'assets/' : '../../../public/assets/';
        $index_path  = $is_public ? 'index.php' : '../../../public/index.php';
        $logout_path = $is_public ? 'logout.php' : '../../../public/logout.php';
        $view_path   = $is_public ? '../src/views/' : '../';
    }
}

if (isset($_SESSION['user']['id']) && isset($conn)) {
    $sessionUserId = (int)$_SESSION['user']['id'];
    $statusCheck = $conn->prepare('SELECT status FROM users WHERE id = ?');
    $statusCheck->bind_param('i', $sessionUserId);
    $statusCheck->execute();
    $statusResult = $statusCheck->get_result();
    $sessionUser = $statusResult ? $statusResult->fetch_assoc() : null;
    $sessionUserIsActive = $sessionUser && in_array(strtolower(trim((string)($sessionUser['status'] ?? ''))), ['1', 'active', 'enabled'], true);
    $scriptName = basename(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: ($_SERVER['SCRIPT_FILENAME'] ?? ''));
    $isOwnUserEdit = $scriptName === 'useredit.php' && (int)($_GET['id'] ?? 0) === $sessionUserId;

    if (!$sessionUserIsActive && !$isOwnUserEdit) {
        session_unset();
        session_destroy();
        $loginPath = str_replace('index.php', 'login.php', $index_path ?? '../../../public/index.php');
        header('Location: ' . $loginPath . '?disabled=1');
        exit;
    }
}
?>
<style>
  :root {
    --hd-navy-950: #0E1A30;
    --hd-blue: #1E5AA8;
    --hd-orange: #F97316;
    --hd-border: #E2E8F0;
  }

  .header {
    background: #FFFFFF;
    border-bottom: 1px solid var(--hd-border);
    box-shadow: 0 1px 2px rgba(16, 24, 40, 0.04);
    height: 60px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 24px;
    position: fixed;
    top: 0;
    right: 0;
    left: 260px;
    z-index: 1001;
    transition: all 0.2s ease;
  }

  @media (max-width: 991.98px) {
    .header {
      left: 0 !important;
      padding: 0 12px !important;
    }
    .header-left-title {
      min-width: 0;
      flex: 1;
      gap: 10px;
      overflow: hidden;
    }
    #mobile_btn.mobile_btn {
      position: static !important;
      flex: 0 0 auto !important;
      margin: 0 !important;
      width: 36px !important;
      height: 36px !important;
      display: inline-flex !important;
      align-items: center !important;
      justify-content: center !important;
    }
    .header-brand-tag {
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
      font-size: 12px;
      min-width: 0;
    }
  }

  .header-left-title {
    display: flex;
    align-items: center;
    gap: 12px;
  }

  .header-brand-tag {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 13px;
    font-weight: 700;
    color: var(--hd-navy-950);
    letter-spacing: 0.02em;
    display: flex;
    align-items: center;
    gap: 8px;
  }

  .header-brand-tag .brand-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: var(--hd-orange);
  }

  .header-right-actions {
    display: flex;
    align-items: center;
    gap: 12px;
  }

  .header-logout-btn {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 7px 14px;
    border-radius: 8px;
    font-size: 12.5px;
    font-weight: 600;
    color: #DC2626;
    background: #FEF2F2;
    border: 1px solid #FEE2E2;
    text-decoration: none;
    transition: all 0.2s ease;
  }

  .header-logout-btn:hover {
    background: #DC2626;
    color: #FFFFFF;
    border-color: #DC2626;
    transform: translateY(-1px);
    box-shadow: 0 2px 6px rgba(220, 38, 38, 0.2);
  }

  .header-logout-btn svg {
    width: 15px;
    height: 15px;
  }

  /* Notification Bell */
  .notif-wrap {
    position: relative;
  }
  .notif-bell-btn {
    position: relative;
    width: 38px;
    height: 38px;
    border-radius: 9px;
    border: 1px solid #E2E8F0;
    background: #F8FAFC;
    color: #1E293B;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s ease;
  }
  .notif-bell-btn:hover {
    background: #EFF6FF;
    border-color: #BFDBFE;
    color: #1E5AA8;
  }
  .notif-badge {
    position: absolute;
    top: -5px;
    right: -5px;
    min-width: 18px;
    height: 18px;
    padding: 0 5px;
    border-radius: 999px;
    background: #DC2626;
    color: #fff;
    font-size: 10.5px;
    font-weight: 800;
    display: none;
    align-items: center;
    justify-content: center;
    border: 2px solid #fff;
  }
  .notif-dropdown {
    position: absolute;
    top: 46px;
    right: 0;
    width: 360px;
    max-width: calc(100vw - 24px);
    background: #fff;
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    box-shadow: 0 12px 32px rgba(15, 23, 42, 0.16);
    display: none;
    z-index: 2000;
    overflow: hidden;
  }
  .notif-dropdown.open {
    display: block;
  }
  .notif-head {
    padding: 12px 16px;
    background: linear-gradient(135deg, #1E5AA8 0%, #0E1A30 100%);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 13px;
    font-weight: 700;
  }
  .notif-list {
    max-height: 380px;
    overflow-y: auto;
  }
  .notif-item {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 11px 12px;
    border-bottom: 1px solid #F1F5F9;
    text-decoration: none;
    color: #0F172A;
    transition: background 0.15s ease;
    position: relative;
  }
  .notif-item.unread {
    background: #EFF6FF;
  }
  .notif-item.read {
    background: #FFFFFF;
    opacity: 0.78;
  }
  .notif-item:hover {
    background: #F8FAFC;
    opacity: 1;
  }
  .notif-link {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    flex: 1;
    min-width: 0;
    text-decoration: none;
    color: inherit;
  }
  .notif-unread-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #1E5AA8;
    display: inline-block;
    margin-right: 4px;
  }
  .notif-dismiss-btn {
    border: none;
    background: transparent;
    color: #94A3B8;
    font-size: 14px;
    line-height: 1;
    padding: 2px 5px;
    border-radius: 4px;
    cursor: pointer;
    flex-shrink: 0;
  }
  .notif-dismiss-btn:hover {
    background: #FEE2E2;
    color: #DC2626;
  }
  .notif-head-actions {
    display: flex;
    align-items: center;
    gap: 8px;
  }
  .notif-head-btn {
    border: 1px solid rgba(255,255,255,0.28);
    background: rgba(255,255,255,0.12);
    color: #fff;
    font-size: 10.5px;
    font-weight: 600;
    padding: 3px 8px;
    border-radius: 5px;
    cursor: pointer;
  }
  .notif-head-btn:hover {
    background: rgba(255,255,255,0.25);
  }
  .notif-icon {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-size: 13px;
  }
  .notif-body {
    flex: 1;
    min-width: 0;
  }
  .notif-title {
    font-size: 12.5px;
    font-weight: 700;
    color: #0F172A;
    display: flex;
    justify-content: space-between;
    gap: 6px;
  }
  .notif-time {
    font-size: 10.5px;
    font-weight: 600;
    color: #64748B;
    white-space: nowrap;
  }
  .notif-msg {
    font-size: 11.5px;
    color: #475569;
    margin-top: 2px;
    line-height: 1.35;
  }
</style>

<div class="header">
  <div class="header-left-title">
    <a id="mobile_btn" class="mobile_btn" href="#sidebar">
      <span class="bar-icon">
        <span></span>
        <span></span>
        <span></span>
      </span>
    </a>
    <div class="header-brand-tag">
      <span class="brand-dot"></span>
      <span>OM SAI STEEL & HARDWARE</span>
    </div>
  </div>

  <div class="header-right-actions">
    <div class="notif-wrap" id="notifWrap">
      <button type="button" class="notif-bell-btn" id="notifBellBtn" title="Notifications">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
          <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
        </svg>
        <span class="notif-badge" id="notifBadge">0</span>
      </button>
      <div class="notif-dropdown" id="notifDropdown">
        <div class="notif-head">
          <span>Notifications <small id="notifCountText" style="font-weight:500; opacity:0.85;"></small></span>
          <div class="notif-head-actions">
            <button type="button" class="notif-head-btn" id="notifMarkAllBtn" title="Mark all as read">Mark all read</button>
            <button type="button" class="notif-head-btn" id="notifClearAllBtn" title="Clear all notifications">Clear all</button>
          </div>
        </div>
        <div class="notif-list" id="notifList">
          <div style="padding:20px; text-align:center; color:#64748B; font-size:12px;">Loading notifications...</div>
        </div>
        <div style="padding:10px 14px; border-top:1px solid #E2E8F0; background:#F8FAFC; text-align:center;">
          <a href="<?= $view_path ?>notifications/notifications.php" style="font-size:12.5px; font-weight:700; color:#1E5AA8; text-decoration:none;">
            View All Notifications &rarr;
          </a>
        </div>
      </div>
    </div>

    <a href="<?= $logout_path ?>" class="header-logout-btn" title="Sign Out of System">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
        <polyline points="16 17 21 12 16 7"></polyline>
        <line x1="21" y1="12" x2="9" y2="12"></line>
      </svg>
      <span>Logout</span>
    </a>
  </div>
</div>

<script>
(function() {
  const viewBase = <?= json_encode($view_path) ?>;
  const bellBtn = document.getElementById('notifBellBtn');
  const dropdown = document.getElementById('notifDropdown');
  const badge = document.getElementById('notifBadge');
  const countText = document.getElementById('notifCountText');
  const listEl = document.getElementById('notifList');
  const wrap = document.getElementById('notifWrap');

  const markAllBtn = document.getElementById('notifMarkAllBtn');
  const clearAllBtn = document.getElementById('notifClearAllBtn');
  let currentNotifs = [];

  function escN(s) {
    return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function updateBadgeUI() {
    const unread = currentNotifs.filter(n => !n.is_read).length;
    if (unread > 0) {
      badge.textContent = unread > 99 ? '99+' : unread;
      badge.style.display = 'inline-flex';
    } else {
      badge.style.display = 'none';
    }
    countText.textContent = currentNotifs.length > 0 ? `(${unread} unread)` : '';
  }

  function renderNotifications() {
    updateBadgeUI();
    if (currentNotifs.length === 0) {
      listEl.innerHTML = '<div style="padding:24px; text-align:center; color:#64748B; font-size:12.5px;">All caught up! No notifications.</div>';
      return;
    }

    listEl.innerHTML = currentNotifs.map(n => `
      <div class="notif-item ${n.is_read ? 'read' : 'unread'}" data-key="${escN(n.key)}">
        <a href="${escN(viewBase + n.url)}" class="notif-link" data-key="${escN(n.key)}">
          <div class="notif-icon" style="background:${escN(n.bg)}; color:${escN(n.color)};">
            <i class="fas ${escN(n.icon)}"></i>
          </div>
          <div class="notif-body">
            <div class="notif-title">
              <span>${!n.is_read ? '<span class="notif-unread-dot"></span>' : ''}${escN(n.title)}</span>
              <span class="notif-time">${escN(n.time)}</span>
            </div>
            <div class="notif-msg">${escN(n.message)}</div>
          </div>
        </a>
        <button type="button" class="notif-dismiss-btn" data-key="${escN(n.key)}" title="Dismiss notification">&times;</button>
      </div>
    `).join('');
  }

  function sendNotifAction(action, payload) {
    const fd = new URLSearchParams();
    fd.append('action', action);
    Object.keys(payload || {}).forEach(k => fd.append(k, payload[k]));
    if (action === 'mark_read' && navigator.sendBeacon) {
      const blob = new Blob([fd.toString()], { type: 'application/x-www-form-urlencoded' });
      if (navigator.sendBeacon('/api/notification_action.php', blob)) {
        return Promise.resolve();
      }
    }
    return fetch('/api/notification_action.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: fd.toString(),
      keepalive: true
    });
  }

  function loadNotifications() {
    fetch('/api/get_notifications.php?_=' + Date.now(), { cache: 'no-store' })
      .then(r => r.json())
      .then(res => {
        currentNotifs = (res && res.status === 'success') ? (res.notifications || []) : [];
        renderNotifications();
      })
      .catch(() => {
        listEl.innerHTML = '<div style="padding:18px; text-align:center; color:#DC2626; font-size:12px;">Unable to load notifications.</div>';
      });
  }

  if (listEl) {
    listEl.addEventListener('click', function(e) {
      const dismissBtn = e.target.closest('.notif-dismiss-btn');
      if (dismissBtn) {
        e.preventDefault();
        e.stopPropagation();
        const key = dismissBtn.getAttribute('data-key');
        currentNotifs = currentNotifs.filter(n => n.key !== key);
        renderNotifications();
        sendNotifAction('dismiss', { notif_key: key });
        return;
      }

      const link = e.target.closest('.notif-link');
      if (link) {
        const key = link.getAttribute('data-key');
        const item = currentNotifs.find(n => n.key === key);
        if (item && !item.is_read) {
          item.is_read = true;
          renderNotifications();
          sendNotifAction('mark_read', { notif_key: key });
        }
      }
    });
  }

  if (markAllBtn) {
    markAllBtn.addEventListener('click', function(e) {
      e.stopPropagation();
      if (currentNotifs.length === 0) return;
      const keys = currentNotifs.map(n => n.key);
      currentNotifs.forEach(n => { n.is_read = true; });
      renderNotifications();
      sendNotifAction('mark_all_read', { keys_json: JSON.stringify(keys) });
    });
  }

  if (clearAllBtn) {
    clearAllBtn.addEventListener('click', function(e) {
      e.stopPropagation();
      if (currentNotifs.length === 0) return;
      const keys = currentNotifs.map(n => n.key);
      currentNotifs = [];
      renderNotifications();
      sendNotifAction('clear_all', { keys_json: JSON.stringify(keys) });
    });
  }

  if (bellBtn && dropdown) {
    bellBtn.addEventListener('click', function(e) {
      e.stopPropagation();
      const willOpen = !dropdown.classList.contains('open');
      dropdown.classList.toggle('open');
      if (willOpen) loadNotifications();
    });
    document.addEventListener('click', function(e) {
      if (wrap && !wrap.contains(e.target)) {
        dropdown.classList.remove('open');
      }
    });
    loadNotifications();
    setInterval(function() {
      if (!document.hidden) loadNotifications();
    }, 15000);
  }
})();
</script>
