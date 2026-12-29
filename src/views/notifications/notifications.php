<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/rbac_helper.php';

requireRoles(['admin', 'manager', 'sales', 'inventory']);
$roleLabel = ucwords(str_replace('_', ' ', getNormalizedRole()));
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../partials/head.php'; ?>
<style>
  .nc-card { background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:14px 16px; transition: all 0.16s ease; }
  .nc-card.unread { border-left: 4px solid #1E5AA8; background: #f8fbff; }
  .nc-card:hover { box-shadow: 0 4px 14px rgba(15,23,42,0.06); }
  .nc-icon { width:40px; height:40px; border-radius:10px; display:flex; align-items:center; justify-content:center; flex-shrink:0; font-size:16px; }
  .nc-tab { border-radius:999px; font-size:12.5px; font-weight:600; padding:6px 14px; border:1px solid #cbd5e1; background:#fff; color:#475569; cursor:pointer; transition:all 0.15s; }
  .nc-tab:hover:not(.active) { background:#f1f5f9; border-color:#1E5AA8; color:#1E5AA8; }
  .nc-tab.active { background:#1E5AA8; color:#fff; border-color:#1E5AA8; }
</style>
<body>
<div id="global-loader"><div class="whirly-loader"></div></div>
<div class="main-wrapper">
<?php include __DIR__ . '/../partials/header.php'; ?>
<?php include __DIR__ . '/../partials/sidebar.php'; ?>

<div class="page-wrapper">
  <div class="content">
    <div class="page-header">
      <div class="page-title">
        <h4>&#128276; Notification Center</h4>
        <h6>Real-time IST alerts &amp; action items for <strong><?= htmlspecialchars($roleLabel) ?></strong></h6>
      </div>
      <div class="page-btn d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-outline-primary btn-sm fw-semibold" id="ncRefreshBtn">
          <i class="fas fa-sync-alt me-1"></i> Refresh
        </button>
        <button type="button" class="btn btn-primary btn-sm fw-semibold" id="ncMarkAllBtn">
          <i class="fas fa-check-double me-1"></i> Mark All Read
        </button>
        <button type="button" class="btn btn-outline-danger btn-sm fw-semibold" id="ncClearAllBtn">
          <i class="fas fa-trash-alt me-1"></i> Dismiss All
        </button>
      </div>
    </div>

    <!-- KPI Row -->
    <div class="row g-3 mb-3">
      <div class="col-4"><div class="nc-card"><div class="small text-muted fw-bold text-uppercase">Total Alerts</div><div class="fs-4 fw-bold text-dark" id="ncTotalCount">0</div></div></div>
      <div class="col-4"><div class="nc-card"><div class="small text-muted fw-bold text-uppercase">Unread</div><div class="fs-4 fw-bold text-primary" id="ncUnreadCount">0</div></div></div>
      <div class="col-4"><div class="nc-card"><div class="small text-muted fw-bold text-uppercase">Read</div><div class="fs-4 fw-bold text-success" id="ncReadCount">0</div></div></div>
    </div>

    <!-- Filter Tabs & Search -->
    <div class="card mb-3" style="border-radius:12px;border:1px solid #e2e8f0;">
      <div class="card-body p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex flex-wrap gap-2" id="ncTabs">
          <button type="button" class="nc-tab active" data-cat="all">All</button>
          <button type="button" class="nc-tab" data-cat="unread">Unread</button>
          <button type="button" class="nc-tab" data-cat="approvals">Approvals</button>
          <button type="button" class="nc-tab" data-cat="purchase">Purchases</button>
          <button type="button" class="nc-tab" data-cat="stock">Stock</button>
          <button type="button" class="nc-tab" data-cat="challans">Challans</button>
          <button type="button" class="nc-tab" data-cat="followup">Follow-Ups</button>
          <button type="button" class="nc-tab" data-cat="invoice">Invoices</button>
          <button type="button" class="nc-tab" data-cat="activity">System</button>
        </div>
        <div style="min-width:240px; flex:0 1 280px;">
          <input type="text" id="ncSearch" class="form-control form-control-sm" placeholder="Search notifications...">
        </div>
      </div>
    </div>

    <!-- Notifications List -->
    <div id="ncListContainer" class="d-flex flex-column gap-2">
      <div class="nc-card text-center text-muted py-4">Loading notifications...</div>
    </div>
  </div>
</div>
</div>

<?php include __DIR__ . '/../partials/footer_scripts.php'; ?>
<script>
(function() {
  const viewBase = <?= json_encode($view_path) ?>;
  let allNotifs = [];
  let activeCat = 'all';

  function resolveUrl(u) {
    if (!u) return '';
    if (u.startsWith('/') || u.startsWith('http')) return u;
    return viewBase + u;
  }

  function esc(s) {
    return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
  }

  function matchesCategory(n, cat) {
    if (cat === 'all') return true;
    if (cat === 'unread') return !n.is_read;
    const t = String(n.type || '').toLowerCase();
    if (cat === 'approvals') return t.includes('approv');
    if (cat === 'purchase') return t.includes('purchase');
    if (cat === 'stock') return t.includes('stock') || t.includes('restock');
    if (cat === 'challans') return t.includes('challan');
    if (cat === 'followup') return t.includes('followup');
    if (cat === 'invoice') return t.includes('invoice') || t.includes('price');
    if (cat === 'activity') return t.includes('activity') || t.includes('system') || t.includes('convert');
    return t === cat;
  }

  function render() {
    const q = ($('#ncSearch').val() || '').toLowerCase().trim();
    const total = allNotifs.length;
    const unread = allNotifs.filter(n => !n.is_read).length;
    $('#ncTotalCount').text(total);
    $('#ncUnreadCount').text(unread);
    $('#ncReadCount').text(total - unread);

    const filtered = allNotifs.filter(n => {
      if (!matchesCategory(n, activeCat)) return false;
      if (!q) return true;
      return (`${n.title} ${n.message} ${n.type}`).toLowerCase().includes(q);
    });

    const $c = $('#ncListContainer');
    if (!filtered.length) {
      $c.html('<div class="nc-card text-center text-muted py-5"><i class="fas fa-bell-slash fa-2x mb-2 opacity-50"></i><div>No notifications match this filter.</div></div>');
      return;
    }

    $c.html(filtered.map(n => `
      <div class="nc-card ${!n.is_read ? 'unread' : ''} d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex align-items-start gap-3" style="flex:1; min-width:220px;">
          <div class="nc-icon" style="background:${esc(n.color || '#1E5AA8')}1a; color:${esc(n.color || '#1E5AA8')};">
            <i class="fas ${esc(n.icon || 'fa-bell')}"></i>
          </div>
          <div>
            <div class="d-flex flex-wrap align-items-center gap-2">
              <span class="fw-bold text-dark">${esc(n.title)}</span>
              ${!n.is_read ? '<span class="badge bg-primary" style="font-size:10px;">New</span>' : ''}
              <span class="badge bg-light text-secondary border text-uppercase" style="font-size:10px;">${esc(n.type || 'alert')}</span>
            </div>
            <div class="text-muted small mt-1">${esc(n.message)}</div>
            <div class="small text-secondary mt-1"><i class="far fa-clock me-1"></i>${esc(n.time)} (IST)</div>
          </div>
        </div>
        <div class="d-flex align-items-center gap-2">
          ${n.url ? `<a href="${esc(resolveUrl(n.url))}" class="btn btn-outline-primary btn-sm nc-open-btn" data-key="${esc(n.key)}">Open &rarr;</a>` : ''}
          ${!n.is_read ? `<button type="button" class="btn btn-outline-success btn-sm nc-read-btn" data-key="${esc(n.key)}" title="Mark Read"><i class="fas fa-check"></i></button>` : ''}
          <button type="button" class="btn btn-outline-danger btn-sm nc-dismiss-btn" data-key="${esc(n.key)}" title="Dismiss"><i class="fas fa-times"></i></button>
        </div>
      </div>
    `).join(''));
  }

  function load() {
    $.getJSON('/api/get_notifications.php?_=' + Date.now(), function(res) {
      allNotifs = (res && res.status === 'success') ? (res.notifications || []) : [];
      render();
    });
  }

  function postAction(action, extra) {
    return $.post('/api/notification_action.php', Object.assign({ action: action }, extra || {}));
  }

  $(document).on('click', '.nc-tab', function() {
    $('.nc-tab').removeClass('active');
    $(this).addClass('active');
    activeCat = $(this).data('cat');
    render();
  });

  $('#ncSearch').on('input', render);
  $('#ncRefreshBtn').on('click', load);

  $('#ncMarkAllBtn').on('click', function() {
    const keys = allNotifs.map(n => n.key);
    allNotifs.forEach(n => n.is_read = true);
    render();
    postAction('mark_all_read', { keys: JSON.stringify(keys) });
  });

  $('#ncClearAllBtn').on('click', function() {
    const keys = allNotifs.map(n => n.key);
    allNotifs = [];
    render();
    postAction('clear_all', { keys: JSON.stringify(keys) });
  });

  $(document).on('click', '.nc-read-btn, .nc-open-btn', function() {
    const key = $(this).data('key');
    const item = allNotifs.find(n => n.key === key);
    if (item && !item.is_read) {
      item.is_read = true;
      render();
      postAction('mark_read', { notif_key: key });
    }
  });

  $(document).on('click', '.nc-dismiss-btn', function() {
    const key = $(this).data('key');
    allNotifs = allNotifs.filter(n => n.key !== key);
    render();
    postAction('dismiss', { notif_key: key });
  });

  load();
})();
</script>
</body>
</html>
