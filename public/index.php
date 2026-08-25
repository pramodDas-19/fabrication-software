<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../src/config/db.php';

// 1. Total Purchases Amount & Count
$resPurchase = $conn->query("SELECT SUM(COALESCE(grand_total, total_amount, 0)) AS total, COUNT(*) AS count FROM purchase_invoices");
$purchaseData = $resPurchase ? $resPurchase->fetch_assoc() : ['total' => 0, 'count' => 0];
$totalPurchaseAmount = (float)($purchaseData['total'] ?? 0);
$totalPurchaseInvoices = (int)($purchaseData['count'] ?? 0);

// 2. Total Sales Amount (Finalized Quotations)
$resSalesFinal = $conn->query("SELECT SUM(grand_total) AS total FROM quotations WHERE status = 'final'");
$salesFinalData = $resSalesFinal ? $resSalesFinal->fetch_assoc() : ['total' => 0];
$totalSaleAmount = (float)($salesFinalData['total'] ?? 0);

// 3. Total Sales Due / Pending (Draft Quotations)
$resSalesDraft = $conn->query("SELECT SUM(grand_total) AS total FROM quotations WHERE status != 'final' OR status IS NULL");
$salesDraftData = $resSalesDraft ? $resSalesDraft->fetch_assoc() : ['total' => 0];
$totalSalesDue = (float)($salesDraftData['total'] ?? 0);

// 4. Total Purchase Due
$totalPurchaseDue = $totalPurchaseAmount;

// 5. Active Users
$resUsers = $conn->query("SELECT COUNT(*) AS total FROM users WHERE status = 'active' OR status = '1' OR status = 1");
$userData = $resUsers ? $resUsers->fetch_assoc() : ['total' => 0];
$activeUsers = (int)($userData['total'] ?? 0);

// 6. Total Stock Units & Products Count
$resProducts = $conn->query("SELECT SUM(quantity) AS total_qty, COUNT(*) AS total_skus FROM products");
$prodData = $resProducts ? $resProducts->fetch_assoc() : ['total_qty' => 0, 'total_skus' => 0];
$totalStockItems = (int)($prodData['total_qty'] ?? 0);
$totalProductSkus = (int)($prodData['total_skus'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../src/views/partials/head.php'; ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,500;9..144,600&family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@500&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:opsz,wght@8..144,500;8..144,600;8..144,700;8..144,800&family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@500&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

<style>
  /* ============================================================
     UNIFIED DASHBOARD DESIGN SYSTEM - Matching Login Page
     Blue (#1F4A8F) & Orange (#F97316) Theme
     ============================================================ */
  :root {
    /* Primary Colors - Matching Login Page */
    --app-primary: #1F4A8F;        /* Royal Blue */
    --app-primary-light: #3B5FB5;  /* Light Blue */
    --app-primary-dark: #153264;   /* Dark Blue */
    --app-accent: #F97316;          /* Vibrant Orange */
    --app-accent-light: #FBCD8A;   /* Light Orange */
    --app-accent-pale: #FEF3E2;    /* Pale Orange */
    
    /* Neutrals */
    --app-white: #FFFFFF;
    --app-bg: #F9FAFB;              /* Light gray background */
    --app-surface: #FFFFFF;         /* Card backgrounds */
    --app-border: #E5E7EB;          /* Border color */
    --app-text-primary: #1F2937;    /* Dark gray text */
    --app-text-secondary: #6B7280;  /* Medium gray text */
    --app-text-tertiary: #9CA3AF;   /* Light gray text */
    
    /* Status Colors */
    --app-success: #10B981;
    --app-warning: #F59E0B;
    --app-error: #EF4444;
    --app-info: #3B82F6;
    
    /* Spacing & Styling */
    --app-radius: 12px;
    --app-shadow: 0 1px 3px rgba(0, 0, 0, 0.1), 0 1px 2px rgba(0, 0, 0, 0.06);
    --app-shadow-lg: 0 10px 25px rgba(31, 74, 143, 0.1);
  }

  * {
    box-sizing: border-box;
  }

  body {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
    background-color: var(--app-bg);
    color: var(--app-text-primary);
    margin: 0;
    padding: 0;
  }

  h1, h2, h3, h4, h5, h6 {
    font-family: 'Plus Jakarta Sans', sans-serif;
    margin: 0;
    color: var(--app-text-primary);
  }

  /* ===== PAGE LAYOUT ===== */
  .dashboard-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 32px 28px 64px;
  }

  /* ===== PAGE HEADER ===== */
  .dashboard-header {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    margin-bottom: 32px;
    flex-wrap: wrap;
    gap: 20px;
  }

  .dashboard-header-content h1 {
    font-size: 36px;
    font-weight: 600;
    color: var(--app-primary);
    margin-bottom: 8px;
  }

  .dashboard-header-content p {
    font-size: 15px;
    color: var(--app-text-secondary);
    margin: 0;
  }

  .dashboard-eyebrow {
    font-family: 'IBM Plex Mono', monospace;
    font-size: 11px;
    letter-spacing: 0.15em;
    text-transform: uppercase;
    color: var(--app-accent);
    margin-bottom: 8px;
    font-weight: 600;
  }

  .dashboard-date-pill {
    background: linear-gradient(135deg, var(--app-primary) 0%, var(--app-accent) 100%);
    color: white;
    font-size: 13px;
    padding: 12px 20px;
    border-radius: 999px;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    box-shadow: var(--app-shadow-lg);
    font-weight: 500;
  }

  .dashboard-date-pill .status-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: var(--app-accent-light);
    animation: pulse 2s infinite;
  }

  @keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.5; }
  }

  /* ===== KPI GRID ===== */
  .kpi-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin-bottom: 28px;
  }

  @media (max-width: 1200px) {
    .kpi-grid {
      grid-template-columns: repeat(2, 1fr);
    }
  }

  @media (max-width: 640px) {
    .kpi-grid {
      grid-template-columns: 1fr;
    }
  }

  .kpi-card {
    background: var(--app-surface);
    border: 1px solid var(--app-border);
    border-radius: var(--app-radius);
    padding: 24px;
    box-shadow: var(--app-shadow);
    position: relative;
    overflow: hidden;
    transition: all 0.3s ease;
  }

  .kpi-card:hover {
    border-color: var(--app-accent);
    box-shadow: var(--app-shadow-lg);
    transform: translateY(-2px);
  }

  .kpi-card::before {
    content: "";
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    background: linear-gradient(180deg, var(--app-accent) 0%, var(--app-primary) 100%);
  }

  .kpi-card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 16px;
  }

  .kpi-icon {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: var(--app-accent-pale);
    color: var(--app-accent);
  }

  .kpi-icon svg {
    width: 22px;
    height: 22px;
  }

  .kpi-badge {
    font-size: 11px;
    font-weight: 700;
    padding: 4px 10px;
    border-radius: 6px;
    text-transform: uppercase;
    letter-spacing: 0.05em;
  }

  .kpi-badge.success {
    background-color: #DCFCE7;
    color: var(--app-success);
  }

  .kpi-badge.warning {
    background-color: #FEF08A;
    color: #B45309;
  }

  .kpi-value {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 32px;
    font-weight: 600;
    color: var(--app-primary);
    line-height: 1.2;
    margin-bottom: 8px;
  }

  .kpi-value sup {
    font-size: 18px;
    margin-right: 4px;
  }

  .kpi-label {
    font-size: 14px;
    color: var(--app-text-secondary);
    font-weight: 500;
  }

  /* ===== STAT CARDS ===== */
  .stat-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-bottom: 32px;
  }

  @media (max-width: 960px) {
    .stat-grid {
      grid-template-columns: repeat(2, 1fr);
    }
  }

  @media (max-width: 640px) {
    .stat-grid {
      grid-template-columns: 1fr;
    }
  }

  .stat-card {
    background: linear-gradient(135deg, #1E5AA8 0%, #F08A2E 100%);
    border-radius: var(--app-radius);
    padding: 24px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    color: white;
    box-shadow: var(--app-shadow-lg);
    transition: all 0.3s ease;
  }

  .stat-card:nth-child(2) {
    background: linear-gradient(135deg, var(--app-accent) 0%, #EA580C 100%);
  }

  .stat-card:nth-child(3) {
    background: linear-gradient(135deg, #1E5AA8 0%, #F08A2E 100%);
  }

  .stat-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 20px 40px rgba(31, 74, 143, 0.2);
  }

  .stat-content h3 {
    font-family: 'Fraunces', serif;
    font-size: 28px;
    font-weight: 600;
    color: white;
    margin: 0 0 6px 0;
  }

  .stat-label {
    font-size: 13px;
    color: rgba(255, 255, 255, 0.9);
    font-weight: 500;
    letter-spacing: 0.02em;
  }

  .stat-icon {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.15);
    display: flex;
    align-items: center;
    justify-content: center;
    color: rgba(255, 255, 255, 0.9);
  }

  .stat-icon svg {
    width: 24px;
    height: 24px;
  }

  /* ===== CHART CARD ===== */
  .chart-card {
    background: var(--app-surface);
    border: 1px solid var(--app-border);
    border-radius: var(--app-radius);
    box-shadow: var(--app-shadow);
    overflow: hidden;
  }

  .chart-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 24px;
    border-bottom: 1px solid var(--app-border);
  }

  .chart-header h2 {
    font-size: 20px;
    color: var(--app-primary);
    margin: 0 0 6px 0;
  }

  .chart-header p {
    font-size: 14px;
    color: var(--app-text-secondary);
    margin: 0;
  }

  .chart-legend {
    display: flex;
    gap: 16px;
    font-size: 13px;
    color: var(--app-text-secondary);
  }

  .chart-legend-item {
    display: inline-flex;
    align-items: center;
    gap: 8px;
  }

  .chart-legend-color {
    width: 12px;
    height: 12px;
    border-radius: 3px;
    background: var(--app-accent);
  }

  .chart-body {
    padding: 20px 24px 24px;
  }

  .chart-empty {
    padding: 48px;
    text-align: center;
    color: var(--app-text-tertiary);
    font-size: 14px;
  }

  /* ===== UTILITIES ===== */
  .text-primary { color: var(--app-primary); }
  .text-accent { color: var(--app-accent); }
  .text-secondary { color: var(--app-text-secondary); }
  
  .bg-primary { background-color: var(--app-primary); }
  .bg-accent { background-color: var(--app-accent); }
</style>
</head>
<body>
<div id="global-loader">
  <div class="whirly-loader"></div>
</div>

<div class="main-wrapper">
  <?php include __DIR__ . '/../src/views/partials/header.php'; ?>
  <?php include __DIR__ . '/../src/views/partials/sidebar.php'; ?>

  <div class="page-wrapper">
    <div class="dashboard-container">

      <!-- Page Header -->
      <div class="dashboard-header">
        <div class="dashboard-header-content">
          <p class="dashboard-eyebrow">Welcome Back</p>
          <h1>Dashboard</h1>
          <p>A snapshot of purchases, sales and stock across your business.</p>
        </div>
        <div class="dashboard-date-pill">
          <span class="status-dot"></span>
          <span id="current-date"></span>
        </div>
      </div>

      <!-- KPI Cards -->
      <div class="kpi-grid">
        <!-- Purchase Due -->
        <div class="kpi-card">
          <div class="kpi-card-header">
            <div class="kpi-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M3 3v18h18"/>
                <path d="M18 8l-5 5-3-3-4 4"/>
              </svg>
            </div>
            <span class="kpi-badge warning">Total Purchases</span>
          </div>
          <div class="kpi-value"><sup>₹</sup><span class="counter-value" data-value="<?= number_format($totalPurchaseAmount, 2, '.', '') ?>">0</span></div>
          <div class="kpi-label">Total Purchase Amount</div>
        </div>

        <!-- Sales Due -->
        <div class="kpi-card">
          <div class="kpi-card-header">
            <div class="kpi-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="9"/>
                <path d="M12 7v10M8.5 9.5h5a2 2 0 1 1 0 4h-4a2 2 0 1 0 0 4h5.5"/>
              </svg>
            </div>
            <span class="kpi-badge warning">Pending</span>
          </div>
          <div class="kpi-value"><sup>₹</sup><span class="counter-value" data-value="<?= number_format($totalSalesDue, 2, '.', '') ?>">0</span></div>
          <div class="kpi-label">Total Sales Due (Drafts)</div>
        </div>

        <!-- Total Sales -->
        <div class="kpi-card">
          <div class="kpi-card-header">
            <div class="kpi-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M3 17l6-6 4 4 8-8"/>
                <path d="M15 7h6v6"/>
              </svg>
            </div>
            <span class="kpi-badge success">Active</span>
          </div>
          <div class="kpi-value"><sup>₹</sup><span class="counter-value" data-value="<?= number_format($totalSaleAmount, 2, '.', '') ?>">0</span></div>
          <div class="kpi-label">Total Sale Amount (Final)</div>
        </div>

        <!-- Total Purchases Invoices -->
        <div class="kpi-card">
          <div class="kpi-card-header">
            <div class="kpi-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="7" width="18" height="13" rx="2"/>
                <path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
              </svg>
            </div>
            <span class="kpi-badge success">In Stock</span>
          </div>
          <div class="kpi-value"><span class="counter-int" data-value="<?= $totalProductSkus ?>">0</span> <span style="font-size:15px;font-weight:500;color:var(--app-text-secondary);">SKUs</span></div>
          <div class="kpi-label">Active Product Types</div>
        </div>
      </div>

      <!-- Stat Cards -->
      <div class="stat-grid">
        <div class="stat-card">
          <div class="stat-content">
            <h3 class="counter-int" data-value="<?= $activeUsers ?>">0</h3>
            <div class="stat-label">Active Users</div>
          </div>
          <div class="stat-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="12" cy="8" r="4"/>
              <path d="M4 20c0-4 4-6 8-6s8 2 8 6"/>
            </svg>
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-content">
            <h3 class="counter-int" data-value="<?= $totalPurchaseInvoices ?>">0</h3>
            <div class="stat-label">Purchase Invoices</div>
          </div>
          <div class="stat-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M6 2h9l3 3v17H6z"/>
              <path d="M9 9h6M9 13h6M9 17h4"/>
            </svg>
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-content">
            <h3 class="counter-int" data-value="<?= $totalStockItems ?>">0</h3>
            <div class="stat-label">Total Stock Quantity</div>
          </div>
          <div class="stat-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M21 8l-9-5-9 5 9 5 9-5z"/>
              <path d="M3 8v8l9 5 9-5V8"/>
              <path d="M12 13v8"/>
            </svg>
          </div>
        </div>
      </div>

      <!-- Chart Card -->
      <div class="chart-card">
        <div class="chart-header">
          <div>
            <h2>Monthly Purchase Invoices</h2>
            <p>Invoice volume by month, current year</p>
          </div>
          <div class="chart-legend">
            <span class="chart-legend-item">
              <span class="chart-legend-color"></span>
              Purchase Invoices
            </span>
          </div>
        </div>
        <div class="chart-body">
          <div id="purchase_invoice_chart" style="height: 360px;"></div>
        </div>
      </div>

    </div>
  </div>

</div>

<script src="assets/js/jquery-3.6.0.min.js"></script>
<script src="assets/js/feather.min.js"></script>
<script src="assets/js/jquery.slimscroll.min.js"></script>
<script src="assets/js/jquery.dataTables.min.js"></script>
<script src="assets/js/dataTables.bootstrap4.min.js"></script>
<script src="assets/js/bootstrap.bundle.min.js"></script>
<script src="assets/plugins/apexchart/apexcharts.min.js"></script>
<script src="assets/plugins/apexchart/chart-data.js"></script>
<script src="assets/js/script.js"></script>

<script>
  // Set current date
  document.getElementById('current-date').textContent = new Date().toLocaleDateString('en-IN', {
    weekday: 'short',
    day: 'numeric',
    month: 'short',
    year: 'numeric'
  });

  // Animate counter values
  function animateCounter(el, isInt = false) {
    const target = parseFloat(el.getAttribute('data-value')) || 0;
    const duration = 1200;
    const start = 0;
    let startTime = null;

    function step(timestamp) {
      if (!startTime) startTime = timestamp;
      const progress = Math.min((timestamp - startTime) / duration, 1);
      const value = start + (target - start) * progress;

      if (isInt) {
        el.textContent = Math.round(value).toLocaleString('en-IN');
      } else {
        el.textContent = value.toLocaleString('en-IN', {
          minimumFractionDigits: 2,
          maximumFractionDigits: 2
        });
      }

      if (progress < 1) {
        requestAnimationFrame(step);
      }
    }

    requestAnimationFrame(step);
  }

  // Counter animations
  document.querySelectorAll('.counter-value').forEach(el => animateCounter(el, false));
  document.querySelectorAll('.counter-int').forEach(el => animateCounter(el, true));

  // Chart initialization
  $(document).ready(function () {
    const chartUrl = window.location.pathname.includes('/public/') ? '../api/purchase_data.php' : '/api/purchase_data.php';
    $.ajax({
      url: chartUrl,
      method: 'GET',
      dataType: 'json',
      success: function (data) {
        const options = {
          chart: {
            type: 'bar',
            height: 360,
            toolbar: { show: false },
            fontFamily: 'Inter, sans-serif'
          },
          series: [{ name: 'Purchase Invoices', data: data.purchases || [] }],
          xaxis: {
            categories: data.months || ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"],
            axisBorder: { show: false },
            axisTicks: { show: false },
            labels: { style: { colors: '#9CA3AF', fontSize: '12px', fontFamily: 'Inter' } }
          },
          yaxis: {
            labels: { style: { colors: '#9CA3AF', fontSize: '12px', fontFamily: 'Inter' } }
          },
          grid: { borderColor: '#E5E7EB', strokeDashArray: 4 },
          colors: ['#F97316'],
          plotOptions: {
            bar: { borderRadius: 8, columnWidth: '50%', dataLabels: { position: 'top' } }
          },
          dataLabels: { enabled: false },
          tooltip: {
            theme: 'light',
            style: { fontSize: '12px' },
            y: {
              formatter: function (val) {
                return val + ' invoices';
              }
            }
          }
        };
        const chart = new ApexCharts(document.querySelector('#purchase_invoice_chart'), options);
        chart.render();
      },
      error: function () {
        document.querySelector('#purchase_invoice_chart').innerHTML =
          '<div class="chart-empty">Could not load purchase data. Please try again shortly.</div>';
      }
    });
  });
</script>

</body>
</html>